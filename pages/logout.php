<?php
// Proses logout admin dan penghapusan session.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

logout_user();
flash_set('info', 'Anda telah logout.');
redirect('pages/login.php');
