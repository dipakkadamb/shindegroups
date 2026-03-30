<?php
session_start();
require_once 'db.php';

// Role-based access control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'employee') {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR Documents - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/all.min.css">
    <style>
        body { background: #f4f7f6; }
        .sidebar { width: 250px; height: 100vh; position: fixed; background: #2c3e50; color: white; overflow-y: auto; overflow-x: hidden; padding-bottom: 20px; }
        .main-content { margin-left: 250px; padding: 20px; }
        .sidebar-link { color: #bdc3c7; text-decoration: none; padding: 15px 20px; display: block; transition: 0.3s; }
        .sidebar-link:hover, .sidebar-link.active { background: #34495e; color: white; }
        
        /* Document Card Styles */
        .doc-card { border: none; border-radius: 10px; transition: all 0.3s ease; background: white; }
        .doc-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
        .icon-circle { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; font-size: 24px; }
    </style>
</head>
<body>

<div class="sidebar shadow">
    <div class="p-4 text-center border-bottom border-secondary mb-3">
        <h4>HR Admin</h4>
    </div>
    <a href="dashboard.php" class="sidebar-link"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a href="employees_list.php" class="sidebar-link"><i class="fas fa-users me-2"></i> Employee List</a>
    <a href="hr_leaves_pending.php" class="sidebar-link"><i class="fas fa-calendar-alt me-2"></i> Leave Requests</a>
    <a href="employee_register.php" class="sidebar-link"><i class="fas fa-user-plus me-2"></i> Add Employee</a>
    
    <a href="hr_documents.php" class="sidebar-link active bg-primary text-white"><i class="fas fa-folder-open me-2"></i> HR Documents</a>
    
    <a href="logout.php" class="sidebar-link mt-5 text-danger border-top border-secondary"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<div class="main-content">
    <header class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <h3 class="fw-bold text-dark"><i class="fas fa-folder-open text-primary me-2"></i> HR Document Templates</h3>
        <span class="text-muted">Select a document to generate or print</span>
    </header>

    <div class="row g-4">
        <?php
        // Array of all your documents for clean code generation
        $documents = [
            ['title' => 'Appointment Letter', 'file' => 'appointmentLetter.html', 'icon' => 'fa-file-contract', 'color' => 'bg-primary'],
            ['title' => 'Offer Letter', 'file' => 'offerLetter.html', 'icon' => 'fa-envelope-open-text', 'color' => 'bg-success'],
            ['title' => 'Joining Form', 'file' => 'joiningForm.html', 'icon' => 'fa-user-check', 'color' => 'bg-info'],
            ['title' => 'Experience Letter', 'file' => 'experienceLetter.html', 'icon' => 'fa-certificate', 'color' => 'bg-warning'],
            ['title' => 'Relieving Letter', 'file' => 'relievingLetter.html', 'icon' => 'fa-sign-out-alt', 'color' => 'bg-danger'],
            ['title' => 'Increment Form', 'file' => 'incrementForm.html', 'icon' => 'fa-arrow-up', 'color' => 'bg-success'],
            ['title' => 'Appraisal Form', 'file' => 'appraisalForm.html', 'icon' => 'fa-chart-line', 'color' => 'bg-primary'],
            ['title' => 'Expense Form', 'file' => 'expenceForm.html', 'icon' => 'fa-receipt', 'color' => 'bg-secondary'],
            ['title' => 'Internship Certificate', 'file' => 'intershipCertificate.html', 'icon' => 'fa-award', 'color' => 'bg-warning'],
            ['title' => 'Blank Letterhead', 'file' => 'blankLetterHead.html', 'icon' => 'fa-file-alt', 'color' => 'bg-dark']
        ];

        foreach ($documents as $doc): ?>
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="card doc-card shadow-sm h-100 p-3 text-center border-0">
                    <div class="card-body d-flex flex-column">
                        <div class="icon-circle text-white <?php echo $doc['color']; ?> shadow-sm">
                            <i class="fas <?php echo $doc['icon']; ?>"></i>
                        </div>
                        <h6 class="card-title fw-bold text-dark mb-3"><?php echo $doc['title']; ?></h6>
                        <div class="mt-auto">
                            <a href="<?php echo $doc['file']; ?>" target="_blank" class="btn btn-outline-primary btn-sm w-100 rounded-pill fw-bold">
                                Open Document <i class="fas fa-external-link-alt ms-1 text-xs"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>