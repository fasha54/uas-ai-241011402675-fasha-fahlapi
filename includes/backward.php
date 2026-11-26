<?php
declare(strict_types=1);

/**
 * Jawaban hanya boleh berisi gejala G dan tiga nilai pengamatan.
 * Tidak mengubah "belum tahu" menjadi "tidak".
 */
function validateAnswers($answers, array $knowledge): array
{
    if (!is_array($answers)) {
        return ['Format jawaban tidak valid.'];
    }
    $errors = [];
    foreach ($answers as $code => $answer) {
        if (!is_string($code) || !isset($knowledge['symptoms'][$code])
            || !in_array($answer, ['yes', 'no', 'unknown'], true)) {
            $errors[] = 'Kode gejala atau nilai jawaban tidak dikenal.';
        }
    }
    foreach ($knowledge['conflicts'] as [$first, $second]) {
        if (($answers[$first] ?? null) === 'yes' && ($answers[$second] ?? null) === 'yes') {
            $errors[] = "Jawaban Ya untuk $first dan $second bertentangan. Periksa kembali roda dan waktu pengamatannya.";
        }
    }
    return array_values(array_unique($errors));
}

/**
 * Membuktikan satu tujuan secara rekursif.
 * IF merupakan AND. Beberapa aturan dengan THEN sama merupakan alternatif OR.
 * Setiap rencana berisi gejala yang masih diperlukan dan aturan pada jalurnya.
 */
function proveBackward(string $goal, array $answers, array $knowledge, array $ancestors = []): array
{
    if (isset($knowledge['symptoms'][$goal])) {
        $answer = $answers[$goal] ?? 'unasked';
        // Pengamatan yang bertentangan menutup jalur tanpa mengubah jawaban
        // yang belum diketahui menjadi jawaban Tidak.
        if ($answer === 'unasked' || $answer === 'unknown') {
            foreach ($knowledge['conflicts'] as [$first, $second]) {
                $other = $first === $goal ? $second : ($second === $goal ? $first : null);
                if ($other !== null && ($answers[$other] ?? null) === 'yes') {
                    return [
                        'fact' => $goal, 'status' => 'rejected', 'answer' => $answer,
                        'blocked_by' => $other, 'rules' => [], 'plans' => [],
                    ];
                }
            }
        }
        $status = $answer === 'yes' ? 'supported' : ($answer === 'no' ? 'rejected' : 'pending');
        $plans = $answer === 'no' ? [] : [[
            'symptoms' => $answer === 'yes' ? [] : [$goal],
            'rules' => [],
        ]];
        return ['fact' => $goal, 'status' => $status, 'answer' => $answer, 'rules' => [], 'plans' => $plans];
    }
    // Penjaga siklus mencegah rekursi tak berhingga jika basis aturan diedit kelak.
    if (in_array($goal, $ancestors, true)) {
        return ['fact' => $goal, 'status' => 'pending', 'cycle' => true, 'rules' => [], 'plans' => []];
    }
    $ancestors[] = $goal;
    $branches = [];
    $allPlans = [];
    $cycle = false;
    foreach ($knowledge['rules'] as $rule) {
        if ($rule['then'] !== $goal) {
            continue;
        }
        $children = [];
        $plans = [['symptoms' => [], 'rules' => [$rule['id']]]];
        $statuses = [];
        foreach ($rule['if'] as $condition) {
            $child = proveBackward($condition, $answers, $knowledge, $ancestors);
            $children[] = $child;
            $statuses[] = $child['status'];
            $cycle = $cycle || ($child['cycle'] ?? false);
            $combined = [];
            foreach ($plans as $plan) {
                foreach ($child['plans'] as $childPlan) {
                    $combined[] = [
                        'symptoms' => array_values(array_unique(array_merge($plan['symptoms'], $childPlan['symptoms']))),
                        'rules' => array_values(array_unique(array_merge($plan['rules'], $childPlan['rules']))),
                    ];
                }
            }
            $plans = $combined;
        }
        $status = in_array('rejected', $statuses, true) ? 'rejected'
            : (in_array('pending', $statuses, true) ? 'pending' : 'supported');
        $branches[] = ['id' => $rule['id'], 'status' => $status, 'children' => $children];
        $allPlans = array_merge($allPlans, $plans);
    }
    $branchStatuses = array_column($branches, 'status');
    $status = in_array('supported', $branchStatuses, true) ? 'supported'
        : (in_array('pending', $branchStatuses, true) ? 'pending' : 'rejected');
    return [
        'fact' => $goal, 'status' => $status, 'rules' => $branches,
        'plans' => $allPlans, 'cycle' => $cycle,
    ];
}

/** Dari tujuan menuju pertanyaan pengamatan yang relevan. */
function backwardChain(string $goal, array $answers, array $knowledge): array
{
    $errors = validateAnswers($answers, $knowledge);
    if (!isset($knowledge['conclusions'][$goal])) {
        $errors[] = 'Pilih dugaan dari daftar yang tersedia.';
    }
    if ($errors !== []) {
        return ['errors' => $errors, 'status' => 'invalid', 'question' => null];
    }
    $proof = proveBackward($goal, $answers, $knowledge);
    $bestPlan = null;
    $bestPriority = null;
    if ($proof['status'] === 'pending') {
        foreach ($proof['plans'] as $plan) {
            $deferred = 0;
            foreach ($plan['symptoms'] as $symptom) {
                $deferred += (int) (($answers[$symptom] ?? null) === 'unknown');
            }
            // Dahulukan jalur yang paling sedikit tertahan jawaban "belum tahu",
            // kemudian jalur dengan kebutuhan gejala paling sedikit.
            $priority = [$deferred, count($plan['symptoms'])];
            if ($bestPriority === null || $priority < $bestPriority) {
                $bestPriority = $priority;
                $bestPlan = $plan;
            }
        }
    }
    $question = null;
    foreach ($bestPlan['symptoms'] ?? [] as $symptom) {
        if (!array_key_exists($symptom, $answers)) {
            $question = $symptom;
            break;
        }
    }
    $yes = array_keys(array_filter($answers, static fn($answer) => $answer === 'yes'));
    $forward = $yes === [] ? [
        'selected' => [], 'errors' => [], 'facts' => [], 'trace' => [],
        'active_rules' => [], 'conclusions' => [], 'unmatched' => [],
    ] : consult($yes, $knowledge);
    return [
        'errors' => [], 'status' => $proof['status'], 'goal' => $goal,
        'question' => $question, 'plan' => $bestPlan, 'proof' => $proof,
        'forward' => $forward,
    ];
}
