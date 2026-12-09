<?php
if(php_sapi_name()!=='cli') die();
chdir(__DIR__); include __DIR__.'/config/db.php';
mt_srand(2026);
$pick=function($a){return $a[mt_rand(0,count($a)-1)];};
$today=date('Y-m-d');
$cols=[]; $r=mysqli_query($conn,"SHOW COLUMNS FROM appointments"); while($x=mysqli_fetch_assoc($r)) $cols[$x['Field']]=$x;
echo "Columns: ".implode(', ',array_keys($cols))."\n";
$distinct=function($f) use($conn,$cols){ if(!isset($cols[$f])) return []; $o=[]; $r=mysqli_query($conn,"SELECT DISTINCT $f FROM appointments WHERE $f IS NOT NULL AND $f<>''"); while($x=mysqli_fetch_row($r)) $o[]=$x[0]; return $o; };
$locs=array_values(array_diff($distinct('location'),['Main Clinic','Downtown Office','Westside Clinic'])); if(!$locs) $locs=['Complete Dental Care - Jackson'];
$ops=$distinct('operatory'); if(!$ops) $ops=['Operatory 1','Operatory 2','Operatory 3'];
$docs=array_values(array_diff($distinct('doctor'),['Dr. James Patel','Dr. Emily Carter'])); if(!$docs) $docs=['Dr. Sarah Mitchell','Dr. Emily Watson'];
$procs=[];
if(isset($cols['procedure_code'])){
  $q=isset($cols['procedure_desc'])?"SELECT DISTINCT procedure_code, procedure_desc FROM appointments":"SELECT DISTINCT procedure_code, '' FROM appointments";
  $r=mysqli_query($conn,$q); while($x=mysqli_fetch_row($r)) if(preg_match('/^D\d+/',$x[0])) $procs[$x[0]]=[$x[0],$x[1],0];
  $procs=array_values($procs);
}
if(count($procs)<4) $procs=[['D0120','Periodic Oral Evaluation',30],['D1110','Prophylaxis - Adult',45],['D0210','Full Mouth X-rays',30],['D2391','Resin Composite - 1 Surface',45],['D2740','Crown - Porcelain',90],['D3310','Root Canal - Anterior',90],['D7140','Extraction - Erupted Tooth',45],['D0140','Limited Oral Evaluation',30]];
$durmap=['D3310'=>90,'D2740'=>90,'D1110'=>45,'D7140'=>45,'D2391'=>45];
echo "Locations: ".implode(' | ',$locs)."\nOperatories: ".implode(' | ',$ops)."\nDoctors: ".implode(' | ',$docs)."\nProcedures: ".count($procs)."\n";
$pts=[]; $r=mysqli_query($conn,"SELECT patient_id FROM patients"); while($x=mysqli_fetch_row($r)) $pts[]=$x[0];
if(!$pts) die("Patients table khali hai\n");

function mm($t){ $p=explode(':',$t); return (int)$p[0]*60+(int)($p[1]??0); }
function tm($m){ return sprintf('%02d:%02d:00',intdiv($m,60),$m%60); }
function isfree($l,$s,$e){ foreach($l as $b) if($s<$b[1] && $e>$b[0]) return false; return true; }
$bOp=[];$bDoc=[];$bPt=[];
$sel="patient_id,appt_date,start_time".(isset($cols['end_time'])?",end_time":",start_time")
    .(isset($cols['location'])?",location":",''").(isset($cols['operatory'])?",operatory":",''").(isset($cols['doctor'])?",doctor":",''");
$r=mysqli_query($conn,"SELECT $sel FROM appointments");
while($x=mysqli_fetch_row($r)){ $s=mm($x[2]); $e=mm($x[3]); if($e<=$s) $e=$s+30; $d=$x[1];
  $bOp[$x[4].'|'.$x[5].'|'.$d][]=[$s,$e]; $bDoc[$x[6].'|'.$d][]=[$s,$e]; $bPt[$x[0].'|'.$d][]=[$s,$e]; }

$notes=['Follow-up','Routine checkup','New patient','Pain in lower right','Sensitivity to cold','Crown fitting','Cleaning due','Latex allergy - use nitrile'];
$ins=0;
for($d=-7;$d<=14;$d++){
  $date=date('Y-m-d',strtotime("$today $d days")); if(date('N',strtotime($date))==7) continue;
  foreach($locs as $loc) foreach($ops as $op){
    $m=9*60;
    while($m<17*60){
      if($m>=13*60 && $m<14*60){ $m=14*60; continue; }
      if(mt_rand(1,100)>80){ $m+=30; continue; }
      $pr=$pick($procs); $dur=$durmap[$pr[0]] ?? $pick([30,45,60]);
      $e=$m+$dur; if($e>17*60){ $m+=30; continue; }
      if(!isfree($bOp[$loc.'|'.$op.'|'.$date]??[],$m,$e)){ $m+=30; continue; }
      $doc=null; $dd=$docs; shuffle($dd); foreach($dd as $c) if(isfree($bDoc[$c.'|'.$date]??[],$m,$e)){ $doc=$c; break; }
      if($doc===null){ $m+=30; continue; }
      $pid=null; for($t=0;$t<30;$t++){ $c=$pick($pts); if(isfree($bPt[$c.'|'.$date]??[],$m,$e)){ $pid=$c; break; } }
      if($pid===null){ $m+=30; continue; }
      if($date<$today){ $q=mt_rand(1,100); $st=$q<=80?'Completed':($q<=90?'Cancelled':'No Show'); }
      elseif($date===$today){ $st=mt_rand(0,1)?'Confirmed':'Scheduled'; }
      else{ $q=mt_rand(1,100); $st=$q<=60?'Scheduled':($q<=95?'Confirmed':'Cancelled'); }
      $v=['patient_id'=>$pid,'appt_date'=>$date,'start_time'=>tm($m),'end_time'=>tm($e),'duration'=>$dur,'location'=>$loc,'operatory'=>$op,'doctor'=>$doc,
          'procedure_code'=>$pr[0],'procedure_desc'=>$pr[1],'status'=>$st,'notes'=>$pick($notes),'created_at'=>date('Y-m-d H:i:s')];
      $names=[];$vals=[];
      foreach($cols as $f=>$c){
        if(stripos($c['Extra'],'auto_increment')!==false) continue;
        if(array_key_exists($f,$v)){ $names[]=$f; $vals[]=$v[$f]; continue; }
        if($c['Null']==='NO' && $c['Default']===null){ $names[]=$f; $vals[]=preg_match('/int|decimal|float|double/i',$c['Type'])?0:''; }
      }
      $s2=mysqli_prepare($conn,"INSERT INTO appointments (".implode(',',$names).") VALUES (".implode(',',array_fill(0,count($names),'?')).")");
      if(!$s2) die("Prepare fail: ".mysqli_error($conn)."\n");
      mysqli_stmt_bind_param($s2,str_repeat('s',count($vals)),...$vals);
      if(!mysqli_stmt_execute($s2)) die("Insert fail: ".mysqli_stmt_error($s2)."\n");
      mysqli_stmt_close($s2); $ins++;
      $bOp[$loc.'|'.$op.'|'.$date][]=[$m,$e]; $bDoc[$doc.'|'.$date][]=[$m,$e]; $bPt[$pid.'|'.$date][]=[$m,$e];
      $m=$e;
    }
  }
}
echo "Appointments inserted: $ins\n";
