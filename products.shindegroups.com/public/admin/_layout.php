<?php
/**
 * _layout.php  –  Admin layout helpers
 * Include via adminHeader() / adminFooter() calls.
 */

declare(strict_types=1);

function adminHeader(string $pageTitle, string $activeNav = ''): void
{
    $title = h($pageTitle) . ' | ' . h(APP_NAME);
    $name  = h($_SESSION['admin_name'] ?? 'Admin');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $title ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <span class="brand-icon"><i class="bi bi-qr-code-scan"></i></span>
    <span class="brand-text"><?= h(APP_NAME) ?></span>
  </div>
  <nav class="sidebar-nav">
    <a href="<?= APP_URL ?>/admin/" class="nav-item <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
      <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
    </a>
    <a href="<?= APP_URL ?>/admin/products.php" class="nav-item <?= $activeNav === 'products' ? 'active' : '' ?>">
      <i class="bi bi-box-seam"></i><span>Products</span>
    </a>
    <a href="<?= APP_URL ?>/admin/product-create.php" class="nav-item <?= $activeNav === 'new-product' ? 'active' : '' ?>">
      <i class="bi bi-plus-circle"></i><span>New Product</span>
    </a>
    <a href="<?= APP_URL ?>/admin/logs.php" class="nav-item <?= $activeNav === 'logs' ? 'active' : '' ?>">
      <i class="bi bi-journal-text"></i><span>Audit Logs</span>
    </a>
    <div class="nav-spacer"></div>
    <a href="<?= APP_URL ?>/admin/logout.php" class="nav-item nav-item-danger">
      <i class="bi bi-box-arrow-right"></i><span>Sign Out</span>
    </a>
  </nav>
</div>

<!-- Main -->
<div class="main-wrap">
  <header class="top-bar">
    <button class="sidebar-toggle" onclick="toggleSidebar()">
      <i class="bi bi-list"></i>
    </button>
    <h1 class="page-title"><?= h($pageTitle) ?></h1>
    <div class="top-bar-right">
      <span class="admin-badge"><i class="bi bi-person-circle"></i> <?= $name ?></span>
    </div>
  </header>
  <main class="page-content">
<?php
}

function adminFooter(): void
{
    ?>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('sidebar-open');
}
// Close sidebar on outside click (mobile)
document.addEventListener('click', function(e) {
  const sb = document.getElementById('sidebar');
  if (!sb.contains(e.target) && !e.target.closest('.sidebar-toggle')) {
    sb.classList.remove('sidebar-open');
  }
});
</script>
</body>
</html>
<?php
}

function flashSet(string $type, string $message): void
{
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function flashGet(): ?array
{
    startSession();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function flashHtml(): string
{
    $f = flashGet();
    if (!$f) return '';
    $cls = match ($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    return '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert">'
         . h($f['msg'])
         . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
