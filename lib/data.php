<?php
/**
 * Mengambil daftar layanan dari API www.hanyajasa.com, dengan cache berkas.
 * - Cache segar  : dipakai langsung (LAMA_CACHE detik).
 * - Cache basi   : dipakai bila API gagal, agar halaman tetap tampil.
 * - Penyegaran   : dikunci (flock) supaya hanya satu permintaan yang memanggil API.
 */
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

const API_LAYANAN = 'https://www.hanyajasa.com/api/layanan';
const LAMA_CACHE = 10800; // 3 jam

function folder_cache(): string
{
    $d = getenv('LANDING_CACHE') ?: '/var/cache/hanyajasa-landing';
    return is_dir($d) && is_writable($d) ? $d : sys_get_temp_dir();
}

function ambil_api(string $url): ?array
{
    [$isi, $status] = function_exists('curl_init') ? ambil_curl($url) : ambil_stream($url);
    if ($isi === false || $status !== 200 || strlen($isi) > 2_000_000) {
        return null;
    }
    $d = json_decode($isi, true);
    return is_array($d) && ($d['ok'] ?? false) === true && isset($d['layanan']) && is_array($d['layanan']) ? $d : null;
}

/** @return array{0: string|false, 1: int} */
function ambil_curl(string $url): array
{
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_ENCODING => '',            // terima gzip
        CURLOPT_MAXFILESIZE => 2_000_000,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'HanyaJasa-Landing/1.0',
    ]);
    $isi = curl_exec($c);
    $status = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    curl_close($c);
    return [is_string($isi) ? $isi : false, $status];
}

/** Cadangan bila ekstensi curl tidak ada. @return array{0: string|false, 1: int} */
function ambil_stream(string $url): array
{
    $ctx = stream_context_create([
        'http' => ['timeout' => 5, 'ignore_errors' => true, 'header' => "Accept: application/json\r\nUser-Agent: HanyaJasa-Landing/1.0\r\n"],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $isi = @file_get_contents($url, false, $ctx);
    $status = 0;
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('~^HTTP/\S+\s+(\d{3})~', $h, $m)) {
            $status = (int) $m[1];
        }
    }
    return [$isi, $status];
}

/** @return array{data: ?array, waktu: int, basi: bool} */
function data_layanan(): array
{
    $berkas = folder_cache() . '/layanan.json';
    $lama = is_file($berkas) ? json_decode((string) @file_get_contents($berkas), true) : null;
    $waktu = is_array($lama) ? (int) @filemtime($berkas) : 0;
    if (is_array($lama) && time() - $waktu < LAMA_CACHE) {
        return ['data' => $lama, 'waktu' => $waktu, 'basi' => false];
    }

    $kunci = @fopen($berkas . '.kunci', 'c');
    $dapatKunci = $kunci && flock($kunci, LOCK_EX | ($lama ? LOCK_NB : 0));
    if (!$dapatKunci) {
        // permintaan lain sedang menyegarkan: pakai yang lama dulu
        return ['data' => $lama, 'waktu' => $waktu, 'basi' => true];
    }
    clearstatcache(true, $berkas);
    if (is_file($berkas) && time() - (int) filemtime($berkas) < LAMA_CACHE) { // sudah disegarkan proses lain
        $baru = json_decode((string) file_get_contents($berkas), true);
    } else {
        $baru = ambil_api(API_LAYANAN);
        if ($baru !== null) {
            $tmp = $berkas . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, json_encode($baru, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false) {
                @rename($tmp, $berkas);
            }
        } elseif ($lama) {
            @touch($berkas, time() - LAMA_CACHE + 60); // API gagal: coba lagi 1 menit lagi, bukan tiap permintaan
        }
    }
    flock($kunci, LOCK_UN);
    fclose($kunci);
    if (is_array($baru)) {
        return ['data' => $baru, 'waktu' => time(), 'basi' => false];
    }
    return ['data' => $lama, 'waktu' => $waktu, 'basi' => true];
}

/** Kategori disimpulkan dari slug (API tidak punya kolom kategori). */
function kategori(array $l): string
{
    $t = strtolower((string) ($l['slug'] ?? ''));
    $aturan = [
        'Sekolah & Madrasah' => '/madrasah|sekolah|siswa|kuis|learning|ppdb|moodle|rdm/',
        'Server & Jaringan' => '/vps|server|hosting|ssl|vpn|tunnel|proxy|database|nextcloud|pemantau/',
        'Alat & API' => '/pdf|qr|api|ocr|gambar|sertifikat|tester/',
        'Usaha & Organisasi' => '/warung|booking|kasir|absensi|organisasi|sop|interview|wawancara|undangan|cv|lamaran|website|aplikasi/',
    ];
    foreach ($aturan as $nama => $pola) {
        if (preg_match($pola, $t)) {
            return $nama;
        }
    }
    return 'Lainnya';
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Hanya izinkan tautan http(s); selain itu kembalikan null. */
function url_aman(?string $u): ?string
{
    $u = trim((string) $u);
    return preg_match('~^https?://[^\s"<>]+$~i', $u) ? $u : null;
}

/** Siapkan daftar: sorotan dulu (sesuai urutan beranda hanyajasa.com), lalu sisanya sesuai urutan. */
function susun_layanan(array $data): array
{
    $hasil = [];
    foreach ($data['layanan'] as $l) {
        if (!is_array($l) || empty($l['slug']) || empty($l['judul']) || !($tautan = url_aman($l['tautan'] ?? ''))) {
            continue;
        }
        $l['tautan'] = $tautan;
        $l['detail'] = url_aman($l['detail'] ?? '');
        $l['gambar'] = url_aman($l['gambar'] ?? '');
        $l['kategori'] = kategori($l);
        $l['gratis'] = stripos(($l['harga'] ?? '') . ' ' . ($l['judul'] ?? ''), 'gratis') !== false;
        $l['baru'] = stripos($l['harga'] ?? '', 'baru') !== false;
        $hasil[] = $l;
    }
    usort($hasil, function ($a, $b) {
        $sa = $a['sorotan'] ?? PHP_INT_MAX;
        $sb = $b['sorotan'] ?? PHP_INT_MAX;
        return [$sa, $a['urutan'] ?? 0] <=> [$sb, $b['urutan'] ?? 0];
    });
    return $hasil;
}
