<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

function cleanLine($value) {
    return trim(str_replace(["\r", "\n", "%0a", "%0d"], ' ', strip_tags((string)$value)));
}

function cleanBody($value) {
    return trim(strip_tags((string)$value));
}

if (!defined("PHP_EOL")) define("PHP_EOL", "\r\n");

// Support both JSON and standard form-encoded POSTs
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$fullName       = cleanLine($data['full_name'] ?? '');
$businessName   = cleanLine($data['business_name'] ?? '');
$phone          = cleanLine($data['phone'] ?? '');
$email          = cleanLine($data['email'] ?? '');
$monthlyRevenue = cleanLine($data['monthly_revenue'] ?? '');
$role           = cleanLine($data['role'] ?? '');
$consent        = !empty($data['consent']);
$industry       = cleanBody($data['industry'] ?? '');
$stage          = cleanBody($data['stage'] ?? '');
$bottleneck     = cleanBody($data['bottleneck'] ?? '');
$goal           = cleanBody($data['goal'] ?? '');
$videoShown     = cleanLine($data['video_title'] ?? '');

if ($fullName === '' || $businessName === '' || $phone === '' || $email === '') {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'message' => 'Please enter your name, business name, phone number, and email.'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

if (!$consent) {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'message' => 'Please agree to the Terms of Service, Privacy Policy, and Refund Policy.'
    ]);
    exit;
}

$toAddr   = "leads@thewhiteravens.com";
$fromAddr = "leads@thewhiteravens.com";

$subject = "New Funnel Lead: " . $fullName . " (" . $businessName . ")";

$body  = "You have a new Discovery Call request from The White Ravens Growth Funnel." . PHP_EOL;
$body .= str_repeat("=", 58) . PHP_EOL . PHP_EOL;
$body .= "CONTACT DETAILS" . PHP_EOL;
$body .= "Name:          " . $fullName . PHP_EOL;
$body .= "Business Name: " . $businessName . PHP_EOL;
$body .= "Phone / WA:    " . $phone . PHP_EOL;
$body .= "Email:         " . $email . PHP_EOL;
$body .= "Monthly Rev:   " . ($monthlyRevenue !== '' ? $monthlyRevenue : 'Not selected') . PHP_EOL;
$body .= "Role / Title:  " . ($role !== '' ? $role : 'Not selected') . PHP_EOL;
$body .= "Consent:       Agreed to Terms, Privacy & Refund Policy" . PHP_EOL . PHP_EOL;
$body .= "FUNNEL ANSWERS" . PHP_EOL;
$body .= "1. Industry / Niche:     " . ($industry !== '' ? $industry : 'Not selected') . PHP_EOL;
$body .= "2. Business Stage:       " . ($stage !== '' ? $stage : 'Not selected') . PHP_EOL;
$body .= "3. Growth Bottleneck:    " . ($bottleneck !== '' ? $bottleneck : 'Not selected') . PHP_EOL;
$body .= "4. 90-Day Primary Goal:  " . ($goal !== '' ? $goal : 'Not selected') . PHP_EOL;
$body .= "Video Presentation Shown: " . ($videoShown !== '' ? $videoShown : 'Intro Video') . PHP_EOL . PHP_EOL;
$body .= "Submitted: " . gmdate('Y-m-d H:i:s') . " UTC" . PHP_EOL;

$headers  = "From: The White Ravens <" . $fromAddr . ">" . PHP_EOL;
if ($email !== '') {
    $headers .= "Reply-To: " . $fullName . " <" . $email . ">" . PHP_EOL;
}
$headers .= "MIME-Version: 1.0" . PHP_EOL;
$headers .= "Content-Type: text/plain; charset=utf-8" . PHP_EOL;
$headers .= "Content-Transfer-Encoding: 8bit" . PHP_EOL;
$headers .= "X-Mailer: PHP/" . phpversion() . PHP_EOL;

$sent = @mail($toAddr, $subject, $body, $headers, "-f" . $fromAddr);
if (!$sent) {
    $sent = @mail($toAddr, $subject, $body, $headers);
}

if ($sent) {
    echo json_encode([
        'ok' => true,
        'message' => 'Thank you, ' . $fullName . '! Your answers and discovery call request have been sent to our team.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'We could not send your request automatically right now. Please email Info@thewhiteravens.com or call +923090469996.'
    ]);
}
