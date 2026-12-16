<?php
/**
 * scheduler.php
 * Seluruh logika perhitungan RitmeKu:
 *   1. Membaca dan memvalidasi input.
 *   2. Menyusun jadwal ideal 24 jam (tidur, bangun, makan, mandi).
 *   3. Membuat simulasi dari "rencana tidur jam berapa".
 *   4. Menyiapkan blok-blok untuk garis waktu 24 jam.
 *
 * Tidak memakai database maupun framework.
 */

const MENIT_SEHARI = 1440;          // 24 jam x 60 menit
const TIDUR_MINIMAL = 420;          // 7 jam, batas minimal tidur
const JUMLAH_BARIS_KEGIATAN = 6;
const DURASI_MAKSIMAL = 600;        // 10 jam, batas wajar untuk durasi input

/** Waktu wajar untuk menaruh makan dan mandi. */
const ATURAN_HARIAN = [
    ['kunci' => 'sarapan', 'nama' => 'Sarapan',      'jenis' => 'makan', 'wajar' => 7 * 60],
    ['kunci' => 'siang',   'nama' => 'Makan siang',  'jenis' => 'makan', 'wajar' => 12 * 60 + 30],
    ['kunci' => 'mandi',   'nama' => 'Mandi sore',   'jenis' => 'mandi', 'wajar' => 17 * 60],
    ['kunci' => 'malam',   'nama' => 'Makan malam',  'jenis' => 'makan', 'wajar' => 19 * 60],
];

/** Mengamankan teks untuk ditampilkan di HTML. */
function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

/** Mengubah menit (boleh lebih dari 1440) menjadi "HH:MM" 24 jam. */
function format_jam(int $menit): string
{
    $menit = (($menit % MENIT_SEHARI) + MENIT_SEHARI) % MENIT_SEHARI;
    return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
}

/** Mengubah jumlah menit menjadi teks seperti "7 jam 30 menit". */
function format_durasi(int $menit): string
{
    $menit = max(0, $menit);
    $jam = intdiv($menit, 60);
    $sisa = $menit % 60;

    if ($jam === 0) {
        return $sisa . ' menit';
    }
    if ($sisa === 0) {
        return $jam . ' jam';
    }
    return $jam . ' jam ' . $sisa . ' menit';
}

/** Membaca jam berformat HH:MM (juga menerima H:MM atau H.MM). */
function parse_jam(string $teks): ?int
{
    $teks = trim($teks);
    if (!preg_match('/^([01]?\d|2[0-3])[:.](\d{2})$/', $teks, $cocok)) {
        return null;
    }
    return ((int) $cocok[1]) * 60 + (int) $cocok[2];
}

/** Rentang jam, misalnya "23:30 – 07:00 (+1 hari)" bila melewati tengah malam. */
function rentang_jam(int $mulai, int $durasi): string
{
    $selesai = $mulai + $durasi;
    $teks = format_jam($mulai) . ' – ' . format_jam($selesai);
    if ($selesai >= MENIT_SEHARI) {
        $teks .= ' (+1 hari)';
    }
    return $teks;
}

/** Nilai awal form saat halaman pertama kali dibuka. */
function nilai_form_kosong(): array
{
    return [
        'kegiatan' => array_fill(0, JUMLAH_BARIS_KEGIATAN, ['nama' => '', 'mulai' => '', 'selesai' => '']),
        'prep' => '30',
        'mandi' => '20',
        'makan' => '20',
        'target' => '7.5',
        'rencana' => '23:00',
    ];
}

/** Data contoh sesuai soal. */
function nilai_form_contoh(): array
{
    $nilai = nilai_form_kosong();
    $nilai['kegiatan'][0] = ['nama' => 'Kuliah', 'mulai' => '07:30', 'selesai' => '12:00'];
    $nilai['kegiatan'][1] = ['nama' => 'Kuliah', 'mulai' => '13:00', 'selesai' => '16:00'];
    $nilai['rencana'] = '01:00';
    return $nilai;
}

