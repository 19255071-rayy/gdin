<?php
// ===== Konfigurasi & fungsi bantu yang dipakai semua file API =====

// Pengaturan database bawaan XAMPP (user root, tanpa password)
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'gadgetin';

// Aturan toko (harus sama dengan CONFIG di index.html; server yang berhak memutuskan)
const ONGKIR            = 20000;
const GRATIS_ONGKIR_MIN = 3000000;
const MAX_QTY           = 5;
const METODE_BAYAR      = ['va_bca', 'va_mandiri', 'qris', 'cod'];

// Cookie sesi tidak boleh dibaca JavaScript (mengurangi risiko pencurian sesi)
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
header('Content-Type: application/json; charset=utf-8');

// Kirim jawaban JSON lalu hentikan program
function kirim(array $data, int $kode = 200) {
  http_response_code($kode);
  echo json_encode($data);
  exit;
}

// Buka koneksi ke MySQL
function db(): mysqli {
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  try {
    $c = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $c->set_charset('utf8mb4');
    return $c;
  } catch (mysqli_sql_exception $e) {
    kirim(['ok' => false, 'pesan' => 'Database tidak bisa diakses. Pastikan MySQL di XAMPP menyala dan database.sql sudah diimpor.'], 500);
  }
}

// Baca data JSON yang dikirim dari JavaScript (fetch)
function input(): array {
  $d = json_decode(file_get_contents('php://input'), true);
  return is_array($d) ? $d : [];
}

function wajibPost() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') kirim(['ok' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
}

// Penjaga halaman: server yang memutuskan, bukan JavaScript di browser
function wajibLogin(): array {
  if (empty($_SESSION['user'])) kirim(['ok' => false, 'pesan' => 'Silakan masuk dulu.'], 401);
  return $_SESSION['user'];
}
function wajibAdmin(): array {
  $u = wajibLogin();
  if ($u['role'] !== 'admin') kirim(['ok' => false, 'pesan' => 'Akses ditolak. Khusus administrator.'], 403);
  return $u;
}

// Ambil satu pesanan lengkap beserta item-nya (null kalau tidak ada)
function pesananLengkap(mysqli $db, string $kode): ?array {
  $s = $db->prepare('SELECT * FROM orders WHERE kode = ?');
  $s->bind_param('s', $kode);
  $s->execute();
  $o = $s->get_result()->fetch_assoc();
  if (!$o) return null;

  $i = $db->prepare('SELECT nama_hp, warna, harga, qty FROM order_items WHERE order_id = ?');
  $i->bind_param('i', $o['id']);
  $i->execute();
  $o['items'] = $i->get_result()->fetch_all(MYSQLI_ASSOC);
  return $o;
}
