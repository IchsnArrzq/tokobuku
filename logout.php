<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
require_csrf();

logout_user();

session_start();
set_flash('info', 'Anda telah keluar dari sistem.');
redirect('login.php');
