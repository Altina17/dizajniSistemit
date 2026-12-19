let ushqimet = [], strehimoret = [], qente = [], kerkesat = [], dergesat = [];
let ushqimNeNdryshim = null, strehimoreNeNdryshim = null;
let token = sessionStorage.getItem('paw_token') || '';
let roli = sessionStorage.getItem('paw_roli') || '';

const $ = (id) => document.getElementById(id);
const esc = (s) => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const eshteAdmin = () => roli === 'administrator';
const STATUSET = { e_re: 'E re', e_planifikuar: 'E planifikuar', e_plotesuar: 'E plotësuar', ne_rruge: 'Në rrugë', e_dorezuar: 'E dorëzuar' };
const status = (s) => `<span class="status s-${s}">${STATUSET[s] || s}</span>`;
const bosh = (kolona, teksti) => `<tr><td class="bosh" colspan="${kolona}">${teksti}</td></tr>`;

let kohaNjoftimit;
function njofto(teksti, ok = true) {
  const n = $('njoftim');
  n.textContent = teksti;
  n.className = 'shfaq ' + (ok ? 'ok' : 'gab');
  clearTimeout(kohaNjoftimit);
  kohaNjoftimit = setTimeout(() => n.className = '', 3500);
}

const hapDialog = (id) => $(id).showModal();
const mbyll = (id) => $(id).close();

function konfirmo(teksti) {
  return new Promise((zgjidh) => {
    $('konfirmo_teksti').textContent = teksti;
    $('konfirmo_po').onclick = () => { mbyll('dlg_konfirmo'); zgjidh(true); };
    $('dlg_konfirmo').onclose = () => zgjidh(false);
    hapDialog('dlg_konfirmo');
  });
}

async function api(metoda, rruga, trupi) {
  const r = await fetch(rruga, {
    method: metoda,
    headers: { 'X-Api-Token': token, 'Content-Type': 'application/json' },
    body: trupi ? JSON.stringify(trupi) : undefined,
  });
  const te = await r.json().catch(() => ({ gabim: 'Përgjigje e pavlefshme nga serveri.' }));
  if (r.status === 401) dil();
  if (!r.ok) { njofto(te.gabim || 'Ndodhi një gabim.', false); throw new Error(te.gabim); }
  return te;
}

const TITUJT = {
  paneli: 'Paneli', ushqimet: 'Ushqimet dhe stoku', dhurimet: 'Dhurimet', strehimoret: 'Strehimoret',
  qente: 'Qentë dhe racionet', kerkesat: 'Kërkesat', dergesat: 'Dërgesat',
};

function shko(faqja) {
  document.querySelectorAll('.nav').forEach(b => b.classList.toggle('aktiv', b.dataset.faqe === faqja));
  document.querySelectorAll('.faqe').forEach(f => f.classList.toggle('aktive', f.id === 'faqe-' + faqja));
  $('titulli').textContent = TITUJT[faqja];
}
document.querySelectorAll('.nav').forEach(b => b.addEventListener('click', () => shko(b.dataset.faqe)));

const emriStrehimores = (id) => (strehimoret.find(s => s.id === id) || {}).emri || ('#' + id);
const emriUshqimit = (id) => (ushqimet.find(u => u.id === id) || {}).lloji || ('#' + id);

function mbushZgjedhjet() {
  document.querySelectorAll('.sel-ushqim').forEach(s => s.innerHTML = ushqimet.map(u => `<option value="${u.id}">${esc(u.lloji)}</option>`).join(''));
  document.querySelectorAll('.sel-streh').forEach(s => s.innerHTML = strehimoret.map(x => `<option value="${x.id}">${esc(x.emri)}</option>`).join(''));
}

