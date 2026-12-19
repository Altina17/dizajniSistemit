const ruaj = (k, v) => { try { localStorage.setItem('paw_' + k, JSON.stringify(v)); } catch (e) {} };
const lexo = (k) => { try { return JSON.parse(localStorage.getItem('paw_' + k)) || []; } catch (e) { return []; } };
let ushqimet = lexo('ushqimet'), strehimoret = lexo('strehimoret'), qente = lexo('qente'), dergesat = lexo('dergesat');

const $ = (id) => document.getElementById(id);
const esc = (s) => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

function shkruaj(metoda, rruga, pergjigja, ok) {
  const koha = new Date().toLocaleTimeString();
  $('logu').innerHTML = `<span class="${ok ? 'ok' : 'gab'}">[${koha}] ${metoda} ${rruga}\n${esc(JSON.stringify(pergjigja, null, 1))}</span>\n\n` + $('logu').innerHTML;
}

async function api(metoda, rruga, trupi) {
  const r = await fetch(rruga, {
    method: metoda,
    headers: { 'X-Api-Token': $('token').value, 'Content-Type': 'application/json' },
    body: trupi ? JSON.stringify(trupi) : undefined,
  });
  const te = await r.json().catch(() => ({ gabim: 'Përgjigje e pavlefshme nga serveri' }));
  shkruaj(metoda, rruga, te, r.ok);
  if (!r.ok) { alert(te.gabim || 'Gabim'); throw new Error(te.gabim); }
  return te;
}

function mbushListat() {
  document.querySelectorAll('.sel-ushqim').forEach(s => s.innerHTML = ushqimet.map(u => `<option value="${u.id}">#${u.id} ${esc(u.lloji)}</option>`).join(''));
  document.querySelectorAll('.sel-streh').forEach(s => s.innerHTML = strehimoret.map(x => `<option value="${x.id}">#${x.id} ${esc(x.emri)}</option>`).join(''));
  $('t_qen').innerHTML = qente.map(q => `<tr><td>${q.id}</td><td>${esc(q.emri)}</td><td>${q.racion ?? '-'} g</td></tr>`).join('');
  $('t_dergesa').innerHTML = dergesat.map(d => `<tr><td>${d.id}</td><td>${d.statusi}</td><td>${
    d.statusi === 'e_planifikuar' ? `<button onclick="statusi(${d.id},'ne_rruge')">Nis (ne_rruge)</button>` :
    d.statusi === 'ne_rruge' ? `<button onclick="statusi(${d.id},'e_dorezuar')">Dorëzo</button>` : '✓'}</td></tr>`).join('');
}

function ndryshoTipin() {
  const kompani = $('d_tipi').value === 'kompani';
  $('l_mbiemri').style.display = kompani ? 'none' : '';
  $('l_fiskal').style.display = kompani ? '' : 'none';
}

async function shtoUshqim() {
  const te = { lloji: $('u_lloji').value, njesia: $('u_njesia').value, cmimi_per_kg: +$('u_cmimi').value };
  const r = await api('POST', '/ushqime', te);
  ushqimet.push({ id: r.id, lloji: te.lloji }); ruaj('ushqimet', ushqimet); mbushListat(); rifreskoStokun();
}

async function regjistroDhurim() {
  const donator = { tipi: $('d_tipi').value, emri: $('d_emri').value, kontakti: $('d_kontakti').value };
  if (donator.tipi === 'individ') donator.mbiemri = $('d_mbiemri').value; else donator.numri_fiskal = $('d_fiskal').value;
  const r = await api('POST', '/dhurime', {
    donator, ushqim_id: +$('d_ushqim').value, sasia: +$('d_sasia').value, skadenca: $('d_skadenca').value, prag_minimal: +$('d_prag').value,
  });
  if (r.kerkesa_qe_plotesohen?.length) alert('Tani mund të plotësohen kërkesat: #' + r.kerkesa_qe_plotesohen.join(', #'));
  rifreskoStokun(); rifreskoKerkesat();
}

async function rifreskoStokun() {
  const rreshtat = [];
  for (const u of ushqimet) {
    const r = await api('GET', '/stok/' + u.id);
    rreshtat.push(`<tr><td>${u.id}</td><td>${esc(u.lloji)}</td><td>${r.sasia_totale} kg</td></tr>`);
  }
  $('t_stok').innerHTML = rreshtat.join('');
}

async function shtoStrehimore() {
  const te = { emri: $('s_emri').value, adresa: $('s_adresa').value, kapaciteti: +$('s_kap').value, kontakti: $('s_kontakti').value || null };
  const r = await api('POST', '/strehimore', te);
  strehimoret.push({ id: r.id, emri: te.emri }); ruaj('strehimoret', strehimoret); mbushListat();
}

async function shtoQen() {
  const te = { strehimore_id: +$('q_streh').value, emri: $('q_emri').value, pesha: +$('q_pesha').value, mosha: +$('q_mosha').value, kushte: $('q_kushte').value || null };
  const r = await api('POST', '/qen', te);
  const rac = await api('GET', `/qen/${r.id}/racion`);
  qente.push({ id: r.id, emri: te.emri, racion: rac.gram_ne_dite }); ruaj('qente', qente); mbushListat();
}

async function krijoKerkese() {
  await api('POST', '/kerkesa', { strehimore_id: +$('k_streh').value, artikujt: [{ ushqim_id: +$('k_ushqim').value, sasia: +$('k_sasia').value }] });
  rifreskoKerkesat();
}

async function rifreskoKerkesat() {
  const lista = await api('GET', '/kerkesa/te-hapura');
  const emri = (id) => (strehimoret.find(s => s.id === id) || {}).emri || ('#' + id);
  const ushqimi = (id) => (ushqimet.find(u => u.id === id) || {}).lloji || ('#' + id);
  $('t_kerkesa').innerHTML = lista.map(k => `<tr><td><input type="checkbox" value="${k.id}" class="zgjedh"></td><td>${k.id}</td><td>${esc(emri(k.strehimore_id))}</td><td>${k.data}</td><td>${
    k.artikujt.map(a => `${a.sasia} kg ${esc(ushqimi(a.ushqim_id))}`).join(', ')}</td></tr>`).join('') || '<tr><td colspan="5">Nuk ka kërkesa të hapura.</td></tr>';
}

async function krijoDergese() {
  const ids = [...document.querySelectorAll('.zgjedh:checked')].map(c => +c.value);
  if (!ids.length) return alert('Zgjidhni të paktën një kërkesë.');
  const r = await api('POST', '/dergese', { kerkesat: ids });
  dergesat.push({ id: r.id, statusi: 'e_planifikuar' }); ruaj('dergesat', dergesat);
  mbushListat(); rifreskoKerkesat(); rifreskoStokun();
}

async function statusi(id, s) {
  await api('POST', `/dergese/${id}/status`, { statusi: s });
  dergesat.find(d => d.id === id).statusi = s; ruaj('dergesat', dergesat); mbushListat();
}

$('d_skadenca').value = new Date(Date.now() + 90 * 864e5).toISOString().slice(0, 10);
mbushListat();
if (ushqimet.length) rifreskoStokun();
if (strehimoret.length) rifreskoKerkesat();
