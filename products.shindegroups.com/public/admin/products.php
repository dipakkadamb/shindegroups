<?php
/**
 * Products List
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once __DIR__ . '/_layout.php';

$user = requireAdmin();

$search   = get('q');
$statusF  = get('status');
$page     = max(1, (int)get('page', '1'));
$perPage  = 20;
$offset   = ($page - 1) * $perPage;

$where  = 'WHERE 1=1';
$params = [];

if ($search !== '') {
    $where  .= ' AND (p.product_name LIKE ? OR p.serial_number LIKE ? OR p.order_id LIKE ? OR c.name LIKE ?)';
    $like    = '%' . $search . '%';
    $params  = array_merge($params, [$like, $like, $like, $like]);
}
if ($statusF === 'active')   { $where .= ' AND p.is_active = 1'; }
if ($statusF === 'inactive') { $where .= ' AND p.is_active = 0'; }

$total    = (int)dbScalar(
    "SELECT COUNT(*) FROM products p JOIN clients c ON c.id=p.client_id $where",
    $params
);
$products = dbAll(
    "SELECT p.*, c.name AS client_name,
            (SELECT COUNT(*) FROM documents d WHERE d.product_id=p.id AND d.is_active=1) AS doc_count
     FROM products p
     JOIN clients c ON c.id = p.client_id
     $where
     ORDER BY p.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);
$totalPages = max(1, (int)ceil($total / $perPage));

adminHeader('Products', 'products');
echo flashHtml();

function paginateUrl(int $p): string {
    $q = http_build_query(array_filter([
        'q'      => get('q'),
        'status' => get('status'),
        'page'   => $p > 1 ? $p : null,
    ]));
    return APP_URL . '/admin/products.php' . ($q ? "?$q" : '');
}
?>

<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
  <div>
    <span style="font-size:13px;color:var(--muted)"><?= $total ?> product<?= $total !== 1 ? 's' : '' ?> found</span>
  </div>
  <a href="<?= APP_URL ?>/admin/product-create.php" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i> New Product
  </a>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div style="padding:16px 20px">
    <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
      <div style="flex:1;min-width:180px">
        <label class="form-label">Search</label>
        <input type="text" name="q" class="form-control" placeholder="Name, serial, order, client…"
               value="<?= h($search) ?>">
      </div>
      <div style="width:140px">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All</option>
          <option value="active"   <?= $statusF === 'active'   ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $statusF === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>
      <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= APP_URL ?>/admin/products.php" class="btn btn-outline ms-1">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="custom-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Model / Serial</th>
          <th>Client</th>
          <th>Order ID</th>
          <th>Delivery</th>
          <th>Docs</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted-sm">No products found.</td></tr>
        <?php else: foreach ($products as $p): ?>
          <tr>
            <td>
              <div style="font-weight:600;font-size:13px"><?= h($p['product_name']) ?></div>
              <div class="mono text-muted-sm"><?= h($p['public_id']) ?></div>
            </td>
            <td>
              <div style="font-size:13px"><?= h($p['model'] ?? '—') ?></div>
              <div class="mono text-muted-sm"><?= h($p['serial_number'] ?? '') ?></div>
            </td>
            <td><?= h($p['client_name']) ?></td>
            <td class="mono"><?= h($p['order_id'] ?? '—') ?></td>
            <td><?= $p['delivery_date'] ? date('M j, Y', strtotime($p['delivery_date'])) : '—' ?></td>
            <td>
              <span style="font-weight:600"><?= (int)$p['doc_count'] ?></span>
            </td>
            <td>
              <span class="badge-type <?= $p['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-1">
                <a href="<?= APP_URL ?>/admin/product-view.php?id=<?= $p['id'] ?>"
                   class="btn btn-outline btn-sm btn-icon" title="View">
                  <i class="bi bi-eye"></i>
                </a>
                <a href="<?= APP_URL ?>/admin/product-edit.php?id=<?= $p['id'] ?>"
                   class="btn btn-outline btn-sm btn-icon" title="Edit">
                  <i class="bi bi-pencil"></i>
                </a>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
  <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;gap:6px;flex-wrap:wrap">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <a href="<?= paginateUrl($i) ?>"
         style="display:inline-block;padding:5px 10px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;
                <?= $i === $page ? 'background:var(--navy);color:#fff' : 'background:#f1f5f9;color:var(--text)' ?>">
        <?= $i ?>
      </a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
