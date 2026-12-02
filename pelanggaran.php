<?php
require 'config/app.php'; auth();
$u = $_SESSION['u']; $role = $u['role'];
$canAdd = in_array($role, ['superadmin', 'guru_bk', 'wali_kelas']); $canDel = in_array($role, ['superadmin', 'guru_bk']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $pdo->beginTransaction();
        if ($_POST['act'] === 'add' && $canAdd) {
            $j = $pdo->prepare('SELECT * FROM jenis WHERE id=?'); $j->execute([(int)$_POST['id_jenis']]); $j = $j->fetch();
            if (!$j || !(int)$_POST['id_siswa'] || !strtotime($_POST['tanggal'] ?? '')) throw new Exception('Lengkapi data siswa, jenis, dan tanggal.');
            $poin = $j['kategori'] === 'Pelanggaran' ? -$j['poin'] : $j['poin'];
            $pdo->prepare('INSERT INTO catatan (id_siswa,id_jenis,tanggal,keterangan,poin,id_pencatat) VALUES (?,?,?,?,?,?)')
                ->execute([(int)$_POST['id_siswa'], $j['id'], $_POST['tanggal'], trim($_POST['keterangan']) ?: null, $poin, $u['id']]);
            $pdo->prepare('UPDATE siswa SET poin=poin+? WHERE id=?')->execute([$poin, (int)$_POST['id_siswa']]);
            flash('Catatan tersimpan. Poin siswa diperbarui otomatis (' . ($poin > 0 ? '+' : '') . $poin . ').');
        } elseif ($_POST['act'] === 'del' && $canDel) {
            $c = $pdo->prepare('SELECT * FROM catatan WHERE id=?'); $c->execute([(int)$_POST['id']]); $c = $c->fetch();
            if ($c) {
                $pdo->prepare('UPDATE siswa SET poin=poin-? WHERE id=?')->execute([$c['poin'], $c['id_siswa']]);
                $pdo->prepare('DELETE FROM catatan WHERE id=?')->execute([$c['id']]);
                flash('Catatan dihapus dan poin dikembalikan.');
            }
        }
        $pdo->commit();
    } catch (Exception $ex) { $pdo->rollBack(); flash($ex->getMessage(), 'err'); }
    header('Location: pelanggaran.php'); exit;
}

$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$w = ['1=1']; $a = [];
if ($role === 'siswa') { $w[] = 'c.id_siswa=?'; $a[] = (int)$u['id_siswa']; }
if ($dari) { $w[] = 'c.tanggal>=?'; $a[] = $dari; }
if ($sampai) { $w[] = 'c.tanggal<=?'; $a[] = $sampai; }
$st = $pdo->prepare('SELECT c.*,s.nama AS siswa,k.nama_kelas,j.nama AS jenis,us.nama AS pencatat FROM catatan c
  JOIN siswa s ON s.id=c.id_siswa JOIN kelas k ON k.id=s.id_kelas JOIN jenis j ON j.id=c.id_jenis LEFT JOIN users us ON us.id=c.id_pencatat
  WHERE ' . implode(' AND ', $w) . ' ORDER BY c.tanggal DESC,c.id DESC LIMIT 100');
$st->execute($a); $rows = $st->fetchAll();
if ($canAdd) {
    $siswa = $pdo->query("SELECT s.id,CONCAT(s.nama,' (',k.nama_kelas,')') n FROM siswa s JOIN kelas k ON k.id=s.id_kelas ORDER BY s.nama")->fetchAll(PDO::FETCH_KEY_PAIR);
    $jenis = $pdo->query('SELECT * FROM jenis ORDER BY kategori,nama')->fetchAll();
}
$title = 'Catatan Poin'; include 'views/header.php';
?>
<div class="bar">
  <form method="get" class="inline"><input type="date" name="dari" value="<?= e($dari) ?>"><span>s/d</span><input type="date" name="sampai" value="<?= e($sampai) ?>"><button class="btn ghost">Filter</button></form>
  <?php if ($canAdd): ?><button class="btn" data-open="m-form">+ Catat Poin</button><?php endif; ?>
</div>
<div class="card scroll"><table><thead><tr><th>Tanggal</th><th>Siswa</th><th>Kejadian</th><th>Poin</th><th>Keterangan</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= tgl($r['tanggal']) ?></td><td><?= e($r['siswa']) ?><small class="muted"><?= e($r['nama_kelas']) ?></small></td><td><?= e($r['jenis']) ?></td>
  <td><span class="badge <?= $r['poin'] < 0 ? 'err' : 'ok' ?>"><?= ($r['poin'] > 0 ? '+' : '') . $r['poin'] ?></span></td><td><?= e($r['keterangan'] ?? '-') ?></td>
  <td class="act"><?php if ($canDel): ?><form method="post" data-confirm="Hapus catatan ini? Poin siswa akan dikembalikan."><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm danger">Hapus</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty">Tidak ada catatan pada periode ini.</td></tr><?php endif; ?></tbody></table></div>
<?php if ($canAdd): ?>
<div class="modal" id="m-form"><form method="post" class="box v" novalidate>
  <h2>Catat Pelanggaran / Prestasi</h2><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act" value="add">
  <label>Siswa<select name="id_siswa" required><option value="">- Pilih siswa -</option><?php foreach ($siswa as $i => $n): ?><option value="<?= $i ?>"><?= e($n) ?></option><?php endforeach; ?></select></label>
  <label>Jenis<select name="id_jenis" id="jenis" required><option value="">- Pilih jenis -</option><?php foreach ($jenis as $j): ?><option value="<?= $j['id'] ?>" data-poin="<?= $j['kategori'] === 'Pelanggaran' ? -$j['poin'] : $j['poin'] ?>"><?= e($j['kategori'] . ': ' . $j['nama']) ?></option><?php endforeach; ?></select></label>
  <p class="muted" id="prev">Perubahan poin: -</p>
  <label>Tanggal<input type="date" name="tanggal" required value="<?= date('Y-m-d') ?>"></label>
  <label>Keterangan<textarea name="keterangan" rows="2"></textarea></label>
  <div class="row"><button type="button" class="btn ghost" data-close>Batal</button><button class="btn">Simpan</button></div>
</form></div><?php endif; include 'views/footer.php'; ?>
