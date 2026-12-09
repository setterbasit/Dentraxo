<?php
// Create AND edit patient (edit: new_patient.php?id=PT1001)
require_once __DIR__."/patient_common.php";
pt_ensure_schema($conn);
$ic = mysqli_query($conn, "SHOW COLUMNS FROM patients LIKE 'insurance_name'");
if($ic && mysqli_num_rows($ic) == 0){
    mysqli_query($conn, "ALTER TABLE patients ADD COLUMN insurance_name VARCHAR(100) NULL, ADD COLUMN insurance_member_id VARCHAR(50) NULL");
}
$edit_id=trim($_GET['id'] ?? ''); $is_edit=($edit_id!=='');
$rec=null;
if($is_edit){ $rec=db_one($conn,"SELECT * FROM patients WHERE patient_id=?",'s',[$edit_id]); if(!$rec){ header("Location: patient_list.php"); exit(); } }
$errors=[]; $f=pt_clean($rec ?: []);
$is_post = ($_SERVER['REQUEST_METHOD']==='POST');
$ins_name = $is_post ? trim($_POST['insurance_name'] ?? '') : trim($rec['insurance_name'] ?? '');
$ins_id   = $is_post ? trim($_POST['insurance_member_id'] ?? '') : trim($rec['insurance_member_id'] ?? '');
if($_SERVER['REQUEST_METHOD']==='POST'){
    $f=pt_clean($_POST);
    if(!pt_csrf_ok()) $errors[]='Session expired, please submit again';
    if(!$errors) $errors=pt_validate($f,$conn,$is_edit?$edit_id:'');
    if(($ins_name==='') != ($ins_id==='')) $errors[]='Insurance name aur Member ID dono bharo (ya dono khali chhodo)';
    if(!$errors){
        $v=array_map('nn',$f);
        if($is_edit){
            $ok=db_run($conn,"UPDATE patients SET first_name=?,last_name=?,dob=?,mobile=?,gender=?,email=?,address=?,city=?,state=?,zipcode=? WHERE patient_id=?",'sssssssssss',
                [$v['first_name'],$v['last_name'],$v['dob'],$v['mobile'],$v['gender'],$v['email'],$v['address'],$v['city'],$v['state'],$v['zipcode'],$edit_id]);
            db_run($conn,"UPDATE patients SET insurance_name=?,insurance_member_id=? WHERE patient_id=?",'sss',[nn($ins_name),nn($ins_id),$edit_id]);
            if($ok){ header("Location: patient.php?patient_id=".urlencode($edit_id)."&msg=updated"); exit(); }
        } else {
            $new=null;
            for($i=0;$i<3 && !$new;$i++){
                $pid=pt_next_id($conn);
                if(db_run($conn,"INSERT INTO patients (patient_id,first_name,last_name,dob,mobile,gender,email,address,city,state,zipcode) VALUES (?,?,?,?,?,?,?,?,?,?,?)",'sssssssssss',
                    [$pid,$v['first_name'],$v['last_name'],$v['dob'],$v['mobile'],$v['gender'],$v['email'],$v['address'],$v['city'],$v['state'],$v['zipcode']])) $new=$pid;
            }
            if($new){ db_run($conn,"UPDATE patients SET insurance_name=?,insurance_member_id=? WHERE patient_id=?",'sss',[nn($ins_name),nn($ins_id),$new]); }
            if($new){ header("Location: patient.php?patient_id=".urlencode($new)."&msg=created"); exit(); }
        }
        $errors[]='Could not save to the database. Please try again.';
    }
}
page_header($is_edit?'Edit Patient':'New Patient',pt_css(),'patients');
?>
<div class="pt-wrap">
<h2><?php echo $is_edit?'Edit Patient '.e($edit_id):'New Patient'; ?></h2>
<?php if($errors): ?><div class="pt-msg err"><?php echo implode('<br>',array_map('e',$errors)); ?></div><?php endif; ?>
<form method="post" class="pt-card pt-form" autocomplete="off">
<input type="hidden" name="csrf" value="<?php echo e(pt_csrf()); ?>">
<div class="row">
 <div><label>First name *</label><input name="first_name" maxlength="100" required value="<?php echo e($f['first_name']); ?>"></div>
 <div><label>Last name *</label><input name="last_name" maxlength="100" required value="<?php echo e($f['last_name']); ?>"></div>
 <div><label>Date of birth</label><input type="date" name="dob" max="<?php echo date('Y-m-d'); ?>" value="<?php echo e($f['dob']); ?>"></div>
 <div><label>Gender</label><select name="gender"><option value="">--</option><?php foreach(['Male','Female','Other'] as $g) echo '<option'.($f['gender']===$g?' selected':'').'>'.$g.'</option>'; ?></select></div>
 <div><label>Mobile</label><input name="mobile" maxlength="20" value="<?php echo e($f['mobile']); ?>"></div>
 <div><label>Email</label><input type="email" name="email" maxlength="120" value="<?php echo e($f['email']); ?>"></div>
 <div><label>Address</label><input name="address" maxlength="200" value="<?php echo e($f['address']); ?>"></div>
 <div><label>City</label><input name="city" maxlength="60" value="<?php echo e($f['city']); ?>"></div>
 <div><label>State</label><input name="state" maxlength="30" value="<?php echo e($f['state']); ?>"></div>
 <div><label>Zip code</label><input name="zipcode" maxlength="12" value="<?php echo e($f['zipcode']); ?>"></div>
 <div><label>Insurance Provider</label><input name="insurance_name" maxlength="100" list="insList" placeholder="e.g. Delta Dental" value="<?php echo e($ins_name); ?>">
  <datalist id="insList"><?php foreach(['Delta Dental','MetLife','Cigna Dental','Aetna','Guardian','United Concordia','Humana','Blue Cross Blue Shield','Anthem','Self-Pay'] as $i) echo '<option value="'.e($i).'">'; ?></datalist></div>
 <div><label>Insurance / Member ID</label><input name="insurance_member_id" maxlength="50" placeholder="e.g. DD123456789" value="<?php echo e($ins_id); ?>"></div>
</div>
<p style="margin-top:14px"><button class="pt-btn ok"><?php echo $is_edit?'Update Patient':'Save Patient'; ?></button>
<a class="pt-btn gr" href="<?php echo $is_edit?'patient.php?patient_id='.urlencode($edit_id):'patient_list.php'; ?>">Cancel</a></p>
</form></div>
<?php page_footer();
