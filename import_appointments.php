<?php
session_start();
if(!isset($_SESSION['username'])){ header("Location: /login.php"); exit(); }
include "config/db.php";
$cols=['appointment_id','patient_id','appt_date','start_time','end_time','operatory','location','doctor','procedure_code','procedure_desc','status','notes','insurance','member_id'];
if(isset($_GET['template'])){
  header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename=appointments_template.csv');
  $o=fopen('php://output','w'); fputcsv($o,$cols);
  fputcsv($o,['','PT1001','2026-11-15','09:00','09:30','Op1','Main','Dr. Smith','D1110','Cleaning','Scheduled','','Aetna PPO','M12345']);
  exit();
}
if(isset($_GET['export'])){
  $w="WHERE 1=1";
  if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['from']??'')) $w.=" AND appt_date>='".$_GET['from']."'";
  if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['to']??'')) $w.=" AND appt_date<='".$_GET['to']."'";
  $res=mysqli_query($conn,"SELECT ".implode(',',$cols)." FROM appointments $w ORDER BY appt_date,start_time");
  header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename=appointments_'.date('Y-m-d_His').'.csv');
  $o=fopen('php://output','w'); fputcsv($o,$cols);
  while($r=mysqli_fetch_row($res)) fputcsv($o,$r);
  exit();
}
$message="";$type="";$errors=[];
function vdate($d){$x=DateTime::createFromFormat('Y-m-d',$d);return $x&&$x->format('Y-m-d')===$d;}
function ntime($t){$t=trim($t);if($t==='')return null;foreach(['H:i','H:i:s'] as $f){$x=DateTime::createFromFormat($f,$t);if($x)return $x->format('H:i:s');}return false;}
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_FILES['csv_file'])){
 if($_FILES['csv_file']['error']!==UPLOAD_ERR_OK){$message="Upload failed.";$type="error";}
 elseif(strtolower(pathinfo($_FILES['csv_file']['name'],PATHINFO_EXTENSION))!=='csv'){$message="Only .csv allowed.";$type="error";}
 else{
  $h=fopen($_FILES['csv_file']['tmp_name'],'r'); $hd=fgetcsv($h);
  if($hd) $hd[0]=preg_replace('/^\xEF\xBB\xBF/','',$hd[0]);
  $hd=array_map(function($x){return strtolower(trim($x));},$hd?:[]);
  $miss=array_diff(['patient_id','appt_date','start_time'],$hd);
  if($miss){$message="Missing columns: ".implode(', ',$miss);$type="error";}
  else{
   $ins=mysqli_prepare($conn,"INSERT INTO appointments (patient_id,appt_date,start_time,end_time,operatory,location,doctor,procedure_code,procedure_desc,status,notes,insurance,member_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
   $upd=mysqli_prepare($conn,"UPDATE appointments SET patient_id=?,appt_date=?,start_time=?,end_time=?,operatory=?,location=?,doctor=?,procedure_code=?,procedure_desc=?,status=?,notes=?,insurance=?,member_id=? WHERE appointment_id=?");
   $add=0;$up=0;$skip=0;$n=1;
   while(($row=fgetcsv($h))!==false){
    $n++; if(count($row)==1&&trim($row[0])==='')continue;
    if(count($row)!=count($hd)){$skip++;$errors[]="Row $n: column count mismatch";continue;}
    $d=array_combine($hd,array_map('trim',$row));
    $st=ntime($d['start_time']??''); $et=ntime($d['end_time']??'');
    if(($d['patient_id']??'')===''||!vdate($d['appt_date']??'')||$st===null||$st===false||$et===false){$skip++;$errors[]="Row $n: invalid patient_id/date/time";continue;}
    $p=$d['patient_id'];$dt=$d['appt_date'];
    $op=$d['operatory']??'';$lo=$d['location']??'';$dr=$d['doctor']??'';$pc=$d['procedure_code']??'';$pd=$d['procedure_desc']??'';
    $sx=($d['status']??'')?:'Scheduled';$nt=$d['notes']??'';$in=$d['insurance']??'';$mi=$d['member_id']??'';
    $aid=(isset($d['appointment_id'])&&ctype_digit($d['appointment_id']))?(int)$d['appointment_id']:0;
    if($aid){
     mysqli_stmt_bind_param($upd,'sssssssssssssi',$p,$dt,$st,$et,$op,$lo,$dr,$pc,$pd,$sx,$nt,$in,$mi,$aid);
     if(mysqli_stmt_execute($upd)&&mysqli_stmt_affected_rows($upd)>=0){$up++;continue;}
    }
    mysqli_stmt_bind_param($ins,'sssssssssssss',$p,$dt,$st,$et,$op,$lo,$dr,$pc,$pd,$sx,$nt,$in,$mi);
    if(mysqli_stmt_execute($ins))$add++; else{$skip++;$errors[]="Row $n: ".mysqli_error($conn);}
   }
   $message="$add added, $up updated, $skip skipped.";$type=($add+$up==0&&$skip>0)?"error":"success";
  }
  fclose($h);
 }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Import / Export Appointments | Dentraxo</title>
<link rel="stylesheet" href="/css/dashboard.css?v=12">
<style>
.wrap{padding:15px;max-width:900px;margin:0 auto}
.card{background:#fff;border:1px solid #ccc;border-radius:6px;padding:20px;margin-bottom:20px}
.card h3{margin-top:0;color:#2b67b0}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.btn{padding:9px 18px;background:#2563eb;color:#fff;border:0;border-radius:4px;cursor:pointer;font-size:13px;text-decoration:none}
.ok{background:#dcfce7;color:#16a34a;padding:12px;border-radius:4px;margin-bottom:12px}
.err{background:#fee2e2;color:#dc2626;padding:12px;border-radius:4px;margin-bottom:12px}
.el{background:#fef2f2;color:#991b1b;padding:10px;font-size:12px;max-height:150px;overflow:auto;margin-bottom:12px}
code{background:#f3f4f6;padding:2px 6px;border-radius:3px;font-size:12px}
</style></head><body><div class="application">
<div class="titlebar"><div class="title-left"><img src="/img/logo.png?v=1794843669" class="logo"></div>
<div class="title-right">Logged User : <b><?php echo htmlspecialchars($_SESSION['username']); ?></b> | <a href="/logout.php">Logout</a></div></div>
<div class="menubar"><a href="/dashboard.php">Dashboard</a><a href="/patients.php">Patients</a><a href="/appointments.php">Appointments</a><a href="/claims.php">Claims</a><a href="/reports.php">Reports</a></div>
<div class="wrap">
<a href="/appointments.php">&larr; Back to Appointments</a>
<h2 style="color:#2b67b0">Import / Export Appointments</h2>
<?php if($message): ?><div class="<?php echo $type=='error'?'err':'ok'; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php if($errors): ?><div class="el"><?php foreach(array_slice($errors,0,50) as $e) echo htmlspecialchars($e)."<br>"; ?></div><?php endif; endif; ?>
<div class="card"><h3>Bulk Import (CSV)</h3>
<form method="POST" enctype="multipart/form-data"><div class="row">
<input type="file" name="csv_file" accept=".csv" required>
<button class="btn" type="submit">Upload &amp; Import</button>
<a class="btn" style="background:#6b7280" href="?template=1">Download Template</a></div></form>
<p style="font-size:12px;color:#666">Required: <code>patient_id, appt_date (YYYY-MM-DD), start_time (HH:MM)</code></p></div>
<div class="card"><h3>Download Appointments (CSV)</h3>
<form method="GET"><input type="hidden" name="export" value="1"><div class="row">
From <input type="date" name="from"> To <input type="date" name="to">
<button class="btn" style="background:#16a34a" type="submit">Download CSV</button></div></form></div>
</div></div></body></html>
