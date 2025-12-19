<?php
require "backend/db.php";

// Determine if request is coming from standalone checkout.php form or directly from cart.php
$fromCart = isset($_POST['from_cart']);

// Common fields
$amount = null;
$purchase_order_id = null;
$purchase_order_name = null;
$name = '';
$email = '';
$phone = '';

if (isset($_POST['submit']) && !$fromCart) {
    // Flow from checkout.php form
    $amount = $_POST['inputAmount4'] * 100; // convert the amount to paisa as the amount should be in paisa for khalti
    $purchase_order_id = $_POST['inputPurchasedOrderId4'];
    $purchase_order_name = $_POST['inputPurchasedOrderName'];
    $name = $_POST['inputName'];
    $email = $_POST['inputEmail'];
    $phone = $_POST['inputPhone'];

    $redirectOnError = 'checkout.php';
} elseif ($fromCart) {
    // Flow coming directly from cart.php
    $amount = $_POST['inputAmount4'] * 100; // already in rupees on cart, convert to paisa
    $purchase_order_id = $_POST['inputPurchasedOrderId4'];
    $purchase_order_name = $_POST['inputPurchasedOrderName'];

    // Use logged-in user info where available; fall back to safe defaults
    $name = $_SESSION['name'] ?? 'Customer';
    $email = $_SESSION['email'] ?? 'customer@example.com';
    // Get email from database if available
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $email = $row['email'];
        }
    }
    $phone = $_SESSION['phone'] ?? '9800000000';

    $redirectOnError = 'cart.php';
} else {
    // Invalid entry point
    header('Location: cart.php');
    exit();
}

// Basic validation shared for both flows
if (empty($amount) || empty($purchase_order_id) || empty($purchase_order_name) || empty($name) || empty($email) || empty($phone)) {
    // For simplicity, only use SweetAlert messaging when returning to checkout
    if ($redirectOnError === 'checkout.php') {
        $_SESSION["validate_msg"] = '<script>
        Swal.fire({
            icon: "error",
            title: "All fields are required",
            showConfirmButton: false,
            timer: 1500
        });
    </script>';
    }
    header("Location: " . $redirectOnError);
    exit();
}
// check if the amount is a number
if (!is_numeric($amount)) {
    if ($redirectOnError === 'checkout.php') {
        $_SESSION["validate_msg"] = '<script>
        Swal.fire({
            icon: "error",
            title: "Amount must be a number",
            showConfirmButton: false,
            timer: 1500
        });
    </script>';
    }
    header("Location: " . $redirectOnError);
    exit();
}

// check if the phone number is a number
if (!is_numeric($phone)) {
    if ($redirectOnError === 'checkout.php') {
        $_SESSION["validate_msg"] = '<script>
        Swal.fire({
            icon: "error",
            title: "Phone must be a number",
            showConfirmButton: false,
            timer: 1500
        });
    </script>';
    }
    header("Location: " . $redirectOnError);
    exit();
}

// check if the email is valid
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    if ($redirectOnError === 'checkout.php') {
        $_SESSION["validate_msg"] = '<script>
        Swal.fire({
            icon: "error",
            title: "Email is not valid",
            showConfirmButton: false,
            timer: 1500
        });
    </script>';
    }
    header("Location: " . $redirectOnError);
    exit();
}

// Get base URL dynamically
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . '://' . $host . dirname($_SERVER['SCRIPT_NAME']);

$postFields = array(
    // URL where Khalti will redirect after payment (must exist in this project)
    "return_url" => $base_url . "/payment-response.php",
    // Base URL of your website / project
    "website_url" => $base_url . "/",
    "amount" => $amount,
    "purchase_order_id" => $purchase_order_id,
    "purchase_order_name" => $purchase_order_name,
    "customer_info" => array(
        "name" => $name,
        "email" => $email,
        "phone" => $phone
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
    echo 'Error:' . curl_error($curl);
} else {
    $responseArray = json_decode($response, true);

    if (isset($responseArray['error'])) {
        echo 'Error: ' . $responseArray['error'];
    } elseif (isset($responseArray['payment_url'])) {
        // Redirect the user to the payment page
        header('Location: ' . $responseArray['payment_url']);
    } else {
        echo 'Unexpected response: ' . $response;
    }
}

curl_close($curl);
