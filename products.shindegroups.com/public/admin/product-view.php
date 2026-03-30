<?php
/**
 * Product View / Detail Page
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

$product = dbRow(
    'SELECT p.*, c.name AS client_name, c.email AS client_email,
            c.phone AS client_phone, c.company AS client_company
     FROM products p
     JOIN clients c ON c.id = p.client_id
     WHERE p.id = ?', [$id]
);
if (!$product) {
    flashSet('error', 'Product not found.');
    redirect(APP_URL . '/admin/products.php');
}

$token = dbRow(
    'SELECT * FROM access_tokens WHERE product_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1',
    [$id]
);
$documents = dbAll(
    'SELECT * FROM documents WHERE product_id = ? AND is_active = 1 ORDER BY doc_type, created_at',
    [$id]
);
$accessLogs = dbAll(
    "SELECT * FROM audit_logs
     WHERE product_id = ? AND event_type IN ('client_access','doc_download','zip_download')
     ORDER BY created_at DESC LIMIT 20",
    [$id]
);

// Build QR URL
$qrUrl = $token ? buildQrUrl($product['public_id'], $token['token']) : null;

// ── Handle POST actions (doc upload, toggle, regen) ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = post('action');

    // ── Upload document ──────────────────────────────────────────────────
    if ($action === 'upload_doc') {
        if (empty($_FILES['doc_file']['name'])) {
            flashSet('error', 'No file selected.');
        } else {
            $err = validateUploadedFile($_FILES['doc_file']);
            if ($err) {
                flashSet('error', $err);
            } else {
                try {
                    $stored   = saveUploadedFile($_FILES['doc_file'], $id);
                    $docType  = post('doc_type') ?: 'Other';
                    $finfo    = new finfo(FILEINFO_MIME_TYPE);
                    $mime     = $finfo->file($_FILES['doc_file']['tmp_name']) ?: 'application/octet-stream';

                    $docId = (int)dbInsert(
                        'INSERT INTO documents (product_id,doc_type,original_name,stored_name,mime_type,file_size,uploaded_by)
                         VALUES (?,?,?,?,?,?,?)',
                        [
                            $id,
                            $docType,
                            $_FILES['doc_file']['name'],
                            $stored,
                            $mime,
                            (int)$_FILES['doc_file']['size'],
                            (int)$user['id'],
                        ]
                    );
                    auditLog('document_uploaded', (int)$user['id'], $id, $docId,
                             $_FILES['doc_file']['name']);
                    flashSet('success', 'Document uploaded successfully.');
                } catch (Exception $e) {
                    flashSet('error', 'Upload failed: ' . $e->getMessage());
                }
            }
        }
        redirect(APP_URL . '/admin/product-view.php?id=' . $id . '#docs');
    }

    // ── Delete document ──────────────────────────────────────────────────
    if ($action === 'delete_doc') {
        $docId = (int)post('doc_id');
        $doc   = dbRow('SELECT * FROM documents WHERE id = ? AND product_id = ?', [$docId, $id]);
        if ($doc) {
            dbExec('UPDATE documents SET is_active = 0 WHERE id = ?', [$docId]);
            deleteUploadedFile($doc['stored_name']);
            auditLog('document_deleted', (int)$user['id'], $id, $docId);
            flashSet('success', 'Document deleted.');
        }
        redirect(APP_URL . '/admin/product-view.php?id=' . $id . '#docs');
    }

    // ── Regenerate token ─────────────────────────────────────────────────
    if ($action === 'regen_token') {
        dbExec('UPDATE access_tokens SET is_active = 0 WHERE product_id = ?', [$id]);
        $newToken = generateToken();
        $pwHash   = $token && $token['password_hash'] ? $token['password_hash'] : null;
        dbInsert(
            'INSERT INTO access_tokens (product_id,token,password_hash) VALUES (?,?,?)',
            [$id, $newToken, $pwHash]
        );
        auditLog('token_regenerated', (int)$user['id'], $id);
        flashSet('success', 'QR token regenerated. Old QR codes are now invalid.');
        redirect(APP_URL . '/admin/product-view.php?id=' . $id);
    }

    // ── Toggle active ─────────────────────────────────────────────────────
    if ($action === 'toggle_active') {
        $newStatus = $product['is_active'] ? 0 : 1;
        dbExec('UPDATE products SET is_active = ? WHERE id = ?', [$newStatus, $id]);
        $evt = $newStatus ? 'product_updated' : 'product_deactivated';
        auditLog($evt, (int)$user['id'], $id);
        flashSet($newStatus ? 'success' : 'warning',
                 'Product ' . ($newStatus ? 'activated' : 'deactivated') . '.');
        redirect(APP_URL . '/admin/product-view.php?id=' . $id);
    }

    // ── Download ZIP ──────────────────────────────────────────────────────
    if ($action === 'download_zip') {
        $docs = dbAll('SELECT * FROM documents WHERE product_id = ? AND is_active = 1', [$id]);
        auditLog('zip_download', (int)$user['id'], $id);
        streamProductZip($docs, $product['product_name']);
    }
}

// Reload after POST redirect
$product   = dbRow('SELECT p.*, c.name AS client_name, c.email AS client_email, c.phone AS client_phone, c.company AS client_company FROM products p JOIN clients c ON c.id=p.client_id WHERE p.id=?', [$id]);
$token     = dbRow('SELECT * FROM access_tokens WHERE product_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1', [$id]);
$documents = dbAll('SELECT * FROM documents WHERE product_id = ? AND is_active = 1 ORDER BY doc_type, created_at', [$id]);
$qrUrl     = $token ? buildQrUrl($product['public_id'], $token['token']) : null;

$docTypes = ['Test Report','Compliance','Certificate','Manual','Warranty','MSDS','Other'];

adminHeader(h($product['product_name']), 'products');
echo flashHtml();
?>

<!-- Top action bar -->
<div class="d-flex align-items-center gap-2 mb-4 flex-wrap">
  <a href="<?= APP_URL ?>/admin/products.php" class="btn btn-outline btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Back
  </a>
  <a href="<?= APP_URL ?>/admin/product-edit.php?id=<?= $id ?>" class="btn btn-outline btn-sm">
    <i class="bi bi-pencil me-1"></i> Edit
  </a>
  <form method="POST" style="display:inline" onsubmit="return confirm('Toggle product status?')">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="toggle_active">
    <button type="submit" class="btn <?= $product['is_active'] ? 'btn-outline' : 'btn-accent' ?> btn-sm">
      <i class="bi <?= $product['is_active'] ? 'bi-pause-circle' : 'bi-play-circle' ?> me-1"></i>
      <?= $product['is_active'] ? 'Deactivate' : 'Activate' ?>
    </button>
  </form>
  <?php if (!empty($documents)): ?>
  <form method="POST" style="display:inline">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="download_zip">
    <button type="submit" class="btn btn-outline btn-sm">
      <i class="bi bi-file-zip me-1"></i> Download All (ZIP)
    </button>
  </form>
  <?php endif; ?>
</div>

<div class="row g-4">
  <!-- Product info + QR -->
  <div class="col-lg-4">
    <div class="card mb-4">
      <div class="card-header-custom">
        <h5><i class="bi bi-info-circle me-2"></i>Product Details</h5>
        <span class="badge-type <?= $product['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
          <?= $product['is_active'] ? 'Active' : 'Inactive' ?>
        </span>
      </div>
      <div style="padding:20px">
        <?php
        $fields = [
            'Model'             => $product['model'],
            'Serial Number'     => $product['serial_number'],
            'Batch / Lot'       => $product['batch_lot'],
            'Order ID'          => $product['order_id'],
            'Delivery Location' => $product['delivery_location'],
            'Delivery Date'     => $product['delivery_date'] ? date('M j, Y', strtotime($product['delivery_date'])) : null,
        ];
        foreach ($fields as $label => $val):
            if (!$val) continue;
        ?>
          <div style="margin-bottom:12px">
            <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted)"><?= h($label) ?></div>
            <div style="font-size:13.5px;font-weight:500;margin-top:2px"><?= h($val) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if ($product['notes']): ?>
          <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border)">
            <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted)">Notes</div>
            <div style="font-size:13px;margin-top:4px"><?= nl2br(h($product['notes'])) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Client -->
    <div class="card mb-4">
      <div class="card-header-custom">
        <h5><i class="bi bi-person me-2"></i>Client</h5>
      </div>
      <div style="padding:20px">
        <div style="font-weight:600;font-size:15px;margin-bottom:4px"><?= h($product['client_name']) ?></div>
        <?php if ($product['client_company']): ?>
          <div style="font-size:13px;color:var(--muted)"><?= h($product['client_company']) ?></div>
        <?php endif; ?>
        <?php if ($product['client_email']): ?>
          <div style="font-size:13px;margin-top:8px"><i class="bi bi-envelope me-1"></i><?= h($product['client_email']) ?></div>
        <?php endif; ?>
        <?php if ($product['client_phone']): ?>
          <div style="font-size:13px;margin-top:4px"><i class="bi bi-telephone me-1"></i><?= h($product['client_phone']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- QR Code -->
    <div class="card">
      <div class="card-header-custom">
        <h5><i class="bi bi-qr-code me-2"></i>QR Code</h5>
      </div>
      <div style="padding:20px">
        <?php if ($qrUrl): ?>
          <div class="qr-preview mb-3">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&ecc=M&data=<?= urlencode($qrUrl) ?>"
                 alt="QR Code" id="qr-img" loading="lazy">
          </div>
          <div class="mono text-muted-sm mb-3" style="word-break:break-all;font-size:11px"><?= h($qrUrl) ?></div>
          <div class="d-flex gap-2 flex-wrap">
            <a href="https://api.qrserver.com/v1/create-qr-code/?size=400x400&ecc=M&data=<?= urlencode($qrUrl) ?>"
               download="qr_<?= h($product['public_id']) ?>.png"
               class="btn btn-primary btn-sm" target="_blank">
              <i class="bi bi-download me-1"></i> Download PNG
            </a>
            <button onclick="copyQrUrl()" class="btn btn-outline btn-sm">
              <i class="bi bi-clipboard me-1"></i> Copy URL
            </button>
          </div>
          <hr class="my-3">
          <form method="POST" onsubmit="return confirm('Regenerate token? All existing QR codes will stop working.')">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="regen_token">
            <button type="submit" class="btn btn-outline btn-sm text-danger" style="border-color:#fca5a5">
              <i class="bi bi-arrow-repeat me-1"></i> Regenerate Token
            </button>
          </form>
          <div style="font-size:11px;color:var(--muted);margin-top:6px">
            Use if QR is compromised. New QR needed after regeneration.
          </div>
        <?php else: ?>
          <p class="text-muted-sm">No active token. Product is deactivated.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Documents + logs -->
  <div class="col-lg-8">

    <!-- Upload -->
    <div class="card mb-4" id="docs">
      <div class="card-header-custom">
        <h5><i class="bi bi-cloud-upload me-2"></i>Upload Document</h5>
      </div>
      <div style="padding:20px">
        <form method="POST" enctype="multipart/form-data">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="upload_doc">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">File</label>
              <input type="file" name="doc_file" class="form-control" required
                     accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
              <div style="font-size:11px;color:var(--muted);margin-top:4px">PDF, JPG, PNG, DOC, DOCX, XLS, XLSX · Max 20 MB</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Document Type</label>
              <select name="doc_type" class="form-select">
                <?php foreach ($docTypes as $t): ?>
                  <option value="<?= h($t) ?>"><?= h($t) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-upload me-1"></i> Upload
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Document List -->
    <div class="card mb-4">
      <div class="card-header-custom">
        <h5><i class="bi bi-files me-2"></i>Documents (<?= count($documents) ?>)</h5>
      </div>
      <?php if (empty($documents)): ?>
        <div style="padding:24px;text-align:center;color:var(--muted);font-size:13px">
          No documents uploaded yet.
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="custom-table">
            <thead>
              <tr><th>Name</th><th>Type</th><th>Size</th><th>Uploaded</th><th>Action</th></tr>
            </thead>
            <tbody>
              <?php foreach ($documents as $doc): ?>
                <tr>
                  <td>
                    <i class="bi bi-file-earmark-text me-1" style="color:#0369a1"></i>
                    <?= h($doc['original_name']) ?>
                  </td>
                  <td><span class="badge-type badge-doc-type"><?= h($doc['doc_type']) ?></span></td>
                  <td class="text-muted-sm"><?= formatBytes((int)$doc['file_size']) ?></td>
                  <td class="text-muted-sm"><?= date('M j, Y', strtotime($doc['created_at'])) ?></td>
                  <td>
                    <div class="d-flex gap-1">
                      <a href="<?= APP_URL ?>/download.php?doc=<?= $doc['id'] ?>&admin=1&csrf=<?= urlencode(csrfToken()) ?>"
                         class="btn btn-outline btn-sm btn-icon" title="Download">
                        <i class="bi bi-download"></i>
                      </a>
                      <form method="POST" style="display:inline"
                            onsubmit="return confirm('Delete this document?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete_doc">
                        <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm btn-icon text-danger" title="Delete">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- Access Logs -->
    <div class="card">
      <div class="card-header-custom">
        <h5><i class="bi bi-clock-history me-2"></i>Recent Access Logs</h5>
        <a href="<?= APP_URL ?>/admin/logs.php?product_id=<?= $id ?>" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if (empty($accessLogs)): ?>
        <div style="padding:20px;color:var(--muted);font-size:13px">No access records yet.</div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="custom-table">
            <thead><tr><th>Event</th><th>IP</th><th>User Agent</th><th>Time</th></tr></thead>
            <tbody>
              <?php foreach ($accessLogs as $log): ?>
                <tr>
                  <td><span class="badge-type badge-doc-type"><?= h(str_replace('_',' ',$log['event_type'])) ?></span></td>
                  <td class="mono"><?= h($log['ip_address'] ?? '—') ?></td>
                  <td class="text-muted-sm" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                    <?= h(substr($log['user_agent'] ?? '', 0, 80)) ?>
                  </td>
                  <td class="text-muted-sm"><?= h($log['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<script>
function copyQrUrl() {
  const url = <?= json_encode($qrUrl) ?>;
  if (navigator.clipboard) {
    navigator.clipboard.writeText(url).then(() => alert('URL copied to clipboard!'));
  } else {
    prompt('Copy this URL:', url);
  }
}
</script>

<?php adminFooter(); ?>
