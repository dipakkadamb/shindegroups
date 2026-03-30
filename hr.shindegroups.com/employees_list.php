<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); // FIX: login page is index.php not login.php
    exit;
}

/*
employees:
id, emp_code, ename, eaddress, mobile, role_title, department,
pan_card, aadhar_card, passport, joining_date, relieving_date,
photo_url, status (ENUM('active','inactive'))
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // EDIT employee from modal
    if ($_POST['action'] === 'edit') {
        $id         = (int) ($_POST['id'] ?? 0);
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
            $_SESSION['error'] = 'Name is required.';
        } else {
            try {
                // UPDATED QUERY - ADDED mobile field
                $upd = $pdo->prepare("
                    UPDATE employees
                    SET ename = ?, eaddress = ?, mobile = ?, role_title = ?, department = ?,
                        pan_card = ?, aadhar_card = ?, passport = ?, joining_date = ?, relieving_date = ?
                    WHERE id = ?
                ");
                $upd->execute([
                    $ename, $eaddress, $mobile, $role_title, $department,
                    $pan, $aadhar, $passport, $joining, $relieving,
                    $id
                ]);
                $_SESSION['success'] = 'Employee updated successfully.';
            } catch (Throwable $e) {
                $_SESSION['error'] = 'Error updating employee.';
            }
        }

        header('Location: employees_list.php');
        exit;
    }

    // TOGGLE active / inactive
    if ($_POST['action'] === 'toggle_status' && isset($_POST['id'], $_POST['status'])) {
        $id     = (int) $_POST['id'];
        $status = $_POST['status'] === 'active' ? 'active' : 'inactive';

        $stmt = $pdo->prepare('UPDATE employees SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);

        header('Location: employees_list.php');
        exit;
    }

    // DELETE employee (auto-detach users)
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];

        try {
            $pdo->beginTransaction();

            // detach linked users
            $stmt = $pdo->prepare('UPDATE users SET employee_id = NULL WHERE employee_id = ?');
            $stmt->execute([$id]);

            // delete employee
            $stmt = $pdo->prepare('DELETE FROM employees WHERE id = ?');
            $stmt->execute([$id]);

            $pdo->commit();
            $_SESSION['success'] = 'Employee deleted and linked user accounts detached.';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $_SESSION['error'] = 'Error deleting employee.';
        }

        header('Location: employees_list.php');
        exit;
    }
}

// UPDATED QUERY - SELECT mobile field
$stmt = $pdo->query("SELECT id, emp_code, ename, eaddress, mobile, role_title, department, 
                            pan_card, aadhar_card, passport, joining_date, relieving_date,
                            photo_url, status
                     FROM employees 
                     ORDER BY ename ASC");
$employees = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Directory</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --shadow-hover: 0 20px 40px rgba(0,0,0,0.15);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: linear-gradient(135deg, #f0f2f5 0%, #e2e8f0 50%, #f1f5f9 100%);
            min-height: 100vh;
            color: #334155;
        }

        .header-section {
            background: var(--primary-gradient);
            padding: 1.25rem 0;
            color: #fff;
        }

        .container { max-width: 1400px; }

        .employee-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1.2rem;
            padding: 2rem 0;
        }

        .employee-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 16px 10px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(148,163,184,0.25);
        }
        .employee-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: var(--secondary-gradient);
            transform: scaleX(0);
            transition: transform 0.25s ease;
        }
        .employee-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(129,140,248,0.7);
        }
        .employee-card:hover::before { transform: scaleX(1); }

        .card-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .initials-badge {
            width: 52px; height: 52px;
            border-radius: 50%;
            background: var(--primary-gradient);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            box-shadow: 0 8px 18px rgba(79,70,229,0.35);
            overflow: hidden;
        }
        .initials-badge img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .emp-code-pill {
            margin-top: 2px;
            padding: 4px 14px;
            border-radius: 999px;
            background: #eef2ff;
            color: #4f46e5;
            font-weight: 600;
            font-size: 12px;
        }

        .emp-name-fixed {
            margin-top: 6px;
            font-weight: 600;
            font-size: 14px;
            color: #111827;
            text-align: center;
            max-width: 160px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .role-pill {
            margin-top: 6px;
            padding: 4px 16px;
            border-radius: 999px;
            background: #06b6d4;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
        }

        .mobile-chip {
            margin-top: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .status-chip {
            margin-top: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .status-chip .dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
        }
        .status-chip-active {
            background: rgba(22,163,74,0.08);
            color: #15803d;
            border: 1px solid rgba(22,163,74,0.3);
        }
        .status-chip-active .dot { background: #22c55e; }
        .status-chip-inactive {
            background: rgba(148,163,184,0.18);
            color: #4b5563;
            border: 1px solid rgba(148,163,184,0.4);
        }
        .status-chip-inactive .dot { background: #9ca3af; }

        /* Modal profile */
        .modal { z-index: 2000; }
        .modal-backdrop { background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); }
        .modal-content {
            background: #f8fafc;
            border-radius: 24px;
            border: none;
            box-shadow: 0 30px 60px rgba(15,23,42,0.3);
            overflow: hidden;
        }
        .modal-header { border: none; padding: 0; }
        .profile-header {
            background: var(--primary-gradient);
            color: #fff;
            padding: 1.5rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .profile-main {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 24px;
            background: rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 700;
            box-shadow: 0 12px 30px rgba(15,23,42,0.35);
            overflow: hidden;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profile-name { font-size: 20px; font-weight: 700; }
        .profile-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem 0.8rem;
            margin-top: 4px;
            font-size: 12px;
            opacity: 0.9;
        }
        .chip {
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 11px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(15,23,42,0.2);
        }
        .chip i { font-size: 12px; }
        .mobile-chip-profile {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
        }

        .btn-close-white-rounded {
            background: rgba(15,23,42,0.25);
            border-radius: 999px;
            padding: 6px;
            color: #fff;
        }

        .modal-body { padding: 1.75rem 2rem 2rem; }
        .section-title {
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 0.75rem;
        }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.2rem 2rem;
        }
        .detail-item-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #9ca3af;
            margin-bottom: 2px;
        }
        .mobile-input {
            position: relative;
        }
        .mobile-input input {
            padding-left: 60px;
        }
        .mobile-flag {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: #f8fafc;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            color: #059669;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pill i { font-size: 9px; }
        .status-active-pill {
            background: rgba(22,163,74,0.08);
            color: #15803d;
            border: 1px solid rgba(22,163,74,0.3);
        }
        .status-relieved-pill {
            background: rgba(148,163,184,0.18);
            color: #4b5563;
            border: 1px solid rgba(148,163,184,0.4);
        }

        .modal-footer {
            border-top: 1px solid #e5e7eb;
            padding: 0.75rem 2rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: .75rem;
            flex-wrap: wrap;
        }

        .back-btn {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.7);
            color: #fff;
            padding: 0.7rem 1.6rem;
            border-radius: 999px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        .back-btn:hover {
            background: #fff;
            color: #4f46e5;
            text-decoration: none;
        }

        @media (max-width: 1400px) { .employee-grid { grid-template-columns: repeat(5, 1fr); } }
        @media (max-width: 1200px) { .employee-grid { grid-template-columns: repeat(4, 1fr); } }
        @media (max-width: 992px)  { .employee-grid { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 768px)  { .employee-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 576px)  { .employee-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <!-- Compact Header -->
    <div class="header-section">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h1 class="h5 fw-bold mb-1">
                        <i class="bi bi-people-fill me-2"></i>
                        Employee Directory
                        <span class="badge bg-light text-dark ms-1">
                            <?php echo count($employees); ?> Employees
                        </span>
                    </h1>
                    <div class="small opacity-75">Quick view and manage employee profiles</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="dashboard.php" class="back-btn">
                        <i class="bi bi-arrow-left"></i> Dashboard
                    </a>
                    <a href="employee_add.php" class="btn btn-light btn-sm fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i> Add Employee
                    </a>
                </div>
            </div>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger mt-2 mb-0 py-2">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($_SESSION['success'])): ?>
                <div class="alert alert-success mt-2 mb-0 py-2">
                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cards -->
    <div class="container">
        <?php if ($employees): ?>
            <div class="employee-grid">
                <?php foreach ($employees as $emp): ?>
                    <?php
                        $names  = explode(' ', trim($emp['ename']));
                        $first  = strtoupper(substr($names[0] ?? '', 0, 1));
                        $second = strtoupper(substr($names[1] ?? ($names[0] ?? ''), 0, 1));
                        $initials = $first . $second;
                        $isActive = ($emp['status'] ?? 'active') === 'active';
                        $statusLabel = $isActive ? 'Active' : 'Inactive';
                        $statusClass = $isActive ? 'status-active-pill' : 'status-relieved-pill';
                    ?>
                    <div class="employee-card" data-bs-toggle="modal" data-bs-target="#empModal<?php echo $emp['id']; ?>">
                        <div class="card-inner">
                            <div class="initials-badge">
                                <?php if (!empty($emp['photo_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($emp['photo_url']); ?>"
                                         alt="<?php echo htmlspecialchars($emp['ename']); ?>">
                                <?php else: ?>
                                    <?php echo $initials; ?>
                                <?php endif; ?>
                            </div>
                            <div class="emp-code-pill"><?php echo htmlspecialchars($emp['emp_code']); ?></div>
                            <div class="emp-name-fixed"><?php echo htmlspecialchars($emp['ename']); ?></div>
                            <div class="role-pill"><?php echo $emp['role_title'] ?: 'Staff'; ?></div>
                            <?php if (!empty($emp['mobile'])): ?>
                                <div class="mobile-chip">
                                    <i class="bi bi-telephone-fill"></i>
                                    <?php echo htmlspecialchars(substr($emp['mobile'], -10)); ?>
                                </div>
                            <?php endif; ?>
                            <div class="status-chip <?php echo $isActive ? 'status-chip-active' : 'status-chip-inactive'; ?>">
                                <span class="dot"></span><?php echo $statusLabel; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Modal with inline edit form -->
                    <div class="modal fade" id="empModal<?php echo $emp['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <div class="profile-header w-100">
                                        <div class="profile-main">
                                            <div class="profile-avatar">
                                                <?php if (!empty($emp['photo_url'])): ?>
                                                    <img src="<?php echo htmlspecialchars($emp['photo_url']); ?>"
                                                         alt="<?php echo htmlspecialchars($emp['ename']); ?>">
                                                <?php else: ?>
                                                    <?php echo $initials; ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="profile-name"><?php echo htmlspecialchars($emp['ename']); ?></div>
                                                <div class="profile-meta">
                                                    <span class="chip">
                                                        <i class="bi bi-upc-scan"></i> <?php echo htmlspecialchars($emp['emp_code']); ?>
                                                    </span>
                                                    <span class="chip">
                                                        <i class="bi bi-briefcase-fill"></i> <?php echo $emp['role_title'] ?: 'Staff'; ?>
                                                    </span>
                                                    <?php if ($emp['department']): ?>
                                                        <span class="chip">
                                                            <i class="bi bi-diagram-3-fill"></i> <?php echo htmlspecialchars($emp['department']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($emp['mobile']): ?>
                                                        <span class="chip mobile-chip-profile">
                                                            <i class="bi bi-telephone-fill"></i> <?php echo htmlspecialchars($emp['mobile']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-close-white-rounded" data-bs-dismiss="modal">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="modal-body">
                                    <form method="post" id="edit-form-<?php echo $emp['id']; ?>">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?php echo $emp['id']; ?>">

                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div class="section-title mb-0">Employee details</div>
                                            <span class="status-pill <?php echo $statusClass; ?>">
                                                <i class="bi bi-circle-fill"></i><?php echo $statusLabel; ?>
                                            </span>
                                        </div>

                                        <div class="details-grid">
                                            <div>
                                                <div class="detail-item-label">Full Name</div>
                                                <input type="text" name="ename" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['ename']); ?>" required>
                                            </div>
                                            <div>
                                                <div class="detail-item-label">Department</div>
                                                <input type="text" name="department" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['department']); ?>">
                                            </div>
                                            <div>
                                                <div class="detail-item-label">Role / Title</div>
                                                <input type="text" name="role_title" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['role_title']); ?>">
                                            </div>
                                            <!-- NEW MOBILE FIELD -->
                                            <div>
                                                <div class="detail-item-label">Mobile Number</div>
                                                <div class="mobile-input">
                                                    <span class="mobile-flag">📱 +91</span>
                                                    <input type="tel" name="mobile" class="form-control form-control-sm" 
                                                           value="<?php echo htmlspecialchars($emp['mobile'] ?? ''); ?>"
                                                           placeholder="98xxxxxxxx" pattern="[0-9]{10}">
                                                </div>
                                            </div>
                                            <div>
                                                <div class="detail-item-label">Address</div>
                                                <input type="text" name="eaddress" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['eaddress']); ?>">
                                            </div>
                                            <div>
                                                <div class="detail-item-label">PAN Card</div>
                                                <input type="text" name="pan_card" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['pan_card']); ?>">
                                            </div>
                                            <div>
                                                <div class="detail-item-label">Aadhaar Card</div>
                                                <input type="text" name="aadhar_card" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['aadhar_card']); ?>">
                                            </div>
                                            <div>
                                                <div class="detail-item-label">Passport</div>
                                                <input type="text" name="passport" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['passport']); ?>">
                                            </div>
                                            <div>
                                                <div class="detail-item-label">Joining Date</div>
                                                <input type="date" name="joining_date" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['joining_date']); ?>">
                                            </div>
                                            <div>
                                                <div class="detail-item-label">Relieving Date</div>
                                                <input type="date" name="relieving_date" class="form-control form-control-sm"
                                                       value="<?php echo htmlspecialchars($emp['relieving_date']); ?>">
                                            </div>
                                        </div>
                                    </form>
                                </div>

                                <div class="modal-footer">
                                    <small class="text-muted">
                                        Last updated from HR system
                                    </small>
                                    <div class="d-flex flex-wrap gap-2">
                                        <!-- Toggle Active / Inactive -->
                                        <form action="employees_list.php" method="post" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $emp['id']; ?>">
                                            <input type="hidden" name="status" value="<?php echo $isActive ? 'inactive' : 'active'; ?>">
                                            <button type="submit"
                                                class="btn btn-sm <?php echo $isActive ? 'btn-outline-warning' : 'btn-success'; ?>">
                                                <i class="bi <?php echo $isActive ? 'bi-slash-circle' : 'bi-check-circle'; ?> me-1"></i>
                                                <?php echo $isActive ? 'Mark Inactive' : 'Mark Active'; ?>
                                            </button>
                                        </form>

                                        <!-- Update (submit edit form) -->
                                        <button type="submit"
                                                form="edit-form-<?php echo $emp['id']; ?>"
                                                class="btn btn-primary btn-sm">
                                            <i class="bi bi-pencil-square me-1"></i> Update
                                        </button>

                                        <!-- Delete -->
                                        <form action="employees_list.php" method="post" class="d-inline"
                                              onsubmit="return confirm('Delete this employee?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $emp['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-trash me-1"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <div style="font-size:5rem;opacity:.3;">👥</div>
                <h3 class="mb-3">No Employees Found</h3>
                <p class="text-muted mb-3">Your employee directory is empty. Add your first team member.</p>
                <a href="employee_add.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Add Employee
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