function rifreskoPanelin() {
  $('st_stok').textContent = ushqimet.reduce((t, u) => t + u.sasia_totale, 0).toLocaleString('sq') + ' kg';
  $('st_streh').textContent = strehimoret.length;
  $('st_kerk').textContent = kerkesat.length;
  const aktive = dergesat.filter(d => d.statusi !== 'e_dorezuar');
  $('st_derg').textContent = aktive.length;
  $('p_kerkesat').innerHTML = kerkesat.slice(0, 6).map(k => `<tr><td>${k.id}</td><td>${esc(emriStrehimores(k.strehimore_id))}</td><td>${artikujt(k)}</td></tr>`).join('') || bosh(3, 'Nuk ka kërkesa të hapura.');
  $('p_dergesat').innerHTML = aktive.slice(0, 6).map(d => `<tr><td>${d.id}</td><td>${d.data}</td><td>${status(d.statusi)}</td></tr>`).join('') || bosh(3, 'Nuk ka dërgesa aktive.');
}

async function ngarkoUshqimet() {
  ushqimet = await api('GET', '/ushqime');
  $('t_ushqimet').innerHTML = ushqimet.map(u => `<tr>
      <td>${u.id}</td><td><strong>${esc(u.lloji)}</strong></td><td>${esc(u.njesia)}</td><td>${Number(u.cmimi_per_kg).toFixed(2)} €</td>
      <td>${u.sasia_totale > 0 ? u.sasia_totale + ' ' + esc(u.njesia) : '<span class="status s-mbaruar">Mbaroi</span>'}</td>
      <td class="veprime vetem-admin">
        <button class="btn btn-vogel btn-lidhje" onclick="hapUshqimin(${u.id})">Ndrysho</button>
        <button class="btn btn-vogel btn-lidhje btn-fshi" onclick="fshiUshqim(${u.id})">Fshi</button>
      </td></tr>`).join('') || bosh(6, 'Ende nuk ka ushqime. Shtoni të parin me "+ Shto ushqim".');
  mbushZgjedhjet();
  rifreskoPanelin();
}

function hapUshqimin(id = null) {
  const u = ushqimet.find(x => x.id === id);
  ushqimNeNdryshim = id;
  $('u_titulli').textContent = u ? `Ndrysho ushqimin #${id}` : 'Shto ushqim';
  $('u_lloji').value = u ? u.lloji : '';
  $('u_njesia').value = u ? u.njesia : 'kg';
  $('u_cmimi').value = u ? u.cmimi_per_kg : 0;
  hapDialog('dlg_ushqim');
}

async function ruajUshqimin() {
  const te = { lloji: $('u_lloji').value.trim(), njesia: $('u_njesia').value.trim() || 'kg', cmimi_per_kg: +$('u_cmimi').value };
  if (ushqimNeNdryshim) await api('PUT', '/ushqime/' + ushqimNeNdryshim, te);
  else await api('POST', '/ushqime', te);
  njofto(ushqimNeNdryshim ? 'Ushqimi u përditësua.' : 'Ushqimi u shtua.');
  mbyll('dlg_ushqim');
  await ngarkoUshqimet();
}

async function fshiUshqim(id) {
  if (!await konfirmo(`A jeni të sigurt që doni ta fshini ushqimin "${emriUshqimit(id)}"?`)) return;
  await api('DELETE', '/ushqime/' + id);
  njofto('Ushqimi u fshi.');
  await ngarkoUshqimet();
}

function ndryshoTipin() {
  const kompani = $('d_tipi').value === 'kompani';
  $('l_mbiemri').classList.toggle('fshehur', kompani);
  $('l_fiskal').classList.toggle('fshehur', !kompani);
}

async function regjistroDhurim() {
  const donator = { tipi: $('d_tipi').value, emri: $('d_emri').value.trim(), kontakti: $('d_kontakti').value.trim() };
  if (donator.tipi === 'individ') donator.mbiemri = $('d_mbiemri').value.trim(); else donator.numri_fiskal = $('d_fiskal').value.trim();
  const r = await api('POST', '/dhurime', {
    donator, ushqim_id: +$('d_ushqim').value, sasia: +$('d_sasia').value, skadenca: $('d_skadenca').value, prag_minimal: +$('d_prag').value,
  });
  njofto(r.kerkesa_qe_plotesohen?.length
    ? `Dhurimi u regjistrua. Tani mund të plotësohen kërkesat: #${r.kerkesa_qe_plotesohen.join(', #')}.`
    : 'Dhurimi u regjistrua dhe u shtua në stok.');
  ['d_emri', 'd_mbiemri', 'd_fiskal', 'd_kontakti', 'd_sasia'].forEach(id => $(id).value = '');
  await ngarkoUshqimet();
}

