<?php
require_once __DIR__."/patient_common.php";
pt_ensure_schema($conn);
$pid=trim($_GET['patient_id'] ?? '');
$p=db_one($conn,"SELECT * FROM patients WHERE patient_id=?",'s',[$pid]);
if(!$p){ header("Location: patient_list.php"); exit(); }
$claims=db_all($conn,"SELECT * FROM claims WHERE patient_id=? ORDER BY created_at DESC",'s',[$pid]);
$appts=db_all($conn,"SELECT * FROM appointments WHERE patient_id=? ORDER BY appt_date DESC, start_time DESC",'s',[$pid]);
$has_cd=file_exists(__DIR__.'/claim_details.php'); $billed=0; foreach($claims as $c) $billed+=(float)$c['amount'];
$m=$_GET['msg'] ?? ''; $note=['created'=>'Patient saved successfully','updated'=>'Patient updated successfully'][$m] ?? '';
page_header('Patient '.$pid,pt_css(),'patients');
?>
<div class="pt-wrap">
<h2><?php echo e(trim($p['first_name'].' '.$p['last_name'])); ?> <small style="color:#888;font-size:13px">(<?php echo e($pid); ?>)</small></h2>
<?php if($note): ?><div class="pt-msg ok"><?php echo e($note); ?></div><?php endif; ?>
<p><a class="pt-btn gr" href="patient_list.php">&larr; All patients</a> <a class="pt-btn am" href="new_patient.php?id=<?php echo urlencode($pid); ?>">Edit</a>
 <?php if(file_exists(__DIR__.'/new_claim.php')): ?><a class="pt-btn ok" href="new_claim.php?patient_id=<?php echo urlencode($pid); ?>">+ New Claim</a><?php endif; ?> <a class="pt-btn" href="appointments.php">Appointments</a></p>
<div class="pt-card"><h3>Details</h3><div class="pt-kv">
<div><span>DOB / Age</span><b><?php echo e($p['dob'] ?: '-'); ?><?php if($p['dob']) echo ' ('.e(pt_age($p['dob'])).')'; ?></b></div>
<div><span>Gender</span><b><?php echo e($p['gender'] ?: '-'); ?></b></div>
<div><span>Mobile</span><b><?php echo e($p['mobile'] ?: '-'); ?></b></div>
<div><span>Email</span><b><?php echo e($p['email'] ?? '') ?: '-'; ?></b></div>
<div><span>Address</span><b><?php echo e(trim(($p['address'] ?? '').' '.($p['city'] ?? '').' '.($p['state'] ?? '').' '.($p['zipcode'] ?? ''))) ?: '-'; ?></b></div>
<div><span>Registered</span><b><?php echo e($p['created_at']); ?></b></div>
<div><span>Claims / Total billed</span><b><?php echo count($claims); ?> / <?php echo money($billed); ?></b></div></div></div>
<div class="pt-card"><h3>Claims</h3><div class="pt-scroll"><table class="pt-tbl"><tr><th>Claim ID<th>Insurance<th>DOS<th>Amount<th>Status<th>Assigned<th>Created</tr>
<?php foreach($claims as $c): ?><tr><td><?php echo $has_cd ? '<a href="claim_details.php?claim_id='.urlencode($c['claim_id']).'"><b>'.e($c['claim_id']).'</b></a>' : '<b>'.e($c['claim_id']).'</b>'; ?><td><?php echo e($c['insurance']); ?><td><?php echo e($c['dos']); ?><td><?php echo money($c['amount']); ?><td><?php echo badge($c['status']); ?><td><?php echo e($c['assigned_to']); ?><td><?php echo e(substr((string)$c['created_at'],0,10)); ?></tr>
<?php endforeach; if(!$claims) echo '<tr><td colspan="7" class="pt-empty">No claims yet</td></tr>'; ?></table></div></div>
<div class="pt-card"><h3>Appointments</h3><div class="pt-scroll"><table class="pt-tbl"><tr><th>Date<th>Time<th>Procedure<th>Doctor<th>Location<th>Status</tr>
<?php foreach($appts as $a): ?><tr><td><?php echo e($a['appt_date']); ?><td><?php echo e(substr((string)$a['start_time'],0,5)); ?><td><?php echo e($a['procedure_code'].' '.$a['procedure_desc']); ?><td><?php echo e($a['doctor']); ?><td><?php echo e($a['location']); ?><td><?php echo badge($a['status']); ?></tr>
<?php endforeach; if(!$appts) echo '<tr><td colspan="6" class="pt-empty">No appointments yet</td></tr>'; ?></table></div></div>
<?php if(pt_is_admin()): ?><form method="post" action="patient_list.php" onsubmit="return confirm('Delete this patient permanently?')"><input type="hidden" name="csrf" value="<?php echo e(pt_csrf()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="patient_id" value="<?php echo e($pid); ?>"><button class="pt-btn rd">Delete Patient</button></form><?php endif; ?>
</div>
<?php page_footer();