/** Mengambil satu teks dari array POST dengan aman. */
function teks_post(array $data, string $kunci): string
{
    if (!isset($data[$kunci]) || !is_scalar($data[$kunci])) {
        return '';
    }
    return trim((string) $data[$kunci]);
}

/** Mengambil nilai form dari data POST agar isian tidak hilang setelah submit. */
function nilai_form_post(array $post): array
{
    $nama = isset($post['nama']) && is_array($post['nama']) ? $post['nama'] : [];
    $mulai = isset($post['mulai']) && is_array($post['mulai']) ? $post['mulai'] : [];
    $selesai = isset($post['selesai']) && is_array($post['selesai']) ? $post['selesai'] : [];

    $baris = [];
    for ($i = 0; $i < JUMLAH_BARIS_KEGIATAN; $i++) {
        $baris[] = [
            'nama' => teks_post($nama, (string) $i),
            'mulai' => teks_post($mulai, (string) $i),
            'selesai' => teks_post($selesai, (string) $i),
        ];
    }

    return [
        'kegiatan' => $baris,
        'prep' => teks_post($post, 'prep'),
        'mandi' => teks_post($post, 'mandi'),
        'makan' => teks_post($post, 'makan'),
        'target' => teks_post($post, 'target'),
        'rencana' => teks_post($post, 'rencana'),
    ];
}

/**
 * Menyusun nilai form dari jadwal tersimpan. Bentuknya sama dengan
 * nilai_form_kosong(), jadi isian yang rusak tetap aman ditampilkan.
 */
function nilai_form_tersimpan(array $tersimpan): array
{
    $nilai = nilai_form_kosong();
    $kegiatan = $tersimpan['kegiatan'] ?? [];

    for ($i = 0; $i < JUMLAH_BARIS_KEGIATAN; $i++) {
        $baris = is_array($kegiatan) && isset($kegiatan[$i]) && is_array($kegiatan[$i])
            ? $kegiatan[$i]
            : [];
        foreach (['nama', 'mulai', 'selesai'] as $kunci) {
            $isi = $baris[$kunci] ?? '';
            $nilai['kegiatan'][$i][$kunci] = is_scalar($isi) ? (string) $isi : '';
        }
    }

    foreach (['prep', 'mandi', 'makan', 'target', 'rencana'] as $kunci) {
        $isi = $tersimpan[$kunci] ?? '';
        $nilai[$kunci] = is_scalar($isi) ? (string) $isi : '';
    }

    return $nilai;
}

/**
 * Titik masuk utama: validasi seluruh input lalu susun jadwal.
 * Hasil: ['galat' => [...], 'nilai' => [...], 'hasil' => array|null]
 */
function proses_form(array $post): array
{
    return proses_nilai(nilai_form_post($post));
}

/**
 * Sama seperti proses_form(), tetapi menerima nilai form yang sudah berbentuk
 * array (misalnya jadwal yang dibuka kembali dari penyimpanan).
 */
