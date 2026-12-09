<?php
require_once __DIR__."/rcm_crud.php";
rc_crud(['title'=>'Prior Authorization','single'=>'Prior Auth','active'=>'prior_auth','table'=>'rcm_prior_auth','order'=>'request_date DESC, id DESC',
 'search'=>['auth_no','patient_id','insurance','procedure_code'],'status_col'=>'status','unique'=>'auth_no',
 'cols'=>[
  'auth_no'=>['label'=>'Auth number','req'=>1,'max'=>40,'show'=>1],
  'patient_id'=>['label'=>'Patient ID','req'=>1,'max'=>20,'dl'=>'patients','show'=>1],
  'insurance'=>['label'=>'Insurance','max'=>100,'dl'=>'payers','show'=>1],
  'procedure_code'=>['label'=>'Procedure code','max'=>20,'show'=>1],
  'procedure_desc'=>['label'=>'Procedure description','max'=>150,'show'=>1],
  'request_date'=>['label'=>'Request date','type'=>'date','req'=>1,'show'=>1],
  'valid_from'=>['label'=>'Valid from','type'=>'date'],
  'valid_to'=>['label'=>'Valid to','type'=>'date','show'=>1],
  'units'=>['label'=>'Units','type'=>'number','step'=>'1','show'=>1],
  'status'=>['label'=>'Status','type'=>'select','opts'=>['Pending','Approved','Denied','Expired'],'req'=>1,'default'=>'Pending','show'=>1],
  'notes'=>['label'=>'Notes','max'=>255]
 ]]);
