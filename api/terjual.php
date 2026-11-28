<?php
// Publik (dipakai katalog): jumlah unit terjual per HP.
// "Terjual" = pesanan berstatus lunas (paid) atau bayar di tempat (cod). Yang masih pending tidak dihitung.
require __DIR__ . '/config.php';
$db = db();
$r  = $db->query("SELECT oi.phone_id, SUM(oi.qty) AS unit
                  FROM order_items oi JOIN orders o ON o.id = oi.order_id
                  WHERE o.status IN ('paid','cod')
                  GROUP BY oi.phone_id");
$t = [];
foreach ($r as $row) $t[$row['phone_id']] = (int)$row['unit'];
kirim(['ok' => true, 'terjual' => (object)$t]);
