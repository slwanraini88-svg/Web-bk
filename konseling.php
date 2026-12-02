<?php
require 'config/app.php'; auth();
$u = $_SESSION['u']; $role = $u['role']; $isBK = in_array($role, ['superadmin', 'guru_bk']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if ($_POST['act'] === 'ajukan' && $role === 'siswa' && $u['id_siswa']) {
        $tgl = $_POST['tanggal'] ?? ''; $top = trim($_POST['topik'] ?? '');
        if (!$top || !strtotime($tgl) || $tgl < date('Y-m-d')) flash('Isi topik dan pilih tanggal mulai hari ini.', 'err');
        else { $pdo->prepare('INSERT INTO konseling (id_siswa,tanggal,topik) VALUES (?,?,?)')->execute([$u['id_siswa'], $tgl, $top]); flash('Pengajuan konseling terkirim. Tunggu persetujuan Guru BK.'); }
    } elseif ($_POST['act'] === 'proses' && $isBK && in_array($_POST['status'], ['Disetujui', 'Ditolak'])) {
        $pdo->prepare('UPDATE konseling SET status=?,catatan_bk=? WHERE id=?')->execute([$_POST['status'], trim($_POST['catatan_bk']) ?: null, (int)$_POST['id']]);
        flash('Status konseling diperbarui.');
    }
    header('Location: konseling.php'); exit;
}
$sql = 'SELECT ko.*,s.nama,k.nama_kelas FROM konseling ko JOIN siswa s ON s.id=ko.id_siswa JOIN kelas k ON k.id=s.id_kelas';
if ($role === 'siswa') { $st = $pdo->prepare("$sql WHERE ko.id_siswa=? ORDER BY ko.tanggal DESC"); $st->execute([(int)$u['id_siswa']]); }
else $st = $pdo->query("$sql ORDER BY FIELD(ko.status,'Menunggu','Disetujui','Ditolak'),ko.tanggal");
$rows = $st->fetchAll(); $title = 'Konseling'; include 'views/header.php';
?>
<?php if ($role === 'siswa'): ?><div class="bar"><span class="muted">Ajukan jadwal konseling dengan Guru BK.</span><button class="btn" data-open="m-form">+ Ajukan Konseling</button></div><?php endif; ?>
<div class="card scroll"><table><thead><tr><th>Tanggal</th><?php if ($role !== 'siswa'): ?><th>Siswa</th><?php endif; ?><th>Topik</th><th>Status</th><th>Catatan BK</th><?php if ($isBK): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= tgl($r['tanggal']) ?></td><?php if ($role !== 'siswa'): ?><td><?= e($r['nama']) ?><small class="muted"><?= e($r['nama_kelas']) ?></small></td><?php endif; ?>
  <td><?= e($r['topik']) ?></td><td><span class="badge <?= ['Menunggu' => 'warn', 'Disetujui' => 'ok', 'Ditolak' => 'err'][$r['status']] ?>"><?= $r['status'] ?></span></td><td><?= e($r['catatan_bk'] ?? '-') ?></td>
  <?php if ($isBK): ?><td class="act"><?php if ($r['status'] === 'Menunggu'): ?><form method="post" class="inline"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act" value="proses"><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <input name="catatan_bk" placeholder="Catatan (opsional)"><button name="status" value="Disetujui" class="btn sm">Setujui</button><button name="status" value="Ditolak" class="btn sm danger">Tolak</button></form><?php endif; ?></td><?php endif; ?></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada pengajuan konseling.</td></tr><?php endif; ?></tbody></table></div>
<?php if ($role === 'siswa'): ?><div class="modal" id="m-form"><form method="post" class="box v" novalidate>
  <h2>Ajukan Konseling</h2><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act" value="ajukan">
  <label>Tanggal yang diinginkan<input type="date" name="tanggal" required min="<?= date('Y-m-d') ?>"></label>
  <label>Topik / keperluan<textarea name="topik" rows="3" required></textarea></label>
  <div class="row"><button type="button" class="btn ghost" data-close>Batal</button><button class="btn">Kirim</button></div>
</form></div><?php endif; include 'views/footer.php'; ?>
