// Uji pencarian & saringan kategori pada halaman langsung.
// Jalankan: NODE_PATH=<folder node_modules berisi jsdom> node uji/uji_saring.js [url]
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const url = process.argv[2] || 'https://hanyajasa.my.id/';
let lulus = 0, gagal = 0;
const cek = (nama, ok) => { ok ? lulus++ : gagal++; console.log((ok ? 'LULUS ' : 'GAGAL ') + nama); };
(async () => {
  const html = await (await fetch(url)).text();
  const dom = new JSDOM(html, { url, runScripts: 'outside-only' });
  const w = dom.window, d = w.document;
  w.eval(fs.readFileSync(path.join(__dirname, '../public/aset/app.js'), 'utf8'));
  const tampil = () => [...d.querySelectorAll('#kisi .kartu')].filter(k => !k.hidden);
  const semua = d.querySelectorAll('#kisi .kartu').length;
  cek('kartu layanan ada (' + semua + ')', semua > 0);
  cek('panel saring muncul saat JS aktif', !d.getElementById('saring').hidden);
  const cari = d.getElementById('cari');
  cari.value = 'pdf'; cari.dispatchEvent(new w.Event('input'));
  cek('cari "pdf" menyaring', tampil().length > 0 && tampil().length < semua && tampil().every(k => k.dataset.teks.includes('pdf')));
  cari.value = 'zzzqqq'; cari.dispatchEvent(new w.Event('input'));
  cek('tidak ada hasil → pesan kosong tampil', tampil().length === 0 && !d.getElementById('tidakAda').hidden);
  cari.value = ''; cari.dispatchEvent(new w.Event('input'));
  const btn = [...d.querySelectorAll('.cip button')];
  const sekolah = btn.find(b => b.dataset.kat === 'Sekolah & Madrasah');
  sekolah.click();
  cek('chip Sekolah: jumlah cocok dengan angka chip', tampil().length === parseInt(sekolah.querySelector('span').textContent, 10) && tampil().every(k => k.dataset.kat === 'Sekolah & Madrasah'));
  const gratis = btn.find(b => b.dataset.kat === 'gratis'); gratis.click();
  cek('chip Gratis', tampil().length === parseInt(gratis.querySelector('span').textContent, 10) && tampil().every(k => k.dataset.gratis === '1'));
  btn[0].click();
  cek('chip Semua mengembalikan semua', tampil().length === semua);
  cek('semua tautan layanan https', [...d.querySelectorAll('#kisi a')].every(a => a.href.startsWith('https://')));
  console.log(`\n${lulus} lulus, ${gagal} gagal`);
  process.exit(gagal ? 1 : 0);
})();
