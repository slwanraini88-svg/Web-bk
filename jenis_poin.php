<?php
require 'config/db.php'; require_role(['admin', 'superadmin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'hapus') {
        if (row('SELECT id FROM catatan_poin WHERE jenis_id = ?', 'i', [$id])) flash('Jenis ini sudah dipakai pada catatan poin.', 'err');
        else { db('DELETE FROM jenis_poin WHERE id = ?', 'i', [$id]); flash('Data dihapus.'); }
    } else {
        $n = trim($_POST['nama'] ?? ''); $t = $_POST['tipe'] ?? ''; $p = (int)($_POST['poin'] ?? 0);
        if ($n === '' || !in_array($t, ['pelanggaran', 'prestasi']) || $p < 1 || $p > 100) flash('Data tidak valid (poin 1-100).', 'err');
        elseif ($id) { db('UPDATE jenis_poin SET nama=?, tipe=?, poin=? WHERE id=?', 'ssii', [$n, $t, $p, $id]); flash('Data diperbarui.'); }
        else { db('INSERT INTO jenis_poin (nama, tipe, poin) VALUES (?,?,?)', 'ssi', [$n, $t, $p]); flash('Data ditambahkan.'); }
    }
    header('Location: jenis_poin.php'); exit;
}
$title = 'Jenis Pelanggaran & Prestasi';
$data = rows('SELECT * FROM jenis_poin ORDER BY tipe, poin');
require 'views/header.php';
?>
<div class="bar"><span></span><button class="btn" data-modal="m-jp" data-title="Tambah jenis poin">Tambah data</button></div>
<table class="tbl"><tr><th>Nama</th><th>Tipe</th><th>Poin</th><th></th></tr>
<?php foreach ($data as $d): ?>
<tr><td><?= e($d['nama']) ?></td><td><span class="badge <?= $d['tipe'] === 'pelanggaran' ? 'bad' : 'ok' ?>"><?= $d['tipe'] ?></span></td><td><?= $d['poin'] ?></td><td class="act">
  <button class="btn sm" data-modal="m-jp" data-title="Ubah jenis poin" data-edit='<?= e(json_encode($d)) ?>'>Ubah</button>
  <form method="post" data-confirm="Hapus data ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $d['id'] ?>"><button class="btn sm danger">Hapus</button></form>
</td></tr>
<?php endforeach; ?></table>
<div class="modal" id="m-jp"><div class="box"><h3 class="mt"></h3>
  <form method="post" class="js-validate" novalidate><?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="aksi" value="simpan">
    <label>Nama<input name="nama" data-label="Nama" required></label>
    <label>Tipe<select name="tipe" data-label="Tipe" required><option value="pelanggaran">Pelanggaran (mengurangi poin)</option><option value="prestasi">Prestasi (menambah poin)</option></select></label>
    <label>Besar poin<input type="number" name="poin" min="1" max="100" data-label="Besar poin" required></label>
    <div class="row-end"><button type="button" class="btn ghost close">Batal</button><button class="btn">Simpan</button></div>
  </form></div></div>
<?php require 'views/footer.php'; ?>
