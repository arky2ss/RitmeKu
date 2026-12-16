# RitmeKu — Pengatur & Simulator Jadwal Tidur, Makan, dan Mandi

Aplikasi web sederhana untuk membantu mahasiswa menyusun jadwal harian yang sehat di sela
kegiatan tetap seperti kuliah atau kerja. Isi kegiatan dan durasi harianmu, lalu RitmeKu
menghitung jam bangun, jam tidur ideal, waktu makan, dan waktu mandi, serta menyimulasikan
rencana jam tidurmu.

Dibuat untuk tugas kuliah perorangan dengan **PHP 8 murni, HTML, dan CSS** — tanpa framework,
tanpa database, tanpa login.

---

## 1. Masalah

Mahasiswa dengan jadwal kuliah dan tugas yang padat sering kesulitan menentukan jam tidur,
makan, dan mandi. Akibatnya muncul kebiasaan begadang, telat makan, atau berangkat ke kampus
dengan terburu-buru karena waktu persiapan dan perjalanan tidak diperhitungkan.

Menghitung semuanya secara manual juga merepotkan: jam bangun harus mundur dari jam kuliah,
jam tidur harus mundur dari jam bangun, sementara makan dan mandi harus dicari celahnya di
antara kegiatan yang sudah tetap.

## 2. Pengguna

- **Mahasiswa** yang punya jadwal kuliah padat dan ingin mengatur tidur, makan, serta mandi.
- **Pekerja dengan jam kerja tetap** yang ingin menyusun rutinitas harian.
- **Siapa pun** yang ingin mencoba memperbaiki jam tidurnya tanpa aplikasi berbayar.

Aplikasi ini dipakai perorangan, tanpa akun. Cukup buka halaman, isi form, dan lihat hasilnya.

## 3. Fitur

Aplikasi ini punya tiga fitur yang saling melengkapi:

1. **Menyusun dan menyimulasikan jadwal harian** (fitur inti).
2. **Menyimpan jadwal** dengan nama pilihan sendiri, maksimal 5 jadwal, bisa dibuka lagi
   dan dihapus.
3. **Mengunduh jadwal** sebagai berkas teks (`.txt`) atau CSV (`.csv`).

### 3.1 Menyusun dan menyimulasikan jadwal

#### Input

- Daftar kegiatan tetap: nama, jam mulai, dan jam selesai (6 baris, boleh dikosongkan).
- Target lama tidur (default **7,5 jam**).
- Lama persiapan dan perjalanan (default 30 menit).
- Lama mandi (default 20 menit).
- Lama makan (default 20 menit).
- Rencana tidur jam berapa untuk simulasi.

#### Proses

- Menyusun jadwal 24 jam: tidur, bangun, sarapan, siap-siap & perjalanan, makan siang,
  mandi sore, dan makan malam. Durasi mandi yang diisi dipakai untuk satu sesi mandi sore,
  sesuai jam wajar yang diminta.
- **Jam bangun** dihitung mundur dari kegiatan pertama, dengan menyisakan waktu sarapan dan
  siap-siap: `jam bangun = jam mulai kegiatan paling pagi − lama makan − lama persiapan & perjalanan`.
- Setelah bangun, urutannya: **sarapan**, lalu **siap-siap & perjalanan** (blok abu-abu di
  jadwal dan garis waktu), baru kemudian kegiatan pertama.
- **Jam tidur ideal** dihitung mundur dari jam bangun:
  `jam tidur = jam bangun − target lama tidur`.
- **Makan dan mandi** diletakkan di waktu kosong yang paling dekat dengan jam wajarnya:
  sarapan 07.00, makan siang 12.30, mandi sore 17.00, makan malam 19.00.
- Jika tidak ada waktu kosong yang cukup, item **tidak dipaksakan** dan muncul peringatan.
- Mendukung waktu yang melewati tengah malam, misalnya kegiatan 22.00–01.00 atau tidur
  23.30–07.00.

#### Simulasi

