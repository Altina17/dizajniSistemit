let ushqimet = [];
let strehimoret = [];
let ushqimNeNdryshim = null;
let strehimoreNeNdryshim = null;

const $ = (id) => document.getElementById(id);
const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const bosh = (kolona, teksti) => `<tr><td class="bosh" colspan="${kolona}">${teksti}</td></tr>`;
const STATUSET = { e_planifikuar: 'E planifikuar', ne_rruge: 'Në rrugë', e_dorezuar: 'E dorëzuar' };

let kohaNjoftimit;
function njofto(teksti, ok = true) {
  const n = $('njoftim');
  n.textContent = teksti;
  n.className = 'shfaq ' + (ok ? 'ok' : 'gab');
  clearTimeout(kohaNjoftimit);
  kohaNjoftimit = setTimeout(() => (n.className = ''), 3500);
}

async function api(metoda, rruga, trupi) {
  let r;
  try {
    r = await fetch(rruga, {
      method: metoda,
      headers: { 'Content-Type': 'application/json' },
      body: trupi ? JSON.stringify(trupi) : undefined,
    });
  } catch (e) {
    njofto('Serveri nuk përgjigjet. A është ndezur php -S localhost:8000 -t public?', false);
    throw e;
  }
  const te = await r.json().catch(() => ({ gabim: 'Serveri ktheu përgjigje të pavlefshme.' }));
  if (!r.ok) {
    njofto(te.gabim || 'Ndodhi një gabim.', false);
    throw new Error(te.gabim);
  }
  return te;
}

function mungon(...fushat) {
  if (fushat.some((f) => f === '' || f === null || Number.isNaN(f))) {
    njofto('Plotësoni të gjitha fushat.', false);
    return true;
  }
  return false;
}

document.querySelectorAll('.tab').forEach((b) =>
  b.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach((x) => x.classList.toggle('aktiv', x === b));
    document.querySelectorAll('.faqe').forEach((f) => f.classList.toggle('aktive', f.id === 'faqe-' + b.dataset.faqe));
  })
);

function mbushZgjedhjet() {
  document.querySelectorAll('.sel-ushqim').forEach((s) => (s.innerHTML = ushqimet.map((u) => `<option value="${u.id}">${esc(u.lloji)}</option>`).join('')));
  document.querySelectorAll('.sel-streh').forEach((s) => (s.innerHTML = strehimoret.map((x) => `<option value="${x.id}">${esc(x.emri)}</option>`).join('')));
}

const emriUshqimit = (id) => (ushqimet.find((u) => u.id === id) || {}).lloji || '#' + id;
const emriStrehimores = (id) => (strehimoret.find((s) => s.id === id) || {}).emri || '#' + id;

async function ngarkoUshqimet() {
  ushqimet = await api('GET', '/ushqime');
  $('t_ushqimet').innerHTML =
    ushqimet
      .map(
        (u) => `<tr>
          <td>${u.id}</td>
          <td><strong>${esc(u.lloji)}</strong></td>
          <td>${esc(u.njesia)}</td>
          <td>${Number(u.cmimi_per_kg).toFixed(2)} €</td>
          <td>${u.sasia_totale} ${esc(u.njesia)}</td>
          <td class="veprime">
            <button class="btn btn-dyte btn-vogel" onclick="ndryshoUshqimin(${u.id})">Ndrysho</button>
            <button class="btn btn-fshi btn-vogel" onclick="fshiUshqimin(${u.id})">Fshi</button>
          </td>
        </tr>`
      )
      .join('') || bosh(6, 'Ende nuk ka ushqime.');
  mbushZgjedhjet();
}

function ndryshoUshqimin(id) {
  const u = ushqimet.find((x) => x.id === id);
  ushqimNeNdryshim = id;
  $('u_titulli').textContent = 'Ndrysho ushqimin #' + id;
  $('u_lloji').value = u.lloji;
  $('u_njesia').value = u.njesia;
  $('u_cmimi').value = u.cmimi_per_kg;
  $('u_anulo').classList.remove('fshehur');
}

