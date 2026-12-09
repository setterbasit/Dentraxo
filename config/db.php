<?php
$conn = mysqli_connect("localhost","dentraxo_user", "MH49bw5681@28$", "dentraxo");

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>
