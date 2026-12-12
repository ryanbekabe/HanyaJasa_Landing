// Pencarian & saringan kategori (tanpa JS semua kartu tetap tampil)
(function () {
  'use strict';
  var saring = document.getElementById('saring');
  var kisi = document.getElementById('kisi');
  if (!saring || !kisi) return;
  var cari = document.getElementById('cari');
  var kosong = document.getElementById('tidakAda');
  var kartu = Array.prototype.slice.call(kisi.querySelectorAll('.kartu'));
  var tombol = Array.prototype.slice.call(saring.querySelectorAll('[data-kat]'));
  var kat = '';
  saring.hidden = false;

  function terapkan() {
    var kata = (cari.value || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
    var tampil = 0;
    kartu.forEach(function (k) {
      var cocokKat = !kat || (kat === 'gratis' ? k.dataset.gratis === '1' : k.dataset.kat === kat);
      var teks = k.dataset.teks;
      var cocokKata = kata.every(function (w) { return teks.indexOf(w) !== -1; });
      var ok = cocokKat && cocokKata;
      k.hidden = !ok;
      if (ok) tampil++;
    });
    kosong.hidden = tampil > 0;
  }

  tombol.forEach(function (b) {
    b.addEventListener('click', function () {
      kat = b.dataset.kat;
      tombol.forEach(function (x) { x.classList.toggle('aktif', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      terapkan();
    });
  });
  cari.addEventListener('input', terapkan);

  // ?cari=... di URL (mis. dari tautan promosi)
  var q = new URLSearchParams(location.search).get('cari');
  if (q) { cari.value = q; terapkan(); }
})();
