<?php
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    if (!$date) return '';
    return date('d/m/Y', strtotime($date));
}

function formatDateTime($datetime) {
    if (!$datetime) return '';
    return date('d/m/Y H:i', strtotime($datetime));
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function showAlert($message, $type = 'info') {
    echo "<div class='alert alert-$type'>$message</div>";
}

function validateRequired($fields, $data) {
    $errors = [];
    foreach ($fields as $field => $label) {
        if (empty($data[$field])) {
            $errors[] = "$label is required";
        }
    }
    return $errors;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function generateSelectOptions($options, $selected = '') {
    $html = '<option value="">-- Select --</option>';
    foreach ($options as $value => $label) {
        $selectedAttr = ($value == $selected) ? 'selected' : '';
        $html .= "<option value=\"$value\" $selectedAttr>$label</option>";
    }
    return $html;
}

// Dropdown options arrays
function getStates() {
    return [
        'ACT' => 'ACT',
        'NSW' => 'NSW', 
        'NT' => 'NT',
        'QLD' => 'QLD',
        'SA' => 'SA',
        'TAS' => 'TAS',
        'VIC' => 'VIC',
        'WA' => 'WA'
    ];
}

function getIdTypes() {
    return [
        'Driver Licence' => 'Driver Licence',
        'Passport' => 'Passport',
        'Medicare' => 'Medicare',
        'None' => 'None'
    ];
}

function getAbnTypes() {
    return [
        'Company' => 'Company',
        'Sole Prop' => 'Sole Prop'
    ];
}

function getYesNo() {
    return [
        'Yes' => 'Yes',
        'No' => 'No'
    ];
}

function getMedicareInr() {
    return [
        '1' => '1',
        '2' => '2',
        '3' => '3',
        '4' => '4',
        '5' => '5'
    ];
}

function getMyobStatus() {
    return [
        'Not Started' => 'Not Started',
        'Applied' => 'Applied',
        'Bank Statement sent' => 'Bank Statement sent',
        'Client ID complete' => 'Client ID complete',
        'Live' => 'Live'
    ];
}

function getTaskStatus() {
    return [
        'Pending' => 'Pending',
        'In Progress' => 'In Progress',
        'Completed' => 'Completed',
        'Blocked' => 'Blocked'
    ];
}
?>