<?php
if (php_sapi_name() !== 'cli') die();
chdir(__DIR__); include __DIR__.'/config/db.php';
mt_srand(55);
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS rcm_payments (id INT AUTO_INCREMENT PRIMARY KEY, claim_id VARCHAR(30), patient_id VARCHAR(20) NOT NULL, payer VARCHAR(100), payment_date DATE NOT NULL, amount DECIMAL(10,2) NOT NULL, method VARCHAR(20), reference_no VARCHAR(50), status VARCHAR(20) DEFAULT 'Posted', notes VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(patient_id), INDEX(claim_id))");
$pick=function($a){ return $a[mt_rand(0,count($a)-1)]; };
$today=date('Y-m-d');

$done=[]; $r=mysqli_query($conn,"SELECT DISTINCT claim_id FROM rcm_payments WHERE claim_id IS NOT NULL");
while($x=mysqli_fetch_row($r)) $done[$x[0]]=1;
$copays=(int)mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM rcm_payments WHERE payer='Patient'"))[0];

$st=mysqli_prepare($conn,"INSERT INTO rcm_payments (claim_id,patient_id,payer,payment_date,amount,method,reference_no,status,notes) VALUES (?,?,?,?,?,?,?,?,?)");
$ins=function($cl,$pid,$payer,$dt,$amt,$m,$ref,$s,$n) use($st){
  $amt=number_format($amt,2,'.','');
  mysqli_stmt_bind_param($st,'sssssssss',$cl,$pid,$payer,$dt,$amt,$m,$ref,$s,$n);
  return mysqli_stmt_execute($st);
};
$status=function(){ $r=mt_rand(1,100); return $r<=92?'Posted':($r<=97?'Pending':'Reversed'); };
$ref=function($m){ return $m==='Check'?'CHK'.mt_rand(100000,999999):($m==='EFT'?'EFT'.mt_rand(10000000,99999999):($m==='Credit Card'?'CC-'.mt_rand(100000,999999):'CASH'.mt_rand(1000,9999))); };

$n1=0; $n2=0; $tot=0;
// 1) claims ke against insurance payments
$res=mysqli_query($conn,"SELECT claim_id,patient_id,insurance,dos,amount,status FROM claims");
while($c=mysqli_fetch_assoc($res)){
  if(isset($done[$c['claim_id']])) continue;
  $s=strtolower((string)$c['status']); $amt=(float)$c['amount']; $pay=0; $note='';
  if(strpos($s,'paid')!==false){ $pay=round($amt*mt_rand(70,100)/100,2); $note='Insurance payment'; }
  elseif(strpos($s,'den')!==false){ continue; }
  elseif(mt_rand(1,100)<=25){ $pay=round($amt*mt_rand(30,60)/100,2); $note='Partial payment'; }
  else continue;
  if($pay<=0) continue;
  $dt=date('Y-m-d',strtotime($c['dos'].' +'.mt_rand(10,45).' days')); if($dt>$today) $dt=$today;
  $m=$pick(['EFT','EFT','EFT','Check']);
  if($ins($c['claim_id'],$c['patient_id'],$c['insurance'],$dt,$pay,$m,$ref($m),$status(),$note)){ $n1++; $tot+=$pay; }
}
// 2) patient copay payments
if($copays===0){
  $pts=[]; $r=mysqli_query($conn,"SELECT patient_id FROM patients ORDER BY RAND() LIMIT 60");
  while($x=mysqli_fetch_row($r)) $pts[]=$x[0];
  foreach($pts as $p){
    $amt=mt_rand(2,15)*5; $m=$pick(['Credit Card','Credit Card','Cash','Check']);
    $dt=date('Y-m-d',strtotime('-'.mt_rand(1,120).' days'));
    if($ins(null,$p,'Patient',$dt,$amt,$m,$ref($m),$status(),'Patient copay')){ $n2++; $tot+=$amt; }
  }
}
echo "Insurance payments: $n1\nPatient copays: $n2\nTotal amount: $".number_format($tot,2)."\n";
if($n1===0) echo "(claims table me paid/pending claims nahi mile - pehle claims import karo, phir ye dobara chalao)\n";
