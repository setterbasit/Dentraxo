<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

include "config/db.php";

$message = "";
$message_type = ""; // success or error

// ============================
// EXPORT (CSV Download)
// ============================
if(isset($_GET['export']) && $_GET['export'] == '1'){
    $result = mysqli_query($conn, "SELECT c.claim_id, c.patient_id, c.insurance, c.dos, c.amount, c.denial_reason, c.assigned_to, c.status, c.created_at FROM claims c ORDER BY c.created_at DESC");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=claims_export_' . date('Y-m-d_His') . '.csv');

    $output = fopen('php://output', 'w');
    // Header row
    fputcsv($output, ['claim_id','patient_id','insurance','dos','amount','denial_reason','assigned_to','status','created_at']);

    while($row = mysqli_fetch_assoc($result)){
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}

// ============================
// IMPORT (CSV Upload)
// ============================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])){

    if($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK){
        $message = "File upload failed. Please try again.";
        $message_type = "error";
    } else {
        $file_ext = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));

        if($file_ext != 'csv'){
            $message = "Only .csv files are allowed.";
            $message_type = "error";
        } else {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');

            if($handle === false){
                $message = "Could not read the uploaded file.";
                $message_type = "error";
            } else {
                $header = fgetcsv($handle); // first row = column names
                $required = ['claim_id','patient_id','insurance','dos','amount','status'];

                // Normalize header (trim + lowercase)
                $header = array_map(function($h){ return strtolower(trim($h)); }, $header);

                $missing = array_diff($required, $header);

                if(!empty($missing)){
                    $message = "CSV is missing required columns: " . implode(', ', $missing) .
                                ". Required columns are: claim_id, patient_id, insurance, dos, amount, status " .
                                "(denial_reason and assigned_to are optional).";
                    $message_type = "error";
                    fclose($handle);
                } else {
                    $inserted = 0;
                    $skipped = 0;
                    $errors = [];
                    $row_num = 1;

                    while(($row = fgetcsv($handle)) !== false){
                        $row_num++;

                        // Skip fully blank lines
                        if(count($row) == 1 && trim($row[0]) == ''){
                            continue;
                        }

                        $data = array_combine($header, $row);

                        $claim_id      = mysqli_real_escape_string($conn, trim($data['claim_id'] ?? ''));
                        $patient_id    = mysqli_real_escape_string($conn, trim($data['patient_id'] ?? ''));
                        $insurance     = mysqli_real_escape_string($conn, trim($data['insurance'] ?? ''));
                        $dos           = mysqli_real_escape_string($conn, trim($data['dos'] ?? ''));
                        $amount        = mysqli_real_escape_string($conn, trim($data['amount'] ?? '0'));
                        $denial_reason = mysqli_real_escape_string($conn, trim($data['denial_reason'] ?? ''));
                        $assigned_to   = mysqli_real_escape_string($conn, trim($data['assigned_to'] ?? ''));
                        $status        = mysqli_real_escape_string($conn, trim($data['status'] ?? 'Pending'));

                        if($claim_id == '' || $patient_id == ''){
                            $skipped++;
                            $errors[] = "Row $row_num: missing claim_id or patient_id, skipped.";
                            continue;
                        }

                        // Check if claim_id already exists -> update, else insert
                        $check = mysqli_query($conn, "SELECT claim_id FROM claims WHERE claim_id='$claim_id'");

                        if(mysqli_num_rows($check) > 0){
                            // Update existing claim
                            $update_query = "UPDATE claims SET
                                patient_id='$patient_id',
                                insurance='$insurance',
                                dos='$dos',
                                amount='$amount',
                                denial_reason='$denial_reason',
                                assigned_to='$assigned_to',
                                status='$status'
                                WHERE claim_id='$claim_id'";
                            if(mysqli_query($conn, $update_query)){
                                $inserted++;
                            } else {
                                $skipped++;
                                $errors[] = "Row $row_num: update failed - " . mysqli_error($conn);
                            }
                        } else {
                            // Insert new claim
                            $insert_query = "INSERT INTO claims (claim_id, patient_id, insurance, dos, amount, denial_reason, assigned_to, status, created_at)
                                VALUES ('$claim_id','$patient_id','$insurance','$dos','$amount','$denial_reason','$assigned_to','$status', NOW())";
                            if(mysqli_query($conn, $insert_query)){
                                $inserted++;
                            } else {
                                $skipped++;
                                $errors[] = "Row $row_num: insert failed - " . mysqli_error($conn);
                            }
                        }
                    }

                    fclose($handle);

                    $message = "$inserted claim(s) imported/updated successfully.";
                    if($skipped > 0){
                        $message .= " $skipped row(s) skipped.";
                    }
                    $message_type = ($skipped > 0 && $inserted == 0) ? "error" : "success";

                    if(!empty($errors)){
                        $_SESSION['import_errors'] = $errors;
                    } else {
                        unset($_SESSION['import_errors']);
                    }
                }
            }
        }
    }
}

