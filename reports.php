<?php
require_once __DIR__."/patient_common.php";

$sum   = db_all($conn,"SELECT COUNT(*) AS total, COALESCE(SUM(amount),0) AS amount FROM claims");
$sum   = $sum ? $sum[0] : ['total'=>0,'amount'=>0];
$pts   = (int)db_val($conn,"SELECT COUNT(*) FROM patients");
$stats = db_all($conn,"SELECT status, COUNT(*) AS total, COALESCE(SUM(amount),0) AS amount FROM claims GROUP BY status ORDER BY total DESC");
$sf    = trim($_GET['s'] ?? '');
$w     = $sf!=='' ? " WHERE status=?" : "";
$claims= db_all($conn,"SELECT claim_id, patient_id, insurance, dos, amount, status FROM claims$w ORDER BY created_at DESC, claim_id DESC LIMIT 200", $sf!==''?'s':'', $sf!==''?[$sf]:[]);
$shown = count($claims);
$has_cd= file_exists(__DIR__.'/claim_details.php');

$css = pt_css().'
.rp-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px}
.rp-card{background:#fff;border:1px solid #ccc;border-left:4px solid #2563eb;border-radius:6px;padding:14px}
.rp-card span{display:block;font-size:11px;color:#777;text-transform:uppercase;letter-spacing:.5px}
.rp-card b{display:block;font-size:26px;color:#2b67b0;margin-top:4px}
.rp-card small{color:#888;font-size:12px}
.rp-card.ok{border-left-color:#16a34a}.rp-card.rd{border-left-color:#dc2626}.rp-card.am{border-left-color:#d97706}
.rp-grid{display:grid;grid-template-columns:minmax(280px,1fr) 2fr;gap:14px;align-items:start}
@media(max-width:900px){.rp-grid{grid-template-columns:1fr}}
.rp-bar{height:8px;background:#e5e7eb;border-radius:4px;overflow:hidden;margin-top:4px}
.rp-bar i{display:block;height:100%;background:#2563eb}
.rp-wrap{padding:15px;overflow:auto;height:calc(100vh - 130px)}
.rp-wrap h2{margin:0 0 12px;color:#2b67b0}
.rp-tot td{font-weight:bold;background:#eef4fb !important}
';
page_header('Reports',$css,'reports');
$maxAmt=0; foreach($stats as $s) $maxAmt=max($maxAmt,(float)$s['amount']);
$tone=function($st){ $x=strtolower($st); return strpos($x,'paid')!==false?'ok':(strpos($x,'den')!==false?'rd':(strpos($x,'pend')!==false?'am':'')); };
?>
<div class="rp-wrap">
<h2>Claims Reports</h2>

<div class="rp-cards">
 <div class="rp-card"><span>Total Claims</span><b><?php echo (int)$sum['total']; ?></b></div>
 <div class="rp-card"><span>Total Claim Amount</span><b><?php echo money($sum['amount']); ?></b></div>
 <div class="rp-card"><span>Patients</span><b><?php echo $pts; ?></b></div>
 <?php foreach($stats as $s): ?>
 <div class="rp-card <?php echo $tone((string)$s['status']); ?>"><span><?php echo e($s['status'] ?: 'No status'); ?></span><b><?php echo (int)$s['total']; ?></b><small><?php echo money($s['amount']); ?></small></div>
 <?php endforeach; ?>
</div>

<div class="rp-grid">
 <div class="pt-card"><h3>Status Summary</h3>
  <div class="pt-scroll"><table class="pt-tbl"><tr><th>Status<th>Claims<th>Amount</tr>
  <?php foreach($stats as $s): $pct=$maxAmt>0?round($s['amount']/$maxAmt*100):0; ?>
   <tr><td><?php echo badge((string)$s['status']); ?><div class="rp-bar"><i style="width:<?php echo $pct; ?>%"></i></div><td><?php echo (int)$s['total']; ?><td><?php echo money($s['amount']); ?></tr>
  <?php endforeach; if(!$stats) echo '<tr><td colspan="3" class="pt-empty">No claims yet</td></tr>'; ?>
  <tr class="rp-tot"><td>Total<td><?php echo (int)$sum['total']; ?><td><?php echo money($sum['amount']); ?></tr>
  </table></div></div>

 <div class="pt-card"><h3>Claims (<?php echo $shown; ?><?php echo $shown>=200?'+, latest 200':''; ?>)</h3>
  <form method="get" class="pt-bar" style="justify-content:flex-start">
   <select name="s" style="padding:7px 10px;border:1px solid #ccc;border-radius:4px"><option value="">All status</option>
   <?php foreach($stats as $s) echo '<option'.($sf===$s['status']?' selected':'').'>'.e($s['status']).'</option>'; ?></select>
   <button class="pt-btn">Filter</button><?php if($sf!=='') echo '<a class="pt-btn gr" href="reports.php">Clear</a>'; ?>
  </form>
  <div class="pt-scroll"><table class="pt-tbl"><tr><th>Claim ID<th>Patient<th>Insurance<th>DOS<th>Amount<th>Status</tr>
  <?php foreach($claims as $c): ?>
   <tr><td><?php echo $has_cd?'<a href="claim_details.php?claim_id='.urlencode($c['claim_id']).'"><b>'.e($c['claim_id']).'</b></a>':'<b>'.e($c['claim_id']).'</b>'; ?>
   <td><a href="patient.php?patient_id=<?php echo urlencode($c['patient_id']); ?>"><?php echo e($c['patient_id']); ?></a>
   <td><?php echo e($c['insurance']); ?><td><?php echo e($c['dos']); ?><td><?php echo money($c['amount']); ?><td><?php echo badge((string)$c['status']); ?></tr>
  <?php endforeach; if(!$claims) echo '<tr><td colspan="6" class="pt-empty">No claims found</td></tr>'; ?>
  </table></div></div>
</div>
</div>
<?php page_footer();
