<?php
error_reporting(0);
ini_set('display_errors', '0');
ob_start();
session_start();

function respond($arr){
    while(ob_get_level() > 0){ ob_end_clean(); }
    header('Content-Type: application/json');
    echo json_encode($arr);
    exit();
}

if(!isset($_SESSION['username'])){
    respond(['success' => false, 'message' => 'Not logged in']);
}

include "config/db.php";

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    respond(['success' => false, 'message' => 'Invalid request method']);
}

$f = function($k) use ($conn){ return mysqli_real_escape_string($conn, trim($_POST[$k] ?? '')); };

$patient_id     = $f('patient_id');
$appt_date      = $f('appt_date');
$start_time     = $f('start_time');
$end_time       = $f('end_time');
$operatory      = $f('operatory');
$location       = $f('location');
$doctor         = $f('doctor');
$procedure_code = $f('procedure_code');
$procedure_desc = $f('procedure_desc');
$notes          = $f('notes');
$color          = $f('color');
if($color == '') $color = '#93c5fd';
$insurance_name      = $f('insurance_name');
$insurance_member_id = $f('insurance_member_id');

if($patient_id == '' || $appt_date == '' || $start_time == '' || $end_time == '' || $operatory == ''){
    respond(['success' => false, 'message' => 'Please fill all required fields']);
}
if(($insurance_name == '') != ($insurance_member_id == '')){
    respond(['success' => false, 'message' => 'Insurance name aur ID dono bharo (ya dono khali chhodo)']);
}
if($end_time <= $start_time){
    respond(['success' => false, 'message' => 'End time must be after start time']);
}

$check = mysqli_query($conn, "SELECT patient_id FROM patients WHERE patient_id='$patient_id'");
if(!$check || mysqli_num_rows($check) == 0){
    respond(['success' => false, 'message' => 'Patient not found']);
}

// Prevent double-booking the same operatory/time
$clash = mysqli_query($conn, "SELECT appointment_id FROM appointments
    WHERE appt_date='$appt_date' AND location='$location' AND operatory='$operatory'
    AND start_time < '$end_time' AND end_time > '$start_time' LIMIT 1");
if($clash && mysqli_num_rows($clash) > 0){
    respond(['success' => false, 'message' => 'That operatory is already booked for this time']);
}

// Ensure insurance columns exist
$ic = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'insurance_name'");
if($ic && mysqli_num_rows($ic) == 0){
    mysqli_query($conn, "ALTER TABLE appointments ADD COLUMN insurance_name VARCHAR(100) NULL, ADD COLUMN insurance_member_id VARCHAR(50) NULL");
}

$insert = "INSERT INTO appointments
    (patient_id, appt_date, start_time, end_time, operatory, location, doctor, procedure_code, procedure_desc, status, notes, color, insurance_name, insurance_member_id)
    VALUES
    ('$patient_id','$appt_date','$start_time','$end_time','$operatory','$location','$doctor','$procedure_code','$procedure_desc','Scheduled','$notes','$color','$insurance_name','$insurance_member_id')";

if(mysqli_query($conn, $insert)){
    respond(['success' => true, 'message' => 'Appointment created', 'appointment_id' => mysqli_insert_id($conn)]);
} else {
    respond(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
}
