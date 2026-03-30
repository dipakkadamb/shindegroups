<?php
session_start();
require_once 'db.php';

// Role-based access control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'employee') {
    header('Location: index.php');
    exit;
}

$today = date('Y-m-d');
$stats = [
    'employees' => 0, 
    'present' => 0, 
    'pending_leaves' => 0,
    'approved_today' => 0
];

try {
    // Stats Fetching
    $stats['employees'] = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT employee_id) FROM attendance WHERE date = ?");
    $stmt->execute([$today]);
    $stats['present'] = $stmt->fetchColumn();

    $stats['pending_leaves'] = $pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'")->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status = 'approved' AND updated_at >= ?");
    $stmt->execute([$today]);
    $stats['approved_today'] = $stmt->fetchColumn();

    // Fetch Latest Pending Requests for the table
    $latest_requests = $pdo->query("SELECT lr.*, e.name FROM leave_requests lr 
                                   JOIN employees e ON lr.employee_id = e.id 
                                   WHERE lr.status = 'pending' ORDER BY lr.created_at DESC LIMIT 5")->fetchAll();
} catch (Exception $e) {
    $latest_requests = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/all.min.css">
    <style>
        body { background: #f4f7f6; }
        .sidebar { width: 250px; height: 100vh; position: fixed; background: #2c3e50; color: white; overflow-y: auto; overflow-x: hidden; padding-bottom: 20px; }
        .main-content { margin-left: 250px; padding: 20px; }
        .sidebar-link { color: #bdc3c7; text-decoration: none; padding: 15px 20px; display: block; transition: 0.3s; }
        .sidebar-link:hover { background: #34495e; color: white; }
        .sidebar-sublink { color: #bdc3c7; text-decoration: none; padding: 10px 20px 10px 45px; display: block; font-size: 0.9em; transition: 0.3s; background: #243342; }
        .sidebar-sublink:hover { color: white; background: #1a252f; }
        .stat-card { border: none; border-radius: 10px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        /* Scrollbar styling for sidebar */
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-thumb { background: #1a252f; border-radius: 3px; }
    </style>
</head>
<body>

<div class="sidebar shadow">
    <div class="p-4 text-center border-bottom border-secondary mb-3">
        <h4>HR Admin</h4>
    </div>
    <a href="dashboard.php" class="sidebar-link active bg-primary text-white"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a href="employees_list.php" class="sidebar-link"><i class="fas fa-users me-2"></i> Employee List</a>
    <a href="hr_leaves_pending.php" class="sidebar-link"><i class="fas fa-calendar-alt me-2"></i> Leave Requests</a>
    <a href="employee_register.php" class="sidebar-link"><i class="fas fa-user-plus me-2"></i> Add Employee</a>
    
    <a href="#hrDocsMenu" data-bs-toggle="collapse" class="sidebar-link d-flex justify-content-between align-items-center">
        <span><i class="fas fa-folder-open me-2"></i> HR Documents</span>
        <i class="fas fa-chevron-down text-sm"></i>
    </a>
    <div class="collapse" id="hrDocsMenu">
        <a href="appointmentLetter.html" class="sidebar-sublink"><i class="fas fa-file-contract me-2"></i> Appointment Letter</a>
        <a href="appraisalForm.html" class="sidebar-sublink"><i class="fas fa-chart-line me-2"></i> Appraisal Form</a>
        <a href="blankLetterHead.html" class="sidebar-sublink"><i class="fas fa-file-alt me-2"></i> Blank Letterhead</a>
        <a href="expenceForm.html" class="sidebar-sublink"><i class="fas fa-receipt me-2"></i> Expense Form</a>
        <a href="experienceLetter.html" class="sidebar-sublink"><i class="fas fa-certificate me-2"></i> Experience Letter</a>
        <a href="incrementForm.html" class="sidebar-sublink"><i class="fas fa-arrow-up me-2"></i> Increment Form</a>
        <a href="intershipCertificate.html" class="sidebar-sublink"><i class="fas fa-award me-2"></i> Internship Certificate</a>
        <a href="joiningForm.html" class="sidebar-sublink"><i class="fas fa-user-check me-2"></i> Joining Form</a>
        <a href="offerLetter.html" class="sidebar-sublink"><i class="fas fa-envelope-open-text me-2"></i> Offer Letter</a>
        <a href="relievingLetter.html" class="sidebar-sublink"><i class="fas fa-sign-out-alt me-2"></i> Relieving Letter</a>
    </div>

    <a href="logout.php" class="sidebar-link mt-4 text-danger border-top border-secondary"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<div class="main-content">
    <header class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <h3 class="fw-bold">Welcome, Admin</h3>
    </header>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card stat-card shadow-sm p-3 text-center border-start border-primary border-4">
                <small class="text-uppercase text-muted fw-bold">Total Employees</small>
                <h2 class="mt-2"><?php echo $stats['employees']; ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm p-3 text-center border-start border-success border-4">
                <small class="text-uppercase text-muted fw-bold">Present Today</small>
                <h2 class="mt-2 text-success"><?php echo $stats['present']; ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm p-3 text-center border-start border-warning border-4">
                <small class="text-uppercase text-muted fw-bold">Pending Leaves</small>
                <h2 class="mt-2 text-warning"><?php echo $stats['pending_leaves']; ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card shadow-sm p-3 text-center border-start border-info border-4">
                <small class="text-uppercase text-muted fw-bold">Approved Today</small>
                <h2 class="mt-2 text-info"><?php echo $stats['approved_today']; ?></h2>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold">Recent Pending Leave Requests</h5>
            <a href="hr_leaves_pending.php" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Employee</th>
                            <th>Leave Type</th>
                            <th>Start Date</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($latest_requests)): ?>
                            <tr><td colspan="5" class="text-center py-4">No pending requests found.</td></tr>
                        <?php else: ?>
                            <?php foreach($latest_requests as $row): ?>
                            <tr>
                                <td class="ps-4"><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['leave_type'] ?? 'N/A'); ?></td>
                                <td><?php echo $row['start_date'] ?? 'N/A'; ?></td>
                                <td><span class="badge bg-warning">Pending</span></td>
                                <td class="text-end pe-4">
                                    <a href="leave_approve.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">Review</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>