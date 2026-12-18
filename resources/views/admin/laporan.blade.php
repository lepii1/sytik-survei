@extends('layouts.app')
@section('title', 'Laporan & Grafik Survei')
@section('script')
@verbatim
<style>
  @media print {
    .no-print, header, nav { display: none !important; }
    .card { break-inside: avoid; box-shadow: none !important; border: 1px solid #ddd !important; }
    body { background: #fff !important; }
  }
</style>
<script>
const SKOR_INFO = {
  5: { label: 'Sangat Puas', short: 'Sangat Puas (5)', color: '#15803d' },
  4: { label: 'Puas', short: 'Puas (4)', color: '#22c55e' },
  3: { label: 'Cukup / Netral', short: 'Netral (3)', color: '#f59e0b' },
  2: { label: 'Kurang Puas', short: 'Kurang Puas (2)', color: '#f97316' },
  1: { label: 'Sangat Tidak Puas', short: 'Tdk Puas (1)', color: '#dc2626' },
};

function pct(n, tot) {
  return tot > 0 ? ((n / tot) * 100).toFixed(1) : '0.0';
}

function predikat(avg) {
  if (avg >= 4.2) return { txt: 'Sangat Baik', color: '#15803d', bg: '#ecfdf5', bd: '#bbf7d0' };
  if (avg >= 3.4) return { txt: 'Baik', color: '#16a34a', bg: '#f0fdf4', bd: '#bbf7d0' };
  if (avg >= 2.6) return { txt: 'Cukup', color: '#b45309', bg: '#fffbeb', bd: '#fde68a' };
  if (avg > 0)    return { txt: 'Perlu Perbaikan', color: '#dc2626', bg: '#fef2f2', bd: '#fecaca' };
  return { txt: 'Belum ada data', color: '#64748b', bg: '#f8f7fc', bd: '#e6e2f5' };
}

function DonutChart({ segments, defaultTitle, defaultSub, defaultMeta }) {
  const [hov, setHov] = useState(null);
  const active = segments.filter(s => s.val > 0);
  const total = active.reduce((a, s) => a + s.val, 0);
  const r = 64;
  const C = 2 * Math.PI * r;
  const gap = active.length > 1 ? 2.5 : 0;

  let offset = 0;
  const arcs = active.map(s => {
    const len = (s.val / total) * C;
    const dash = Math.max(0.5, len - gap);
    const out = { ...s, dash, offset };
    offset += len;
    return out;
  });

  const cur = hov ? arcs.find(a => a.key === hov) : null;
  const cTitle = cur ? pct(cur.val, total) + '%' : defaultTitle;
  const cSub = cur ? cur.label : defaultSub;
  const cMeta = cur ? cur.val + ' dari ' + total : defaultMeta;

  return h`<div style="display:flex;flex-wrap:wrap;align-items:center;gap:18px">
    <div style="width:190px;height:190px;flex-shrink:0;margin:0 auto">
      <svg viewBox="0 0 180 180" style="width:100%;height:100%;display:block">
        ${total === 0
          ? h`<circle cx="90" cy="90" r=${r} fill="none" stroke="#ece9f6" stroke-width="24" />`
          : arcs.map(a => {
              const isH = hov === a.key;
              return h`<circle
                key=${a.key}
                cx="90" cy="90" r=${r}
                fill="none"
                stroke=${a.color}
                stroke-width=${isH ? 28 : 23}
                stroke-dasharray=${a.dash + ' ' + (C - a.dash)}
                stroke-dashoffset=${-a.offset}
                transform="rotate(-90 90 90)"
                style=${'cursor:pointer;transition:stroke-width .15s,opacity .15s;opacity:' + (hov && !isH ? 0.32 : 1)}
                onMouseEnter=${() => setHov(a.key)}
                onMouseLeave=${() => setHov(null)}
              />`;
            })}
        <text x="90" y="83" text-anchor="middle" dominant-baseline="middle" style="font-size:23px;font-weight:800;fill:#1e1b4b">${cTitle}</text>
        <text x="90" y="104" text-anchor="middle" dominant-baseline="middle" style="font-size:10px;font-weight:700;fill:#5b3fd1">${cSub.length > 18 ? cSub.slice(0, 17) + '…' : cSub}</text>
        <text x="90" y="119" text-anchor="middle" dominant-baseline="middle" style="font-size:10px;fill:#64748b">${cMeta}</text>
      </svg>
    </div>

    <div style="flex:1;min-width:190px;display:flex;flex-direction:column;gap:8px">
      ${segments.map(s => {
        const p = pct(s.val, total);
        const isH = hov === s.key;
        return h`<div
          key=${s.key}
          onMouseEnter=${() => s.val > 0 && setHov(s.key)}
          onMouseLeave=${() => setHov(null)}
          style=${'padding:7px 10px;border-radius:10px;border:1px solid ' + (isH ? s.color : '#ece9f6') + ';background:' + (isH ? '#f8f7fc' : '#fff') + ';cursor:' + (s.val > 0 ? 'pointer' : 'default')}>
          <div class="row between" style="font-size:12px;gap:8px">
            <span style="display:flex;align-items:center;gap:7px;font-weight:600;color:var(--ink)">
              <span style=${'width:10px;height:10px;border-radius:3px;display:inline-block;flex-shrink:0;background:' + s.color}></span>
              ${s.label}
            </span>
            <b style="color:var(--ink);white-space:nowrap">${s.val} (${p}%)</b>
          </div>
          <div style="height:6px;background:#f1eefb;border-radius:999px;overflow:hidden;margin-top:5px">
            <div style=${'height:100%;width:' + p + '%;background:' + s.color + ';transition:width .25s'}></div>
          </div>
        </div>`;
      })}
    </div>
  </div>`;
}

function buildData(targetSurveys, filterTema, filterPeran) {
  const roles = filterPeran === 'semua' ? ['mahasiswa', 'dosen'] : [filterPeran];
  const skorMap = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
  const temaMap = {};
  const details = [];
  let totalSkala = 0;
  let weighted = 0;

  targetSurveys.forEach(s => {
    (s.pertanyaan || []).forEach(q => {
      if (filterTema !== 'semua' && q.bagian !== filterTema) return;

      if (q.tipe === 'skala') {
        const qSkor = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
        let qTot = 0, qSum = 0;
        roles.forEach(rl => {
          const bucket = (q.skala && q.skala[rl]) || {};
          [1, 2, 3, 4, 5].forEach(sk => {
            const c = Number(bucket[String(sk)] || 0);
            qSkor[sk] += c;
            skorMap[sk] += c;
            qTot += c;
            qSum += c * sk;
          });
        });
        totalSkala += qTot;
        weighted += qSum;

        if (!temaMap[q.bagian]) temaMap[q.bagian] = { nama: q.bagian, total: 0, sum: 0, puas: 0, netral: 0, tidak: 0 };
        temaMap[q.bagian].total += qTot;
        temaMap[q.bagian].sum += qSum;
        temaMap[q.bagian].puas += qSkor[5] + qSkor[4];
        temaMap[q.bagian].netral += qSkor[3];
        temaMap[q.bagian].tidak += qSkor[2] + qSkor[1];

        details.push({
          ...q,
          surveyJudul: s.judul,
          qSkor,
          qTot,
          qAvg: qTot > 0 ? qSum / qTot : 0,
          puas: qSkor[5] + qSkor[4],
          netral: qSkor[3],
          tidak: qSkor[2] + qSkor[1],
        });
      } else if (q.tipe === 'pilihan') {
        const countMap = {};
        (q.opsi || []).forEach(op => { countMap[op] = 0; });
        roles.forEach(rl => {
          const bucket = (q.pilihan && q.pilihan[rl]) || {};
          Object.entries(bucket).forEach(([k, v]) => {
            countMap[k] = (countMap[k] || 0) + Number(v || 0);
          });
        });
        const opsiList = Object.entries(countMap).sort((a, b) => b[1] - a[1]);
        const qTot = opsiList.reduce((acc, [, v]) => acc + v, 0);
        details.push({ ...q, surveyJudul: s.judul, opsiList, qTot });
      } else if (q.tipe === 'teks') {
        const filteredTeks = (q.teksList || []).filter(t => filterPeran === 'semua' || t.peran === filterPeran);
        details.push({ ...q, surveyJudul: s.judul, filteredTeks, qTot: filteredTeks.length });
      }
    });
  });

  const puas = skorMap[5] + skorMap[4];
  const netral = skorMap[3];
  const tidak = skorMap[2] + skorMap[1];
  const avg = totalSkala > 0 ? weighted / totalSkala : 0;

  const temas = Object.values(temaMap)
    .map(t => ({ ...t, avg: t.total > 0 ? t.sum / t.total : 0 }))
    .sort((a, b) => b.avg - a.avg);

  const grouped = [];
  const gMap = {};
  details.forEach(d => {
    const gKey = (targetSurveys.length > 1 ? d.surveyJudul + ' — ' : '') + d.bagian;
    if (!gMap[gKey]) {
      gMap[gKey] = { key: gKey, judul: d.bagian, surveyJudul: d.surveyJudul, items: [] };
      grouped.push(gMap[gKey]);
    }
    gMap[gKey].items.push(d);
  });

  return { skorMap, puas, netral, tidak, totalSkala, avg, temas, grouped };
}

function App() {
  const { user, surveys, stat, pilihId } = D;
  const [surveyId, setSurveyId] = useState(String(pilihId || 'semua'));
  const [filterTema, setFilterTema] = useState('semua');
  const [filterPeran, setFilterPeran] = useState('semua');
  const [modeDonut, setModeDonut] = useState('ringkas');

  const selectedSurvey = surveyId === 'semua'
    ? null
    : surveys.find(s => String(s.id) === String(surveyId)) || null;

  const targetSurveys = selectedSurvey ? [selectedSurvey] : surveys;

  const temaOpsi = [...new Set(targetSurveys.flatMap(s => s.tema || []))].sort();
  const rpt = buildData(targetSurveys, filterTema, filterPeran);
  const pred = predikat(rpt.avg);

  const segsRingkas = [
    { key: 'puas', label: 'Puas (4–5)', val: rpt.puas, color: '#16a34a' },
    { key: 'netral', label: 'Netral (3)', val: rpt.netral, color: '#f59e0b' },
    { key: 'tidak', label: 'Tidak Puas (1–2)', val: rpt.tidak, color: '#dc2626' },
  ];
  const segsDetail = [5, 4, 3, 2, 1].map(sk => ({
    key: 's' + sk,
    label: SKOR_INFO[sk].short,
    val: rpt.skorMap[sk] || 0,
    color: SKOR_INFO[sk].color,
  }));

  // Data partisipasi untuk 1 survei terpilih
  let partSudah = 0, partBelum = 0, partTarget = 0, partPct = 0;
  let totalTerkirimKartu = stat.terkirim;
  let subResponden = 'Mhs: ' + stat.mahasiswa + ' • Dosen: ' + stat.dosen;
  if (selectedSurvey) {
    if (filterPeran === 'mahasiswa') {
      partSudah = selectedSurvey.mhsSudah;
      partBelum = selectedSurvey.mhsBelum;
      partTarget = selectedSurvey.mhsTarget;
      partPct = selectedSurvey.persenMhs;
      totalTerkirimKartu = selectedSurvey.mhsSudah;
      subResponden = 'Sasaran: Mahasiswa';
    } else if (filterPeran === 'dosen') {
      partSudah = selectedSurvey.dosenSudah;
      partBelum = selectedSurvey.dosenBelum;
      partTarget = selectedSurvey.dosenTarget;
      partPct = selectedSurvey.persenDosen;
      totalTerkirimKartu = selectedSurvey.dosenSudah;
      subResponden = 'Sasaran: Dosen';
    } else {
      partSudah = selectedSurvey.totalSudah;
      partBelum = selectedSurvey.totalBelum;
      partTarget = selectedSurvey.totalTarget;
      partPct = selectedSurvey.persenTotal;
      totalTerkirimKartu = selectedSurvey.terkirim;
      subResponden = 'Mhs: ' + selectedSurvey.mhsSudah + ' • Dosen: ' + selectedSurvey.dosenSudah;
    }
  }

  const exportUrl = selectedSurvey ? '/admin/survei/' + selectedSurvey.id + '/export' : '/admin/export-excel';

  return h`<${Page} user=${user} active="laporan">
    <div class="banner">
      <div class="row between" style="gap:12px">
        <div>
          <h1>Laporan & Grafik Survei</h1>
          <p>${selectedSurvey ? selectedSurvey.judul : 'Gabungan seluruh survei yang telah dilakukan pada sistem SyTIK.'}</p>
        </div>
        <div class="row no-print" style="gap:8px">
          <${Btn} variant="ghost sm" href="/admin">← Dasbor<//>
          <${Btn} variant="ghost sm" onClick=${() => window.print()}>Cetak / PDF<//>
          <${Btn} variant="ghost sm" href=${exportUrl}>Export Excel<//>
        </div>
      </div>
    </div>

    <!-- FILTER -->
    <div class="card no-print">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        <div>
          <small class="mu" style="display:block;margin-bottom:4px">Pilih Survei</small>
          <select value=${surveyId} onChange=${e => { setSurveyId(e.target.value); setFilterTema('semua'); }}>
            <option value="semua">Semua Survei (${surveys.length})</option>
            ${surveys.map(s => h`<option key=${s.id} value=${s.id}>${s.judul}</option>`)}
          </select>
        </div>
        <div>
          <small class="mu" style="display:block;margin-bottom:4px">Tema / Bagian</small>
          <select value=${filterTema} onChange=${e => setFilterTema(e.target.value)}>
            <option value="semua">Semua Tema</option>
            ${temaOpsi.map(t => h`<option key=${t} value=${t}>${t}</option>`)}
          </select>
        </div>
        <div>
          <small class="mu" style="display:block;margin-bottom:4px">Peran Responden</small>
          <select value=${filterPeran} onChange=${e => setFilterPeran(e.target.value)}>
            <option value="semua">Mahasiswa & Dosen</option>
            <option value="mahasiswa">Mahasiswa saja</option>
            <option value="dosen">Dosen saja</option>
          </select>
        </div>
      </div>
      ${selectedSurvey ? h`<div class="row" style="margin-top:12px;padding-top:12px;border-top:1px solid #ece9f6;gap:10px;font-size:12px;color:#475569">
        <${Badge} tone=${selectedSurvey.aktif ? 'ok' : ''}>${selectedSurvey.aktif ? 'Aktif' : 'Ditutup'}<//>
        <span><b>Periode:</b> ${selectedSurvey.periode}</span>
        <span><b>Sasaran:</b> ${selectedSurvey.untuk}</span>
        ${selectedSurvey.deskripsi ? h`<span class="mu">— ${selectedSurvey.deskripsi}</span>` : null}
      </div>` : null}
    </div>

    <!-- 4 KARTU RINGKASAN LAPORAN -->
    <div class="grid g4">
      <div class="card stat">
        <p class="mu">Tingkat Kepuasan</p>
        <b style="color:#15803d">${pct(rpt.puas, rpt.totalSkala)}%</b>
        <small class="mu">${rpt.puas} dari ${rpt.totalSkala} jawaban skala</small>
      </div>
      <div class="card stat">
        <p class="mu">Rata-rata Skor</p>
        <b>${rpt.avg > 0 ? rpt.avg.toFixed(2) : '0.00'} <small class="mu" style="font-size:14px">/ 5</small></b>
        <small style=${'font-weight:700;color:' + pred.color}>${pred.txt}</small>
      </div>
      <div class="card stat">
        <p class="mu">Responden Terkirim</p>
        <b>${totalTerkirimKartu}</b>
        <small class="mu">${subResponden}</small>
      </div>
      <div class="card stat">
        <p class="mu">${selectedSurvey ? 'Partisipasi Target' : 'Total Jawaban Skala'}</p>
        <b>${selectedSurvey ? partPct + '%' : rpt.totalSkala}</b>
        <small class="mu">${selectedSurvey ? partSudah + ' dari ' + partTarget + ' terdaftar' : 'akumulasi seluruh survei'}</small>
      </div>
    </div>

    <!-- DUA GRAFIK UTAMA BERSISIAN -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
      <div class="card stack">
        <div class="row between" style="gap:8px">
          <div>
            <h2 style="font-size:18px;color:var(--ink)">Distribusi Tingkat Kepuasan</h2>
            <p class="mu" style="font-size:12px">Proporsi jawaban pertanyaan skala (1–5).</p>
          </div>
          <div class="no-print" style="background:#ece9f6;padding:3px;border-radius:8px;display:inline-flex;gap:3px">
            <button type="button" onClick=${() => setModeDonut('ringkas')}
              style=${'border:0;cursor:pointer;padding:5px 10px;border-radius:6px;font-size:11px;font-weight:700;' + (modeDonut === 'ringkas' ? 'background:#5b3fd1;color:#fff' : 'background:transparent;color:var(--ink)')}>
              Ringkas
            </button>
            <button type="button" onClick=${() => setModeDonut('detail')}
              style=${'border:0;cursor:pointer;padding:5px 10px;border-radius:6px;font-size:11px;font-weight:700;' + (modeDonut === 'detail' ? 'background:#5b3fd1;color:#fff' : 'background:transparent;color:var(--ink)')}>
              5 Skala
            </button>
          </div>
        </div>
        <${DonutChart}
          segments=${modeDonut === 'ringkas' ? segsRingkas : segsDetail}
          defaultTitle=${pct(rpt.puas, rpt.totalSkala) + '%'}
          defaultSub="Tingkat Puas"
          defaultMeta=${rpt.totalSkala + ' jawaban'}
        />
      </div>

      <div class="card stack">
        <div>
          <h2 style="font-size:18px;color:var(--ink)">${selectedSurvey ? 'Partisipasi Responden' : 'Partisipasi per Survei'}</h2>
          <p class="mu" style="font-size:12px">${selectedSurvey ? 'Perbandingan akun terdaftar yang sudah dan belum mengisi.' : 'Klik salah satu survei untuk membuka laporan detailnya.'}</p>
        </div>

        ${selectedSurvey
          ? h`<${DonutChart}
              segments=${[
                { key: 'sudah', label: 'Sudah Mengisi', val: partSudah, color: '#16a34a' },
                { key: 'belum', label: 'Belum Mengisi', val: partBelum, color: '#f59e0b' },
              ]}
              defaultTitle=${partPct + '%'}
              defaultSub="Sudah Mengisi"
              defaultMeta=${partSudah + ' / ' + partTarget + ' akun'}
            />`
          : (surveys.length
              ? h`<div style="display:flex;flex-direction:column;gap:10px">
                  ${surveys.map(s => {
                    const p = filterPeran === 'dosen' ? s.persenDosen : (filterPeran === 'mahasiswa' ? s.persenMhs : s.persenTotal);
                    const sd = filterPeran === 'dosen' ? s.dosenSudah : (filterPeran === 'mahasiswa' ? s.mhsSudah : s.totalSudah);
                    const tg = filterPeran === 'dosen' ? s.dosenTarget : (filterPeran === 'mahasiswa' ? s.mhsTarget : s.totalTarget);
                    return h`<div
                      key=${s.id}
                      onClick=${() => { setSurveyId(String(s.id)); setFilterTema('semua'); }}
                      style="cursor:pointer;padding:10px 12px;border-radius:10px;border:1px solid #ece9f6;background:#f8f7fc">
                      <div class="row between" style="font-size:13px;gap:8px;margin-bottom:6px">
                        <b style="color:var(--ink)">${s.judul}</b>
                        <span style="white-space:nowrap;font-weight:700;color:#5b3fd1">${sd}/${tg} (${p}%)</span>
                      </div>
                      <div style="height:8px;background:#e6e2f5;border-radius:999px;overflow:hidden">
                        <div style=${'height:100%;width:' + p + '%;background:#16a34a'}></div>
                      </div>
                    </div>`;
                  })}
                </div>`
              : h`<p class="mu">Belum ada survei.</p>`)}
      </div>
    </div>

    <!-- PERBANDINGAN RATA-RATA SKOR PER TEMA -->
    ${rpt.temas.length ? h`<div class="card stack">
      <div class="row between" style="gap:8px">
        <div>
          <h2 style="font-size:18px;color:var(--ink)">Rata-rata Skor per Tema</h2>
          <p class="mu" style="font-size:12px">Klik salah satu tema untuk memfilter rincian pertanyaan di bawah.</p>
        </div>
        ${filterTema !== 'semua' ? h`<${Btn} variant="ghost sm" onClick=${() => setFilterTema('semua')}>Reset filter tema<//>` : null}
      </div>
      <div style="display:flex;flex-direction:column;gap:10px">
        ${rpt.temas.map(t => {
          const pAvg = Math.min(100, (t.avg / 5) * 100);
          const pr = predikat(t.avg);
          const pPuas = pct(t.puas, t.total);
          const isSel = filterTema === t.nama;
          return h`<div
            key=${t.nama}
            onClick=${() => setFilterTema(isSel ? 'semua' : t.nama)}
            style=${'cursor:pointer;padding:12px;border-radius:10px;border:1px solid ' + (isSel ? '#5b3fd1' : '#ece9f6') + ';background:' + (isSel ? '#f4f0ff' : '#fff')}>
            <div class="row between" style="gap:8px;margin-bottom:6px">
              <b style="color:var(--ink);font-size:14px">${t.nama}</b>
              <span style="font-size:13px;white-space:nowrap">
                <b style=${'color:' + pr.color}>${t.avg.toFixed(2)} / 5</b>
                <small class="mu"> • Puas ${pPuas}% (${t.total} jawaban)</small>
              </span>
            </div>
            <div style="height:10px;background:#f1eefb;border-radius:999px;overflow:hidden">
              <div style=${'height:100%;width:' + pAvg + '%;background:' + pr.color + ';transition:width .25s'}></div>
            </div>
          </div>`;
        })}
      </div>
    </div>` : null}

    <!-- RINCIAN LENGKAP PER PERTANYAAN -->
    <div class="row between">
      <h2 style="font-size:20px;color:var(--ink)">Rincian Hasil per Pertanyaan</h2>
      <small class="mu">${rpt.grouped.reduce((a, g) => a + g.items.length, 0)} pertanyaan ditampilkan</small>
    </div>

    ${rpt.grouped.length ? rpt.grouped.map(g => h`<div key=${g.key} class="card stack">
      <div style="border-bottom:1px solid #ece9f6;padding-bottom:10px">
        ${!selectedSurvey ? h`<small style="color:#5b3fd1;font-weight:700">${g.surveyJudul}</small>` : null}
        <h3 style="font-size:17px;color:var(--ink)">${g.judul}</h3>
      </div>

      <div style="display:flex;flex-direction:column;gap:14px">
        ${g.items.map((q, idx) => {
          if (q.tipe === 'skala') {
            const pr = predikat(q.qAvg);
            const wP = pct(q.puas, q.qTot);
            const wN = pct(q.netral, q.qTot);
            const wT = pct(q.tidak, q.qTot);
            return h`<div key=${q.id} style="padding:14px;border-radius:12px;border:1px solid #ece9f6;background:#fbfafe">
              <div class="row between" style="gap:10px;align-items:flex-start;margin-bottom:10px">
                <div>
                  <b style="color:var(--ink)">${idx + 1}. ${q.teks}</b>
                  <div style="margin-top:4px;display:flex;gap:6px;flex-wrap:wrap">
                    <${Badge}>Skala 1–5<//>
                    <${Badge}>Target: ${q.untuk}<//>
                    <small class="mu">${q.qTot} jawaban</small>
                  </div>
                </div>
                <span style=${'padding:4px 10px;border-radius:999px;font-size:12px;font-weight:800;white-space:nowrap;background:' + pr.bg + ';color:' + pr.color + ';border:1px solid ' + pr.bd}>
                  ${q.qTot > 0 ? q.qAvg.toFixed(2) + ' / 5' : 'Belum diisi'}
                </span>
              </div>

              ${q.qTot > 0 ? h`<div>
                <div style="height:12px;border-radius:999px;overflow:hidden;display:flex;background:#ece9f6;margin-bottom:6px">
                  <div style=${'width:' + wP + '%;background:#16a34a'} title=${'Puas: ' + wP + '%'}></div>
                  <div style=${'width:' + wN + '%;background:#f59e0b'} title=${'Netral: ' + wN + '%'}></div>
                  <div style=${'width:' + wT + '%;background:#dc2626'} title=${'Tidak Puas: ' + wT + '%'}></div>
                </div>
                <div class="row" style="gap:12px;font-size:11px;margin-bottom:10px;color:#475569">
                  <span><b style="color:#15803d">■ Puas:</b> ${q.puas} (${wP}%)</span>
                  <span><b style="color:#b45309">■ Netral:</b> ${q.netral} (${wN}%)</span>
                  <span><b style="color:#dc2626">■ Tdk Puas:</b> ${q.tidak} (${wT}%)</span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:6px">
                  ${[5, 4, 3, 2, 1].map(sk => {
                    const cnt = q.qSkor[sk] || 0;
                    const p = pct(cnt, q.qTot);
                    return h`<div key=${sk} style="background:#fff;border:1px solid #ece9f6;border-radius:8px;padding:6px 8px;font-size:11px">
                      <div class="row between" style="margin-bottom:3px">
                        <span>${SKOR_INFO[sk].short}</span>
                        <b>${cnt} (${p}%)</b>
                      </div>
                      <div style="height:5px;background:#f1eefb;border-radius:999px;overflow:hidden">
                        <div style=${'height:100%;width:' + p + '%;background:' + SKOR_INFO[sk].color}></div>
                      </div>
                    </div>`;
                  })}
                </div>
              </div>` : h`<small class="mu">Belum ada jawaban untuk pertanyaan ini.</small>`}
            </div>`;
          }

          if (q.tipe === 'pilihan') {
            return h`<div key=${q.id} style="padding:14px;border-radius:12px;border:1px solid #ece9f6;background:#fbfafe">
              <div style="margin-bottom:10px">
                <b style="color:var(--ink)">${idx + 1}. ${q.teks}</b>
                <div style="margin-top:4px;display:flex;gap:6px;flex-wrap:wrap">
                  <${Badge}>Pilihan Ganda<//>
                  <${Badge}>Target: ${q.untuk}<//>
                  <small class="mu">${q.qTot} pemilih</small>
                </div>
              </div>
              <div style="display:flex;flex-direction:column;gap:8px">
                ${q.opsiList.map(([lbl, cnt]) => {
                  const p = pct(cnt, q.qTot);
                  return h`<div key=${lbl}>
                    <div class="row between" style="font-size:12px;margin-bottom:3px">
                      <span>${lbl}</span>
                      <b>${cnt} (${p}%)</b>
                    </div>
                    <div style="height:9px;background:#ede9fe;border-radius:999px;overflow:hidden">
                      <div style=${'height:100%;width:' + p + '%;background:#5b3fd1;transition:width .25s'}></div>
                    </div>
                  </div>`;
                })}
              </div>
            </div>`;
          }

          return h`<div key=${q.id} style="padding:14px;border-radius:12px;border:1px solid #ece9f6;background:#fbfafe">
            <div style="margin-bottom:10px">
              <b style="color:var(--ink)">${idx + 1}. ${q.teks}</b>
              <div style="margin-top:4px;display:flex;gap:6px;flex-wrap:wrap">
                <${Badge}>Isian Teks<//>
                <${Badge}>Target: ${q.untuk}<//>
                <small class="mu">${q.qTot} masukan</small>
              </div>
            </div>
            ${q.filteredTeks.length
              ? h`<div style="max-height:240px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;padding-right:4px">
                  ${q.filteredTeks.map((t, ti) => h`<div key=${ti} style="background:#fff;border:1px solid #ece9f6;border-radius:8px;padding:10px;font-size:13px">
                    <div class="row between" style="font-size:11px;margin-bottom:4px">
                      <span><b>${t.nama}</b> · <span style="text-transform:capitalize;color:#5b3fd1">${t.peran}</span></span>
                      <small class="mu">${t.waktu}</small>
                    </div>
                    <div style="color:var(--ink);white-space:pre-line">${t.isi}</div>
                  </div>`)}
                </div>`
              : h`<small class="mu">Belum ada masukan teks pada filter ini.</small>`}
          </div>`;
        })}
      </div>
    </div>`) : h`<div class="card" style="text-align:center;padding:28px"><p class="mu">Tidak ada pertanyaan yang cocok dengan filter ini.</p></div>`}
  <//>`;
}
mount(App);
</script>
@endverbatim
@endsection