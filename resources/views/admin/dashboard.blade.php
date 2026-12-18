@extends('layouts.app')
@section('title', 'Dasbor Admin')
@section('script')
@verbatim
<script>
function App() {
  const { user, surveys, stat } = D;
  const act = async (url, msg) => { if (msg && !confirm(msg)) return; await api(url); location.reload(); };
  const S = ({ label, v }) => h`<div class="card stat"><p class="mu">${label}</p><b>${v}</b></div>`;

  return h`<${Page} user=${user} active="dash">
    <div class="banner">
      <h1>Panel admin SyTIK</h1>
      <p>Ringkasan singkat survei aktif dan responden. Buka halaman laporan untuk melihat grafik serta analisis lengkap.</p>
    </div>

    <div class="grid g4">
      <${S} label="Total survei" v=${stat.survei} />
      <${S} label="Mahasiswa terdaftar" v=${stat.mahasiswa} />
      <${S} label="Dosen terdaftar" v=${stat.dosen} />
      <${S} label="Jawaban terkirim" v=${stat.terkirim} />
    </div>

    <div class="card" style="background:#f8f7fc;border:1px solid #e6e2f5">
      <div class="row between" style="gap:14px">
        <div>
          <h2 style="font-size:18px;color:var(--ink)">Laporan & Grafik Kepuasan</h2>
          <p class="mu" style="margin-top:4px">Lihat persentase puas/tidak puas, partisipasi responden, perbandingan skor tiap tema, hingga rincian setiap pertanyaan.</p>
        </div>
        <div class="row" style="gap:8px">
          <${Btn} variant="ghost sm" href="/admin/export-excel">Export Rekap Excel<//>
          <${Btn} href="/admin/laporan">Buka Laporan & Grafik →<//>
        </div>
      </div>
    </div>

    <div class="row between">
      <h1 style="font-size:22px">Daftar survei</h1>
      <${Btn} href="/admin/survei/buat">+ Buat survei<//>
    </div>

    <div class="card scroll">${surveys.length ? h`<table><thead><tr><th>Survei & Tema</th><th>Untuk</th><th>Periode</th><th>Soal</th><th>Terkirim</th><th>Status</th><th></th></tr></thead><tbody>
      ${surveys.map(s => h`<tr key=${s.id}>
        <td>
          <b style="color:var(--ink)">${s.judul}</b>
          <div class="row" style="margin-top:6px;gap:4px">
            ${(s.tema || []).map(t => h`<${Badge} key=${t}>${t}<//>`)}
          </div>
        </td>
        <td>${s.untuk}</td>
        <td>${s.periode}</td>
        <td>${s.pertanyaan}</td>
        <td>${s.terkirim}</td>
        <td><${Badge} tone=${s.aktif ? 'ok' : ''}>${s.aktif ? 'Aktif' : 'Ditutup'}<//></td>
        <td><div class="row" style="flex-wrap:nowrap">
          <${Btn} variant="ghost sm" href=${'/admin/laporan?survei=' + s.id}>Grafik<//>
          <${Btn} variant="ghost sm" href=${'/admin/survei/' + s.id + '/jawaban'}>Jawaban<//>
          <${Btn} variant="ghost sm" href=${'/admin/survei/' + s.id + '/export'}>Excel<//>
          <${Btn} variant="ghost sm" href=${'/admin/survei/' + s.id + '/edit'}>Edit<//>
          <${Btn} variant="ghost sm" onClick=${() => act('/admin/survei/' + s.id + '/duplikat', 'Duplikat survei "' + s.judul + '"?')}>Duplikat<//>
          <${Btn} variant="ghost sm" onClick=${() => act('/admin/survei/' + s.id + '/aktif')}>${s.aktif ? 'Tutup' : 'Buka'}<//>
          <${Btn} variant="ghost sm danger" onClick=${() => act('/admin/survei/' + s.id + '/hapus', 'Hapus survei beserta semua jawabannya?')}>Hapus<//>
        </div></td>
      </tr>`)}
    </tbody></table>` : h`<p class="mu">Belum ada survei. Klik "Buat survei" untuk memulai.</p>`}</div>
  <//>`;
}
mount(App);
</script>
@endverbatim
@endsection