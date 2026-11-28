<?php
// Daftar pesanan milik akun yang sedang login (10 terbaru)
require __DIR__ . '/config.php';
$sesi = wajibLogin();
$db = db();   // simpan koneksi di variabel (kalau dirantai langsung, koneksi ditutup sebelum query jalan)
$s  = $db->prepare('SELECT kode, total, status, dibuat FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 10');
$s->bind_param('i', $sesi['id']);
$s->execute();
kirim(['ok' => true, 'orders' => $s->get_result()->fetch_all(MYSQLI_ASSOC)]);
