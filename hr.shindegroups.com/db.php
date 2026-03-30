<?php
// ============================================================
//  db.php  —  Backward-compatibility shim  (NEW FILE)
// ============================================================
//  BUG FIXED: dashboard.php does  require_once 'db.php'
//  but this file never existed on the server → Fatal:
//  "failed to open stream: No such file or directory"
//
//  This shim simply loads config.php so all DB credentials
//  stay in one place.
// ============================================================
require_once __DIR__ . '/config.php';
