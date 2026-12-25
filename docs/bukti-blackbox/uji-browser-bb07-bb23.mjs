// Uji browser BB-07 dan BB-23 ke server lokal terisolasi (127.0.0.1:8001, DB iwkbu_bbweb).
import puppeteer from 'puppeteer-core';
import fs from 'fs';
const BASE = 'http://127.0.0.1:8001';
const OUT = process.argv[2];
fs.mkdirSync(OUT, { recursive: true });
const log = (...a) => console.log(...a);
const browser = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });

async function login(email) {
  const ctx = await browser.createBrowserContext();
  const p = await ctx.newPage();
  await p.setViewport({ width: 1366, height: 900 });
  await p.goto(BASE + '/login', { waitUntil: 'networkidle0' });
  await p.type('#email', email);
  await p.type('#password', 'Rahasia123');
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle0' }), p.click('button[type=submit]')]);
  return p;
}

// ---------- BB-07
const admin = await login('sa@uji.test');
log('admin setelah login:', admin.url());
const showUrl = await admin.evaluate(async () => {
  const token = document.querySelector('meta[name=csrf-token]').content;
  const fd = new FormData();
  fd.append('_token', token); fd.append('company_id', '3'); fd.append('vehicle_ids[]', '4'); fd.append('vehicle_ids[]', '5');
  const r = await fetch('/transaction/billings', { method: 'POST', body: fd });
  return r.url;
});
log('tagihan dibuat, halaman:', showUrl);
await admin.goto(showUrl, { waitUntil: 'networkidle0' });
const before = await admin.$eval('#printArea', el => el.innerText);
log('surat berisi perusahaan/nopol:', before.includes('PO CETAK SUNTING'), before.includes('N-7101-BB'), before.includes('N-7102-BB'));
await admin.screenshot({ path: `${OUT}/BB-07-1-surat-tagihan.png`, fullPage: true });

// Mode edit, lalu ketik suntingan di akhir paragraf pertama surat
await admin.click('#editModeBtn');
const editable = await admin.$eval('#printArea', el => el.getAttribute('contenteditable'));
await admin.evaluate(() => {
  const area = document.getElementById('printArea');
  const target = [...area.querySelectorAll('p, td, div')].find(e => e.innerText.trim().length > 20 && !e.querySelector('table')) || area;
  const range = document.createRange(); range.selectNodeContents(target); range.collapse(false);
  const sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
});
await admin.keyboard.type(' [SUNTINGAN UJI BB-07]');
await admin.click('#editModeBtn');
log('mode edit aktif saat menyunting:', editable);
await admin.screenshot({ path: `${OUT}/BB-07-2-setelah-disunting.png`, fullPage: true });

// Tampilan cetak (CSS @media print) dari surat yang sudah disunting
await admin.pdf({ path: `${OUT}/BB-07-3-tampilan-cetak.pdf`, format: 'A4', printBackground: true });
// Klik Cetak Tagihan: catat isi area cetak tepat saat window.print dipanggil, lalu tutup dialog
await admin.evaluate(() => { window.print = () => { const t = document.getElementById('printArea').innerText; console.log('SAAT_PRINT suntingan=' + t.includes('SUNTINGAN UJI BB-07') + ' perusahaan=' + t.includes('PO CETAK SUNTING') + ' nopol=' + (t.includes('N-7101-BB') && t.includes('N-7102-BB'))); setTimeout(() => window.dispatchEvent(new Event('afterprint')), 300); }; });
admin.on('console', m => { if (m.text().startsWith('SAAT_PRINT')) log(m.text()); });
await admin.click('#printBtn');
await admin.waitForSelector('.swal2-confirm', { visible: true });
await Promise.all([admin.waitForNavigation({ waitUntil: 'networkidle0', timeout: 60000 }), admin.click('.swal2-confirm')]);
log('setelah cetak diarahkan ke:', admin.url());
await admin.goto(BASE + '/transaction/visits/ongoing', { waitUntil: 'networkidle0' });
await new Promise(r => setTimeout(r, 1500));
const ongoing = await admin.evaluate(() => document.body.innerText.includes('PO CETAK SUNTING'));
log('muncul di On Going:', ongoing);
await admin.screenshot({ path: `${OUT}/BB-07-4-on-going.png`, fullPage: true });

// ---------- BB-23
const petugas = await login('petugas@uji.test');
log('petugas setelah login:', petugas.url());
await petugas.screenshot({ path: `${OUT}/BB-23-1-petugas-login.png` });
const upd = await admin.evaluate(async () => {
  const token = document.querySelector('meta[name=csrf-token]').content;
  const fd = new FormData();
  for (const [k, v] of Object.entries({ _token: token, _method: 'PUT', name: 'Petugas Uji', email: 'petugas@uji.test', branch_id: '1', 'roles[]': 'petugas', is_active: '0' })) fd.append(k, v);
  const r = await fetch('/setting/users/2', { method: 'POST', body: fd });
  return r.status + ' ' + r.url;
});
log('admin menonaktifkan petugas:', upd);
await petugas.goto(BASE + '/transaction/visits/ongoing', { waitUntil: 'networkidle0' });
const msg = await petugas.evaluate(() => document.body.innerText.slice(0, 400));
log('petugas setelah dinonaktifkan:', petugas.url(), '|', msg.replace(/\s+/g, ' ').slice(0, 200));
await petugas.screenshot({ path: `${OUT}/BB-23-2-petugas-dikeluarkan.png` });
await browser.close();
