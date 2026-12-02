<?php
require 'config/app.php'; auth();
$u = $_SESSION['u']; $title = 'Dashboard';
if ($u['role'] === 'siswa') {
    $s = $pdo->prepare('SELECT s.*,k.nama_kelas FROM siswa s JOIN kelas k ON k.id=s.id_kelas WHERE s.id=?'); $s->execute([$u['id_siswa']]); $s = $s->fetch();
    $c = $pdo->prepare('SELECT c.*,j.nama FROM catatan c JOIN jenis j ON j.id=c.id_jenis WHERE c.id_siswa=? ORDER BY c.tanggal DESC,c.id DESC LIMIT 8'); $c->execute([$u['id_siswa']]); $c = $c->fetchAll();
} else {
    $stat = [
      'Siswa' => $pdo->query('SELECT COUNT(*) FROM siswa')->fetchColumn(),
      'Kelas' => $pdo->query('SELECT COUNT(*) FROM kelas')->fetchColumn(),
      'Pelanggaran bulan ini' => $pdo->query("SELECT COUNT(*) FROM catatan WHERE poin<0 AND DATE_FORMAT(tanggal,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn(),
      'Konseling menunggu' => $pdo->query("SELECT COUNT(*) FROM konseling WHERE status='Menunggu'")->fetchColumn(),
    ];
    $low = $pdo->query('SELECT s.nama,s.poin,k.nama_kelas FROM siswa s INNER JOIN kelas k ON k.id=s.id_kelas ORDER BY s.poin ASC LIMIT 5')->fetchAll();
    $c = $pdo->query('SELECT c.*,j.nama,s.nama AS siswa FROM catatan c JOIN jenis j ON j.id=c.id_jenis JOIN siswa s ON s.id=c.id_siswa ORDER BY c.tanggal DESC,c.id DESC LIMIT 6')->fetchAll();
}
include 'views/header.php';
if ($u['role'] === 'siswa'): if (!$s): ?><div class="card pad">Akun belum terhubung ke data siswa. Hubungi Guru BK.</div><?php else: ?>
  <div class="hero"><div><small>Halo, <?= e($s['nama']) ?></small><div class="big"><?= $s['poin'] ?> poin</div><small><?= e($s['nama_kelas']) ?> &middot; NIS <?= e($s['nis']) ?></small></div>
  <span class="badge <?= status_sp($s['poin']) === 'Baik' ? 'ok' : 'err' ?>">Status: <?= status_sp($s['poin']) ?></span></div>
<?php endif; else: ?>
  <div class="stats"><?php foreach ($stat as $l => $v): ?><div class="card pad stat"><b><?= $v ?></b><span><?= $l ?></span></div><?php endforeach; ?></div>
  <div class="card pad"><h3>Poin terendah</h3><table><?php foreach ($low as $r): ?><tr><td><?= e($r['nama']) ?></td><td><?= e($r['nama_kelas']) ?></td><td><span class="badge <?= status_sp($r['poin']) === 'Baik' ? 'ok' : 'err' ?>"><?= $r['poin'] ?> &middot; <?= status_sp($r['poin']) ?></span></td></tr><?php endforeach; ?></table></div>
<?php endif; ?>
<div class="card pad"><h3>Catatan terbaru</h3><div class="scroll"><table>
  <?php foreach ($c as $r): ?><tr><td><?= tgl($r['tanggal']) ?></td><?php if (isset($r['siswa'])): ?><td><?= e($r['siswa']) ?></td><?php endif; ?><td><?= e($r['nama']) ?></td>
  <td><span class="badge <?= $r['poin'] < 0 ? 'err' : 'ok' ?>"><?= ($r['poin'] > 0 ? '+' : '') . $r['poin'] ?></span></td></tr>
  <?php endforeach; if (!$c): ?><tr><td class="empty">Belum ada catatan.</td></tr><?php endif; ?></table></div></div>
<?php include 'views/footer.php'; ?>
