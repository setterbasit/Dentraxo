<?php
require_once __DIR__."/rcm_crud.php";
rc_crud(['title'=>'Eligibility','single'=>'Eligibility Check','active'=>'eligibility','table'=>'rcm_eligibility','order'=>'check_date DESC, id DESC',
 'search'=>['patient_id','insurance','member_id'],'status_col'=>'coverage_status',
 'cols'=>[
  'patient_id'=>['label'=>'Patient ID','req'=>1,'max'=>20,'dl'=>'patients','show'=>1],
  'insurance'=>['label'=>'Insurance','max'=>100,'dl'=>'payers','show'=>1],
  'member_id'=>['label'=>'Member ID','max'=>30,'show'=>1],
  'check_date'=>['label'=>'Check date','type'=>'date','req'=>1,'show'=>1],
  'coverage_status'=>['label'=>'Coverage status','type'=>'select','opts'=>['Active','Inactive','Pending'],'req'=>1,'default'=>'Active','show'=>1],
  'plan_type'=>['label'=>'Plan type','type'=>'select','opts'=>['PPO','HMO','DHMO','Indemnity','Medicare','Medicaid'],'show'=>1],
  'copay'=>['label'=>'Copay','type'=>'number','show'=>1],
  'deductible'=>['label'=>'Deductible','type'=>'number','show'=>1],
  'notes'=>['label'=>'Notes','max'=>255]
 ]]);
