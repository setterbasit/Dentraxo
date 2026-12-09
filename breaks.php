<?php
session_start();
if(!isset($_SESSION['username'])){ header("Location: login.php"); exit(); }
include "config/db.php"; require_once __DIR__."/layout.php";
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS employee_breaks (id BIGINT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL, break_type VARCHAR(20) NOT NULL, started_at DATETIME NOT NULL, ended_at DATETIME NULL, INDEX(username,ended_at), INDEX(started_at))");
$adm=(($_SESSION['role']??'')==='admin'); $me=$_SESSION['username'];
$d=(isset($_GET['d'])&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['d']))?$_GET['d']:date('Y-m-d');
$sql="SELECT username,break_type,started_at,ended_at,TIMESTAMPDIFF(MINUTE,started_at,COALESCE(ended_at,NOW())) mins FROM employee_breaks WHERE DATE(started_at)=?";
$rows=$adm?db_all($conn,$sql." ORDER BY started_at DESC",'s',[$d]):db_all($conn,$sql." AND username=? ORDER BY started_at DESC",'ss',[$d,$me]);
$tot=[]; foreach($rows as $r){ $tot[$r['username']]=($tot[$r['username']]??0)+(int)$r['mins']; }
page_header('Break Log','','breaks');
echo '<div class="ui-wrap" style="padding:15px"><h2 style="color:#2b67b0">Break Log</h2>
<form method="get" style="margin:10px 0"><input type="date" name="d" value="'.e($d).'"> <button>Show</button></form>
<table style="width:100%;border-collapse:collapse;background:#fff;font-size:13px"><tr style="background:#bdd7f4"><th style="padding:8px;text-align:left">User<th style="text-align:left">Type<th style="text-align:left">Start<th style="text-align:left">End<th style="text-align:left">Minutes</tr>';
foreach($rows as $r){ echo '<tr style="border-bottom:1px solid #ddd"><td style="padding:8px">'.e($r['username']).'<td>'.e($r['break_type']).'<td>'.e($r['started_at']).'<td>'.e($r['ended_at']?:'Running...').'<td>'.e($r['mins']).'</tr>'; }
if(!$rows) echo '<tr><td colspan="5" style="padding:20px;text-align:center;color:#888">No breaks on this date.</td></tr>';
echo '</table>';
if($tot){ echo '<p style="margin-top:12px"><b>Total break minutes:</b> '; foreach($tot as $u=>$m) echo e($u).': '.e($m).' min &nbsp; '; echo '</p>'; }
echo '</div>'; page_footer();
