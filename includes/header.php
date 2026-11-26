<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Velo Cek membantu memeriksa gejala gangguan sepeda dan mencatat pengamatan secara terarah.">
    <title><?= e($pageTitle) ?> · Velo Cek</title>
    <link rel="stylesheet" href="assets/velo.css">
    <link rel="stylesheet" href="assets/uas.css">
    <script src="assets/cek.js" defer></script>
</head>
<body>
<a class="skip" href="#utama">Lewati ke konten</a>
<header class="masthead wrap">
    <a class="wordmark" href="./" aria-label="Velo Cek, beranda">
        <svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true"><path fill="currentColor" d="M2 7h7l5 14L25 7h5L16 26H9z"/></svg>
        VELO<span>/</span>CEK
    </a>
    <nav aria-label="Navigasi utama">
        <a href="./#cek"<?= $page === 'check' ? ' aria-current="page"' : '' ?>>Inspeksi cepat</a>
        <a href="konsultasi.php"<?= $page === 'guided' ? ' aria-current="page"' : '' ?>>Konsultasi terarah</a>
        <a href="aturan.php"<?= $page === 'rules' ? ' aria-current="page"' : '' ?>>Buku aturan</a>
    </nav>
</header>
