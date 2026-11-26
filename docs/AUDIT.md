# Audit Velo Cek

Tanggal audit 11 November 2026.

Pemilik proyek Fasha Fahlapi, NIM 241011402675, kelas 05TPLP013.

## Kesimpulan produk

Versi aplikasi memenuhi persyaratan teknis minimum kategori Sistem Pakar pada dokumen penugasan UAS yang tersedia di folder Aturan. Penilaian ini mencocokkan implementasi dan bukti pengujian dengan persyaratan tertulis. Angka nilai dosen tidak ditetapkan dalam audit.

## Pencocokan persyaratan

| Persyaratan dosen | Bukti pada produk | Status |
|---|---|---|
| Minimal 10 fakta/gejala | 17 gejala dan 7 fakta antara dalam knowledge/sepeda.php | Terpenuhi |
| Minimal 10 aturan | 14 aturan, seluruhnya terjangkau oleh input yang konsisten | Terpenuhi |
| Minimal 5 kesimpulan | K01 sampai K05 untuk lima area gangguan | Terpenuhi |
| Dua mekanisme yang saling melengkapi atau pengembangan substantif satu metode | Forward Chaining dari gejala dan Backward Chaining dari tujuan, terhubung melalui fakta konsultasi | Terpenuhi |
| Pengembangan signifikan dari tugas lama | Konsultasi per pertanyaan, alternatif aturan, jawaban tiga keadaan, koreksi jawaban, state sesi, dan pohon pembuktian | Terpenuhi |
| Beranda dan petunjuk | Halaman inspeksi cepat dan penjelasan penggunaan konsultasi | Terpenuhi |
| Input relevan dan validasi | Kode dikenal, nilai jawaban dibatasi, masukan kosong/bersarang dan konflik ditolak | Terpenuhi |
| Proses AI yang dapat diperiksa | includes/inference.php dan includes/backward.php, aturan tetap dalam basis pengetahuan lokal | Terpenuhi |
| Hasil beserta penjelasan | Indikasi, gejala pendukung, aturan aktif, putaran inferensi, serta pohon tujuan dan bukti | Terpenuhi |
| Menjalankan ulang proses | Kosongkan pilihan dan Mulai dugaan lain | Terpenuhi |
| Minimal lima skenario dengan input, harapan, aktual, analisis | 38 skenario terinci pada tests/hasil-logika.json | Terpenuhi |
| README, pengetahuan, dan cara menjalankan | README.md dan knowledge/sepeda.php | Terpenuhi |
| Sumber dan keterbatasan | Buku aturan memuat rujukan teknis dan teori. README memuat batas prototipe dan bantuan AI | Terpenuhi untuk produk |

## Pencocokan rubrik berbobot

| Komponen | Bobot pada rubrik | Kondisi saat audit |
|---|---|---|
| Ketepatan algoritma | 20 | Dua mesin inferensi nyata, semantik AND/OR dan jawaban tiga keadaan diuji |
| Kelengkapan fitur | 15 | Form, hasil, konsultasi lanjutan, koreksi, reset, dan buku aturan berjalan |
| Struktur dan dokumentasi program | 5 | Antarmuka, knowledge base, inferensi, dan perubahan state terpisah dengan README |
| Pengujian langsung dan penanganan kesalahan | 10 | Uji CLI, Apache, Chrome, masukan salah, replay, pengiriman serentak, dan enam ukuran layar dijalankan |
| Laporan PDF | 30 | Tahap berikutnya sesuai arahan pengguna. Bahan aturan, hasil uji, dan penjelasan kode sudah tersedia |
| Materi presentasi | 20 | Tahap berikutnya berupa PPT sesuai arahan kelas yang disampaikan pengguna |

Bobot tersebut berasal dari RUBRIK PENILAIAN UAS.pdf. Ketentuan jumlah data, metode, fitur, dan pengumpulan berasal dari Penugasan_UAS_Kecerdasan_Buatan_Proyek_Aplikasi_Cerdas.pdf, terutama halaman 3–6.

## Temuan dan perbaikan

### Pertanyaan yang bertentangan dengan pengamatan sebelumnya

Sebelum perbaikan, ketika G06 sudah dijawab Ya, pemeriksaan K04 masih meminta G07. G06 menyatakan rantai keluar dari gir, sedangkan G07 menyatakan rantai tetap pada jalurnya. Jawaban Ya berikutnya akan ditolak, tetapi pertanyaannya sudah membuat alur berputar.

Mesin sekarang memeriksa pasangan konflik saat menelusuri gejala. Jalur yang membutuhkan G07 langsung tertutup ketika G06 sudah diketahui Ya. Pohon pemeriksaan menjelaskan pengamatan mana yang menutup jalur tersebut. Mekanisme yang sama berlaku pada pengamatan ban stabil, celah kampas, pelek stabil, dan perpindahan gigi yang lancar.

