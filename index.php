<?php
require_once __DIR__ . '/db.php';

// tangkap query ?q=CODE atau ?q=Nama
$q = $_GET['q'] ?? '';
$guests = [];
$guest = null;
if ($q) {
    $guests = find_guest_by_code_or_name(trim($q));
    if (count($guests) === 1) {
        $guest = $guests[0];
        save_visit($guest['id']);
    }
} else {
    save_visit(null);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $guest) {
    $rsvp = $_POST['rsvp'] ?? '';
    $attendees = (int)($_POST['attendees'] ?? 1);
    $message = $_POST['message'] ?? '';
    update_rsvp($guest['id'], $rsvp, $attendees, $message);
    header("Location: ?q=" . urlencode($q) . "&saved=1");
    exit;
}

$saved = isset($_GET['saved']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= EVENT_TITLE ?></title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container">

  <div class="card center">
    <img src="assets/sample-cover.jpg" class="cover" alt="cover">
    <h1><?= EVENT_TITLE ?></h1>
    <p>Oleh <strong><?= HOST_NAMES ?></strong></p>
    <p><span class="badge"><?= date('l, d F Y H:i', strtotime(EVENT_DATE)) ?></span></p>
    <p><a href="<?= GOOGLE_MAPS_LINK ?>" target="_blank"><?= EVENT_LOCATION ?></a></p>
  </div>

  <div class="card">
    <h2>Cari Undangan Anda</h2>
    <form method="get" class="grid">
      <input type="text" name="q" placeholder="Masukkan kode atau nama" value="<?= htmlspecialchars($q) ?>">
      <button type="submit">Cari</button>
    </form>
    <?php if($q && !$guest && !$guests): ?>
      <p class="alert">Tidak ditemukan undangan untuk: <?= htmlspecialchars($q) ?></p>
    <?php endif; ?>
    <?php if(count($guests) > 1): ?>
      <p>Pilih undangan anda:</p>
      <ul>
        <?php foreach($guests as $g): ?>
          <li><a href="?q=<?= urlencode($g['code']) ?>"><?= htmlspecialchars($g['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <?php if($guest): ?>
  <div class="card">
    <h2>Halo, <?= htmlspecialchars($guest['name']) ?>!</h2>
    <p>Kode undangan: <strong><?= $guest['code'] ?></strong></p>

    <?php if($saved): ?>
      <p class="success">Terima kasih, konfirmasi RSVP Anda sudah tersimpan 🙏</p>
    <?php endif; ?>

    <form method="post" class="grid">
      <label>
        Kehadiran:
        <select name="rsvp" required>
          <option value="">-- Pilih --</option>
          <option value="Hadir" <?= $guest['rsvp']==='Hadir'?'selected':'' ?>>Hadir</option>
          <option value="Tidak Hadir" <?= $guest['rsvp']==='Tidak Hadir'?'selected':'' ?>>Tidak Hadir</option>
        </select>
      </label>
      <label>
        Jumlah yang hadir:
        <input type="number" name="attendees" value="<?= $guest['attendees'] ?: 1 ?>" min="1" max="10">
      </label>
      <label>
        Pesan/Ucapan:
        <textarea name="message" rows="3"><?= htmlspecialchars($guest['message'] ?? '') ?></textarea>
      </label>
      <button type="submit">Simpan RSVP</button>
    </form>
  </div>
  <?php endif; ?>

  <?php if(SHOW_PUBLIC_WISHES): 
    $pdo = db();
    $rows = $pdo->query("SELECT name,message,rsvp FROM guests WHERE message IS NOT NULL AND message<>'' ORDER BY updated_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
  ?>
  <div class="card">
    <h2>Ucapan & Doa</h2>
    <?php if(!$rows): ?>
      <p class="muted">Belum ada ucapan...</p>
    <?php else: ?>
      <ul>
      <?php foreach($rows as $r): ?>
        <li><strong><?= htmlspecialchars($r['name']) ?></strong>: <?= nl2br(htmlspecialchars($r['message'])) ?></li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="footer">
    <p>Hubungi kami di WhatsApp: <a href="https://wa.me/<?= WHATSAPP_CONTACT ?>" target="_blank"><?= WHATSAPP_CONTACT ?></a></p>
  </div>

</div>
</body>
</html>
