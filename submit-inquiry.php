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

// Validate all required fields
$name            = trim($input['name'] ?? '');
$brand           = trim($input['brand_name'] ?? '');
$email           = trim($input['email'] ?? '');
$phone           = trim($input['phone'] ?? '');
$websiteHandle   = trim($input['website_handle'] ?? '');
$location        = trim($input['location'] ?? '');
$brandType       = trim($input['brand_type'] ?? '');
$monthlyRevenue  = trim($input['monthly_revenue'] ?? '');
$marketingBudget = trim($input['marketing_budget'] ?? '');
$startDate       = trim($input['start_date'] ?? '');
$referralSource  = trim($input['referral_source'] ?? '');
$successVision   = trim($input['success_vision'] ?? '');

$rawInterest = $input['interest'] ?? [];
if (is_array($rawInterest)) {
    $interest = array_values(array_filter(array_map('trim', $rawInterest), function ($val) {
        return $val !== '';
    }));
} else {
    $trimmedInterest = trim((string) $rawInterest);
    $interest = $trimmedInterest !== '' ? [$trimmedInterest] : [];
}

if (
    empty($name) || empty($brand) || empty($email) || empty($phone) ||
    empty($websiteHandle) || empty($location) || empty($brandType) ||
    empty($interest) || empty($monthlyRevenue) || empty($marketingBudget) ||
    empty($startDate) || empty($referralSource) || empty($successVision)
) {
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

$logEntry = [
    'timestamp'        => date('c'),
    'name'             => $name,
    'brand_name'       => $brand,
    'email'            => $email,
    'phone'            => $phone,
    'website_handle'   => $websiteHandle,
    'location'         => $location,
    'brand_type'       => $brandType,
    'interest'         => $interest,
    'monthly_revenue'  => $monthlyRevenue,
    'marketing_budget' => $marketingBudget,
    'start_date'       => $startDate,
    'success_vision'   => $successVision,
    'referral_source'  => $referralSource,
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

// Forward inquiry to HoneyBook public form endpoint
$honeybookUrl = 'https://luccimedia.hbportal.co/public/6b087e0d85f8e1305a645622';
$hbPayload = [
    'name'             => $name,
    'brand_name'       => $brand,
    'email'            => $email,
    'phone'            => $phone,
    'website_handle'   => $websiteHandle,
    'location'         => $location,
    'brand_type'       => $brandType,
    'interest'         => implode(', ', $interest),
    'monthly_revenue'  => $monthlyRevenue,
    'marketing_budget' => $marketingBudget,
    'start_date'       => $startDate,
    'referral_source'  => $referralSource,
    'success_vision'   => $successVision,
];

if (!function_exists('curl_init')) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server cURL extension is required for HoneyBook integration.']);
    exit;
}

$ch = curl_init($honeybookUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($hbPayload),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/x-www-form-urlencoded',
        'Accept: application/json, text/html'
    ],
]);
$hbResponse = curl_exec($ch);
$hbStatus   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$hbError    = curl_error($ch);
curl_close($ch);

if ($hbResponse === false || $hbStatus < 200 || $hbStatus >= 300) {
    http_response_code(502);
    echo json_encode([
        'success' => false,
        'error'   => 'Unable to verify HoneyBook submission. Please try again.',
        'status'  => $hbStatus,
        'detail'  => $hbError ?: null,
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Received. We will be in touch soon.'
]);
