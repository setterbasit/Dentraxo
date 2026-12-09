<?php
// Shared helpers for all patient pages. Uses existing config/db.php, helpers.php, layout.php.
if(session_status()===PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['username'])){ header("Location: login.php"); exit(); }
include_once __DIR__."/config/db.php";
require_once __DIR__."/layout.php";

function pt_csrf(){ if(empty($_SESSION['pt_csrf'])) $_SESSION['pt_csrf']=bin2hex(random_bytes(16)); return $_SESSION['pt_csrf']; }
function pt_csrf_ok(){ return hash_equals($_SESSION['pt_csrf'] ?? '', $_POST['csrf'] ?? ''); }
function pt_is_admin(){ return (($_SESSION['role'] ?? '') === 'admin'); }

// Adds contact columns to patients if missing (existing data/columns untouched)
function pt_ensure_schema($conn){
    static $done=false; if($done) return; $done=true;
    $have = array_column(db_all($conn,"SHOW COLUMNS FROM patients"),'Field');
    foreach(['email'=>'VARCHAR(120)','address'=>'VARCHAR(200)','city'=>'VARCHAR(60)','state'=>'VARCHAR(30)','zipcode'=>'VARCHAR(12)'] as $c=>$t){
        if(!in_array($c,$have,true)) mysqli_query($conn,"ALTER TABLE patients ADD COLUMN $c $t NULL");
    }
}
function pt_next_id($conn){
    $max=(int)db_val($conn,"SELECT MAX(CAST(SUBSTRING(patient_id,3) AS UNSIGNED)) FROM patients WHERE patient_id LIKE 'PT%'");
    $n=max(1000,$max)+1;
    while(db_one($conn,"SELECT patient_id FROM patients WHERE patient_id=?",'s',['PT'.$n])) $n++;
    return 'PT'.$n;
}
function pt_fields(){ return ['first_name','last_name','dob','mobile','gender','email','address','city','state','zipcode']; }
function pt_clean($src){ $f=[]; foreach(pt_fields() as $k) $f[$k]=trim((string)($src[$k] ?? '')); return $f; }
function pt_validate($f,$conn,$ignore=''){
    $e=[]; $lim=['first_name'=>100,'last_name'=>100,'mobile'=>20,'email'=>120,'address'=>200,'city'=>60,'state'=>30,'zipcode'=>12];
    if($f['first_name']==='') $e[]='First name is required';
    if($f['last_name']==='')  $e[]='Last name is required';
    foreach($lim as $k=>$m){ if(strlen($f[$k])>$m) $e[]=ucfirst(str_replace('_',' ',$k))." is too long (max $m)"; }
    if($f['dob']!==''){
        $d=DateTime::createFromFormat('Y-m-d',$f['dob']);
        if(!$d || $d->format('Y-m-d')!==$f['dob']) $e[]='Date of birth is invalid';
        elseif($f['dob']>date('Y-m-d')) $e[]='Date of birth cannot be in the future';
    }
    if($f['mobile']!=='' && !preg_match('/^[0-9+\-\s()]{7,20}$/',$f['mobile'])) $e[]='Mobile number is invalid (digits, + - ( ) only)';
    if($f['gender']!=='' && !in_array($f['gender'],['Male','Female','Other'],true)) $e[]='Gender is invalid';
    if($f['email']!=='' && !filter_var($f['email'],FILTER_VALIDATE_EMAIL)) $e[]='Email is invalid';
    if(!$e){ // duplicate prevention
        if($f['dob']!=='') $dup=db_one($conn,"SELECT patient_id FROM patients WHERE first_name=? AND last_name=? AND dob=? AND patient_id<>? LIMIT 1",'ssss',[$f['first_name'],$f['last_name'],$f['dob'],$ignore]);
        elseif($f['mobile']!=='') $dup=db_one($conn,"SELECT patient_id FROM patients WHERE first_name=? AND last_name=? AND mobile=? AND patient_id<>? LIMIT 1",'ssss',[$f['first_name'],$f['last_name'],$f['mobile'],$ignore]);
        else $dup=null;
        if($dup) $e[]='A patient with the same name and '.($f['dob']!==''?'date of birth':'mobile').' already exists ('.$dup['patient_id'].')';
    }
    return $e;
}
function pt_age($dob){ if(!$dob) return ''; try{ return (new DateTime($dob))->diff(new DateTime())->y; }catch(Throwable $x){ return ''; } }
function pt_css(){ return '
.pt-wrap{padding:15px;overflow:auto;height:calc(100vh - 130px)}
.pt-wrap h2{margin:0 0 12px;color:#2b67b0}
.pt-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px}
.pt-bar form{display:flex;gap:8px;flex-wrap:wrap}
.pt-bar input,.pt-form input,.pt-form select{padding:7px 10px;border:1px solid #ccc;border-radius:4px;font-size:13px;box-sizing:border-box}
.pt-btn{display:inline-block;padding:7px 14px;background:#2563eb;color:#fff;border:0;border-radius:4px;font-size:13px;text-decoration:none;cursor:pointer}
.pt-btn.gr{background:#6b7280}.pt-btn.ok{background:#16a34a}.pt-btn.am{background:#d97706}.pt-btn.rd{background:#dc2626}.pt-btn.sm{padding:3px 9px;font-size:12px}
.pt-tbl{width:100%;border-collapse:collapse;background:#fff;font-size:13px;border:1px solid #ccc}
.pt-tbl th{background:linear-gradient(#dcecff,#bdd7f4);padding:9px 10px;text-align:left;border:1px solid #97b3d6;white-space:nowrap}
.pt-tbl td{padding:8px 10px;border:1px solid #e0e0e0}.pt-tbl tr:hover td{background:#fff6c7}
.pt-scroll{overflow-x:auto}
.pt-msg{padding:10px 14px;border-radius:4px;margin-bottom:12px;font-size:13px}
.pt-msg.ok{background:#dcfce7;color:#166534;border:1px solid #86efac}.pt-msg.err{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5}
.pt-card{background:#fff;border:1px solid #ccc;border-radius:6px;padding:16px;margin-bottom:14px}
.pt-card h3{margin:0 0 10px;color:#2b67b0;font-size:15px}
.pt-form .row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
.pt-form label{display:block;font-size:12px;color:#555;margin-bottom:3px}.pt-form input,.pt-form select{width:100%}
.pt-kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px}
.pt-kv div span{display:block;font-size:11px;color:#888}.pt-kv div b{font-size:14px}
.pt-pg a,.pt-pg span{display:inline-block;padding:4px 10px;margin:2px;border:1px solid #ccc;border-radius:4px;background:#fff;text-decoration:none;color:#2563eb;font-size:12px}
.pt-pg span{background:#2563eb;color:#fff;border-color:#2563eb}
.pt-empty{text-align:center;color:#888;padding:30px}
'; }
