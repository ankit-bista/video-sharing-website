<?php
require "backend/db.php";

// Get the pidx from the URL
$pidx = $_GET['pidx'] ?? null;

if ($pidx) {
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://a.khalti.com/api/v2/epayment/lookup/',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode(['pidx' => $pidx]),
        CURLOPT_HTTPHEADER => array(
            'Authorization: key 7b4627a86a574401b82e01952877970a',
            'Content-Type: application/json',
        ),
    ));

    $response = curl_exec($curl);
    curl_close($curl);

    if ($response) {
        $responseArray = json_decode($response, true);
        switch ($responseArray['status']) {
            case 'Completed':
                // Check if this is a subscription payment or cart payment
                $payment_type = $_GET['type'] ?? 'cart';
                
                if ($payment_type === 'subscription' && isset($_SESSION['pending_subscription'])) {
                    // Handle subscription payment
                    $subscription = $_SESSION['pending_subscription'];
                    $user_id = (int)$subscription['user_id'];
                    
                    if ($user_id > 0) {
                        $conn->begin_transaction();
                        try {
                            // Update user plan
                            $stmt = $conn->prepare("UPDATE users SET plan = ? WHERE id = ?");
                            $stmt->bind_param("si", $subscription['plan'], $user_id);
                            $stmt->execute();
                            $stmt->close();
                            
                            // Create subscription record
                            $start_date = date('Y-m-d H:i:s');
                            $end_date = date('Y-m-d H:i:s', strtotime('+1 month'));
                            
                            $stmt = $conn->prepare("
                                INSERT INTO subscriptions (user_id, plan, amount, status, pidx, start_date, end_date)
                                VALUES (?, ?, ?, 'PAID', ?, ?, ?)
                            ");
                            $stmt->bind_param("isdsss", $user_id, $subscription['plan'], $subscription['amount'], $pidx, $start_date, $end_date);
                            $stmt->execute();
                            $stmt->close();
                            
                            $_SESSION['plan'] = $subscription['plan'];
                            unset($_SESSION['pending_subscription']);
                            
                            $conn->commit();
                        } catch (Exception $e) {
                            $conn->rollback();
                        }
                    }
                    
                    // Get base URL
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                    $host = $_SERVER['HTTP_HOST'];
                    $base_url = $protocol . '://' . $host . dirname($_SERVER['SCRIPT_NAME']);
                    
                    header("Location: " . $base_url . "/index.html?payment=success&plan=" . $subscription['plan']);
                    exit();
                } else {
                    // Handle cart payment
                    if (isset($_SESSION['user_id'])) {
                        $user_id = (int)$_SESSION['user_id'];

                        if ($user_id > 0) {
                            // Recalculate total from cart
                            $stmt = $conn->prepare("
                                SELECT c.quantity, p.price 
                                FROM cart c 
                                JOIN products p ON c.product_id = p.id 
                                WHERE c.user_id = ?
                            ");
                            $stmt->bind_param("i", $user_id);
                            $stmt->execute();
                            $result = $stmt->get_result();

                            $total = 0;
                            while ($row = $result->fetch_assoc()) {
                                $total += $row['price'] * $row['quantity'];
                            }
                            $stmt->close();

                            if ($total > 0) {
                                $conn->begin_transaction();
                                try {
                                    // Insert into orders
                                    $stmt = $conn->prepare("
                                        INSERT INTO orders (user_id, total_amount, order_date, status, pidx)
                                        VALUES (?, ?, NOW(), 'PAID', ?)
                                    ");
                                    $stmt->bind_param("ids", $user_id, $total, $pidx);
                                    $stmt->execute();
                                    $order_id = $conn->insert_id;
                                    $stmt->close();

                                    // Insert order_items from cart
                                    $stmt = $conn->prepare("
                                        INSERT INTO order_items (order_id, product_id, quantity, price)
                                        SELECT ?, product_id, quantity, (SELECT price FROM products WHERE id = product_id)
                                        FROM cart WHERE user_id = ?
                                    ");
                                    $stmt->bind_param("ii", $order_id, $user_id);
                                    $stmt->execute();
                                    $stmt->close();

                                    // Clear cart
                                    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
                                    $stmt->bind_param("i", $user_id);
                                    $stmt->execute();
                                    $stmt->close();

                                    $conn->commit();
                                } catch (Exception $e) {
                                    $conn->rollback();
                                }
                            }
                        }
                    }

                    // Get base URL
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                    $host = $_SERVER['HTTP_HOST'];
                    $base_url = $protocol . '://' . $host . dirname($_SERVER['SCRIPT_NAME']);
                    
                    header("Location: " . $base_url . "/index.html?payment=success");
                }
                exit();
            case 'Expired':
            case 'User canceled':
                $_SESSION['transaction_msg'] = '<script>
                        Swal.fire({
                            icon: "error",
                            title: "Transaction failed.",
                            showConfirmButton: false,
                            timer: 1500
                        });
                    </script>';
                // Get base URL
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $base_url = $protocol . '://' . $host . dirname($_SERVER['SCRIPT_NAME']);
                
                header("Location: " . $base_url . "/index.html#cart");
                exit();
            default:
                $_SESSION['transaction_msg'] = '<script>
                        Swal.fire({
                            icon: "error",
                            title: "Transaction failed.",
                            showConfirmButton: false,
                            timer: 1500
                        });
                    </script>';
                // Get base URL
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $base_url = $protocol . '://' . $host . dirname($_SERVER['SCRIPT_NAME']);
                
                header("Location: " . $base_url . "/index.html#cart");
                exit();
        }
    }
}