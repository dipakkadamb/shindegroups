<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: index.php'); // FIX: login page is index.php not login.php
    exit;
}

$employee_id = $_SESSION['employee_id'];
$message = '';
$error   = '';

// Load leave types from DB
$leaveTypes = $pdo->query("SELECT id, name FROM leave_types WHERE is_active = 1 ORDER BY id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leave_type_id = $_POST['leave_type_id'] ?? '';
    $from_date     = $_POST['from_date'] ?? '';
    $to_date       = $_POST['to_date'] ?? '';
    $reason        = trim($_POST['reason'] ?? '');

    if ($leave_type_id === '' || $from_date === '' || $to_date === '' || $reason === '') {
        $error = 'All fields are required.';
    } elseif ($to_date < $from_date) {
        $error = 'To date cannot be earlier than from date.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO leave_requests (employee_id, leave_type_id, from_date, to_date, reason)
                VALUES (?,?,?,?,?)
            ");
            $stmt->execute([$employee_id, $leave_type_id, $from_date, $to_date, $reason]);
            $message = 'Leave request submitted successfully.';
        } catch (Exception $e) {
            $error = 'Error submitting leave request.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Apply Leave</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
      rel="stylesheet"
    >
    <style>
        body {
            background:#f3f4f6;
            font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        }
        .page-wrapper {
            max-width: 700px;
            margin: 30px auto;
            padding: 0 12px;
        }
        .card-soft {
            background:#ffffff;
            border-radius:1.2rem;
            border:1px solid #e0e0e0;
            box-shadow:0 8px 24px rgba(15,23,42,0.12);
        }
        .text-muted-small { font-size:0.85rem; color:#6b7280; }
    </style>
</head>
<body>
<div class="page-wrapper">
    <div class="card card-soft p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-1">Apply for Leave</h4>
                <div class="text-muted-small">Select leave type and dates, then submit.</div>
            </div>
            <a href="employee_leave.php" class="btn btn-outline-secondary btn-sm">Back to My Leave</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label">Leave Type</label>
                <select name="leave_type_id" class="form-select" required>
                    <option value="">Select leave type</option>
                    <?php foreach ($leaveTypes as $lt): ?>
                        <option value="<?php echo $lt['id']; ?>">
                            <?php echo htmlspecialchars($lt['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date" class="form-control" required>
                </div>
            </div>

            <div class="mb-3 mt-3">
                <label class="form-label">Reason</label>
                <textarea name="reason" class="form-control" rows="3" required></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Submit Request</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
