<?php
// Masuk sebagai customer atau administrator.
require __DIR__ . '/config.php';
wajibPost();

$d     = input();
$email = strtolower(trim($d['email'] ?? ''));
$pass  = $d['password'] ?? '';
$pilih = $d['role'] ?? 'customer';          // pilihan di form, akan DICOCOKKAN dengan data di database

$db   = db();
$stmt = $db->prepare('SELECT id, nama, email, password, role FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();

// Pesan error dibuat sama untuk email salah dan password salah (tidak membocorkan info)
if (!$u || !password_verify($pass, $u['password'])) {
  kirim(['ok' => false, 'pesan' => 'Email atau password salah.'], 401);
}
// Peran yang dipilih harus sama dengan peran asli akun
if ($u['role'] !== $pilih) {
  $pesan = $u['role'] === 'admin' ? 'Akun ini adalah administrator. Pilih "Administrator".' : 'Akun ini adalah customer. Pilih "Customer".';
  kirim(['ok' => false, 'pesan' => $pesan], 403);
}

session_regenerate_id(true);                // ganti ID sesi setelah login
$_SESSION['user'] = ['id' => (int)$u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
kirim(['ok' => true, 'user' => $_SESSION['user']]);
