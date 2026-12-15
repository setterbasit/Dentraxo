
<?php
// Slack message se Patient, Clinic, Date, Diagnosis nikalta hai
function parseSlackMessage($text) {
    $data = [
        'clinic' => '',
        'patient_name' => '',
        'date' => date('Y-m-d'),
        'diagnosis' => '',
        'phone' => ''
    ];

    $lines = explode("\n", $text);
    foreach ($lines as $line) {
        if (strpos($line, ':') === false) continue;
        list($key, $value) = explode(':', $line, 2);
        $key = strtolower(trim($key));
        $value = trim($value);

        if ($key === 'clinic') $data['clinic'] = $value;
        if ($key === 'patient') $data['patient_name'] = $value;
        if ($key === 'date') $data['date'] = $value;
        if ($key === 'diagnosis') $data['diagnosis'] = $value;
        if ($key === 'phone') $data['phone'] = $value;
    }

    if (empty($data['patient_name'])) return null;
    return $data;
}
