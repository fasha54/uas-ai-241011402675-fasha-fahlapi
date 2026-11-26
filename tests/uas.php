<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/inference.php';
require __DIR__ . '/../includes/backward.php';
require __DIR__ . '/../includes/consultation.php';
$knowledge = require __DIR__ . '/../knowledge/sepeda.php';
$records = [];

function recordCheck(string $name, $input, $expected, $actual, string $analysis): void
{
    global $records;
    $passed = $expected === $actual;
    $records[] = compact('name', 'input', 'expected', 'actual', 'passed', 'analysis');
    echo ($passed ? 'LULUS ' : 'GAGAL ') . $name . PHP_EOL;
}

$cases = [
    ['BC mulai dari tujuan rantai', 'K02', [], ['pending', 'G05', []], 'Tujuan K02 diperluas melalui R06 dan R05 menuju gejala pertama.'],
    ['BC meminta bukti yang kurang', 'K02', ['G05' => 'yes'], ['pending', 'G06', []], 'Bukti G05 sudah ada, sehingga hanya G06 yang ditanyakan.'],
    ['BC rantai didukung', 'K02', ['G05' => 'yes', 'G06' => 'yes'], ['supported', null, ['K02']], 'Kedua syarat mendukung F03 dan K02. FC menghasilkan indikasi yang sama.'],
    ['Jawaban Tidak menggugurkan syarat', 'K02', ['G05' => 'no'], ['rejected', null, []], 'G05 wajib bagi satu-satunya jalur K02, sehingga pertanyaan lain tidak diperlukan.'],
    ['Belum tahu tetap membuka jalur', 'K02', ['G05' => 'unknown'], ['pending', 'G06', []], 'G05 tetap belum diketahui, sedangkan G06 masih dapat ditanyakan.'],
    ['Tidak mengulang pertanyaan Belum tahu', 'K02', ['G05' => 'unknown', 'G06' => 'yes'], ['pending', null, []], 'Status pending dipertahankan. Pengguna dapat memperbarui G05 pada editor jawaban.'],
    ['Berpindah ke alternatif kebocoran', 'K01', ['G01' => 'no', 'G02' => 'yes'], ['pending', 'G03', []], 'Jalur R01 ditutup, jalur R03 meminta bukti katup.'],
    ['Alternatif katup mendukung tujuan', 'K01', ['G01' => 'no', 'G02' => 'yes', 'G03' => 'yes'], ['supported', null, ['K01']], 'Satu jalur alternatif yang terpenuhi cukup mendukung K01.'],
    ['Syarat bersama menutup dua jalur', 'K01', ['G02' => 'no'], ['rejected', null, []], 'R01 dan R03 sama-sama memerlukan G02.'],
    ['Alternatif setelah bukti gigi belum tahu', 'K04', ['G07' => 'yes', 'G11' => 'yes', 'G12' => 'unknown'], ['pending', 'G13', []], 'Sistem menanyakan kabel melalui jalur R11.'],
    ['Alternatif kabel mendukung tujuan', 'K04', ['G07' => 'yes', 'G11' => 'yes', 'G12' => 'no', 'G13' => 'yes'], ['supported', null, ['K04']], 'Jalur R11/R12 tetap berhasil walaupun R09 tidak terpenuhi.'],
    ['Dua bukti gigi belum tahu', 'K04', ['G07' => 'yes', 'G11' => 'yes', 'G12' => 'unknown', 'G13' => 'unknown'], ['pending', null, []], 'Sistem menunggu pengamatan, tanpa memaksakan indikasi.'],
    ['Pelek terdukung', 'K05', ['G14' => 'yes', 'G15' => 'yes'], ['supported', null, ['K05']], 'BC dan FC memakai jalur pelek yang sama.'],
    ['Rem terdukung', 'K03', ['G08' => 'yes', 'G09' => 'yes'], ['supported', null, ['K03']], 'Bukti gesekan dan kontak kampas memenuhi aturan.'],
    ['Beberapa indikasi dari fakta bersama', 'K02', ['G05' => 'yes', 'G06' => 'yes', 'G08' => 'yes', 'G09' => 'yes'], ['supported', null, ['K02', 'K03']], 'Konsultasi terarah tetap menampilkan seluruh indikasi FC yang didukung.'],
    ['Pasangan pengamatan bertentangan', 'K02', ['G06' => 'yes', 'G07' => 'yes'], ['invalid', null, []], 'Validasi menghentikan penalaran sebelum bukti yang bertentangan digunakan.'],
    ['Fakta antara ditolak sebagai jawaban', 'K02', ['F03' => 'yes'], ['invalid', null, []], 'Pengguna hanya boleh memasukkan pengamatan G.'],
    ['Nilai jawaban asing', 'K02', ['G05' => 'mungkin'], ['invalid', null, []], 'Tiga nilai jawaban dibatasi secara eksplisit.'],
    ['Tujuan asing', 'K99', [], ['invalid', null, []], 'Dugaan wajib berasal dari lima kategori yang tersedia.'],
    ['Dugaan rantai ditutup oleh pengamatan rantai terpasang', 'K02', ['G07' => 'yes'], ['rejected', null, []], 'G06 bertentangan dengan G07 yang telah diamati. Pertanyaan yang mustahil dilewati.'],
    ['Dugaan gigi ditutup oleh rantai lepas', 'K04', ['G06' => 'yes'], ['rejected', null, []], 'Semua jalur gigi memerlukan G07, sedangkan G06 sudah diamati.'],
    ['Tekanan stabil menutup jalur kebocoran', 'K01', ['G04' => 'yes'], ['rejected', null, []], 'Semua jalur memerlukan G02 yang bertentangan dengan G04.'],
    ['Celah kampas menutup jalur gesekan kontak', 'K03', ['G10' => 'yes'], ['rejected', null, []], 'Sistem menggunakan konflik pengamatan pada roda dan pemeriksaan yang sama.'],
    ['Pelek stabil menutup jalur pelek menyimpang', 'K05', ['G16' => 'yes'], ['rejected', null, []], 'G14 dan G15 tidak perlu ditanyakan karena bertentangan dengan G16.'],
    ['Perpindahan lancar menutup jalur gangguan gigi', 'K04', ['G17' => 'yes'], ['rejected', null, []], 'G11 merupakan syarat bersama yang bertentangan dengan G17.'],
];
foreach ($cases as [$name, $goal, $answers, $expected, $note]) {
    $result = backwardChain($goal, $answers, $knowledge);
    $actual = [$result['status'], $result['question'], array_keys($result['forward']['conclusions'] ?? [])];
    recordCheck($name, compact('goal', 'answers'), $expected, $actual, $note);
}

