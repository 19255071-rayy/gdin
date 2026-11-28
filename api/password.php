<?php
// Ganti password: wajib menyebut password lama (supaya orang yang meminjam HP/laptop tidak bisa mengganti seenaknya)
require __DIR__ . '/config.php';
wajibPost();
$sesi = wajibLogin();

$d    = input();
$lama = $d['lama'] ?? '';
$baru = $d['baru'] ?? '';
if (strlen($baru) < 8) kirim(['ok' => false, 'pesan' => 'Password baru minimal 8 karakter.'], 422);

$db = db();
$s  = $db->prepare('SELECT password FROM users WHERE id = ?');
$s->bind_param('i', $sesi['id']);
$s->execute();
$row = $s->get_result()->fetch_assoc();
if (!$row || !password_verify($lama, $row['password'])) kirim(['ok' => false, 'pesan' => 'Password saat ini salah.'], 403);

$hash = password_hash($baru, PASSWORD_DEFAULT);
$u    = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
$u->bind_param('si', $hash, $sesi['id']);
$u->execute();

session_regenerate_id(true);
kirim(['ok' => true]);