function pastroUshqimin() {
  ushqimNeNdryshim = null;
  $('u_titulli').textContent = 'Shto ushqim';
  $('u_lloji').value = '';
  $('u_njesia').value = 'kg';
  $('u_cmimi').value = 0;
  $('u_anulo').classList.add('fshehur');
}

async function ruajUshqimin() {
  const te = { lloji: $('u_lloji').value.trim(), njesia: $('u_njesia').value.trim() || 'kg', cmimi_per_kg: Number($('u_cmimi').value || 0) };
  if (mungon(te.lloji)) return;
  if (ushqimNeNdryshim) {
    await api('PUT', '/ushqime/' + ushqimNeNdryshim, te);
    njofto('Ushqimi u përditësua.');
  } else {
    await api('POST', '/ushqime', te);
    njofto('Ushqimi u shtua.');
  }
  pastroUshqimin();
  await ngarkoUshqimet();
}

async function fshiUshqimin(id) {
  if (!confirm(`Ta fshij ushqimin "${emriUshqimit(id)}"?`)) return;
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
  const tipi = $('d_tipi').value;
  const donator = { tipi, emri: $('d_emri').value.trim(), kontakti: $('d_kontakti').value.trim() };
  if (tipi === 'individ') donator.mbiemri = $('d_mbiemri').value.trim();
  else donator.numri_fiskal = $('d_fiskal').value.trim();
  const te = { donator, ushqim_id: Number($('d_ushqim').value), sasia: Number($('d_sasia').value), skadenca: $('d_skadenca').value, prag_minimal: 0 };
  if (mungon(donator.emri, donator.kontakti, $('d_ushqim').value, $('d_sasia').value, te.skadenca)) return;
  await api('POST', '/dhurime', te);
  njofto('Dhurimi u regjistrua dhe u shtua në stok.');
  ['d_emri', 'd_mbiemri', 'd_fiskal', 'd_kontakti', 'd_sasia'].forEach((id) => ($(id).value = ''));
  await ngarkoUshqimet();
}

async function ngarkoStrehimoret() {
  strehimoret = await api('GET', '/strehimore');
  $('t_strehimoret').innerHTML =
    strehimoret
      .map(
        (s) => `<tr>
          <td>${s.id}</td>
          <td><strong>${esc(s.emri)}</strong></td>
          <td>${esc(s.adresa)}</td>
          <td>${s.kapaciteti}</td>
          <td>${esc(s.kontakti || '-')}</td>
          <td class="veprime">
            <button class="btn btn-dyte btn-vogel" onclick="ndryshoStrehimoren(${s.id})">Ndrysho</button>
            <button class="btn btn-fshi btn-vogel" onclick="fshiStrehimoren(${s.id})">Fshi</button>
          </td>
        </tr>`
      )
      .join('') || bosh(6, 'Ende nuk ka strehimore.');
  mbushZgjedhjet();
}

function ndryshoStrehimoren(id) {
  const s = strehimoret.find((x) => x.id === id);
  strehimoreNeNdryshim = id;
  $('s_titulli').textContent = 'Ndrysho strehimoren #' + id;
  $('s_emri').value = s.emri;
  $('s_adresa').value = s.adresa;
  $('s_kap').value = s.kapaciteti;
  $('s_kontakti').value = s.kontakti || '';
  $('s_anulo').classList.remove('fshehur');
}

function pastroStrehimoren() {
  strehimoreNeNdryshim = null;
  $('s_titulli').textContent = 'Shto strehimore';
  ['s_emri', 's_adresa', 's_kap', 's_kontakti'].forEach((id) => ($(id).value = ''));
  $('s_anulo').classList.add('fshehur');
}

