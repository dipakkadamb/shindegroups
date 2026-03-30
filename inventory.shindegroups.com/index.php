<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shinde Inventory Pro - Industrial Stock Management System</title>
    <meta name="description" content="Real-time inventory management dashboard for CT Stock, L&T, and Schneider assets. Track quantity, value, and vendor data efficiently with Shinde Inventory Pro.">
    <meta name="keywords" content="Inventory Management, Stock Tracking, L&T Stock, Schneider Electric, Asset Management, Warehouse Dashboard, PHP Inventory System">
    <meta name="author" content="Shinde Groups">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://yourdomain.com/inventory">

    <meta property="og:title" content="Shinde Inventory Pro Dashboard">
    <meta property="og:description" content="Manage industrial assets and stock levels efficiently. View real-time analytics for L&T and Schneider stocks.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://yourdomain.com/inventory">
    <meta property="og:image" content="https://yourdomain.com/assets/dashboard-preview.jpg">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://cdn.jsdelivr.net">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "Shinde Inventory Pro",
      "applicationCategory": "BusinessApplication",
      "operatingSystem": "Web Browser",
      "description": "A web-based inventory management system for tracking industrial electrical stock.",
      "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "INR"
      }
    }
    </script>

    <style>
        :root {
            --primary: #6366f1;
            --bg-body: #f1f5f9;
            --surface: #ffffff;
            --border: #e2e8f0;
            --sidebar-w: 260px;
        }

        body { font-family: 'Inter', sans-serif; background-color: var(--bg-body); color: #0f172a; font-size: 14px; overflow-x: hidden; }

        /* SIDEBAR */
        .sidebar { width: var(--sidebar-w); height: 100vh; position: fixed; top: 0; left: 0; background: var(--surface); border-right: 1px solid var(--border); z-index: 1000; transition: transform 0.3s; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; margin: 4px 16px; border-radius: 8px; color: #64748b; font-weight: 500; cursor: pointer; transition: 0.2s; }
        .nav-link:hover { background: #f8fafc; color: #0f172a; }
        .nav-link.active { background: #e0e7ff; color: var(--primary); font-weight: 600; }

        /* MAIN WRAPPER */
        /* Changed to allow for semantic main tag */
        .main-wrapper { margin-left: var(--sidebar-w); padding: 24px; transition: margin-left 0.3s; min-height: 100vh; }

        /* FLOWCHART PIPELINE CSS */
        .flow-container { display: flex; justify-content: space-between; gap: 20px; position: relative; margin-bottom: 30px; }
        .flow-step { flex: 1; background: #fff; padding: 20px; border-radius: 12px; border: 1px solid var(--border); position: relative; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); text-align: center; }
        .flow-step:not(:last-child)::after {
            content: "→"; position: absolute; right: -25px; top: 50%; transform: translateY(-50%);
            font-size: 24px; color: #cbd5e1; font-weight: bold; z-index: 10;
        }
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); } .sidebar.active { transform: translateX(0); }
            .main-wrapper { margin-left: 0; padding: 16px; }
            .flow-container { flex-direction: column; gap: 10px; }
            .flow-step:not(:last-child)::after { content: "↓"; right: 50%; top: auto; bottom: -25px; transform: translateX(50%); }
        }

        /* CARDS & TABLES */
        .card-lite { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 20px; height: 100%; }
        .table-responsive { border-radius: 12px; border: 1px solid var(--border); background: var(--surface); }
        .table-lite { margin-bottom: 0; width: 100%; border-collapse: collapse; }
        .table-lite th { background: #f9fafb; color: #64748b; font-size: 11px; text-transform: uppercase; padding: 12px 15px; font-weight: 600; text-align: left; }
        .table-lite td { padding: 12px 15px; border-bottom: 1px solid var(--border); vertical-align: middle; color: #0f172a; }

        /* COMPONENTS */
        .btn-icon { width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; border: 1px solid transparent; background: transparent; color: #64748b; cursor: pointer; transition: 0.2s; }
        .btn-icon:hover { background: #f1f5f9; color: #0f172a; }
        .input-lite { background: #fff; border: 1px solid var(--border); border-radius: 8px; padding: 10px 14px; width: 100%; outline: none; }
        
        .fab { position: fixed; bottom: 30px; right: 30px; width: 56px; height: 56px; background: var(--primary); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.4); border: none; z-index: 1040; transition: transform 0.2s; }
        .fab:hover { transform: translateY(-2px); }
        .overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.3); z-index: 999; display: none; backdrop-filter: blur(2px); }
        .overlay.active { display: block; }
    </style>
</head>
<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<nav class="sidebar" id="sidebar" aria-label="Main Navigation">
    <div class="p-4 mb-2 d-flex align-items-center gap-2">
        <div class="bg-primary rounded-2 d-flex align-items-center justify-content-center text-white" style="width:32px;height:32px;"><i class="bi bi-box-seam-fill"></i></div>
        <h6 class="mb-0 fw-bold">Shinde Groups</h6>
    </div>
    <div class="px-2">
        <div class="nav-link active" onclick="switchTable('ct', this)" role="button"><i class="bi bi-hdd-network"></i> CT Stock</div>
        <div class="nav-link" onclick="switchTable('lt', this)" role="button"><i class="bi bi-buildings"></i> L&T Stock</div>
        <div class="nav-link" onclick="switchTable('schneider', this)" role="button"><i class="bi bi-lightning-charge"></i> Schneider</div>
    </div>
</nav>

<main class="main-wrapper">
    <header class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mb-0 fw-bold text-dark h4" id="pageTitle">CT Stock</h1>
            <p class="text-muted small mb-0">Inventory Overview & Analytics</p>
        </div>
        <div class="d-none d-md-block" style="width: 250px;">
            <input type="text" id="searchInput" class="input-lite" placeholder="Search product, catalog or vendor..." aria-label="Search Inventory">
        </div>
        <button class="btn btn-light d-md-none border" onclick="toggleSidebar()" aria-label="Toggle Menu"><i class="bi bi-list"></i></button>
    </header>

    <section aria-label="Stock Flow Statistics">
        <h6 class="text-uppercase text-muted fw-bold small mb-3 letter-spacing-1">Stock Flow & Health</h6>
        <div class="flow-container">
            <div class="flow-step">
                <div class="text-muted small fw-bold mb-1">UNIQUE ITEMS</div>
                <div class="display-6 fw-bold text-dark" id="statTotal">0</div>
                <div class="small text-secondary">SKUs in Database</div>
            </div>
            <div class="flow-step">
                <div class="text-primary small fw-bold mb-1">TOTAL QUANTITY</div>
                <div class="display-6 fw-bold text-primary" id="statQty">0</div>
                <div class="small text-primary text-opacity-75">Physical Units</div>
            </div>
            <div class="flow-step">
                <div class="text-success small fw-bold mb-1">INVENTORY VALUE</div>
                <div class="display-6 fw-bold text-success" id="statValue">0</div>
                <div class="small text-success text-opacity-75">Total Asset Worth</div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4" aria-label="Analytics Charts">
        <div class="col-md-4">
            <div class="card-lite">
                <div class="d-flex justify-content-between mb-2"><small class="fw-bold text-muted">VENDOR SHARE</small></div>
                <div style="height: 180px;"><canvas id="vendorChart" aria-label="Vendor distribution chart" role="img"></canvas></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-lite">
                <div class="d-flex justify-content-between mb-2"><small class="fw-bold text-muted">STOCK HEALTH</small></div>
                <div style="height: 180px; display:flex; justify-content:center;"><canvas id="healthChart" aria-label="Stock health status chart" role="img"></canvas></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-lite">
                <div class="d-flex justify-content-between mb-2"><small class="fw-bold text-muted">HIGH VALUE ASSETS</small></div>
                <div style="height: 180px;"><canvas id="valueChart" aria-label="High value assets chart" role="img"></canvas></div>
            </div>
        </div>
    </section>

    <section aria-label="Inventory Records">
        <h6 class="text-uppercase text-muted fw-bold small mb-2 letter-spacing-1">Detailed Records</h6>
        <div class="table-responsive">
            <table class="table-lite">
                <thead>
                    <tr>
                        <th style="width: 25%" id="thName">Product Details</th>
                        <th style="width: 15%" id="thID">Catalog</th>
                        <th style="width: 15%">Vendor</th>
                        <th style="width: 15%" class="text-center">Stock</th>
                        <th style="width: 15%" class="text-end">Unit Price</th>
                        <th style="width: 15%" class="text-end">Total Value</th>
                        <th style="width: 10%" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody id="tableBody"></tbody>
            </table>
            <div id="emptyState" class="text-center py-5 d-none"><p class="text-muted small">No items found.</p></div>
            <noscript>
                <div class="p-4 text-center">
                    <p>JavaScript is required to view the live inventory. Please enable JavaScript or contact the administrator for a stock report.</p>
                </div>
            </noscript>
        </div>
    </section>
</main>

<button class="fab" onclick="openAddModal()" aria-label="Add New Item"><i class="bi bi-plus-lg fs-4"></i></button>

<div class="modal fade" id="itemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header"><h6 class="modal-title fw-bold" id="modalTitle">Add Item</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <form id="itemForm">
                    <input type="hidden" name="id" id="itemId"><input type="hidden" name="action_type" id="actionType" value="add">
                    <div class="row g-3">
                        <div class="col-12"><label for="itemName" class="small fw-bold text-muted mb-1">Product Details</label><input type="text" name="name" id="itemName" class="input-lite" required></div>
                        <div class="col-6"><label for="itemIdentity" class="small fw-bold text-muted mb-1">Catalog/Serial</label><input type="text" name="identity" id="itemIdentity" class="input-lite" required></div>
                        <div class="col-6"><label for="itemVendor" class="small fw-bold text-muted mb-1">Vendor</label><input type="text" name="vendor" id="itemVendor" class="input-lite"></div>
                        <div class="col-6"><label for="itemQty" class="small fw-bold text-muted mb-1">Qty</label><input type="number" name="quantity" id="itemQty" class="input-lite" value="1"></div>
                        <div class="col-6"><label for="itemPrice" class="small fw-bold text-muted mb-1">Price (₹)</label><input type="number" step="0.01" name="price" id="itemPrice" class="input-lite" required></div>
                        <div class="col-12"><label for="itemDesc" class="small fw-bold text-muted mb-1">Desc</label><textarea name="description" id="itemDesc" class="input-lite" rows="2"></textarea></div>
                        <div class="col-12 mt-3"><button type="submit" class="btn btn-primary w-100 py-2 rounded-3 fw-bold">Save</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="stockModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <h6 class="fw-bold mb-1" id="stockActionTitle">Update Stock</h6>
                <p class="text-muted small mb-3" id="stockActionDesc">Enter quantity</p>
                <input type="number" id="stockQtyInput" class="input-lite text-center fs-5 mb-3 fw-bold" value="1" min="1" aria-label="Stock Quantity">
                <input type="hidden" id="stockItemId"><input type="hidden" id="stockActionType">
                <div class="d-flex gap-2"><button class="btn btn-light w-50 btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary w-50 btn-sm" onclick="submitStockUpdate()">Confirm</button></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-2"><i class="bi bi-trash fs-1"></i></div>
                <h6 class="fw-bold">Delete Item?</h6>
                <p class="text-muted small mb-3">Cannot be undone.</p>
                <input type="hidden" id="deleteItemId">
                <div class="d-flex gap-2"><button class="btn btn-light w-50 btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger w-50 btn-sm" onclick="submitDelete()">Delete</button></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ... (Keep your existing JavaScript logic here exactly as it is) ...
let currentType = 'ct';
let inventoryData = [];
let vendorChart, healthChart, valueChart;

const uiConfig = {
    'ct': { title: 'CT Stock', name: 'Product Details', id: 'Catalog/Serial' },
    'lt': { title: 'L&T Stock', name: 'Product Details', id: 'Catalog' },
    'schneider': { title: 'Schneider Stock', name: 'Product Details', id: 'Catalog' }
};

document.addEventListener('DOMContentLoaded', () => {
    loadData();
    document.getElementById('searchInput').addEventListener('input', (e) => filterData(e.target.value));
});

function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); document.getElementById('overlay').classList.toggle('active'); }

function switchTable(type, el) {
    currentType = type;
    document.querySelectorAll('.nav-link').forEach(n => n.classList.remove('active'));
    el.classList.add('active');
    const conf = uiConfig[type];
    document.getElementById('pageTitle').innerText = conf.title;
    document.getElementById('thName').innerText = conf.name;
    document.getElementById('thID').innerText = conf.id;
    if(window.innerWidth < 992) toggleSidebar();
    loadData();
}

function loadData() {
    fetch(`api.php?action=fetch&type=${currentType}`).then(r => r.json()).then(data => {
        if(data.error) { alert(data.error); return; }
        inventoryData = data;
        renderTable(data);
        updateStats(data);
        initCharts(data);
    });
}

function renderTable(data) {
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    if(data.length === 0) { document.getElementById('emptyState').classList.remove('d-none'); return; }
    document.getElementById('emptyState').classList.add('d-none');
    
    // Using the slice(0, 10) logic from your previous request
    data.slice(0, 10).forEach(item => {
        const uPrice = parseFloat(item.price || 0).toLocaleString('en-IN');
        const tVal = parseFloat(item.total_amount || 0).toLocaleString('en-IN');
        const row = `
        <tr>
            <td><div class="fw-bold text-dark text-truncate" style="max-width:180px;" title="${item.name}">${item.name}</div><div class="small text-muted text-truncate" style="max-width:180px;">${item.description || ''}</div></td>
            <td><span class="badge bg-light text-dark border fw-normal">${item.identity}</span></td>
            <td><div class="text-muted small text-truncate">${item.vendor || '-'}</div></td>
            <td>
                <div class="d-flex align-items-center justify-content-center gap-1">
                    <button class="btn-icon btn-sm" onclick="openStockModal(${item.id}, 'minus', '${item.name}')" aria-label="Decrease Stock"><i class="bi bi-dash"></i></button>
                    <span class="fw-bold mx-1" style="min-width:30px; text-align:center;">${item.quantity}</span>
                    <button class="btn-icon btn-sm" onclick="openStockModal(${item.id}, 'add', '${item.name}')" aria-label="Increase Stock"><i class="bi bi-plus"></i></button>
                </div>
            </td>
            <td class="text-end">₹${uPrice}</td>
            <td class="text-end fw-bold text-success">₹${tVal}</td>
            <td class="text-center">
                <button class="btn-icon edit" onclick="openEditModal(${item.id})" aria-label="Edit Item"><i class="bi bi-pencil-fill" style="font-size:12px;"></i></button>
                <button class="btn-icon delete" onclick="openDeleteModal(${item.id})" aria-label="Delete Item"><i class="bi bi-trash-fill" style="font-size:12px;"></i></button>
            </td>
        </tr>`;
        tbody.innerHTML += row;
    });
}

function updateStats(data) {
    document.getElementById('statTotal').innerText = data.length;
    const qty = data.reduce((s, i) => s + parseInt(i.quantity), 0);
    document.getElementById('statQty').innerText = qty.toLocaleString();
    const val = data.reduce((s, i) => s + parseFloat(i.total_amount), 0);
    document.getElementById('statValue').innerText = "₹" + (val/1000).toFixed(1) + "k";
}

function initCharts(data) {
    const vendors = {};
    data.forEach(i => { const v = i.vendor || 'Unknown'; vendors[v] = (vendors[v]||0) + 1; });
    const vLabels = Object.keys(vendors).slice(0, 5);
    const vData = Object.values(vendors).slice(0, 5);

    const ctxVendor = document.getElementById('vendorChart').getContext('2d');
    if(vendorChart) vendorChart.destroy();
    vendorChart = new Chart(ctxVendor, {
        type: 'bar',
        data: { labels: vLabels, datasets: [{ label: 'Items', data: vData, backgroundColor: '#6366f1', borderRadius: 4, barThickness: 20 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { display: false }, x: { grid: { display: false } } } }
    });

    const lowStock = data.filter(i => i.quantity < 5).length;
    const goodStock = data.length - lowStock;
    const ctxHealth = document.getElementById('healthChart').getContext('2d');
    if(healthChart) healthChart.destroy();
    healthChart = new Chart(ctxHealth, {
        type: 'doughnut',
        data: { labels: ['Good', 'Low (<5)'], datasets: [{ data: [goodStock, lowStock], backgroundColor: ['#10b981', '#ef4444'], borderWidth: 0 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '75%', plugins: { legend: { position: 'right', labels: { boxWidth: 10 } } } }
    });

    const topVal = [...data].sort((a,b) => b.total_amount - a.total_amount).slice(0, 5);
    const ctxVal = document.getElementById('valueChart').getContext('2d');
    if(valueChart) valueChart.destroy();
    valueChart = new Chart(ctxVal, {
        type: 'bar',
        data: { labels: topVal.map(i => i.name.substring(0,8)+'...'), datasets: [{ label: 'Value', data: topVal.map(i => i.total_amount), backgroundColor: '#8b5cf6', borderRadius: 4 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { display: false }, y: { grid: { display: false } } } }
    });
}

const itemModal = new bootstrap.Modal(document.getElementById('itemModal'));
const stockModal = new bootstrap.Modal(document.getElementById('stockModal'));
const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

function openAddModal() { document.getElementById('itemForm').reset(); document.getElementById('actionType').value='add'; document.getElementById('modalTitle').innerText='Add Item'; document.getElementById('itemQty').disabled=false; itemModal.show(); }
function openEditModal(id) { const i=inventoryData.find(x=>x.id==id); if(!i)return; document.getElementById('itemId').value=i.id; document.getElementById('actionType').value='edit'; document.getElementById('itemName').value=i.name; document.getElementById('itemIdentity').value=i.identity; document.getElementById('itemVendor').value=i.vendor; document.getElementById('itemQty').value=i.quantity; document.getElementById('itemQty').disabled=true; document.getElementById('itemPrice').value=i.price; document.getElementById('itemDesc').value=i.description; document.getElementById('modalTitle').innerText='Edit Details'; itemModal.show(); }
document.getElementById('itemForm').addEventListener('submit', function(e){ e.preventDefault(); const fd=new FormData(this); const a=document.getElementById('actionType').value; fetch(`api.php?action=${a}&type=${currentType}`, {method:'POST', body:fd}).then(r=>r.json()).then(res=>{ if(res.success){ itemModal.hide(); loadData(); } else { alert(res.error); } }); });
function openStockModal(id,a,n) { document.getElementById('stockItemId').value=id; document.getElementById('stockActionType').value=a; document.getElementById('stockQtyInput').value=1; const t=document.getElementById('stockActionTitle'); const d=document.getElementById('stockActionDesc'); if(a==='add'){t.innerText="Add Stock"; t.className="fw-bold text-success mb-1"; d.innerText="Adding to: "+n;} else {t.innerText="Use Stock"; t.className="fw-bold text-danger mb-1"; d.innerText="Removing: "+n;} stockModal.show(); }
function submitStockUpdate() { const id=document.getElementById('stockItemId').value; const a=document.getElementById('stockActionType').value; const q=parseInt(document.getElementById('stockQtyInput').value); if(q<=0)return; const c=a==='add'?q:-q; fetch(`api.php?action=update_qty&type=${currentType}`, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:id, change:c})}).then(r=>r.json()).then(res=>{ if(res.success){ stockModal.hide(); loadData(); } }); }
function openDeleteModal(id) { document.getElementById('deleteItemId').value=id; deleteModal.show(); }
function submitDelete() { const id=document.getElementById('deleteItemId').value; fetch(`api.php?action=delete&type=${currentType}`, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:id})}).then(r=>r.json()).then(res=>{ if(res.success){ deleteModal.hide(); loadData(); } }); }

function filterData(t) { 
    t=t.toLowerCase(); 
    if(!t){renderTable(inventoryData.slice(0,10)); return;} 
    renderTable(inventoryData.filter(i => 
        (i.name && i.name.toLowerCase().includes(t)) || 
        (i.identity && i.identity.toLowerCase().includes(t)) || 
        (i.vendor && i.vendor.toLowerCase().includes(t))
    )); 
}
</script>
</body>
</html>