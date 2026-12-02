<?php
// Installer sekali pakai: membuat database db_bk + tabel + data sampel dari database.sql
mysqli_report(MYSQLI_REPORT_OFF);
$pesan = ''; $ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c = @new mysqli('localhost', 'root', '');
    if ($c->connect_error) {
        $pesan = 'Tidak bisa terhubung ke MySQL: ' . $c->connect_error . '. Pastikan MySQL sudah menyala.';
    } else {
        $c->set_charset('utf8mb4');
        $berhasil = $c->multi_query(file_get_contents(__DIR__ . '/database.sql'));
        while ($berhasil) {
            if ($r = $c->store_result()) { $r->free(); }
            if (!$c->more_results()) break;
            $berhasil = $c->next_result();
        }
        if (!$berhasil || $c->errno) $pesan = 'Gagal memasang database: ' . $c->error;
        else $ok = true;
    }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pasang Database - SIM BK</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="login-page">
<div class="login reg">
  <div class="mark">BK</div>
  <h1>Pasang database</h1>
  <?php if ($ok): ?>
    <div class="alert ok">Berhasil! Database <b>db_bk</b> sudah dibuat beserta data sampel.</div>
    <p class="sub">Login: <b>superadmin</b> / <b>super123</b></p>
    <a class="btn block" href="login.php">Ke halaman login</a>
    <p class="alt">Setelah ini hapus file <b>install.php</b> demi keamanan.</p>
  <?php else: ?>
    <p class="sub">Membuat database <b>db_bk</b> dan semua tabel. Data lama di <b>db_bk</b> (jika ada) akan dihapus.</p>
    <?php if ($pesan): ?><div class="alert err"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
    <form method="post" onsubmit="return confirm('Pasang database sekarang? Data db_bk yang lama akan ditimpa.')">
      <button class="btn block">Pasang database</button>
    </form>
  <?php endif; ?>
</div>
</body></html>
