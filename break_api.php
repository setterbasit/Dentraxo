<?php
error_reporting(0); ini_set('display_errors','0'); ob_start(); session_start();
function respond($a){ while(ob_get_level()>0){ ob_end_clean(); } header('Content-Type: application/json'); echo json_encode($a); exit(); }
if(empty($_SESSION['username'])) respond(['active'=>false,'error'=>'Not logged in']);
if($_SERVER['REQUEST_METHOD']!=='POST') respond(['active'=>false,'error'=>'Invalid request']);
if(!hash_equals($_SESSION['brk_token']??'', $_POST['token']??'')) respond(['active'=>false,'error'=>'Session expired, please refresh the page']);
include __DIR__.'/config/db.php'; require_once __DIR__.'/helpers.php';
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS employee_breaks (
  id BIGINT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL, break_type VARCHAR(20) NOT NULL,
  started_at DATETIME NOT NULL, ended_at DATETIME NULL, INDEX(username,ended_at), INDEX(started_at))");
$u=$_SESSION['username']; $a=$_POST['action']??'status'; $types=['Tea','Meeting','Dinner'];
$cur=function() use($conn,$u){ return db_one($conn,"SELECT id,break_type,TIMESTAMPDIFF(SECOND,started_at,NOW()) e FROM employee_breaks WHERE username=? AND ended_at IS NULL ORDER BY id DESC LIMIT 1",'s',[$u]); };
if($a==='start'){
  $t=$_POST['type']??'';
  if(!in_array($t,$types,true)) respond(['active'=>false,'error'=>'Invalid break type']);
  if(!$cur()) db_run($conn,"INSERT INTO employee_breaks (username,break_type,started_at) VALUES (?,?,NOW())",'ss',[$u,$t]);
}
if($a==='end' && ($c=$cur())) db_run($conn,"UPDATE employee_breaks SET ended_at=NOW() WHERE id=?",'i',[$c['id']]);
$c=$cur();
respond($c ? ['active'=>true,'type'=>$c['break_type'],'elapsed'=>(int)$c['e']] : ['active'=>false]);
