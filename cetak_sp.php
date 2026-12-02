<?php
require 'config/db.php'; require_role(['admin', 'superadmin', 'wali']);
$id = (int)($_GET['id'] ?? 0);
$s = row('SELECT s.*, k.nama_kelas, u.nama wali FROM siswa s INNER JOIN kelas k ON k.id = s.kelas_id LEFT JOIN users u ON u.id = k.wali_id WHERE s.id = ?' . scope(), 'i', [$id]);
if (!$s) { http_response_code(404); die('Data siswa tidak ditemukan.'); }
[$level] = status_poin($s['total_poin']);
$langgar = rows('SELECT c.tanggal, c.keterangan, c.poin, j.nama FROM catatan_poin c INNER JOIN jenis_poin j ON j.id = c.jenis_id WHERE c.siswa_id = ? AND c.poin < 0 ORDER BY c.tanggal', 'i', [$id]);
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Surat Peringatan - <?= e($s['nama']) ?></title>
<link rel="stylesheet" href="assets/style.css"></head>
<body class="surat">
<div class="no-print"><button class="btn" onclick="window.print()">Cetak</button></div>
<h2 style="text-align:center">SURAT PERINGATAN (<?= $level ?>)</h2>
<p style="text-align:center">Nomor: <?= str_pad($s['id'], 3, '0', STR_PAD_LEFT) ?>/BK/<?= date('Y') ?></p>
<p>Kepada Yth. Orang tua/wali dari:</p>
<table class="kv"><tr><td>Nama</td><td>: <?= e($s['nama']) ?></td></tr><tr><td>NIS</td><td>: <?= e($s['nis']) ?></td></tr>
<tr><td>Kelas</td><td>: <?= e($s['nama_kelas']) ?></td></tr><tr><td>Sisa poin</td><td>: <?= $s['total_poin'] ?> (dari 100)</td></tr></table>
<p>Berdasarkan catatan Bimbingan Konseling, siswa tersebut telah melakukan pelanggaran tata tertib sebagai berikut:</p>
<table class="tbl"><tr><th>Tanggal</th><th>Pelanggaran</th><th>Keterangan</th><th>Poin</th></tr>
<?php foreach ($langgar as $l) echo '<tr><td>' . tgl($l['tanggal']) . '</td><td>' . e($l['nama']) . '</td><td>' . e($l['keterangan']) . '</td><td>' . $l['poin'] . '</td></tr>'; ?></table>
<p>Dengan ini siswa dinyatakan mendapat <b>Surat Peringatan <?= e($level) ?></b>. Kami mohon kerja sama orang tua/wali untuk membimbing putra/putri Bapak/Ibu agar tidak mengulangi pelanggaran.</p>
<table class="ttd"><tr><td>Wali Kelas<br><br><br><br><?= e($s['wali'] ?? '.....................') ?></td>
<td>Bogor, <?= tgl(date('Y-m-d')) ?><br>Guru BK<br><br><br>.....................</td></tr></table>
</body></html>
