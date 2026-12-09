<?php
require_once __DIR__."/patient_common.php";
pt_ensure_schema($conn);
function pt_sig($conn){ return (int)db_val($conn,"SELECT COUNT(*) FROM patients").'|'.(string)db_val($conn,"SELECT MAX(created_at) FROM patients"); }
if(isset($_GET['sig'])){ header('Content-Type: application/json'); echo json_encode(['sig'=>pt_sig($conn)]); exit(); }
$flash=$_SESSION['pt_flash'] ?? null; unset($_SESSION['pt_flash']);
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='delete'){
    $pid=trim($_POST['patient_id'] ?? '');
    if(!pt_csrf_ok()) $flash=['err','Session expired, please try again'];
    elseif(!pt_is_admin()) $flash=['err','Only admin users can delete patients'];
    else{
        $cl=(int)db_val($conn,"SELECT COUNT(*) FROM claims WHERE patient_id=?",'s',[$pid]);
        $ap=(int)db_val($conn,"SELECT COUNT(*) FROM appointments WHERE patient_id=?",'s',[$pid]);
        if($cl||$ap) $flash=['err',"Cannot delete $pid: patient has $cl claim(s) and $ap appointment(s)."];
        elseif(db_run($conn,"DELETE FROM patients WHERE patient_id=?",'s',[$pid])) $flash=['ok',"Patient $pid deleted"];
        else $flash=['err','Delete failed'];
    }
    $_SESSION['pt_flash']=$flash; header('Location: patient_list.php'); exit();
}
$q=trim($_GET['q'] ?? ''); $per=50; $pg=max(1,(int)($_GET['p'] ?? 1));
$w=''; $p=[]; $t='';
if($q!==''){ $w=" WHERE patient_id LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR mobile LIKE ? OR CONCAT(first_name,' ',last_name) LIKE ?"; $l="%$q%"; $p=[$l,$l,$l,$l,$l]; $t='sssss'; }
$total=(int)db_val($conn,"SELECT COUNT(*) FROM patients$w",$t,$p);
$pages=max(1,(int)ceil($total/$per)); $pg=min($pg,$pages); $off=($pg-1)*$per;
$rows=db_all($conn,"SELECT * FROM patients$w ORDER BY created_at DESC, patient_id DESC LIMIT $per OFFSET $off",$t,$p);
$msg=$_GET['msg'] ?? '';
page_header('Patients',pt_css(),'patients');
?>
<div class="pt-wrap">
<h2>Patients</h2>
<?php if($flash): ?><div class="pt-msg <?php echo $flash[0]; ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<div class="pt-bar">
 <form method="get"><input name="q" value="<?php echo e($q); ?>" placeholder="Search ID, name, mobile"><button class="pt-btn">Search</button><?php if($q!=='') echo '<a class="pt-btn gr" href="patient_list.php">Clear</a>'; ?></form>
 <span><b><?php echo $total; ?></b> records &nbsp; <a class="pt-btn ok" href="new_patient.php">+ New Patient</a></span>
</div>
<div class="pt-scroll"><table class="pt-tbl"><tr><th>Patient ID<th>Name<th>DOB<th>Age<th>Gender<th>Mobile<th>Email<th>City<th>Registered<th>Actions</tr>
<?php foreach($rows as $r): $id=urlencode($r['patient_id']); ?>
<tr><td><b><?php echo e($r['patient_id']); ?></b><td><?php echo e(trim($r['first_name'].' '.$r['last_name'])); ?><td><?php echo e($r['dob']); ?><td><?php echo e(pt_age($r['dob'])); ?>
<td><?php echo e($r['gender']); ?><td><?php echo e($r['mobile']); ?><td><?php echo e($r['email'] ?? ''); ?><td><?php echo e($r['city'] ?? ''); ?><td><?php echo e(substr((string)$r['created_at'],0,10)); ?>
<td style="white-space:nowrap"><a class="pt-btn sm" href="patient.php?patient_id=<?php echo $id; ?>">View</a>
 <a class="pt-btn sm am" href="new_patient.php?id=<?php echo $id; ?>">Edit</a>
 <?php if(pt_is_admin()): ?><form method="post" style="display:inline" onsubmit="return confirm('Delete patient <?php echo e($r['patient_id']); ?>? This cannot be undone.')">
 <input type="hidden" name="csrf" value="<?php echo e(pt_csrf()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="patient_id" value="<?php echo e($r['patient_id']); ?>"><button class="pt-btn sm rd">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; if(!$rows) echo '<tr><td colspan="10" class="pt-empty">No patients found. Click "+ New Patient" to add one.</td></tr>'; ?>
</table></div>
<div class="pt-pg" style="margin-top:10px"><?php for($i=1;$i<=$pages;$i++) echo $i===$pg?"<span>$i</span>":'<a href="?q='.urlencode($q).'&p='.$i.'">'.$i.'</a>'; ?></div>
</div>
<script>
(function(){var sig=<?php echo json_encode(pt_sig($conn)); ?>;
setInterval(function(){var a=document.activeElement;if(document.hidden||(a&&a.tagName==='INPUT'))return;
fetch('patient_list.php?sig=1',{credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(j.sig!==sig)location.reload();}).catch(function(){});},8000);})();
</script>
<?php page_footer();
