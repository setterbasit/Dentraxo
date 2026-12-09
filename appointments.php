<?php
session_start();
if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

include "config/db.php";

// Create table if missing (safe on every load)
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id VARCHAR(20),
    appt_date DATE,
    start_time TIME,
    end_time TIME,
    operatory VARCHAR(50),
    location VARCHAR(50),
    doctor VARCHAR(50),
    procedure_code VARCHAR(10),
    procedure_desc VARCHAR(150),
    status VARCHAR(30) DEFAULT 'Scheduled',
    notes VARCHAR(255),
    color VARCHAR(20) DEFAULT '#93c5fd',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ===== Reference data =====
$locations = [
    'Complete Dental Care - Jackson'     => 'Jackson, MS',
    'Complete Dental Care - Huntingdon'  => 'Huntingdon, PA',
    'Complete Dental Care - Carson City' => 'Carson City, NV'
];
$operatories = ['Operatory 1', 'Operatory 2', 'Operatory 3', 'Hygiene Op 1', 'Hygiene Op 2'];
$doctors = ['Dr. Sarah Mitchell', 'Dr. James Cooper', 'Dr. Emily Watson', 'Dr. Robert Chen'];
$procedures = [
    'D0150' => ['desc' => 'Comprehensive Oral Evaluation',      'fee' => 150,  'duration' => 30],
    'D0210' => ['desc' => 'Intraoral X-Rays Complete Series',   'fee' => 120,  'duration' => 20],
    'D1110' => ['desc' => 'Prophylaxis Adult (Cleaning)',       'fee' => 110,  'duration' => 45],
    'D2140' => ['desc' => 'Amalgam Filling 1 Surface',          'fee' => 180,  'duration' => 30],
    'D2330' => ['desc' => 'Resin Composite Filling Anterior',   'fee' => 210,  'duration' => 40],
    'D2740' => ['desc' => 'Crown - Porcelain/Ceramic',          'fee' => 1250, 'duration' => 60],
    'D3310' => ['desc' => 'Root Canal - Anterior',              'fee' => 900,  'duration' => 90],
    'D4341' => ['desc' => 'Periodontal Scaling & Root Planing', 'fee' => 275,  'duration' => 45],
    'D6010' => ['desc' => 'Endosteal Implant Placement',        'fee' => 2200, 'duration' => 90],
    'D7140' => ['desc' => 'Simple Extraction',                  'fee' => 200,  'duration' => 30],
];
$status_colors = [
    'Scheduled' => '#93c5fd',
    'Confirmed' => '#86efac',
    'In Room'   => '#fde047',
    'Completed' => '#c4b5fd',
    'Cancelled' => '#fca5a5',
];

// ===== Selected date / location =====
$selected_date = (isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])) ? $_GET['date'] : date('Y-m-d');
$location_keys = array_keys($locations);
$selected_location = (isset($_GET['location']) && in_array($_GET['location'], $location_keys)) ? $_GET['location'] : $location_keys[0];