function allAnswerSets(array $codes, array $prefix = []): array
{
    if ($codes === []) {
        return [$prefix];
    }
    $code = array_shift($codes);
    $sets = [];
    foreach ([null, 'yes', 'no', 'unknown'] as $answer) {
        $next = $prefix;
        if ($answer !== null) {
            $next[$code] = $answer;
        }
        $sets = array_merge($sets, allAnswerSets($codes, $next));
    }
    return $sets;
}

// Memeriksa seluruh kombinasi empat keadaan pada gejala relevan setiap tujuan.
$goalSymptoms = [
    'K01' => ['G01', 'G02', 'G03'], 'K02' => ['G05', 'G06'],
    'K03' => ['G08', 'G09'], 'K04' => ['G07', 'G11', 'G12', 'G13'],
    'K05' => ['G14', 'G15'],
];
$combinationCount = 0;
$combinationErrors = [];
$contexts = [];
foreach ($goalSymptoms as $goal => $codes) {
    $contexts[] = ['goal' => $goal, 'codes' => $codes, 'known' => []];
}
foreach (['K01' => ['G04'], 'K02' => ['G07'], 'K03' => ['G10'], 'K04' => ['G06', 'G17'], 'K05' => ['G16']] as $goal => $blockers) {
    foreach ($blockers as $blocker) {
        $contexts[] = ['goal' => $goal, 'codes' => $goalSymptoms[$goal], 'known' => [$blocker => 'yes']];
    }
}
foreach ($contexts as $context) {
    $goal = $context['goal'];
    $codes = $context['codes'];
    foreach (allAnswerSets($codes) as $answers) {
        $answers = array_merge($answers, $context['known']);
        $result = backwardChain($goal, $answers, $knowledge);
        if (validateAnswers($answers, $knowledge) !== []) {
            if ($result['status'] !== 'invalid') {
                $combinationErrors[] = compact('goal', 'answers');
            }
            $combinationCount++;
            continue;
        }
        $positive = [];
        $possible = [];
        foreach ($answers as $code => $answer) {
            if ($answer === 'yes') {
                $positive[] = $code;
            }
        }
        foreach ($codes as $code) {
            if (($answers[$code] ?? null) !== 'no') {
                $possible[] = $code;
            }
        }
        foreach ($knowledge['conflicts'] as [$first, $second]) {
            if (in_array($first, $positive, true)) {
                $possible = array_values(array_diff($possible, [$second]));
            }
            if (in_array($second, $positive, true)) {
                $possible = array_values(array_diff($possible, [$first]));
            }
        }
        $facts = forwardChain($positive, $knowledge['rules'])['facts'];
        $possibleFacts = forwardChain(array_values(array_unique(array_merge($positive, $possible))), $knowledge['rules'])['facts'];
        $expected = in_array($goal, $facts, true) ? 'supported'
            : (in_array($goal, $possibleFacts, true) ? 'pending' : 'rejected');
        $question = $result['question'];
        if ($result['status'] !== $expected
            || ($question !== null && (isset($answers[$question]) || !in_array($question, $codes, true)))) {
            $combinationErrors[] = compact('goal', 'answers');
        }
        $combinationCount++;
    }
}
recordCheck('Konsistensi seluruh kombinasi keadaan', ['combinations' => $combinationCount], [], $combinationErrors, 'Status BC dibandingkan dengan closure FC pada fakta pasti dan kemungkinan fakta yang konsisten, termasuk pengamatan penghalang lintas dugaan.');

