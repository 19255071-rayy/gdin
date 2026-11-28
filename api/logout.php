<?php
require __DIR__ . '/config.php';
wajibPost();
$_SESSION = [];
session_destroy();
kirim(['ok' => true]);
