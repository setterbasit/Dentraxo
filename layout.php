<?php
require_once __DIR__ . "/helpers.php";
if(isset($conn)){ ensure_schema($conn); }

// $active = key of the current menu item
function page_header($title, $extra_css = "", $active = ""){
    $user = e($_SESSION['username'] ?? '');
    $menu = [
        'dashboard'=>['Dashboard','dashboard.php'], 'patients'=>['Patients','patient_list.php'], 'claims'=>['Claims','claims.php'],
        'appointments'=>['Appointments','appointments.php'], 'eligibility'=>['Eligibility','eligibility.php'], 'payments'=>['Payments','payments.php'],
        'insurance'=>['Insurance','insurance.php'], 'prior_auth'=>['Prior Auth','prior_auth.php'], 'reports'=>['Reports','reports.php'],
        'logout'=>['Logout','logout.php']
    ];
    echo '<!DOCTYPE html><html lang="en"><head><link rel=icon type=image/png href=img/favicon.png?v=6><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . e($title) . ' | Dentraxo</title>
<link rel="stylesheet" href="css/dashboard.css?v=12">
<style>' . $extra_css . '
.titlebar .title-left .logo{
    width:110px;
    height:auto;
    max-height:40px;
    object-fit:contain;
    background:transparent;
    filter: brightness(0) invert(1);
}
.titlebar{
    background:#0f172a;
}
</style></head><body><div class="application">
<div class="titlebar"><div class="title-left"><img src="img/logo.png?v=1794843669" alt="Logo" class="logo"></div>
<div class="title-right">'; include __DIR__.'/break_widget.php'; echo 'Logged User : <b>' . $user . '</b> &nbsp;|&nbsp; <a href="logout.php">Logout</a></div></div>
<div class="menubar">';
    foreach($menu as $k => $m){ echo '<a' . ($k === $active ? ' class="on"' : '') . ' href="' . $m[1] . '">' . $m[0] . '</a>'; }
    echo '</div>';
}
function page_footer(){
    echo '<div class="statusbar">Ready | Logged User : ' . e($_SESSION['username'] ?? '') . '</div></div></body></html>';
}
function require_admin(){
    if(($_SESSION['role'] ?? '') !== 'admin'){
        page_header('Access denied');
        echo '<div class="ui-wrap"><div class="ui-msg err">Only admin users can open this page. If you are an admin, log out and log in again.</div></div>';
        page_footer();
        exit();
    }
}
