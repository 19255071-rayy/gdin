<?php
// SIMULASI pembayaran. Di toko sungguhan, status 'paid' diubah oleh notifikasi (webhook)
// dari payment gateway, bukan oleh tombol di browser.
require __DIR__ . '/config.php';
wajibPost();
$sesi = wajibLogin();
$kode = (string)(input()['kode'] ?? '');

$db = db();
$o  = pesananLengkap($db, $kode);
if (!$o || (int)$o['user_id'] !== (int)$sesi['id']) kirim(['ok' => false, 'pesan' => 'Pesanan tidak ditemukan.'], 404);
if ($o['status'] !== 'pending')                       kirim(['ok' => false, 'pesan' => 'Pesanan ini tidak menunggu pembayaran.'], 409);

$u = $db->prepare("UPDATE orders SET status = 'paid', dibayar = NOW() WHERE kode = ? AND status = 'pending'");
$u->bind_param('s', $kode);
$u->execute();
kirim(['ok' => true, 'order' => pesananLengkap($db, $kode)]);
