<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib/data.php';
require dirname(__DIR__) . '/lib/ikon.php';

$hasil = data_layanan();
$data = $hasil['data'];

header('Content-Type: text/html; charset=utf-8');
if (!$data) {
    http_response_code(503);
    header('Retry-After: 120');
    header('Cache-Control: no-store');
} else {
    header('Cache-Control: public, max-age=120');
}

$situs = $data['situs'] ?? [];
$namaSitus = $situs['nama'] ?? 'HanyaJasa.Com';
$slogan = $situs['slogan'] ?? 'Berbagi Jasa, Permudah Dunia';
$urlUtama = url_aman($situs['url'] ?? '') ?? 'https://www.hanyajasa.com/';
$wa = array_values(array_filter((array) ($situs['whatsapp'] ?? []), fn($n) => is_string($n) && preg_match('/^\d{9,15}$/', $n)));
$waUtama = $wa[0] ?? '6282254205110';
$email = filter_var($situs['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;

$layanan = $data ? susun_layanan($data) : [];
$sorotan = array_slice(array_values(array_filter($layanan, fn($l) => $l['sorotan'] !== null && $l['gambar'])), 0, 6);
$kategori = [];
foreach ($layanan as $l) {
    $kategori[$l['kategori']] = ($kategori[$l['kategori']] ?? 0) + 1;
}
$urutKategori = ['Sekolah & Madrasah', 'Usaha & Organisasi', 'Server & Jaringan', 'Alat & API', 'Lainnya'];
uksort($kategori, fn($a, $b) => array_search($a, $urutKategori, true) <=> array_search($b, $urutKategori, true));
$jumlahGratis = count(array_filter($layanan, fn($l) => $l['gratis']));

$judul = 'HanyaJasa — ' . count($layanan) . ' layanan digital untuk sekolah, usaha & server';
$deskripsi = 'Kumpulan layanan HanyaJasa: aplikasi madrasah, absensi, kasir, VPN, VPS, alat PDF & API. Banyak yang gratis dan siap pakai tanpa instalasi. Palangka Raya, Kalimantan Tengah.';
$gambarOg = $sorotan[0]['gambar'] ?? null;
$pesanWa = rawurlencode('Halo HanyaJasa, saya ingin bertanya tentang layanan Anda.');
$gaya = '/aset/gaya.css?v=' . (int) @filemtime(__DIR__ . '/aset/gaya.css');
$skrip = '/aset/app.js?v=' . (int) @filemtime(__DIR__ . '/aset/app.js');

function nomor_tampil(string $n): string
{
    $n = '0' . substr($n, 2);
    return substr($n, 0, 4) . '-' . substr($n, 4, 4) . '-' . substr($n, 8);
}

$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $namaSitus,
    'url' => $urlUtama,
    'slogan' => $slogan,
    'contactPoint' => ['@type' => 'ContactPoint', 'telephone' => '+' . $waUtama, 'contactType' => 'customer service', 'availableLanguage' => 'id'],
    'hasOfferCatalog' => [
        '@type' => 'OfferCatalog',
        'name' => 'Layanan HanyaJasa',
        'itemListElement' => array_map(fn($l) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $l['judul'], 'description' => $l['ringkas'], 'url' => $l['tautan']]], $layanan),
    ],
];
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul) ?></title>
<meta name="description" content="<?= e($deskripsi) ?>">
<link rel="canonical" href="https://hanyajasa.my.id/">
<meta property="og:type" content="website">
<meta property="og:url" content="https://hanyajasa.my.id/">
<meta property="og:title" content="<?= e($judul) ?>">
<meta property="og:description" content="<?= e($deskripsi) ?>">
<?php if ($gambarOg): ?><meta property="og:image" content="<?= e($gambarOg) ?>"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<meta name="theme-color" content="#2563eb">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://www.hanyajasa.com">
<link rel="stylesheet" href="<?= e($gaya) ?>">
<script src="<?= e($skrip) ?>" defer></script>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</head>
<body>
<header class="atas">
  <div class="wadah atas-isi">
    <a class="merek" href="/"><img src="/favicon.svg" alt="" width="30" height="30"><span>HanyaJasa<b>.my.id</b></span></a>
    <nav class="nav">
      <a href="#layanan">Layanan</a>
      <a href="#kontak">Kontak</a>
      <a class="tombol kecil" href="https://wa.me/<?= e($waUtama) ?>?text=<?= $pesanWa ?>" rel="noopener" target="_blank"><?= ikon('whatsapp', 18) ?><span>WhatsApp</span></a>
    </nav>
  </div>
