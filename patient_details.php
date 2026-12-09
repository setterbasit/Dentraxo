<?php header("Location: patient.php?patient_id=".urlencode($_GET["patient_id"] ?? ($_GET["id"] ?? ""))); exit();
