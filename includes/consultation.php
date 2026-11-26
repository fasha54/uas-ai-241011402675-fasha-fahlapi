<?php
declare(strict_types=1);

/**
 * Perubahan satu lembar konsultasi. Fungsi murni ini mengembalikan state baru
 * setelah seluruh masukan lolos, sehingga kegagalan tidak menyimpan setengah jawaban.
 */
function updateConsultation(array $post, ?array $current, array $knowledge): array
{
    $action = $post['action'] ?? '';
    $errors = [];
    if ($action === 'start') {
        $goal = $post['goal'] ?? '';
        if (!is_string($goal) || !isset($knowledge['conclusions'][$goal])) {
            $errors[] = 'Pilih dugaan dari daftar yang tersedia.';
        }
        $facts = $post['facts'] ?? [];
        $selected = [];
        if ($facts !== []) {
            $validation = validateSymptoms($facts, $knowledge);
            $errors = array_merge($errors, $validation['errors']);
            $selected = $validation['selected'];
        }
        if ($errors !== []) {
            return ['state' => $current, 'errors' => $errors, 'status' => 422];
        }
        return [
            'state' => [
                'id' => bin2hex(random_bytes(12)),
                'version' => 0,
                'goal' => $goal,
                'answers' => array_fill_keys($selected, 'yes'),
            ],
            'errors' => [], 'status' => 303,
        ];
    }
    if (!in_array($action, ['answer', 'edit', 'reset'], true)) {
        return ['state' => $current, 'errors' => ['Tindakan konsultasi tidak dikenal.'], 'status' => 422];
    }
    if ($current === null
        || ($post['case_id'] ?? null) !== $current['id']
        || !isset($post['version']) || !is_string($post['version'])
        || $post['version'] !== (string) $current['version']) {
        return [
            'state' => $current,
            'errors' => ['Lembar konsultasi sudah berubah. Gunakan pertanyaan terbaru di halaman ini.'],
            'status' => 409,
        ];
    }
    if ($action === 'reset') {
        return ['state' => null, 'errors' => [], 'status' => 303];
    }
    $answers = $current['answers'];
    if ($action === 'answer') {
        $analysis = backwardChain($current['goal'], $answers, $knowledge);
        $question = $analysis['question'];
        if ($question === null || ($post['question'] ?? null) !== $question) {
            return ['state' => $current, 'errors' => ['Pertanyaan sudah berubah. Jawab pengamatan yang sedang ditampilkan.'], 'status' => 409];
        }
        $answers[$question] = $post['answer'] ?? '';
    } else {
        $answers = $post['answers'] ?? null;
        if (!is_array($answers)
            || array_diff(array_keys($answers), array_keys($current['answers'])) !== []
            || array_diff(array_keys($current['answers']), array_keys($answers)) !== []) {
            return ['state' => $current, 'errors' => ['Kirim perubahan untuk jawaban yang sudah tercatat pada lembar ini.'], 'status' => 422];
        }
    }
    $errors = validateAnswers($answers, $knowledge);
    if ($errors !== []) {
        return ['state' => $current, 'errors' => $errors, 'status' => 422];
    }
    $updated = $current;
    $updated['answers'] = $answers;
    $updated['version']++;
    return ['state' => $updated, 'errors' => [], 'status' => 303];
}