function proses_nilai(array $nilai): array
{
    $galat = [];
    $kegiatan = [];

    // --- Validasi daftar kegiatan tetap ---
    foreach ($nilai['kegiatan'] as $i => $baris) {
        $nama = $baris['nama'];
        $mulaiTeks = $baris['mulai'];
        $selesaiTeks = $baris['selesai'];

        if ($nama === '' && $mulaiTeks === '' && $selesaiTeks === '') {
            continue; // baris kosong memang boleh
        }

        $nomor = $i + 1;
        if ($nama === '') {
            $galat[] = "Baris $nomor: nama kegiatan wajib diisi.";
            continue;
        }
        if ($mulaiTeks === '' || $selesaiTeks === '') {
            $galat[] = "Baris $nomor ($nama): jam mulai dan jam selesai wajib diisi.";
            continue;
        }

        $mulai = parse_jam($mulaiTeks);
        $selesai = parse_jam($selesaiTeks);
        if ($mulai === null || $selesai === null) {
            $galat[] = "Baris $nomor ($nama): jam harus berformat HH:MM, misalnya 07:30.";
            continue;
        }
        if ($mulai === $selesai) {
            $galat[] = "Baris $nomor ($nama): jam mulai dan jam selesai tidak boleh sama.";
            continue;
        }

        $durasi = ($selesai - $mulai + MENIT_SEHARI) % MENIT_SEHARI;
        $kegiatan[] = [
            'nama' => $nama,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'durasi' => $durasi,
            'lintas_malam' => $selesai < $mulai,
        ];
    }

    // --- Validasi durasi ---
    $durasi = [];
    $labelDurasi = [
        'prep' => 'Lama persiapan & perjalanan',
        'mandi' => 'Lama mandi',
        'makan' => 'Lama makan',
    ];
    foreach ($labelDurasi as $kunci => $label) {
        $teks = $nilai[$kunci];
        if ($teks === '' || !preg_match('/^\d{1,3}$/', $teks)) {
            $galat[] = "$label harus diisi angka menit (0–" . DURASI_MAKSIMAL . ').';
            continue;
        }
        $angka = (int) $teks;
        if ($angka > DURASI_MAKSIMAL) {
            $galat[] = "$label maksimal " . DURASI_MAKSIMAL . ' menit.';
            continue;
        }
        $durasi[$kunci] = $angka;
    }

    // --- Validasi target tidur (menerima koma desimal) ---
    $targetTeks = str_replace(',', '.', $nilai['target']);
    $targetMenit = 0;
    if ($targetTeks === '' || !is_numeric($targetTeks)) {
        $galat[] = 'Target lama tidur harus berupa angka jam, misalnya 7.5.';
    } else {
        $targetJam = (float) $targetTeks;
        if ($targetJam < 0.5 || $targetJam > 14) {
            $galat[] = 'Target lama tidur harus antara 0.5 dan 14 jam.';
        } else {
            $targetMenit = (int) round($targetJam * 60);
        }
    }

    // --- Validasi rencana tidur ---
    $rencanaMenit = parse_jam($nilai['rencana']);
    if ($rencanaMenit === null) {
        $galat[] = 'Rencana jam tidur harus berformat HH:MM, misalnya 01:00.';
    }

    if ($galat) {
        return ['galat' => $galat, 'nilai' => $nilai, 'hasil' => null];
    }

    return [
        'galat' => [],
        'nilai' => $nilai,
        'hasil' => susun_jadwal(
            $kegiatan,
            $durasi['prep'],
            $durasi['mandi'],
            $durasi['makan'],
            $targetMenit,
            $rencanaMenit
        ),
    ];
}

/**
 * Menyusun jadwal ideal dan simulasi.
 *
 * Cara berpikir:
 * - Semua waktu dihitung dalam menit. Jam 00:00 = 0, jam 23:59 = 1439.
 * - "t" adalah menit dihitung dari jam bangun (t = 0 berarti tepat bangun).
 *   Dengan begitu jadwal yang melewati tengah malam tetap mudah dihitung.
 */
