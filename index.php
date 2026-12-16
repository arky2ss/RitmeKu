<?php
/**
 * index.php
 * Halaman utama RitmeKu: form input, hasil jadwal, garis waktu, dan simulasi.
 */

require_once __DIR__ . '/scheduler.php';
require_once __DIR__ . '/penyimpanan.php';

$metodePost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$aksi = teks_post($metodePost ? $_POST : $_GET, 'aksi');

$nilai = nilai_form_kosong();
$galat = [];
$hasil = null;
$namaSimpan = '';
$notifikasi = null;

// Pesan status hanya diambil dari kode yang dikenal, bukan dari teks di URL.
$pesanStatus = [
    'tersimpan' => ['jenis' => 'sukses', 'pesan' => 'Jadwal berhasil disimpan dan dibuka kembali.'],
    'dihapus' => ['jenis' => 'sukses', 'pesan' => 'Jadwal tersimpan sudah dihapus.'],
    'tidak_ditemukan' => ['jenis' => 'danger', 'pesan' => 'Jadwal tersimpan tidak ditemukan. Mungkin sudah dihapus.'],
    'gagal_hapus' => ['jenis' => 'danger', 'pesan' => 'Jadwal gagal dihapus. Coba lagi.'],
];
$status = teks_post($_GET, 'status');
if (isset($pesanStatus[$status])) {
    $notifikasi = $pesanStatus[$status];
}

if ($metodePost && $aksi === 'hapus') {
    $berhasilHapus = hapus_jadwal(teks_post($_POST, 'id'));
    header('Location: index.php?status=' . ($berhasilHapus ? 'dihapus' : 'gagal_hapus'));
    exit;
}

if ($metodePost) {
    $proses = proses_form($_POST);
    $nilai = $proses['nilai'];
    $galat = $proses['galat'];
    $hasil = $proses['hasil'];

    if ($aksi === 'simpan') {
        $namaSimpan = teks_post($_POST, 'nama_jadwal');

        // Simpan hanya bila jadwalnya valid, lalu buka kembali lewat alamat baru
        // agar penyegaran halaman tidak menyimpan ganda.
        if (!$galat) {
            $simpan = simpan_jadwal($namaSimpan, $nilai);
            if ($simpan['ok']) {
                header('Location: index.php?buka=' . urlencode($simpan['id']) . '&status=tersimpan');
                exit;
            }
            $galat[] = $simpan['galat'];
            $namaSimpan = rapikan_nama_jadwal($namaSimpan);
        }
    }
} elseif (($idBuka = teks_post($_GET, 'buka')) !== '') {
    $jadwal = ambil_jadwal($idBuka);
    if ($jadwal === null) {
        header('Location: index.php?status=tidak_ditemukan');
        exit;
    }
    $nilai = nilai_form_tersimpan($jadwal['nilai']);
    $proses = proses_nilai($nilai);
    $galat = $proses['galat'];
    $hasil = $proses['hasil'];
} elseif (isset($_GET['contoh'])) {
    $nilai = nilai_form_contoh();
}

$daftarJadwal = muat_semua_jadwal();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RitmeKu — Pengatur & Simulator Jadwal Tidur, Makan, dan Mandi</title>
    <meta name="description" content="Susun dan simulasikan jadwal tidur, makan, dan mandi di sela kegiatan kuliah atau kerja.">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="sampul">
    <div class="bungkus">
        <p class="label-atas">Tugas Perorangan · PHP 8</p>
        <h1>Ritme<span>Ku</span></h1>
        <p class="tagline">Pengatur &amp; Simulator Jadwal Tidur, Makan, dan Mandi</p>
        <p class="penjelas">
            Isi kegiatan tetapmu, lalu RitmeKu menyusun jadwal 24 jam yang sehat:
            jam tidur, jam bangun, sarapan, makan siang, mandi sore, dan makan malam.
        </p>
    </div>
</header>

