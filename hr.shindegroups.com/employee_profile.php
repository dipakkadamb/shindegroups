<?php
session_start();
require 'config.php';

// Allow only logged-in employees
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: index.php'); // FIX: login page is index.php not login.php
    exit;
}

$employee_id = $_SESSION['employee_id'];
$message = '';
$error   = '';

// Load employee data
$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->execute([$employee_id]);
$emp = $stmt->fetch();

if (!$emp) {
    die('Employee not found');
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ename      = trim($_POST['ename'] ?? '');
    $eaddress   = trim($_POST['eaddress'] ?? '');
    $mobile     = trim($_POST['mobile'] ?? '');  // NEW FIELD
    $role_title = trim($_POST['role_title'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $pan        = trim($_POST['pan_card'] ?? '');
    $aadhar     = trim($_POST['aadhar_card'] ?? '');
    $passport   = trim($_POST['passport'] ?? '');
    $joining    = $_POST['joining_date'] ?: null;
    $relieving  = $_POST['relieving_date'] ?: null;

    if ($ename === '') {
        $error = 'Name is required.';
    } else {
        // keep existing photo by default
        $photoPath = $emp['photo_url'];

        // handle image upload if provided
        if (!empty($_FILES['photo']['name'])) {
            $file    = $_FILES['photo'];
            $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
            $maxSize = 2 * 1024 * 1024; // 2MB

            if ($file['error'] === UPLOAD_ERR_OK) {
                $mime = mime_content_type($file['tmp_name']);
                if (!in_array($mime, $allowed, true)) {
                    $error = 'Invalid image type. Only JPG, PNG, GIF, WEBP allowed.';
                } elseif ($file['size'] > $maxSize) {
                    $error = 'Image is too large. Max 2 MB allowed.';
                } else {
                    $uploadDir = __DIR__ . '/uploads/employees/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0775, true);
                    }
                    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $fileName = 'emp_' . $employee_id . '_' . time() . '.' . $ext;
                    $targetAbs = $uploadDir . $fileName;
                    $targetRel = 'uploads/employees/' . $fileName;

                    if (move_uploaded_file($file['tmp_name'], $targetAbs)) {
                        $photoPath = $targetRel;
                    } else {
                        $error = 'Error uploading image.';
                    }
                }
            } elseif ($file['error'] !== UPLOAD_ERR_NO_FILE) {
                $error = 'Error uploading image.';
            }
        }

        if ($error === '') {
            try {
                // UPDATED QUERY - ADDED mobile field
                $upd = $pdo->prepare("
                    UPDATE employees
                    SET ename = ?, eaddress = ?, mobile = ?, role_title = ?, department = ?,
                        pan_card = ?, aadhar_card = ?, passport = ?, joining_date = ?, relieving_date = ?,
                        photo_url = ?
                    WHERE id = ?
                ");
                $upd->execute([
                    $ename, $eaddress, $mobile, $role_title, $department,
                    $pan, $aadhar, $passport, $joining, $relieving,
                    $photoPath,
                    $employee_id
                ]);
                $message = 'Profile updated successfully.';

                // Reload updated data
                $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
                $stmt->execute([$employee_id]);
                $emp = $stmt->fetch();
            } catch (Exception $e) {
                $error = 'Error updating profile: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --primary-light: #e8f0fe;
            --bg-surface: #ffffff;
            --bg-page: #f1f3f4;
            --text-muted: #5f6368;
        }
        body {
            background: var(--bg-page);
            font-family: system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        }
        .page-wrapper {
            max-width: 960px;
            margin: 30px auto;
            padding: 0 12px;
        }
        .card-soft {
            background:var(--bg-surface);
            border-radius:1.2rem;
            border:1px solid #e0e0e0;
            box-shadow:0 8px 24px rgba(15,23,42,0.12);
        }
        .avatar-lg {
            width:70px; height:70px;
            border-radius:50%;
            background:var(--primary-light);
            display:flex; align-items:center; justify-content:center;
            font-weight:700; color:var(--primary);
            border:1px solid #d2e3fc;
            font-size:1.6rem;
            overflow:hidden;
        }
        .avatar-lg img {
            width:100%; height:100%; object-fit:cover;
        }
        .text-muted-small { font-size:0.85rem; color:var(--text-muted); }
        .mobile-input {
            position: relative;
        }
        .mobile-input input {
            padding-left: 80px;
        }
        .mobile-flag {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.875rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
<div class="page-wrapper">
    <div class="card card-soft p-4 p-md-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar-lg">
                    <?php if (!empty($emp['photo_url'])): ?>
                        <img src="<?php echo htmlspecialchars($emp['photo_url']); ?>" alt="Profile photo">
                    <?php else: ?>
                        <?php echo strtoupper(substr($emp['ename'],0,1)); ?>
                    <?php endif; ?>
                </div>
                <div>
                    <h4 class="mb-1"><?php echo htmlspecialchars($emp['ename']); ?></h4>
                    <div class="text-muted-small">
                        <?php echo htmlspecialchars($emp['department']); ?>
                        <?php if (!empty($emp['role_title'])): ?>
                            ， <?php echo htmlspecialchars($emp['role_title']); ?>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted-small">
                        Employee Code: <strong><?php echo htmlspecialchars($emp['emp_code']); ?></strong>
                        <?php if (!empty($emp['mobile'])): ?>
                            |<?php echo htmlspecialchars($emp['mobile']); ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="text-end mt-3 mt-md-0">
                <a href="employee_dashboard.php" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name*</label>
                    <input type="text" name="ename" class="form-control"
                           value="<?php echo htmlspecialchars($emp['ename']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Employee Code</label>
                    <input type="text" class="form-control"
                           value="<?php echo htmlspecialchars($emp['emp_code']); ?>" readonly>
                </div>

                <!-- Photo upload + preview -->
                <div class="col-md-6">
                    <label class="form-label">Profile Photo</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <div class="text-muted-small mt-1">JPG/PNG/GIF/WEBP, max 2 MB.</div>
                </div>
                <div class="col-md-6 d-flex align-items-center">
                    <?php if (!empty($emp['photo_url'])): ?>
                        <img src="<?php echo htmlspecialchars($emp['photo_url']); ?>"
                             alt="Profile photo"
                             class="rounded-circle img-fluid"
                             style="max-width: 80px; max-height: 80px; object-fit: cover;">
                    <?php else: ?>
                        <span class="text-muted-small">No photo uploaded yet.</span>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Address</label>
                    <input type="text" name="eaddress" class="form-control"
                           value="<?php echo htmlspecialchars($emp['eaddress']); ?>">
                </div>
                
                <!-- NEW MOBILE FIELD -->
                <div class="col-md-6">
                    <label class="form-label">Mobile Number</label>
                    <div class="mobile-input">
                        <span class="mobile-flag">📱 +91</span>
                        <input type="tel" name="mobile" class="form-control" 
                               value="<?php echo htmlspecialchars($emp['mobile'] ?? ''); ?>"
                               placeholder="98xxxxxxxx" pattern="[0-9]{10}" title="10 digit mobile number">
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Role / Designation</label>
                    <input type="text" name="role_title" class="form-control"
                           value="<?php echo htmlspecialchars($emp['role_title']); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Department</label>
                    <input type="text" name="department" class="form-control"
                           value="<?php echo htmlspecialchars($emp['department']); ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">PAN</label>
                    <input type="text" name="pan_card" class="form-control"
                           value="<?php echo htmlspecialchars($emp['pan_card']); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Aadhar</label>
                    <input type="text" name="aadhar_card" class="form-control"
                           value="<?php echo htmlspecialchars($emp['aadhar_card']); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Passport</label>
                    <input type="text" name="passport" class="form-control"
                           value="<?php echo htmlspecialchars($emp['passport']); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Joining Date</label>
                    <input type="date" name="joining_date" class="form-control"
                           value="<?php echo htmlspecialchars($emp['joining_date']); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Relieving Date</label>
                    <input type="date" name="relieving_date" class="form-control"
                           value="<?php echo htmlspecialchars($emp['relieving_date']); ?>">
                </div>

                <div class="col-12 mt-3">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
