# HanyaJasa Landing (hanyajasa.my.id)

Landing page https://hanyajasa.my.id/ yang **otomatis** menampilkan semua layanan aktif dari www.hanyajasa.com.
Tambah/ubah layanan cukup lewat admin www.hanyajasa.com; landing page ikut berubah paling lambat 3 jam. Ingin langsung tampil: `sudo rm /var/cache/hanyajasa-landing/layanan.json`.

## Cara kerja
- Sumber data: `GET https://www.hanyajasa.com/api/layanan` (berkas `api/layanan.php` di situs hanyajasa.com).
  - `?lengkap=1` menyertakan teks lengkap, `?slug=<slug>` satu layanan. Publik, baca-saja, CORS `*`, cache 5 menit + ETag.
- `lib/data.php` mengambil API dan menyimpannya di `/var/cache/hanyajasa-landing/layanan.json` selama 3 jam (jawaban API dikompres gzip).
  Bila API gagal, cache lama tetap dipakai (dicoba lagi tiap 1 menit).
- Urutan: layanan sorotan beranda hanyajasa.com dulu, lalu sisanya. 6 sorotan pertama yang bergambar tampil besar.
- Kategori (Sekolah & Madrasah, Usaha & Organisasi, Server & Jaringan, Alat & API, Lainnya) disimpulkan dari slug: `kategori()` di `lib/data.php`.
- Tanpa JS semua kartu tetap tampil; `aset/app.js` menambah pencarian & saringan kategori (`?cari=absensi` juga bisa).

## Pasang / perbarui
```bash
sudo bash install.sh      # salin ke /var/www/html/web/hanyajasa.my.id, vhost + SSL (hanyajasa.my.id & www)
```

## Uji
```bash
NODE_PATH=/path/ke/node_modules node uji/uji_saring.js https://hanyajasa.my.id/
```