</header>

<main>
<section class="pahlawan">
  <div class="wadah">
    <p class="lencana"><?= e($slogan) ?></p>
    <h1>Layanan digital siap pakai untuk <span class="sorot">sekolah, usaha &amp; server</span></h1>
    <p class="pengantar">Dari aplikasi madrasah, absensi, dan kasir sampai VPN, VPS, dan alat PDF. Sebagian besar bisa langsung dipakai di browser tanpa instalasi.</p>
    <div class="aksi">
      <a class="tombol besar" href="#layanan">Lihat semua layanan</a>
      <a class="tombol besar garis" href="https://wa.me/<?= e($waUtama) ?>?text=<?= $pesanWa ?>" rel="noopener" target="_blank">Konsultasi gratis</a>
    </div>
    <?php if ($layanan): ?>
    <dl class="angka">
      <div><dt>Layanan</dt><dd><?= count($layanan) ?></dd></div>
      <div><dt>Bisa gratis</dt><dd><?= $jumlahGratis ?></dd></div>
      <div><dt>Kategori</dt><dd><?= count($kategori) ?></dd></div>
    </dl>
    <?php endif; ?>
  </div>
</section>

<?php if (!$data): ?>
<section class="wadah">
  <div class="kosong">
    <h2>Daftar layanan sedang dimuat ulang</h2>
    <p>Data layanan belum bisa diambil. Silakan buka <a href="<?= e($urlUtama) ?>">www.hanyajasa.com</a> atau coba lagi dalam beberapa menit.</p>
  </div>
</section>
<?php else: ?>

