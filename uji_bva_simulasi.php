<?php
/**
 * uji_bva_simulasi.php
 * Pengujian Analisis Nilai Batas (BVA) untuk fitur simulasi tidur.
 *
 * Aturan: durasi tidur minimal 7 jam = 420 menit. Di bawah batas ini aplikasi
 * harus menandai "Kurang tidur" dan menampilkan peringatan batas minimal.
 *
 * Isian tetap: data contoh (Kuliah 07:30–12:00 dan 13:00–16:00, persiapan 30,
 * mandi 20, makan 20), target tidur diubah menjadi 7 jam. Hanya "Rencana tidur"
 * yang berubah antar kasus.
 *
 * Jalankan: php uji_bva_simulasi.php
 */

require_once __DIR__ . '/scheduler.php';

$kasus = [
    ['BVA-1', '23:41', 419, 'Kurang tidur', true],
    ['BVA-2', '23:40', 420, 'Cukup tidur', false],
    ['BVA-3', '23:39', 421, 'Cukup tidur', false],
];

$lulus = 0;
$gagal = 0;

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

/** Apakah hasil simulasi memuat peringatan batas minimal tidur. */
function ada_peringatan_minimal(array $hasil): bool
{
    foreach ($hasil['peringatan'] as $peringatan) {
        if (str_contains($peringatan['pesan'], 'batas minimal')) {
            return true;
        }
    }
    return false;
}

echo "UJI BVA — SIMULASI TIDUR (batas minimal 420 menit)\n";
echo str_repeat('=', 66) . "\n";
echo "Isian tetap : Data Contoh, target tidur 7 jam\n";
echo "Harapan awal: jam bangun 06:40\n\n";

$nilaiDasar = nilai_form_contoh();
$nilaiDasar['target'] = '7';
$hasilDasar = proses_nilai($nilaiDasar)['hasil'];
$bangun = $hasilDasar['bangun'] ?? null;

uji(
    'Jam bangun = 06:40 (400 menit)',
    $bangun === 400,
    'jam bangun aktual ' . ($bangun === null ? 'tidak ada' : format_jam($bangun))
);
echo "\n";

foreach ($kasus as [$id, $rencana, $tidurHarapan, $statusHarapan, $minimalHarapan]) {
    $nilai = $nilaiDasar;
    $nilai['rencana'] = $rencana;

    $proses = proses_nilai($nilai);
    $hasil = $proses['hasil'];

    echo "$id — rencana tidur $rencana\n";

    if ($proses['galat'] || $hasil === null) {
        uji("$id diterima", false, implode('; ', $proses['galat']));
        echo "\n";
        continue;
    }

    $tidur = $hasil['simulasi']['tidur_didapat'];
    $status = $hasil['simulasi']['status'];
    $minimal = ada_peringatan_minimal($hasil);
    $peringatan = $hasil['peringatan']
        ? implode(' | ', array_column($hasil['peringatan'], 'pesan'))
        : '(tidak ada peringatan)';

    echo '  Lama tidur : ' . $tidur . " menit (harapan $tidurHarapan)\n";
    echo '  Status     : ' . $status . " (harapan $statusHarapan)\n";
    echo '  Peringatan : ' . $peringatan . "\n";

    uji("$id lama tidur $tidurHarapan menit", $tidur === $tidurHarapan, "aktual $tidur");
    uji("$id status \"$statusHarapan\"", $status === $statusHarapan, 'aktual "' . $status . '"');
    uji(
        $minimalHarapan
            ? "$id memunculkan peringatan batas minimal"
            : "$id tanpa peringatan batas minimal",
        $minimal === $minimalHarapan
    );
    echo "\n";
}

echo str_repeat('-', 66) . "\n";
echo 'Total: ' . ($lulus + $gagal) . " pemeriksaan, $lulus lulus, $gagal gagal.\n";

if ($gagal > 0) {
    echo "HASIL: ADA YANG GAGAL\n";
    exit(1);
}

echo "HASIL: SEMUA LULUS\n";
exit(0);
