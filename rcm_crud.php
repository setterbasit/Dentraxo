<?php
// Generic list/add/edit/delete module (Insurance, Payments, Prior Auth)
require_once __DIR__."/patient_common.php";

mysqli_query($conn,"CREATE TABLE IF NOT EXISTS rcm_insurance (id INT AUTO_INCREMENT PRIMARY KEY, payer_name VARCHAR(100) NOT NULL, payer_id VARCHAR(30), phone VARCHAR(25), email VARCHAR(120), address VARCHAR(200), city VARCHAR(60), state VARCHAR(30), zipcode VARCHAR(12), status VARCHAR(20) DEFAULT 'Active', notes VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY(payer_name))");
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS rcm_payments (id INT AUTO_INCREMENT PRIMARY KEY, claim_id VARCHAR(30), patient_id VARCHAR(20) NOT NULL, payer VARCHAR(100), payment_date DATE NOT NULL, amount DECIMAL(10,2) NOT NULL, method VARCHAR(20), reference_no VARCHAR(50), status VARCHAR(20) DEFAULT 'Posted', notes VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(patient_id), INDEX(claim_id))");
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS rcm_prior_auth (id INT AUTO_INCREMENT PRIMARY KEY, auth_no VARCHAR(40) NOT NULL, patient_id VARCHAR(20) NOT NULL, insurance VARCHAR(100), procedure_code VARCHAR(20), procedure_desc VARCHAR(150), request_date DATE NOT NULL, valid_from DATE, valid_to DATE, units INT, status VARCHAR(20) DEFAULT 'Pending', notes VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(patient_id), UNIQUE KEY(auth_no))");
if((int)db_val($conn,"SELECT COUNT(*) FROM rcm_insurance")===0){
  foreach([['Aetna','60054'],['Cigna','62308'],['UnitedHealthcare','87726'],['Blue Cross Blue Shield','00100'],['Humana','61101'],['Medicare','00400'],['Medicaid','00500'],['Kaiser Permanente','94320'],['Anthem','00200'],['Tricare','99726']] as $s)
    mysqli_query($conn,"INSERT IGNORE INTO rcm_insurance (payer_name,payer_id,status) VALUES ('".mysqli_real_escape_string($conn,$s[0])."','{$s[1]}','Active')");
}

function rc_validate($c,$f,$conn,$id){
  $e=[];
  foreach($c['cols'] as $k=>$d){
    $v=$f[$k]; $lab=$d['label']; $type=$d['type'] ?? 'text';
    if($v===''){ if(!empty($d['req'])) $e[]="$lab is required"; continue; }
    if(isset($d['max']) && strlen($v)>$d['max']) $e[]="$lab is too long (max {$d['max']})";
    if($type==='date'){ $x=DateTime::createFromFormat('Y-m-d',$v); if(!$x||$x->format('Y-m-d')!==$v) $e[]="$lab is invalid"; }
    elseif($type==='number'){ if(!is_numeric($v)||$v<0) $e[]="$lab must be a valid positive number"; }
    elseif($type==='select'){ if(!in_array($v,$d['opts'],true)) $e[]="$lab is invalid"; }
    elseif($type==='email'){ if(!filter_var($v,FILTER_VALIDATE_EMAIL)) $e[]="$lab is invalid"; }
  }
  if($e) return $e;
  if(isset($f['patient_id']) && !db_one($conn,"SELECT patient_id FROM patients WHERE patient_id=?",'s',[$f['patient_id']])) $e[]='Patient ID '.$f['patient_id'].' not found';
  if(!$e && !empty($f['claim_id'])){
    $cl=db_one($conn,"SELECT patient_id FROM claims WHERE claim_id=?",'s',[$f['claim_id']]);
    if(!$cl) $e[]='Claim '.$f['claim_id'].' not found';
    elseif(isset($f['patient_id']) && $cl['patient_id']!==$f['patient_id']) $e[]='Claim '.$f['claim_id'].' belongs to patient '.$cl['patient_id'];
  }
  if(!$e && !empty($f['valid_from']) && !empty($f['valid_to']) && $f['valid_to']<$f['valid_from']) $e[]='Valid to cannot be before valid from';
  if(!$e && !empty($c['unique'])){ $u=$c['unique']; if(db_one($conn,"SELECT id FROM {$c['table']} WHERE $u=? AND id<>? LIMIT 1",'si',[$f[$u],$id])) $e[]=$c['cols'][$u]['label'].' already exists'; }
  return $e;
}

