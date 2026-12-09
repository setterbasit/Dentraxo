<?php
if (php_sapi_name() !== 'cli') die();
chdir(__DIR__); include __DIR__.'/config/db.php';
mt_srand(77);
$N = (int)($argv[1] ?? 600);
$out = rtrim(getenv('HOME') ?: '/tmp','/').'/claims_us_'.$N.'.csv';

// patients lo
$pts=[]; $r=mysqli_query($conn,"SELECT patient_id FROM patients ORDER BY patient_id");
while($x=mysqli_fetch_row($r)) $pts[]=$x[0];
if(!$pts) die("Patients table khali hai\n");

// existing claim IDs / statuses / users (agar milen)
$max=3000; $statuses=[]; $users=[];
try{ $x=mysqli_fetch_row(mysqli_query($conn,"SELECT COALESCE(MAX(CAST(SUBSTRING(claim_id,4) AS UNSIGNED)),0) FROM claims WHERE claim_id LIKE 'CLM%'")); $max=max(3000,(int)$x[0]); }catch(Throwable $e){}
try{ $r=mysqli_query($conn,"SELECT DISTINCT status FROM claims WHERE status<>''"); while($x=mysqli_fetch_row($r)) $statuses[]=$x[0]; }catch(Throwable $e){}
try{ $r=mysqli_query($conn,"SELECT username FROM users"); while($x=mysqli_fetch_row($r)) $users[]=$x[0]; }catch(Throwable $e){}
if(!$statuses) $statuses=['Submitted','Paid','Denied','Pending'];
$deniedName=null; foreach($statuses as $s) if(stripos($s,'den')!==false) $deniedName=$s;

$ins=['Aetna','Cigna','UnitedHealthcare','Blue Cross Blue Shield','Humana','Medicare','Medicaid','Kaiser Permanente','Anthem','Tricare'];
$den=['Missing prior authorization','Patient not eligible on date of service','Duplicate claim','Service not covered by plan','Timely filing limit exceeded','Incorrect patient demographics','Medical necessity not established','Coordination of benefits issue','Invalid procedure/diagnosis code combination','Out-of-network provider'];
$pick=function($a){ return $a[mt_rand(0,count($a)-1)]; };

$f=fopen($out,'w');
fputcsv($f,['claim_id','patient_id','insurance','dos','amount','status','denial_reason','assigned_to']);
$n=$max;
for($i=0;$i<$N;$i++){
  $n++;
  $pid=$pts[$i<count($pts)?$i:mt_rand(0,count($pts)-1)];   // har patient ko kam se kam 1 claim
  if($i<count($pts) && mt_rand(1,100)<=15) $pid=$pts[mt_rand(0,count($pts)-1)];
  $dos=date('Y-m-d',strtotime('-'.mt_rand(3,180).' days'));
  $r=mt_rand(1,100);
  $amt=$r<=45?mt_rand(7500,25000)/100:($r<=85?mt_rand(25000,90000)/100:mt_rand(90000,350000)/100);
  $st=$pick($statuses);
  $dr=($deniedName!==null && $st===$deniedName)?$pick($den):'';
  $as=($users && mt_rand(1,100)<=70)?$pick($users):'';
  fputcsv($f,['CLM'.$n,$pid,$pick($ins),$dos,number_format($amt,2,'.',''),$st,$dr,$as]);
}
fclose($f);
echo "Created: $out  ($N claims)\nStatuses used: ".implode(', ',$statuses)."\nAssigned users: ".($users?implode(', ',$users):'(none - column khali)')."\n";
