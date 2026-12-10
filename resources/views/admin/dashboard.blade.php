@extends('layouts.app')
@section('title', 'Dasbor Admin')
@section('script')
@verbatim
<script>
function App() {
  const { user, surveys, stat } = D;
  const surveiMhs = surveys.filter(s => s.untukKode !== 'dosen');
  const [pilihId, setPilihId] = useState(surveiMhs[0]?.id || surveys[0]?.id || '');

  const act = async (url, msg) => { if (msg && !confirm(msg)) return; await api(url); location.reload(); };
  const S = ({ label, v }) => h`<div class="card stat"><p class="mu">${label}</p><b>${v}</b></div>`;
  const terpilih = surveys.find(s => String(s.id) === String(pilihId)) || surveiMhs[0];

  return h`<${Page} user=${user} active="dash">
    <div class="banner"><h1>Panel admin SyTIK</h1><p>Kelola survei multi-tema, pantau partisipasi mahasiswa, dan ekspor hasil ke Excel.</p></div>

    <div class="grid g4">
      <${S} label="Total survei" v=${stat.survei} />
      <${S} label="Mahasiswa terdaftar" v=${stat.mahasiswa} />
      <${S} label="Dosen terdaftar" v=${stat.dosen} />
      <${S} label="Jawaban terkirim" v=${stat.terkirim} />
    </div>

    <!-- GRAFIK & TABEL PARTISIPASI MAHASISWA -->
    <div class="card stack">
      <div class="row between">
        <div>
          <h2 style="font-size:20px">Grafik & Tabel Partisipasi Mahasiswa</h2>
          <p class="mu">Perbandingan mahasiswa terdaftar (${stat.mahasiswa} mahasiswa) yang sudah mengisi dan belum mengisi survei.</p>
        </div>
        <div class="row">
          <${Btn} variant="ghost sm" href="/admin/export-excel">Export Rekap Excel (.xls)<//>
        </div>
      </div>

      ${terpilih ? h`
        <div style="background:#f8f7fc;border:1px solid #e6e2f5;border-radius:14px;padding:16px">
          <div class="row between" style="margin-bottom:12px;gap:12px">
            <div>
              <small class="mu">Detail grafik survei:</small>
              <div style="font-weight:700;color:var(--ink)">${terpilih.judul}</div>
            </div>
            <select style="max-width:320px" value=${pilihId} onChange=${e => setPilihId(e.target.value)}>
              ${surveiMhs.map(s => h`<option key=${s.id} value=${s.id}>${s.judul}</option>`)}
            </select>
          </div>

          <div class="grid g3s" style="margin-bottom:12px">
            <div style="background:#fff;padding:12px;border-radius:10px;border:1px solid #ece9f6">
              <small class="mu">Mahasiswa Terdaftar</small>
              <div style="font-size:22px;font-weight:800;color:var(--ink)">${terpilih.mhsTarget}</div>
            </div>
            <div style="background:#ecfdf5;padding:12px;border-radius:10px;border:1px solid #bbf7d0">
              <small style="color:#166534">Sudah Mengisi (${terpilih.persenMhs}%)</small>
              <div style="font-size:22px;font-weight:800;color:#15803d">${terpilih.mhsSudah} mahasiswa</div>
            </div>
            <div style="background:#fffbeb;padding:12px;border-radius:10px;border:1px solid #fde68a">
              <small style="color:#92400e">Belum Mengisi (${(100 - terpilih.persenMhs).toFixed(1)}%)</small>
              <div style="font-size:22px;font-weight:800;color:#b45309">${terpilih.mhsBelum} mahasiswa</div>
            </div>
          </div>

          <div style="height:24px;background:#fde68a;border-radius:999px;overflow:hidden;display:flex">
            <div style=${'width:' + terpilih.persenMhs + '%;background:#16a34a;transition:width .3s'}></div>
          </div>
          <div class="row between" style="margin-top:6px;font-size:12px">
            <span style="color:#15803d;font-weight:600">■ Sudah isi: ${terpilih.mhsSudah} (${terpilih.persenMhs}%)</span>
            <span style="color:#b45309;font-weight:600">■ Belum isi: ${terpilih.mhsBelum} (${(100 - terpilih.persenMhs).toFixed(1)}%)</span>
          </div>
        </div>
      ` : null}

      ${surveiMhs.length ? h`
        <div class="scroll">
          <table>
            <thead>
              <tr>
                <th>Survei</th>
                <th>Terdaftar</th>
                <th>Sudah Isi</th>
                <th>Belum Isi</th>
                <th style="min-width:190px">Grafik Partisipasi</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              ${surveiMhs.map(s => h`<tr key=${s.id}>
                <td><b style="color:var(--ink)">${s.judul}</b></td>
                <td>${s.mhsTarget}</td>
                <td><span style="color:#15803d;font-weight:700">${s.mhsSudah}</span></td>
                <td><span style="color:#b45309;font-weight:700">${s.mhsBelum}</span></td>
                <td>
                  <div style="display:flex;align-items:center;gap:8px">
                    <div style="flex:1;height:12px;background:#fef3c7;border-radius:999px;overflow:hidden;border:1px solid #fde68a">
                      <div style=${'width:' + s.persenMhs + '%;height:100%;background:#16a34a'}></div>
                    </div>
                    <small style="font-weight:700;min-width:42px;text-align:right">${s.persenMhs}%</small>
                  </div>
                </td>
                <td><${Btn} variant="ghost sm" href=${'/admin/survei/' + s.id + '/export'}>Excel<//></td>
              </tr>`)}
            </tbody>
          </table>
        </div>
      ` : h`<p class="mu">Belum ada survei dengan sasaran mahasiswa.</p>`}
    </div>

    <!-- DAFTAR SURVEI & AKSI -->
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