async function ngarkoStrehimoret() {
  strehimoret = await api('GET', '/strehimore');
  $('t_strehimoret').innerHTML = strehimoret.map(s => `<tr>
      <td>${s.id}</td><td><strong>${esc(s.emri)}</strong></td><td>${esc(s.adresa)}</td><td>${s.kapaciteti} qen</td><td>${esc(s.kontakti || '–')}</td>
      <td class="veprime vetem-admin">
        <button class="btn btn-vogel btn-lidhje" onclick="hapStrehimoren(${s.id})">Ndrysho</button>
        <button class="btn btn-vogel btn-lidhje btn-fshi" onclick="fshiStrehimore(${s.id})">Fshi</button>
      </td></tr>`).join('') || bosh(6, 'Ende nuk ka strehimore. Shtoni të parën me "+ Shto strehimore".');
  mbushZgjedhjet();
  rifreskoPanelin();
}

function hapStrehimoren(id = null) {
  const s = strehimoret.find(x => x.id === id);
  strehimoreNeNdryshim = id;
  $('s_titulli').textContent = s ? `Ndrysho strehimoren #${id}` : 'Shto strehimore';
  $('s_emri').value = s ? s.emri : '';
  $('s_adresa').value = s ? s.adresa : '';
  $('s_kap').value = s ? s.kapaciteti : '';
  $('s_kontakti').value = s ? (s.kontakti || '') : '';
  hapDialog('dlg_strehimore');
}

async function ruajStrehimoren() {
  const te = { emri: $('s_emri').value.trim(), adresa: $('s_adresa').value.trim(), kapaciteti: +$('s_kap').value, kontakti: $('s_kontakti').value.trim() || null };
  if (strehimoreNeNdryshim) await api('PUT', '/strehimore/' + strehimoreNeNdryshim, te);
  else await api('POST', '/strehimore', te);
  njofto(strehimoreNeNdryshim ? 'Strehimorja u përditësua.' : 'Strehimorja u shtua.');
  mbyll('dlg_strehimore');
  await ngarkoStrehimoret();
  await ngarkoQente();
}

async function fshiStrehimore(id) {
  if (!await konfirmo(`A jeni të sigurt që doni ta fshini strehimoren "${emriStrehimores(id)}"?`)) return;
  await api('DELETE', '/strehimore/' + id);
  njofto('Strehimorja u fshi.');
  await ngarkoStrehimoret();
}

async function ngarkoQente() {
  qente = await api('GET', '/qen');
  $('t_qente').innerHTML = qente.map(q => `<tr>
      <td>${q.id}</td><td><strong>${esc(q.emri)}</strong></td><td>${esc(emriStrehimores(q.strehimore_id))}</td>
      <td>${q.pesha} kg</td><td>${q.mosha} vjeç</td><td>${esc(q.kushte || '–')}</td><td><strong>${q.racioni} g</strong> / ditë</td></tr>`).join('')
    || bosh(7, 'Ende nuk ka qen të regjistruar.');
}

async function shtoQen() {
  const r = await api('POST', '/qen', {
    strehimore_id: +$('q_streh').value, emri: $('q_emri').value.trim(), pesha: +$('q_pesha').value,
    mosha: +$('q_mosha').value, kushte: $('q_kushte').value.trim() || null,
  });
  const racioni = await api('GET', `/qen/${r.id}/racion`);
  njofto(`Qeni u regjistrua. Racioni ditor: ${racioni.gram_ne_dite} g.`);
  ['q_emri', 'q_pesha', 'q_mosha', 'q_kushte'].forEach(id => $(id).value = '');
  mbyll('dlg_qen');
  await ngarkoQente();
}

const artikujt = (k) => k.artikujt.map(a => `${a.sasia} kg ${esc(emriUshqimit(a.ushqim_id))}`).join(', ');

