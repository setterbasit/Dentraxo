<?php
session_start();
if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

include "config/db.php";

// ============================
// PATIENT OVERVIEW - most recently added patient
// (shown as a default snapshot on the dashboard)
// ============================
$patient = null;
$patient_result = mysqli_query($conn, "SELECT * FROM patients ORDER BY created_at DESC LIMIT 1");
if($patient_result && mysqli_num_rows($patient_result) > 0){
    $patient = mysqli_fetch_assoc($patient_result);

    // Insurance isn't stored on patients table - pull it from their most recent claim
    $ins_result = mysqli_query($conn, "SELECT insurance FROM claims WHERE patient_id='" . mysqli_real_escape_string($conn, $patient['patient_id']) . "' ORDER BY created_at DESC LIMIT 1");
    $patient_insurance = ($ins_result && mysqli_num_rows($ins_result) > 0) ? mysqli_fetch_assoc($ins_result)['insurance'] : 'N/A';
}

// ============================
// RECENT CLAIMS - latest 5 claims from DB
// ============================
$recent_claims = mysqli_query($conn, "SELECT claim_id, dos, insurance, status, assigned_to, amount FROM claims ORDER BY created_at DESC LIMIT 5");

// ============================
// TODAY'S WORK STATS - live counts from claims table
// ============================
$pending_claims = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM claims WHERE status='Pending'"))['cnt'];
$resolved       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM claims WHERE status IN ('Approved','Denied')"))['cnt'];
$revenue        = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM claims WHERE status='Approved'"))['total'];
$revenue        = $revenue ? $revenue : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head><link rel=icon type=image/png href=img/favicon.png?v=6>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dentraxo</title>
<link rel="stylesheet" href="css/dashboard.css?v=12">
</head>
<body>
<div class="application">
    <!-- TITLE BAR -->
    <div class="titlebar">
        <div class="title-left">
            <img src="img/logo.png?v=1794843669" alt="Dentraxo" class="logo">
        </div>
        <div class="title-right">
            Logged User : <b><?php echo $_SESSION['username']; ?></b> | <a href="logout.php">Logout</a>
        </div>
    </div>
    <!-- MENU BAR -->
    <div class="menubar">
        <a href="dashboard.php">File</a>
        <a href="dashboard.php">Edit</a>
        <a href="patient_list.php">Patients</a>
        <a href="claims.php">Claims</a>
        <a href="dashboard.php">Treatment</a>
        <a href="dashboard.php">Billing</a>
        <a href="reports.php">Reports</a>
        <a href="dashboard.php">Tools</a>
        <a href="dashboard.php">Help</a>
    </div>
    <!-- TOOL BAR -->
    <div class="toolbar">
        <button onclick="window.location='new_patient.php'">New Patient</button>
        <button onclick="window.location='appointments.php'">Appointment</button>
        <button onclick="window.location='claims.php'">New Claim</button>
        <button>Eligibility</button>
        <button>Payment</button>
        <button onclick="window.location='reports.php'">Reports</button>
        <button onclick="location.reload()">Refresh</button>
        <div class="search">
            <input type="text" placeholder="Search Patient">
        </div>
    </div>
    <!-- WORKSPACE -->
    <div class="workspace">
        <!-- LEFT PANEL -->
        <div class="left-panel">
            <div class="panel-title">Navigation</div>
            <ul>
                <li class="active">Dashboard</li>
                <li onclick="window.location='patient_list.php'">Patients</li>
                <li onclick="window.location='appointments.php'">Appointments</li>
                <li onclick="window.location='claims.php'">Claims</li>
                <li>Insurance</li>
                <li>Eligibility</li>
                <li>Prior Auth</li>
                <li>Payment Posting</li>
                <li onclick="window.location='reports.php'">Reports</li>
                <li>Employees</li>
                <li>Settings</li>
            </ul>
        </div>
        <!-- CENTER PANEL -->
        <div class="center-panel">
            <div class="panel-title">Patient Overview</div>
            <div class="patient-summary">
                <?php if($patient): ?>
                <table>
                    <tr><td>Patient Name</td><td><?php echo htmlspecialchars(trim($patient['first_name'] . ' ' . $patient['last_name'])); ?></td></tr>
                    <tr><td>Patient ID</td><td><?php echo htmlspecialchars($patient['patient_id']); ?></td></tr>
                    <tr><td>Insurance</td><td><?php echo htmlspecialchars($patient_insurance); ?></td></tr>
                    <tr><td>DOB</td><td><?php echo $patient['dob'] ? date('d-M-Y', strtotime($patient['dob'])) : 'N/A'; ?></td></tr>
                    <tr><td>Gender</td><td><?php echo htmlspecialchars($patient['gender'] ? $patient['gender'] : 'N/A'); ?></td></tr>
                    <tr><td>Status</td><td><?php echo htmlspecialchars($patient['status'] ?? 'N/A'); ?></td></tr>
                </table>
                <?php else: ?>
                <p style="padding:15px;color:#888;">No patients found in the database yet.</p>
                <?php endif; ?>
            </div>
            <div class="chart-area">Dental Chart Placeholder</div>
            <div class="panel-title" style="margin-top:12px;">Recent Claims</div>
            <table class="claim-table">
                <thead>
                    <tr><th>Claim No</th><th>DOS</th><th>Insurance</th><th>Status</th><th>Assigned</th><th>Amount</th></tr>
                </thead>
                <tbody>
                <?php if($recent_claims && mysqli_num_rows($recent_claims) > 0): ?>
                    <?php while($claim = mysqli_fetch_assoc($recent_claims)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($claim['claim_id']); ?></td>
                        <td><?php echo $claim['dos'] ? date('d-m-Y', strtotime($claim['dos'])) : 'N/A'; ?></td>
                        <td><?php echo htmlspecialchars($claim['insurance']); ?></td>
                        <td><?php echo htmlspecialchars($claim['status']); ?></td>
                        <td><?php echo htmlspecialchars($claim['assigned_to']); ?></td>
                        <td>$<?php echo number_format($claim['amount'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;color:#888;padding:20px;">No claims found</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <!-- RIGHT PANEL -->
        <div class="right-panel">
            <div class="panel-title">Today's Work</div>
            <table>
                <tr><td>Pending Claims</td><td><?php echo $pending_claims; ?></td></tr>
                <tr><td>Resolved</td><td><?php echo $resolved; ?></td></tr>
                <tr><td>Revenue</td><td>$<?php echo number_format($revenue, 2); ?></td></tr>
                <tr><td>ERA Upload</td><td>0</td></tr>
                <tr><td>EOB Upload</td><td>0</td></tr>
            </table>
            <br>
            <div class="panel-title">Notifications</div>
            <ul class="notify">
                <li>Dashboard connected to live database</li>
            </ul>
        </div>
    </div>
    <!-- STATUS BAR -->
    <div class="statusbar">
        Ready | Database Connected | Apache Running | PHP Active | Logged User : <?php echo $_SESSION['username']; ?>
    </div>
</div>
</body>
</html>
