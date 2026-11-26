<section id="hasil" class="result" tabindex="-1" aria-labelledby="result-title">
    <header class="result-head">
        <div>
            <p class="eyebrow mono"><span class="mark"></span> HASIL INSPEKSI</p>
            <h2 id="result-title"><?= $result['errors'] !== [] ? 'Periksa pilihanmu.' : ($result['conclusions'] === [] ? 'Informasi belum cukup.' : 'Indikasi ditemukan.') ?></h2>
        </div>
        <a href="#cek" class="text-link">Ubah gejala <span aria-hidden="true">↘</span></a>
    </header>

    <?php if ($result['errors'] !== []): ?>
        <ul class="errors">
            <?php foreach ($result['errors'] as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <?php if ($result['conclusions'] === []): ?>
            <p>Gejala yang dipilih belum memenuhi seluruh syarat aturan. Periksa kembali pengamatan atau lihat <a href="aturan.php">buku aturan</a>.</p>
        <?php else: ?>
            <p><?= count($result['conclusions']) ?> indikasi didukung oleh <?= count($result['active_rules']) ?> aturan aktif. Hasil ini adalah pemeriksaan awal.</p>
            <div class="findings">
                <?php foreach ($result['conclusions'] as $code => $support):
                    $finding = $knowledge['conclusions'][$code];
                    $group = $knowledge['groups'][$finding['group']];
                ?>
                    <article class="finding" data-conclusion="<?= e($code) ?>">
                        <p class="mono"><b><?= e($code) ?></b> <?= e($group['name']) ?></p>
                        <h3><?= e($finding['title']) ?></h3>
                        <p><?= e($finding['advice']) ?></p>
                        <details>
                            <summary>Lihat gejala pendukung</summary>
                            <ul>
                                <?php foreach ($support['symptoms'] as $symptom): ?>
                                    <li><code><?= e($symptom) ?></code> <?= e(factLabel($symptom, $knowledge)) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="follow-up">
            <h3>Periksa dugaan lebih lanjut</h3>
            <p>Pilih dugaan. Konsultasi terarah membawa gejala yang sudah dipilih dan menanyakan bukti yang masih diperlukan.</p>
            <form method="post" action="konsultasi.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="start">
                <?php foreach ($result['selected'] as $fact): ?>
                    <input type="hidden" name="facts[]" value="<?= e($fact) ?>">
                <?php endforeach; ?>
                <label for="goal-from-fc">Dugaan yang diperiksa</label>
                <select id="goal-from-fc" name="goal">
                    <?php foreach ($knowledge['conclusions'] as $code => $finding): ?>
                        <option value="<?= e($code) ?>"<?= $code === array_key_first($result['conclusions']) ? ' selected' : '' ?>><?= e($finding['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="button button-ink" type="submit">Lanjut konsultasi <span aria-hidden="true">→</span></button>
            </form>
        </div>
        <p class="facts-line"><strong>Fakta awal</strong> <code><?= e(implode(' · ', $result['selected'])) ?></code></p>
        <?php if ($result['unmatched'] !== []): ?>
            <p class="facts-line"><strong>Belum dipakai oleh aturan aktif</strong> <code><?= e(implode(' · ', $result['unmatched'])) ?></code></p>
        <?php endif; ?>
        <?php if ($result['trace'] !== []): ?>
            <div class="trace">
                <h3>Jejak penalaran</h3>
                <ol>
                    <?php foreach ($result['trace'] as $step): ?>
                        <li data-rule="<?= e($step['rule']) ?>">
                            <span class="trace-index mono">PUTARAN <?= $step['round'] ?> <b><?= e($step['rule']) ?></b></span>
                            <div><code>IF <?= e(implode(' AND ', $step['if'])) ?> THEN <?= e($step['then']) ?></code>
                            <p><?= e(factLabel($step['then'], $knowledge)) ?><?= !$step['is_new'] ? ' Bukti tambahan.' : '' ?></p></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>
        <a class="button button-ink" href="./#cek">Inspeksi baru <span aria-hidden="true">↗</span></a>
    <?php endif; ?>
</section>