$started = updateConsultation(['action' => 'start', 'goal' => 'K02', 'facts' => ['G05']], null, $knowledge);
$state = $started['state'];
recordCheck('Transfer fakta FC ke BC', ['facts' => ['G05']], ['G05' => 'yes'], $state['answers'], 'Gejala yang sudah diketahui tidak ditanyakan ulang.');
$answerPost = ['action' => 'answer', 'case_id' => $state['id'], 'version' => '0', 'question' => 'G06', 'answer' => 'yes'];
$answered = updateConsultation($answerPost, $state, $knowledge);
recordCheck('Jawaban memperbarui lembar kerja', ['question' => 'G06', 'answer' => 'yes'], [303, 1, 'supported'], [
    $answered['status'], $answered['state']['version'],
    backwardChain('K02', $answered['state']['answers'], $knowledge)['status'],
], 'Satu jawaban valid menaikkan versi lembar dan menghitung pembuktian kembali.');
$replayed = updateConsultation($answerPost, $answered['state'], $knowledge);
recordCheck('Kirim ulang jawaban lama ditolak', ['version' => 0], [409, $answered['state']], [$replayed['status'], $replayed['state']], 'Versi yang usang tidak boleh mengubah konsultasi baru.');
$forged = updateConsultation(array_replace($answerPost, ['question' => 'G08']), $state, $knowledge);
recordCheck('Pertanyaan palsu ditolak', ['question' => 'G08'], [409, $state], [$forged['status'], $forged['state']], 'Pertanyaan harus sama dengan hasil engine pada state saat ini.');
$invalid = updateConsultation(array_replace($answerPost, ['answer' => '']), $state, $knowledge);
recordCheck('Jawaban kosong tidak menyimpan perubahan', ['answer' => ''], [422, $state], [$invalid['status'], $invalid['state']], 'State tetap utuh ketika validasi gagal.');
$edited = updateConsultation([
    'action' => 'edit', 'case_id' => $answered['state']['id'], 'version' => '1',
    'answers' => ['G05' => 'no', 'G06' => 'yes'],
], $answered['state'], $knowledge);
recordCheck('Koreksi pengamatan menghitung ulang hasil', ['G05' => 'no'], [303, 'rejected', []], [
    $edited['status'], backwardChain('K02', $edited['state']['answers'], $knowledge)['status'],
    array_keys(backwardChain('K02', $edited['state']['answers'], $knowledge)['forward']['conclusions']),
], 'Kesimpulan lama hilang ketika fakta pendukung dikoreksi.');
$reset = updateConsultation(['action' => 'reset', 'case_id' => $state['id'], 'version' => '0'], $state, $knowledge);
recordCheck('Ulang konsultasi', ['action' => 'reset'], [303, null], [$reset['status'], $reset['state']], 'Pengguna dapat memilih dugaan baru dari awal.');