function susun_jadwal(
    array $kegiatan,
    int $prep,
    int $mandi,
    int $makan,
    int $targetMenit,
    int $rencana
): array {
    $peringatan = [];
    $adaKegiatan = count($kegiatan) > 0;
    $kegiatanPertama = null;

    // --- 1. Jam bangun: mundur dari kegiatan paling pagi ---
    // Setelah bangun masih ada sarapan (bila durasi makan > 0) lalu siap-siap
    // dan perjalanan sebelum kegiatan pertama dimulai.
    if ($adaKegiatan) {
        usort($kegiatan, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);
        $kegiatanPertama = $kegiatan[0];
        $kegiatanPagi = $prep + $makan;
        $bangun = ($kegiatanPertama['mulai'] - $kegiatanPagi + MENIT_SEHARI) % MENIT_SEHARI;
    } else {
        $bangun = 7 * 60;
        $peringatan[] = [
            'tingkat' => 'info',
            'pesan' => 'Belum ada kegiatan tetap, jadi jam bangun memakai asumsi 07:00.',
        ];
    }

    // --- 2. Jam tidur ideal: mundur dari jam bangun sesuai target ---
    $tidurIdeal = ($bangun - $targetMenit + MENIT_SEHARI) % MENIT_SEHARI;
    $akhirBangun = MENIT_SEHARI - $targetMenit; // lama waktu bangun dalam menit

    // Ubah kegiatan ke koordinat t (menit sejak bangun).
    foreach ($kegiatan as $i => $k) {
        $kegiatan[$i]['t_mulai'] = ($k['mulai'] - $bangun + MENIT_SEHARI) % MENIT_SEHARI;
        $kegiatan[$i]['t_selesai'] = $kegiatan[$i]['t_mulai'] + $k['durasi'];
    }

    // --- 3. Cek kegiatan yang saling bentrok ---
    $jumlah = count($kegiatan);
    for ($i = 0; $i < $jumlah; $i++) {
        for ($j = $i + 1; $j < $jumlah; $j++) {
            $a = $kegiatan[$i];
            $b = $kegiatan[$j];
            if ($a['t_mulai'] < $b['t_selesai'] && $b['t_mulai'] < $a['t_selesai']) {
                $peringatan[] = [
                    'tingkat' => 'danger',
                    'pesan' => "Kegiatan '{$a['nama']}' (" . rentang_jam($a['mulai'], $a['durasi'])
                        . ") bentrok dengan '{$b['nama']}' (" . rentang_jam($b['mulai'], $b['durasi']) . ').',
                ];
            }
        }
    }

    // --- 4. Cek kegiatan yang menabrak waktu tidur ideal ---
    $tidurIdealTeks = rentang_jam($tidurIdeal, $targetMenit);
    foreach ($kegiatan as $k) {
        if ($k['t_mulai'] < MENIT_SEHARI && $k['t_selesai'] > $akhirBangun) {
            $peringatan[] = [
                'tingkat' => 'danger',
                'pesan' => "Kegiatan '{$k['nama']}' (" . rentang_jam($k['mulai'], $k['durasi'])
                    . ") bertabrakan dengan waktu tidur ideal ($tidurIdealTeks).",
            ];
        }
    }

    // --- 5. Cari waktu kosong di antara kegiatan, di dalam jam bangun ---
    // Waktu siap-siap & perjalanan: tepat sebelum kegiatan pertama.
    $siapT = null;
    if ($adaKegiatan && $prep > 0) {
        $siapT = ($kegiatanPertama['mulai'] - $prep - $bangun + MENIT_SEHARI) % MENIT_SEHARI;
    }

    $sibuk = [];
    foreach ($kegiatan as $k) {
        $awal = max(0, $k['t_mulai']);
        $akhir = min($akhirBangun, $k['t_selesai']);
        if ($akhir > $awal) {
            $sibuk[] = [$awal, $akhir];
        }
    }
    if ($siapT !== null) {
        $sibuk[] = [$siapT, min($akhirBangun, $siapT + $prep)];
    }
    usort($sibuk, fn ($a, $b) => $a[0] <=> $b[0]);
    $bebas = selisih_interval([0, $akhirBangun], $sibuk);

    // --- 6. Taruh makan & mandi di waktu kosong terdekat dari jam wajar ---
    $durasiAturan = ['sarapan' => $makan, 'siang' => $makan, 'mandi' => $mandi, 'malam' => $makan];
    $items = [];
    // Batas bawah agar urutan harian (sarapan → siang → mandi → malam) tidak terbalik.
    $batasBawah = 0;

    // Blok siap-siap & perjalanan ikut ditampilkan sebagai kegiatan harian.
    if ($siapT !== null) {
        $items[] = [
            'nama' => 'Siap-siap & perjalanan',
            'jenis' => 'siap',
            'durasi' => $prep,
            't_mulai' => $siapT,
            'jam_mulai' => ($bangun + $siapT) % MENIT_SEHARI,
        ];
    }

    foreach (ATURAN_HARIAN as $aturan) {
        $durasiItem = $durasiAturan[$aturan['kunci']];
        if ($durasiItem <= 0) {
            continue; // durasi 0 berarti tidak dijadwalkan
        }

        // Jam wajar diubah ke koordinat t (menit sejak bangun).
        $wajarT = ($aturan['wajar'] - $bangun + MENIT_SEHARI) % MENIT_SEHARI;
        // Bila jam wajar jatuh di dalam jam tidur (di luar rentang bangun),
        // taruh sedekat mungkin dengan awal jam bangun, bukan di ujung hari.
        if ($wajarT > $akhirBangun) {
            $wajarT = 0;
        }
        // Jaga urutan: tidak boleh lebih awal dari item sebelumnya.
        $wajarT = max($wajarT, $batasBawah);

        $pilihan = null;
        $jarakTerbaik = PHP_INT_MAX;

        foreach ($bebas as $slot) {
            $awalSlot = max($slot[0], $batasBawah);
            if ($slot[1] - $awalSlot < $durasiItem) {
                continue;
            }
            // Mulai sedekat mungkin dengan jam wajar, tanpa keluar dari slot.
            $kandidat = max($awalSlot, min($wajarT, $slot[1] - $durasiItem));
            $jarak = abs($kandidat - $wajarT);
            if ($jarak < $jarakTerbaik) {
                $jarakTerbaik = $jarak;
                $pilihan = $kandidat;
            }
        }

        if ($pilihan === null) {
            $peringatan[] = [
                'tingkat' => 'danger',
                'pesan' => "Tidak ada waktu kosong untuk {$aturan['nama']} ($durasiItem menit). "
                    . 'Jadwal ini tidak dipaksakan; coba kurangi durasi atau geser kegiatan.',
            ];
            continue;
        }

        $bebas = potong_interval($bebas, $pilihan, $pilihan + $durasiItem);
        $batasBawah = $pilihan + $durasiItem;
        $items[] = [
            'nama' => $aturan['nama'],
            'jenis' => $aturan['jenis'],
            'durasi' => $durasiItem,
            't_mulai' => $pilihan,
            'jam_mulai' => ($bangun + $pilihan) % MENIT_SEHARI,
        ];
    }
    usort($items, fn ($a, $b) => $a['t_mulai'] <=> $b['t_mulai']);

    // --- 7. Susun baris tabel jadwal (mulai dari bangun sampai tidur) ---
    $barisJadwal = [[
        'waktu' => format_jam($bangun),
        'nama' => 'Bangun',
        'durasi' => '',
        'jenis' => 'bangun',
    ]];

    $gabungan = [];
    foreach ($kegiatan as $k) {
        $gabungan[] = [
            't' => $k['t_mulai'],
            'waktu' => rentang_jam($k['mulai'], $k['durasi']),
            'nama' => $k['nama'],
            'durasi' => format_durasi($k['durasi']),
            'jenis' => 'kegiatan',
        ];
    }
    foreach ($items as $item) {
        $gabungan[] = [
            't' => $item['t_mulai'],
            'waktu' => rentang_jam($item['jam_mulai'], $item['durasi']),
            'nama' => $item['nama'],
            'durasi' => format_durasi($item['durasi']),
            'jenis' => $item['jenis'],
        ];
    }
    usort($gabungan, fn ($a, $b) => $a['t'] <=> $b['t']);
    foreach ($gabungan as $baris) {
        unset($baris['t']);
        $barisJadwal[] = $baris;
    }

    $barisJadwal[] = [
        'waktu' => rentang_jam($tidurIdeal, $targetMenit),
        'nama' => 'Tidur',
        'durasi' => format_durasi($targetMenit),
        'jenis' => 'tidur',
    ];

    // --- 8. Blok garis waktu 24 jam (dalam jam dinding 00:00–24:00) ---
    $timeline = [];
    buat_blok($timeline, $tidurIdeal, $targetMenit, 'tidur', 'Tidur');
    foreach ($kegiatan as $k) {
        buat_blok($timeline, $k['mulai'], $k['durasi'], 'kegiatan', $k['nama']);
    }
    foreach ($items as $item) {
        buat_blok($timeline, $item['jam_mulai'], $item['durasi'], $item['jenis'], $item['nama']);
    }
    usort($timeline, fn ($a, $b) => $a['mulai'] <=> $b['mulai']);

    // --- 9. Simulasi rencana tidur pengguna ---
    $tidurDidapat = ($bangun - $rencana + MENIT_SEHARI) % MENIT_SEHARI;
    $kekurangan = $targetMenit - $tidurDidapat;

    $simulasi = [
        'rencana' => $rencana,
        'tidur_didapat' => $tidurDidapat,
        'kekurangan' => $kekurangan,
        'status' => 'Cukup tidur',
        'kelas_status' => 'sukses',
        'selisih_mulai' => 0,
        'catatan_mulai' => '',
    ];

    // Selisih jam mulai tidur dibanding jadwal ideal.
    $selisihMulai = ($rencana - $tidurIdeal + MENIT_SEHARI) % MENIT_SEHARI;
    $simulasi['selisih_mulai'] = $selisihMulai;
    if ($selisihMulai === 0) {
        $simulasi['catatan_mulai'] = 'sama dengan jadwal ideal';
    } elseif ($selisihMulai <= MENIT_SEHARI / 2) {
        $simulasi['catatan_mulai'] = 'lebih lambat ' . format_durasi($selisihMulai);
    } else {
        $simulasi['catatan_mulai'] = 'lebih cepat ' . format_durasi(MENIT_SEHARI - $selisihMulai);
    }

    // Tentukan status simulasi.
    if ($tidurDidapat === 0) {
        $simulasi['status'] = 'Tidak ada waktu tidur';
        $simulasi['kelas_status'] = 'danger';
        $peringatan[] = [
            'tingkat' => 'danger',
            'pesan' => 'Rencana tidur sama dengan jam bangun, jadi tidak ada waktu tidur sama sekali.',
        ];
    } elseif ($tidurDidapat < TIDUR_MINIMAL) {
        $simulasi['status'] = 'Kurang tidur';
        $simulasi['kelas_status'] = 'danger';
        $peringatan[] = [
            'tingkat' => 'danger',
            'pesan' => 'Tidur hanya ' . format_durasi($tidurDidapat)
                . ', kurang dari batas minimal ' . format_durasi(TIDUR_MINIMAL) . '.',
        ];
    } elseif ($tidurDidapat > 16 * 60) {
        $simulasi['status'] = 'Periksa jam tidur';
        $simulasi['kelas_status'] = 'warning';
        $peringatan[] = [
            'tingkat' => 'warning',
            'pesan' => 'Rencana tidur menghasilkan ' . format_durasi($tidurDidapat)
                . ' tidur. Periksa kembali jam rencana tidurmu.',
        ];
    } elseif ($kekurangan > 0) {
        $simulasi['status'] = 'Di bawah target';
        $simulasi['kelas_status'] = 'warning';
        $peringatan[] = [
            'tingkat' => 'warning',
            'pesan' => 'Masih kurang ' . format_durasi($kekurangan) . ' dari target '
                . format_durasi($targetMenit) . '.',
        ];
    } elseif ($kekurangan < 0) {
        $peringatan[] = [
            'tingkat' => 'info',
            'pesan' => 'Tidurmu ' . format_durasi(-$kekurangan) . ' lebih lama dari target.',
        ];
    }

    // Cek rencana tidur yang menabrak kegiatan atau jadwal makan/mandi.
    $tidurDidapatTeks = rentang_jam($rencana, $tidurDidapat);
    if ($tidurDidapat > 0) {
        $tRencana = ($rencana - $bangun + MENIT_SEHARI) % MENIT_SEHARI;
        $bentrok = [];
        foreach ($kegiatan as $k) {
            if ($tRencana < $k['t_selesai'] && $k['t_mulai'] < $tRencana + $tidurDidapat) {
                $bentrok[] = "'{$k['nama']}'";
            }
        }
        foreach ($items as $item) {
            if ($tRencana < $item['t_mulai'] + $item['durasi'] && $item['t_mulai'] < $tRencana + $tidurDidapat) {
                $bentrok[] = "'{$item['nama']}'";
            }
        }
        if ($bentrok) {
            $peringatan[] = [
                'tingkat' => 'danger',
                'pesan' => 'Rencana tidur ' . $tidurDidapatTeks . ' bertabrakan dengan '
                    . implode(', ', array_unique($bentrok)) . '.',
            ];
        }
    }

    return [
        'ada_kegiatan' => $adaKegiatan,
        'kegiatan_pertama' => $kegiatanPertama,
        'prep' => $prep,
        'makan' => $makan,
        'mandi' => $mandi,
        'target_menit' => $targetMenit,
        'bangun' => $bangun,
        'tidur_ideal' => $tidurIdeal,
        'kegiatan' => $kegiatan,
        'items' => $items,
        'baris_jadwal' => $barisJadwal,
        'timeline' => $timeline,
        'peringatan' => $peringatan,
        'simulasi' => $simulasi,
    ];
}

