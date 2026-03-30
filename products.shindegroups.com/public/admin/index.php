<?php
/**
 * Admin Dashboard
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once __DIR__ . '/_layout.php';

$user = requireAdmin();

// ── Stats ──────────────────────────────────────────────────────────────────
$stats = [
    'total_products'  => (int)dbScalar('SELECT COUNT(*) FROM products'),
    'active_products' => (int)dbScalar('SELECT COUNT(*) FROM products WHERE is_active=1'),
    'total_docs'      => (int)dbScalar('SELECT COUNT(*) FROM documents WHERE is_active=1'),
    'downloads_month' => (int)dbScalar(
        "SELECT COUNT(*) FROM audit_logs
         WHERE event_type IN ('doc_download','zip_download')
           AND created_at >= DATE_FORMAT(NOW(),'%Y-%m-01')"
    ),
    'total_clients'   => (int)dbScalar('SELECT COUNT(*) FROM clients'),
    'accesses_today'  => (int)dbScalar(
        "SELECT COUNT(*) FROM audit_logs
         WHERE event_type = 'client_access' AND DATE(created_at) = CURDATE()"
    ),
];

// Recent products
$recentProducts = dbAll(
    'SELECT p.*, c.name AS client_name
     FROM products p
     JOIN clients c ON c.id = p.client_id
     ORDER BY p.created_at DESC LIMIT 8'
);

// Recent activity
$recentLogs = dbAll(
    "SELECT al.*, p.product_name
     FROM audit_logs al
     LEFT JOIN products p ON p.id = al.product_id
     ORDER BY al.created_at DESC LIMIT 10"
);

adminHeader('Dashboard', 'dashboard');
echo flashHtml();
?>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon navy"><i class="bi bi-box-seam"></i></div>
    <div>
      <div class="stat-num"><?= $stats['total_products'] ?></div>
      <div class="stat-label">Total Products</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
    <div>
      <div class="stat-num"><?= $stats['active_products'] ?></div>
      <div class="stat-label">Active</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-file-earmark-text"></i></div>
    <div>
      <div class="stat-num"><?= $stats['total_docs'] ?></div>
      <div class="stat-label">Documents</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="bi bi-download"></i></div>
    <div>
      <div class="stat-num"><?= $stats['downloads_month'] ?></div>
      <div class="stat-label">Downloads (This Month)</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="bi bi-people"></i></div>
    <div>
      <div class="stat-num"><?= $stats['total_clients'] ?></div>
      <div class="stat-label">Clients</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="bi bi-eye"></i></div>
    <div>
      <div class="stat-num"><?= $stats['accesses_today'] ?></div>
      <div class="stat-label">Accesses Today</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Recent Products -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header-custom">
        <h5><i class="bi bi-box-seam me-2"></i>Recent Products</h5>
        <a href="<?= APP_URL ?>/admin/products.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <div class="table-wrap">
        <table class="custom-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Client</th>
              <th>Serial</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentProducts)): ?>
              <tr><td colspan="5" class="text-center py-4 text-muted-sm">No products yet.</td></tr>
            <?php else: foreach ($recentProducts as $p): ?>
              <tr>
                <td>
                  <div style="font-weight:600;font-size:13px"><?= h($p['product_name']) ?></div>
                  <div class="text-muted-sm"><?= h($p['model'] ?? '') ?></div>
                </td>
                <td><?= h($p['client_name']) ?></td>
                <td><span class="mono"><?= h($p['serial_number'] ?? '—') ?></span></td>
                <td>
                  <span class="badge-type <?= $p['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                    <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
                  </span>
                </td>
                <td>
                  <a href="<?= APP_URL ?>/admin/product-view.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="View">
                    <i class="bi bi-eye"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent Logs -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header-custom">
        <h5><i class="bi bi-journal-text me-2"></i>Recent Activity</h5>
        <a href="<?= APP_URL ?>/admin/logs.php" class="btn btn-outline btn-sm">All Logs</a>
      </div>
      <div style="padding:4px 0">
        <?php if (empty($recentLogs)): ?>
          <p class="text-muted-sm p-3">No activity yet.</p>
        <?php else: foreach ($recentLogs as $log):
            $icon = match($log['event_type']) {
                'admin_login'       => 'bi-person-check text-success',
                'admin_login_fail'  => 'bi-person-x text-danger',
                'product_created'   => 'bi-plus-circle text-primary',
                'doc_download','zip_download' => 'bi-download text-info',
                'client_access'     => 'bi-eye text-primary',
                'token_regenerated' => 'bi-arrow-repeat text-warning',
                default             => 'bi-dot text-muted',
            };
        ?>
          <div class="d-flex align-items-start gap-2 px-3 py-2" style="border-bottom:1px solid #f1f5f9">
            <i class="bi <?= $icon ?> mt-1" style="font-size:14px;flex-shrink:0"></i>
            <div style="flex:1;min-width:0">
              <div style="font-size:12.5px;font-weight:500"><?= h(str_replace('_',' ', $log['event_type'])) ?></div>
              <?php if ($log['product_name']): ?>
                <div class="text-muted-sm"><?= h($log['product_name']) ?></div>
              <?php endif; ?>
              <div class="text-muted-sm" style="font-size:11px"><?= h($log['ip_address'] ?? '') ?> · <?= h($log['created_at']) ?></div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php adminFooter(); ?>
