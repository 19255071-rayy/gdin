<?php
// Dipanggil saat halaman dibuka: siapa yang sedang login (berdasarkan sesi)?
require __DIR__ . '/config.php';
kirim(['ok' => true, 'user' => $_SESSION['user'] ?? null]);