- Pengguna memasukkan rencana jam tidur.
- Ditampilkan perbandingan dengan jadwal ideal: jam tidur, jam bangun, lama tidur yang didapat,
  dan kekurangan tidur.
- Peringatan muncul jika:
  - tidur kurang dari **7 jam**,
  - tidur di bawah target,
  - rencana tidur bertabrakan dengan kegiatan atau jadwal makan/mandi,
  - ada kegiatan tetap yang saling bentrok,
  - kegiatan menabrak waktu tidur ideal,
  - tidak ada waktu kosong untuk makan atau mandi.

#### Tampilan

- Bahasa Indonesia.
- Responsif dan nyaman di HP (form satu kolom, tabel bisa digeser, garis waktu bisa digeser).
- Hasil berupa **tabel jadwal** dan **garis waktu 24 jam berwarna**.
- Tombol **Isi Data Contoh** dan **Reset**.
- Seluruh output dinamis dilindungi `htmlspecialchars()`.

### 3.2 Simpan jadwal

- Isi form seperti biasa, lalu beri nama pada bagian **Simpan jadwal** dan tekan tombol
  **Simpan Jadwal**.
- Jadwal disimpan ke satu berkas JSON di `data/jadwal.json` — tanpa database, jadi mudah
  dipasang di hosting gratis. Folder `data/` dibuat otomatis bila belum ada.
- Daftar **Jadwal tersimpan** di bawah form menampilkan nama, tanggal dibuat, dan jumlah
  kegiatan tetap. Setiap baris punya tombol **Buka** dan **Hapus**.
- **Buka** memuat kembali isian jadwal lalu menghitung ulang hasilnya (tabel, garis waktu,
  simulasi), jadi bisa diunduh lagi atau diubah sebelum disimpan.
- **Hapus** memakai konfirmasi browser sebelum jadwal dibuang dari daftar.
- Setelah menyimpan, halaman dialihkan ke jadwal yang baru disimpan sehingga menekan
  *refresh* tidak membuat data ganda.
- Nama jadwal hanya disimpan bila seluruh isian jadwal lolos validasi. Nama yang hanya berisi
  spasi dianggap kosong, dan spasi berlebih dirapikan.

### 3.3 Unduh jadwal

- Pada halaman hasil tersedia tombol **Unduh TXT** dan **Unduh CSV**.
- TXT berisi ringkasan (jam bangun, jam tidur ideal, target, rencana tidur), tabel jadwal,
  dan daftar peringatan.
- CSV berisi kolom `Waktu, Kegiatan, Durasi` ditambah ringkasan di bagian bawah, siap dibuka
  di Excel atau Google Sheets.
- Form unduhan mengirim ulang isian jadwal ke `unduh.php`; di sana input divalidasi ulang
  dengan fungsi yang sama seperti halaman utama. Format selain `txt`/`csv` atau jadwal yang
  tidak valid ditolak dengan halaman galat (HTTP 400).

### 3.4 Aturan batas dan validasi server

Semua aturan diperiksa di PHP, bukan hanya atribut HTML (`maxlength`, `min`, `max`).

| Aturan | Batas | Perilaku bila dilanggar |
|---|---|---|
| Nama jadwal | wajib, 1–60 karakter | penyimpanan ditolak dengan pesan kesalahan |
| Jadwal tersimpan | maksimal 5 | jadwal ke-6 ditolak; pengguna diminta menghapus satu dulu |
| Lama persiapan, mandi, makan | 0–600 menit | input ditolak |
| Target lama tidur | 0,5–14 jam | input ditolak |
| Format jam | `HH:MM` | input ditolak |
| Format unduhan | hanya `txt` atau `csv` | halaman galat 400, berkas tidak dibuat |
| Berkas data | satu berkas JSON | ditulis dengan kunci berkas (`LOCK_EX`) |

Batas 60 karakter dihitung per karakter (UTF-8), bukan per byte, dan spasi di awal/akhir
serta spasi ganda dirapikan lebih dulu.

## 4. Struktur folder

