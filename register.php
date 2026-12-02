<?php
require 'config/app.php';
$err = ''; $ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis = trim($_POST['nis'] ?? ''); $un = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    $s = $pdo->prepare('SELECT * FROM siswa WHERE nis=?'); $s->execute([$nis]); $s = $s->fetch();
    if (!$s) $err = 'NIS tidak terdaftar. Hubungi Guru BK untuk menambahkan data siswa.';
    elseif (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $un)) $err = 'Username 4-30 karakter (huruf, angka, underscore).';
    elseif (strlen($pw) < 6) $err = 'Password minimal 6 karakter.';
    elseif ($pw !== $pw2) $err = 'Konfirmasi password tidak sama.';
    else {
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=? OR id_siswa=?'); $c->execute([$un, $s['id']]);
        if ($c->fetchColumn()) $err = 'Username sudah dipakai atau NIS sudah memiliki akun.';
        else {
            $pdo->prepare('INSERT INTO users (nama,username,password,role,id_siswa) VALUES (?,?,?,?,?)')
                ->execute([$s['nama'], $un, password_hash($pw, PASSWORD_DEFAULT), 'siswa', $s['id']]);
            $ok = true;
        }
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Daftar - SIBK</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth"><main class="auth-card">
  <img src="assets/img/logo.jpg" alt="Logo SMK Negeri 1 Depok" class="logo">
  <h1>Buat Akun</h1><p class="sub">Untuk siswa / orang tua. Gunakan NIS yang sudah terdaftar.</p>
  <?php if ($ok): ?><div class="flash ok">Akun berhasil dibuat. <a href="login.php">Masuk sekarang</a></div>
  <?php else: if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="v" novalidate>
    <label>NIS<input name="nis" required value="<?= e($_POST['nis'] ?? '') ?>"></label>
    <label>Username<input name="username" required value="<?= e($_POST['username'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required minlength="6"></label>
    <label>Ulangi password<input type="password" name="password2" required data-match="password"></label>
    <button class="btn full">Daftar</button>
  </form><?php endif; ?>
  <p class="alt">Sudah punya akun? <a href="login.php">Masuk</a></p>
</main><script src="assets/js/app.js"></script></body></html>
