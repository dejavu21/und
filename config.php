<?php
// === CONFIG APP ===

// Path database (akan dibuat otomatis jika belum ada)
define('DB_PATH', __DIR__ . '/data/undangan.sqlite');

// Password admin (ganti!)
define('ADMIN_PASSWORD', getenv('UNDANGAN_ADMIN_PASS') ?: 'admin123');

// === EVENT INFO (kustomisasi) ===
define('EVENT_TITLE', 'Undangan Spesial');
define('HOST_NAMES', 'Irfan & Partner'); // nama pengundang / mempelai
define('EVENT_DATE', '2025-09-20 10:00'); // YYYY-MM-DD HH:MM
define('EVENT_LOCATION', 'Gedung Serbaguna, Kota Contoh');
define('GOOGLE_MAPS_LINK', 'https://maps.google.com/?q=Gedung+Serbaguna+Kota+Contoh');
define('WHATSAPP_CONTACT', '628123456789'); // nomor admin untuk tanya jawab

// Tampilkan buku tamu publik?
define('SHOW_PUBLIC_WISHES', true);
