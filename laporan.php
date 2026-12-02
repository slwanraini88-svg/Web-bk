<?php
require 'config/app.php'; auth(['superadmin', 'guru_bk', 'wali_kelas']);

if (isset($_GET['sp'])) {   // Surat Peringatan otomatis
    $s = $pdo->prepare('SELECT s.*,k.nama_kelas FROM siswa s JOIN kelas k ON k.id=s.id_kelas WHERE s.id=?'); $s->execute([(int)$_GET['sp']]); $s = $s->fetch();
    if (!$s) exit('Siswa tidak ditemukan.');
    $c = $pdo->prepare('SELECT c.tanggal,j.nama,c.poin FROM catatan c JOIN jenis j ON j.id=c.id_jenis WHERE c.id_siswa=? AND c.poin<0 ORDER BY c.tanggal'); $c->execute([$s['id']]); $c = $c->fetchAll();
    $sp = status_sp($s['poin']); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Surat Peringatan - <?= e($s['nama']) ?></title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="paper"><div class="noprint"><button class="btn" onclick="print()">Cetak</button> <a href="laporan.php">Kembali</a></div>
<div class="kop"><img src="assets/img/logo.jpg" alt=""><div><b>SMK NEGERI 1 DEPOK</b><br>Bimbingan dan Konseling</div></div><hr>
<h2 style="text-align:center;margin:1rem 0 0">SURAT PERINGATAN <?= $sp === 'Baik' ? '(Pemberitahuan)' : substr($sp, 3) ?></h2>
<p style="text-align:center;margin:0 0 1.2rem">Nomor: ......../BK/<?= date('m/Y') ?></p>
<p>Dengan ini diberitahukan kepada orang tua/wali dari:</p>
<table class="plain"><tr><td>Nama</td><td>: <?= e($s['nama']) ?></td></tr><tr><td>NIS</td><td>: <?= e($s['nis']) ?></td></tr><tr><td>Kelas</td><td>: <?= e($s['nama_kelas']) ?></td></tr><tr><td>Sisa poin</td><td>: <?= $s['poin'] ?> (status: <?= $sp ?>)</td></tr></table>
<p>bahwa yang bersangkutan tercatat melakukan pelanggaran tata tertib berikut:</p>
<table><tr><th>Tanggal</th><th>Pelanggaran</th><th>Poin</th></tr><?php foreach ($c as $r): ?><tr><td><?= tgl($r['tanggal']) ?></td><td><?= e($r['nama']) ?></td><td><?= $r['poin'] ?></td></tr><?php endforeach; ?></table>
<p>Mohon orang tua/wali ikut membimbing dan hadir ke sekolah apabila dipanggil.</p>
<div class="ttd"><p>Depok, <?= date('d/m/Y') ?><br>Guru BK,<br><br><br><br>( ............................ )</p></div></body></html>
<?php exit; }

$dari = $_GET['dari'] ?? date('Y-m-01'); $sampai = $_GET['sampai'] ?? date('Y-m-d'); $kl = (int)($_GET['kelas'] ?? 0);
$sql = 'SELECT s.id,s.nis,s.nama,k.nama_kelas,s.poin,COUNT(c.id) n,
  COALESCE(SUM(CASE WHEN c.poin<0 THEN -c.poin END),0) pel, COALESCE(SUM(CASE WHEN c.poin>0 THEN c.poin END),0) pres
  FROM siswa s INNER JOIN kelas k ON k.id=s.id_kelas LEFT JOIN catatan c ON c.id_siswa=s.id AND c.tanggal BETWEEN ? AND ?
  WHERE (?=0 OR s.id_kelas=?) GROUP BY s.id,s.nis,s.nama,k.nama_kelas,s.poin ORDER BY k.nama_kelas,s.nama';
$st = $pdo->prepare($sql); $st->execute([$dari, $sampai, $kl, $kl]); $rows = $st->fetchAll();
$kelas = $pdo->query('SELECT id,nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll(PDO::FETCH_KEY_PAIR);
$title = 'Laporan & Surat Peringatan'; include 'views/header.php';
?>
<div class="bar noprint"><form method="get" class="inline">
  <input type="date" name="dari" value="<?= e($dari) ?>"><span>s/d</span><input type="date" name="sampai" value="<?= e($sampai) ?>">
  <select name="kelas"><option value="0">Semua kelas</option><?php foreach ($kelas as $i => $n): ?><option value="<?= $i ?>" <?= $i == $kl ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
  <button class="btn ghost">Tampilkan</button></form><button class="btn" onclick="print()">Cetak Laporan</button></div>
<p class="muted">Periode <?= tgl($dari) ?> - <?= tgl($sampai) ?></p>
<div class="card scroll"><table><thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Pelanggaran</th><th>Prestasi</th><th>Poin Akhir</th><th>Status</th><th class="noprint"></th></tr></thead><tbody>
<?php foreach ($rows as $r): $sp = status_sp($r['poin']); ?><tr><td><?= e($r['nis']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['nama_kelas']) ?></td><td>-<?= $r['pel'] ?></td><td>+<?= $r['pres'] ?></td><td><b><?= $r['poin'] ?></b></td>
  <td><span class="badge <?= $sp === 'Baik' ? 'ok' : 'err' ?>"><?= $sp ?></span></td><td class="noprint"><?php if ($sp !== 'Baik'): ?><a class="btn sm ghost" target="_blank" href="?sp=<?= $r['id'] ?>">Cetak SP</a><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data.</td></tr><?php endif; ?></tbody></table></div>
<?php include 'views/footer.php'; ?>