Jawaban Belum tahu tetap tersimpan sebagaimana diberikan. Status jalur mengikuti batasan pengamatan yang lain. Jika pengamatan penghalang dikoreksi, jalur dapat diperiksa kembali.

Regresi mencakup enam konteks konflik tambahan dan kombinasi keadaan yang meningkat dari 368 menjadi 992.

### Konsistensi antarmuka

Label Buku aturan pada footer disamakan dengan navigasi utama. Teks judul konsultasi diberi pemisah kata yang jelas untuk penyalinan teks dan pembacaan bantu.

Tata letak utama, warna, ilustrasi, serta alur dua mode diperiksa pada lebar 320, 360, 390, 768, 1024, dan 1440 piksel. Tiga halaman utama tidak menghasilkan gulir horizontal atau gambar yang gagal dimuat pada ukuran tersebut.

## Hasil pengujian aktual

| Pemeriksaan | Hasil |
|---|---|
| Sintaks PHP | Berkas PHP aplikasi dan pengujian lulus php -l |
| Skenario Forward Chaining awal | 23 skenario, 0 gagal |
| Skenario UAS dan struktur knowledge base | 38 skenario, 0 gagal |
| Kombinasi keadaan relevan | 992 kombinasi, 0 ketidaksesuaian |
| HTTP melalui Apache | 31 pemeriksaan, 0 gagal |
| Browser dan interaksi | 26 pemeriksaan, 0 gagal |
| Exception JavaScript saat alur browser | 0 |
| Permintaan aset halaman ke origin eksternal | 0 pada alur yang diperiksa |

PHP pengujian memakai versi 8.2.12 dan Apache 2.4.58 dari XAMPP lokal. Pemeriksaan browser memakai Chrome headless lokal.

Bukti yang dapat diulang tersedia pada tests/uas.php, tests/http.mjs, dan tests/browser.mjs. Rekaman hasil aktual berada di tests/hasil-logika.json, tests/hasil-http.json, dan tests/hasil-browser.json.

## Pemeriksaan logika dan ketahanan masukan

- Status Backward Chaining dibandingkan dengan closure Forward Chaining untuk fakta pasti dan kemungkinan fakta yang konsisten.
- Seluruh aturan memiliki ID unik, syarat terdefinisi, sumber terdaftar, dan jalur aktivasi yang sah.
- Graf aturan tidak memiliki siklus atau fakta antara yang tanpa definisi.
- Jalur pembuktian tidak memerlukan pasangan gejala yang bertentangan.
- Input berbentuk array pada field skalar, fakta bersarang, kode tujuan palsu, HTML sebagai kode gejala, versi tidak valid, serta ID lembar asing ditolak.
- Form tanpa token ditolak. Pertanyaan yang dimanipulasi, form usang, dan pengiriman serentak tidak menggandakan perubahan state.
- Koreksi jawaban menghitung ulang hasil. Kesimpulan yang kehilangan dukungan tidak dipertahankan.
- Sesi pengunjung yang berbeda memiliki konsultasi terpisah.

## Keselarasan fitur dan desain

Peta komponen membuka zona inspeksi yang sesuai. Penghitung gejala mengikuti pilihan yang dicentang. Gejala terpilih dapat dibawa ke konsultasi terarah tanpa ditanyakan ulang.

Form pertanyaan, editor jawaban, dan pohon pemeriksaan mengikuti warna dan tipografi yang sama. Keadaan hasil memakai teks penjelas beserta warna. Pemeriksaan inti dapat dilakukan melalui keyboard.

Label edisi tugas dan singkatan metode tidak ditampilkan sebagai branding pada halaman inspeksi dan konsultasi. Penjelasan teknis tersedia melalui bagian yang dapat dibuka pada Buku aturan.

## Batas audit dan pekerjaan pengumpulan

Pengujian memeriksa kesesuaian implementasi dengan aturan yang dirancang. Belum ada validasi mekanik atau dataset kasus lapangan berlabel untuk mengukur ketepatan diagnosis pada sepeda nyata.

Ukuran layar diperiksa melalui viewport Chrome. Perangkat ponsel fisik dan seluruh kemungkinan browser belum diuji.

Untuk pengumpulan UAS, source perlu disertakan dalam ZIP atau tautan yang dapat dibuka dosen. Laporan PDF dan PPT masih menunggu tahap pengerjaan berikutnya sesuai arahan pengguna. Laporan perlu mencantumkan sumber dan pengungkapan bantuan AI sebagaimana ketentuan dosen.
