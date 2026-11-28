<?php
// Ambil satu pesanan. Hanya pemilik pesanan atau admin yang boleh melihat.
require __DIR__ . '/config.php';
$sesi = wajibLogin();
$o = pesananLengkap(db(), (string)($_GET['kode'] ?? ''));
if (!$o || ($sesi['role'] !== 'admin' && (int)$o['user_id'] !== (int)$sesi['id'])) {
  kirim(['ok' => false, 'pesan' => 'Pesanan tidak ditemukan.'], 404);
}
kirim(['ok' => true, 'order' => $o]);
