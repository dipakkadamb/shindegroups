<?php 
require_once __DIR__ . '/logic/contact_logic.php'; 

function getAvatarColor($name) {
    $colors = ['#f87171', '#fb923c', '#fbbf24', '#34d399', '#60a5fa', '#818cf8', '#a78bfa', '#f472b6'];
    return $colors[strlen($name) % count($colors)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CRM Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
<script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<?php if ($locked): ?>
    <div class="lock-wrapper">
        <div class="lock-card">
            <div class="lock-icon"><i class="ph-fill ph-lock-key"></i></div>
            <h2 style="margin-bottom:10px">Secure Access</h2>
            <p style="color:#64748b; margin-bottom:25px">Enter PIN to view contacts</p>
            
            <?php if($errorMsg): ?>
                <div style="color:#dc2626; background:#fee2e2; padding:10px; border-radius:8px; margin-bottom:15px; font-size:14px;">
                    <?= $errorMsg ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="password" name="auth_pin" class="pin-input" placeholder="••••" autofocus required>
                <button type="submit" class="btn-unlock">Unlock System</button>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="app-container">
        
        <aside class="sidebar">
            <div class="brand">
                <div class="logo-square">C</div>
                <span>CRM v1.0</span>
            </div>
            <nav class="nav-links">
                <a href="index.php" class="nav-item active">
                    <span class="icon">👥</span> All Contacts
                </a>
                <a href="#" onclick="openModal('add')" class="nav-item">
                    <span class="icon">➕</span> Add New
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="?logout=true" style="color:#ef4444; text-decoration:none; display:flex; align-items:center; gap:8px;">
                    <i class="ph-bold ph-sign-out"></i> Logout
                </a>
            </div>
        </aside>

        <main class="main-content">
            
            <header class="top-bar">
                <h2>Contacts Directory</h2>
                <div class="user-profile">
                    <div class="avatar" style="background:var(--primary)">A</div>
                </div>
            </header>

            <?php if($successMsg): ?>
                <div class="alert success"><?= htmlspecialchars($successMsg) ?></div>
            <?php endif; ?>
            <?php if(!empty($errors)): ?>
                <div class="alert error"><?= htmlspecialchars($errors[0]) ?></div>
            <?php endif; ?>

            <div class="toolbar">
                <form method="get" class="search-box">
                    <input type="text" name="q" placeholder="Search by name, phone..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit">Search</button>
                </form>
                <button class="btn-primary" onclick="openModal('add')">+ Add Contact</button>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Company</th>
                                <th>Contact</th>
                                <th>Message</th>
                                <th style="text-align:right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($contacts) > 0): ?>
                                <?php foreach($contacts as $c): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($c['name']) ?></div>
                                        <small style="color:#888">ID: <?= $c['id'] ?></small>
                                    </td>
                                    <td><span class="badge"><?= htmlspecialchars($c['company']) ?></span></td>
                                    <td>
                                        <div><?= htmlspecialchars($c['phone']) ?></div>
                                        <small><?= htmlspecialchars($c['email']) ?></small>
                                    </td>
                                    
                                    <td class="truncate" 
                                        data-msg="<?= htmlspecialchars($c['message']) ?>" 
                                        onmousemove="showTooltip(event, this)" 
                                        onmouseleave="hideTooltip()">
                                        <?= htmlspecialchars(substr($c['message'], 0, 30)) ?><?= strlen($c['message']) > 30 ? '...' : '' ?>
                                    </td>
                                    
                                    <td style="text-align:right">
                                        <button class="btn-sm edit-btn" 
                                            onclick='openModal("edit", <?= json_encode($c) ?>)'>Edit</button>
                                        
                                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this contact?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                            <button type="submit" class="btn-sm delete-btn">Del</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align:center; padding:20px;">No records found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if($totalPages > 1): ?>
                <div class="pagination-wrapper">
                    <div class="pagination">
                        <?php if($page > 1): ?>
                            <a href="?page=<?= $page-1 ?>&q=<?= urlencode($search) ?>" class="page-link prev"><i class="ph-bold ph-caret-left"></i></a>
                        <?php else: ?>
                            <span class="page-link disabled"><i class="ph-bold ph-caret-left"></i></span>
                        <?php endif; ?>

                        <?php for($i=1; $i<=$totalPages; $i++): ?>
                            <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>" class="page-link <?= $i==$page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <span class="page-dots">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if($page < $totalPages): ?>
                            <a href="?page=<?= $page+1 ?>&q=<?= urlencode($search) ?>" class="page-link next"><i class="ph-bold ph-caret-right"></i></a>
                        <?php else: ?>
                            <span class="page-link disabled"><i class="ph-bold ph-caret-right"></i></span>
                        <?php endif; ?>
                    </div>
                    <div class="pagination-info">Page <?= $page ?> of <?= $totalPages ?></div>
                </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <div id="appModal" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Contact</h3>
                <button onclick="closeModal()" class="close-x">&times;</button>
            </div>
            <form method="post">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="contactId" value="">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" id="name" required>
                </div>
                <div class="form-group">
                    <label>Company</label>
                    <input type="text" name="company" id="company" required>
                </div>
                <div class="row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" id="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="email">
                    </div>
                </div>
                <div class="form-group">
                    <label>Message/Notes</label>
                    <textarea name="message" id="message" rows="3"></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" onclick="closeModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save Contact</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="tooltip" class="hover-popup"></div>

    <script src="assets/script.js"></script>
<?php endif; ?>
</body>
</html>