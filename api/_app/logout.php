<?php
require_once __DIR__ . '/koneksi.php';
scmbrom_clear_session();
header("Location: login.php");
exit;