function rc_crud($c){
  global $conn;
  $t=$c['table']; $cols=$c['cols']; $self=basename($_SERVER['PHP_SELF']);
  $act=$_GET['a'] ?? 'list'; $id=(int)($_GET['id'] ?? 0);
  $flash=$_SESSION['rc_flash'] ?? null; unset($_SESSION['rc_flash']);

  if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='delete'){
    if(!pt_csrf_ok()) $flash=['err','Session expired, please try again'];
    elseif(!pt_is_admin()) $flash=['err','Only admin users can delete records'];
    elseif(db_run($conn,"DELETE FROM $t WHERE id=?",'i',[(int)($_POST['id'] ?? 0)])) $flash=['ok','Record deleted'];
    else $flash=['err','Delete failed'];
    $_SESSION['rc_flash']=$flash; header("Location: $self"); exit();
  }

  /* ---------- FORM (new / edit) ---------- */
  if($act==='new' || $act==='edit'){
    $rec=null; $errors=[]; $f=[];
    if($act==='edit'){ $rec=db_one($conn,"SELECT * FROM $t WHERE id=?",'i',[$id]); if(!$rec){ header("Location: $self"); exit(); } }
    foreach($cols as $k=>$d) $f[$k]=(string)($rec[$k] ?? ($d['default'] ?? ''));
    if($act==='new' && isset($cols['patient_id']) && !empty($_GET['patient_id'])) $f['patient_id']=trim($_GET['patient_id']);
    if($_SERVER['REQUEST_METHOD']==='POST'){
      foreach($cols as $k=>$d) $f[$k]=trim((string)($_POST[$k] ?? ''));
      if(!pt_csrf_ok()) $errors[]='Session expired, please submit again';
      if(!$errors) $errors=rc_validate($c,$f,$conn,$act==='edit'?$id:0);
      if(!$errors){
        $vals=[]; foreach($cols as $k=>$d) $vals[]=($f[$k]==='')?null:$f[$k];
        $n=count($cols); $ok=false;
        try{
          if($act==='edit') $ok=db_run($conn,"UPDATE $t SET ".implode(',',array_map(function($k){return "$k=?";},array_keys($cols)))." WHERE id=?",str_repeat('s',$n).'i',array_merge($vals,[$id]));
          else $ok=db_run($conn,"INSERT INTO $t (".implode(',',array_keys($cols)).") VALUES (".implode(',',array_fill(0,$n,'?')).")",str_repeat('s',$n),$vals);
        }catch(Throwable $x){ $ok=false; }
        if($ok){ $_SESSION['rc_flash']=['ok',$act==='edit'?'Updated successfully':'Saved successfully']; header("Location: $self"); exit(); }
        $errors[]='Could not save to the database (duplicate value or DB error).';
      }
    }
    $title=($act==='edit'?'Edit ':'New ').$c['single'];
    page_header($title,pt_css(),$c['active']);
    echo '<div class="pt-wrap"><h2>'.e($title).'</h2>';
    if($errors) echo '<div class="pt-msg err">'.implode('<br>',array_map('e',$errors)).'</div>';
    echo '<form method="post" class="pt-card pt-form" autocomplete="off"><input type="hidden" name="csrf" value="'.e(pt_csrf()).'"><div class="row">';
    $dls=[];
    foreach($cols as $k=>$d){
      $type=$d['type'] ?? 'text'; $lab=e($d['label']).(!empty($d['req'])?' *':'');
      echo '<div><label>'.$lab.'</label>';
      if($type==='select'){
        echo '<select name="'.$k.'">'; if(empty($d['req'])) echo '<option value="">--</option>';
        foreach($d['opts'] as $o) echo '<option'.($f[$k]===$o?' selected':'').'>'.e($o).'</option>'; echo '</select>';
      } else {
        $it=in_array($type,['number','date','email'],true)?$type:'text';
        $extra=$type==='number'?' step="'.($d['step'] ?? '0.01').'" min="0"':'';
        $dl=''; if(!empty($d['dl'])){ $dl=' list="dl_'.$d['dl'].'"'; $dls[$d['dl']]=1; }
        echo '<input type="'.$it.'" name="'.$k.'"'.$extra.$dl.(isset($d['max'])?' maxlength="'.$d['max'].'"':'').(!empty($d['req'])?' required':'').' value="'.e($f[$k]).'">';
      }
      echo '</div>';
    }
    echo '</div>';
    if(isset($dls['patients'])){ echo '<datalist id="dl_patients">'; foreach(db_all($conn,"SELECT patient_id,first_name,last_name FROM patients ORDER BY patient_id LIMIT 3000") as $r) echo '<option value="'.e($r['patient_id']).'">'.e($r['first_name'].' '.$r['last_name']).'</option>'; echo '</datalist>'; }
    if(isset($dls['payers'])){ echo '<datalist id="dl_payers">'; foreach(db_all($conn,"SELECT payer_name FROM rcm_insurance WHERE status='Active' ORDER BY payer_name") as $r) echo '<option value="'.e($r['payer_name']).'">'; echo '</datalist>'; }
    echo '<p style="margin-top:14px"><button class="pt-btn ok">'.($act==='edit'?'Update':'Save').'</button> <a class="pt-btn gr" href="'.$self.'">Cancel</a></p></form></div>';
    page_footer(); return;
  }

  /* ---------- LIST ---------- */
  $q=trim($_GET['q'] ?? ''); $sf=trim($_GET['s'] ?? ''); $per=25; $pg=max(1,(int)($_GET['p'] ?? 1));
  $w=[]; $p=[]; $ty='';
  if($q!==''){
    $parts=[]; foreach($c['search'] as $k){ $parts[]="$k LIKE ?"; $p[]="%$q%"; $ty.='s'; }
    if(isset($cols['patient_id'])){
      $ids=[]; foreach(db_all($conn,"SELECT patient_id FROM patients WHERE CONCAT(first_name,' ',last_name) LIKE ? LIMIT 300",'s',["%$q%"]) as $r) $ids[]="'".mysqli_real_escape_string($conn,$r['patient_id'])."'";
      if($ids) $parts[]="patient_id IN (".implode(',',$ids).")";
    }
    $w[]='('.implode(' OR ',$parts).')';
  }
  if($sf!=='' && !empty($c['status_col'])){ $w[]=$c['status_col'].'=?'; $p[]=$sf; $ty.='s'; }
  $wh=$w?' WHERE '.implode(' AND ',$w):'';
  $total=(int)db_val($conn,"SELECT COUNT(*) FROM $t$wh",$ty,$p);
  $pages=max(1,(int)ceil($total/$per)); $pg=min($pg,$pages); $off=($pg-1)*$per;
  $rows=db_all($conn,"SELECT * FROM $t$wh ORDER BY {$c['order']} LIMIT $per OFFSET $off",$ty,$p);
  $sum=!empty($c['sum'])?(float)db_val($conn,"SELECT COALESCE(SUM({$c['sum']}),0) FROM $t$wh",$ty,$p):null;
  $names=[];
  if(isset($cols['patient_id']) && $rows){
    $ids=[]; foreach($rows as $r) $ids[]="'".mysqli_real_escape_string($conn,$r['patient_id'])."'";
    foreach(db_all($conn,"SELECT patient_id,first_name,last_name FROM patients WHERE patient_id IN (".implode(',',array_unique($ids)).")") as $x) $names[$x['patient_id']]=trim($x['first_name'].' '.$x['last_name']);
  }
  page_header($c['title'],pt_css(),$c['active']);
  echo '<div class="pt-wrap"><h2>'.e($c['title']).'</h2>';
  if($flash) echo '<div class="pt-msg '.$flash[0].'">'.e($flash[1]).'</div>';
  echo '<div class="pt-bar"><form method="get"><input name="q" value="'.e($q).'" placeholder="Search">';
  if(!empty($c['status_col'])){ $sc=$cols[$c['status_col']]; echo '<select name="s" style="padding:7px 10px;border:1px solid #ccc;border-radius:4px"><option value="">All status</option>'; foreach($sc['opts'] as $o) echo '<option'.($sf===$o?' selected':'').'>'.e($o).'</option>'; echo '</select>'; }
  echo '<button class="pt-btn">Search</button>'.(($q!==''||$sf!=='')?'<a class="pt-btn gr" href="'.$self.'">Clear</a>':'').'</form>';
  echo '<span><b>'.$total.'</b> records'.($sum!==null?' &nbsp; Total: <b>'.money($sum).'</b>':'').' &nbsp; <a class="pt-btn ok" href="'.$self.'?a=new">+ New '.e($c['single']).'</a></span></div>';
  echo '<div class="pt-scroll"><table class="pt-tbl"><tr>';
  foreach($cols as $k=>$d) if(!empty($d['show'])) echo '<th>'.e($d['label']).'</th>';
  echo '<th>Actions</th></tr>';
  foreach($rows as $r){
    echo '<tr>';
    foreach($cols as $k=>$d){ if(empty($d['show'])) continue;
      if($k==='patient_id') echo '<td><b>'.e($r[$k]).'</b><br><small>'.e($names[$r[$k]] ?? '').'</small></td>';
      elseif($k===($c['status_col'] ?? '')) echo '<td>'.badge((string)$r[$k]).'</td>';
      elseif($k==='amount') echo '<td>'.money($r[$k]).'</td>';
      else echo '<td>'.e((string)($r[$k] ?? '')).'</td>';
    }
    echo '<td style="white-space:nowrap"><a class="pt-btn sm am" href="'.$self.'?a=edit&id='.(int)$r['id'].'">Edit</a> ';
    if(pt_is_admin()) echo '<form method="post" style="display:inline" onsubmit="return confirm(\'Delete this record?\')"><input type="hidden" name="csrf" value="'.e(pt_csrf()).'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int)$r['id'].'"><button class="pt-btn sm rd">Delete</button></form>';
    echo '</td></tr>';
  }
  if(!$rows) echo '<tr><td colspan="20" class="pt-empty">No records found. Click "+ New '.e($c['single']).'" to add one.</td></tr>';
  echo '</table></div><div class="pt-pg" style="margin-top:10px">';
  $qs='q='.urlencode($q).'&s='.urlencode($sf);
  for($i=1;$i<=$pages;$i++) echo $i===$pg?"<span>$i</span>":'<a href="?'.$qs.'&p='.$i.'">'.$i.'</a>';
  echo '</div></div>'; page_footer();
}
