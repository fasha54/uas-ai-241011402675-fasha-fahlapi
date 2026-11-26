<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$page = 'check';
$pageTitle = 'Inspeksi sepeda';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$example = !$isPost && ($_GET['contoh'] ?? '') === 'rantai';
$result = $isPost ? consult($_POST['symptoms'] ?? [], $knowledge) : null;
if ($isPost && !validCsrf()) {
    $result = [
        'selected' => [], 'errors' => ['Sesi formulir berakhir. Muat ulang halaman lalu kirim pilihan kembali.'],
    ];
}
$selected = $result['selected'] ?? ($example ? ['G05', 'G06'] : []);
if ($result !== null && $result['errors'] !== []) {
    http_response_code(422);
}
$byGroup = [];
foreach ($knowledge['symptoms'] as $code => $symptom) {
    $byGroup[$symptom['group']][$code] = $symptom['label'];
}
require __DIR__ . '/includes/header.php';
?>
<main id="utama" class="wrap">
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <div class="eyebrow mono"><span class="mark"></span> PEMERIKSAAN SEPEDA KAYUH</div>
            <h1 id="hero-title">Cek <br>sepeda<span>.</span></h1>
            <p>Ada yang terasa beda di sepedamu? Pilih gejalanya atau jawab beberapa pertanyaan untuk mencari bagian yang perlu diperiksa.</p>
            <div class="hero-actions">
                <a class="button button-ink" href="#cek">Mulai inspeksi <span aria-hidden="true">↘</span></a>
                <a class="text-link" href="konsultasi.php">Mulai dari dugaan <span aria-hidden="true">→</span></a>
            </div>
        </div>
        <figure class="diagram">
            <div class="diagram-top mono"><span>FIG 01 / PETA KOMPONEN</span><span>◉ 05 ZONA</span></div>
            <img src="assets/sepeda.svg" width="720" height="395" alt="Skema sepeda kayuh dengan penanda zona ban, rantai, rem, perpindahan gigi, dan pelek.">
            <figcaption class="diagram-caption mono">
                <?php foreach ($knowledge['groups'] as $key => $group): ?>
                    <a href="#zona-<?= e($key) ?>"><b><?= e($group['number']) ?></b> <?= e($group['name']) ?></a>
                <?php endforeach; ?>
            </figcaption>
        </figure>
    </section>
    <div class="ticker mono">
        <span><b><?= count($knowledge['symptoms']) ?></b> GEJALA</span>
        <span><b><?= count($knowledge['rules']) ?></b> ATURAN</span>
        <span><b><?= count($knowledge['conclusions']) ?></b> KESIMPULAN</span>
        <span class="ticker-method">CATATAN PEMERIKSAAN SEPEDA</span>
    </div>

    <?php if ($result !== null): ?>
        <?php require __DIR__ . '/includes/result.php'; ?>
    <?php endif; ?>

    <section id="cek" class="inspection" aria-labelledby="inspection-title">
        <header class="section-intro">
            <div>
                <p class="eyebrow mono"><span class="mark"></span> LEMBAR INSPEKSI / 01–05</p>
                <h2 id="inspection-title">Pilih gejala.</h2>
            </div>
            <p>Centang pengamatan yang sudah kamu lakukan. Untuk ban, rem, dan pelek, gunakan roda yang sama. Gejala yang dilewati dianggap belum diketahui.</p>
        </header>

        <form method="post" action="./#hasil" class="inspection-grid" id="form-cek">
            <?= csrfField() ?>
            <div class="zones">
                <?php if ($example): ?>
                    <p class="sample-note"><strong>Contoh rantai sudah dipilih.</strong> Tekan Telusuri gangguan untuk melihat hasilnya.</p>
                <?php endif; ?>
                <?php foreach ($knowledge['groups'] as $key => $group):
                    $checkedCount = count(array_intersect($selected, array_keys($byGroup[$key])));
                    $isOpen = $checkedCount > 0 || ($selected === [] && $key === 'ban');
                ?>
                    <details class="zone" id="zona-<?= e($key) ?>"<?= $isOpen ? ' open' : '' ?>>
                        <summary>
                            <span class="zone-number mono"><?= e($group['number']) ?></span>
                            <span class="zone-name"><?= e($group['name']) ?></span>
                            <span class="zone-count mono" data-zone-count><?= $checkedCount ?> / <?= count($byGroup[$key]) ?></span>
                            <span class="zone-toggle" aria-hidden="true"></span>
                        </summary>
                        <div class="zone-content">
                            <p><?= e($group['note']) ?></p>
                            <?php foreach ($byGroup[$key] as $code => $label): ?>
                                <label class="symptom">
                                    <input type="checkbox" name="symptoms[]" value="<?= e($code) ?>"<?= in_array($code, $selected, true) ? ' checked' : '' ?>>
                                    <span class="symptom-code mono"><?= e($code) ?></span>
                                    <span><?= e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
            <aside class="inspection-ticket" aria-label="Ringkasan inspeksi">
                <div class="ticket-heading mono"><span>LEMBAR KERJA</span><span>№ 01</span></div>
                <div class="ticket-body">
                    <div class="counter" role="status" aria-live="polite">
                        <strong id="pilihan-count"><?= str_pad((string) count($selected), 2, '0', STR_PAD_LEFT) ?></strong>
                        <span>gejala<br>dipilih</span>
                    </div>
                    <p>Hasil akan menampilkan indikasi dan jejak aturan. Amati saat sepeda berhenti dan ditumpu dengan stabil.</p>
                    <button class="button button-orange" type="submit">Telusuri gangguan <span aria-hidden="true">→</span></button>
                    <a class="reset" href="./#cek">Kosongkan pilihan</a>
                </div>
            </aside>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
