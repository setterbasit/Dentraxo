<?php
mysqli_report(MYSQLI_REPORT_OFF);

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function nn($v){ $v = is_string($v) ? trim($v) : $v; return ($v === '' || $v === null) ? null : $v; }

// ---------- prepared-statement helpers ----------
function db_stmt($conn, $sql, $types = '', $params = []){
    try{
        $st = mysqli_prepare($conn, $sql);
        if(!$st) return false;
        if($types !== '' && !empty($params)){ mysqli_stmt_bind_param($st, $types, ...$params); }
        if(!mysqli_stmt_execute($st)){ mysqli_stmt_close($st); return false; }
        return $st;
    } catch(Throwable $ex){ return false; }
}
function db_all($conn, $sql, $types = '', $params = []){
    $st = db_stmt($conn, $sql, $types, $params);
    if(!$st) return [];
    $res = mysqli_stmt_get_result($st);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($st);
    return $rows;
}
function db_one($conn, $sql, $types = '', $params = []){ $r = db_all($conn, $sql, $types, $params); return $r ? $r[0] : null; }
function db_val($conn, $sql, $types = '', $params = []){ $r = db_one($conn, $sql, $types, $params); return $r ? reset($r) : null; }
function db_run($conn, $sql, $types = '', $params = []){
    $st = db_stmt($conn, $sql, $types, $params);
    if(!$st) return false;
    mysqli_stmt_close($st);
    return true;
}

