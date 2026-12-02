<?php
require 'config/app.php'; require 'config/entities.php';
$k = $_GET['e'] ?? 'siswa';
if (!isset($ENT[$k])) exit('Halaman tidak ditemukan.');
$E = $ENT[$k]; auth($E['roles']); $T = $E['table']; $F = $E['fields'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); $id = (int)($_POST['id'] ?? 0);
    try {
        if (($_POST['act'] ?? '') === 'del') {
            if ($k === 'users' && $id == $_SESSION['u']['id']) throw new Exception('Akun yang sedang dipakai tidak bisa dihapus.');
            $pdo->prepare("DELETE FROM $T WHERE id=?")->execute([$id]);
            flash('Data berhasil dihapus.');
        } else {
            $v = [];
            foreach ($F as $c => $d) {
                $x = trim($_POST[$c] ?? '');
                if ($d[1] === 'password') {
                    if ($x === '') { if ($id) continue; throw new Exception('Password wajib diisi.'); }
                    if (strlen($x) < 6) throw new Exception('Password minimal 6 karakter.');
                    $x = password_hash($x, PASSWORD_DEFAULT);
                } elseif ($x === '') {
                    if (empty($d[3])) throw new Exception($d[0] . ' wajib diisi.');
                    $x = null;
                }
                $v[$c] = $x;
            }
            if ($id) $pdo->prepare("UPDATE $T SET " . implode('=?,', array_keys($v)) . '=? WHERE id=?')->execute([...array_values($v), $id]);
            else $pdo->prepare("INSERT INTO $T (" . implode(',', array_keys($v)) . ') VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')')->execute(array_values($v));
            flash('Data berhasil disimpan.');
        }
    } catch (PDOException $ex) {
        flash($ex->getCode() == 23000 ? 'Data duplikat atau masih dipakai oleh data lain.' : 'Terjadi kesalahan database.', 'err');
    } catch (Exception $ex) { flash($ex->getMessage(), 'err'); }
    header("Location: master.php?e=$k"); exit;
}

$q = trim($_GET['q'] ?? ''); $p = max(1, (int)($_GET['p'] ?? 1)); $n = 10;
$w = ''; $a = [];
if ($q !== '') { $w = "WHERE CONCAT_WS(' '," . implode(',', array_keys($E['cols'])) . ') LIKE ?'; $a[] = "%$q%"; }
$tot = $pdo->prepare("SELECT COUNT(*) FROM ({$E['sql']}) t $w"); $tot->execute($a); $tot = (int)$tot->fetchColumn();
$pages = max(1, (int)ceil($tot / $n));
$st = $pdo->prepare("SELECT * FROM ({$E['sql']}) t $w ORDER BY {$E['order']} LIMIT $n OFFSET " . (($p - 1) * $n));
$st->execute($a); $rows = $st->fetchAll();
$opts = [];
foreach ($F as $c => $d) if ($d[1] === 'select') $opts[$c] = is_array($d[2]) ? $d[2] : $pdo->query($d[2])->fetchAll(PDO::FETCH_KEY_PAIR);

$title = $E['title']; include 'views/header.php';
?>
<div class="bar">
  <form method="get"><input type="hidden" name="e" value="<?= e($k) ?>"><input id="q" name="q" value="<?= e($q) ?>" placeholder="Cari data..."></form>
  <button class="btn" data-open="m-form" data-new>+ Tambah</button>
</div>
<div class="card scroll"><table id="tbl">
  <thead><tr><?php foreach ($E['cols'] as $l): ?><th><?= $l ?></th><?php endforeach; ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $j = $r; unset($j['password']); ?>
    <tr data-row="<?= e(json_encode($j)) ?>">
      <?php foreach ($E['cols'] as $c => $l): ?><td><?= e($r[$c] ?? '-') ?></td><?php endforeach; ?>
      <td class="act">
        <button class="btn sm ghost edit" data-open="m-form">Ubah</button>
        <form method="post" data-confirm="Hapus data ini?"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn sm danger">Hapus</button></form>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="<?= count($E['cols']) + 1 ?>" class="empty">Belum ada data. Klik "Tambah" untuk memulai.</td></tr><?php endif; ?>
  </tbody></table></div>
<div class="pager"><span><?= $tot ?> data</span>
  <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i == $p ? 'on' : '' ?>" href="?e=<?= $k ?>&q=<?= urlencode($q) ?>&p=<?= $i ?>"><?= $i ?></a><?php endfor; ?></div>

<div class="modal" id="m-form"><form method="post" class="box v" novalidate>
  <h2 id="m-title">Tambah Data</h2>
  <input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="">
  <?php foreach ($F as $c => $d): $req = empty($d[3]) && $d[1] !== 'password'; ?>
    <label><?= $d[0] ?>
    <?php if ($d[1] === 'select'): ?>
      <select name="<?= $c ?>" <?= $req ? 'required' : '' ?>><option value="">- Pilih -</option>
        <?php foreach ($opts[$c] as $val => $lab): ?><option value="<?= e($val) ?>"><?= e($lab) ?></option><?php endforeach; ?></select>
    <?php else: ?><input type="<?= $d[1] ?>" name="<?= $c ?>" <?= $req ? 'required' : '' ?> autocomplete="off"><?php endif; ?></label>
  <?php endforeach; ?>
  <div class="row"><button type="button" class="btn ghost" data-close>Batal</button><button class="btn">Simpan</button></div>
</form></div>
<?php include 'views/footer.php'; ?>