```
ritmeku/
├── index.php          # Form input, tampilan hasil, simpan/buka/hapus jadwal (HTML)
├── scheduler.php      # Logika: validasi, perhitungan jadwal, simulasi, blok garis waktu,
│                      #          isi berkas TXT/CSV
├── penyimpanan.php    # Penyimpanan JSON: simpan, muat, buka, hapus (maks 5 jadwal)
├── unduh.php          # Endpoint unduh TXT/CSV dengan validasi ulang
├── uji_bva.php        # Pengujian Analisis Nilai Batas untuk fitur simpan jadwal
├── data/
│   ├── .htaccess      # Menolak akses langsung ke berkas jadwal dari browser (Apache)
│   └── jadwal.json    # Dibuat otomatis saat jadwal pertama disimpan
├── assets/
│   └── style.css      # Tampilan responsif
├── bukti/             # Tangkapan layar bukti fitur berjalan (bagian 11)
│   └── *.png
└── README.md
```

Logika perhitungan dipisahkan dari tampilan:

- `scheduler.php` tidak mencetak HTML. Isinya fungsi murni untuk mengolah menit dan menghasilkan
  array hasil, termasuk `unduh_teks()` dan `unduh_csv()`.
- `penyimpanan.php` juga tidak mencetak HTML. Isinya fungsi baca/tulis berkas JSON dan
  validasi nama jadwal.
- `index.php` hanya membaca hasil dari kedua modul di atas lalu menampilkannya dengan `e()`
  (pembungkus `htmlspecialchars`); `unduh.php` hanya mengirim berkas unduhan.

## 5. Cara menjalankan

### A. Dengan XAMPP di Windows

1. Unduh dan instal **XAMPP** dari <https://www.apachefriends.org>, lalu buka **XAMPP Control Panel**.
2. Klik **Start** pada baris **Apache**.
3. Salin folder `ritmeku` ke dalam folder `htdocs` XAMPP, biasanya:
   `C:\xampp\htdocs\ritmeku`
4. Buka browser dan akses:
   <http://localhost/ritmeku/>
5. Untuk melihat data contoh, klik tombol **Isi Data Contoh**, lalu **Susun Jadwal**.

> Jika Apache gagal start, biasanya port 80 dipakai aplikasi lain. Ubah port Apache lewat
> `Config > httpd.conf` (misalnya menjadi `Listen 8080`), lalu akses
> `http://localhost:8080/ritmeku/`.

### B. Dengan PHP built-in server

Prasyarat: PHP 8 sudah terpasang dan perintah `php` tersedia di PATH.

1. Buka terminal (Command Prompt / PowerShell / Git Bash).
2. Masuk ke folder aplikasi:
   ```bash
   cd C:\xampp\htdocs\ritmeku
   ```
3. Jalankan server:
   ```bash
   php -S localhost:8000
   ```
4. Buka browser ke <http://localhost:8000>.
5. Hentikan server dengan `Ctrl + C`.

Tidak ada proses instalasi database, migrasi, atau `composer install`. Pastikan folder
`data/` bisa ditulis oleh PHP (dibuat otomatis dengan izin `0775`; di hosting Linux biasanya
cukup tanpa pengaturan tambahan). Berkas `data/jadwal.json` muncul setelah jadwal pertama
disimpan dan tidak perlu dibuat manual.

## 6. Cara memakai data contoh

Isi form seperti berikut (atau cukup klik **Isi Data Contoh**):

| Isian | Nilai |
|---|---|
| Kegiatan 1 | Kuliah, 07:30–12:00 |
| Kegiatan 2 | Kuliah, 13:00–16:00 |
| Persiapan & perjalanan | 30 menit |
| Lama mandi | 20 menit |
| Lama makan | 20 menit |
| Target lama tidur | 7,5 jam |
| Rencana tidur | 01:00 |

Tekan **Susun Jadwal**.

## 7. Contoh hasil dan hitungan manual

### Hitungan manual

1. **Jam bangun** — kegiatan paling pagi mulai 07.30, makan 20 menit, persiapan & perjalanan
   30 menit: `07.30 − 20 menit − 30 menit = 06.40`.