$loc_safe = mysqli_real_escape_string($conn, $selected_location);
$appt_result = mysqli_query($conn, "SELECT a.*, p.first_name, p.last_name, p.dob, p.mobile, p.gender
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.patient_id
    WHERE a.appt_date = '$selected_date' AND a.location = '$loc_safe'
    ORDER BY a.start_time");

$appointments_by_op = [];
foreach($operatories as $op){ $appointments_by_op[$op] = []; }

if($appt_result){
    while($row = mysqli_fetch_assoc($appt_result)){
        $pid_safe = mysqli_real_escape_string($conn, $row['patient_id']);
        $ins_res = mysqli_query($conn, "SELECT insurance, member_id FROM rcm_eligibility WHERE patient_id='$pid_safe' ORDER BY (coverage_status='Active') DESC, check_date DESC, id DESC LIMIT 1");
        if (!$ins_res || mysqli_num_rows($ins_res) == 0) { $ins_res = mysqli_query($conn, "SELECT insurance, '' AS member_id FROM claims WHERE patient_id='$pid_safe' ORDER BY created_at DESC LIMIT 1"); }
        $ins_row = ($ins_res && mysqli_num_rows($ins_res) > 0) ? mysqli_fetch_assoc($ins_res) : null;
        $row['insurance'] = ($ins_row && !empty($ins_row['insurance'])) ? $ins_row['insurance'] . (!empty($ins_row['member_id']) ? ' (ID: ' . $ins_row['member_id'] . ')' : '') : 'N/A';
        $op = in_array($row['operatory'], $operatories) ? $row['operatory'] : $operatories[0];
        $appointments_by_op[$op][] = $row;
    }
}

$all_patients = mysqli_query($conn, "SELECT patient_id, first_name, last_name FROM patients ORDER BY first_name");

$grid_start = 8 * 60;
$grid_end   = 17 * 60;
$slot_min   = 30;
$row_h      = 40;
$total_rows = ($grid_end - $grid_start) / $slot_min;
?>
<!DOCTYPE html>
<html lang="en">
<head><link rel=icon type=image/png href=img/favicon.png?v=6>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Appointments | Dentraxo</title>
<link rel="stylesheet" href="css/dashboard.css?v=12">
<style>
.appt-wrap{ padding:15px; overflow:auto; height:calc(100vh - 130px); }
.appt-topbar{ display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:10px; justify-content:space-between; }
.appt-controls{ display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.appt-controls input, .appt-controls select{ padding:7px 10px; border:1px solid #ccc; border-radius:4px; font-size:13px; }
.btn-new-appt{ padding:8px 16px; background:#2563eb; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:13px; font-weight:bold; }
.location-tag{ font-size:12px; color:#666; }
.legend{ display:flex; gap:14px; flex-wrap:wrap; margin:8px 0 12px; font-size:12px; }
.legend span{ display:inline-flex; align-items:center; gap:5px; }
.legend i{ width:12px; height:12px; border-radius:3px; display:inline-block; }

.calendar-shell{ background:#fff; border:1px solid #ccc; border-radius:6px; overflow:auto; }
.calendar-grid{ display:grid; grid-template-columns: 70px repeat(<?php echo count($operatories); ?>, minmax(160px, 1fr)); min-width:900px; }
.cal-header{ background:linear-gradient(#dcecff,#bdd7f4); border:1px solid #97b3d6; padding:8px; font-weight:bold; font-size:13px; text-align:center; position:sticky; top:0; z-index:2; }
.cal-time-label{ height:<?php echo $row_h; ?>px; border-bottom:1px dashed #eee; font-size:11px; color:#888; padding:3px 6px; box-sizing:border-box; background:#fafafa; }
.cal-op-col{ border-left:1px solid #eee; }
.cal-op-col-inner{ position:relative; height:<?php echo $total_rows * $row_h; ?>px; background-image:repeating-linear-gradient(180deg, transparent 0, transparent <?php echo $row_h - 1; ?>px, #eee <?php echo $row_h - 1; ?>px, #eee <?php echo $row_h; ?>px); }

.appt-block{ position:absolute; left:3px; right:3px; border-radius:5px; padding:4px 6px; font-size:11px; overflow:hidden; cursor:pointer; box-shadow:0 1px 3px rgba(0,0,0,0.25); border-left:4px solid rgba(0,0,0,0.25); box-sizing:border-box; }
.appt-block b{ display:block; font-size:12px; }
.appt-block:hover{ filter:brightness(0.95); }

.patient-popup{ position:fixed; z-index:50; width:285px; background:#fffde7; border:2px solid #f5c542; border-radius:8px; box-shadow:0 6px 20px rgba(0,0,0,0.25); padding:14px; display:none; }
.pp-header{ display:flex; gap:10px; align-items:center; margin-bottom:10px; }
.pp-avatar{ width:48px; height:48px; border-radius:50%; background:#2563eb; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:18px; flex-shrink:0; }
.patient-popup h4{ margin:0; font-size:15px; }
.pp-sub{ font-size:11px; color:#666; }
.patient-popup table{ width:100%; font-size:12px; border-collapse:collapse; }
.patient-popup table td{ padding:3px 0; border:none; vertical-align:top; }
.patient-popup table td:first-child{ color:#888; width:78px; }
.pp-allergy{ background:#fee2e2; color:#dc2626; padding:5px 8px; border-radius:4px; font-size:11px; font-weight:bold; margin:8px 0; }
.pp-view-btn{ display:block; text-align:center; margin-top:10px; padding:8px; background:#2563eb; color:#fff; border-radius:4px; text-decoration:none; font-size:12px; }
.pp-close{ position:absolute; top:6px; right:10px; cursor:pointer; color:#999; font-weight:bold; }
.popup-overlay{ position:fixed; inset:0; background:rgba(0,0,0,0.15); z-index:40; display:none; }

.modal-overlay{ position:fixed; inset:0; background:rgba(0,0,0,0.4); z-index:60; display:none; align-items:center; justify-content:center; }
.modal-box{ background:#fff; border-radius:8px; padding:20px; width:420px; max-width:92vw; max-height:88vh; overflow:auto; }
.modal-box h3{ margin-top:0; color:#2b67b0; }
.modal-box label{ display:block; font-size:12px; color:#555; margin:10px 0 4px; }
.modal-box input, .modal-box select, .modal-box textarea{ width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; font-size:13px; box-sizing:border-box; }
.modal-actions{ display:flex; gap:10px; margin-top:16px; }
.btn-save-appt{ flex:1; padding:9px; background:#16a34a; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:13px; }
.btn-cancel-appt{ flex:1; padding:9px; background:#6b7280; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:13px; }
.modal-msg{ font-size:12px; margin-top:8px; }
.modal-msg.error{ color:#dc2626; }
.modal-msg.success{ color:#16a34a; }
.fee-hint{ font-size:11px; color:#888; margin-top:3px; }

.mobile-appt-list{ display:none; }
.mobile-appt-card{ background:#fff; border:1px solid #ddd; border-left:5px solid #2563eb; border-radius:6px; padding:10px 12px; margin-bottom:10px; cursor:pointer; }
.mac-time{ font-weight:bold; color:#2563eb; font-size:13px; }
.mac-name{ font-size:14px; font-weight:bold; margin:2px 0; }
.mac-meta{ font-size:12px; color:#666; }

/* ===== MOBILE ===== */
@media (max-width: 768px){
    .appt-topbar, .appt-controls{ flex-direction:column; align-items:stretch; }
    .appt-controls select, .appt-controls input, .btn-new-appt{ width:100%; }
    .calendar-shell{ display:none; }
    .mobile-appt-list{ display:block; }
    .patient-popup{ left:10px !important; right:10px; width:auto; top:15% !important; }
}
.btn-new-appt{ margin-left:0 !important; }
#apptBtnWrap{ display:inline-flex !important; gap:6px; align-items:center; }
</style>
</head>
<body>
<div class="application">

<div class="titlebar">
    <div class="title-left"><img src="img/logo.png?v=1794843669" alt="Logo" class="logo"></div>
    <div class="title-right"><?php include __DIR__."/break_widget.php"; ?>Logged User : <b><?php echo htmlspecialchars($_SESSION['username']); ?></b> | <a href="logout.php">Logout</a></div>
</div>

<div class="menubar">
    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="claims.php">Claims</a>
    <a href="appointments.php">Appointments</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php">Logout</a>
</div>

<div class="appt-wrap">
    <h2 style="margin-bottom:12px;color:#2b67b0;">Appointments</h2>

    <div class="appt-topbar">
        <form method="GET" class="appt-controls" id="filterForm">
            <input type="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>" onchange="this.form.submit()">
            <select name="location" onchange="this.form.submit()">
                <?php foreach($locations as $ln => $lc): ?>
                <option value="<?php echo htmlspecialchars($ln); ?>" <?php echo $ln==$selected_location?'selected':''; ?>><?php echo htmlspecialchars($ln); ?></option>
                <?php endforeach; ?>
            </select>
            <span class="location-tag"><?php echo htmlspecialchars($locations[$selected_location]); ?></span>
        </form>
        <span id="apptBtnWrap" style="display:inline-flex;gap:6px;align-items:center;"><button class="btn-new-appt" onclick="openNewApptModal()">+ New Appointment</button><a href="/import_appointments.php" style="background:#16a34a;color:#fff;text-decoration:none;padding:6px 14px;border-radius:4px;font-size:13px;font-weight:600;">Import / Export</a></span>
    </div>

    <div class="legend">
        <?php foreach($status_colors as $st => $col): ?>
        <span><i style="background:<?php echo $col; ?>;"></i><?php echo $st; ?></span>
        <?php endforeach; ?>
    </div>

    <!-- DESKTOP GRID -->
    <div class="calendar-shell">
        <div class="calendar-grid">
            <div class="cal-header">Time</div>
            <?php foreach($operatories as $op): ?>
            <div class="cal-header"><?php echo htmlspecialchars($op); ?></div>
            <?php endforeach; ?>

            <div>
                <?php for($m = $grid_start; $m < $grid_end; $m += $slot_min):
                    $h = floor($m/60); $mi = $m % 60;
                    $ap = $h >= 12 ? 'PM' : 'AM';
                    $h12 = $h % 12; if($h12 == 0) $h12 = 12;
                ?>
                <div class="cal-time-label"><?php echo $mi == 0 ? "$h12:00 $ap" : ''; ?></div>
                <?php endfor; ?>
            </div>

            <?php foreach($operatories as $op): ?>
            <div class="cal-op-col"><div class="cal-op-col-inner">
                <?php foreach($appointments_by_op[$op] as $appt):
                    list($sh, $smi) = explode(':', $appt['start_time']);
                    list($eh, $emi) = explode(':', $appt['end_time']);
                    $s = ((int)$sh*60 + (int)$smi) - $grid_start;
                    $e = ((int)$eh*60 + (int)$emi) - $grid_start;
                    $dur = max(15, $e - $s);
                    $top = ($s / $slot_min) * $row_h;
                    $hgt = ($dur / $slot_min) * $row_h;
                    $color = $status_colors[$appt['status']] ?? '#93c5fd';
                    $pname = trim(($appt['first_name'] ?? '') . ' ' . ($appt['last_name'] ?? ''));
                    if($pname == '') $pname = $appt['patient_id'];
                    $data = htmlspecialchars(json_encode($appt), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="appt-block" style="top:<?php echo $top; ?>px;height:<?php echo $hgt; ?>px;background:<?php echo $color; ?>;" onclick='showPatientPopup(event, <?php echo $data; ?>)'>
                    <b><?php echo htmlspecialchars($pname); ?></b>
                    <?php echo htmlspecialchars($appt['procedure_code']); ?> - <?php echo htmlspecialchars($appt['procedure_desc']); ?>
                </div>
                <?php endforeach; ?>
            </div></div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- MOBILE LIST -->
    <div class="mobile-appt-list">
        <?php
        $any = false;
        $flat = [];
        foreach($operatories as $op){ foreach($appointments_by_op[$op] as $a){ $flat[] = $a; } }
        usort($flat, function($x, $y){ return strcmp($x['start_time'], $y['start_time']); });
        foreach($flat as $a){
            $any = true;
            $pname = trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? ''));
            if($pname == '') $pname = $a['patient_id'];
            $data = htmlspecialchars(json_encode($a), ENT_QUOTES, 'UTF-8');
            $color = $status_colors[$a['status']] ?? '#93c5fd';
            echo "<div class='mobile-appt-card' style='border-left-color:$color' onclick='showPatientPopup(event, $data)'>
                    <div class='mac-time'>" . date('g:i A', strtotime($a['start_time'])) . " - " . htmlspecialchars($a['operatory']) . "</div>
                    <div class='mac-name'>" . htmlspecialchars($pname) . "</div>
                    <div class='mac-meta'>" . htmlspecialchars($a['procedure_code']) . " - " . htmlspecialchars($a['procedure_desc']) . " | " . htmlspecialchars($a['doctor']) . "</div>
                  </div>";
        }
        if(!$any) echo "<p style='text-align:center;color:#888;padding:30px;'>No appointments for this day.</p>";
        ?>
    </div>
</div>

<div class="statusbar">Ready | <?php echo htmlspecialchars($selected_location); ?> | Logged User : <?php echo htmlspecialchars($_SESSION['username']); ?></div>
</div>

<!-- PATIENT POPUP -->
<div class="popup-overlay" id="popupOverlay" onclick="closePatientPopup()"></div>
<div class="patient-popup" id="patientPopup">
    <span class="pp-close" onclick="closePatientPopup()">✕</span>
    <div class="pp-header">
        <div class="pp-avatar" id="ppAvatar">?</div>
        <div><h4 id="ppName">-</h4><div class="pp-sub" id="ppSub">-</div></div>
    </div>
    <div id="ppAllergyBox"></div>
    <table>
        <tr><td>Date/Time</td><td id="ppDateTime">-</td></tr>
        <tr><td>Procedure</td><td id="ppProcedure">-</td></tr>
        <tr><td>Doctor</td><td id="ppDoctor">-</td></tr>
        <tr><td>Est. Fee</td><td id="ppFee">-</td></tr>
        <tr><td>Phone</td><td id="ppPhone">-</td></tr>
        <tr><td>Insurance</td><td id="ppInsurance">-</td></tr>
        <tr><td>Status</td><td id="ppStatus">-</td></tr>
    </table>
    <a href="#" id="ppViewLink" class="pp-view-btn">View Full Patient Record</a>
</div>

<!-- NEW APPOINTMENT MODAL -->
<div class="modal-overlay" id="newApptOverlay">
    <div class="modal-box">
        <h3>New Appointment</h3>
        <form id="newApptForm" onsubmit="return false;">
            <label>Patient *</label>
            <select name="patient_id" required>
                <option value="">-- Select Patient --</option>
                <?php if($all_patients){ while($p = mysqli_fetch_assoc($all_patients)){
                    $pn = trim($p['first_name'] . ' ' . $p['last_name']);
                    echo "<option value='" . htmlspecialchars($p['patient_id']) . "'>" . htmlspecialchars($pn) . " (" . htmlspecialchars($p['patient_id']) . ")</option>";
                } } ?>
            </select>

            <label>Location *</label>
            <select name="location">
                <?php foreach($locations as $ln => $lc): ?>
                <option value="<?php echo htmlspecialchars($ln); ?>" <?php echo $ln==$selected_location?'selected':''; ?>><?php echo htmlspecialchars($ln); ?></option>
                <?php endforeach; ?>
            </select>

            <label>Operatory *</label>
            <select name="operatory">
                <?php foreach($operatories as $op): ?><option><?php echo htmlspecialchars($op); ?></option><?php endforeach; ?>
            </select>

            <label>Assigned Doctor *</label>
            <select name="doctor">
                <?php foreach($doctors as $d): ?><option><?php echo htmlspecialchars($d); ?></option><?php endforeach; ?>
            </select>

            <label>Procedure Code *</label>
            <select name="procedure_code" id="procSelect" onchange="autofillProcedure()">
                <option value="">-- Select Procedure --</option>
                <?php foreach($procedures as $code => $info): ?>
                <option value="<?php echo $code; ?>" data-desc="<?php echo htmlspecialchars($info['desc']); ?>" data-fee="<?php echo $info['fee']; ?>" data-duration="<?php echo $info['duration']; ?>"><?php echo $code; ?> - <?php echo htmlspecialchars($info['desc']); ?></option>
                <?php endforeach; ?>
            </select>
            <div class="fee-hint" id="feeHint">Select a procedure to see fee &amp; duration</div>

            <label>Date *</label>
            <input type="date" name="appt_date" value="<?php echo htmlspecialchars($selected_date); ?>">

            <label>Start Time *</label>
            <input type="time" name="start_time" id="startTimeInput">

            <label>End Time *</label>
            <input type="time" name="end_time" id="endTimeInput">

            <label>Notes (e.g. allergy alerts)</label>
            <textarea name="notes" rows="2" placeholder="e.g. Latex allergy!"></textarea>

            <div class="modal-actions">
                <button type="button" class="btn-save-appt" onclick="submitNewAppt()">Save Appointment</button>
                <button type="button" class="btn-cancel-appt" onclick="closeNewApptModal()">Cancel</button>
            </div>
            <div class="modal-msg" id="newApptMsg"></div>
        </form>
    </div>
</div>

<script>
const PROC_FEES = <?php echo json_encode(array_map(function($p){ return $p['fee']; }, $procedures)); ?>;

function calcAge(d){ if(!d) return ''; return Math.floor((new Date() - new Date(d)) / (1000*60*60*24*365.25)); }
function formatTime(t){
    if(!t) return '';
    const parts = t.split(':'); let h = parseInt(parts[0]);
    const ap = h >= 12 ? 'PM' : 'AM'; h = h % 12; if(h === 0) h = 12;
    return h + ':' + parts[1] + ' ' + ap;
}

function showPatientPopup(evt, a){
    evt.stopPropagation();
    const name = ((a.first_name || '') + ' ' + (a.last_name || '')).trim() || a.patient_id;
    document.getElementById('ppAvatar').textContent = name.split(' ').map(w => w[0] || '').join('').substring(0,2).toUpperCase();
    document.getElementById('ppName').textContent = name;
    const age = calcAge(a.dob);
    document.getElementById('ppSub').textContent = a.patient_id + (age ? ' | Age ' + age : '') + (a.gender ? ' | ' + a.gender : '');
    const dt = new Date(a.appt_date + 'T' + a.start_time);
    document.getElementById('ppDateTime').textContent = dt.toLocaleDateString('en-US', {weekday:'short', month:'short', day:'numeric', year:'numeric'}) + ' at ' + formatTime(a.start_time);
    document.getElementById('ppProcedure').textContent = (a.procedure_code || '') + ' - ' + (a.procedure_desc || '');
    document.getElementById('ppDoctor').textContent = a.doctor || 'N/A';
    document.getElementById('ppFee').textContent = PROC_FEES[a.procedure_code] !== undefined ? '$' + PROC_FEES[a.procedure_code] : 'N/A';
    document.getElementById('ppPhone').textContent = a.mobile || 'N/A';
    document.getElementById('ppInsurance').textContent = a.insurance || 'N/A';
    document.getElementById('ppStatus').textContent = a.status || 'Scheduled';

    const box = document.getElementById('ppAllergyBox');
    box.innerHTML = '';
    if(a.notes && a.notes.toLowerCase().indexOf('allerg') !== -1){
        const d = document.createElement('div');
        d.className = 'pp-allergy';
        d.textContent = '⚠ ' + a.notes;
        box.appendChild(d);
    }

    document.getElementById('ppViewLink').href = 'patient.php?patient_id=' + encodeURIComponent(a.patient_id);

    const popup = document.getElementById('patientPopup');
    let x = evt.clientX + 15, y = evt.clientY + 15;
    if(x + 300 > window.innerWidth) x = window.innerWidth - 305;
    if(y + 380 > window.innerHeight) y = window.innerHeight - 390;
    popup.style.left = Math.max(10, x) + 'px';
    popup.style.top = Math.max(10, y) + 'px';
    document.getElementById('popupOverlay').style.display = 'block';
    popup.style.display = 'block';
}
function closePatientPopup(){
    document.getElementById('popupOverlay').style.display = 'none';
    document.getElementById('patientPopup').style.display = 'none';
}

function openNewApptModal(){ document.getElementById('newApptOverlay').style.display = 'flex'; }
function closeNewApptModal(){
    document.getElementById('newApptOverlay').style.display = 'none';
    document.getElementById('newApptMsg').textContent = '';
}

function autofillProcedure(){
    const sel = document.getElementById('procSelect');
    const opt = sel.options[sel.selectedIndex];
    if(!opt || !opt.value){ document.getElementById('feeHint').textContent = 'Select a procedure to see fee & duration'; return; }
    const dur = parseInt(opt.getAttribute('data-duration'));
    document.getElementById('feeHint').textContent = opt.getAttribute('data-desc') + ' — Fee: $' + opt.getAttribute('data-fee') + ' — ' + dur + ' min';
    const start = document.getElementById('startTimeInput').value;
    if(start){
        const p = start.split(':').map(Number);
        const total = p[0]*60 + p[1] + dur;
        document.getElementById('endTimeInput').value = String(Math.floor(total/60) % 24).padStart(2,'0') + ':' + String(total % 60).padStart(2,'0');
    }
}
document.getElementById('startTimeInput').addEventListener('change', autofillProcedure);

function submitNewAppt(){
    const form = document.getElementById('newApptForm');
    const msg = document.getElementById('newApptMsg');
    const fd = new FormData(form);
    if(!fd.get('patient_id') || !fd.get('appt_date') || !fd.get('start_time') || !fd.get('end_time') || !fd.get('procedure_code')){
        msg.textContent = 'Please fill all required fields';
        msg.className = 'modal-msg error';
        return;
    }
    const sel = document.getElementById('procSelect');
    const params = new URLSearchParams();
    for(const pair of fd.entries()){ params.append(pair[0], pair[1]); }
    params.append('procedure_desc', sel.options[sel.selectedIndex].getAttribute('data-desc') || '');
    params.append('color', '#93c5fd');

    msg.textContent = 'Saving...';
    msg.className = 'modal-msg';
    fetch('save_appointment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: params.toString()
    })
    .then(r => r.json())
    .then(d => {
        if(d.success){
            msg.textContent = 'Appointment created!';
            msg.className = 'modal-msg success';
            setTimeout(() => location.reload(), 600);
        } else {
            msg.textContent = d.message || 'Failed to save';
            msg.className = 'modal-msg error';
        }
    })
    .catch(() => { msg.textContent = 'Network error, try again'; msg.className = 'modal-msg error'; });
}
</script>
<script>
document.getElementById('addApptBtn').onclick=function(){
 var sel=Array.prototype.slice.call(document.querySelectorAll('select')).filter(function(s){return Array.prototype.some.call(s.options,function(o){return /Select Patient/i.test(o.text)})})[0];
 if(!sel){alert('Appointment form nahi mila');return}
 for(var el=sel;el&&el!==document.body;el=el.parentElement){if(getComputedStyle(el).display==='none')el.style.display='block'}
 var p=sel.closest('form,aside,.panel,.sidebar,.card')||sel.parentElement;
 p.scrollIntoView({behavior:'smooth',block:'start'});
 var old=p.style.outline;p.style.outline='3px solid #16a34a';setTimeout(function(){p.style.outline=old},1800);
 setTimeout(function(){sel.focus()},400);
};
</script>
</body>
</html>
