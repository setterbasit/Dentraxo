<?php
// Suppress any stray warnings/notices from leaking into the JSON response
error_reporting(0);
ini_set('display_errors', '0');

// Start output buffering so any accidental output (warnings, whitespace, BOM)
// gets captured and discarded before we send pure JSON
ob_start();

session_start();

if(!isset($_SESSION['username'])){
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

include "config/db.php";

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$claim_id      = mysqli_real_escape_string($conn, trim($_POST['claim_id'] ?? ''));
$insurance     = mysqli_real_escape_string($conn, trim($_POST['insurance'] ?? ''));
$dos           = mysqli_real_escape_string($conn, trim($_POST['dos'] ?? ''));
$amount        = mysqli_real_escape_string($conn, trim($_POST['amount'] ?? '0'));
$denial_reason = mysqli_real_escape_string($conn, trim($_POST['denial_reason'] ?? ''));
$assigned_to   = mysqli_real_escape_string($conn, trim($_POST['assigned_to'] ?? ''));
$status        = mysqli_real_escape_string($conn, trim($_POST['status'] ?? ''));

$allowed_statuses = ['Pending', 'Denied', 'Approved', 'In Progress'];

function respond($arr){
    // Clear ANY buffered output (warnings, notices, BOM, whitespace) before sending JSON
    while(ob_get_level() > 0){
        ob_end_clean();
    }
    header('Content-Type: application/json');
    echo json_encode($arr);
    exit();
}

if($claim_id == ''){
    respond(['success' => false, 'message' => 'Missing claim ID']);
}

if(!in_array($status, $allowed_statuses)){
    respond(['success' => false, 'message' => 'Invalid status value']);
}

if($amount === '' || !is_numeric($amount)){
    respond(['success' => false, 'message' => 'Amount must be a number']);
}

// Confirm claim exists
$check = mysqli_query($conn, "SELECT claim_id FROM claims WHERE claim_id='$claim_id'");
if(!$check || mysqli_num_rows($check) == 0){
    respond(['success' => false, 'message' => 'Claim not found']);
}

$update_query = "UPDATE claims SET
    insurance='$insurance',
    dos='$dos',
    amount='$amount',
    denial_reason='$denial_reason',
    assigned_to='$assigned_to',
    status='$status'
    WHERE claim_id='$claim_id'";

if(mysqli_query($conn, $update_query)){
    respond(['success' => true, 'message' => 'Claim updated successfully']);
} else {
    respond(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
}
