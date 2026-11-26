<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/consultation.php';
require __DIR__ . '/includes/proof.php';

$page = 'guided';
$pageTitle = 'Konsultasi terarah';
$errors = [];
$current = $_SESSION['consultation'] ?? null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!validCsrf()) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman sebelum melanjutkan.';
        http_response_code(403);
    } else {
        $change = updateConsultation($_POST, $current, $knowledge);
        $errors = $change['errors'];
        http_response_code($change['status']);
        if ($errors === []) {
            $_SESSION['consultation'] = $change['state'];
            header('Location: konsultasi.php#konsultasi', true, 303);
            exit;
        }
    }
}
$analysis = $current !== null ? backwardChain($current['goal'], $current['answers'], $knowledge) : null;
$answerLabels = ['yes' => 'Ya', 'no' => 'Tidak', 'unknown' => 'Belum tahu'];
require __DIR__ . '/includes/header.php';
?>
<main id="utama" class="wrap guided-page">
    <header class="guided-intro">
        <p class="eyebrow mono"><span class="mark"></span> KONSULTASI TERARAH</p>
        <h1>Periksa <br>dugaan<span>.</span></h1>
        <p>Pilih bagian yang bermasalah, lalu jawab pertanyaan sesuai kondisi yang kamu amati.</p>
    </header>
    <section id="konsultasi" tabindex="-1">
        <?php if ($errors !== []): ?>
            <div class="errors" role="alert"><strong>Periksa kembali masukan</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?php if ($current === null): ?>
            <form method="post" action="konsultasi.php#konsultasi" class="goal-picker">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="start">
                <h2>Dugaan apa yang ingin kamu periksa?</h2>
                <div class="goal-options">
                    <?php foreach ($knowledge['conclusions'] as $code => $finding):
                        $group = $knowledge['groups'][$finding['group']];
                    ?>
                        <label class="goal-option">
                            <input type="radio" name="goal" value="<?= e($code) ?>" required>
                            <span class="mono"><?= e($group['number']) ?></span>
                            <span><strong><?= e($group['name']) ?></strong><small><?= e($finding['title']) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button class="button button-ink" type="submit">Mulai pertanyaan <span aria-hidden="true">→</span></button>
            </form>
        <?php else: ?>
            <div class="guided-grid" data-case-id="<?= e($current['id']) ?>" data-version="<?= $current['version'] ?>">
                <div>
                    <section class="question-panel" data-status="<?= e($analysis['status']) ?>">
                        <p class="eyebrow mono">DUGAAN <?= e($current['goal']) ?></p>
                        <h2><?= e($knowledge['conclusions'][$current['goal']]['title']) ?></h2>
                        <?php if ($analysis['question'] !== null):
                            $question = $analysis['question'];
                        ?>
                            <form method="post" action="konsultasi.php#konsultasi" data-question="<?= e($question) ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="answer">
                                <input type="hidden" name="case_id" value="<?= e($current['id']) ?>">
                                <input type="hidden" name="version" value="<?= $current['version'] ?>">
                                <input type="hidden" name="question" value="<?= e($question) ?>">
                                <fieldset class="question-field">
                                    <legend><span class="mono"><?= e($question) ?></span> <?= e(factLabel($question, $knowledge)) ?></legend>
                                    <label><input type="radio" name="answer" value="yes" required><span><strong>Ya</strong>Sudah diamati dan gejalanya terjadi.</span></label>
                                    <label><input type="radio" name="answer" value="no"><span><strong>Tidak</strong>Sudah diperiksa dan gejalanya tidak terjadi.</span></label>
                                    <label><input type="radio" name="answer" value="unknown"><span><strong>Belum tahu</strong>Belum dapat memastikan pengamatan ini.</span></label>
                                </fieldset>
                                <p class="question-reason">Pilih Belum tahu jika kamu belum sempat memeriksanya.</p>
                                <button class="button button-orange" type="submit">Simpan jawaban <span aria-hidden="true">→</span></button>
                            </form>
                        <?php elseif ($analysis['status'] === 'supported'): ?>
                            <div class="outcome outcome-supported" role="status">
                                <strong>Dugaan didukung aturan.</strong>
                                <p>Gejala yang kamu jawab Ya memenuhi setidaknya satu jalur pembuktian.</p>
                                <p><?= e($knowledge['conclusions'][$current['goal']]['advice']) ?></p>
                            </div>
                        <?php elseif ($analysis['status'] === 'rejected'): ?>
                            <div class="outcome" role="status">
                                <strong>Syarat dugaan tidak terpenuhi.</strong>
                                <p>Pengamatan yang tercatat tidak sesuai dengan syarat dugaan ini. Lihat alasannya pada alur pemeriksaan, atau perbarui jawaban jika kondisi yang kamu periksa berbeda.</p>
                            </div>
                        <?php else: ?>
                            <div class="outcome" role="status">
                                <strong>Masih membutuhkan pengamatan.</strong>
                                <p>Jawaban Belum tahu tetap terbuka. Perbarui jawaban yang sudah dapat dipastikan pada ringkasan di bawah.</p>
                            </div>
                        <?php endif; ?>
                    </section>
                    <details class="answer-editor"<?= $analysis['question'] === null ? ' open' : '' ?>>
                        <summary>Pengamatan tercatat <span class="mono"><?= count($current['answers']) ?></span></summary>
                        <?php if ($current['answers'] === []): ?>
                            <p>Jawaban pertama akan muncul di sini.</p>
                        <?php else: ?>
                            <form method="post" action="konsultasi.php#konsultasi">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="case_id" value="<?= e($current['id']) ?>">
                                <input type="hidden" name="version" value="<?= $current['version'] ?>">
                                <?php foreach ($current['answers'] as $code => $answer): ?>
                                    <label class="answer-row">
                                        <span><code><?= e($code) ?></code> <?= e(factLabel($code, $knowledge)) ?></span>
                                        <select name="answers[<?= e($code) ?>]" aria-label="Jawaban <?= e($code) ?>">
                                            <?php foreach ($answerLabels as $value => $label): ?>
                                                <option value="<?= e($value) ?>"<?= $answer === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                <?php endforeach; ?>
                                <button class="button button-ink" type="submit">Simpan perubahan</button>
                            </form>
                        <?php endif; ?>
                    </details>
                </div>
                <aside class="guided-aside">
                    <div class="method-note">
                        <span class="mono">CATATAN PEMERIKSAAN</span>
                        <h3>Amati kondisinya.</h3>
                        <p>Jawab berdasarkan yang terlihat pada sepeda. Kamu bisa mengoreksi jawaban melalui bagian Pengamatan tercatat.</p>
                        <p>Amati sepeda saat ditumpu dengan stabil. Untuk ban, rem, dan pelek, gunakan roda yang sama.</p>
                    </div>
                    <div class="method-note">
                        <h3>Indikasi dari pengamatanmu</h3>
                        <?php $fcConclusions = $analysis['forward']['conclusions'] ?? []; ?>
                        <?php if ($fcConclusions === []): ?>
                            <p>Jawabanmu belum cukup untuk menunjukkan suatu gangguan.</p>
                        <?php else: ?>
                            <ul class="supported-list">
                                <?php foreach ($fcConclusions as $code => $support): ?>
                                    <li><code><?= e($code) ?></code><strong><?= e($knowledge['conclusions'][$code]['title']) ?></strong><small>Aturan aktif <?= e(implode(', ', $support['rules'])) ?></small></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="konsultasi.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="reset">
                        <input type="hidden" name="case_id" value="<?= e($current['id']) ?>">
                        <input type="hidden" name="version" value="<?= $current['version'] ?>">
                        <button class="button button-ink" type="submit">Mulai dugaan lain <span aria-hidden="true">↗</span></button>
                    </form>
                </aside>
            </div>
            <section class="proof-section">
                <header><p class="eyebrow mono"><span class="mark"></span> ALUR PEMERIKSAAN</p><h2>Dasar hasilnya.</h2><p>Lihat pengamatan yang mendukung atau masih perlu dilengkapi untuk dugaan ini.</p></header>
                <ul class="proof-tree"><?php renderProof($analysis['proof'], $knowledge); ?></ul>
            </section>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
