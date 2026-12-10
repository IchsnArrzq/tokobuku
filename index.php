<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('modules/dashboard/index.php');
}

redirect('login.php');
