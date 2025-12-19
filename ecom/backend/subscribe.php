<?php
require "db.php";

if (!isset($_SESSION['user_id'])) {
    echo "unauthorized";
    exit;
}

$plan = $_POST['plan'];

$allowed = ['free','pro'];
if (!in_array($plan, $allowed)) {
    echo "invalid_plan";
    exit;
}

$stmt = $conn->prepare("UPDATE users SET plan=? WHERE id=?");
$stmt->bind_param("si", $plan, $_SESSION['user_id']);
$stmt->execute();

$_SESSION['plan'] = $plan;
echo "success";