async function ngarkoKerkesat() {
  kerkesat = await api('GET', '/kerkesa/te-hapura');
  $('t_kerkesat').innerHTML = kerkesat.map(k => `<tr>
      <td class="vetem-admin"><input type="checkbox" class="zgjedh" value="${k.id}"></td>
      <td>${k.id}</td><td>${esc(emriStrehimores(k.strehimore_id))}</td><td>${k.data}</td><td>${artikujt(k)}</td><td>${status('e_re')}</td></tr>`).join('')
    || bosh(6, 'Nuk ka kërkesa të hapura.');
  rifreskoPanelin();
}

async function krijoKerkese() {
  await api('POST', '/kerkesa', { strehimore_id: +$('k_streh').value, artikujt: [{ ushqim_id: +$('k_ushqim').value, sasia: +$('k_sasia').value }] });
  njofto('Kërkesa u krijua.');
  $('k_sasia').value = '';
  mbyll('dlg_kerkese');
  await ngarkoKerkesat();
}

async function krijoDergese() {
  const ids = [...document.querySelectorAll('.zgjedh:checked')].map(c => +c.value);
  if (!ids.length) return njofto('Zgjidhni të paktën një kërkesë.', false);
  await api('POST', '/dergese', { kerkesat: ids });
  njofto('Dërgesa u krijua dhe stoku u zbrit.');
  await Promise.all([ngarkoDergesat(), ngarkoKerkesat(), ngarkoUshqimet()]);
}

async function ngarkoDergesat() {
  dergesat = await api('GET', '/dergesa');
  $('t_dergesat').innerHTML = dergesat.map(d => `<tr>
      <td>${d.id}</td><td>${d.data}</td><td>${status(d.statusi)}</td>
      <td class="veprime vetem-admin">${
        d.statusi === 'e_planifikuar' ? `<button class="btn btn-vogel btn-kryesor" onclick="ndryshoStatusin(${d.id}, 'ne_rruge')">Nis dërgesën</button>` :
        d.statusi === 'ne_rruge' ? `<button class="btn btn-vogel btn-kryesor" onclick="ndryshoStatusin(${d.id}, 'e_dorezuar')">Shëno si të dorëzuar</button>` : ''}</td></tr>`).join('')
    || bosh(4, 'Ende nuk ka dërgesa.');
  rifreskoPanelin();
}

async function ndryshoStatusin(id, statusi) {
  await api('POST', `/dergese/${id}/status`, { statusi });
  njofto(statusi === 'ne_rruge' ? 'Dërgesa u nis.' : 'Dërgesa u dorëzua.');
  await ngarkoDergesat();
}


async function hyr() {
  const r = await fetch('/hyrja', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ perdoruesi: $('h_perdoruesi').value.trim(), fjalekalimi: $('h_fjalekalimi').value }),
  });
  const te = await r.json().catch(() => ({}));
  if (!r.ok) return njofto(te.gabim || 'Hyrja dështoi.', false);
  token = te.token; roli = te.roli;
  sessionStorage.setItem('paw_token', token);
  sessionStorage.setItem('paw_roli', roli);
  sessionStorage.setItem('paw_perdoruesi', te.perdoruesi);
  $('h_fjalekalimi').value = '';
  hap();
}

function dil() {
  token = ''; roli = '';
  ['paw_token', 'paw_roli', 'paw_perdoruesi'].forEach(k => sessionStorage.removeItem(k));
  document.body.className = '';
}

async function hap() {
  const emri = sessionStorage.getItem('paw_perdoruesi') || '';
  document.body.className = 'hyre' + (eshteAdmin() ? '' : ' staf');
  $('info_emri').textContent = emri;
  $('info_roli').textContent = eshteAdmin() ? 'Administrator' : 'Staf i strehimores';
  $('avatar').textContent = emri.charAt(0).toUpperCase();
  shko('paneli');
  try {
    await ngarkoUshqimet();
    await ngarkoStrehimoret();
    await Promise.all([ngarkoQente(), ngarkoKerkesat(), ngarkoDergesat()]);
  } catch (e) { /* gabimi shfaqet te njoftimi */ }
}

$('d_skadenca').value = new Date(Date.now() + 90 * 864e5).toISOString().slice(0, 10);
if (token) hap();


window.addEventListener('unhandledrejection', (e) => e.preventDefault());