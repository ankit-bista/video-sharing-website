<?php
require "db.php";

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        "loggedIn" => true,
        "user_id" => $_SESSION['user_id'],
        "name" => $_SESSION['name'],
        "plan" => $_SESSION['plan']
    ]);
} else {
    echo json_encode(["loggedIn" => false]);
}