/**
 * Mengurangi daftar interval dengan satu potongan [awal, akhir].
 * Dipakai agar satu waktu kosong tidak dipakai dua kali.
 */
function potong_interval(array $daftar, int $awalPotong, int $akhirPotong): array
{
    $hasil = [];
    foreach ($daftar as $interval) {
        [$awal, $akhir] = $interval;

        // Tidak bersinggungan: biarkan utuh.
        if ($akhirPotong <= $awal || $awalPotong >= $akhir) {
            $hasil[] = [$awal, $akhir];
            continue;
        }
        if ($awalPotong > $awal) {
            $hasil[] = [$awal, $awalPotong];
        }
        if ($akhirPotong < $akhir) {
            $hasil[] = [$akhirPotong, $akhir];
        }
    }
    return array_values(array_filter($hasil, fn ($i) => $i[1] > $i[0]));
}

/**
 * Mencari bagian-bagian kosong dari rentang $rentang setelah dikurangi $sibuk.
 * Contoh: [0, 600] dikurangi [120, 180] menjadi [0,120] dan [180,600].
 */
function selisih_interval(array $rentang, array $sibuk): array
{
    $hasil = [];
    $posisi = $rentang[0];

    foreach ($sibuk as $interval) {
        [$awal, $akhir] = $interval;
        if ($awal > $posisi) {
            $hasil[] = [$posisi, min($awal, $rentang[1])];
        }
        $posisi = max($posisi, $akhir);
        if ($posisi >= $rentang[1]) {
            break;
        }
    }
    if ($posisi < $rentang[1]) {
        $hasil[] = [$posisi, $rentang[1]];
    }

    return array_values(array_filter($hasil, fn ($i) => $i[1] > $i[0]));
}

