<?php
require_once __DIR__."/rcm_crud.php";
rc_crud(['title'=>'Payments','single'=>'Payment','active'=>'payments','table'=>'rcm_payments','order'=>'payment_date DESC, id DESC',
 'search'=>['claim_id','patient_id','payer','reference_no'],'status_col'=>'status','sum'=>'amount',
 'cols'=>[
  'claim_id'=>['label'=>'Claim ID','max'=>30,'show'=>1],
  'patient_id'=>['label'=>'Patient ID','req'=>1,'max'=>20,'dl'=>'patients','show'=>1],
  'payer'=>['label'=>'Payer / Insurance','max'=>100,'dl'=>'payers','show'=>1],
  'payment_date'=>['label'=>'Payment date','type'=>'date','req'=>1,'show'=>1],
  'amount'=>['label'=>'Amount','type'=>'number','req'=>1,'show'=>1],
  'method'=>['label'=>'Method','type'=>'select','opts'=>['Check','EFT','Credit Card','Cash'],'show'=>1],
  'reference_no'=>['label'=>'Reference / Check no','max'=>50,'show'=>1],
  'status'=>['label'=>'Status','type'=>'select','opts'=>['Posted','Pending','Reversed'],'req'=>1,'default'=>'Posted','show'=>1],
  'notes'=>['label'=>'Notes','max'=>255]
 ]]);
