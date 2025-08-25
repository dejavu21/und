<?php
require_once __DIR__ . '/config.php';

function db() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $isNew = !file_exists(DB_PATH);
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if ($isNew) {
        $schema = file_get_contents(__DIR__ . '/schema.sql');
        $pdo->exec($schema);
        seed_sample($pdo);
    }
    return $pdo;
}

function seed_sample($pdo) {
    $guests = [
        ['Andi Saputra','628111111111'],
        ['Budi Santoso','628222222222'],
        ['Citra Lestari','628333333333'],
        ['Dini Rahma','628444444444'],
    ];
    $stmt = $pdo->prepare("INSERT INTO guests(name, phone, code) VALUES(?,?,?)");
    foreach ($guests as $g) {
        $code = generate_code();
        $stmt->execute([$g[0], $g[1], $code]);
    }
}

function generate_code($length = 6) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i=0; $i<$length; $i++) {
        $code .= $chars[random_int(0, strlen($chars)-1)];
    }
    return $code;
}

function find_guest_by_code_or_name($q) {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM guests WHERE code = ?");
    $stmt->execute([$q]);
    $g = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($g) return [$g];
    $stmt = $pdo->prepare("SELECT * FROM guests WHERE name LIKE ? ORDER BY name LIMIT 20");
    $stmt->execute(['%'.$q.'%']);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function save_visit($guest_id = null) {
    $pdo = db();
    $stmt = $pdo->prepare("INSERT INTO visits(guest_id, ip, user_agent) VALUES(?,?,?)");
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $stmt->execute([$guest_id, $ip, $ua]);
}

function update_rsvp($guest_id, $rsvp, $attendees, $message) {
    $pdo = db();
    $stmt = $pdo->prepare("UPDATE guests SET rsvp=?, attendees=?, message=?, updated_at=CURRENT_TIMESTAMP WHERE id=?");
    $stmt->execute([$rsvp, $attendees, $message, $guest_id]);
}

function csv_output($rows, $filename = 'export.csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    $out = fopen('php://output', 'w');
    if (!$rows) {
        fputcsv($out, ['id','name','phone','code','status','rsvp','attendees','message','created_at','updated_at']);
    } else {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}
