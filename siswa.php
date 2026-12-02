<?php
require 'config/db.php'; require_role(['admin', 'superadmin', 'wali']);
$isAdmin = is_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    $a = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'hapus') {
        $s = row('SELECT user_id FROM siswa WHERE id = ?', 'i', [$id]);
        db('DELETE FROM siswa WHERE id = ?', 'i', [$id]);
        if ($s && $s['user_id']) db('DELETE FROM users WHERE id = ?', 'i', [$s['user_id']]);
        flash('Data siswa dihapus.');
    } else {
        $nis = trim($_POST['nis'] ?? ''); $nama = trim($_POST['nama'] ?? ''); $kelas = (int)($_POST['kelas_id'] ?? 0);
        if ($nis === '' || $nama === '' || !$kelas) flash('Semua kolom wajib diisi.', 'err');
        elseif (row('SELECT id FROM siswa WHERE nis = ? AND id <> ?', 'si', [$nis, $id])) flash('NIS sudah terdaftar.', 'err');
        elseif ($id) {
            db('UPDATE siswa SET nis=?, nama=?, kelas_id=? WHERE id=?', 'ssii', [$nis, $nama, $kelas, $id]);
            db('UPDATE users u INNER JOIN siswa s ON s.user_id = u.id SET u.nama=?, u.username=? WHERE s.id=?', 'ssi', [$nama, $nis, $id]);
            flash('Data siswa diperbarui.');
        } elseif (row('SELECT id FROM users WHERE username = ?', 's', [$nis])) flash('NIS dipakai username lain.', 'err');
        else {
            db('INSERT INTO users (nama, username, password, role) VALUES (?,?,?,"siswa")', 'sss', [$nama, $nis, password_hash($nis, PASSWORD_DEFAULT)]);
            $uid = $conn->insert_id;
            db('INSERT INTO siswa (nis, nama, kelas_id, user_id) VALUES (?,?,?,?)', 'ssii', [$nis, $nama, $kelas, $uid]);
            flash('Siswa ditambahkan. Login: username = NIS, password = NIS.');
        }
    }
    header('Location: siswa.php'); exit;
}

$q = trim($_GET['q'] ?? ''); $like = '%' . $q . '%';
$page = max(1, (int)($_GET['p'] ?? 1)); $per = isset($_GET['ajax']) ? 50 : 10; $off = ($page - 1) * $per;
$from = ' FROM siswa s INNER JOIN kelas k ON k.id = s.kelas_id WHERE (s.nama LIKE ? OR s.nis LIKE ?)' . scope();
$total = (int)row('SELECT COUNT(*) c' . $from, 'ss', [$like, $like])['c'];
$data = rows('SELECT s.*, k.nama_kelas' . $from . " ORDER BY k.nama_kelas, s.nama LIMIT $per OFFSET $off", 'ss', [$like, $like]);

function baris($data, $isAdmin) {
    if (!$data) { echo '<tr><td colspan="6" class="empty">Siswa tidak ditemukan.</td></tr>'; return; }
    foreach ($data as $d) { [$lb, $cl] = status_poin($d['total_poin']); ?>
<tr><td><?= e($d['nis']) ?></td><td><?= e($d['nama']) ?></td><td><?= e($d['nama_kelas']) ?></td>
<td><b><?= $d['total_poin'] ?></b></td><td><span class="badge <?= $cl ?>"><?= $lb ?></span></td>
<?php if ($isAdmin): ?><td class="act">
  <button class="btn sm" data-modal="m-siswa" data-title="Ubah siswa" data-edit='<?= e(json_encode(['id' => $d['id'], 'nis' => $d['nis'], 'nama' => $d['nama'], 'kelas_id' => $d['kelas_id']])) ?>'>Ubah</button>
  <form method="post" data-confirm="Hapus siswa ini beserta seluruh riwayatnya?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $d['id'] ?>"><button class="btn sm danger">Hapus</button></form>
</td><?php endif; ?></tr>
<?php } }

if (isset($_GET['ajax'])) { baris($data, $isAdmin); exit; }
$title = 'Data Siswa';
$kelasList = rows('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas');
require 'views/header.php';
?>
<div class="bar">
  <input id="cari" class="search" placeholder="Cari nama atau NIS..." value="<?= e($q) ?>">
  <?php if ($isAdmin): ?><button class="btn" data-modal="m-siswa" data-title="Tambah siswa">Tambah siswa</button><?php endif; ?>
</div>
<div class="scroll"><table class="tbl"><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Poin</th><th>Status</th><?php if ($isAdmin) echo '<th></th>'; ?></tr>
<tbody id="isi"><?php baris($data, $isAdmin); ?></tbody></table></div>
<div class="pager" id="pager">
<?php for ($i = 1; $i <= max(1, ceil($total / $per)); $i++): ?>
  <a class="<?= $i === $page ? 'on' : '' ?>" href="?p=<?= $i ?>&q=<?= urlencode($q) ?>"><?= $i ?></a>
<?php endfor; ?></div>

<?php if ($isAdmin): ?>
<div class="modal" id="m-siswa"><div class="box">
  <h3 class="mt"></h3>
  <form method="post" class="js-validate" novalidate>
    <?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="aksi" value="simpan">
    <label>NIS<input name="nis" data-label="NIS" required></label>
    <label>Nama lengkap<input name="nama" data-label="Nama lengkap" required></label>
    <label>Kelas<select name="kelas_id" data-label="Kelas" required><option value="">Pilih kelas</option>
      <?php foreach ($kelasList as $k) echo '<option value="' . $k['id'] . '">' . e($k['nama_kelas']) . '</option>'; ?></select></label>
    <div class="row-end"><button type="button" class="btn ghost close">Batal</button><button class="btn">Simpan</button></div>
  </form>
</div></div>
<?php endif; require 'views/footer.php'; ?>
