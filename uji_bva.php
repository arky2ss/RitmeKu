<?php
/**
 * uji_bva.php
 * Pengujian Analisis Nilai Batas (Boundary Value Analysis) untuk fitur
 * "Simpan Jadwal".
 *
 * Dua batas yang diuji:
 *   1. Panjang nama jadwal: 1 sampai 60 karakter.
 *   2. Jumlah jadwal tersimpan: maksimal 5.
 *
 * Jalankan dari terminal:
 *   php uji_bva.php
 *
 * Skrip memakai berkas JSON sementara di folder temp sistem, jadi data asli
 * di data/jadwal.json tidak tersentuh.
 */

require_once __DIR__ . '/scheduler.php';
require_once __DIR__ . '/penyimpanan.php';

$berkas = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ritmeku-bva-' . bin2hex(random_bytes(4)) . '.json';
$lulus = 0;
$gagal = 0;

/** Mencatat satu hasil pengujian. */
function uji(string $nama, bool $lolos, string $detail = ''): void
{
    global $lulus, $gagal;

    if ($lolos) {
        $lulus++;
        echo "  LULUS  $nama\n";
        return;
    }

    $gagal++;
    echo "  GAGAL  $nama" . ($detail !== '' ? " — $detail" : '') . "\n";
}

/** Mengosongkan berkas uji agar setiap kasus berdiri sendiri. */
function bersihkan(string $berkas): void
{
    @unlink($berkas);
}

echo "UJI BVA — FITUR SIMPAN JADWAL\n";
echo "Berkas uji: $berkas\n\n";

// ------------------------------------------------------------------
// Batas 1: panjang nama jadwal (1–60 karakter)
// ------------------------------------------------------------------
echo "1. Panjang nama jadwal (batas 1 dan 60 karakter)\n";

$kasusNama = [
    ['kosong (0 karakter)', '', false],
    ['hanya spasi (0 karakter efektif)', '     ', false],
    ['1 karakter (batas bawah)', 'A', true],
    ['2 karakter (tepat di atas batas bawah)', 'AB', true],
    ['59 karakter (tepat di bawah batas atas)', str_repeat('N', 59), true],
    ['60 karakter (batas atas)', str_repeat('N', 60), true],
    ['60 karakter multibyte (é)', str_repeat('é', 60), true],
    ['61 karakter (tepat di atas batas atas)', str_repeat('N', 61), false],
    ['100 karakter (jauh di atas batas)', str_repeat('N', 100), false],
];

foreach ($kasusNama as [$label, $nama, $harusDiterima]) {
    bersihkan($berkas);
    $hasil = simpan_jadwal($nama, nilai_form_contoh(), $berkas);
    uji(
        $label . ' → ' . ($harusDiterima ? 'diterima' : 'ditolak'),
        $hasil['ok'] === $harusDiterima,
        $hasil['ok'] ? 'ternyata disimpan' : (string) $hasil['galat']
    );
}

// Nama dengan spasi berlebih dirapikan, bukan ditolak.
bersihkan($berkas);
$rapi = simpan_jadwal('   Jadwal   rapi   ', nilai_form_contoh(), $berkas);
$tersimpan = muat_semua_jadwal($berkas)[0]['nama'] ?? '';
uji('Spasi berlebih dirapikan menjadi "Jadwal rapi"', $rapi['ok'] && $tersimpan === 'Jadwal rapi', $tersimpan);

// ------------------------------------------------------------------
// Batas 2: jumlah jadwal tersimpan (maksimal 5)
// ------------------------------------------------------------------
echo "\n2. Jumlah jadwal tersimpan (batas 5)\n";

bersihkan($berkas);

for ($i = 1; $i <= 4; $i++) {
    simpan_jadwal('Jadwal ' . $i, nilai_form_contoh(), $berkas);
}
uji('Jadwal ke-4 (di bawah batas) diterima', count(muat_semua_jadwal($berkas)) === 4);

$kelima = simpan_jadwal('Jadwal 5', nilai_form_contoh(), $berkas);
uji('Jadwal ke-5 (tepat pada batas) diterima', $kelima['ok'] && count(muat_semua_jadwal($berkas)) === 5);

$keenam = simpan_jadwal('Jadwal 6', nilai_form_contoh(), $berkas);
uji(
    'Jadwal ke-6 (melewati batas) ditolak dan tidak menambah data',
    !$keenam['ok'] && count(muat_semua_jadwal($berkas)) === 5,
    (string) $keenam['galat']
);

uji('Hapus satu jadwal berhasil', hapus_jadwal($kelima['id'], $berkas));

$pengganti = simpan_jadwal('Jadwal pengganti', nilai_form_contoh(), $berkas);
uji(
    'Setelah ada slot kosong, jadwal baru diterima lagi',
    $pengganti['ok'] && count(muat_semua_jadwal($berkas)) === 5
);

// ------------------------------------------------------------------
// Bukti bahwa jadwal tersimpan benar-benar bisa dibuka dan dihapus
// ------------------------------------------------------------------
echo "\n3. Buka kembali dan hapus jadwal\n";

$idPertama = '';
foreach (muat_semua_jadwal($berkas) as $jadwal) {
    if ($jadwal['nama'] === 'Jadwal 1') {
        $idPertama = $jadwal['id'];
    }
}
$dibuka = ambil_jadwal($idPertama, $berkas);
uji('Jadwal bisa diambil berdasarkan id', $dibuka !== null && $dibuka['nama'] === 'Jadwal 1');
uji(
    'Isian jadwal ikut tersimpan (kegiatan pertama Kuliah 07:30)',
    ($dibuka['nilai']['kegiatan'][0]['nama'] ?? '') === 'Kuliah'
        && ($dibuka['nilai']['kegiatan'][0]['mulai'] ?? '') === '07:30'
);
uji('Jadwal yang sama bisa dihapus', hapus_jadwal($idPertama, $berkas) === true);
uji('Menghapus dua kali mengembalikan false', hapus_jadwal($idPertama, $berkas) === false);
uji('Id yang tidak ada tidak ditemukan', ambil_jadwal('tidak-ada', $berkas) === null);

// ------------------------------------------------------------------
// Ringkasan
// ------------------------------------------------------------------
@unlink($berkas);

echo "\n" . str_repeat('-', 46) . "\n";
echo "Total: " . ($lulus + $gagal) . " kasus, $lulus lulus, $gagal gagal.\n";

if ($gagal > 0) {
    echo "HASIL: ADA KASUS YANG GAGAL\n";
    exit(1);
}

echo "HASIL: SEMUA KASUS LULUS\n";
exit(0);
