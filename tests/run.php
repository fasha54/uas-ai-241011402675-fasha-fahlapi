<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/inference.php';
$knowledge = require __DIR__ . '/../knowledge/sepeda.php';

// Nama, pilihan gejala, kesimpulan, aturan aktif sesuai urutan, dan status validasi.
$cases = [
    ['Ban kehilangan tekanan', ['G01', 'G02'], ['K01'], ['R01', 'R02'], true],
    ['Udara keluar di katup', ['G02', 'G03'], ['K01'], ['R03', 'R04'], true],
    ['Rantai lepas', ['G05', 'G06'], ['K02'], ['R05', 'R06'], true],
    ['Gesekan rem', ['G08', 'G09'], ['K03'], ['R07', 'R08'], true],
    ['Perpindahan gigi tidak stabil', ['G07', 'G11', 'G12'], ['K04'], ['R09', 'R10'], true],
    ['Kabel gigi berjumbai', ['G07', 'G11', 'G13'], ['K04'], ['R11', 'R12'], true],
    ['Pelek menyimpang', ['G14', 'G15'], ['K05'], ['R13', 'R14'], true],
    ['Dua indikasi', ['G05', 'G06', 'G08', 'G09'], ['K02', 'K03'], ['R05', 'R07', 'R06', 'R08'], true],
    ['Dua jalur bukti untuk satu indikasi', ['G01', 'G02', 'G03'], ['K01'], ['R01', 'R03', 'R02', 'R04'], true],
    ['Informasi belum cukup', ['G08'], [], [], true],
    ['Pengamatan pembanding', ['G07', 'G17'], [], [], true],
    ['Input kosong', [], [], [], false],
    ['Kode kesimpulan disuntikkan', ['G05', 'K02'], [], [], false],
    ['Input bersarang', [['G05']], [], [], false],
    ['Input skalar', 'G05', [], [], false],
    ['Gejala ganda', ['G05', 'G05', 'G06'], ['K02'], ['R05', 'R06'], true],
];
foreach ($knowledge['conflicts'] as $pair) {
    $cases[] = ['Gejala bertentangan ' . implode('/', $pair), $pair, [], [], false];
}

$failed = 0;
foreach ($cases as [$name, $input, $conclusions, $rules, $valid]) {
    $result = consult($input, $knowledge);
    $actual = [
        'kesimpulan' => array_keys($result['conclusions']),
        'aturan' => $result['active_rules'],
        'valid' => $result['errors'] === [],
    ];
    $expected = ['kesimpulan' => $conclusions, 'aturan' => $rules, 'valid' => $valid];
    $passed = $actual === $expected;
    $failed += (int) !$passed;
    printf(
        "%s | %s | Input %s | Harapan %s | Aktual %s\n",
        $passed ? 'LULUS' : 'GAGAL',
        $name,
        json_encode($input),
        json_encode($expected),
        json_encode($actual)
    );
}

$sample = consult(['G05', 'G06'], $knowledge);
$sampleRounds = array_column($sample['trace'], 'round');
$sampleEvidence = $sample['conclusions']['K02']['symptoms'] ?? [];
if ($sampleRounds !== [1, 2] || $sampleEvidence !== ['G05', 'G06']) {
    echo "GAGAL | Jejak dua putaran dan gejala pendukung tidak sesuai.\n";
    $failed++;
}
printf("\n%d skenario. %d gagal.\n", count($cases), $failed);
exit($failed > 0 ? 1 : 0);