$definitionErrors = [];
$knownCodes = array_merge(array_keys($knowledge['symptoms']), array_keys($knowledge['intermediates']), array_keys($knowledge['conclusions']));
foreach ($knowledge['symptoms'] as $code => $symptom) {
    if (!isset($knowledge['groups'][$symptom['group']]) || trim($symptom['label']) === '') {
        $definitionErrors[] = $code;
    }
}
foreach ($knowledge['conclusions'] as $code => $finding) {
    if (!isset($knowledge['groups'][$finding['group']]) || trim($finding['advice']) === '') {
        $definitionErrors[] = $code;
    }
}
recordCheck('Definisi gejala dan kesimpulan lengkap', [], [], $definitionErrors, 'Semua kelompok, label, dan saran kesimpulan terdefinisi.');

$ruleErrors = [];
$ruleIds = array_column($knowledge['rules'], 'id');
if (count($ruleIds) !== count(array_unique($ruleIds))) {
    $ruleErrors[] = 'ID aturan ganda';
}
$heads = [];
foreach ($knowledge['rules'] as $rule) {
    $heads[$rule['then']][] = $rule;
    if ($rule['if'] === [] || !in_array($rule['then'], $knownCodes, true)
        || isset($knowledge['symptoms'][$rule['then']]) || !isset($knowledge['sources'][$rule['source']])) {
        $ruleErrors[] = $rule['id'];
    }
    foreach ($rule['if'] as $condition) {
        if (!in_array($condition, $knownCodes, true)) {
            $ruleErrors[] = $rule['id'] . '/' . $condition;
        }
    }
}
recordCheck('Referensi aturan dan sumber konsisten', [], [], $ruleErrors, 'ID unik, semua syarat memiliki definisi, dan rujukan setiap aturan tersedia.');

$graphErrors = [];
$visit = function (string $fact, array $path = []) use (&$visit, &$graphErrors, $heads, $knowledge): void {
    if (isset($knowledge['symptoms'][$fact])) {
        return;
    }
    if (in_array($fact, $path, true) || !isset($heads[$fact])) {
        $graphErrors[] = $fact;
        return;
    }
    $path[] = $fact;
    foreach ($heads[$fact] as $rule) {
        foreach ($rule['if'] as $condition) {
            $visit($condition, $path);
        }
    }
};
foreach (array_merge(array_keys($knowledge['intermediates']), array_keys($knowledge['conclusions'])) as $fact) {
    $visit($fact);
}
recordCheck('Graf aturan lengkap dan tanpa siklus', [], [], array_values(array_unique($graphErrors)), 'Setiap fakta antara dan kesimpulan dapat ditelusuri ke pengamatan tanpa putaran rekursi.');

$pathErrors = [];
foreach (array_keys($knowledge['conclusions']) as $goal) {
    $proof = proveBackward($goal, [], $knowledge);
    foreach ($proof['plans'] as $plan) {
        foreach ($knowledge['conflicts'] as [$first, $second]) {
            if (in_array($first, $plan['symptoms'], true) && in_array($second, $plan['symptoms'], true)) {
                $pathErrors[] = $goal . '/' . $first . '/' . $second;
            }
        }
    }
}
recordCheck('Jalur pembuktian bebas syarat bertentangan', [], [], $pathErrors, 'Setiap kombinasi syarat yang menuju kesimpulan diperiksa terhadap pasangan konflik.');

$coveredRules = [];
foreach ([['G01', 'G02', 'G03'], ['G05', 'G06'], ['G08', 'G09'], ['G07', 'G11', 'G12', 'G13'], ['G14', 'G15']] as $input) {
    $coveredRules = array_merge($coveredRules, consult($input, $knowledge)['active_rules']);
}
recordCheck('Seluruh aturan terjangkau oleh input sah', [], [], array_values(array_diff($ruleIds, $coveredRules)), 'Seluruh 14 aturan memiliki pengamatan konsisten yang dapat mengaktifkannya.');

$failed = count(array_filter($records, static fn($row) => !$row['passed']));
$report = [
    'executed_at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format(DATE_ATOM),
    'php' => PHP_VERSION, 'scenarios' => count($records),
    'state_combinations' => $combinationCount, 'failed' => $failed, 'cases' => $records,
];
file_put_contents(__DIR__ . '/hasil-logika.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
printf("\n%d skenario, %d kombinasi keadaan, %d gagal.\n", count($records), $combinationCount, $failed);
exit($failed > 0 ? 1 : 0);
