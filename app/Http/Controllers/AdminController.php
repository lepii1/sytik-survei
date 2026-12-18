<?php

namespace App\Http\Controllers;

use App\Models\Respon;
use App\Models\Survey;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    private function profil(): array
    {
        $u = Auth::user();
        return ['nama' => $u->name, 'peran' => 'admin', 'kode' => $u->identifier];
    }

    private function fmt($d, $f = 'd M Y, H.i') { return $d->copy()->locale('id')->translatedFormat($f); }

public function dashboard()
    {
        $totalMhs = User::where('role', 'mahasiswa')->count();
        $totalDosen = User::where('role', 'dosen')->count();

        $surveys = Survey::with('questions:id,survey_id,bagian')
            ->withCount(['questions', 'responses as terkirim' => fn ($q) => $q->whereNotNull('dikirim_at')])
            ->latest()->get()->map(function ($s) {
                return [
                    'id' => $s->id,
                    'judul' => $s->judul,
                    'periode' => $s->periode(),
                    'untuk' => $s->untukLabel(),
                    'aktif' => $s->aktif,
                    'pertanyaan' => $s->questions_count,
                    'terkirim' => $s->terkirim,
                    'tema' => $s->questions->pluck('bagian')->filter()->unique()->values(),
                ];
            });

        return view('admin.dashboard', ['data' => [
            'user' => $this->profil(),
            'surveys' => $surveys,
            'stat' => [
                'survei' => $surveys->count(),
                'mahasiswa' => $totalMhs,
                'dosen' => $totalDosen,
                'terkirim' => Respon::whereNotNull('dikirim_at')->count(),
            ],
        ]]);
    }

    public function laporan(Request $r)
    {
        $totalMhs = User::where('role', 'mahasiswa')->count();
        $totalDosen = User::where('role', 'dosen')->count();

        $semuaRespon = Respon::whereNotNull('dikirim_at')
            ->with('user:id,name,role')
            ->orderByDesc('dikirim_at')
            ->get(['id', 'survey_id', 'user_id', 'jawaban', 'dikirim_at'])
            ->groupBy('survey_id');

        $surveys = Survey::with(['questions' => fn ($q) => $q->orderBy('urutan')])
            ->latest()->get()->map(function ($s) use ($totalMhs, $totalDosen, $semuaRespon) {
                $respsSurvei = $semuaRespon->get($s->id, collect());

                $mhsSudah = $respsSurvei->filter(fn ($x) => $x->user?->role === 'mahasiswa')->count();
                $dosenSudah = $respsSurvei->filter(fn ($x) => $x->user?->role === 'dosen')->count();

                $mhsTarget = $s->untuk === 'dosen' ? 0 : $totalMhs;
                $dosenTarget = $s->untuk === 'mahasiswa' ? 0 : $totalDosen;
                $totalTarget = $mhsTarget + $dosenTarget;
                $totalSudah = ($s->untuk === 'dosen' ? 0 : $mhsSudah) + ($s->untuk === 'mahasiswa' ? 0 : $dosenSudah);

                $pertanyaan = $s->questions->map(function ($q) use ($respsSurvei) {
                    $skala = [
                        'mahasiswa' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
                        'dosen' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
                    ];
                    $pilihan = ['mahasiswa' => [], 'dosen' => []];
                    $teks = [];

                    foreach ($respsSurvei as $resp) {
                        $role = $resp->user?->role;
                        if (!in_array($role, ['mahasiswa', 'dosen'], true)) continue;

                        $ans = is_array($resp->jawaban) ? $resp->jawaban : (array) ($resp->jawaban ?? []);
                        $raw = $ans[$q->id] ?? $ans[(string) $q->id] ?? null;
                        if ($raw === null || $raw === '') continue;

                        if ($q->tipe === 'skala' && is_numeric($raw)) {
                            $sk = (int) round((float) $raw);
                            if ($sk >= 1 && $sk <= 5) {
                                $skala[$role][$sk]++;
                            }
                        } elseif ($q->tipe === 'pilihan') {
                            $items = is_array($raw) ? $raw : [$raw];
                            foreach ($items as $item) {
                                $lbl = trim((string) $item);
                                if ($lbl !== '') {
                                    $pilihan[$role][$lbl] = ($pilihan[$role][$lbl] ?? 0) + 1;
                                }
                            }
                        } elseif ($q->tipe === 'teks') {
                            $isi = trim((string) (is_array($raw) ? implode(', ', $raw) : $raw));
                            if ($isi !== '') {
                                $teks[] = [
                                    'peran' => $role,
                                    'nama' => $resp->user?->name ?? 'Responden',
                                    'waktu' => $resp->dikirim_at ? $this->fmt($resp->dikirim_at) : '-',
                                    'isi' => $isi,
                                ];
                            }
                        }
                    }

                    return [
                        'id' => $q->id,
                        'bagian' => $q->bagian ?: 'Umum',
                        'urutan' => $q->urutan,
                        'teks' => $q->teks,
                        'tipe' => $q->tipe,
                        'untuk' => $q->untuk,
                        'opsi' => is_array($q->opsi) ? array_values($q->opsi) : [],
                        'skala' => [
                            'mahasiswa' => (object) $skala['mahasiswa'],
                            'dosen' => (object) $skala['dosen'],
                        ],
                        'pilihan' => [
                            'mahasiswa' => (object) $pilihan['mahasiswa'],
                            'dosen' => (object) $pilihan['dosen'],
                        ],
                        'teksList' => $teks,
                    ];
                })->values();

                return [
                    'id' => $s->id,
                    'judul' => $s->judul,
                    'deskripsi' => $s->deskripsi ?? '',
                    'periode' => $s->periode(),
                    'untuk' => $s->untukLabel(),
                    'untukKode' => $s->untuk,
                    'aktif' => $s->aktif,
                    'tema' => $s->questions->pluck('bagian')->filter()->unique()->values(),
                    'mhsTarget' => $mhsTarget,
                    'mhsSudah' => $mhsSudah,
                    'mhsBelum' => max(0, $mhsTarget - $mhsSudah),
                    'persenMhs' => $mhsTarget > 0 ? min(100, round(($mhsSudah / $mhsTarget) * 100, 1)) : 0,
                    'dosenTarget' => $dosenTarget,
                    'dosenSudah' => $dosenSudah,
                    'dosenBelum' => max(0, $dosenTarget - $dosenSudah),
                    'persenDosen' => $dosenTarget > 0 ? min(100, round(($dosenSudah / $dosenTarget) * 100, 1)) : 0,
                    'totalTarget' => $totalTarget,
                    'totalSudah' => $totalSudah,
                    'totalBelum' => max(0, $totalTarget - $totalSudah),
                    'persenTotal' => $totalTarget > 0 ? min(100, round(($totalSudah / $totalTarget) * 100, 1)) : 0,
                    'terkirim' => $respsSurvei->count(),
                    'pertanyaan' => $pertanyaan,
                ];
            });

        $pilihId = (string) $r->query('survei', 'semua');
        if ($pilihId !== 'semua' && !$surveys->contains(fn ($s) => (string) $s['id'] === $pilihId)) {
            $pilihId = 'semua';
        }

        return view('admin.laporan', ['data' => [
            'user' => $this->profil(),
            'pilihId' => $pilihId,
            'surveys' => $surveys,
            'stat' => [
                'survei' => $surveys->count(),
                'mahasiswa' => $totalMhs,
                'dosen' => $totalDosen,
                'terkirim' => $semuaRespon->flatten(1)->count(),
            ],
        ]]);
    }

    public function buat()
    {
        return view('admin.buat', ['data' => ['user' => $this->profil(), 'hariIni' => now()->toDateString(), 'survey' => null]]);
    }

    private function validasiSurvei(Request $r)
    {
        $v = Validator::make($r->all(), [
            'judul' => 'required|string|max:150', 'deskripsi' => 'nullable|string|max:1000',
            'mulai' => 'required|date', 'batas' => 'required|date|after_or_equal:mulai',
            'untuk' => 'required|in:semua,mahasiswa,dosen',
            'pertanyaan' => 'required|array|min:1',
            'pertanyaan.*.bagian' => 'required|string|max:100', 'pertanyaan.*.teks' => 'required|string|max:500',
            'pertanyaan.*.tipe' => 'required|in:skala,pilihan,teks', 'pertanyaan.*.untuk' => 'required|in:semua,mahasiswa,dosen',
            'pertanyaan.*.wajib' => 'boolean', 'pertanyaan.*.opsi' => 'nullable|array',
        ], [], ['judul' => 'Judul', 'mulai' => 'Tanggal mulai', 'batas' => 'Batas akhir',
            'pertanyaan.*.teks' => 'Teks pertanyaan', 'pertanyaan.*.bagian' => 'Nama tema/bagian']);
        if ($v->fails()) return response()->json(['error' => $v->errors()->first()], 422);

        foreach ($r->input('pertanyaan') as $i => $q) {
            $opsi = array_values(array_filter(array_map('trim', (array) ($q['opsi'] ?? []))));
            if ($q['tipe'] === 'pilihan' && count($opsi) < 2) {
                return response()->json(['error' => 'Pertanyaan ' . ($i + 1) . ' bertipe pilihan, isi minimal 2 opsi.'], 422);
            }
        }
        return null;
    }

    public function simpan(Request $r)
    {
        if ($err = $this->validasiSurvei($r)) return $err;

        DB::transaction(function () use ($r) {
            $s = Survey::create($r->only('judul', 'deskripsi', 'mulai', 'batas', 'untuk') + ['aktif' => true]);
            foreach ($r->input('pertanyaan') as $i => $q) {
                $s->questions()->create([
                    'bagian' => $q['bagian'], 'urutan' => $i + 1, 'teks' => $q['teks'], 'tipe' => $q['tipe'],
                    'opsi' => $q['tipe'] === 'pilihan' ? array_values(array_filter(array_map('trim', $q['opsi']))) : null,
                    'wajib' => (bool) ($q['wajib'] ?? true), 'untuk' => $q['untuk'],
                ]);
            }
        });
        return response()->json(['redirect' => url('/admin')]);
    }

    public function edit($id)
    {
        $s = Survey::with('questions')->findOrFail($id);
        return view('admin.buat', ['data' => [
            'user' => $this->profil(),
            'hariIni' => now()->toDateString(),
            'survey' => [
                'id' => $s->id,
                'judul' => $s->judul,
                'deskripsi' => $s->deskripsi ?? '',
                'mulai' => Carbon::parse($s->mulai)->toDateString(),
                'batas' => Carbon::parse($s->batas)->toDateString(),
                'untuk' => $s->untuk,
                'pertanyaan' => $s->questions->map(fn ($q) => [
                    'id' => $q->id,
                    'bagian' => $q->bagian,
                    'teks' => $q->teks,
                    'tipe' => $q->tipe,
                    'opsi' => is_array($q->opsi) ? implode("\n", $q->opsi) : '',
                    'wajib' => (bool) $q->wajib,
                    'untuk' => $q->untuk,
                ])->values(),
            ],
        ]]);
    }

    public function update(Request $r, $id)
    {
        if ($err = $this->validasiSurvei($r)) return $err;
        $s = Survey::findOrFail($id);

        DB::transaction(function () use ($r, $s) {
            $s->update($r->only('judul', 'deskripsi', 'mulai', 'batas', 'untuk'));
            $keepIds = collect($r->input('pertanyaan'))->pluck('id')->filter()->values();
            $s->questions()->whereNotIn('id', $keepIds)->delete();

            foreach ($r->input('pertanyaan') as $i => $q) {
                $payload = [
                    'bagian' => $q['bagian'], 'urutan' => $i + 1, 'teks' => $q['teks'], 'tipe' => $q['tipe'],
                    'opsi' => $q['tipe'] === 'pilihan' ? array_values(array_filter(array_map('trim', $q['opsi']))) : null,
                    'wajib' => (bool) ($q['wajib'] ?? true), 'untuk' => $q['untuk'],
                ];
                if (!empty($q['id'])) {
                    $s->questions()->where('id', $q['id'])->update($payload);
                } else {
                    $s->questions()->create($payload);
                }
            }
        });
        return response()->json(['redirect' => url('/admin')]);
    }

    public function duplikat($id)
    {
        $asal = Survey::with('questions')->findOrFail($id);
        DB::transaction(function () use ($asal) {
            $baru = Survey::create([
                'judul' => Str::limit($asal->judul . ' (Salinan)', 150, ''),
                'deskripsi' => $asal->deskripsi,
                'mulai' => now()->toDateString(),
                'batas' => now()->addDays(30)->toDateString(),
                'untuk' => $asal->untuk,
                'aktif' => true,
            ]);
            foreach ($asal->questions as $i => $q) {
                $baru->questions()->create([
                    'bagian' => $q->bagian, 'urutan' => $i + 1, 'teks' => $q->teks, 'tipe' => $q->tipe,
                    'opsi' => $q->opsi, 'wajib' => $q->wajib, 'untuk' => $q->untuk,
                ]);
            }
        });
        return response()->json(['ok' => true]);
    }

    public function aktif($id)
    {
        $s = Survey::findOrFail($id);
        $s->update(['aktif' => !$s->aktif]);
        return response()->json(['ok' => true]);
    }

    public function hapus($id)
    {
        Survey::findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }

    public function jawaban($id)
    {
        $s = Survey::with('questions')->findOrFail($id);
        $resps = Respon::with('user')->where('survey_id', $id)->whereNotNull('dikirim_at')->latest('dikirim_at')->get();
        $belum = User::whereIn('role', $s->untuk === 'semua' ? ['mahasiswa', 'dosen'] : [$s->untuk])
            ->whereNotIn('id', $resps->pluck('user_id'))->orderBy('name')->get()
            ->map(fn ($u) => ['nama' => $u->name, 'peran' => $u->role, 'kode' => $u->identifier]);

        return view('admin.jawaban', ['data' => [
            'user' => $this->profil(),
            'survey' => ['id' => $s->id, 'judul' => $s->judul, 'periode' => $s->periode(), 'untuk' => $s->untukLabel()],
            'questions' => $s->questions->map(fn ($q) => ['id' => $q->id, 'bagian' => $q->bagian, 'teks' => $q->teks,
                'tipe' => $q->tipe, 'untuk' => $q->untuk])->values(),
            'responses' => $resps->map(fn ($x) => ['id' => $x->id, 'nama' => $x->user->name, 'peran' => $x->user->role,
                'kode' => $x->user->identifier, 'dikirim' => $this->fmt($x->dikirim_at), 'jawaban' => (object) ($x->jawaban ?? [])])->values(),
            'belum' => $belum,
        ]]);
    }

    private function xmlEsc($v): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v);
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function xmlRow(array $cells, string $style = ''): string
    {
        $st = $style ? ' ss:StyleID="' . $style . '"' : '';
        $out = '<Row>';
        foreach ($cells as $c) {
            if (is_array($c)) {
                [$val, $type, $cellStyle] = [$c[0] ?? '', $c[1] ?? 'String', $c[2] ?? $style];
                $cs = $cellStyle ? ' ss:StyleID="' . $cellStyle . '"' : '';
                $out .= '<Cell' . $cs . '><Data ss:Type="' . $type . '">' . $this->xmlEsc($val) . '</Data></Cell>';
            } else {
                $out .= '<Cell' . $st . '><Data ss:Type="String">' . $this->xmlEsc($c) . '</Data></Cell>';
            }
        }
        return $out . "</Row>\n";
    }

    private function excelWorkbook(array $sheets): string
    {
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<?mso-application progid=\"Excel.Sheet\"?>\n"
            . "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:o=\"urn:schemas-microsoft-com:office:office\" "
            . "xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n"
            . "<Styles>\n"
            . "<Style ss:ID=\"Default\" ss:Name=\"Normal\"><Alignment ss:Vertical=\"Center\" ss:WrapText=\"1\"/><Font ss:FontName=\"Calibri\" ss:Size=\"11\"/></Style>\n"
            . "<Style ss:ID=\"Title\"><Font ss:FontName=\"Calibri\" ss:Size=\"13\" ss:Bold=\"1\" ss:Color=\"#1E1B4B\"/></Style>\n"
            . "<Style ss:ID=\"Header\"><Alignment ss:Vertical=\"Center\" ss:WrapText=\"1\"/><Font ss:FontName=\"Calibri\" ss:Size=\"11\" ss:Bold=\"1\" ss:Color=\"#FFFFFF\"/><Interior ss:Color=\"#5B3FD1\" ss:Pattern=\"Solid\"/></Style>\n"
            . "</Styles>\n";

        foreach ($sheets as $name => $rows) {
            $safeName = Str::limit(preg_replace('/[:\\\\\/\?\*\[\]]/', '', $name), 31, '');
            $xml .= '<Worksheet ss:Name="' . $this->xmlEsc($safeName) . "\"><Table>\n" . implode('', $rows) . "</Table></Worksheet>\n";
        }
        return $xml . '</Workbook>';
    }

    public function exportExcel($id)
    {
        $s = Survey::with('questions')->findOrFail($id);
        $resps = Respon::with('user')->where('survey_id', $id)->whereNotNull('dikirim_at')->orderBy('dikirim_at')->get();
        $targetRoles = $s->untuk === 'semua' ? ['mahasiswa', 'dosen'] : [$s->untuk];
        $belumUsers = User::whereIn('role', $targetRoles)->whereNotIn('id', $resps->pluck('user_id'))->orderBy('role')->orderBy('name')->get();

        $totalMhs = User::where('role', 'mahasiswa')->count();
        $mhsSudah = $resps->filter(fn ($r) => $r->user?->role === 'mahasiswa')->count();
        $mhsBelum = $s->untuk === 'dosen' ? 0 : max(0, $totalMhs - $mhsSudah);

        // Sheet 1: Ringkasan & Partisipasi
        $sheet1 = [
            $this->xmlRow([[$s->judul, 'String', 'Title']]),
            $this->xmlRow(['Periode', $s->periode()]),
            $this->xmlRow(['Sasaran Responden', $s->untukLabel()]),
            $this->xmlRow(['Status Survei', $s->aktif ? 'Aktif' : 'Ditutup']),
            $this->xmlRow([]),
            $this->xmlRow(['Keterangan Partisipasi Mahasiswa', 'Jumlah'], 'Header'),
            $this->xmlRow(['Total Mahasiswa Terdaftar', [$totalMhs, 'Number', '']]),
            $this->xmlRow(['Mahasiswa Sudah Mengisi', [$mhsSudah, 'Number', '']]),
            $this->xmlRow(['Mahasiswa Belum Mengisi', [$mhsBelum, 'Number', '']]),
            $this->xmlRow(['Total Semua Responden Terkirim', [$resps->count(), 'Number', '']]),
            $this->xmlRow([]),
            $this->xmlRow(['No', 'Tema / Bagian', 'Pertanyaan', 'Tipe', 'Target', 'Rata-rata Skor (Skala 1-5)'], 'Header'),
        ];

        foreach ($s->questions as $idx => $q) {
            $avg = '-';
            if ($q->tipe === 'skala') {
                $vals = $resps->map(fn ($r) => ($r->jawaban ?? [])[$q->id] ?? null)->filter(fn ($v) => is_numeric($v));
                if ($vals->count() > 0) $avg = round($vals->avg(), 2);
            }
            $sheet1[] = $this->xmlRow([
                [$idx + 1, 'Number', ''],
                $q->bagian,
                $q->teks,
                $q->tipe,
                $q->untuk,
                is_numeric($avg) ? [$avg, 'Number', ''] : $avg,
            ]);
        }

        // Sheet 2: Jawaban Responden
        $header2 = ['No', 'NIM / NIP', 'Nama Responden', 'Peran', 'Waktu Kirim'];
        foreach ($s->questions as $q) {
            $header2[] = '[' . $q->bagian . '] ' . $q->teks;
        }
        $sheet2 = [$this->xmlRow($header2, 'Header')];
        foreach ($resps as $i => $r) {
            $ans = $r->jawaban ?? [];
            $row = [
                [$i + 1, 'Number', ''],
                [$r->user?->identifier ?? '-', 'String', ''],
                $r->user?->name ?? '-',
                $r->user?->role ?? '-',
                $this->fmt($r->dikirim_at),
            ];
            foreach ($s->questions as $q) {
                $val = $ans[$q->id] ?? '';
                if (is_array($val)) $val = implode(', ', $val);
                $row[] = $q->tipe === 'skala' && is_numeric($val) ? [(float) $val, 'Number', ''] : (string) $val;
            }
            $sheet2[] = $this->xmlRow($row);
        }

        // Sheet 3: Belum Mengisi
        $sheet3 = [$this->xmlRow(['No', 'NIM / NIP', 'Nama Lengkap', 'Peran'], 'Header')];
        foreach ($belumUsers as $i => $u) {
            $sheet3[] = $this->xmlRow([
                [$i + 1, 'Number', ''],
                [$u->identifier, 'String', ''],
                $u->name,
                $u->role,
            ]);
        }

        $xml = $this->excelWorkbook([
            'Ringkasan & Partisipasi' => $sheet1,
            'Jawaban Responden' => $sheet2,
            'Belum Mengisi' => $sheet3,
        ]);

        $filename = 'survei-' . Str::slug($s->judul) . '-' . now()->format('Ymd') . '.xls';
        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function exportSemuaExcel()
    {
        $totalMhs = User::where('role', 'mahasiswa')->count();
        $rows = [
            $this->xmlRow([['Rekap Partisipasi Survei SyTIK PNL', 'String', 'Title']]),
            $this->xmlRow(['Tanggal Unduh', $this->fmt(now())]),
            $this->xmlRow([]),
            $this->xmlRow(['No', 'Judul Survei', 'Tema', 'Sasaran', 'Periode', 'Status', 'Mahasiswa Terdaftar', 'Sudah Mengisi', 'Belum Mengisi', 'Persentase (%)'], 'Header'),
        ];

        $surveys = Survey::with('questions:id,survey_id,bagian')->latest()->get();
        foreach ($surveys as $i => $s) {
            $mhsSudah = Respon::where('survey_id', $s->id)->whereNotNull('dikirim_at')
                ->whereHas('user', fn ($q) => $q->where('role', 'mahasiswa'))->count();
            $mhsTarget = $s->untuk === 'dosen' ? 0 : $totalMhs;
            $mhsBelum = max(0, $mhsTarget - $mhsSudah);
            $persen = $mhsTarget > 0 ? round(($mhsSudah / $mhsTarget) * 100, 1) : 0;
            $tema = $s->questions->pluck('bagian')->filter()->unique()->implode(', ');

            $rows[] = $this->xmlRow([
                [$i + 1, 'Number', ''],
                $s->judul,
                $tema,
                $s->untukLabel(),
                $s->periode(),
                $s->aktif ? 'Aktif' : 'Ditutup',
                [$mhsTarget, 'Number', ''],
                [$mhsSudah, 'Number', ''],
                [$mhsBelum, 'Number', ''],
                [$persen, 'Number', ''],
            ]);
        }

        $xml = $this->excelWorkbook(['Rekap Partisipasi' => $rows]);
        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekap-partisipasi-sytik-' . now()->format('Ymd') . '.xls"',
        ]);
    }

    public function akun()
    {
        $users = User::whereIn('role', ['mahasiswa', 'dosen'])
            ->withCount(['responses as terkirim' => fn ($q) => $q->whereNotNull('dikirim_at')])
            ->orderBy('role')->orderBy('name')->get()
            ->map(fn ($u) => ['id' => $u->id, 'nama' => $u->name, 'peran' => $u->role, 'kode' => $u->identifier, 'terkirim' => $u->terkirim]);
        return view('admin.akun', ['data' => ['user' => $this->profil(), 'akun' => $users]]);
    }

    public function simpanAkun(Request $r)
    {
        $v = Validator::make($r->all(), [
            'nama' => 'required|string|max:120', 'peran' => 'required|in:mahasiswa,dosen',
            'kode' => ['required', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,identifier'],
        ], ['kode.unique' => 'NIM / NIP tersebut sudah terdaftar.', 'kode.regex' => 'NIM / NIP hanya boleh huruf, angka, titik, minus, dan garis bawah.'],
            ['kode' => 'NIM / NIP', 'nama' => 'Nama']);
        if ($v->fails()) return response()->json(['error' => $v->errors()->first()], 422);

        User::create(['name' => trim($r->nama), 'email' => strtolower($r->kode) . '@sytik.local',
            'password' => Hash::make(Str::random(40)), 'role' => $r->peran, 'identifier' => $r->kode]);
        return response()->json(['ok' => true]);
    }

    public function hapusAkun($id)
    {
        User::where('role', '!=', 'admin')->findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }
}