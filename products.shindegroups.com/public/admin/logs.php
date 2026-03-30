<?php
/**
 * Audit Logs
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once __DIR__ . '/_layout.php';

$user = requireAdmin();

$page      = max(1, (int)get('page', '1'));
$perPage   = 50;
$offset    = ($page - 1) * $perPage;
$productId = (int)get('product_id');
$eventF    = get('event');

$where  = 'WHERE 1=1';
$params = [];

if ($productId) { $where .= ' AND al.product_id = ?'; $params[] = $productId; }
if ($eventF)    { $where .= ' AND al.event_type = ?'; $params[] = $eventF; }

$total = (int)dbScalar("SELECT COUNT(*) FROM audit_logs al $where", $params);
$logs  = dbAll(
    "SELECT al.*, p.product_name, u.name AS user_name
     FROM audit_logs al
     LEFT JOIN products p ON p.id = al.product_id
     LEFT JOIN users u    ON u.id = al.user_id
     $where
     ORDER BY al.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);
$totalPages = max(1, (int)ceil($total / $perPage));

$eventTypes = dbAll("SELECT DISTINCT event_type FROM audit_logs ORDER BY event_type");

adminHeader('Audit Logs', 'logs');
?>

<div class="card mb-4">
  <div style="padding:16px 20px">
    <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
      <div>
        <label class="form-label">Event Type</label>
        <select name="event" class="form-select" style="min-width:180px">
          <option value="">All Events</option>
          <?php foreach ($eventTypes as $et): ?>
            <option value="<?= h($et['event_type']) ?>" <?= $eventF === $et['event_type'] ? 'selected' : '' ?>>
              <?= h(str_replace('_',' ',$et['event_type'])) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($productId): ?>
        <input type="hidden" name="product_id" value="<?= $productId ?>">
      <?php endif; ?>
      <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= APP_URL ?>/admin/logs.php" class="btn btn-outline ms-1">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header-custom">
    <h5><i class="bi bi-journal-text me-2"></i>Audit Logs</h5>
    <span style="font-size:12px;color:var(--muted)"><?= number_format($total) ?> records</span>
  </div>
  <div class="table-wrap">
    <table class="custom-table">
      <thead>
        <tr>
          <th>Time</th>
          <th>Event</th>
          <th>Product</th>
          <th>Admin</th>
          <th>IP</th>
          <th>Detail</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted-sm">No logs found.</td></tr>
        <?php else: foreach ($logs as $log):
            $badgeCls = match(true) {
                str_contains($log['event_type'], 'fail')     => 'badge-inactive',
                str_contains($log['event_type'], 'download') => 'badge-doc-type',
                str_contains($log['event_type'], 'login')    => 'badge-active',
                default => 'badge-type',
            };
        ?>
          <tr>
            <td class="mono" style="font-size:11.5px;white-space:nowrap"><?= h($log['created_at']) ?></td>
            <td><span class="badge-type <?= $badgeCls ?>" style="white-space:nowrap"><?= h(str_replace('_',' ',$log['event_type'])) ?></span></td>
            <td>
              <?php if ($log['product_name']): ?>
                <a href="<?= APP_URL ?>/admin/product-view.php?id=<?= $log['product_id'] ?>"
                   style="font-size:12.5px;color:var(--accent-dk)"><?= h($log['product_name']) ?></a>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td class="text-muted-sm"><?= h($log['user_name'] ?? '—') ?></td>
            <td class="mono" style="font-size:11.5px"><?= h($log['ip_address'] ?? '—') ?></td>
            <td class="text-muted-sm" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
              <?= h($log['detail'] ?? '') ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
  <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;gap:6px;flex-wrap:wrap">
    <?php for ($i = 1; $i <= min($totalPages, 20); $i++): ?>
      <a href="?<?= http_build_query(array_filter(['event'=>$eventF,'product_id'=>$productId ?: null,'page'=>$i>1?$i:null])) ?>"
         style="display:inline-block;padding:5px 10px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;
                <?= $i === $page ? 'background:var(--navy);color:#fff' : 'background:#f1f5f9;color:var(--text)' ?>">
        <?= $i ?>
      </a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php adminFooter(); ?>
