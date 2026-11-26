<?php
/** Tampilan pohon hanya membaca hasil Backward Chaining yang sudah dihitung. */
function renderProof(array $node, array $knowledge): void
{
    $answerLabels = ['yes' => 'Ya', 'no' => 'Tidak', 'unknown' => 'Belum tahu', 'unasked' => 'Belum ditanyakan'];
    ?>
    <li class="proof-node" data-proof-fact="<?= e($node['fact']) ?>">
        <div class="proof-fact">
            <code><?= e($node['fact']) ?></code>
            <span><?= e(factLabel($node['fact'], $knowledge)) ?></span>
            <span class="state state-<?= e($node['status']) ?>"><?= e(statusLabel($node['status'])) ?></span>
        </div>
        <?php if (isset($node['blocked_by'])): ?>
            <p class="proof-answer">Jalur tertutup karena bertentangan dengan <strong><?= e($node['blocked_by']) ?></strong> yang sudah dijawab Ya.</p>
        <?php elseif (isset($node['answer'])): ?>
            <p class="proof-answer">Pengamatan <strong><?= e($answerLabels[$node['answer']]) ?></strong></p>
        <?php elseif ($node['cycle'] ?? false): ?>
            <p class="proof-answer">Ada siklus pada penelusuran. Periksa struktur basis aturan.</p>
        <?php endif; ?>
        <?php if ($node['rules'] !== []): ?>
            <ul>
                <?php foreach ($node['rules'] as $branch): ?>
                    <li class="proof-rule">
                        <p><strong class="mono"><?= e($branch['id']) ?></strong> · semua syarat berikut diperlukan <span class="state state-<?= e($branch['status']) ?>"><?= e(statusLabel($branch['status'])) ?></span></p>
                        <ul><?php foreach ($branch['children'] as $child) { renderProof($child, $knowledge); } ?></ul>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </li>
    <?php
}
