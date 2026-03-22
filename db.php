<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'milkshake_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Razorpay Keys (Test Mode)
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXX');     // Replace with your key
define('RAZORPAY_KEY_SECRET', 'XXXXXXXXXXXXXXXXXX');   // Replace with your secret

// WhatsApp (Twilio / replace with your number)
define('SHOP_WHATSAPP', '917845201143');
define('SHOP_NAME', 'Frosty Sips Milkshake');
?>