$import_errors = $_SESSION['import_errors'] ?? [];
unset($_SESSION['import_errors']);
?>
<!DOCTYPE html>
<html lang="en">
<head><link rel=icon type=image/png href=img/favicon.png?v=6>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Import / Export Claims | Dentraxo</title>
<link rel="stylesheet" href="css/dashboard.css?v=12">
<style>
.import-wrap{ padding:15px; max-width:900px; margin:0 auto; }
.card{ background:#fff; border:1px solid #ccc; border-radius:6px; padding:20px; margin-bottom:20px; }
.card h3{ margin-top:0; color:#2b67b0; }
.card p.desc{ color:#666; font-size:13px; margin-bottom:15px; }
.file-input-row{ display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.file-input-row input[type=file]{ padding:8px; border:1px solid #ccc; border-radius:4px; background:#fafafa; flex:1; min-width:220px; }
.btn-primary{ padding:9px 18px; background:#2563eb; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:13px; }
.btn-export{ padding:9px 18px; background:#16a34a; color:#fff; border:none; border-radius:4px; text-decoration:none; font-size:13px; display:inline-block; }
.alert{ padding:12px 16px; border-radius:4px; margin-bottom:15px; font-size:13px; }
.alert-success{ background:#dcfce7; color:#16a34a; border:1px solid #86efac; }
.alert-error{ background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; }
.error-list{ background:#fef2f2; border:1px solid #fecaca; border-radius:4px; padding:10px 15px; font-size:12px; color:#991b1b; max-height:150px; overflow:auto; margin-top:10px; }
.sample-table{ width:100%; border-collapse:collapse; font-size:12px; margin-top:10px; }
.sample-table th, .sample-table td{ border:1px solid #e0e0e0; padding:6px 10px; text-align:left; }
.sample-table th{ background:#f3f4f6; }
.back-link{ display:inline-block; margin-bottom:15px; color:#2563eb; text-decoration:none; font-size:13px; }
code{ background:#f3f4f6; padding:2px 6px; border-radius:3px; font-size:12px; }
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
<div class="import-wrap">

    <a href="claims.php" class="back-link">&larr; Back to Claims</a>
    <h2 style="margin-bottom:15px;color:#2b67b0;">Import / Export Claims</h2>

    <?php if($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php if(!empty($import_errors)): ?>
    <div class="error-list">
        <b>Details:</b><br>
        <?php foreach($import_errors as $err){ echo htmlspecialchars($err) . "<br>"; } ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- IMPORT CARD -->
    <div class="card">
        <h3>📥 Import Claims (CSV)</h3>
        <p class="desc">Upload a .csv file to add new claims or update existing ones (matched by <code>claim_id</code>).</p>

        <form method="POST" enctype="multipart/form-data">
            <div class="file-input-row">
                <input type="file" name="csv_file" accept=".csv" required>
                <button type="submit" class="btn-primary">Upload &amp; Import</button>
            </div>
        </form>

        <p style="margin-top:15px;font-size:12px;color:#666;">Required columns: <code>claim_id, patient_id, insurance, dos, amount, status</code><br>
        Optional columns: <code>denial_reason, assigned_to</code></p>

        <table class="sample-table">
            <thead>
                <tr><th>claim_id</th><th>patient_id</th><th>insurance</th><th>dos</th><th>amount</th><th>denial_reason</th><th>assigned_to</th><th>status</th></tr>
            </thead>
            <tbody>
                <tr><td>CLM-2026-1009</td><td>PT1001</td><td>Aetna PPO</td><td>2026-07-11</td><td>300.00</td><td></td><td>Basit</td><td>Pending</td></tr>
            </tbody>
        </table>
    </div>

    <!-- EXPORT CARD -->
    <div class="card">
        <h3>📤 Export Claims (CSV)</h3>
        <p class="desc">Download all current claims from the database as a .csv file.</p>
        <a href="import_claims.php?export=1" class="btn-export">Download CSV</a>
    </div>

</div>

<!-- STATUS BAR -->
<div class="statusbar">
    Ready | Logged User : <?php echo $_SESSION['username']; ?>
</div>

</div>
</body>
</html>
