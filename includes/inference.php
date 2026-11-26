<?php
declare(strict_types=1);

/** Validasi server: tidak menerima fakta antara/kesimpulan dari formulir. */
function validateSymptoms($input, array $knowledge): array
{
    if (!is_array($input)) {
        return ['selected' => [], 'errors' => ['Format pilihan gejala tidak valid. Gunakan kotak pilihan pada formulir.']];
    }
    $errors = [];
    $selected = [];
    foreach ($input as $code) {
        if (!is_string($code) || !isset($knowledge['symptoms'][$code])) {
            $errors[] = 'Ada kode gejala tidak dikenal atau format pilihan tidak valid. Pilih kembali gejala dari formulir.';
            continue;
        }
        $selected[] = $code;
    }
    $selected = array_values(array_unique($selected));
    if ($input === []) {
        $errors[] = 'Pilih minimal satu gejala yang benar-benar sudah diamati.';
    }
    foreach ($knowledge['conflicts'] as [$first, $second]) {
        if (in_array($first, $selected, true) && in_array($second, $selected, true)) {
            $errors[] = "Pilihan $first dan $second bertentangan untuk satu episode pemeriksaan. Periksa kembali komponen dan waktu pengamatannya.";
        }
    }
    return ['selected' => $selected, 'errors' => array_values(array_unique($errors))];
}

/**
 * Forward chaining positif: semua syarat IF harus ada di working memory.
 * Setiap putaran memakai salinan fakta awal putaran agar tahap terlihat jelas.
 * Setiap aturan hanya aktif sekali, termasuk saat kesimpulannya sudah ada.
 */
function forwardChain(array $initialFacts, array $rules): array
{
    $facts = array_fill_keys($initialFacts, true);
    $fired = [];
    $trace = [];
    $round = 1;

    do {
        $snapshot = $facts;
        $activated = false;
        foreach ($rules as $rule) {
            if (isset($fired[$rule['id']])) {
                continue;
            }
            $matches = true;
            foreach ($rule['if'] as $condition) {
                if (!isset($snapshot[$condition])) {
                    $matches = false;
                    break;
                }
            }
            if ($matches) {
                $isNew = !isset($facts[$rule['then']]);
                $facts[$rule['then']] = true;
                $fired[$rule['id']] = true;
                $trace[] = [
                    'step' => count($trace) + 1,
                    'round' => $round,
                    'rule' => $rule['id'],
                    'if' => $rule['if'],
                    'then' => $rule['then'],
                    'is_new' => $isNew,
                ];
                $activated = true;
            }
        }
        $round++;
    } while ($activated);

    return ['facts' => array_keys($facts), 'trace' => $trace, 'active_rules' => array_keys($fired)];
}

/** Menelusuri penjelasan dari aturan yang SUDAH aktif, bukan mencari diagnosis baru. */
function explainFact(string $fact, array $initialFacts, array $trace, array $visited = []): array
{
    if (in_array($fact, $initialFacts, true)) {
        return ['symptoms' => [$fact], 'rules' => []];
    }
    if (in_array($fact, $visited, true)) {
        return ['symptoms' => [], 'rules' => []];
    }
    $visited[] = $fact;
    $symptoms = [];
    $rules = [];
    foreach ($trace as $entry) {
        if ($entry['then'] !== $fact) {
            continue;
        }
        $rules[] = $entry['rule'];
        foreach ($entry['if'] as $condition) {
            $support = explainFact($condition, $initialFacts, $trace, $visited);
            $symptoms = array_merge($symptoms, $support['symptoms']);
            $rules = array_merge($rules, $support['rules']);
        }
    }
    return ['symptoms' => array_values(array_unique($symptoms)), 'rules' => array_values(array_unique($rules))];
}

/** Satu pintu konsultasi: kesalahan input selalu menghentikan inferensi. */
function consult($input, array $knowledge): array
{
    $validation = validateSymptoms($input, $knowledge);
    $result = $validation + ['facts' => [], 'trace' => [], 'active_rules' => [], 'conclusions' => [], 'unmatched' => []];
    if ($validation['errors'] !== []) {
        return $result;
    }
    $inference = forwardChain($validation['selected'], $knowledge['rules']);
    $result = array_replace($result, $inference);
    foreach ($knowledge['conclusions'] as $code => $conclusion) {
        if (in_array($code, $result['facts'], true)) {
            $explanation = explainFact($code, $validation['selected'], $result['trace']);
            // Urutan aturan pendukung mengikuti urutan aktif yang sebenarnya.
            $explanation['rules'] = array_values(array_intersect($result['active_rules'], $explanation['rules']));
            $result['conclusions'][$code] = $explanation;
        }
    }
    $used = [];
    foreach ($result['trace'] as $entry) {
        $used = array_merge($used, $entry['if']);
    }
    $result['unmatched'] = array_values(array_diff($validation['selected'], $used));
    return $result;
}