2. **Jam tidur ideal** — target 7,5 jam = 7 jam 30 menit, mundur dari 06.40:
   `06.40 − 7.30 = 23.10` (malam sebelumnya, melewati tengah malam).
3. **Sarapan** — jam wajar 07.00. Waktu kosong setelah bangun 06.40–07.00 cukup untuk
   20 menit, jadi sarapan **06.40–07.00**.
4. **Siap-siap & perjalanan** — 30 menit tepat sebelum kuliah, jadi **07.00–07.30**.
5. **Makan siang** — jam wajar 12.30. Waktu kosong 12.00–13.00, jadi makan siang
   **12.30–12.50**.
6. **Mandi sore** — jam wajar 17.00, di luar kuliah, jadi **17.00–17.20**.
7. **Makan malam** — jam wajar 19.00, di luar kuliah, jadi **19.00–19.20**.
8. **Simulasi tidur 01.00** — dari 01.00 sampai bangun 06.40 hanya **5 jam 40 menit**.
   Kekurangan dari target 7 jam 30 menit = **1 jam 50 menit**, dan karena kurang dari 7 jam
   muncul peringatan.

### Hasil yang ditampilkan aplikasi

Tabel jadwal:

| Waktu | Kegiatan | Durasi |
|---|---|---|
| 06:40 | Bangun | — |
| 06:40 – 07:00 | Sarapan | 20 menit |
| 07:00 – 07:30 | Siap-siap & perjalanan | 30 menit |
| 07:30 – 12:00 | Kuliah | 4 jam 30 menit |
| 12:30 – 12:50 | Makan siang | 20 menit |
| 13:00 – 16:00 | Kuliah | 3 jam |
| 17:00 – 17:20 | Mandi sore | 20 menit |
| 19:00 – 19:20 | Makan malam | 20 menit |
| 23:10 – 06:40 (+1 hari) | Tidur | 7 jam 30 menit |

Ringkasan dan simulasi:

- Jam bangun: **06:40** (20 menit sarapan + 30 menit siap-siap sebelum Kuliah pukul 07:30).
- Jam tidur ideal: **23:10**.
- Lama tidur: **7 jam 30 menit**.
- Rencana tidur 01:00 menghasilkan **5 jam 40 menit** tidur.
- Kekurangan tidur: **1 jam 50 menit**.
- Status: **Kurang tidur**.
- Peringatan: *“Tidur hanya 5 jam 40 menit, kurang dari batas minimal 7 jam.”*

Garis waktu 24 jam menampilkan blok:

- ungu = tidur (23.10–24.00 dan 00.00–06.40),
- abu-abu = siap-siap & perjalanan (07.00–07.30),
- oranye = kegiatan tetap (kuliah),
- hijau = makan (sarapan, makan siang, makan malam),
- biru = mandi sore.

Hasil ini sudah dicocokkan dengan hitungan manual di atas dan sesuai.

## 8. Cara kerja kode secara sederhana

### Alur halaman (`index.php`)

1. Memuat `scheduler.php`.
2. Jika tombol **Susun Jadwal** ditekan (metode POST), panggil `proses_form($_POST)`.
3. Jika ada kesalahan input, tampilkan daftar pesan kesalahan dan isian tetap dipertahankan.
4. Jika valid, tampilkan ringkasan, peringatan, tabel jadwal, garis waktu, dan simulasi.
5. Tombol **Isi Data Contoh** membuka `index.php?contoh=1`; tombol **Reset** membuka
   `index.php` tanpa data.

Alur tiga fitur tambahan:

| Aksi | Permintaan | Yang terjadi |
|---|---|---|
| Simpan Jadwal | `POST index.php` dengan `aksi=simpan` | validasi form → validasi nama & batas 5 → tulis JSON → alihkan ke `index.php?buka=<id>&status=tersimpan` |
| Buka | `GET index.php?buka=<id>` | muat JSON → normalisasi isian → hitung ulang jadwal → tampilkan |
| Hapus | `POST index.php` dengan `aksi=hapus` | hapus satu entri JSON → alihkan ke `index.php?status=dihapus` |
| Unduh | `POST unduh.php` dengan `format=txt`/`csv` | validasi ulang → kirim berkas dengan header `Content-Disposition` |

