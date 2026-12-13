<?php
session_start();
$_SESSION = [];
session_destroy();

// Bersihkan cookie favorit lama non-akun jika masih tersisa
if (isset($_COOKIE['favorit_sintverse'])) {
  setcookie('favorit_sintverse', '', time() - 3600, '/');
  unset($_COOKIE['favorit_sintverse']);
}

header("Location: index.php");
exit;
