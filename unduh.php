<?php
/**
 * unduh.php
 * Mengunduh jadwal yang sedang ditampilkan sebagai berkas teks (.txt) atau CSV (.csv).
 *
 * Hanya menerima POST dari form hasil di index.php. Input divalidasi ulang di server
 * memakai proses_form(), jadi berkas yang diunduh selalu jadwal yang sah.
 */

require_once __DIR__ . '/scheduler.php';

$metodePost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

/** Halaman galat sederhana agar pengguna tahu unduhan tidak dibuat. */
function tampilkan_galat(array $galat): void
{
    http_response_code(400);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unduhan gagal — RitmeKu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="bungkus" style="padding-top:32px;">
    <div class="kartu kotak-galat" role="alert">
        <h2>Unduhan tidak bisa dibuat</h2>
        <ul>
            <?php foreach ($galat as $pesan): ?>
                <li><?= e($pesan) ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="kecil"><a href="index.php">Kembali ke halaman utama</a> dan susun jadwal terlebih dahulu.</p>
    </div>
</main>
</body>
</html>
    <?php
}

if (!$metodePost) {
    tampilkan_galat(['Unduhan harus dimulai dari tombol Unduh pada halaman hasil jadwal.']);
    exit;
}

$format = strtolower(trim(teks_post($_POST, 'format')));
$proses = proses_form($_POST);

$galat = $proses['galat'];
if (!in_array($format, ['txt', 'csv'], true)) {
    $galat[] = 'Format unduhan harus TXT atau CSV.';
}

if ($galat) {
    tampilkan_galat($galat);
    exit;
}

$hasil = $proses['hasil'];
$namaBerkas = 'ritmeku-jadwal-' . date('Ymd-His');

if ($format === 'csv') {
    $isi = unduh_csv($hasil);
    $tipe = 'text/csv; charset=UTF-8';
} else {
    $isi = unduh_teks($hasil);
    $tipe = 'text/plain; charset=UTF-8';
}

header('Content-Type: ' . $tipe);
header('Content-Disposition: attachment; filename="' . $namaBerkas . '.' . $format . '"');
header('Content-Length: ' . strlen($isi));
header('Cache-Control: no-store');
echo $isi;