Pesan status diambil dari kode yang dikenal (`tersimpan`, `dihapus`, `tidak_ditemukan`,
`gagal_hapus`), jadi teks dari URL tidak pernah ditampilkan langsung.

### Perhitungan waktu (`scheduler.php`)

Semua waktu diubah menjadi **menit** agar mudah dihitung:

- `07:30` menjadi `450`,
- `23:30` menjadi `1410`,
- `01:00` menjadi `60`.

Untuk menangani jadwal yang melewati tengah malam, dipakai dua trik:

1. **Durasi kegiatan** dihitung dengan rumus melingkar 24 jam:
   `durasi = (selesai − mulai + 1440) % 1440`.
   Contoh 22.00–01.00 menghasilkan 180 menit, bukan angka negatif.
2. **Waktu dari jam bangun** disimpan sebagai `t` (menit sejak bangun). Tidur ideal berada
   pada `t = 1440 − target`, sehingga tidur malam yang melewati tengah malam tetap satu rentang
   yang utuh.

Langkah penyusunan jadwal:

1. Validasi semua input (format jam, nama kegiatan, durasi, target, rencana tidur).
2. Cari kegiatan paling pagi, hitung jam bangun (dikurangi durasi makan dan persiapan &
   perjalanan), lalu hitung jam tidur ideal.
3. Ubah semua kegiatan ke koordinat `t` dan deteksi kegiatan yang saling bentrok.
4. Deteksi kegiatan yang menabrak waktu tidur ideal.
5. Hitung **waktu kosong** di antara kegiatan (fungsi `selisih_interval`).
6. Untuk setiap aturan (sarapan, makan siang, mandi sore, makan malam):
   - cari slot kosong yang cukup,
   - pilih titik mulai yang paling dekat dengan jam wajar tanpa keluar dari slot,
   - potong slot tersebut agar tidak dipakai dua kali (`potong_interval`),
   - jika tidak ada slot, tambahkan peringatan dan lewati item.
7. Susun baris tabel dan blok garis waktu. Blok yang melewati tengah malam dipecah menjadi
   dua bagian oleh `buat_blok`.
8. Simulasikan rencana tidur, hitung kekurangan tidur, status, dan bentroknya.

### Penyimpanan jadwal (`penyimpanan.php`)

- `muat_semua_jadwal()` membaca `data/jadwal.json`; berkas yang tidak ada atau rusak
  dianggap daftar kosong sehingga halaman tidak pernah gagal total.
- `simpan_jadwal()` merapikan nama, menjalankan `validasi_nama_jadwal()`, menolak bila sudah
  ada 5 jadwal, lalu menambahkan entri baru `{id, nama, dibuat, nilai}` di urutan teratas.
- `hapus_jadwal()` menulis ulang berkas tanpa entri yang dihapus.
- `nilai_form_tersimpan()` (di `scheduler.php`) mengubah kembali isian jadwal yang tersimpan
  menjadi bentuk form yang aman, lalu `proses_nilai()` menghitung ulang hasilnya.
- Berkas ditulis dengan `LOCK_EX` agar dua permintaan yang hampir bersamaan tidak saling
  menimpa.

### Keamanan dan validasi

- Semua input dicek: jam harus `HH:MM`, nama kegiatan wajib diisi bila jam diisi, durasi
  0–600 menit, target tidur 0,5–14 jam, nama jadwal 1–60 karakter, maksimal 5 jadwal.