<?php if ($sorotan): ?>
<section class="wadah bagian" aria-labelledby="judul-sorotan">
  <div class="kepala-bagian">
    <h2 id="judul-sorotan">Sorotan</h2>
    <p>Layanan unggulan pilihan HanyaJasa.</p>
  </div>
  <div class="kisi-sorotan">
    <?php foreach ($sorotan as $i => $l): ?>
    <article class="kartu-sorotan<?= $i === 0 ? ' utama' : '' ?>">
      <a class="gambar" href="<?= e($l['tautan']) ?>" rel="noopener" target="_blank" tabindex="-1" aria-hidden="true">
        <img src="<?= e($l['gambar']) ?>" alt="" width="1200" height="630" loading="<?= $i < 2 ? 'eager' : 'lazy' ?>" decoding="async">
      </a>
      <div class="isi">
        <?php if ($l['harga'] !== ''): ?><p class="harga<?= $l['gratis'] ? ' gratis' : '' ?>"><?= e($l['harga']) ?></p><?php endif; ?>
        <h3><a href="<?= e($l['tautan']) ?>" rel="noopener" target="_blank"><?= e($l['judul']) ?></a></h3>
        <p><?= e($l['ringkas']) ?></p>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section id="layanan" class="wadah bagian" aria-labelledby="judul-layanan">
  <div class="kepala-bagian">
    <h2 id="judul-layanan">Semua layanan</h2>
    <p>Diambil otomatis dari <a href="<?= e($urlUtama) ?>">www.hanyajasa.com</a>.</p>
  </div>
  <div class="saring" id="saring" hidden>
    <label class="cari"><?= ikon('cari', 18) ?><span class="sr">Cari layanan</span><input id="cari" type="search" placeholder="Cari layanan, mis. absensi, PDF, VPN…" autocomplete="off"></label>
    <div class="cip" role="group" aria-label="Kategori">
      <button type="button" class="aktif" data-kat="">Semua <span><?= count($layanan) ?></span></button>
      <?php foreach ($kategori as $nama => $n): ?>
      <button type="button" data-kat="<?= e($nama) ?>"><?= e($nama) ?> <span><?= $n ?></span></button>
      <?php endforeach; ?>
      <button type="button" data-kat="gratis">Gratis <span><?= $jumlahGratis ?></span></button>
    </div>
  </div>
  <div class="kisi" id="kisi">
    <?php foreach ($layanan as $l): ?>
    <article class="kartu" data-kat="<?= e($l['kategori']) ?>" data-gratis="<?= $l['gratis'] ? '1' : '0' ?>" data-teks="<?= e(mb_strtolower($l['judul'] . ' ' . $l['ringkas'] . ' ' . $l['harga'] . ' ' . $l['kategori'])) ?>">
      <div class="kepala-kartu">
        <span class="ikon-bulat"><?= ikon((string) ($l['ikon'] ?? 'zap'), 22) ?></span>
        <span class="kat"><?= e($l['kategori']) ?></span>
        <?php if ($l['baru']): ?><span class="baru">Baru</span><?php endif; ?>
      </div>
      <h3><?= e($l['judul']) ?></h3>
      <p class="ringkas"><?= e($l['ringkas']) ?></p>
      <?php if ($l['harga'] !== ''): ?><p class="harga<?= $l['gratis'] ? ' gratis' : '' ?>"><?= e($l['harga']) ?></p><?php endif; ?>
      <div class="tautan">
        <a class="tombol kecil" href="<?= e($l['tautan']) ?>" rel="noopener" target="_blank"><?= e($l['label_tautan'] ?: 'Buka layanan') ?></a>
        <?php if ($l['detail'] && $l['detail'] !== $l['tautan']): ?><a class="tombol kecil garis" href="<?= e($l['detail']) ?>" rel="noopener" target="_blank">Detail</a><?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <p id="tidakAda" class="kosong" hidden>Tidak ada layanan yang cocok. Tanyakan langsung lewat <a href="https://wa.me/<?= e($waUtama) ?>?text=<?= $pesanWa ?>" rel="noopener" target="_blank">WhatsApp</a>, mungkin bisa kami buatkan.</p>
</section>
<?php endif; ?>

<section id="kontak" class="wadah bagian">
  <div class="ajakan">
    <div>
      <h2>Butuh layanan yang belum ada?</h2>
      <p>Kami juga menerima pembuatan aplikasi &amp; website, sewa VPS, dan pengelolaan server. Ceritakan kebutuhan Anda.</p>
    </div>
    <div class="kontak">
      <?php foreach ($wa as $n): ?>
      <a class="tombol besar putih" href="https://wa.me/<?= e($n) ?>?text=<?= $pesanWa ?>" rel="noopener" target="_blank"><?= ikon('whatsapp', 20) ?><span><?= e(nomor_tampil($n)) ?></span></a>
      <?php endforeach; ?>
      <?php if ($email): ?><a class="surel" href="mailto:<?= e($email) ?>"><?= ikon('mail', 18) ?><span><?= e($email) ?></span></a><?php endif; ?>
    </div>
  </div>
</section>
</main>

<footer class="bawah">
  <div class="wadah">
    <p>&copy; <?= date('Y') ?> <a href="<?= e($urlUtama) ?>"><?= e($namaSitus) ?></a> · Palangka Raya, Kalimantan Tengah</p>
    <p class="kecil">Data layanan diperbarui otomatis<?= $hasil['waktu'] ? ' · terakhir ' . e(date('d-m-Y H.i', $hasil['waktu'])) . ' WIB' : '' ?>.</p>
  </div>
</footer>
</body>
</html>