async function ruajStrehimoren() {
  const te = { emri: $('s_emri').value.trim(), adresa: $('s_adresa').value.trim(), kapaciteti: Number($('s_kap').value), kontakti: $('s_kontakti').value.trim() || null };
  if (mungon(te.emri, te.adresa, $('s_kap').value)) return;
  if (strehimoreNeNdryshim) {
    await api('PUT', '/strehimore/' + strehimoreNeNdryshim, te);
    njofto('Strehimorja u përditësua.');
  } else {
    await api('POST', '/strehimore', te);
    njofto('Strehimorja u shtua.');
  }
  pastroStrehimoren();
  await ngarkoStrehimoret();
}

async function fshiStrehimoren(id) {
  if (!confirm(`Ta fshij strehimoren "${emriStrehimores(id)}"?`)) return;
  await api('DELETE', '/strehimore/' + id);
  njofto('Strehimorja u fshi.');
  await ngarkoStrehimoret();
}

async function ngarkoKerkesat() {
  const kerkesat = await api('GET', '/kerkesa/te-hapura');
  $('t_kerkesat').innerHTML =
    kerkesat
      .map(
        (k) => `<tr>
          <td><input type="checkbox" class="zgjedh" value="${k.id}"></td>
          <td>${k.id}</td>
          <td>${esc(emriStrehimores(k.strehimore_id))}</td>
          <td>${k.data}</td>
          <td>${k.artikujt.map((a) => `${a.sasia} kg ${esc(emriUshqimit(a.ushqim_id))}`).join(', ')}</td>
        </tr>`
      )
      .join('') || bosh(5, 'Nuk ka kërkesa të hapura.');
}

async function krijoKerkese() {
  const te = { strehimore_id: Number($('k_streh').value), artikujt: [{ ushqim_id: Number($('k_ushqim').value), sasia: Number($('k_sasia').value) }] };
  if (mungon($('k_streh').value, $('k_ushqim').value, $('k_sasia').value)) return;
  await api('POST', '/kerkesa', te);
  njofto('Kërkesa u krijua.');
  $('k_sasia').value = '';
  await ngarkoKerkesat();
}

async function krijoDergese() {
  const ids = [...document.querySelectorAll('.zgjedh:checked')].map((c) => Number(c.value));
  if (!ids.length) return njofto('Zgjidhni të paktën një kërkesë.', false);
  await api('POST', '/dergese', { kerkesat: ids });
  njofto('Dërgesa u krijua dhe stoku u zbrit.');
  await Promise.all([ngarkoKerkesat(), ngarkoDergesat(), ngarkoUshqimet()]);
}

async function ngarkoDergesat() {
  const dergesat = await api('GET', '/dergesa');
  $('t_dergesat').innerHTML =
    dergesat
      .map((d) => {
        let butoni = '';
        if (d.statusi === 'e_planifikuar') butoni = `<button class="btn btn-vogel" onclick="ndryshoStatusin(${d.id}, 'ne_rruge')">Nis</button>`;
        if (d.statusi === 'ne_rruge') butoni = `<button class="btn btn-vogel" onclick="ndryshoStatusin(${d.id}, 'e_dorezuar')">Dorëzuar</button>`;
        return `<tr>
          <td>${d.id}</td>
          <td>${d.data}</td>
          <td><span class="status s-${d.statusi}">${STATUSET[d.statusi] || d.statusi}</span></td>
          <td class="veprime">${butoni}</td>
        </tr>`;
      })
      .join('') || bosh(4, 'Ende nuk ka dërgesa.');
}

async function ndryshoStatusin(id, statusi) {
  await api('POST', `/dergese/${id}/status`, { statusi });
  njofto('Statusi u ndryshua.');
  await ngarkoDergesat();
}

async function fillo() {
  $('d_skadenca').value = new Date(Date.now() + 90 * 864e5).toISOString().slice(0, 10);
  try {
    await ngarkoUshqimet();
    await ngarkoStrehimoret();
    await Promise.all([ngarkoKerkesat(), ngarkoDergesat()]);
  } catch (e) {}
}

window.addEventListener('unhandledrejection', (e) => e.preventDefault());
fillo();