- Semua teks yang berasal dari pengguna ditampilkan lewat `e()`, yaitu
  `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, sehingga tag HTML tidak dieksekusi.
- Nama jadwal dan isian yang dibaca dari JSON dinormalisasi lebih dulu, dan hanya berisi
  teks (bukan struktur HTML) karena ditampilkan lewat `e()`.
- Berkas `data/jadwal.json` tidak bisa diunduh langsung lewat browser di Apache karena
  `data/.htaccess` menolak semua akses. Pada `php -S`, berkas JSON dapat diakses; untuk
  pemakaian pribadi ini dapat diterima, tetapi untuk hosting sebaiknya tetap memakai Apache
  atau menaruh folder data di luar document root.
- Tidak ada `eval` maupun query database; satu-satunya berkas yang ditulis adalah
  `data/jadwal.json`.

### Batasan yang disengaja

- Kegiatan yang sudah bentrok tetap ditampilkan dengan peringatan; aplikasi tidak menggeser
  kegiatan pengguna secara otomatis.
- Jika waktu kosong tidak cukup, makan atau mandi tidak dipaksakan.
- Jam bangun mengikuti kegiatan paling pagi. Bila tidak ada kegiatan, dipakai asumsi 07.00
  dan hal ini diberi keterangan.
- Persiapan & perjalanan dihitung sebagai blok **Siap-siap & perjalanan** yang tampil di
  jadwal dan garis waktu, tepat sebelum kegiatan pertama. Karena blok ini memakai waktu,
  sarapan diletakkan setelah bangun dan jam bangun menjadi lebih awal.

## 9. Langkah upload ke repositori GitHub publik

1. Buat akun GitHub di <https://github.com> bila belum punya.
2. Klik **New repository**, isi nama `ritmeku`, pilih **Public**, jangan centang
   “Add a README file” (README sudah ada di folder), lalu klik **Create repository**.
3. Buka terminal di folder aplikasi:
   ```bash
   cd C:\xampp\htdocs\ritmeku
   ```
4. Inisialisasi Git dan buat commit pertama:
   ```bash
   git init
   git add .
   git commit -m "RitmeKu: pengatur dan simulator jadwal tidur, makan, dan mandi"
   ```
5. Ubah nama branch menjadi `main`:
   ```bash
   git branch -M main
   ```
6. Hubungkan ke repositori GitHub (ganti `USERNAME` dengan nama akun GitHub kamu):
   ```bash
   git remote add origin https://github.com/USERNAME/ritmeku.git
   ```
7. Unggah:
   ```bash
   git push -u origin main
   ```
8. Buka `https://github.com/USERNAME/ritmeku`, pastikan status repositori **Public** dan
   semua file (`index.php`, `scheduler.php`, `assets/style.css`, `README.md`) terlihat.

Catatan:

- Jangan mengunggah folder `vendor`, file `.env`, atau konfigurasi pribadi. Proyek ini tidak
  membutuhkannya.
- Jika diminta login saat `git push`, gunakan **Personal Access Token** GitHub sebagai
  password, atau pasang Git Credential Manager.
- Untuk mengecek status sebelum push:
  ```bash
  git status
  ```
- Jika repositori dibuat dengan README dari GitHub, jalankan `git pull --rebase origin main`
  terlebih dahulu, lalu `git push -u origin main`.

## 10. Ringkasan pemenuhan ketentuan tugas

| Ketentuan | Status |
|---|---|
| PHP 8 murni, HTML, CSS | Ya, tanpa framework/database |
| Tanpa login | Ya |
| Tombol Isi Data Contoh dan Reset | Ya |
| Hasil tabel dan garis waktu 24 jam berwarna | Ya |
| Mendukung waktu lewat tengah malam | Ya |
| Validasi input dan `htmlspecialchars` | Ya |
| Peringatan bila tidak ada waktu kosong | Ya, item tidak dipaksakan |
| Logika perhitungan dipisah | Ya, `scheduler.php` |
| Tampilan bahasa Indonesia dan ramah HP | Ya |
| Simpan jadwal: nama, maks 5, buka, hapus | Ya, `penyimpanan.php` + `data/jadwal.json` |
| Unduh jadwal TXT dan CSV | Ya, `unduh.php` |
| Validasi batas di server (bukan hanya HTML) | Ya |
| README dan contoh hasil | Ya |
| `php -l` semua file PHP | Ya, tanpa kesalahan sintaks |
| Uji Analisis Nilai Batas (BVA) | Ya, `uji_bva.php`, 20 kasus lulus |

