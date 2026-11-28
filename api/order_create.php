<?php
// Buat pesanan. Browser hanya mengirim: id HP, warna, jumlah.
// HARGA, ONGKIR, dan TOTAL dihitung di sini, bukan dipercaya dari browser.
require __DIR__ . '/config.php';
wajibPost();
$sesi = wajibLogin();

$d      = input();
$nama   = trim($d['nama'] ?? '');
$telp   = preg_replace('/[\s-]/', '', (string)($d['telp'] ?? ''));
$alamat = trim($d['alamat'] ?? '');
$metode = $d['metode'] ?? '';
$items  = $d['items'] ?? [];

if (mb_strlen($nama) < 3)                                  kirim(['ok' => false, 'pesan' => 'Nama penerima minimal 3 huruf.'], 422);
if (!preg_match('/^(\+62|62|0)8[0-9]{8,12}$/', $telp))     kirim(['ok' => false, 'pesan' => 'Nomor HP tidak valid.'], 422);
if (mb_strlen($alamat) < 10)                               kirim(['ok' => false, 'pesan' => 'Alamat minimal 10 karakter.'], 422);
if (!in_array($metode, METODE_BAYAR, true))                kirim(['ok' => false, 'pesan' => 'Metode pembayaran tidak dikenal.'], 422);
if (!is_array($items) || count($items) < 1 || count($items) > 20) kirim(['ok' => false, 'pesan' => 'Keranjang kosong atau tidak valid.'], 422);

$db = db();
$q  = $db->prepare('SELECT id, nama, merek, seri, harga FROM phones WHERE id = ?');

$baris = [];
$subtotal = 0;
foreach ($items as $it) {
  $id    = (int)($it['id'] ?? 0);
  $qty   = (int)($it['qty'] ?? 0);
  $warna = trim((string)($it['warna'] ?? ''));
  if ($qty < 1 || $qty > MAX_QTY || $warna === '' || mb_strlen($warna) > 50) kirim(['ok' => false, 'pesan' => 'Data keranjang tidak valid.'], 422);

  $q->bind_param('i', $id);
  $q->execute();
  $hp = $q->get_result()->fetch_assoc();
  if (!$hp) kirim(['ok' => false, 'pesan' => 'Ada HP yang tidak ditemukan di database.'], 422);

  $baris[]   = [$hp, $warna, $qty];
  $subtotal += (int)$hp['harga'] * $qty;
}

$ongkir = $subtotal >= GRATIS_ONGKIR_MIN ? 0 : ONGKIR;
$total  = $subtotal + $ongkir;
$status = $metode === 'cod' ? 'cod' : 'pending';
$va     = strpos($metode, 'va_') === 0 ? '8077' . random_int(10000000, 99999999) : null;
$uid    = (int)$sesi['id'];
$kode   = 'GI' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));

// Transaksi: pesanan dan isinya tersimpan semua, atau tidak sama sekali
$db->begin_transaction();
try {
  $o = $db->prepare('INSERT INTO orders (kode, user_id, nama_penerima, telp, alamat, metode, subtotal, ongkir, total, status, va) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
  $o->bind_param('sissssiiiss', $kode, $uid, $nama, $telp, $alamat, $metode, $subtotal, $ongkir, $total, $status, $va);
  $o->execute();
  $oid = $db->insert_id;

  $i = $db->prepare('INSERT INTO order_items (order_id, phone_id, nama_hp, merek, seri, warna, harga, qty) VALUES (?,?,?,?,?,?,?,?)');
  foreach ($baris as [$hp, $warna, $qty]) {
    $pid = (int)$hp['id']; $harga = (int)$hp['harga'];
    $i->bind_param('iissssii', $oid, $pid, $hp['nama'], $hp['merek'], $hp['seri'], $warna, $harga, $qty);
    $i->execute();
  }
  $db->commit();
} catch (Throwable $e) {
  $db->rollback();
  kirim(['ok' => false, 'pesan' => 'Pesanan gagal disimpan. Coba lagi.'], 500);
}

kirim(['ok' => true, 'order' => pesananLengkap($db, $kode)]);
