<?php
session_start();
// FIX 1: $dbPath was set but NEVER required → $pdo always null → Fatal error line 19
// FIX 2: Redirect was to login.php which doesn't exist — login page is index.php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: index.php');
    exit;
}

$employee_id = $_SESSION['employee_id'];
$today       = date('Y-m-d');

// Employee info
$emp = null;
try {
    $stmtEmp = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmtEmp->execute([$employee_id]);
    $emp = $stmtEmp->fetch();
} catch (Exception $e) {
    error_log('employee_dashboard emp: ' . $e->getMessage());
}
if (!$emp) {
    session_destroy();
    header('Location: index.php?err=no_profile');
    exit;
}

// Leave summary
$currentYear  = date('Y');
$leaveSummary = ['total' => 0, 'used' => 0, 'remaining' => 0];
try {
    $quota    = $pdo->query("SELECT SUM(yearly_quota) AS total_quota FROM leave_types")
                     ->fetch()['total_quota'] ?? 0;
    $stmtUsed = $pdo->prepare("
        SELECT SUM(DATEDIFF(to_date, from_date) + 1) AS used_days
        FROM leave_requests
        WHERE employee_id = ?
          AND status = 'approved'
          AND YEAR(from_date) = ?
    ");
    $stmtUsed->execute([$employee_id, $currentYear]);
    $usedDays     = $stmtUsed->fetch()['used_days'] ?? 0;
    $leaveSummary = [
        'total'     => (int)$quota,
        'used'      => (int)$usedDays,
        'remaining' => max(0, (int)$quota - (int)$usedDays)
    ];
} catch (Exception $e) {
    error_log('employee_dashboard leave: ' . $e->getMessage());
}

// Today attendance
$att = null;
try {
    $stmtAtt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
    $stmtAtt->execute([$employee_id, $today]);
    $att = $stmtAtt->fetch();
} catch (Exception $e) {
    error_log('employee_dashboard attendance: ' . $e->getMessage());
}

// FIX 3: payslips table may not exist yet — guard with try/catch
$payslip = null;
try {
    $stmtPay = $pdo->prepare("SELECT * FROM payslips WHERE employee_id = ? ORDER BY year DESC, month DESC LIMIT 1");
    $stmtPay->execute([$employee_id]);
    $payslip = $stmtPay->fetch();
} catch (Exception $e) {
    error_log('employee_dashboard payslip (non-fatal): ' . $e->getMessage());
}

// FIX 3: announcements table may not exist yet — guard with try/catch
$announcements = [];
try {
    $stmtAnn = $pdo->query("
        SELECT * FROM announcements
        WHERE (audience_role = 'all' OR audience_role = 'employee')
          AND (start_date IS NULL OR start_date <= CURDATE())
          AND (end_date IS NULL OR end_date >= CURDATE())
        ORDER BY start_date DESC
        LIMIT 5
    ");
    $announcements = $stmtAnn->fetchAll();
} catch (Exception $e) {
    error_log('employee_dashboard announcements (non-fatal): ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Employee Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
      rel="stylesheet"
    >
    <style>
        :root {
            --primary: #1a73e8;
            --primary-light: #e8f0fe;
            --bg-surface: #ffffff;
            --bg-page: #f1f3f4;
            --text-muted: #5f6368;
        }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--bg-page);
        }
        .app-shell { min-height: 100vh; display:flex; flex-direction:column; }
        .top-app-bar {
            background: var(--primary);
            color:#fff;
            box-shadow:0 2px 4px rgba(0,0,0,0.1);
        }
        .top-app-bar .brand { font-weight:600; letter-spacing:0.02em; }
        .layout-main { flex:1; display:flex; min-height:0; }
        .side-nav {
            width:260px; background:var(--bg-surface); border-right:1px solid #e0e0e0;
        }
        .side-nav-header {
            padding:1.25rem 1.5rem 0.5rem;
            display:flex; align-items:center; gap:0.75rem;
        }
        .avatar {
            width:42px; height:42px; border-radius:50%;
            background:var(--primary-light);
            display:flex; align-items:center; justify-content:center;
            font-weight:600; color:var(--primary);
            border:1px solid #d2e3fc;
        }
        .text-muted-small { font-size:0.8rem; color:var(--text-muted); }
        .side-nav-list .nav-link {
            border-radius:999px; font-size:0.9rem;
            padding:0.5rem 0.9rem; color:var(--text-muted);
        }
        .side-nav-list .nav-link.active,
        .side-nav-list .nav-link:hover {
            background:#e8f0fe; color:var(--primary);
        }
        .content-area { flex:1; padding:1.25rem 0.9rem 2rem; }
        @media (min-width: 992px) {
            .content-area { padding:1.75rem 2rem 2.5rem; }
        }
        .surface-card {
            background:var(--bg-surface);
            border-radius:1.2rem;
            border:1px solid #e0e0e0;
            box-shadow:0 2px 6px rgba(60,64,67,0.15);
            transition:box-shadow .18s ease, transform .18s ease;
        }
        .surface-card:hover {
            box-shadow:0 6px 18px rgba(32,33,36,0.35);
            transform:translateY(-2px);
        }
        .stat-value { font-size:1.45rem; font-weight:600; }
        .chip-label {
            background:var(--primary-light); color:var(--primary);
            border-radius:999px; padding:2px 10px;
            font-size:0.75rem; font-weight:500;
        }
        .btn-primary { background:var(--primary); border-color:var(--primary); }
        .btn-primary:hover { background:#185abc; border-color:#185abc; }
        @media (max-width: 767.98px) {
            .side-nav {
                position:fixed; left:0; top:56px;
                height:calc(100vh - 56px);
                transform:translateX(-100%);
                transition:transform .3s ease;
                z-index:1040;
            }
            .side-nav.open { transform:translateX(0); }
            .content-area { padding:1rem 0.8rem 2rem; }
        }
    </style>
</head>
<body>
<div class="app-shell">
    <header class="top-app-bar">
        <div class="container-fluid px-3 px-md-4 py-2 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-light d-md-none" id="menuToggle" type="button">☰</button>
                <div>
                    <div class="brand">HR Portal</div>
                    <small class="text-light-50">Employee Self Service</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="chip-label d-none d-sm-inline-flex">Employee</span>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light rounded-circle d-flex align-items-center justify-content-center"
                            data-bs-toggle="dropdown" style="width:36px;height:36px;">
                        <?php echo strtoupper(substr($emp['ename'],0,1)); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="employee_profile.php">My Profile</a></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <div class="layout-main">
        <aside class="side-nav d-flex flex-column" id="sideNav">
            <div class="side-nav-header">
                <div class="avatar">
                    <?php echo strtoupper(substr($emp['ename'],0,1)); ?>
                </div>
                <div>
                    <div class="fw-semibold"><?php echo htmlspecialchars($emp['ename']); ?></div>
                    <div class="text-muted-small">
                        <?php echo htmlspecialchars($emp['department']); ?> · Employee
                    </div>
                </div>
            </div>
            <nav class="mt-2 px-3 pb-3 flex-grow-1">
                <ul class="nav flex-column side-nav-list gap-1">
                    <li class="nav-item"><a href="employee_dashboard.php" class="nav-link active">Dashboard</a></li>
                    <li class="nav-item"><a href="employee_profile.php" class="nav-link">Profile</a></li>
                    <li class="nav-item"><a href="employee_leave.php" class="nav-link">Leave</a></li>
                    <li class="nav-item"><a href="employee_attendance.php" class="nav-link">Attendance</a></li>
                    <li class="nav-item"><a href="employee_payslips.php" class="nav-link">Payslips</a></li>
                    <li class="nav-item"><a href="logout.php" class="nav-link">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="content-area">
            <div class="mb-3">
                <h5 class="mb-1">Hi, <?php echo htmlspecialchars($emp['ename']); ?></h5>
                <div class="text-muted-small">Here is your HR overview for today.</div>
            </div>

            <div class="row g-3 g-md-4 mb-4">
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="surface-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="text-muted-small text-uppercase">Leave summary</div>
                                <div class="chip-label mt-1">Annual leave</div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mt-3">
                            <div>
                                <div class="stat-value"><?php echo $leaveSummary['total']; ?></div>
                                <div class="text-muted-small">Total</div>
                            </div>
                            <div>
                                <div class="stat-value text-warning"><?php echo $leaveSummary['used']; ?></div>
                                <div class="text-muted-small">Used</div>
                            </div>
                            <div>
                                <div class="stat-value text-success"><?php echo $leaveSummary['remaining']; ?></div>
                                <div class="text-muted-small">Remaining</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="employee_leave.php" class="text-decoration-none text-primary text-muted-small">
                                View leave details →
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="surface-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="text-muted-small text-uppercase">Today attendance</div>
                                <div class="chip-label mt-1"><?php echo $today; ?></div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="mb-1">Check-in:
                                <strong><?php echo $att['check_in'] ?? '-'; ?></strong>
                            </div>
                            <div class="mb-1">Check-out:
                                <strong><?php echo $att['check_out'] ?? '-'; ?></strong>
                            </div>
                            <div>Hours:
                                <strong><?php echo $att['hours_worked'] ?? '-'; ?></strong>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="employee_attendance.php" class="text-decoration-none text-primary text-muted-small">
                                View attendance history →
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="surface-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="text-muted-small text-uppercase">Latest payslip</div>
                                <div class="chip-label mt-1">Payroll</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <?php if ($payslip): ?>
                                <div class="mb-1">
                                    Period:
                                    <strong><?php echo $payslip['month'].'/'.$payslip['year']; ?></strong>
                                </div>
                                <div class="mb-2">
                                    Net Pay:
                                    <strong><?php echo $payslip['net_pay']; ?></strong>
                                </div>
                                <a class="btn btn-sm btn-primary" href="<?php echo htmlspecialchars($payslip['file_path']); ?>">
                                    View / Download
                                </a>
                            <?php else: ?>
                                <div class="text-muted-small mb-0">No payslip available.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 g-md-4">
                <div class="col-12 col-lg-8">
                    <div class="surface-card p-3 p-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Announcements & events</h6>
                            <span class="text-muted-small">Company news, holidays, birthdays</span>
                        </div>
                        <?php if ($announcements): ?>
                            <?php foreach ($announcements as $a): ?>
                                <div class="border-bottom pb-2 mb-2">
                                    <div class="fw-semibold"><?php echo htmlspecialchars($a['title']); ?></div>
                                    <div class="text-muted-small mb-1">
                                        <?php echo htmlspecialchars($a['start_date']); ?>
                                    </div>
                                    <div class="text-muted-small">
                                        <?php echo nl2br(htmlspecialchars($a['message'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted-small mb-0">No announcements right now.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="surface-card p-3 p-md-4 mb-3">
                        <h6 class="mb-3">Quick actions</h6>
                        <div class="d-grid gap-2">
                            <a href="employee_leave_apply.php" class="btn btn-primary btn-sm">Apply leave</a>
                            <a href="employee_attendance.php" class="btn btn-outline-secondary btn-sm">View attendance</a>
                            <a href="employee_payslips.php" class="btn btn-outline-secondary btn-sm">View payslips</a>
                            <a href="employee_profile.php" class="btn btn-outline-secondary btn-sm">Edit profile</a>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const menuToggle = document.getElementById('menuToggle');
  const sideNav = document.getElementById('sideNav');
  if (menuToggle && sideNav) {
      menuToggle.addEventListener('click', () => {
          sideNav.classList.toggle('open');
      });
  }
</script>
</body>
</html>