<main class="bungkus">
    <?php if ($notifikasi !== null): ?>
        <div class="peringatan peringatan-<?= e($notifikasi['jenis']) ?> notifikasi" role="status">
            <span class="ikon" aria-hidden="true"><?= $notifikasi['jenis'] === 'sukses' ? '✓' : '!' ?></span>
            <p><?= e($notifikasi['pesan']) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($galat): ?>
        <div class="kartu kotak-galat" role="alert">
            <h2>Ada input yang perlu diperbaiki</h2>
            <ul>
                <?php foreach ($galat as $pesan): ?>
                    <li><?= e($pesan) ?></li>
                <?php endforeach; ?>
            </ul>
            <p class="kecil">Periksa kembali isian yang ditandai, lalu tekan <strong>Susun Jadwal</strong>.</p>
        </div>
    <?php endif; ?>

    <form class="kartu form-jadwal" method="post" action="index.php">
        <section class="bagian-form">
            <h2><span class="nomor">1</span> Kegiatan tetap</h2>
            <p class="petunjuk">
                Isi kegiatan yang jamnya tidak bisa diubah, misalnya kuliah atau kerja.
                Kosongkan baris yang tidak dipakai. Jam yang melewati tengah malam juga didukung
                (contoh: 22:00 sampai 01:00).
            </p>

            <div class="kegiatan-kepala" aria-hidden="true">
                <span>Nama kegiatan</span>
                <span>Mulai</span>
                <span></span>
                <span>Selesai</span>
            </div>

            <div class="daftar-kegiatan">
                <?php foreach ($nilai['kegiatan'] as $i => $baris): ?>
                    <div class="baris-kegiatan">
                        <input
                            type="text"
                            name="nama[]"
                            value="<?= e($baris['nama']) ?>"
                            maxlength="60"
                            placeholder="Contoh: Kuliah"
                            aria-label="Nama kegiatan <?= $i + 1 ?>"
                            autocomplete="off">
                        <input
                            type="time"
                            name="mulai[]"
                            value="<?= e($baris['mulai']) ?>"
                            aria-label="Jam mulai kegiatan <?= $i + 1 ?>">
                        <span class="sampai" aria-hidden="true">s.d.</span>
                        <input
                            type="time"
                            name="selesai[]"
                            value="<?= e($baris['selesai']) ?>"
                            aria-label="Jam selesai kegiatan <?= $i + 1 ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="bagian-form">
            <h2><span class="nomor">2</span> Durasi &amp; target</h2>
            <p class="petunjuk">
                Semua durasi dalam menit, kecuali target tidur dalam jam.
                Persiapan dan perjalanan dipakai untuk menghitung jam bangun sebelum kegiatan pertama.
            </p>

            <div class="grid-angka">
                <label>
                    <span>Persiapan &amp; perjalanan</span>
                    <span class="satuan">
                        <input type="number" name="prep" min="0" max="600" step="5" value="<?= e($nilai['prep']) ?>" inputmode="numeric"> menit
                    </span>
                </label>
                <label>
                    <span>Lama mandi</span>
                    <span class="satuan">
                        <input type="number" name="mandi" min="0" max="600" step="5" value="<?= e($nilai['mandi']) ?>" inputmode="numeric"> menit
                    </span>
                </label>
                <label>
                    <span>Lama makan</span>
                    <span class="satuan">
                        <input type="number" name="makan" min="0" max="600" step="5" value="<?= e($nilai['makan']) ?>" inputmode="numeric"> menit
                    </span>
                </label>
                <label>
                    <span>Target lama tidur</span>
                    <span class="satuan">
                        <input type="number" name="target" min="0.5" max="14" step="0.5" value="<?= e($nilai['target']) ?>" inputmode="decimal"> jam
                    </span>
                </label>
            </div>
        </section>

        <section class="bagian-form">
            <h2><span class="nomor">3</span> Simulasi rencana tidur</h2>
            <p class="petunjuk">
                Coba masukkan jam tidur yang biasa kamu lakukan. RitmeKu akan membandingkannya
                dengan jadwal ideal.
            </p>
            <label class="input-rencana">
                <span>Rencana tidur jam</span>
                <input type="time" name="rencana" value="<?= e($nilai['rencana']) ?>">
            </label>
        </section>

        <section class="bagian-form">
            <h2><span class="nomor">4</span> Simpan jadwal</h2>
            <p class="petunjuk">
                Beri nama jadwal ini lalu simpan. Jadwal tersimpan bisa dibuka lagi atau dihapus
                dari daftar di bawah form.
            </p>
            <label class="input-rencana input-nama">
                <span>Nama jadwal</span>
                <input
                    type="text"
                    name="nama_jadwal"
                    maxlength="60"
                    placeholder="Contoh: Jadwal semester 1"
                    value="<?= e($namaSimpan) ?>"
                    autocomplete="off">
            </label>
            <p class="kecil">
                Nama wajib diisi, <?= MAKS_PANJANG_NAMA ?> karakter maksimal.
                Tersimpan: <?= count($daftarJadwal) ?> dari <?= MAKS_JADWAL ?> jadwal.
            </p>
        </section>

        <div class="aksi-form">
            <button type="submit" name="aksi" value="susun" class="tombol tombol-utama">Susun Jadwal</button>
            <button type="submit" name="aksi" value="simpan" class="tombol tombol-kedua">Simpan Jadwal</button>
            <a class="tombol tombol-ketiga" href="index.php?contoh=1">Isi Data Contoh</a>
            <a class="tombol tombol-ketiga" href="index.php">Reset</a>
        </div>
    </form>

    <section class="kartu kartu-tersimpan">
        <h2>Jadwal tersimpan (<?= count($daftarJadwal) ?> dari <?= MAKS_JADWAL ?>)</h2>
        <?php if (!$daftarJadwal): ?>
            <p class="kecil">
                Belum ada jadwal tersimpan. Isi form, susun jadwal, lalu tekan
                <strong>Simpan Jadwal</strong> dengan nama pilihanmu.
            </p>
        <?php else: ?>
            <ul class="daftar-tersimpan">
                <?php foreach ($daftarJadwal as $jadwal): ?>
                    <li>
                        <div class="info-tersimpan">
                            <strong><?= e($jadwal['nama']) ?></strong>
                            <span class="kecil">
                                <?= e(tanggal_jadwal($jadwal)) ?> ·
                                <?= jumlah_kegiatan_jadwal($jadwal) ?> kegiatan tetap
                            </span>
                        </div>
                        <div class="aksi-tersimpan">
                            <a class="tombol tombol-kecil tombol-kedua" href="index.php?buka=<?= e(urlencode($jadwal['id'])) ?>">Buka</a>
                            <form method="post" action="index.php" onsubmit="return confirm('Hapus jadwal ini?');">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= e($jadwal['id']) ?>">
                                <button type="submit" class="tombol tombol-kecil tombol-hapus">Hapus</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="kecil">
                Batas penyimpanan <?= MAKS_JADWAL ?> jadwal. Hapus satu jadwal bila daftar sudah penuh.
            </p>
        <?php endif; ?>
    </section>

    <?php if ($hasil !== null): ?>
        <section class="hasil" aria-live="polite">
            <div class="judul-hasil">
                <h2>Hasil Jadwal Ideal</h2>
                <p class="kecil">Disusun dari jam bangun <?= e(format_jam($hasil['bangun'])) ?> sampai tidur malam.</p>
            </div>

            <div class="ringkasan">
                <div class="stat">
                    <span class="stat-label">Jam bangun</span>
                    <strong><?= e(format_jam($hasil['bangun'])) ?></strong>
                    <span class="stat-note">
                        <?php if ($hasil['kegiatan_pertama'] !== null): ?>
                            <?= $hasil['makan'] > 0 ? e($hasil['makan']) . ' menit sarapan + ' : '' ?>
                            <?= e($hasil['prep']) ?> menit siap-siap sebelum
                            <?= e($hasil['kegiatan_pertama']['nama']) ?>
                            pukul <?= e(format_jam($hasil['kegiatan_pertama']['mulai'])) ?>
                        <?php else: ?>
                            Asumsi tanpa kegiatan tetap
                        <?php endif; ?>
                    </span>
                </div>
                <div class="stat">
                    <span class="stat-label">Jam tidur ideal</span>
                    <strong><?= e(format_jam($hasil['tidur_ideal'])) ?></strong>
                    <span class="stat-note">Dihitung mundur dari jam bangun</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Lama tidur</span>
                    <strong><?= e(format_durasi($hasil['target_menit'])) ?></strong>
                    <span class="stat-note">Sesuai target yang kamu isi</span>
                </div>
                <div class="stat stat-status status-<?= e($hasil['simulasi']['kelas_status']) ?>">
                    <span class="stat-label">Status rencana tidur</span>
                    <strong><?= e($hasil['simulasi']['status']) ?></strong>
                    <span class="stat-note">Tidur <?= e(format_durasi($hasil['simulasi']['tidur_didapat'])) ?></span>
                </div>
            </div>

            <?php if ($hasil['peringatan']): ?>
                <div class="daftar-peringatan">
                    <?php foreach ($hasil['peringatan'] as $peringatan): ?>
                        <div class="peringatan peringatan-<?= e($peringatan['tingkat']) ?>">
                            <span class="ikon" aria-hidden="true">
                                <?= $peringatan['tingkat'] === 'danger' ? '!' : ($peringatan['tingkat'] === 'warning' ? '!' : 'i') ?>
                            </span>
                            <p><?= e($peringatan['pesan']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="peringatan peringatan-sukses">
                    <span class="ikon" aria-hidden="true">✓</span>
                    <p>Jadwal tersusun tanpa bentrok dan semua makan serta mandi mendapat waktu kosong.</p>
                </div>
            <?php endif; ?>

            <div class="kartu kartu-hasil">
                <h3>Jadwal harian</h3>
                <div class="tabel-scroll">
                    <table class="tabel-jadwal">
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Kegiatan</th>
                                <th scope="col">Durasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasil['baris_jadwal'] as $baris): ?>
                                <tr class="baris-<?= e($baris['jenis']) ?>">
                                    <td class="waktu"><?= e($baris['waktu']) ?></td>
                                    <td><?= e($baris['nama']) ?></td>
                                    <td class="durasi"><?= $baris['durasi'] !== '' ? e($baris['durasi']) : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="kecil catatan-tabel">
                    Waktu dengan tanda <strong>(+1 hari)</strong> berarti berakhir pada hari berikutnya.
                </p>
            </div>

            <div class="kartu kartu-hasil">
                <h3>Garis waktu 24 jam</h3>
                <div class="garis-waktu-luar">
                    <div class="garis-waktu">
                        <?php foreach ($hasil['timeline'] as $blok): ?>
                            <div
                                class="blok blok-<?= e($blok['jenis']) ?>"
                                style="left:<?= e($blok['kiri']) ?>%;width:<?= e($blok['lebar']) ?>%"
                                title="<?= e($blok['nama'] . ' (' . $blok['keterangan'] . ')') ?>">
                                <?php if ($blok['lebar'] >= 5): ?>
                                    <span><?= e($blok['nama']) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="garis-jam" aria-hidden="true">
                        <?php for ($jam = 0; $jam <= 24; $jam += 3): ?>
                            <span
                                class="<?= $jam === 0 ? 'awal' : ($jam === 24 ? 'akhir' : '') ?>"
                                style="left:<?= e($jam / 24 * 100) ?>%"><?= sprintf('%02d', $jam) ?></span>
                        <?php endfor; ?>
                    </div>
                </div>
                <ul class="legenda">
                    <li><span class="contoh-warna blok-tidur"></span> Tidur</li>
                    <li><span class="contoh-warna blok-kegiatan"></span> Kegiatan tetap</li>
                    <li><span class="contoh-warna blok-makan"></span> Makan</li>
                    <li><span class="contoh-warna blok-mandi"></span> Mandi</li>
                    <li><span class="contoh-warna blok-siap"></span> Siap-siap</li>
                </ul>
                <p class="kecil">
                    Blok tipis pada garis waktu adalah makan atau mandi yang singkat.
                    Arahkan kursor (atau ketuk) blok untuk melihat jamnya.
                </p>
            </div>

            <div class="kartu kartu-hasil kartu-simulasi">
                <h3>Simulasi rencana tidur <?= e(format_jam($hasil['simulasi']['rencana'])) ?></h3>

                <div class="tabel-scroll">
                    <table class="tabel-banding">
                        <thead>
                            <tr>
                                <th scope="col">&nbsp;</th>
                                <th scope="col">Jadwal ideal</th>
                                <th scope="col">Rencana kamu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">Jam tidur</th>
                                <td><?= e(format_jam($hasil['tidur_ideal'])) ?></td>
                                <td><?= e(format_jam($hasil['simulasi']['rencana'])) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Jam bangun</th>
                                <td><?= e(format_jam($hasil['bangun'])) ?></td>
                                <td><?= e(format_jam($hasil['bangun'])) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Lama tidur</th>
                                <td><?= e(format_durasi($hasil['target_menit'])) ?></td>
                                <td><?= e(format_durasi($hasil['simulasi']['tidur_didapat'])) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="hasil-simulasi">
                    <div class="stat-simulasi">
                        <span class="stat-label">Lama tidur didapat</span>
                        <strong><?= e(format_durasi($hasil['simulasi']['tidur_didapat'])) ?></strong>
                    </div>
                    <div class="stat-simulasi">
                        <span class="stat-label">Kekurangan tidur</span>
                        <strong>
                            <?php if ($hasil['simulasi']['kekurangan'] > 0): ?>
                                <?= e(format_durasi($hasil['simulasi']['kekurangan'])) ?>
                            <?php elseif ($hasil['simulasi']['kekurangan'] < 0): ?>
                                0 menit (lebih <?= e(format_durasi(-$hasil['simulasi']['kekurangan'])) ?>)
                            <?php else: ?>
                                0 menit
                            <?php endif; ?>
                        </strong>
                    </div>
                    <div class="stat-simulasi">
                        <span class="stat-label">Status</span>
                        <span class="lencana lencana-<?= e($hasil['simulasi']['kelas_status']) ?>">
                            <?= e($hasil['simulasi']['status']) ?>
                        </span>
                    </div>
                </div>

                <p class="kecil">
                    Rencana tidurmu <?= e($hasil['simulasi']['catatan_mulai']) ?>
                    dibanding jam tidur ideal <?= e(format_jam($hasil['tidur_ideal'])) ?>.
                    Target tidur <?= e(format_durasi($hasil['target_menit'])) ?>,
                    sedangkan rencanamu menghasilkan <?= e(format_durasi($hasil['simulasi']['tidur_didapat'])) ?>.
                </p>
            </div>

            <form class="kartu kartu-unduh" method="post" action="unduh.php">
                <h3>Unduh jadwal</h3>
                <p class="kecil">
                    Simpan jadwal ini sebagai berkas teks (.txt) atau CSV (.csv) yang bisa
                    dibuka di Excel atau Google Sheets.
                </p>
                <?php foreach ($nilai['kegiatan'] as $baris): ?>
                    <input type="hidden" name="nama[]" value="<?= e($baris['nama']) ?>">
                    <input type="hidden" name="mulai[]" value="<?= e($baris['mulai']) ?>">
                    <input type="hidden" name="selesai[]" value="<?= e($baris['selesai']) ?>">
                <?php endforeach; ?>
                <input type="hidden" name="prep" value="<?= e($nilai['prep']) ?>">
                <input type="hidden" name="mandi" value="<?= e($nilai['mandi']) ?>">
                <input type="hidden" name="makan" value="<?= e($nilai['makan']) ?>">
                <input type="hidden" name="target" value="<?= e($nilai['target']) ?>">
                <input type="hidden" name="rencana" value="<?= e($nilai['rencana']) ?>">
                <div class="aksi-unduh">
                    <button type="submit" name="format" value="txt" class="tombol tombol-kedua">Unduh TXT</button>
                    <button type="submit" name="format" value="csv" class="tombol tombol-ketiga">Unduh CSV</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>

<footer class="kaki">
    <div class="bungkus">
        <p>RitmeKu · Tugas perorangan Pemrograman Web · PHP 8 murni, tanpa database.</p>
        <p class="kecil">Jadwal ini adalah saran, bukan pengganti nasihat kesehatan.</p>
    </div>
</footer>
</body>
</html>
