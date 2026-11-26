<?php
declare(strict_types=1);

require_once __DIR__ . '/inference.php';
require_once __DIR__ . '/backward.php';
$knowledge = require __DIR__ . '/../knowledge/sepeda.php';

session_name('velocek');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('Cache-Control: no-store');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function factLabel(string $code, array $knowledge): string
{
    return $knowledge['symptoms'][$code]['label']
        ?? $knowledge['intermediates'][$code]
        ?? $knowledge['conclusions'][$code]['title']
        ?? $code;
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function validCsrf(): bool
{
    return isset($_POST['csrf']) && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function statusLabel(string $status): string
{
    return [
        'supported' => 'Didukung aturan',
        'pending' => 'Menunggu pengamatan',
        'rejected' => 'Syarat tidak terpenuhi',
    ][$status] ?? 'Periksa masukan';
}
