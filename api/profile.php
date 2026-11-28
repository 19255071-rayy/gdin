<?php
// GET  : ambil data profil lengkap dari database
// POST : ubah nama (email dan peran tidak bisa diubah dari sini)
require __DIR__ . '/config.php';
$sesi = wajibLogin();
$db   = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = trim(input()['nama'] ?? '');
  if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) kirim(['ok' => false, 'pesan' => 'Nama harus 3 sampai 100 karakter.'], 422);

  $s = $db->prepare('UPDATE users SET nama = ? WHERE id = ?');
  $s->bind_param('si', $nama, $sesi['id']);
  $s->execute();

  $_SESSION['user']['nama'] = $nama;           // samakan data sesi dengan database
  kirim(['ok' => true, 'user' => $_SESSION['user']]);
}

$s = $db->prepare('SELECT id, nama, email, role, dibuat FROM users WHERE id = ?');
$s->bind_param('i', $sesi['id']);
$s->execute();
$u = $s->get_result()->fetch_assoc();
if (!$u) kirim(['ok' => false, 'pesan' => 'Akun tidak ditemukan.'], 404);
kirim(['ok' => true, 'profil' => $u]);
