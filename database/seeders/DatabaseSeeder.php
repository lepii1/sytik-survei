<?php

namespace Database\Seeders;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            // [nama, role, NIM/NIP/username, kata sandi (hanya admin)]
            ['Administrator SyTIK', 'admin', 'admin', 'admin12345'],
            ['Dr. Irwansyah, S.T., M.Eng.', 'dosen', '198501012010011001', null],
            ['Nurul Aisyah', 'mahasiswa', '2321401001', null],
        ];
        foreach ($akun as [$nama, $role, $id, $sandi]) {
            User::updateOrCreate(['identifier' => $id], ['name' => $nama, 'role' => $role,
                'email' => "$id@sytik.local", 'password' => Hash::make($sandi ?? Str::random(40))]);
        }

        $daftarSurvei = [
            [
                'judul' => 'Pembelajaran Semester Ganjil 2026/2027',
                'untuk' => 'semua',
                'deskripsi' => 'Bagikan pengalaman Anda mengenai proses pembelajaran, akses bahan ajar, dan dukungan dosen.',
                'mulai' => now()->subDays(8),
                'batas' => now()->addDays(21),
                'pertanyaan' => [
                    ['Proses pembelajaran', 'skala', 'Dosen menyampaikan materi dengan jelas.', 1, 'mahasiswa'],
                    ['Proses pembelajaran', 'skala', 'Jadwal perkuliahan berjalan sesuai rencana.', 1, 'semua'],
                    ['Proses pembelajaran', 'skala', 'Bahan ajar mudah diakses dan dipahami.', 1, 'semua'],
                    ['Dukungan pembelajaran', 'skala', 'Dosen mudah dihubungi untuk konsultasi.', 1, 'mahasiswa'],
                    ['Dukungan pembelajaran', 'skala', 'Layanan akademik membantu kebutuhan saya.', 1, 'semua'],
                    ['Dukungan mengajar (khusus dosen)', 'skala', 'Beban mengajar saya sesuai dengan bidang keahlian.', 1, 'dosen'],
                    ['Dukungan mengajar (khusus dosen)', 'skala', 'Fasilitas ruang kelas mendukung kegiatan mengajar.', 1, 'dosen'],
                    ['Penilaian keseluruhan', 'skala', 'Secara keseluruhan, saya puas dengan layanan pembelajaran.', 1, 'semua'],
                    ['Penilaian keseluruhan', 'pilihan', 'Media pembelajaran yang paling sering digunakan.', 1, 'semua', ['LMS kampus', 'Konferensi video', 'Grup pesan']],
                    ['Penilaian keseluruhan', 'teks', 'Saran untuk perbaikan pembelajaran (opsional)', 0, 'semua'],
                ],
            ],
            [
                'judul' => 'Layanan Laboratorium',
                'untuk' => 'mahasiswa',
                'deskripsi' => 'Nilai ketersediaan alat, kenyamanan ruang, dan dukungan asisten laboratorium.',
                'mulai' => now()->subDays(8),
                'batas' => now()->addDays(16),
                'pertanyaan' => [
                    ['Fasilitas laboratorium', 'skala', 'Peralatan laboratorium tersedia dan berfungsi baik.', 1, 'semua'],
                    ['Fasilitas laboratorium', 'skala', 'Ruang laboratorium nyaman digunakan.', 1, 'semua'],
                    ['Fasilitas laboratorium', 'skala', 'Asisten laboratorium membantu dengan baik.', 1, 'semua'],
                    ['Fasilitas laboratorium', 'teks', 'Saran untuk laboratorium (opsional)', 0, 'semua'],
                ],
            ],
            // === SURVEI BARU MULTI-TEMA KHUSUS MAHASISWA ===
            [
                'judul' => 'Survei Kepuasan Terpadu Mahasiswa Prodi TI 2026/2027',
                'untuk' => 'mahasiswa',
                'deskripsi' => 'Evaluasi terpadu khusus mahasiswa meliputi fasilitas prodi, cara dosen mengajar mata kuliah, dan kualitas layanan program studi.',
                'mulai' => now()->subDays(3),
                'batas' => now()->addDays(25),
                'pertanyaan' => [
                    // Tema 1: Fasilitas Prodi
                    ['Fasilitas Prodi', 'skala', 'Ruang kelas, proyektor, dan pendingin ruangan di Prodi TI nyaman digunakan untuk belajar.', 1, 'mahasiswa'],
                    ['Fasilitas Prodi', 'skala', 'Perangkat komputer dan software di laboratorium Prodi mendukung kebutuhan praktikum.', 1, 'mahasiswa'],
                    ['Fasilitas Prodi', 'skala', 'Koneksi jaringan internet/Wi-Fi di lingkungan Prodi memadai untuk kegiatan perkuliahan.', 1, 'mahasiswa'],
                    // Tema 2: Bagaimana Mata Kuliah Diajarkan Dosen
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Dosen menyampaikan materi mata kuliah secara terstruktur, jelas, dan mudah dipahami.', 1, 'mahasiswa'],
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Metode pengajaran dosen mendorong diskusi aktif dan pemahaman studi kasus nyata.', 1, 'mahasiswa'],
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Dosen memberikan umpan balik yang objektif dan membangun terhadap tugas maupun praktikum.', 1, 'mahasiswa'],
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'pilihan', 'Metode penyampaian mata kuliah yang paling membantu Anda memahami materi.', 1, 'mahasiswa', ['Praktik langsung / live coding', 'Studi kasus & diskusi kelompok', 'Penjelasan teori terstruktur + slide', 'Video rekaman & modul mandiri']],
                    // Tema 3: Bagaimana Layanan Prodi
                    ['Bagaimana Layanan Prodi', 'skala', 'Staf administrasi Prodi melayani pengurusan surat dan berkas akademik dengan cepat dan ramah.', 1, 'mahasiswa'],
                    ['Bagaimana Layanan Prodi', 'skala', 'Informasi jadwal kuliah, KRS, ujian, dan pengumuman Prodi disampaikan tepat waktu.', 1, 'mahasiswa'],
                    ['Bagaimana Layanan Prodi', 'skala', 'Layanan konsultasi akademik dan bimbingan mahasiswa di Prodi berjalan responsif.', 1, 'mahasiswa'],
                    ['Bagaimana Layanan Prodi', 'teks', 'Saran perbaikan untuk fasilitas, pengajaran dosen, maupun layanan Prodi (opsional)', 0, 'mahasiswa'],
                ],
            ],
            [
                'judul' => 'Evaluasi Kualitas Perkuliahan, Sarana, dan Pelayanan Jurusan',
                'untuk' => 'mahasiswa',
                'deskripsi' => 'Penilaian mahasiswa terhadap proses pengajaran mata kuliah di kelas, kesiapan fasilitas prodi, serta pelayanan akademik.',
                'mulai' => now()->subDays(1),
                'batas' => now()->addDays(30),
                'pertanyaan' => [
                    // Tema 1: Bagaimana Mata Kuliah Diajarkan Dosen
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Dosen menjelaskan kontrak kuliah dan capaian pembelajaran di awal perkuliahan.', 1, 'mahasiswa'],
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Materi yang diajarkan dosen relevan dengan perkembangan teknologi industri saat ini.', 1, 'mahasiswa'],
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Ketepatan waktu dosen dalam memulai dan mengakhiri sesi perkuliahan.', 1, 'mahasiswa'],
                    // Tema 2: Fasilitas Prodi
                    ['Fasilitas Prodi', 'skala', 'Ketersediaan stopkontak, meja, kursi, dan pencahayaan ruang belajar sangat memadai.', 1, 'mahasiswa'],
                    ['Fasilitas Prodi', 'pilihan', 'Fasilitas Prodi yang paling perlu ditingkatkan pada semester ini.', 1, 'mahasiswa', ['Kecepatan & stabilitas Wi-Fi', 'Spesifikasi PC & peralatan lab', 'Kenyamanan ruang kelas & proyektor', 'Ruang diskusi & belajar mandiri']],
                    // Tema 3: Bagaimana Layanan Prodi
                    ['Bagaimana Layanan Prodi', 'skala', 'Prosedur pengajuan surat izin penelitian, magang, atau aktif kuliah mudah dipahami.', 1, 'mahasiswa'],
                    ['Bagaimana Layanan Prodi', 'skala', 'Penanganan kendala nilai, jadwal bentrok, atau administrasi mahasiswa ditindaklanjuti dengan baik.', 1, 'mahasiswa'],
                    ['Bagaimana Layanan Prodi', 'teks', 'Catatan atau masukan tambahan dari Anda (opsional)', 0, 'mahasiswa'],
                ],
            ],
            [
                'judul' => 'Survei Pengajaran Mata Kuliah & Dukungan Fasilitas Prodi',
                'untuk' => 'mahasiswa',
                'deskripsi' => 'Fokus evaluasi mahasiswa terhadap efektivitas dosen dalam mengajar mata kuliah serta kelengkapan fasilitas penunjang di Prodi TI.',
                'mulai' => now(),
                'batas' => now()->addDays(28),
                'pertanyaan' => [
                    // Tema 1: Bagaimana Mata Kuliah Diajarkan Dosen
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Dosen mampu menyederhanakan konsep mata kuliah yang sulit menjadi mudah dipraktikkan.', 1, 'mahasiswa'],
                    ['Bagaimana Mata Kuliah Diajarkan Dosen', 'skala', 'Kesesuaian antara materi teori di kelas dengan tugas atau modul praktikum.', 1, 'mahasiswa'],
                    // Tema 2: Fasilitas Prodi
                    ['Fasilitas Prodi', 'skala', 'Fasilitas laboratorium dan perangkat praktikum siap digunakan sebelum jam kuliah dimulai.', 1, 'mahasiswa'],
                    ['Fasilitas Prodi', 'skala', 'Kebersihan dan kerapian ruang kelas serta laboratorium Prodi terjaga dengan baik.', 1, 'mahasiswa'],
                    ['Fasilitas Prodi', 'teks', 'Fasilitas atau kebutuhan praktikum apa yang Anda harapkan tersedia di Prodi? (opsional)', 0, 'mahasiswa'],
                ],
            ],
            [
                'judul' => 'Survei Kenyamanan Tempat & Lingkungan Kampus JTIK',
                'untuk' => 'semua',
                'deskripsi' => 'Evaluasi kenyamanan ruang kelas, ruang kerja dosen, area diskusi mahasiswa, serta fasilitas umum di lingkungan Jurusan Teknologi Informasi dan Komputer.',
                'mulai' => now()->subDays(1),
                'batas' => now()->addDays(30),
                'pertanyaan' => [
                    // Tema 1: Ruang Kelas & Ruang Aktivitas Akademik
                    ['Ruang Kelas & Aktivitas Akademik', 'skala', 'Tata letak, pencahayaan, dan sirkulasi udara di ruang kelas/gedung JTIK terasa nyaman.', 1, 'semua'],
                    ['Ruang Kelas & Aktivitas Akademik', 'skala', 'Ketersediaan tempat duduk, meja, dan stopkontak di area belajar/koridor mahasiswa memadai.', 1, 'mahasiswa'],
                    ['Ruang Kelas & Aktivitas Akademik', 'skala', 'Ruang kerja dosen nyaman, tenang, dan mendukung persiapan perkuliahan maupun bimbingan.', 1, 'dosen'],
                    // Tema 2: Fasilitas Umum & Lingkungan Kampus
                    ['Fasilitas Umum & Lingkungan Kampus', 'skala', 'Kebersihan dan kenyamanan mushalla, toilet, serta selasar gedung terjaga dengan baik.', 1, 'semua'],
                    ['Fasilitas Umum & Lingkungan Kampus', 'skala', 'Area parkir kendaraan di sekitar gedung JTIK tertata rapi, aman, dan mudah diakses.', 1, 'semua'],
                    ['Fasilitas Umum & Lingkungan Kampus', 'skala', 'Ketersediaan tempat sampah dan penghijauan di lingkungan kampus sudah memadai.', 1, 'semua'],
                    // Tema 3: Penilaian Area & Masukan
                    ['Penilaian Area & Masukan', 'pilihan', 'Tempat mana yang paling sering Anda gunakan di luar jam perkuliahan?', 1, 'semua', ['Ruang laboratorium', 'area diskusi', 'Ruang dosen / ruang baca', 'Mushalla & area kantin']],
                    ['Penilaian Area & Masukan', 'teks', 'Sebutkan lokasi atau ruangan tertentu yang perlu segera dibenahi (opsional)', 0, 'semua'],
                ],
            ],
        ];

        foreach ($daftarSurvei as $item) {
            $s = Survey::firstOrCreate(
                ['judul' => $item['judul']],
                [
                    'untuk' => $item['untuk'],
                    'deskripsi' => $item['deskripsi'],
                    'mulai' => $item['mulai'],
                    'batas' => $item['batas'],
                    'aktif' => true,
                ]
            );
            if ($s->wasRecentlyCreated) {
                $this->isi($s, $item['pertanyaan']);
            }
        }
    }

    private function isi(Survey $s, array $rows): void
    {
        foreach ($rows as $i => $r) {
            $s->questions()->create(['bagian' => $r[0], 'urutan' => $i + 1, 'tipe' => $r[1], 'teks' => $r[2],
                'wajib' => (bool) $r[3], 'untuk' => $r[4], 'opsi' => $r[5] ?? null]);
        }
    }
}