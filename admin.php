<?php
require_once __DIR__ . '/db.php';

$pdo = db();
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null;

// ===== Tambah Tamu =====
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);
    $name = trim($_POST['name']);
    if ($code && $name) {
        $stmt = $pdo->prepare("INSERT INTO guests (code, name) VALUES (?, ?)");
        $stmt->execute([$code, $name]);
    }
    header("Location: admin.php");
    exit;
}

// ===== Edit Tamu =====
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    $code = trim($_POST['code']);
    $name = trim($_POST['name']);
    if ($code && $name) {
        $stmt = $pdo->prepare("UPDATE guests SET code=?, name=? WHERE id=?");
        $stmt->execute([$code, $name, $id]);
    }
    header("Location: admin.php");
    exit;
}

// ===== Hapus Tamu =====
if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare("DELETE FROM guests WHERE id=?");
    $stmt->execute([$id]);
    header("Location: admin.php");
    exit;
}

// ===== Ekspor CSV =====
if ($action === 'export') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="guests.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Kode','Nama','RSVP','Jumlah','Pesan','Terakhir Update']);
    $stmt = $pdo->query("SELECT id, code, name, rsvp, attendees, message, updated_at FROM guests ORDER BY id");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// ===== Ambil Data untuk Edit =====
$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM guests WHERE id=?");
    $stmt->execute([$id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ===== Pencarian =====
$search = $_GET['search'] ?? '';
$where = '';
$params = [];
if ($search) {
    $where = "WHERE code LIKE ? OR name LIKE ?";
    $params = ['%'.$search.'%', '%'.$search.'%'];
}

// ===== Paginasi =====
$perPage = 10; // jumlah tamu per halaman
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;

// Hitung total data untuk paginasi
$sqlCount = "SELECT COUNT(*) FROM guests $where";
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);
$totalData = $stmtCount->fetchColumn();
$totalPages = ceil($totalData / $perPage);

// Ambil data dengan LIMIT
$sqlData = "SELECT * FROM guests $where ORDER BY id DESC LIMIT $perPage OFFSET $offset";
$stmtData = $pdo->prepare($sqlData);
$stmtData->execute($params);
$guests = $stmtData->fetchAll(PDO::FETCH_ASSOC);

// ===== Statistik =====
$total = $pdo->query("SELECT COUNT(*) FROM guests")->fetchColumn();
$total_hadir = $pdo->query("SELECT COUNT(*) FROM guests WHERE rsvp='Hadir'")->fetchColumn();
$total_tidak = $pdo->query("SELECT COUNT(*) FROM guests WHERE rsvp='Tidak Hadir'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Panel Admin - <?= EVENT_TITLE ?></title>
  <link rel="stylesheet" href="styles.css">
  <style>
    table { width:100%; border-collapse: collapse; margin-top:1em; }
    th,td { border:1px solid #ccc; padding:6px; font-size:14px; text-align:left; }
    th { background:#eee; }
    .stats { display:flex; gap:1em; margin:1em 0; }
    .stats div { padding:0.5em 1em; border-radius:6px; background:#f0f0f0; }
    form { margin:1em 0; }
    form input { padding:6px; margin:4px 0; width:200px; }
    form button { padding:6px 12px; }
    .btn-delete { color:red; cursor:pointer; }
    .search-box { margin:1em 0; }
    .pagination { margin:1em 0; }
    .pagination a { padding:6px 10px; margin:0 2px; border:1px solid #ccc; text-decoration:none; }
    .pagination a.active { background:#333; color:#fff; }
    .pagination a:hover { background:#eee; }
  </style>
  <script>
    function confirmDelete(id) {
      if (confirm("Yakin ingin menghapus tamu ini?")) {
        window.location = "admin.php?action=delete&id=" + id;
      }
    }
  </script>
</head>
<body>
<div class="container">
  <div class="card">
    <h1>Panel Admin</h1>
    <p>Undangan: <strong><?= EVENT_TITLE ?></strong></p>

    <div class="stats">
      <div>Total Tamu: <?= $total ?></div>
      <div>Hadir: <?= $total_hadir ?></div>
      <div>Tidak Hadir: <?= $total_tidak ?></div>
    </div>

    <p><a href="?action=export" class="button">Ekspor CSV</a></p>

    <!-- Form Tambah/Edit -->
    <h2><?= $editData ? "Edit Tamu" : "Tambah Tamu" ?></h2>
    <form method="post" action="admin.php?action=<?= $editData ? "edit&id=".$editData['id'] : "add" ?>">
      <label>Kode Undangan:</label><br>
      <input type="text" name="code" value="<?= htmlspecialchars($editData['code'] ?? '') ?>" required><br>
      <label>Nama Tamu:</label><br>
      <input type="text" name="name" value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required><br>
      <button type="submit"><?= $editData ? "Simpan Perubahan" : "Tambah" ?></button>
      <?php if ($editData): ?>
        <a href="admin.php">Batal</a>
      <?php endif; ?>
    </form>

    <!-- Form Cari -->
    <div class="search-box">
      <form method="get" action="admin.php">
        <input type="text" name="search" placeholder="Cari nama/kode..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Cari</button>
        <?php if ($search): ?>
          <a href="admin.php">Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <!-- Tabel Tamu -->
    <table>
      <tr>
        <th>ID</th>
        <th>Kode</th>
        <th>Nama</th>
        <th>RSVP</th>
        <th>Jumlah</th>
        <th>Pesan</th>
        <th>Update</th>
        <th>Aksi</th>
      </tr>
      <?php foreach($guests as $g): ?>
      <tr>
        <td><?= $g['id'] ?></td>
        <td><?= htmlspecialchars($g['code']) ?></td>
        <td><?= htmlspecialchars($g['name']) ?></td>
        <td><?= htmlspecialchars($g['rsvp'] ?? '-') ?></td>
        <td><?= $g['attendees'] ?: '-' ?></td>
        <td><?= nl2br(htmlspecialchars($g['message'] ?? '')) ?></td>
        <td><?= $g['updated_at'] ?></td>
        <td>
          <a href="admin.php?action=edit&id=<?= $g['id'] ?>">Edit</a> | 
          <span class="btn-delete" onclick="confirmDelete(<?= $g['id'] ?>)">Hapus</span>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($guests)): ?>
      <tr><td colspan="8">Tidak ada tamu ditemukan.</td></tr>
      <?php endif; ?>
    </table>

    <!-- Paginasi -->
    <div class="pagination">
      <?php if ($totalPages > 1): ?>
        <?php for ($i=1; $i <= $totalPages; $i++): ?>
          <a href="admin.php?page=<?= $i ?><?= $search ? '&search='.urlencode($search) : '' ?>" class="<?= $i==$page ? 'active' : '' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>
      <?php endif; ?>
    </div>

  </div>
</div>
</body>
</html>
