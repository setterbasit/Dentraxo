<?php
session_start();
require_once "config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare($conn, "SELECT id, username, password, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $user["password"])) {
            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            header("Location: dashboard.php");
            exit();
        }
    }

    $error = "Invalid username or password";
}
?>
<!DOCTYPE html>
<html lang="en">
<head><link rel=icon type=image/png href=img/favicon.png?v=6>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dentraxo | Login</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;color:#1e293b}
.login-box{width:380px;max-width:92%;background:#fff;padding:36px 38px;border-radius:14px;box-shadow:0 20px 60px #0004;box-sizing:border-box}
.subtitle{text-align:center;color:#64748b;margin-bottom:30px}
label{display:block;margin:15px 0 7px;font-weight:600;font-size:14px}
input{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:7px;font-size:15px}
button{width:100%;padding:13px;margin-top:24px;background:#2563eb;color:white;border:0;border-radius:7px;font-size:16px;font-weight:bold;cursor:pointer}
button:hover{background:#1d4ed8}
.error{background:#fee2e2;color:#b91c1c;padding:10px;border-radius:6px;text-align:center}
.footer{text-align:center;color:#94a3b8;font-size:12px;margin-top:25px}

/* Login Logo - No BG, Logo Navy Blue */
.login-box .logo{
    width:100%;
    background:transparent;
    padding:0;
    border-radius:0;
    display:flex;
    justify-content:center;
    align-items:center;
    margin-bottom:20px;
}
.login-box .logo img{
    display:block;
    width:220px;
    max-width:100%;
    height:auto;
    max-height:90px;
    object-fit:contain;
    margin:0;
    filter: brightness(0) saturate(100%) invert(8%) sepia(100%) saturate(10000%) hue-rotate(240deg);
}
</style>
</head>
<body>
<div class="login-box">
    <div class="logo"><img src="images/logo.png?v=1794843669" alt="Dentraxo"></div>
    <div class="subtitle">Revenue Cycle Management Portal</div>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Email / Username</label>
        <input type="text" name="username" placeholder="Enter your email" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <button type="submit">Sign In</button>
    </form>

    <div class="footer">© <?= date("Y") ?> Dentraxo. All rights reserved.</div>
</div>
</body>
</html>
