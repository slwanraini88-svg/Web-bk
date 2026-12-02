<?php
require 'config/app.php';
if (!empty($_SESSION['u'])) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare('SELECT * FROM users WHERE username=?');
    $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['u'] = ['id' => $u['id'], 'nama' => $u['nama'], 'role' => $u['role'], 'id_siswa' => $u['id_siswa']];
        header('Location: index.php'); exit;
    }
    $err = 'Username atau password salah.';
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk - SIBK SMKN 1 Depok</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth"><main class="auth-card">
  <img src="assets/img/logo.jpg" alt="Logo SMK Negeri 1 Depok" class="logo">
  <h1>SIBK</h1><p class="sub">Sistem Informasi Bimbingan Konseling<br>SMK Negeri 1 Depok</p>
  <?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="v" novalidate>
    <label>Username<input name="username" required autofocus autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn full">Masuk</button>
  </form>
  <p class="alt">Siswa/orang tua belum punya akun? <a href="register.php">Daftar</a></p>
</main><script src="assets/js/app.js"></script></body></html>
