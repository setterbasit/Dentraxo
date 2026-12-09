<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

include "config/db.php";

// Search
$search = "";
$where = "WHERE 1=1";
if(isset($_GET['search']) && $_GET['search'] != ""){
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where .= " AND (c.claim_id LIKE '%$search%'
                OR c.insurance LIKE '%$search%'
                OR c.status LIKE '%$search%'
                OR c.denial_reason LIKE '%$search%'
                OR c.assigned_to LIKE '%$search%'
                OR CONCAT(p.first_name,' ',p.last_name) LIKE '%$search%')";
}

// Status filter
$status_filter = "";
if(isset($_GET['status']) && $_GET['status'] != ""){
    $status_filter = mysqli_real_escape_string($conn, $_GET['status']);
    $where .= " AND c.status='$status_filter'";
}

// Fetch claims with patient name
$query = "SELECT c.*, CONCAT(p.first_name,' ',p.last_name) as patient_name
          FROM claims c
          LEFT JOIN patients p ON c.patient_id = p.patient_id
          $where
          ORDER BY c.created_at DESC";
$result = mysqli_query($conn, $query);
$total = mysqli_num_rows($result);

// Stats from DB
$total_claims   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as cnt FROM claims"))['cnt'];
$pending        = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as cnt FROM claims WHERE status='Pending'"))['cnt'];
$denied         = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as cnt FROM claims WHERE status='Denied'"))['cnt'];
$approved       = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as cnt FROM claims WHERE status='Approved'"))['cnt'];
$in_progress    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as cnt FROM claims WHERE status='In Progress'"))['cnt'];
$total_amount   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(amount) as total FROM claims"))['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head><link rel=icon type=image/png href=img/favicon.png?v=6>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Claims | Dentraxo</title>
<link rel="stylesheet" href="css/dashboard.css?v=12">
<style>
.claims-wrap{ padding:15px; overflow:auto; height:calc(100vh - 130px); }
.stats-row{ display:flex; gap:10px; margin-bottom:15px; flex-wrap:wrap; }
.stat-card{ background:#fff; border:1px solid #ccc; border-radius:6px; padding:10px 18px; text-align:center; min-width:110px; flex:1; }
.stat-card h3{ font-size:22px; margin:0; }
.stat-card p{ font-size:11px; color:#666; margin:0; }
.top-bar{ display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; }
.filter-row{ display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.filter-row input{ padding:7px 12px; border:1px solid #ccc; border-radius:4px; width:220px; font-size:13px; }
.filter-row select{ padding:7px 12px; border:1px solid #ccc; border-radius:4px; font-size:13px; }
.filter-row button{ padding:7px 14px; background:#2563eb; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:13px; }
.filter-row a{ padding:7px 12px; background:#6b7280; color:#fff; border-radius:4px; text-decoration:none; font-size:13px; }
.btn-import{ padding:7px 14px; background:#16a34a; color:#fff; border-radius:4px; text-decoration:none; font-size:13px; margin-left:10px; display:inline-block; }
.table-wrap{ background:#fff; border:1px solid #ccc; border-radius:6px; overflow:hidden; }
table{ width:100%; border-collapse:collapse; font-size:13px; }
thead tr{ background:linear-gradient(#dcecff,#bdd7f4); }
th{ padding:10px 12px; text-align:left; border:1px solid #97b3d6; font-weight:bold; white-space:nowrap; }
td{ padding:9px 12px; border:1px solid #e0e0e0; }
tr:nth-child(even){ background:#fafafa; }
tr:hover{ background:#fff6c7; }
.badge{ padding:3px 10px; border-radius:12px; font-size:11px; font-weight:bold; white-space:nowrap; }
.badge-pending{ background:#fef9c3; color:#854d0e; }
.badge-denied{ background:#fee2e2; color:#dc2626; }
.badge-approved{ background:#dcfce7; color:#16a34a; }
.badge-progress{ background:#dbeafe; color:#2563eb; }
.btn-view{ padding:4px 10px; background:#2563eb; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:12px; }
.btn-edit{ padding:4px 10px; background:#d97706; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:12px; }
.btn-save{ padding:4px 10px; background:#16a34a; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:12px; }
.btn-cancel{ padding:4px 10px; background:#6b7280; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:12px; }
.no-data{ text-align:center; padding:40px; color:#888; font-size:15px; }
.amount{ font-weight:bold; color:#16a34a; }

/* Inline edit mode - Salesforce style */
tr.editing{ background:#fff9e0 !important; box-shadow: inset 0 0 0 2px #f59e0b; }
tr.editing td{ padding:6px 8px; }
.edit-input{ width:100%; padding:5px 7px; border:1px solid #f59e0b; border-radius:4px; font-size:12px; box-sizing:border-box; background:#fff; }
.edit-select{ width:100%; padding:5px 7px; border:1px solid #f59e0b; border-radius:4px; font-size:12px; box-sizing:border-box; background:#fff; }
.static-val{ display:block; }
.saving-spinner{ font-size:11px; color:#d97706; }
.row-msg{ font-size:11px; margin-top:3px; }
.row-msg.error{ color:#dc2626; }
.row-msg.success{ color:#16a34a; }
</style>
</head>
<body>
<div class="application">

<!-- TITLE BAR -->
<div class="titlebar">
    <div class="title-left">
        <img src="img/logo.png?v=1794843669" alt="Logo" class="logo">
    </div>
    <div class="title-right"><?php include __DIR__."/break_widget.php"; ?>
        Logged User : <b><?php echo $_SESSION['username']; ?></b> |
        <a href="logout.php">Logout</a>
    </div>
</div>

<!-- MENU BAR -->
<div class="menubar">
    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="claims.php">Claims</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php">Logout</a>
</div>

<!-- MAIN CONTENT -->
<div class="claims-wrap">

    <h2 style="margin-bottom:12px;color:#2b67b0;">Claims Management</h2>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card">
            <h3 style="color:#2b67b0;"><?php echo $total_claims; ?></h3>
            <p>Total Claims</p>
        </div>
        <div class="stat-card">
            <h3 style="color:#854d0e;"><?php echo $pending; ?></h3>
            <p>Pending</p>
        </div>
        <div class="stat-card">
            <h3 style="color:#dc2626;"><?php echo $denied; ?></h3>
            <p>Denied</p>
        </div>
        <div class="stat-card">
            <h3 style="color:#16a34a;"><?php echo $approved; ?></h3>
            <p>Approved</p>
        </div>
        <div class="stat-card">
            <h3 style="color:#2563eb;"><?php echo $in_progress; ?></h3>
            <p>In Progress</p>
        </div>
        <div class="stat-card">
            <h3 style="color:#16a34a;font-size:16px;">$<?php echo number_format($total_amount,2); ?></h3>
            <p>Total Amount</p>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="top-bar">
        <form method="GET" class="filter-row">
            <input type="text" name="search" placeholder="Search Claim, Patient, Insurance..." value="<?php echo $search; ?>">
            <select name="status">
                <option value="">All Status</option>
                <option value="Pending" <?php echo $status_filter=='Pending'?'selected':''; ?>>Pending</option>
                <option value="Denied" <?php echo $status_filter=='Denied'?'selected':''; ?>>Denied</option>
                <option value="Approved" <?php echo $status_filter=='Approved'?'selected':''; ?>>Approved</option>
                <option value="In Progress" <?php echo $status_filter=='In Progress'?'selected':''; ?>>In Progress</option>
            </select>
            <button type="submit">Filter</button>
            <?php if($search || $status_filter): ?>
            <a href="claims.php">Clear</a>
            <?php endif; ?>
            <a href="import_claims.php" class="btn-import">📥 Import/Export</a>
        </form>
        <span style="font-size:13px;color:#555;">Showing <b><?php echo $total; ?></b> records</span>
    </div>

    <!-- CLAIMS TABLE -->
    <div class="table-wrap">
        <table id="claimsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Claim ID</th>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>Insurance</th>
                    <th>DOS</th>
                    <th>Amount</th>
                    <th>Denial Reason</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if($total == 0){
                echo "<tr><td colspan='11' class='no-data'>No claims found!</td></tr>";
            } else {
                $sr = 1;
                while($row = mysqli_fetch_assoc($result)){
                    // Badge class
                    $badge = '';
                    switch($row['status']){
                        case 'Pending':     $badge = 'badge-pending'; break;
                        case 'Denied':      $badge = 'badge-denied'; break;
                        case 'Approved':    $badge = 'badge-approved'; break;
                        case 'In Progress': $badge = 'badge-progress'; break;
                        default:            $badge = 'badge-pending';
                    }

                    $denial = $row['denial_reason'] ? htmlspecialchars($row['denial_reason']) : '';
                    $denial_display = $denial ? $denial : '<span style="color:#aaa;">N/A</span>';
                    $patient_name = $row['patient_name'] ? htmlspecialchars($row['patient_name']) : 'N/A';
                    $claim_id_safe = htmlspecialchars($row['claim_id']);
                    $insurance_safe = htmlspecialchars($row['insurance']);
                    $dos_safe = htmlspecialchars($row['dos']);
                    $amount_safe = htmlspecialchars($row['amount']);
                    $assigned_to_safe = htmlspecialchars($row['assigned_to']);
                    $status_safe = htmlspecialchars($row['status']);

                    echo "<tr data-claim-id='{$claim_id_safe}'>
                        <td>{$sr}</td>
                        <td><b>{$claim_id_safe}</b></td>
                        <td>{$row['patient_id']}</td>
                        <td>{$patient_name}</td>
                        <td class='col-insurance'><span class='static-val'>{$insurance_safe}</span></td>
                        <td class='col-dos'><span class='static-val'>{$dos_safe}</span></td>
                        <td class='amount col-amount'><span class='static-val'>\${$amount_safe}</span></td>
                        <td class='col-denial'><span class='static-val' data-raw='{$denial}'>{$denial_display}</span></td>
                        <td class='col-assigned'><span class='static-val'>{$assigned_to_safe}</span></td>
                        <td class='col-status'><span class='badge {$badge} static-val'>{$status_safe}</span></td>
                        <td class='col-action'>
                            <button class='btn-view' onclick=\"alert('View details for {$claim_id_safe}')\">View</button>
                            <button class='btn-edit' onclick='startEdit(this)'>Edit</button>
                        </td>
                    </tr>";
                    $sr++;
                }
            }
            ?>
            </tbody>
        </table>
    </div>

</div>

<!-- STATUS BAR -->
<div class="statusbar">
    Ready | Total Claims: <?php echo $total_claims; ?> | Logged User : <?php echo $_SESSION['username']; ?>
</div>

</div>

<script>
const STATUS_OPTIONS = ['Pending', 'Denied', 'Approved', 'In Progress'];

function startEdit(btn){
    const row = btn.closest('tr');
    if(row.classList.contains('editing')) return; // already editing

    row.classList.add('editing');

    // INSURANCE
    const insCell = row.querySelector('.col-insurance');
    const insVal = insCell.querySelector('.static-val').textContent.trim();
    insCell.innerHTML = `<input type="text" class="edit-input" data-field="insurance" value="${insVal.replace(/"/g,'&quot;')}">`;

    // DOS
    const dosCell = row.querySelector('.col-dos');
    const dosVal = dosCell.querySelector('.static-val').textContent.trim();
    dosCell.innerHTML = `<input type="date" class="edit-input" data-field="dos" value="${dosVal}">`;

    // AMOUNT
    const amtCell = row.querySelector('.col-amount');
    const amtVal = amtCell.querySelector('.static-val').textContent.trim().replace('$','');
    amtCell.innerHTML = `<input type="number" step="0.01" class="edit-input" data-field="amount" value="${amtVal}">`;

    // DENIAL REASON
    const denCell = row.querySelector('.col-denial');
    const denVal = denCell.querySelector('.static-val').getAttribute('data-raw') || '';
    denCell.innerHTML = `<input type="text" class="edit-input" data-field="denial_reason" value="${denVal.replace(/"/g,'&quot;')}" placeholder="N/A">`;

    // ASSIGNED TO
    const asgCell = row.querySelector('.col-assigned');
    const asgVal = asgCell.querySelector('.static-val').textContent.trim();
    asgCell.innerHTML = `<input type="text" class="edit-input" data-field="assigned_to" value="${asgVal.replace(/"/g,'&quot;')}">`;

    // STATUS
    const statCell = row.querySelector('.col-status');
    const statVal = statCell.querySelector('.static-val').textContent.trim();
    let options = STATUS_OPTIONS.map(s => `<option value="${s}" ${s===statVal?'selected':''}>${s}</option>`).join('');
    statCell.innerHTML = `<select class="edit-select" data-field="status">${options}</select>`;

    // ACTION buttons
    const actionCell = row.querySelector('.col-action');
    actionCell.setAttribute('data-original', actionCell.innerHTML);
    actionCell.innerHTML = `
        <button class="btn-save" onclick="saveEdit(this)">Save</button>
        <button class="btn-cancel" onclick="cancelEdit(this)">Cancel</button>
        <div class="row-msg"></div>
    `;
}

function cancelEdit(btn){
    // simplest: reload the page to restore original state
    location.reload();
}

function saveEdit(btn){
    const row = btn.closest('tr');
    const claimId = row.getAttribute('data-claim-id');
    const msgDiv = row.querySelector('.row-msg');

    const fields = {};
    row.querySelectorAll('[data-field]').forEach(el => {
        fields[el.getAttribute('data-field')] = el.value;
    });

    msgDiv.textContent = 'Saving...';
    msgDiv.className = 'row-msg saving-spinner';
    btn.disabled = true;

    const formData = new URLSearchParams();
    formData.append('claim_id', claimId);
    formData.append('insurance', fields.insurance || '');
    formData.append('dos', fields.dos || '');
    formData.append('amount', fields.amount || '0');
    formData.append('denial_reason', fields.denial_reason || '');
    formData.append('assigned_to', fields.assigned_to || '');
    formData.append('status', fields.status || '');

    fetch('update_claim.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData.toString()
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            msgDiv.textContent = 'Saved!';
            msgDiv.className = 'row-msg success';
            setTimeout(() => location.reload(), 500);
        } else {
            msgDiv.textContent = data.message || 'Save failed';
            msgDiv.className = 'row-msg error';
            btn.disabled = false;
        }
    })
    .catch(err => {
        msgDiv.textContent = 'Network error, try again';
        msgDiv.className = 'row-msg error';
        btn.disabled = false;
    });
}
</script>

</body>
</html>