## 11. Bukti fitur berjalan (tangkapan layar)

Tangkapan layar di bawah diambil dari aplikasi yang benar-benar dijalankan dengan
`php -S localhost:8000` pada PHP 8.5, lalu dirender memakai Chrome headless. Isian yang
dipakai adalah data contoh dari bagian 6 (Kuliah 07:30–12:00 dan 13:00–16:00, target 7,5 jam,
rencana tidur 01:00).

### 11.1 Form terisi lewat tombol Isi Data Contoh

![Form dengan data contoh](bukti/01-form-data-contoh.png)

Tombol **Isi Data Contoh** mengisi dua kegiatan kuliah, durasi, target, dan rencana tidur 01:00.

### 11.2 Hasil jadwal, garis waktu, dan simulasi (desktop)

![Hasil jadwal ideal dan simulasi](bukti/02-hasil-jadwal.png)

Hasil ini sama dengan hitungan manual di bagian 7: jam bangun **06:40**, jam tidur ideal
**23:10**, sarapan 06:40–07:00, siap-siap 07:00–07:30, makan siang 12:30–12:50, mandi sore
17:00–17:20, makan malam 19:00–19:20. Simulasi tidur 01:00 menghasilkan **5 jam 40 menit**,
kurang **1 jam 50 menit**, dengan status **Kurang tidur** dan peringatan batas minimal 7 jam.

### 11.3 Tampilan di HP (lebar 390 px)

![Hasil jadwal pada layar HP](bukti/03-hasil-jadwal-hp.png)

Form menjadi satu kolom, tombol menumpuk, tabel dan garis waktu bisa digeser ke samping tanpa
membuat seluruh halaman melebar (lebar dokumen tetap 390 px, isi tabel digeser di dalam kartunya).

### 11.4 Validasi input

![Pesan kesalahan validasi](bukti/04-validasi.png)

Jam tidak valid, durasi bukan angka, target 20 jam, dan rencana tidur salah format ditolak dengan
pesan yang jelas, sementara isian lain tetap dipertahankan.

### 11.5 Kegiatan melewati tengah malam

![Kegiatan 22:00–01:00 dan peringatan bentrok](bukti/05-lewat-tengah-malam.png)

Kegiatan **22:00–01:00** dihitung sebagai **3 jam** (bukan negatif), tampil sebagai dua bagian pada
garis waktu, dan sistem memperingatkan bahwa kegiatan itu bertabrakan dengan waktu tidur ideal
23:40–07:10.

### 11.6 Ringkasan bukti per fitur

| Fitur | Bukti |
|---|---|
| Tombol Isi Data Contoh | 11.1 |
| Perhitungan jam bangun, tidur ideal, makan, mandi | 11.2 |
| Tabel jadwal + tanda (+1 hari) | 11.2 dan 11.5 |
| Garis waktu 24 jam berwarna | 11.2 dan 11.5 |
| Simulasi rencana tidur dan peringatan | 11.2 |
| Tampilan ramah HP | 11.3 |
| Validasi input | 11.4 |
| Dukungan waktu lewat tengah malam | 11.5 |

## 12. Pengujian Analisis Nilai Batas (BVA) — fitur simpan jadwal

Fitur yang diuji: **Simpan jadwal**. Ada dua batas angka yang diuji:

1. Panjang nama jadwal: **1–60 karakter**.
2. Jumlah jadwal tersimpan: **maksimal 5**.

Nilai uji diambil tepat di bawah batas, tepat pada batas, dan tepat di atas batas, sesuai
cara kerja BVA. Jalankan pengujian dengan:

```bash
php uji_bva.php
```

Skrip memakai berkas JSON sementara di folder temp sistem, jadi `data/jadwal.json` tidak
tersentuh. Hasil pengujian terakhir pada PHP 8.5.11:

