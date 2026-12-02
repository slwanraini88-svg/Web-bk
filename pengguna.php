<?php
require 'config/db.php'; require_role(['superadmin']);
$me = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $t = $id ? row('SELECT * FROM users WHERE id = ?', 'i', [$id]) : null;
    if ($a === 'tambah') {
        $nama = trim($_POST['nama'] ?? ''); $un = trim($_POST['username'] ?? ''); $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
        if ($nama === '' || $un === '' || !in_array($role, ['superadmin', 'admin', 'wali']) || strlen($pw) < 6) flash('Data tidak valid (password minimal 6 karakter).', 'err');
        elseif (row('SELECT id FROM users WHERE username = ?', 's', [$un])) flash('Username sudah dipakai.', 'err');
        else { db('INSERT INTO users (nama, username, password, role) VALUES (?,?,?,?)', 'ssss', [$nama, $un, password_hash($pw, PASSWORD_DEFAULT), $role]); flash('Akun ditambahkan.'); }
    } elseif (!$t) flash('Akun tidak ditemukan.', 'err');
    elseif ($id === $me) flash('Akun Anda sendiri tidak bisa diubah dari halaman ini.', 'err');
    elseif ($a === 'setuju' || $a === 'aktif') { db("UPDATE users SET status = 'aktif' WHERE id = ?", 'i', [$id]); flash('Akun ' . $t['username'] . ' diaktifkan.'); }
    elseif ($a === 'nonaktif') { db("UPDATE users SET status = 'nonaktif' WHERE id = ?", 'i', [$id]); flash('Akun ' . $t['username'] . ' dinonaktifkan.'); }
    elseif ($a === 'reset') { db('UPDATE users SET password = ? WHERE id = ?', 'si', [password_hash($t['username'], PASSWORD_DEFAULT), $id]); flash('Password ' . $t['username'] . ' direset menjadi sama dengan username.'); }
    elseif ($a === 'hapus') {
        if ($t['role'] === 'siswa') db('DELETE FROM siswa WHERE user_id = ?', 'i', [$id]);
        db('DELETE FROM users WHERE id = ?', 'i', [$id]); flash('Akun dihapus.');
    }
    header('Location: pengguna.php'); exit;
}

$title = 'Kelola Pengguna';
$data = rows("SELECT u.*, k.nama_kelas FROM users u LEFT JOIN siswa s ON s.user_id = u.id LEFT JOIN kelas k ON k.id = s.kelas_id ORDER BY (u.status = 'menunggu') DESC, FIELD(u.role,'superadmin','admin','wali','siswa'), u.nama");
$roleLb = ['superadmin' => 'Superadmin', 'admin' => 'Guru BK', 'wali' => 'Wali Kelas', 'siswa' => 'Siswa'];
$stCls = ['aktif' => 'ok', 'menunggu' => 'warn', 'nonaktif' => 'bad'];
function tombol($aksi, $id, $teks, $cls = '', $konfirm = '') {
    return '<form method="post"' . ($konfirm ? ' data-confirm="' . e($konfirm) . '"' : '') . '>' . csrf_field()
        . '<input type="hidden" name="aksi" value="' . $aksi . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button class="btn sm ' . $cls . '">' . $teks . '</button></form> ';
}
require 'views/header.php';
?>
<div class="bar"><span class="sub-note">Setujui pendaftaran baru, atur status akun, dan reset password.</span>
  <button class="btn" data-modal="m-user" data-title="Tambah akun">Tambah akun</button></div>
<div class="scroll"><table class="tbl"><tr><th>Nama</th><th>Username / NIS</th><th>Role</th><th>Status</th><th></th></tr>
<?php foreach ($data as $d): ?>
<tr><td><?= e($d['nama']) ?><?php if ($d['nama_kelas']) echo '<small>' . e($d['nama_kelas']) . '</small>'; ?></td>
<td><?= e($d['username']) ?></td><td><?= $roleLb[$d['role']] ?></td>
<td><span class="badge <?= $stCls[$d['status']] ?>"><?= $d['status'] ?></span></td>
<td class="act"><?php if ((int)$d['id'] !== $me) {
    if ($d['status'] === 'menunggu') { echo tombol('setuju', $d['id'], 'Setujui'), tombol('hapus', $d['id'], 'Tolak', 'danger', 'Tolak dan hapus pendaftaran ini?'); }
    else {
        echo $d['status'] === 'aktif' ? tombol('nonaktif', $d['id'], 'Nonaktifkan', '', 'Nonaktifkan akun ini?') : tombol('aktif', $d['id'], 'Aktifkan');
        echo tombol('reset', $d['id'], 'Reset password', '', 'Reset password menjadi sama dengan username?'), tombol('hapus', $d['id'], 'Hapus', 'danger', 'Hapus akun ini permanen?');
    }
} else echo '<small>Akun Anda</small>'; ?></td></tr>
<?php endforeach; ?></table></div>

<div class="modal" id="m-user"><div class="box"><h3 class="mt"></h3>
  <form method="post" class="js-validate" novalidate><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <label>Nama lengkap<input name="nama" data-label="Nama lengkap" required></label>
    <label>Username<input name="username" data-label="Username" required></label>
    <label>Role<select name="role" data-label="Role" required><option value="admin">Guru BK</option><option value="wali">Wali Kelas</option><option value="superadmin">Superadmin</option></select></label>
    <label>Password awal<input type="password" name="password" data-label="Password awal" required autocomplete="new-password"></label>
    <div class="row-end"><button type="button" class="btn ghost close">Batal</button><button class="btn">Simpan</button></div>
  </form></div></div>
<?php require 'views/footer.php'; ?>
