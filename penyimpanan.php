<?php
/**
 * penyimpanan.php
 * Penyimpanan jadwal tanpa database: satu berkas JSON di folder data/.
 *
 * Aturan batas:
 *   - Maksimal MAKS_JADWAL jadwal tersimpan.
 *   - Nama jadwal wajib diisi, panjang 1 sampai MAKS_PANJANG_NAMA karakter.
 *
 * Semua fungsi menerima $berkas opsional agar mudah diuji dengan berkas sementara.
 */

require_once __DIR__ . '/scheduler.php';

const MAKS_JADWAL = 5;
const MAKS_PANJANG_NAMA = 60;

/** Lokasi berkas penyimpanan (atau berkas lain untuk pengujian). */
function berkas_penyimpanan(?string $berkas = null): string
{
    return $berkas ?? __DIR__ . '/data/jadwal.json';
}

/**
 * Memuat seluruh jadwal tersimpan, terbaru lebih dulu.
 * Berkas yang rusak atau tidak ada dianggap sebagai daftar kosong.
 */
function muat_semua_jadwal(?string $berkas = null): array
{
    $path = berkas_penyimpanan($berkas);
    if (!is_file($path)) {
        return [];
    }

    $isi = @file_get_contents($path);
    if ($isi === false || trim($isi) === '') {
        return [];
    }

    $data = json_decode($isi, true);
    if (!is_array($data)) {
        return [];
    }

    $hasil = [];
    foreach ($data as $jadwal) {
        if (!is_array($jadwal) || !isset($jadwal['id'], $jadwal['nama']) || !is_array($jadwal['nilai'] ?? null)) {
            continue;
        }
        $hasil[] = [
            'id' => (string) $jadwal['id'],
            'nama' => (string) $jadwal['nama'],
            'dibuat' => is_string($jadwal['dibuat'] ?? null) ? $jadwal['dibuat'] : '',
            'nilai' => $jadwal['nilai'],
        ];
    }

    return $hasil;
}

/** Mengambil satu jadwal berdasarkan id, atau null bila tidak ada. */
function ambil_jadwal(string $id, ?string $berkas = null): ?array
{
    if ($id === '') {
        return null;
    }
    foreach (muat_semua_jadwal($berkas) as $jadwal) {
        if ($jadwal['id'] === $id) {
            return $jadwal;
        }
    }
    return null;
}

/**
 * Memeriksa nama jadwal. Mengembalikan pesan galat, atau null bila valid.
 * Batas: 1 sampai MAKS_PANJANG_NAMA karakter setelah spasi dirapikan.
 */
function validasi_nama_jadwal(string $nama): ?string
{
    $nama = rapikan_nama_jadwal($nama);
    $panjang = mb_strlen($nama, 'UTF-8');

    if ($panjang === 0) {
        return 'Nama jadwal wajib diisi (1–' . MAKS_PANJANG_NAMA . ' karakter).';
    }
    if ($panjang > MAKS_PANJANG_NAMA) {
        return 'Nama jadwal maksimal ' . MAKS_PANJANG_NAMA . ' karakter, saat ini '
            . $panjang . ' karakter.';
    }
    return null;
}

/** Membuang karakter kendali dan merapikan spasi berlebih pada nama. */
function rapikan_nama_jadwal(string $nama): string
{
    $nama = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $nama) ?? '';
    return trim(preg_replace('/\s+/u', ' ', $nama) ?? '');
}

/**
 * Menyimpan satu jadwal.
 * Hasil: ['ok' => bool, 'galat' => string|null, 'id' => string|null]
 */
function simpan_jadwal(string $nama, array $nilai, ?string $berkas = null): array
{
    $nama = rapikan_nama_jadwal($nama);
    $galat = validasi_nama_jadwal($nama);
    if ($galat !== null) {
        return ['ok' => false, 'galat' => $galat, 'id' => null];
    }

    $path = berkas_penyimpanan($berkas);
    $daftar = muat_semua_jadwal($berkas);

    if (count($daftar) >= MAKS_JADWAL) {
        return [
            'ok' => false,
            'galat' => 'Jadwal tersimpan sudah penuh (' . MAKS_JADWAL . ' dari ' . MAKS_JADWAL
                . '). Hapus satu jadwal dulu sebelum menyimpan yang baru.',
            'id' => null,
        ];
    }

    $jadwal = [
        'id' => bin2hex(random_bytes(6)),
        'nama' => $nama,
        'dibuat' => date('c'),
        'nilai' => $nilai,
    ];

    array_unshift($daftar, $jadwal);

    if (!tulis_daftar_jadwal($daftar, $path)) {
        return [
            'ok' => false,
            'galat' => 'Jadwal gagal disimpan. Pastikan folder data/ ada dan bisa ditulis.',
            'id' => null,
        ];
    }

    return ['ok' => true, 'galat' => null, 'id' => $jadwal['id']];
}

/** Menghapus jadwal berdasarkan id. True bila ada yang terhapus. */
function hapus_jadwal(string $id, ?string $berkas = null): bool
{
    if ($id === '') {
        return false;
    }

    $path = berkas_penyimpanan($berkas);
    $daftar = muat_semua_jadwal($berkas);
    $sisa = array_values(array_filter($daftar, fn ($jadwal) => $jadwal['id'] !== $id));

    if (count($sisa) === count($daftar)) {
        return false;
    }

    return tulis_daftar_jadwal($sisa, $path);
}

/** Menulis daftar jadwal ke berkas JSON dengan penguncian berkas. */
function tulis_daftar_jadwal(array $daftar, string $path): bool
{
    $folder = dirname($path);
    if (!is_dir($folder) && !@mkdir($folder, 0775, true) && !is_dir($folder)) {
        return false;
    }

    $json = json_encode(array_values($daftar), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    return @file_put_contents($path, $json . PHP_EOL, LOCK_EX) !== false;
}

/** Banyaknya kegiatan yang terisi pada satu jadwal tersimpan. */
function jumlah_kegiatan_jadwal(array $jadwal): int
{
    $kegiatan = $jadwal['nilai']['kegiatan'] ?? [];
    if (!is_array($kegiatan)) {
        return 0;
    }

    $jumlah = 0;
    foreach ($kegiatan as $baris) {
        if (is_array($baris) && trim((string) ($baris['nama'] ?? '')) !== '') {
            $jumlah++;
        }
    }
    return $jumlah;
}

/** Tanggal dibuat dalam bahasa Indonesia, misalnya "13 Des 2026, 09:05". */
function tanggal_jadwal(array $jadwal): string
{
    $teks = $jadwal['dibuat'] ?? '';
    $waktu = is_string($teks) && $teks !== '' ? strtotime($teks) : false;
    if ($waktu === false) {
        return 'Tanggal tidak diketahui';
    }

    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y, H:i', $waktu);
}
