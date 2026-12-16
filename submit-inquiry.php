<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// Read input
$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $input = json_decode($raw, true) ?? [];
    }
}

// Validate primary required fields
$name  = trim($input['name'] ?? '');
$brand = trim($input['brand_name'] ?? '');
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');

if (empty($name) || empty($brand) || empty($email) || empty($phone)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Please enter a valid email address.']);
    exit;
}

$phoneDigits = preg_replace('/\D+/', '', $phone);
if (!preg_match('/^[+\d\s().-]+$/', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Please enter a valid phone number.']);
    exit;
}

$rawInterest = $input['interest'] ?? [];
if (is_array($rawInterest)) {
    $interest = array_values(array_filter(array_map('trim', $rawInterest), function ($val) {
        return $val !== '';
    }));
} else {
    $trimmedInterest = trim((string) $rawInterest);
    $interest = $trimmedInterest !== '' ? [$trimmedInterest] : [];
}

$logEntry = [
    'timestamp'        => date('c'),
    'name'             => $name,
    'brand_name'       => $brand,
    'email'            => $email,
    'phone'            => $phone,
    'website_handle'   => trim($input['website_handle'] ?? ''),
    'location'         => trim($input['location'] ?? ''),
    'brand_type'       => trim($input['brand_type'] ?? ''),
    'interest'         => $interest,
    'monthly_revenue'  => trim($input['monthly_revenue'] ?? ''),
    'marketing_budget' => trim($input['marketing_budget'] ?? ''),
    'start_date'       => trim($input['start_date'] ?? ''),
    'success_vision'   => trim($input['success_vision'] ?? ''),
    'referral_source'  => trim($input['referral_source'] ?? ''),
    'user_agent'       => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
    'ip'               => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
];

$logFile = __DIR__ . '/inquiries_log.json';
$existing = [];
if (file_exists($logFile)) {
    $existing = json_decode(file_get_contents($logFile), true) ?: [];
}
$existing[] = $logEntry;
@file_put_contents($logFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo json_encode([
    'success' => true,
    'message' => 'Received. We will be in touch soon.'
]);
