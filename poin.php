<?php
require 'config/db.php'; require_login();
$isAdmin = is_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    $a = $_POST['aksi'] ?? '';
    if ($a === 'tambah') {
        $sid = (int)$_POST['siswa_id']; $jid = (int)$_POST['jenis_id']; $tgl = $_POST['tanggal'] ?? ''; $ket = trim($_POST['keterangan'] ?? '');
        $j = row('SELECT * FROM jenis_poin WHERE id = ?', 'i', [$jid]);
        $conn->begin_transaction();
        $s = row('SELECT total_poin FROM siswa WHERE id = ? FOR UPDATE', 'i', [$sid]);
        if (!$s || !$j || !$tgl) { $conn->rollback(); flash('Siswa, jenis, dan tanggal wajib diisi.', 'err'); }
        else {
            $delta = $j['tipe'] === 'pelanggaran' ? -$j['poin'] : $j['poin'];
            $baru = $s['total_poin'] + $delta;
            if ($baru < 0) { $conn->rollback(); flash('Ditolak: poin pelanggaran melebihi sisa poin siswa (' . $s['total_poin'] . ').', 'err'); }
            elseif ($baru > 150) { $conn->rollback(); flash('Ditolak: total poin melebihi batas maksimum 150.', 'err'); }
            else {
                $st = status_poin($baru)[0];
                $sanksi = ($delta < 0 && $st !== 'Aman') ? $st : null;
                db('INSERT INTO catatan_poin (siswa_id, jenis_id, tanggal, keterangan, poin, sanksi, dicatat_oleh) VALUES (?,?,?,?,?,?,?)', 'iissisi', [$sid, $jid, $tgl, $ket, $delta, $sanksi, $_SESSION['user']['id']]);
                db('UPDATE siswa SET total_poin = total_poin + ? WHERE id = ?', 'ii', [$delta, $sid]);
                $conn->commit();
                flash('Catatan tersimpan. Sisa poin siswa: ' . $baru . ($sanksi ? ' - sanksi otomatis: ' . $sanksi : ''));
            }
        }
    } elseif ($a === 'hapus') {
        $id = (int)$_POST['id']; $c = row('SELECT siswa_id, poin FROM catatan_poin WHERE id = ?', 'i', [$id]);
        if ($c) {
            $conn->begin_transaction();
            db('DELETE FROM catatan_poin WHERE id = ?', 'i', [$id]);
            db('UPDATE siswa SET total_poin = total_poin - ? WHERE id = ?', 'ii', [$c['poin'], $c['siswa_id']]);
            $conn->commit(); flash('Catatan dihapus dan poin dikembalikan.');
        }
    }
    header('Location: poin.php'); exit;
}

$title = 'Catatan Poin';
$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$w = 'WHERE 1=1' . scope(); $t = ''; $p = [];
if ($dari)   { $w .= ' AND c.tanggal >= ?'; $t .= 's'; $p[] = $dari; }
if ($sampai) { $w .= ' AND c.tanggal <= ?'; $t .= 's'; $p[] = $sampai; }
$data = rows("SELECT c.*, s.nama, s.nis, k.nama_kelas, j.nama jenis FROM catatan_poin c INNER JOIN siswa s ON s.id = c.siswa_id INNER JOIN kelas k ON k.id = s.kelas_id INNER JOIN jenis_poin j ON j.id = c.jenis_id $w ORDER BY c.tanggal DESC, c.id DESC LIMIT 100", $t, $p);
if ($isAdmin) {
    $siswa = rows('SELECT s.id, s.nis, s.nama, s.total_poin, k.nama_kelas FROM siswa s INNER JOIN kelas k ON k.id = s.kelas_id ORDER BY k.nama_kelas, s.nama');
    $jenis = rows('SELECT * FROM jenis_poin ORDER BY tipe, nama');
}
require 'views/header.php';
if ($isAdmin): ?>
<form method="post" class="panel js-validate" novalidate>
  <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
  <h2>Catat pelanggaran / prestasi</h2>
  <div class="grid">
    <label>Siswa<input id="filterSiswa" placeholder="Ketik untuk menyaring..." class="mini">
      <select name="siswa_id" id="siswaSel" data-label="Siswa" required><option value="">Pilih siswa</option>
      <?php foreach ($siswa as $s) echo '<option value="' . $s['id'] . '" data-total="' . $s['total_poin'] . '">' . e($s['nama'] . ' - ' . $s['nama_kelas']) . '</option>'; ?></select></label>
    <label>Jenis<select name="jenis_id" id="jenisSel" data-label="Jenis" required><option value="">Pilih jenis</option>
      <?php foreach ($jenis as $j) echo '<option value="' . $j['id'] . '" data-tipe="' . $j['tipe'] . '" data-poin="' . $j['poin'] . '">' . e(ucfirst($j['tipe']) . ': ' . $j['nama'] . ' (' . $j['poin'] . ')') . '</option>'; ?></select></label>
    <label>Tanggal<input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" data-label="Tanggal" required></label>
    <label>Keterangan<input name="keterangan" placeholder="Opsional"></label>
  </div>
  <div id="preview" class="preview"></div>
  <button class="btn">Simpan catatan</button>
</form>
<?php endif; ?>
<form class="bar filter no-print" method="get">
  <label>Dari<input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label>Sampai<input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <button class="btn ghost">Terapkan</button>
</form>
<div class="scroll"><table class="tbl"><tr><th>Tanggal</th><th>Siswa</th><th>Catatan</th><th>Poin</th><th>Sanksi</th><?php if ($isAdmin) echo '<th></th>'; ?></tr>
<?php foreach ($data as $d): ?>
<tr><td><?= tgl($d['tanggal']) ?></td><td><?= e($d['nama']) ?><small><?= e($d['nama_kelas']) ?></small></td>
<td><?= e($d['jenis']) ?><small><?= e($d['keterangan']) ?></small></td>
<td class="<?= $d['poin'] < 0 ? 'neg' : 'pos' ?>"><?= $d['poin'] > 0 ? '+' : '' ?><?= $d['poin'] ?></td><td><?= e($d['sanksi'] ?? '-') ?></td>
<?php if ($isAdmin): ?><td class="act"><form method="post" data-confirm="Hapus catatan ini? Poin siswa akan dikembalikan."><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $d['id'] ?>"><button class="btn sm danger">Hapus</button></form></td><?php endif; ?></tr>
<?php endforeach; if (!$data) echo '<tr><td colspan="6" class="empty">Belum ada catatan.</td></tr>'; ?></table></div>
<?php require 'views/footer.php'; ?>
