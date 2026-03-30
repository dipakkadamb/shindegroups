<?php
/**
 * Create Product
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once __DIR__ . '/_layout.php';

$user   = requireAdmin();
$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $data = [
        'product_name'      => post('product_name'),
        'model'             => post('model'),
        'serial_number'     => post('serial_number'),
        'batch_lot'         => post('batch_lot'),
        'order_id'          => post('order_id'),
        'delivery_location' => post('delivery_location'),
        'delivery_date'     => post('delivery_date'),
        'notes'             => post('notes'),
        // client
        'client_mode'       => post('client_mode'),  // existing | new
        'client_id'         => post('client_id'),
        'client_name'       => post('client_name'),
        'client_email'      => post('client_email'),
        'client_phone'      => post('client_phone'),
        'client_company'    => post('client_company'),
        'client_address'    => post('client_address'),
        // token
        'token_password'    => post('token_password'),
    ];

    // Validate
    if ($data['product_name'] === '') $errors[] = 'Product name is required.';
    if ($data['serial_number'] !== '') {
        $exists = dbScalar('SELECT 1 FROM products WHERE serial_number = ?', [$data['serial_number']]);
        if ($exists) $errors[] = 'Serial number already exists.';
    }

    $clientId = null;
    if ($data['client_mode'] === 'existing') {
        $clientId = (int)$data['client_id'];
        if (!$clientId) $errors[] = 'Please select an existing client.';
    } else {
        if ($data['client_name'] === '') $errors[] = 'Client name is required.';
    }

    if (empty($errors)) {
        // Create or use client
        if ($data['client_mode'] === 'new') {
            $clientId = (int)dbInsert(
                'INSERT INTO clients (name,email,phone,company,address) VALUES (?,?,?,?,?)',
                [$data['client_name'], $data['client_email'], $data['client_phone'],
                 $data['client_company'], $data['client_address']]
            );
        }

        $publicId = generatePublicId();
        $token    = generateToken();

        $productId = (int)dbInsert(
            'INSERT INTO products
               (public_id,product_name,model,serial_number,batch_lot,order_id,
                delivery_location,delivery_date,client_id,created_by,notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [
                $publicId,
                $data['product_name'],
                $data['model']             ?: null,
                $data['serial_number']     ?: null,
                $data['batch_lot']         ?: null,
                $data['order_id']          ?: null,
                $data['delivery_location'] ?: null,
                $data['delivery_date']     ?: null,
                $clientId,
                (int)$user['id'],
                $data['notes']             ?: null,
            ]
        );

        // Token password hash (optional)
        $pwHash = $data['token_password'] !== ''
                ? password_hash($data['token_password'], PASSWORD_BCRYPT)
                : null;

        $expiresAt = TOKEN_EXPIRY_DAYS > 0
                   ? date('Y-m-d H:i:s', strtotime('+' . TOKEN_EXPIRY_DAYS . ' days'))
                   : null;

        dbInsert(
            'INSERT INTO access_tokens (product_id,token,password_hash,expires_at) VALUES (?,?,?,?)',
            [$productId, $token, $pwHash, $expiresAt]
        );

        auditLog('product_created', (int)$user['id'], $productId,
                 null, "public_id=$publicId");

        flashSet('success', 'Product created successfully!');
        redirect(APP_URL . '/admin/product-view.php?id=' . $productId);
    }
}

$clients = dbAll('SELECT id, name, email, company FROM clients ORDER BY name');

adminHeader('New Product', 'new-product');
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger mb-4">
    <ul class="mb-0 ps-3">
      <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card" style="max-width:780px">
  <div class="card-header-custom">
    <h5><i class="bi bi-plus-circle me-2"></i>Create New Product</h5>
  </div>
  <div style="padding:28px">
    <form method="POST">
      <?= csrfField() ?>

      <h6 style="font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:700;margin-bottom:14px">Product Information</h6>
      <div class="row g-3 mb-4">
        <div class="col-md-8">
          <label class="form-label">Product Name *</label>
          <input type="text" name="product_name" class="form-control" required
                 value="<?= h($data['product_name'] ?? '') ?>" placeholder="e.g. High-Pressure Valve Assembly">
        </div>
        <div class="col-md-4">
          <label class="form-label">Model</label>
          <input type="text" name="model" class="form-control"
                 value="<?= h($data['model'] ?? '') ?>" placeholder="HPV-3000">
        </div>
        <div class="col-md-4">
          <label class="form-label">Serial Number</label>
          <input type="text" name="serial_number" class="form-control"
                 value="<?= h($data['serial_number'] ?? '') ?>" placeholder="SN-2024-0001">
        </div>
        <div class="col-md-4">
          <label class="form-label">Batch / Lot</label>
          <input type="text" name="batch_lot" class="form-control"
                 value="<?= h($data['batch_lot'] ?? '') ?>" placeholder="BATCH-A1">
        </div>
        <div class="col-md-4">
          <label class="form-label">Order ID</label>
          <input type="text" name="order_id" class="form-control"
                 value="<?= h($data['order_id'] ?? '') ?>" placeholder="ORD-2024-001">
        </div>
        <div class="col-md-8">
          <label class="form-label">Delivery Location</label>
          <input type="text" name="delivery_location" class="form-control"
                 value="<?= h($data['delivery_location'] ?? '') ?>" placeholder="500 Commerce Ave, Houston TX">
        </div>
        <div class="col-md-4">
          <label class="form-label">Delivery Date</label>
          <input type="date" name="delivery_date" class="form-control"
                 value="<?= h($data['delivery_date'] ?? '') ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="2"
                    placeholder="Internal notes (not shown to client)"><?= h($data['notes'] ?? '') ?></textarea>
        </div>
      </div>

      <hr class="my-4">
      <h6 style="font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:700;margin-bottom:14px">Client</h6>

      <div class="mb-3">
        <label class="form-label">Client Mode</label>
        <div class="d-flex gap-3">
          <label style="cursor:pointer;font-size:13.5px;display:flex;align-items:center;gap:6px">
            <input type="radio" name="client_mode" value="existing"
                   <?= (($data['client_mode'] ?? 'existing') === 'existing') ? 'checked' : '' ?>
                   onchange="toggleClientMode('existing')"> Select existing
          </label>
          <label style="cursor:pointer;font-size:13.5px;display:flex;align-items:center;gap:6px">
            <input type="radio" name="client_mode" value="new"
                   <?= (($data['client_mode'] ?? '') === 'new') ? 'checked' : '' ?>
                   onchange="toggleClientMode('new')"> Create new
          </label>
        </div>
      </div>

      <div id="existing-client" <?= (($data['client_mode'] ?? 'existing') === 'new') ? 'style="display:none"' : '' ?>>
        <div class="col-md-6">
          <label class="form-label">Select Client</label>
          <select name="client_id" class="form-select">
            <option value="">— choose —</option>
            <?php foreach ($clients as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (($data['client_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
                <?= h($c['name']) ?><?= $c['company'] ? ' – ' . h($c['company']) : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div id="new-client" <?= (($data['client_mode'] ?? 'existing') !== 'new') ? 'style="display:none"' : '' ?>>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Client Name *</label>
            <input type="text" name="client_name" class="form-control"
                   value="<?= h($data['client_name'] ?? '') ?>" placeholder="John Doe">
          </div>
          <div class="col-md-6">
            <label class="form-label">Company</label>
            <input type="text" name="client_company" class="form-control"
                   value="<?= h($data['client_company'] ?? '') ?>" placeholder="ACME Corp">
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="client_email" class="form-control"
                   value="<?= h($data['client_email'] ?? '') ?>" placeholder="client@example.com">
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="text" name="client_phone" class="form-control"
                   value="<?= h($data['client_phone'] ?? '') ?>" placeholder="+1-555-010-2030">
          </div>
          <div class="col-12">
            <label class="form-label">Address</label>
            <input type="text" name="client_address" class="form-control"
                   value="<?= h($data['client_address'] ?? '') ?>">
          </div>
        </div>
      </div>

      <hr class="my-4">
      <h6 style="font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);font-weight:700;margin-bottom:14px">Access Control</h6>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label">Access Password <span style="font-weight:400;color:var(--muted)">(optional – leave blank for OTP-only)</span></label>
          <input type="text" name="token_password" class="form-control"
                 value="<?= h($data['token_password'] ?? '') ?>"
                 placeholder="Optional client password">
          <div style="font-size:11px;color:var(--muted);margin-top:4px">
            If set, client must enter this password (in addition to scanning QR) to access documents.
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-box-arrow-in-right me-1"></i> Create Product & Generate QR
        </button>
        <a href="<?= APP_URL ?>/admin/products.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
function toggleClientMode(mode) {
  document.getElementById('existing-client').style.display = mode === 'existing' ? '' : 'none';
  document.getElementById('new-client').style.display      = mode === 'new'      ? '' : 'none';
}
</script>

<?php adminFooter(); ?>
