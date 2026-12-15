<?php
// Slack se message aayega, is file ko pakdega
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/parser.php';
require_once __DIR__ . '/create_appointment.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['type']) && $data['type'] === 'url_verification') {
    echo $data['challenge'];
    exit;
}

$text = $data['event']['text'] ?? '';
if (empty($text)) {
    echo "No text";
    exit;
}

$appointment = parseSlackMessage($text);
if ($appointment) {
    $id = createAppointment($pdo, $appointment);
    echo "Appointment Created: " . $id;
} else {
    echo "Could not parse message";
}