### 12.1 Batas panjang nama (1–60 karakter)

| # | Nilai uji | Posisi terhadap batas | Harapan | Hasil |
|---|---|---|---|---|
| 1 | 0 karakter (`""`) | di bawah batas bawah | ditolak | ditolak ✓ |
| 2 | 5 spasi | 0 karakter efektif | ditolak | ditolak ✓ |
| 3 | 1 karakter (`A`) | tepat batas bawah | diterima | diterima ✓ |
| 4 | 2 karakter (`AB`) | tepat di atas batas bawah | diterima | diterima ✓ |
| 5 | 59 karakter | tepat di bawah batas atas | diterima | diterima ✓ |
| 6 | 60 karakter | tepat batas atas | diterima | diterima ✓ |
| 7 | 60 karakter `é` | batas atas multibyte | diterima | diterima ✓ |
| 8 | 61 karakter | tepat di atas batas atas | ditolak | ditolak ✓ |
| 9 | 100 karakter | jauh di atas batas | ditolak | ditolak ✓ |

Kasus tambahan (#10): nama `"   Jadwal   rapi   "` disimpan sebagai `"Jadwal rapi"` — spasi
berlebih dirapikan, bukan ditolak.

### 12.2 Batas jumlah jadwal (maksimal 5)

| # | Skenario | Harapan | Hasil |
|---|---|---|---|
| 11 | Simpan jadwal ke-4 | diterima, total 4 | sesuai ✓ |
| 12 | Simpan jadwal ke-5 | diterima, total 5 | sesuai ✓ |
| 13 | Simpan jadwal ke-6 | ditolak, total tetap 5 | sesuai ✓ |
| 14 | Hapus satu jadwal | berhasil | sesuai ✓ |
| 15 | Simpan lagi setelah ada slot | diterima, total 5 | sesuai ✓ |

### 12.3 Bukti jadwal bisa dibuka dan dihapus

| # | Skenario | Hasil |
|---|---|---|
| 16 | Ambil jadwal berdasarkan id | ditemukan ✓ |
| 17 | Isian ikut tersimpan (Kuliah 07:30) | sama ✓ |
| 18 | Hapus jadwal tersebut | `true` ✓ |
| 19 | Hapus dua kali | `false` ✓ |
| 20 | Ambil id yang tidak ada | `null` ✓ |

### 12.4 Ringkasan hasil

```
Total: 20 kasus, 20 lulus, 0 gagal.
HASIL: SEMUA KASUS LULUS
```

Skrip keluar dengan kode `0` bila semua kasus lulus dan `1` bila ada yang gagal, sehingga
bisa dipakai di pemeriksaan otomatis.

### 12.5 Pemeriksaan ketiga fitur lewat HTTP

Selain BVA, ketiga fitur dijalankan dengan `php -S localhost:8123` dan diuji memakai `curl`:

| Pemeriksaan | Hasil |
|---|---|
| `GET index.php` | 200, bagian Simpan jadwal dan Jadwal tersimpan tampil |
| Susun jadwal data contoh | 200, jam bangun 06:40, tidur ideal 23:10, tidur 5 jam 40 menit |
| Simpan jadwal bernama | 302 ke `index.php?buka=<id>&status=tersimpan` |
| Buka jadwal tersimpan | 200, nama dan isian kembali, hasil dihitung ulang |
| Simpan dengan nama 61 karakter | ditolak, pesan batas 60 karakter, data tidak bertambah |
| Unduh CSV | 200, `Content-Type: text/csv`, header `attachment`, baris `Waktu,Kegiatan,Durasi` |
| Unduh TXT | 200, ringkasan dan tabel jadwal |
| Unduh dengan format `pdf` | 400, berkas tidak dibuat |
| Hapus jadwal | 302 ke `index.php?status=dihapus`, data jadi kosong |

Catatan: tangkapan layar di bagian 11 diambil sebelum fitur simpan dan unduh ditambahkan;
bagian tersebut tetap berlaku untuk fitur penyusunan dan simulasi jadwal.
"# uts_ippl" 
