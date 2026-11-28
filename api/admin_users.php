<?php
// Contoh endpoint khusus admin: daftar semua akun.
// Dijaga di SERVER, jadi customer tidak bisa membukanya walau memanggil lewat console.
require __DIR__ . '/config.php';
wajibAdmin();

$db   = db();
$rows = $db->query('SELECT id, nama, email, role FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC);
kirim(['ok' => true, 'users' => $rows]);