/**
 * Menambahkan satu blok ke garis waktu. Blok yang melewati tengah malam
 * dipecah menjadi dua bagian agar tetap pas di garis 00:00–24:00.
 */
function buat_blok(array &$daftar, int $mulai, int $durasi, string $jenis, string $nama): void
{
    if ($durasi <= 0) {
        return;
    }

    $mulai = (($mulai % MENIT_SEHARI) + MENIT_SEHARI) % MENIT_SEHARI;
    $sisa = $durasi;

    while ($sisa > 0) {
        $panjang = min($sisa, MENIT_SEHARI - $mulai);
        if ($panjang > 0) {
            $daftar[] = [
                'jenis' => $jenis,
                'nama' => $nama,
                'mulai' => $mulai,
                'kiri' => round($mulai / MENIT_SEHARI * 100, 4),
                'lebar' => round($panjang / MENIT_SEHARI * 100, 4),
                'keterangan' => format_jam($mulai) . '–' . format_jam($mulai + $panjang),
            ];
        }
        $sisa -= $panjang;
        $mulai = 0;
    }
}

/** Isi berkas teks (.txt) hasil unduhan dari jadwal yang sudah dihitung. */
function unduh_teks(array $hasil): string
{
    $baris = [];
    $baris[] = 'RitmeKu — Jadwal Harian';
    $baris[] = 'Diunduh: ' . date('d-m-Y H:i');
    $baris[] = str_repeat('=', 46);
    $baris[] = 'Jam bangun      : ' . format_jam($hasil['bangun']);
    $baris[] = 'Jam tidur ideal : ' . format_jam($hasil['tidur_ideal']);
    $baris[] = 'Target tidur    : ' . format_durasi($hasil['target_menit']);
    $baris[] = 'Rencana tidur   : ' . format_jam($hasil['simulasi']['rencana'])
        . ' (' . format_durasi($hasil['simulasi']['tidur_didapat'])
        . ', ' . $hasil['simulasi']['status'] . ')';
    $baris[] = '';
    $baris[] = 'JADWAL HARIAN';
    $baris[] = str_repeat('-', 46);

    foreach ($hasil['baris_jadwal'] as $r) {
        $durasi = $r['durasi'] !== '' ? ' (' . $r['durasi'] . ')' : '';
        $baris[] = $r['waktu'] . ' — ' . $r['nama'] . $durasi;
    }

    $baris[] = '';
    $baris[] = 'CATATAN';
    $baris[] = str_repeat('-', 46);
    if ($hasil['peringatan']) {
        foreach ($hasil['peringatan'] as $p) {
            $baris[] = '- ' . $p['pesan'];
        }
    } else {
        $baris[] = '- Tidak ada peringatan; jadwal tersusun tanpa bentrok.';
    }
    $baris[] = '';
    $baris[] = 'Jadwal ini adalah saran, bukan pengganti nasihat kesehatan.';

    return implode(PHP_EOL, $baris) . PHP_EOL;
}

