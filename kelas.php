<?php
require 'config/db.php'; require_role(['admin', 'superadmin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'hapus') {
        if (row('SELECT id FROM siswa WHERE kelas_id = ?', 'i', [$id])) flash('Kelas masih memiliki siswa, tidak bisa dihapus.', 'err');
        else { db('DELETE FROM kelas WHERE id = ?', 'i', [$id]); flash('Kelas dihapus.'); }
    } else {
        $n = trim($_POST['nama_kelas'] ?? ''); $w = ((int)($_POST['wali_id'] ?? 0)) ?: null;
        if ($n === '') flash('Nama kelas wajib diisi.', 'err');
        elseif ($id) { db('UPDATE kelas SET nama_kelas=?, wali_id=? WHERE id=?', 'sii', [$n, $w, $id]); flash('Kelas diperbarui.'); }
        else { db('INSERT INTO kelas (nama_kelas, wali_id) VALUES (?,?)', 'si', [$n, $w]); flash('Kelas ditambahkan.'); }
    }
    header('Location: kelas.php'); exit;
}
$title = 'Data Kelas';
$data = rows('SELECT k.*, u.nama wali, COUNT(s.id) jml FROM kelas k LEFT JOIN users u ON u.id = k.wali_id LEFT JOIN siswa s ON s.kelas_id = k.id GROUP BY k.id, k.nama_kelas, k.wali_id, u.nama ORDER BY k.nama_kelas');
$wali = rows("SELECT id, nama FROM users WHERE role = 'wali' ORDER BY nama");
require 'views/header.php';
?>
<div class="bar"><span></span><button class="btn" data-modal="m-kelas" data-title="Tambah kelas">Tambah kelas</button></div>
<table class="tbl"><tr><th>Kelas</th><th>Wali kelas</th><th>Jumlah siswa</th><th></th></tr>
<?php foreach ($data as $d): ?>
<tr><td><?= e($d['nama_kelas']) ?></td><td><?= e($d['wali'] ?? '-') ?></td><td><?= $d['jml'] ?></td><td class="act">
  <button class="btn sm" data-modal="m-kelas" data-title="Ubah kelas" data-edit='<?= e(json_encode(['id' => $d['id'], 'nama_kelas' => $d['nama_kelas'], 'wali_id' => $d['wali_id']])) ?>'>Ubah</button>
  <form method="post" data-confirm="Hapus kelas ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $d['id'] ?>"><button class="btn sm danger">Hapus</button></form>
</td></tr>
<?php endforeach; ?></table>
<div class="modal" id="m-kelas"><div class="box"><h3 class="mt"></h3>
  <form method="post" class="js-validate" novalidate><?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="aksi" value="simpan">
    <label>Nama kelas<input name="nama_kelas" data-label="Nama kelas" required></label>
    <label>Wali kelas<select name="wali_id"><option value="">Belum ditentukan</option>
      <?php foreach ($wali as $w) echo '<option value="' . $w['id'] . '">' . e($w['nama']) . '</option>'; ?></select></label>
    <div class="row-end"><button type="button" class="btn ghost close">Batal</button><button class="btn">Simpan</button></div>
  </form></div></div>
<?php require 'views/footer.php'; ?>
