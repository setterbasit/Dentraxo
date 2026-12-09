<?php
if (php_sapi_name() !== 'cli') die();
chdir(__DIR__); include __DIR__.'/config/db.php';
mt_srand(2026);
$N = (int)($argv[1] ?? 300);

// 1) purane test patients hatao (PT2001..PT2015)
$ids = []; for ($i=2001;$i<=2015;$i++) $ids[] = "'PT$i'";
mysqli_query($conn, "DELETE FROM patients WHERE patient_id IN (".implode(',',$ids).")");
echo "Old test patients deleted: ".mysqli_affected_rows($conn)."\n";

// contact columns
$have=[]; $r=mysqli_query($conn,"SHOW COLUMNS FROM patients"); while($x=mysqli_fetch_assoc($r)) $have[]=$x['Field'];
foreach(['email'=>'VARCHAR(120)','address'=>'VARCHAR(200)','city'=>'VARCHAR(60)','state'=>'VARCHAR(30)','zipcode'=>'VARCHAR(12)'] as $c=>$t)
  if(!in_array($c,$have,true)) mysqli_query($conn,"ALTER TABLE patients ADD COLUMN $c $t NULL");

$M=['James','Robert','John','Michael','David','William','Richard','Joseph','Thomas','Christopher','Daniel','Matthew','Anthony','Mark','Steven','Andrew','Kevin','Brian','Jason','Ryan','Eric','Justin','Brandon','Nathan','Tyler','Aaron','Adam','Henry','Samuel','Carlos'];
$F=['Mary','Patricia','Jennifer','Linda','Elizabeth','Barbara','Susan','Jessica','Sarah','Karen','Nancy','Lisa','Ashley','Emily','Michelle','Amanda','Melissa','Stephanie','Rebecca','Laura','Hannah','Olivia','Megan','Rachel','Samantha','Katherine','Natalie','Grace','Victoria','Maria'];
$L=['Smith','Johnson','Williams','Brown','Jones','Garcia','Miller','Davis','Rodriguez','Martinez','Hernandez','Lopez','Gonzalez','Wilson','Anderson','Thomas','Taylor','Moore','Jackson','Martin','Lee','Perez','Thompson','White','Harris','Sanchez','Clark','Ramirez','Lewis','Robinson','Walker','Young','Allen','King','Wright','Scott','Torres','Nguyen','Hill','Flores','Green','Adams','Nelson','Baker','Hall','Rivera','Campbell','Mitchell','Carter','Roberts','Phillips','Evans','Turner','Parker','Collins','Edwards','Stewart','Morris','Murphy','Cook'];
$C=[['New York','NY','212',['10001','10011','10025']],['Los Angeles','CA','213',['90012','90036','90045']],['Chicago','IL','312',['60601','60614','60657']],['Houston','TX','713',['77002','77019','77056']],['Phoenix','AZ','602',['85004','85016','85032']],['Philadelphia','PA','215',['19103','19130','19147']],['San Antonio','TX','210',['78205','78209','78216']],['San Diego','CA','619',['92101','92104','92109']],['Dallas','TX','214',['75201','75204','75219']],['Austin','TX','512',['78701','78704','78731']],['Jacksonville','FL','904',['32202','32207','32210']],['Columbus','OH','614',['43201','43215','43229']],['Charlotte','NC','704',['28202','28203','28277']],['Seattle','WA','206',['98101','98103','98109']],['Denver','CO','303',['80202','80205','80218']],['Boston','MA','617',['02108','02116','02118']],['Nashville','TN','615',['37203','37206','37215']],['Atlanta','GA','404',['30303','30306','30309']],['Miami','FL','305',['33130','33137','33156']],['Las Vegas','NV','702',['89101','89119','89123']],['Portland','OR','503',['97201','97209','97214']],['Detroit','MI','313',['48201','48207','48226']],['Minneapolis','MN','612',['55401','55408','55414']],['Tampa','FL','813',['33602','33606','33609']],['Baltimore','MD','410',['21201','21211','21224']],['Kansas City','MO','816',['64105','64111','64112']],['Indianapolis','IN','317',['46204','46205','46220']],['Salt Lake City','UT','801',['84101','84105','84111']],['Pittsburgh','PA','412',['15213','15217','15232']],['Orlando','FL','407',['32801','32803','32806']]];
$S=['Main St','Oak Ave','Maple Dr','Cedar Ln','Pine St','Elm St','Washington Ave','Lakeview Dr','Park Blvd','Sunset Blvd','Highland Ave','Church St','Walnut St','Jefferson St','Lincoln Ave','River Rd','Hillcrest Rd','Madison Ave','Willow Way','Cherry St'];
$D=['gmail.com','yahoo.com','outlook.com','hotmail.com','icloud.com','aol.com'];
$pick=function($a){ return $a[mt_rand(0,count($a)-1)]; };

$max=(int)mysqli_fetch_row(mysqli_query($conn,"SELECT COALESCE(MAX(CAST(SUBSTRING(patient_id,3) AS UNSIGNED)),0) FROM patients WHERE patient_id LIKE 'PT%'"))[0];
$n=max(1000,$max);
$st=mysqli_prepare($conn,"INSERT INTO patients (patient_id,first_name,last_name,dob,mobile,gender,email,address,city,state,zipcode) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
$csv=fopen(__DIR__.'/patients_us_'.$N.'.csv','w');
fputcsv($csv,['patient_id','first_name','last_name','dob','mobile','gender','email','address','city','state','zipcode']);
$seen=[]; $ok=0;
while($ok<$N){
  $g=mt_rand(1,100)<=2?'Other':(mt_rand(0,1)?'Male':'Female');
  $fn=$g==='Male'?$pick($M):($g==='Female'?$pick($F):$pick(array_merge($M,$F)));
  $ln=$pick($L);
  $r=mt_rand(1,100); $age=$r<=8?mt_rand(1,17):($r<=70?mt_rand(18,64):mt_rand(65,90));
  $dob=date('Y-m-d',strtotime("-$age years -".mt_rand(0,364)." days"));
  $k="$fn|$ln|$dob"; if(isset($seen[$k])) continue; $seen[$k]=1;
  $c=$pick($C);
  $mob=sprintf('(%s) %d-%04d',$c[2],mt_rand(201,989),mt_rand(0,9999));
  $em=(mt_rand(1,100)<=90)?strtolower($fn.'.'.$ln).(mt_rand(0,1)?mt_rand(1,99):'').'@'.$pick($D):null;
  $adr=mt_rand(100,9899).' '.$pick($S).(mt_rand(1,100)<=20?' Apt '.mt_rand(1,40):'');
  $n++; $pid='PT'.$n; $zip=$pick($c[3]);
  mysqli_stmt_bind_param($st,'sssssssssss',$pid,$fn,$ln,$dob,$mob,$g,$em,$adr,$c[0],$c[1],$zip);
  if(mysqli_stmt_execute($st)){ $ok++; fputcsv($csv,[$pid,$fn,$ln,$dob,$mob,$g,$em,$adr,$c[0],$c[1],$zip]); }
  else { echo "SKIP $pid (".mysqli_stmt_error($st).")\n"; }
}
echo "Inserted: $ok US patients (PT".($max<1000?1001:$max+1)." onwards)\n";
