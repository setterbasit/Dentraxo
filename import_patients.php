<?php
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
chdir(__DIR__);
include __DIR__ . '/config/db.php';
$file = $argv[1] ?? 'patients_test.csv';
if (!is_readable($file)) { die("CSV nahi mili: $file\n"); }
$have = [];
$r = mysqli_query($conn, "SHOW COLUMNS FROM patients");
while ($x = mysqli_fetch_assoc($r)) $have[] = $x['Field'];
foreach (['email'=>'VARCHAR(120)','address'=>'VARCHAR(200)','city'=>'VARCHAR(60)','state'=>'VARCHAR(30)','zipcode'=>'VARCHAR(12)'] as $c=>$t)
    if (!in_array($c, $have, true)) mysqli_query($conn, "ALTER TABLE patients ADD COLUMN $c $t NULL");
$fh = fopen($file, 'r');
$hdr = fgetcsv($fh);
$st = mysqli_prepare($conn, "INSERT INTO patients (patient_id,first_name,last_name,dob,mobile,gender,email,address,city,state,zipcode) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
$ok = 0; $skip = 0;
while (($row = fgetcsv($fh)) !== false) {
    if (count($row) !== count($hdr)) continue;
    $d = array_combine($hdr, array_map('trim', $row));
    foreach ($d as $k => $v) if ($v === '') $d[$k] = null;
    mysqli_stmt_bind_param($st, 'sssssssssss', $d['patient_id'],$d['first_name'],$d['last_name'],$d['dob'],$d['mobile'],$d['gender'],$d['email'],$d['address'],$d['city'],$d['state'],$d['zipcode']);
    if (@mysqli_stmt_execute($st)) { $ok++; echo "OK   {$d['patient_id']}\n"; }
    else { $skip++; echo "SKIP {$d['patient_id']} (" . mysqli_stmt_error($st) . ")\n"; }
}
echo "\nInserted: $ok, Skipped: $skip\n";
