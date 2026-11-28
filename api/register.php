<?php
// Daftar akun baru. Peran SELALU 'customer'; admin hanya dibuat lewat database.
require __DIR__ . '/config.php';
wajibPost();

$d     = input();
$nama  = trim($d['nama'] ?? '');
$email = strtolower(trim($d['email'] ?? ''));
$pass  = $d['password'] ?? '';

// Validasi ulang di server (validasi di browser bisa dilewati orang)
if (mb_strlen($nama) < 3)                       kirim(['ok' => false, 'pesan' => 'Nama minimal 3 huruf.'], 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) kirim(['ok' => false, 'pesan' => 'Email tidak valid.'], 422);
if (strlen($pass) < 8)                          kirim(['ok' => false, 'pesan' => 'Password minimal 8 karakter.'], 422);

$db = db();

// Prepared statement: data dikirim terpisah dari perintah SQL (mencegah SQL injection)
$cek = $db->prepare('SELECT id FROM users WHERE email = ?');
$cek->bind_param('s', $email);
$cek->execute();
if ($cek->get_result()->num_rows > 0) kirim(['ok' => false, 'pesan' => 'Email sudah terdaftar.'], 409);

$hash = password_hash($pass, PASSWORD_DEFAULT);   // simpan hash, bukan password asli
$ins  = $db->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'customer')");
$ins->bind_param('sss', $nama, $email, $hash);
$ins->execute();

session_regenerate_id(true);
$_SESSION['user'] = ['id' => $db->insert_id, 'nama' => $nama, 'email' => $email, 'role' => 'customer'];
kirim(['ok' => true, 'user' => $_SESSION['user']]);
