<?php
require "db.php";

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to subscribe']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$plan = $input['plan'] ?? '';

$allowed = ['free', 'pro'];
if (!in_array($plan, $allowed)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid plan']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Plan prices in NPR
$plan_prices = [
    'free' => 0,
    'pro' => 1200.00  // रु 1200 per month
];

$amount = $plan_prices[$plan];

// Free plan doesn't require payment
if ($plan === 'free' || $amount == 0) {
    $stmt = $conn->prepare("UPDATE users SET plan=? WHERE id=?");
    $stmt->bind_param("si", $plan, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['plan'] = $plan;
        echo json_encode([
            'success' => true,
            'message' => 'Free plan activated successfully',
            'is_free' => true,
            'plan' => $plan
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update plan']);
    }
    exit;
}

// For paid plans, create subscription record and initiate payment
// Store subscription in session for payment response
$_SESSION['pending_subscription'] = [
    'plan' => $plan,
    'amount' => $amount,
    'user_id' => $user_id
];

// Get user info for payment
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Prepare payment request
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . '://' . $host . dirname(dirname($_SERVER['SCRIPT_NAME']));

$postFields = array(
    "return_url" => $base_url . "/payment-response.php?type=subscription",
    "website_url" => $base_url . "/",
    "amount" => $amount * 100, // Convert to paisa
    "purchase_order_id" => "SUB-" . time() . "-" . $user_id,
    "purchase_order_name" => "VideoShare {$plan} Plan Subscription",
    "customer_info" => array(
        "name" => $user['name'] ?? 'Customer',
        "email" => $user['email'] ?? 'customer@example.com',
        "phone" => "9800000000"
    )
);

$jsonData = json_encode($postFields);

$curl = curl_init();
curl_setopt_array($curl, array(
    CURLOPT_URL => 'https://a.khalti.com/api/v2/epayment/initiate/',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 0,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => $jsonData,
    CURLOPT_HTTPHEADER => array(
        'Authorization: key 7b4627a86a574401b82e01952877970a',
        'Content-Type: application/json',
    ),
));

$response = curl_exec($curl);

if (curl_errno($curl)) {
    curl_close($curl);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Payment initiation failed: ' . curl_error($curl)]);
    exit;
}

curl_close($curl);

$responseArray = json_decode($response, true);

if (isset($responseArray['error'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payment error: ' . $responseArray['error']]);
} elseif (isset($responseArray['payment_url'])) {
    echo json_encode([
        'success' => true,
        'payment_url' => $responseArray['payment_url'],
        'pidx' => $responseArray['pidx'] ?? null
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unexpected response from payment gateway']);
}

