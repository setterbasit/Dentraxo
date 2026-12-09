<?php
error_reporting(0); ini_set('display_errors','0'); session_start();
header('Content-Type: application/json');
if(empty($_SESSION['username'])){ echo json_encode(['found'=>false,'error'=>'Not logged in']); exit(); }
include __DIR__.'/config/db.php'; require_once __DIR__.'/helpers.php';
$pid=trim($_GET['patient_id'] ?? '');
$r=null;
if($pid!==''){
  $r=db_one($conn,"SELECT insurance,member_id,coverage_status,plan_type,copay FROM rcm_eligibility WHERE patient_id=? ORDER BY (coverage_status='Active') DESC, check_date DESC, id DESC LIMIT 1",'s',[$pid]);
}
echo json_encode($r ? ['found'=>true]+$r : ['found'=>false]);