/** Isi berkas CSV hasil unduhan, aman untuk dibuka di Excel atau Google Sheets. */
function unduh_csv(array $hasil): string
{
    $berkas = fopen('php://temp', 'r+');
    if ($berkas === false) {
        return '';
    }

    fputcsv($berkas, ['Waktu', 'Kegiatan', 'Durasi'], ',', '"', '');
    foreach ($hasil['baris_jadwal'] as $r) {
        fputcsv($berkas, [$r['waktu'], $r['nama'], $r['durasi'] !== '' ? $r['durasi'] : '-'], ',', '"', '');
    }

    fputcsv($berkas, [], ',', '"', '');
    fputcsv($berkas, ['Ringkasan', 'Nilai', ''], ',', '"', '');
    fputcsv($berkas, ['Jam bangun', format_jam($hasil['bangun']), ''], ',', '"', '');
    fputcsv($berkas, ['Jam tidur ideal', format_jam($hasil['tidur_ideal']), ''], ',', '"', '');
    fputcsv($berkas, ['Target tidur', format_durasi($hasil['target_menit']), ''], ',', '"', '');
    fputcsv($berkas, ['Rencana tidur', format_jam($hasil['simulasi']['rencana']), ''], ',', '"', '');
    fputcsv($berkas, ['Lama tidur didapat', format_durasi($hasil['simulasi']['tidur_didapat']), ''], ',', '"', '');
    fputcsv($berkas, ['Status', $hasil['simulasi']['status'], ''], ',', '"', '');

    rewind($berkas);
    $isi = stream_get_contents($berkas);
    fclose($berkas);

    return $isi === false ? '' : $isi;
}
