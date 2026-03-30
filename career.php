<?php
// careers_cards.php  – Single PHP file with job profile cards (role, qualification, experience, description)

// DB connection (adjust credentials or include your db.php)
$host = 'localhost';
$db   = 'hrms_db';
$user = 'root';
$pass = 'Admin@1234!';
$dsn  = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die('Database connection failed'.htmlspecialchars($e->getMessage()));
}

// Fetch open jobs
$sql = "SELECT id, title, job_role, qualification, experience, description, location, employment_type, created_at
        FROM jobs
        WHERE status = 'Open'
        ORDER BY created_at DESC";
$stmt = $pdo->query($sql);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Careers – Job Openings</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Optional: Bootstrap icons/fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@500;600&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Ubuntu', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background: #f3f4f6;
    }
    .page-wrapper {
      max-width: 1200px;
      margin: 20px auto 40px;
      padding: 0 15px;
    }
    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      margin-bottom: 18px;
    }
    .page-title {
      font-family: 'Barlow', sans-serif;
      font-size: 24px;
      font-weight: 600;
      color: #111827;
    }
    .page-subtitle {
      font-size: 13px;
      color: #6b7280;
    }
    .btn-primary {
      background: linear-gradient(135deg, #0ea5e9, #1d4ed8);
      border: none;
      color: #fff;
      padding: 8px 18px;
      border-radius: 999px;
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-primary:hover {
      background: linear-gradient(135deg, #0284c7, #1e40af);
    }

    .jobs-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 15px;
      margin-top: 10px;
    }
    .job-card {
      background: #ffffff;
      border-radius: 14px;
      padding: 14px 16px;
      box-shadow: 0 2px 8px rgba(15,23,42,0.08);
      border: 1px solid #e5e7eb;
      display: flex;
      flex-direction: column;
      gap: 10px;
      transition: transform .15s, box-shadow .15s, border-color .15s;
      position: relative;
      overflow: hidden;
    }
    .job-card::before {
      content: "";
      position: absolute;
      inset: 0;
      background: radial-gradient(circle at top right, rgba(59,130,246,0.12), transparent 55%);
      opacity: 0;
      transition: opacity .2s;
    }
    .job-card:hover::before {
      opacity: 1;
    }
    .job-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 18px rgba(15,23,42,0.15);
      border-color: #c7d2fe;
    }
    .job-header {
      display: flex;
      justify-content: space-between;
      align-items: baseline;
      gap: 8px;
    }
    .job-title {
      font-size: 18px;
      font-weight: 600;
      color: #111827;
      margin: 0;
    }
    .job-tag {
      font-size: 12px;
      padding: 3px 8px;
      border-radius: 999px;
      background: #eff6ff;
      color: #1d4ed8;
      white-space: nowrap;
    }
    .job-body {
      display: flex;
      flex-direction: column;
      gap: 6px;
      font-size: 13px;
      color: #374151;
    }
    .job-row {
      display: flex;
      flex-direction: column;
    }
    .job-row .label {
      font-weight: 600;
      font-size: 11px;
      color: #6b7280;
      text-transform: uppercase;
      letter-spacing: .05em;
    }
    .job-row .value {
      margin-top: 2px;
      white-space: pre-line;
    }
    .job-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 6px;
      font-size: 11px;
      color: #6b7280;
    }
    .job-footer .source {
      padding: 3px 8px;
      border-radius: 999px;
      background: #f3f4f6;
      color: #4b5563;
    }
    .btn-apply {
      border: none;
      border-radius: 999px;
      padding: 6px 14px;
      font-size: 12px;
      background: linear-gradient(135deg, #0ea5e9, #1d4ed8);
      color: #ffffff;
      cursor: pointer;
    }
    .btn-apply:hover {
      background: linear-gradient(135deg, #0284c7, #1e40af);
    }
    .empty-box {
      margin-top: 20px;
      background: #fff;
      border-radius: 12px;
      padding: 24px 16px;
      text-align: center;
      color: #6b7280;
      box-shadow: 0 2px 8px rgba(15,23,42,0.08);
    }
    @media (max-width: 576px) {
      .page-header {
        flex-direction: column;
        align-items: flex-start;
      }
      .job-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }
  </style>
</head>
<body>

<div class="page-wrapper">
  <div class="page-header">
    <div>
      <div class="page-title">Job Openings</div>
      <div class="page-subtitle">View active job profiles – role, qualification, experience & description.</div>
    </div>
    <a href="job_post_new.php" class="btn-primary">
      <span>+ Post New Job</span>
    </a>
  </div>

  <?php if (count($jobs) === 0): ?>
    <div class="empty-box">
      No open jobs found. Use “Post New Job” to add a new opening.
    </div>
  <?php else: ?>
    <div class="jobs-grid">
      <?php foreach ($jobs as $job): ?>
        <article class="job-card">
          <header class="job-header">
            <h3 class="job-title"><?= htmlspecialchars($job['title']) ?></h3>
            <span class="job-tag">
              <?= htmlspecialchars($job['employment_type'] ?? 'Full-time') ?>
              · <?= htmlspecialchars($job['location'] ?: 'Pune, Maharashtra') ?>
            </span>
          </header>

          <section class="job-body">
            <div class="job-row">
              <span class="label">Job Role</span>
              <span class="value"><?= nl2br(htmlspecialchars($job['job_role'] ?? 'Not specified')) ?></span>
            </div>

            <div class="job-row">
              <span class="label">Qualification</span>
              <span class="value"><?= nl2br(htmlspecialchars($job['qualification'] ?? 'Not specified')) ?></span>
            </div>

            <div class="job-row">
              <span class="label">Experience</span>
              <span class="value"><?= nl2br(htmlspecialchars($job['experience'] ?? 'Freshers can apply')) ?></span>
            </div>

            <div class="job-row">
              <span class="label">Description</span>
              <span class="value"><?= nl2br(htmlspecialchars($job['description'] ?? 'Details will be shared during discussion.')) ?></span>
            </div>
          </section>

          <footer class="job-footer">
            <div>
              Posted: <?= htmlspecialchars(date('d M Y', strtotime($job['created_at']))) ?>
            </div>
            <div class="source">HRMS · Internal</div>
          </footer>

          <div style="margin-top:6px; text-align:right;">
            <button class="btn-apply" type="button">
              View Details / Apply
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

</body>
</html>