// ---------- tables for the newer pages (created automatically) ----------
function ensure_schema($conn){
    static $done = false;
    if($done) return; $done = true;
    $ddl = [
    "CREATE TABLE IF NOT EXISTS insurance_companies (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) UNIQUE NOT NULL, payer_id VARCHAR(30), phone VARCHAR(30),
        email VARCHAR(100), website VARCHAR(150), address VARCHAR(150), city VARCHAR(50), state VARCHAR(30), zipcode VARCHAR(10),
        contact_person VARCHAR(80), status VARCHAR(20) DEFAULT 'Active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS eligibility_checks (
        id INT AUTO_INCREMENT PRIMARY KEY, patient_id VARCHAR(20), insurance VARCHAR(100), member_id VARCHAR(50), group_no VARCHAR(50),
        coverage_status VARCHAR(20), copay DECIMAL(10,2), deductible DECIMAL(10,2), annual_max DECIMAL(10,2), remaining_max DECIMAL(10,2),
        checked_by VARCHAR(50), notes VARCHAR(255), checked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY, claim_id VARCHAR(20), payment_date DATE, amount DECIMAL(10,2), adjustment DECIMAL(10,2) DEFAULT 0,
        method VARCHAR(30), reference_no VARCHAR(60), notes VARCHAR(255), posted_by VARCHAR(50), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS prior_auths (
        id INT AUTO_INCREMENT PRIMARY KEY, patient_id VARCHAR(20), insurance VARCHAR(100), procedure_code VARCHAR(10), procedure_desc VARCHAR(150),
        auth_number VARCHAR(50), requested_date DATE, valid_from DATE, valid_to DATE, status VARCHAR(20) DEFAULT 'Pending',
        notes VARCHAR(255), created_by VARCHAR(50), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS employees (
        id INT AUTO_INCREMENT PRIMARY KEY, emp_code VARCHAR(20), full_name VARCHAR(100) NOT NULL, role VARCHAR(30), email VARCHAR(100),
        phone VARCHAR(30), hire_date DATE, status VARCHAR(20) DEFAULT 'Active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS app_settings (setting_key VARCHAR(50) PRIMARY KEY, setting_value VARCHAR(255))",
    "CREATE TABLE IF NOT EXISTS portal_users (
        id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) UNIQUE NOT NULL, password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(20) DEFAULT 'admin', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"
    ];
    foreach($ddl as $q){ try{ mysqli_query($conn, $q); } catch(Throwable $ex){} }

    // first-run seed data
    try{
        if((int)db_val($conn, "SELECT COUNT(*) FROM insurance_companies") === 0){
            mysqli_query($conn, "INSERT IGNORE INTO insurance_companies (name) SELECT DISTINCT insurance FROM claims WHERE insurance IS NOT NULL AND insurance<>''");
        }
        if((int)db_val($conn, "SELECT COUNT(*) FROM employees") === 0){
            $seed = [['EMP001','Dr. Sarah Mitchell','Doctor'],['EMP002','Dr. James Cooper','Doctor'],['EMP003','Dr. Emily Watson','Doctor'],
                     ['EMP004','Dr. Robert Chen','Doctor'],['EMP005','Basit','Biller'],['EMP006','Rahul','Biller'],['EMP007','Sara','Biller']];
            foreach($seed as $s){ db_run($conn, "INSERT INTO employees (emp_code, full_name, role, status) VALUES (?,?,?, 'Active')", 'sss', $s); }
        }
    } catch(Throwable $ex){}
}

// ---------- reference data ----------
function clinic_locations(){ return ['Complete Dental Care - Jackson'=>'Jackson, MS','Complete Dental Care - Huntingdon'=>'Huntingdon, PA','Complete Dental Care - Carson City'=>'Carson City, NV']; }
function clinic_operatories(){ return ['Operatory 1','Operatory 2','Operatory 3','Hygiene Op 1','Hygiene Op 2']; }
function clinic_doctors($conn = null){
    if($conn){ $r = db_all($conn, "SELECT full_name FROM employees WHERE role='Doctor' AND status='Active' ORDER BY full_name"); if($r) return array_column($r, 'full_name'); }
    return ['Dr. Sarah Mitchell','Dr. James Cooper','Dr. Emily Watson','Dr. Robert Chen'];
}
function clinic_procedures(){
    return [
    'D0150'=>['desc'=>'Comprehensive Oral Evaluation','fee'=>150,'duration'=>30], 'D0210'=>['desc'=>'Intraoral X-Rays Complete Series','fee'=>120,'duration'=>20],
    'D1110'=>['desc'=>'Prophylaxis Adult (Cleaning)','fee'=>110,'duration'=>45], 'D2140'=>['desc'=>'Amalgam Filling 1 Surface','fee'=>180,'duration'=>30],
    'D2330'=>['desc'=>'Resin Composite Filling Anterior','fee'=>210,'duration'=>40], 'D2740'=>['desc'=>'Crown - Porcelain/Ceramic','fee'=>1250,'duration'=>60],
    'D3310'=>['desc'=>'Root Canal - Anterior','fee'=>900,'duration'=>90], 'D4341'=>['desc'=>'Periodontal Scaling & Root Planing','fee'=>275,'duration'=>45],
    'D6010'=>['desc'=>'Endosteal Implant Placement','fee'=>2200,'duration'=>90], 'D7140'=>['desc'=>'Simple Extraction','fee'=>200,'duration'=>30]];
}
function claim_statuses(){ return ['Pending','In Progress','Approved','Denied']; }

function patient_options($conn, $selected = ''){
    $html = '<option value="">-- Select Patient --</option>';
    foreach(db_all($conn, "SELECT patient_id, first_name, last_name FROM patients ORDER BY first_name, last_name") as $p){
        $sel = ($p['patient_id'] === $selected) ? ' selected' : '';
        $html .= '<option value="'.e($p['patient_id']).'"'.$sel.'>'.e(trim($p['first_name'].' '.$p['last_name'])).' ('.e($p['patient_id']).')</option>';
    }
    return $html;
}
function insurer_datalist($conn, $id = 'insurers'){
    $html = '<datalist id="'.e($id).'">';
    foreach(db_all($conn, "SELECT name FROM insurance_companies WHERE status='Active' ORDER BY name") as $r){ $html .= '<option value="'.e($r['name']).'">'; }
    return $html . '</datalist>';
}
function badge($text){
    $k = strtolower(trim((string)$text));
    $map = ['pending'=>'yellow','in progress'=>'blue','approved'=>'green','denied'=>'red','active'=>'green','inactive'=>'gray','expired'=>'gray',
            'scheduled'=>'blue','confirmed'=>'green','completed'=>'gray','cancelled'=>'red','verified'=>'green','not covered'=>'red'];
    return '<span class="ui-badge '.($map[$k] ?? 'gray').'">'.e($text === '' ? '-' : $text).'</span>';
}
function money($v){ return '$' . number_format((float)$v, 2); }
function next_claim_id($conn){
    $prefix = 'CLM-' . date('Y') . '-';
    $max = (int)db_val($conn, "SELECT MAX(CAST(SUBSTRING_INDEX(claim_id,'-',-1) AS UNSIGNED)) FROM claims WHERE claim_id LIKE ?", 's', [$prefix.'%']);
    $n = max(1000, $max) + 1;
    while(db_one($conn, "SELECT claim_id FROM claims WHERE claim_id=?", 's', [$prefix.$n])){ $n++; }
    return $prefix . $n;
}
function get_settings($conn){
    $out = [];
    foreach(db_all($conn, "SELECT setting_key, setting_value FROM app_settings") as $r){ $out[$r['setting_key']] = $r['setting_value']; }
    return $out;
}
