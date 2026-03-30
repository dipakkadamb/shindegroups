<?php
/**
 * Edit Product
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once __DIR__ . '/_layout.php';

$user = requireAdmin();
$id   = (int)get('id');
if (!$id) redirect(APP_URL . '/admin/products.php');

$product = dbRow('SELECT p.*, c.name AS client_name FROM products p JOIN clients c ON c.id=p.client_id WHERE p.id = ?', [$id]);
if (!$product) { flashSet('error', 'Product not found.'); redirect(APP_URL . '/admin/products.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $f = [
        'product_name'      => post('product_name'),
        'model'             => post('model'),
        'serial_number'     => post('serial_number'),
        'batch_lot'         => post('batch_lot'),
        'order_id'          => post('order_id'),
        'delivery_location' => post('delivery_location'),
        'delivery_date'     => post('delivery_date'),
        'notes'             => post('notes'),
    ];

    if ($f['product_name'] === '') $errors[] = 'Product name is required.';
    if ($f['serial_number'] !== '' && $f['serial_number'] !== $product['serial_number']) {
        $exists = dbScalar('SELECT 1 FROM products WHERE serial_number = ? AND id != ?',
                           [$f['serial_number'], $id]);
        if ($exists) $errors[] = 'Serial number already used by another product.';
    }

    if (empty($errors)) {
        dbExec(
            'UPDATE products SET product_name=?,model=?,serial_number=?,batch_lot=?,
             order_id=?,delivery_location=?,delivery_date=?,notes=? WHERE id=?',
            [
                $f['product_name'],
                $f['model']             ?: null,
                $f['serial_number']     ?: null,
                $f['batch_lot']         ?: null,
                $f['order_id']          ?: null,
                $f['delivery_location'] ?: null,
                $f['delivery_date']     ?: null,
                $f['notes']             ?: null,
                $id,
            ]
        );
        auditLog('product_updated', (int)$user['id'], $id);
        flashSet('success', 'Product updated.');
        redirect(APP_URL . '/admin/product-view.php?id=' . $id);
    }
    // On error, use posted values
    $product = array_merge($product, $f);
}

adminHeader('Edit Product', 'products');
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger mb-4">
    <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="d-flex gap-2 mb-3">
  <a href="<?= APP_URL ?>/admin/product-view.php?id=<?= $id ?>" class="btn btn-outline btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Back to Product
  </a>
</div>

<div class="card" style="max-width:700px">
  <div class="card-header-custom">
    <h5><i class="bi bi-pencil me-2"></i>Edit: <?= h($product['product_name']) ?></h5>
  </div>
  <div style="padding:28px">
    <form method="POST">
      <?= csrfField() ?>
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label">Product Name *</label>
          <input type="text" name="product_name" class="form-control" required
                 value="<?= h($product['product_name']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Model</label>
          <input type="text" name="model" class="form-control" value="<?= h($product['model'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Serial Number</label>
          <input type="text" name="serial_number" class="form-control" value="<?= h($product['serial_number'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Batch / Lot</label>
          <input type="text" name="batch_lot" class="form-control" value="<?= h($product['batch_lot'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Order ID</label>
          <input type="text" name="order_id" class="form-control" value="<?= h($product['order_id'] ?? '') ?>">
        </div>
        <div class="col-md-8">
          <label class="form-label">Delivery Location</label>
          <input type="text" name="delivery_location" class="form-control" value="<?= h($product['delivery_location'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Delivery Date</label>
          <input type="date" name="delivery_date" class="form-control" value="<?= h($product['delivery_date'] ?? '') ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="3"><?= h($product['notes'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="<?= APP_URL ?>/admin/product-view.php?id=<?= $id ?>" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php adminFooter(); ?>
