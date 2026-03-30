<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
adminLogout();
redirect(APP_URL . '/admin/login.php');
