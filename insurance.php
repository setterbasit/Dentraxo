<?php
require_once __DIR__."/rcm_crud.php";
rc_crud(['title'=>'Insurance Payers','single'=>'Payer','active'=>'insurance','table'=>'rcm_insurance','order'=>'payer_name ASC',
 'search'=>['payer_name','payer_id','phone','city'],'status_col'=>'status','unique'=>'payer_name',
 'cols'=>[
  'payer_name'=>['label'=>'Payer name','req'=>1,'max'=>100,'show'=>1],
  'payer_id'=>['label'=>'Payer ID','max'=>30,'show'=>1],
  'phone'=>['label'=>'Phone','max'=>25,'show'=>1],
  'email'=>['label'=>'Email','type'=>'email','max'=>120],
  'address'=>['label'=>'Address','max'=>200],
  'city'=>['label'=>'City','max'=>60,'show'=>1],
  'state'=>['label'=>'State','max'=>30,'show'=>1],
  'zipcode'=>['label'=>'Zip code','max'=>12],
  'status'=>['label'=>'Status','type'=>'select','opts'=>['Active','Inactive'],'req'=>1,'default'=>'Active','show'=>1],
  'notes'=>['label'=>'Notes','max'=>255]
 ]]);
