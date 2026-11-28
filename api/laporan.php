<?php
// Laporan penjualan per seri HP (khusus admin). Parameter ?hari=0|7|30|90 (0 = semua waktu).
require __DIR__ . '/config.php';
wajibAdmin();

$hari = (int)($_GET['hari'] ?? 0);
if (!in_array($hari, [0, 7, 30, 90], true)) $hari = 0;   // daftar putih: aman dimasukkan ke SQL

$tgl    = $hari > 0 ? " AND o.dibuat >= DATE_SUB(NOW(), INTERVAL $hari DAY)" : '';
$filter = "o.status IN ('paid','cod')$tgl";               // hanya pesanan yang dihitung terjual
$db     = db();

// Gabungan item + pesanan yang lolos filter; LEFT JOIN dari phones supaya seri yang belum laku tetap tampil (0)
$sub = "SELECT oi.phone_id, oi.qty, oi.harga, oi.order_id
        FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE $filter";

$ubah = function (array $rows, array $kolomInt) {
  foreach ($rows as &$r) foreach ($kolomInt as $k) $r[$k] = (int)$r[$k];
  return $rows;
};

$perSeri = $ubah($db->query(
  "SELECT p.merek, p.seri, COALESCE(SUM(x.qty),0) AS unit, COALESCE(SUM(x.harga * x.qty),0) AS omzet, COUNT(DISTINCT x.order_id) AS pesanan
   FROM phones p LEFT JOIN ($sub) x ON x.phone_id = p.id
   GROUP BY p.merek, p.seri
   ORDER BY unit DESC, omzet DESC, p.merek, p.seri")->fetch_all(MYSQLI_ASSOC), ['unit', 'omzet', 'pesanan']);

$perHp = $ubah($db->query(
  "SELECT p.id, p.nama, p.merek, p.seri, COALESCE(SUM(x.qty),0) AS unit, COALESCE(SUM(x.harga * x.qty),0) AS omzet
   FROM phones p LEFT JOIN ($sub) x ON x.phone_id = p.id
   GROUP BY p.id, p.nama, p.merek, p.seri
   ORDER BY unit DESC, omzet DESC, p.id")->fetch_all(MYSQLI_ASSOC), ['id', 'unit', 'omzet']);

$ring = $db->query(
  "SELECT COUNT(DISTINCT o.id) AS pesanan, COALESCE(SUM(oi.qty),0) AS unit, COALESCE(SUM(oi.harga * oi.qty),0) AS omzet
   FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE $filter")->fetch_assoc();
$pending = $db->query("SELECT COUNT(*) AS c FROM orders o WHERE o.status = 'pending'$tgl")->fetch_assoc();

kirim([
  'ok' => true, 'hari' => $hari,
  'ringkasan' => ['pesanan' => (int)$ring['pesanan'], 'unit' => (int)$ring['unit'], 'omzet' => (int)$ring['omzet'], 'pending' => (int)$pending['c']],
  'per_seri'  => $perSeri,
  'per_hp'    => $perHp,
]);
