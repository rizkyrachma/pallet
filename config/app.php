<?php
// Konfigurasi aplikasi: BASE_URL, batas umur palet, dan zona waktu.

define('BASE_URL', '/pallet');         // ubah sesuai nama folder di www atau htdocs
define('UMUR_BATAS_HARI', 30);         // BR-11: batas umur palet perlu tindak lanjut
date_default_timezone_set('Asia/Jakarta');
