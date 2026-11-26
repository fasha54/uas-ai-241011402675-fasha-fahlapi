<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = 'rules';
$pageTitle = 'Buku aturan';
require __DIR__ . '/includes/header.php';
?>
<main id="utama" class="wrap rulebook">
    <header class="book-intro">
        <p class="eyebrow mono"><span class="mark"></span> REFERENSI BENGKEL / 02</p>
        <h1>Buku aturan<span>.</span></h1>
        <p>Daftar gejala dan aturan yang dipakai untuk memeriksa gangguan sepeda. Setiap hasil dapat ditelusuri kembali ke pengamatan yang mendukungnya.</p>
        <a class="button button-ink" href="./#cek">Ke lembar inspeksi <span aria-hidden="true">↗</span></a>
    </header>
    <details class="dictionary">
        <summary>Penjelasan metode pemeriksaan</summary>
        <p><strong>Forward Chaining</strong> mengaktifkan aturan ketika seluruh fakta IF tersedia. Fakta baru dapat dipakai pada putaran berikutnya. Penelusuran selesai saat tidak ada aturan baru yang bisa aktif.</p>
        <p><strong>Backward Chaining</strong> mencari aturan dengan THEN yang sesuai tujuan. Seluruh syarat IF perlu dibuktikan. Aturan lain dengan THEN yang sama menjadi jalur alternatif. Sistem mengajukan gejala yang belum dijawab pada jalur yang masih mungkin.</p>
        <p>Jawaban Ya menjadi fakta positif. Jawaban Tidak menggugurkan jalur yang memerlukannya. Jawaban Belum tahu menjaga jalur tetap terbuka. Indikasi pada aplikasi berasal dari aturan prototipe akademik dan memerlukan pemeriksaan mekanik untuk memastikan kondisi fisik.</p>
    </details>
    <div class="book-grid">
        <section aria-labelledby="rules-title">
            <h2 id="rules-title">Daftar aturan</h2>
            <div class="rule-list">
                <?php foreach ($knowledge['rules'] as $rule): ?>
                    <details class="rule">
                        <summary><b class="mono"><?= e($rule['id']) ?></b><code>IF <?= e(implode(' AND ', $rule['if'])) ?> THEN <?= e($rule['then']) ?></code><span class="zone-toggle" aria-hidden="true"></span></summary>
                        <div>
                            <ul>
                                <?php foreach ($rule['if'] as $code): ?>
                                    <li><code><?= e($code) ?></code> <?= e(factLabel($code, $knowledge)) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <p><strong><?= e($rule['then']) ?></strong> <?= e(factLabel($rule['then'], $knowledge)) ?></p>
                            <a href="#<?= e($rule['source']) ?>">Rujukan <?= e($rule['source']) ?></a>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
        <aside class="book-side">
            <h2>Kode inspeksi</h2>
            <dl class="legend"><div><dt>G</dt><dd>Gejala yang diamati</dd></div><div><dt>F</dt><dd>Fakta antara</dd></div><div><dt>K</dt><dd>Kesimpulan sementara</dd></div><div><dt>R</dt><dd>Aturan IF–THEN</dd></div></dl>
            <h2>Rujukan</h2>
            <p>Pengamatan teknis diadaptasi menjadi aturan prototipe. Belum ada validasi pakar atau pengukuran akurasi lapangan. Rujukan diperiksa pada 11 November 2026.</p>
            <ol class="sources">
                <?php foreach ($knowledge['sources'] as $code => $source): ?>
                    <li id="<?= e($code) ?>"><span class="mono"><?= e($code) ?></span><a href="<?= e($source['url']) ?>"><?= e($source['title']) ?></a><p><?= e($source['note']) ?></p></li>
                <?php endforeach; ?>
            </ol>
        </aside>
    </div>
    <details class="dictionary">
        <summary>Gejala, fakta antara, dan kesimpulan</summary>
        <dl>
            <?php foreach ($knowledge['symptoms'] as $code => $symptom): ?>
                <dt><?= e($code) ?></dt><dd><?= e($symptom['label']) ?></dd>
            <?php endforeach; ?>
            <?php foreach ($knowledge['intermediates'] as $code => $label): ?>
                <dt><?= e($code) ?></dt><dd><?= e($label) ?></dd>
            <?php endforeach; ?>
            <?php foreach ($knowledge['conclusions'] as $code => $finding): ?>
                <dt><?= e($code) ?></dt><dd><?= e($finding['title']) ?></dd>
            <?php endforeach; ?>
        </dl>
    </details>
    <details class="dictionary">
        <summary>Pengamatan yang bertentangan</summary>
        <p>Pasangan ini berlaku untuk sepeda, roda, dan waktu pengamatan yang sama. Dua jawaban Ya akan ditolak agar konsultasi tetap konsisten.</p>
        <ul class="conflict-pairs">
            <?php foreach ($knowledge['conflicts'] as [$first, $second]): ?>
                <li><?= e($first) ?> / <?= e($second) ?></li>
            <?php endforeach; ?>
        </ul>
    </details>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
