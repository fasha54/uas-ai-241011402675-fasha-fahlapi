# Velo Cek

**Sistem Pakar Identifikasi Gangguan Sepeda Kayuh Menggunakan Forward Chaining dan Backward Chaining**

Proyek Tugas Akhir / Ujian Akhir Semester (UAS) Mata Kuliah Kecerdasan Buatan  
Program Studi Teknik Informatika · Universitas Pamulang

- **Nama Mahasiswa:** Fasha Fahlapi
- **NIM:** 241011402675
- **Kelas:** 05TPLP013
- **Live Demo Web:** [http://velocek.infinityfreeapp.com](http://velocek.infinityfreeapp.com)
- **Repositori GitHub:** [https://github.com/fasha54/uas-ai-241011402675-fasha-fahlapi](https://github.com/fasha54/uas-ai-241011402675-fasha-fahlapi)

---

## Cara Menjalankan

### 1. Akses Langsung (Live Demo)
Aplikasi sudah di-deploy secara publik dan dapat langsung diakses melalui browser:  
👉 **[http://velocek.infinityfreeapp.com](http://velocek.infinityfreeapp.com)**

### 2. Menjalankan di Komputer Lokal (XAMPP)
Aplikasi memakai PHP native 8+ dan Apache XAMPP. Seluruh kode, gaya, ilustrasi, serta basis pengetahuan tersedia lokal tanpa ketergantungan database eksternal.

1. Salin folder `velocek` ke `htdocs` pada instalasi XAMPP.
2. Jalankan Apache melalui XAMPP Control Panel.
3. Buka [http://localhost/velocek/](http://localhost/velocek/).

## Dua mode pemeriksaan

### Inspeksi cepat

Pengguna memilih gejala yang sudah diamati, lalu Forward Chaining mencocokkan seluruh syarat IF terhadap fakta yang ada. Aturan aktif menambahkan fakta antara dan kesimpulan. Setiap putaran memakai salinan fakta pada awal putaran, sehingga fakta baru tersedia pada putaran berikutnya.

Sistem menampilkan semua indikasi yang didukung, fakta awal, gejala pendukung, dan urutan aturan aktif. Pilihan yang kosong tetap belum diketahui. Contoh G05 dan G06 menghasilkan F03 melalui R05, kemudian K02 melalui R06.

### Konsultasi terarah

Pengguna memilih dugaan K01–K05, atau melanjutkan dari hasil inspeksi cepat dengan gejala yang sudah dipilih.

Backward Chaining mencari aturan dengan THEN yang sesuai tujuan. Mesin memecahnya menjadi subtujuan sampai mencapai gejala yang dapat ditanyakan. Seluruh syarat pada satu aturan merupakan AND. Beberapa aturan dengan THEN yang sama menjadi alternatif OR.

Jawaban tersedia dalam tiga pilihan.

- **Ya** berarti gejala sudah diamati terjadi.
- **Tidak** berarti gejala sudah diperiksa dan tidak terjadi. Jalur yang memerlukan gejala tersebut menjadi tidak terpenuhi.
- **Belum tahu** menjaga fakta tetap belum diketahui. Sistem dapat menanyakan bukti lain atau memakai jalur alternatif.

Status pembuktian terdiri atas **Didukung aturan**, **Menunggu pengamatan**, dan **Syarat tidak terpenuhi**. Mesin tidak mengulang pertanyaan yang sudah dijawab Belum tahu secara otomatis. Pengguna dapat memperbaruinya pada **Pengamatan tercatat**.

Jawaban Ya menjadi masukan untuk Forward Chaining, sehingga hasil konsultasi menampilkan seluruh indikasi yang didukung oleh fakta tersebut. Pohon Backward Chaining menunjukkan tujuan, subtujuan, aturan yang diperiksa, dan status setiap bukti.

Pengamatan yang sudah dijawab Ya juga diperiksa terhadap pasangan konflik. Jika suatu jalur memerlukan gejala yang bertentangan, jalur itu ditutup dan alasannya ditampilkan. Jawaban Belum tahu tetap tersimpan sebagai Belum tahu. Koreksi pengamatan dapat membuka jalur tersebut kembali.

## Demo singkat

1. Buka **Konsultasi terarah**.
2. Pilih **Rantai** dan klik **Mulai pertanyaan**.
3. Jawab **Ya** pada G05, lalu **Ya** pada G06.
4. Hasil K02 menjadi didukung aturan. Pohon pembuktian memperlihatkan K02, R06, F03, R05, G05, dan G06. Forward Chaining menampilkan aturan aktif R05 dan R06.
5. Buka **Pengamatan tercatat**, ubah G05 menjadi Tidak, lalu simpan. Status tujuan berubah menjadi syarat tidak terpenuhi dan indikasi lama dihitung ulang.

Untuk mencoba alternatif, pilih gangguan gigi. Jawab Ya pada G07 dan G11, kemudian Belum tahu pada G12. Sistem akan menanyakan G13 melalui jalur kabel. Jawaban Ya pada G13 dapat mendukung K04 melalui R11 dan R12.

## Perkembangan dari tugas awal

| Bagian | Versi awal | Versi UAS |
|---|---|---|
| Arah penalaran | Forward Chaining dari gejala | Forward Chaining dan Backward Chaining dari dugaan |
| Masukan | Gejala positif terpilih | Gejala positif dan konsultasi dengan Ya, Tidak, Belum tahu |
| Pertanyaan lanjutan | Pengguna mencari gejala sendiri | Mesin memilih gejala relevan dari jalur aturan |
| Alternatif aturan | Aktif jika semua bukti tersedia | Jalur pembuktian lain diperiksa saat satu jalur terhambat |
| Penjelasan | Jejak aturan aktif | Jejak aturan aktif dan pohon tujuan/subtujuan |
| Koreksi | Kirim ulang pilihan awal | Koreksi pengamatan dan hitung ulang pembuktian |
| Kelangsungan konsultasi | Form per pengiriman | State tersimpan pada sesi browser dan berlanjut per pertanyaan |

Basis pengetahuan berisi 17 gejala, 7 fakta antara, 14 aturan, dan 5 kategori indikasi. Pengembangan UAS berfokus pada mekanisme penalaran yang saling melengkapi.

## Urutan pemilihan pertanyaan

Mesin menyusun rencana bukti untuk jalur aturan yang masih mungkin. Prioritas diberikan pada jalur yang paling sedikit tertahan jawaban Belum tahu, kemudian yang membutuhkan gejala paling sedikit. Jika prioritas sama, urutannya mengikuti basis aturan. Prioritas ini mengatur urutan pertanyaan, tanpa memberikan skor keyakinan diagnosis.

Jika semua bukti yang tersisa sudah dijawab Belum tahu, mesin mempertahankan status menunggu pengamatan. Penjaga siklus mencegah penelusuran berulang apabila basis aturan diedit menjadi melingkar.

## Struktur kode

- `index.php` menangani inspeksi cepat dan transfer fakta ke konsultasi terarah.
- `konsultasi.php` menangani permintaan web dan menampilkan konsultasi per pertanyaan.
- `includes/inference.php` memuat mesin Forward Chaining dan penjelasan gejala pendukung.
- `includes/backward.php` memuat pembuktian AND/OR secara rekursif dan pemilihan pertanyaan.
- `includes/consultation.php` memvalidasi serta menerapkan perubahan jawaban secara utuh.
- `includes/proof.php` menampilkan pohon pembuktian yang sudah dihitung.
- `includes/bootstrap.php` memuat basis pengetahuan, sesi browser, dan token formulir.
- `knowledge/sepeda.php` menyimpan gejala, konflik, aturan, kesimpulan, dan rujukan.
- `assets/velo.css` mempertahankan desain Velo Cek. `assets/uas.css` menambahkan tampilan konsultasi dan pohon pembuktian.

State konsultasi berisi ID lembar, nomor versi, tujuan, dan jawaban pengamatan. Setiap pengiriman jawaban memeriksa token formulir, ID lembar, versi, dan kode pertanyaan yang diharapkan. Form lama atau jawaban tidak valid mempertahankan state sebelumnya. Keberhasilan memakai pola POST–Redirect–GET agar muat ulang halaman tidak mengirim ulang jawaban.

## Pengujian

Jalankan perintah dari folder velocek.

```powershell
# Skenario dasar Forward Chaining
& 'D:\File Software\Xampp\php\php.exe' tests\run.php

# Backward Chaining, kombinasi keadaan, dan perubahan state
& 'D:\File Software\Xampp\php\php.exe' tests\uas.php

# Pengujian HTTP setelah Apache berjalan, memakai Node.js sebagai alat uji
node tests\http.mjs http://localhost/velocek/

# Pemeriksaan tampilan dan interaksi keyboard melalui Chrome lokal
node tests\browser.mjs http://localhost/velocek/
```

Hasil aktual eksekusi tersimpan di tests/hasil-logika.json, tests/hasil-http.json, dan tests/hasil-browser.json. Setiap skenario logika memuat input, harapan, hasil aktual, status, dan analisis. Pengujian kombinasi membandingkan status Backward Chaining dengan closure Forward Chaining pada 992 kombinasi empat keadaan gejala yang relevan, termasuk konflik pengamatan lintas dugaan. Keadaan tersebut terdiri atas belum ditanyakan, Ya, Tidak, dan Belum tahu.

Tes browser memerlukan Chrome yang sudah terpasang. Pada lokasi pemasangan berbeda, isi variabel lingkungan CHROME_BIN dengan jalur chrome.exe. Node.js dan Chrome dipakai sebagai alat pengujian. Aplikasi tetap dijalankan oleh PHP dan Apache.

## Batas penerapan

Aplikasi merupakan prototipe akademik untuk pemeriksaan awal sepeda kayuh. Gejala harus merujuk sepeda, roda, dan waktu pemeriksaan yang sama. Pemindah gigi pada cakupan aplikasi memakai kabel. Aturan masih membutuhkan validasi mekanik dan pengujian lapangan untuk mengevaluasi ketepatan indikasi.

Pemeriksaan dilakukan pada sepeda yang ditumpu dengan stabil. Untuk masalah rem dan roda, pemeriksaan bengkel diperlukan sebelum berkendara. Basis aturan tidak mencakup seluruh kerusakan sepeda.

## Dasar pengetahuan dan metode

Pengamatan teknis diadaptasi dari Schwalbe dan Park Tool. Halaman **Buku aturan** memuat tautan dan catatan setiap sumber. Kombinasi IF–THEN merupakan rancangan prototipe.

Dasar Forward Chaining dan Backward Chaining memakai pembuktian bottom-up dan top-down pada propositional definite clauses. Konsultasi menanyakan gejala sebagai fakta yang dapat diamati.

- [Poole dan Mackworth, Propositional Definite Clauses](https://artint.info/3e/html/ArtInt3e.Ch5.S3.html)
- [Poole dan Mackworth, Querying the User](https://artint.info/3e/html/ArtInt3e.Ch5.S4.html)

Pengembangan dibantu Codex untuk penyusunan kode, antarmuka, serta rancangan dan eksekusi pengujian. Pemilik proyek perlu memahami kode dan hasil uji untuk verifikasi akademik.
