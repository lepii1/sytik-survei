@extends('layouts.app')
@section('title', isset($data['survey']) ? 'Edit Survei' : 'Buat Survei')
@section('script')
@verbatim
<script>
const kosong = (bagian = '') => ({ bagian, teks: '', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' });

const PRESET = [
  {
    label: 'Template 3 Tema Mahasiswa',
    judul: 'Survei Kepuasan Mahasiswa Prodi Teknik Informatika',
    deskripsi: 'Evaluasi mahasiswa mengenai fasilitas prodi, cara dosen mengajar mata kuliah, dan layanan program studi.',
    untuk: 'mahasiswa',
    qs: [
      { bagian: 'Fasilitas Prodi', teks: 'Ruang kelas, proyektor, dan pendingin ruangan nyaman digunakan untuk perkuliahan.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Fasilitas Prodi', teks: 'Perangkat komputer, laboratorium, dan jaringan Wi-Fi Prodi mendukung kegiatan belajar.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Bagaimana Mata Kuliah Diajarkan Dosen', teks: 'Dosen menyampaikan materi mata kuliah secara jelas, terstruktur, dan mudah dipahami.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Bagaimana Mata Kuliah Diajarkan Dosen', teks: 'Dosen memberikan contoh kasus/praktik yang relevan serta umpan balik atas tugas mahasiswa.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Bagaimana Layanan Prodi', teks: 'Pelayanan administrasi Prodi (pengurusan surat, KRS, dan informasi akademik) cepat dan jelas.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Bagaimana Layanan Prodi', teks: 'Saran perbaikan untuk fasilitas, pengajaran dosen, dan layanan Prodi (opsional)', tipe: 'teks', opsi: '', wajib: false, untuk: 'mahasiswa' },
    ],
  },
  {
    label: 'Template 2 Tema (Dosen & Fasilitas)',
    judul: 'Evaluasi Pengajaran Dosen dan Fasilitas Praktikum',
    deskripsi: 'Penilaian efektivitas metode mengajar dosen dan kesiapan fasilitas laboratorium Prodi.',
    untuk: 'mahasiswa',
    qs: [
      { bagian: 'Bagaimana Mata Kuliah Diajarkan Dosen', teks: 'Metode pengajaran dosen memudahkan mahasiswa memahami teori maupun praktik.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Fasilitas Prodi', teks: 'Peralatan dan software laboratorium Prodi siap digunakan untuk praktikum.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Fasilitas Prodi', teks: 'Masukan terkait perkuliahan atau fasilitas praktikum (opsional)', tipe: 'teks', opsi: '', wajib: false, untuk: 'mahasiswa' },
    ],
  },
  {
    label: 'Template Tempat & Lingkungan (Semua)',
    judul: 'Survei Kenyamanan Tempat & Lingkungan Kampus',
    deskripsi: 'Penilaian kenyamanan ruang belajar, ruang dosen, dan fasilitas umum kampus bagi mahasiswa serta dosen.',
    untuk: 'semua',
    qs: [
      { bagian: 'Ruang Kelas & Aktivitas Akademik', teks: 'Pencahayaan, suhu ruangan, dan kenyamanan tempat duduk di gedung perkuliahan memadai.', tipe: 'skala', opsi: '', wajib: true, untuk: 'semua' },
      { bagian: 'Ruang Kelas & Aktivitas Akademik', teks: 'Area diskusi dan tempat belajar mandiri mahasiswa mudah diakses dan nyaman.', tipe: 'skala', opsi: '', wajib: true, untuk: 'mahasiswa' },
      { bagian: 'Ruang Kelas & Aktivitas Akademik', teks: 'Ruang kerja dan ruang bimbingan dosen mendukung aktivitas akademik dengan baik.', tipe: 'skala', opsi: '', wajib: true, untuk: 'dosen' },
      { bagian: 'Fasilitas Umum & Lingkungan', teks: 'Kebersihan toilet, mushalla, dan area parkir di sekitar jurusan terjaga dengan baik.', tipe: 'skala', opsi: '', wajib: true, untuk: 'semua' },
      { bagian: 'Masukan Lokasi', teks: 'Saran penataan ruang atau lokasi kampus yang perlu diperbaiki (opsional)', tipe: 'teks', opsi: '', wajib: false, untuk: 'semua' },
    ],
  },
];

function App() {
  const { user, hariIni, survey } = D;
  const isEdit = Boolean(survey?.id);
  const [f, setF] = useState(isEdit
    ? { judul: survey.judul, deskripsi: survey.deskripsi, mulai: survey.mulai, batas: survey.batas, untuk: survey.untuk }
    : { judul: '', deskripsi: '', mulai: hariIni, batas: hariIni, untuk: 'mahasiswa' });
  const [qs, setQs] = useState(isEdit && survey.pertanyaan?.length ? survey.pertanyaan : [kosong('Fasilitas Prodi')]);
  const [err, setErr] = useState('');
  const [busy, setBusy] = useState(false);

  const daftarTema = [...new Set(qs.map(q => q.bagian.trim()).filter(Boolean))];

  const up = (i, k, v) => setQs(qs.map((q, j) => j === i ? { ...q, [k]: v } : q));
  const geser = (i, arah) => {
    const j = i + arah;
    if (j < 0 || j >= qs.length) return;
    const salin = [...qs];
    [salin[i], salin[j]] = [salin[j], salin[i]];
    setQs(salin);
  };
  const tambahTema = () => {
    const nama = prompt('Masukkan nama tema/bagian baru (contoh: Bagaimana Layanan Prodi):', 'Tema ' + (daftarTema.length + 1));
    if (!nama || !nama.trim()) return;
    setQs([...qs, kosong(nama.trim())]);
  };
  const pakaiTemplate = p => {
    if ((f.judul.trim() || qs.some(q => q.teks.trim())) && !confirm('Ganti isi formulir saat ini dengan ' + p.label + '?')) return;
    setF({ ...f, judul: p.judul, deskripsi: p.deskripsi, untuk: p.untuk });
    setQs(p.qs.map(x => ({ ...x })));
  };

  const simpan = async () => {
    setBusy(true); setErr('');
    const body = { ...f, pertanyaan: qs.map(q => ({ ...q, opsi: q.tipe === 'pilihan' ? q.opsi.split('\n') : [] })) };
    const url = isEdit ? '/admin/survei/' + survey.id + '/update' : '/admin/survei';
    const r = await api(url, body);
    r.ok ? (location.href = r.redirect) : (setErr(r.error || 'Gagal menyimpan.'), setBusy(false));
  };

  const Sel = ({ v, on, opts }) => h`<select value=${v} onChange=${e => on(e.target.value)}>${opts.map(o => h`<option key=${o[0]} value=${o[0]}>${o[1]}</option>`)}</select>`;
  const UNTUK = [['mahasiswa', 'Mahasiswa saja'], ['dosen', 'Dosen saja'], ['semua', 'Mahasiswa dan dosen']];

  return h`<${Page} user=${user} active=${isEdit ? 'dash' : 'buat'}>
    <div class="row between">
      <div>
        <h1 style="font-size:28px">${isEdit ? 'Edit survei' : 'Buat survei baru'}</h1>
        <p class="mu">Satu survei dapat memuat beberapa tema sekaligus (misalnya 2, 3, atau 4 tema).</p>
      </div>
      ${!isEdit ? h`<div class="row">
        ${PRESET.map(p => h`<${Btn} key=${p.label} variant="ghost sm" onClick=${() => pakaiTemplate(p)}>${p.label}<//>`)}
      </div>` : null}
    </div>

    <div class="card"><h2>Informasi survei</h2>
      <label>Judul *<input value=${f.judul} onInput=${e => setF({ ...f, judul: e.target.value })} placeholder="Contoh: Survei Kepuasan Mahasiswa Prodi TI" /></label>
      <label>Deskripsi<textarea value=${f.deskripsi} onInput=${e => setF({ ...f, deskripsi: e.target.value })}></textarea></label>
      <div class="grid g3s"><label>Tanggal mulai *<input type="date" value=${f.mulai} onInput=${e => setF({ ...f, mulai: e.target.value })} /></label>
        <label>Batas akhir *<input type="date" value=${f.batas} onInput=${e => setF({ ...f, batas: e.target.value })} /></label>
        <label>Untuk responden<${Sel} v=${f.untuk} on=${v => setF({ ...f, untuk: v })} opts=${UNTUK} /></label></div>
      <div class="row" style="margin-top:12px">
        <small class="mu">Tema terdaftar dalam survei ini (${daftarTema.length} tema):</small>
        ${daftarTema.map(t => h`<${Badge} key=${t} tone="ok">${t}<//>`)}
      </div>
    </div>

    ${qs.map((q, i) => h`<div class="card" key=${i}>
      <div class="row between">
        <div class="row">
          <h2>Pertanyaan ${i + 1}</h2>
          ${q.bagian.trim() ? h`<${Badge}>${q.bagian}<//>` : null}
        </div>
        <div class="row">
          ${i > 0 ? h`<${Btn} variant="ghost sm" onClick=${() => geser(i, -1)} title="Geser ke atas">↑<//>` : null}
          ${i < qs.length - 1 ? h`<${Btn} variant="ghost sm" onClick=${() => geser(i, 1)} title="Geser ke bawah">↓<//>` : null}
          ${qs.length > 1 ? h`<${Btn} variant="ghost sm danger" onClick=${() => setQs(qs.filter((_, j) => j !== i))}>Hapus<//>` : null}
        </div>
      </div>
      <label>Teks pertanyaan *<input value=${q.teks} onInput=${e => up(i, 'teks', e.target.value)} /></label>
      <div class="grid g4"><label>Tema / Bagian *<input value=${q.bagian} onInput=${e => up(i, 'bagian', e.target.value)} placeholder="Contoh: Fasilitas Prodi" /></label>
        <label>Tipe<${Sel} v=${q.tipe} on=${v => up(i, 'tipe', v)} opts=${[['skala', 'Skala 1–5'], ['pilihan', 'Pilihan'], ['teks', 'Isian teks']]} /></label>
        <label>Ditampilkan untuk<${Sel} v=${q.untuk} on=${v => up(i, 'untuk', v)} opts=${[['mahasiswa', 'Khusus mahasiswa'], ['dosen', 'Khusus dosen'], ['semua', 'Semua']]} /></label>
        <label>Wajib diisi<${Sel} v=${q.wajib ? '1' : '0'} on=${v => up(i, 'wajib', v === '1')} opts=${[['1', 'Wajib'], ['0', 'Opsional']]} /></label></div>
      ${q.tipe === 'pilihan' ? h`<label>Opsi (satu per baris, minimal 2)<textarea value=${q.opsi} onInput=${e => up(i, 'opsi', e.target.value)}></textarea></label>` : null}
    </div>`)}

    <div class="row">
      <${Btn} variant="ghost" onClick=${() => setQs([...qs, kosong(qs[qs.length - 1].bagian)])}>+ Tambah pertanyaan di tema ini<//>
      <${Btn} variant="ghost" onClick=${tambahTema}>+ Tambah tema baru<//>
    </div>
    ${err ? h`<${Notice} tone="warn" icon="!" title="Belum bisa disimpan">${err}<//>` : null}
    <div class="row"><${Btn} disabled=${busy} onClick=${simpan}>${isEdit ? 'Simpan perubahan' : 'Simpan survei'}<//><${Btn} variant="ghost" href="/admin">Batal<//></div>
  <//>`;
}
mount(App);
</script>
@endverbatim
@endsection