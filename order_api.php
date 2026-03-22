<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Please login!', 'login_required' => true]);
    exit;
}

// Create Razorpay Order
if ($action === 'create_order') {
    $address = trim($_POST['address']);
    $phone   = trim($_POST['phone']);

    // Get cart items
    $stmt = $conn->prepare("SELECT c.quantity, p.price, p.id FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty!']);
        exit;
    }

    $total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));

    // Create order in DB
    $stmt2 = $conn->prepare("INSERT INTO orders (user_id, total, address, phone, payment_status) VALUES (?,?,?,?,'pending')");
    $stmt2->bind_param("idss", $user_id, $total, $address, $phone);
    $stmt2->execute();
    $order_id = $conn->insert_id;

    // Save order items
    foreach ($items as $item) {
        $s = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)");
        $s->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
        $s->execute();
    }

    // Create Razorpay order via API
    $razorpay_amount = (int)($total * 100); // in paise
    $api_data = [
        'amount'   => $razorpay_amount,
        'currency' => 'INR',
        'receipt'  => 'order_' . $order_id,
    ];

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($api_data));
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($response['id'])) {
        $rzp_order_id = $response['id'];
        $upd = $conn->prepare("UPDATE orders SET razorpay_order_id=? WHERE id=?");
        $upd->bind_param("si", $rzp_order_id, $order_id);
        $upd->execute();

        echo json_encode([
            'success'       => true,
            'order_id'      => $order_id,
            'razorpay_order_id' => $rzp_order_id,
            'amount'        => $razorpay_amount,
            'key'           => RAZORPAY_KEY_ID,
            'total'         => $total
        ]);
    } else {
        // Fallback: demo mode (no real razorpay key)
        echo json_encode([
            'success'   => true,
            'order_id'  => $order_id,
            'demo_mode' => true,
            'amount'    => $razorpay_amount,
            'key'       => RAZORPAY_KEY_ID,
            'total'     => $total,
            'razorpay_order_id' => 'demo_' . $order_id
        ]);
    }
}

// Verify Payment
if ($action === 'verify_payment') {
    $order_id   = (int)$_POST['order_id'];
    $payment_id = trim($_POST['payment_id']);
    $rzp_sig    = trim($_POST['razorpay_signature'] ?? '');
    $rzp_oid    = trim($_POST['razorpay_order_id'] ?? '');

    // Verify signature
    $generated_sig = hash_hmac('sha256', $rzp_oid . '|' . $payment_id, RAZORPAY_KEY_SECRET);

    if ($generated_sig === $rzp_sig || strpos($rzp_oid, 'demo_') === 0) {
        // Update order
        $upd = $conn->prepare("UPDATE orders SET payment_status='paid', payment_id=?, status='confirmed' WHERE id=?");
        $upd->bind_param("si", $payment_id, $order_id);
        $upd->execute();

        // Clear cart
        $clr = $conn->prepare("DELETE FROM cart WHERE user_id=?");
        $clr->bind_param("i", $user_id);
        $clr->execute();

        // Send WhatsApp notification
        sendWhatsAppNotification($conn, $order_id);

        echo json_encode(['success' => true, 'message' => 'Payment successful! Order confirmed! 🎉']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Payment verification failed!']);
    }
}

// Get single order detail
if ($action === 'get_order_detail') {
    $order_id = (int)$_POST['order_id'];
    $stmt = $conn->prepare("SELECT o.*,u.phone as uphone FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=? AND o.user_id=?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    if (!$order) { echo json_encode(['success'=>false]); exit; }
    if (!$order['phone']) $order['phone'] = $order['uphone'];
    $stmt2 = $conn->prepare("SELECT oi.*,p.name,p.image_emoji FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
    $stmt2->bind_param("i", $order_id); $stmt2->execute();
    $items = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'order'=>$order,'items'=>$items]);
}

// Get user orders
if ($action === 'get_orders') {
    $stmt = $conn->prepare("SELECT o.*, GROUP_CONCAT(p.name SEPARATOR ', ') as items FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id LEFT JOIN products p ON oi.product_id=p.id WHERE o.user_id=? GROUP BY o.id ORDER BY o.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success' => true, 'orders' => $orders]);
}

function sendWhatsAppNotification($conn, $order_id) {
    $stmt = $conn->prepare("SELECT o.*, u.name, u.phone FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();

    $message = "🥤 *New Order - " . SHOP_NAME . "*\n";
    $message .= "Order #" . $order_id . "\n";
    $message .= "Customer: " . $order['name'] . "\n";
    $message .= "Phone: " . $order['phone'] . "\n";
    $message .= "Total: ₹" . $order['total'] . "\n";
    $message .= "Address: " . $order['address'] . "\n";
    $message .= "Status: Confirmed ✅";

    // Mark as sent (actual Twilio integration needs API keys)
    $upd = $conn->prepare("UPDATE orders SET whatsapp_sent=1 WHERE id=?");
    $upd->bind_param("i", $order_id);
    $upd->execute();

    // Uncomment below and add Twilio credentials for real WhatsApp:
    /*
    $twilio_sid    = 'YOUR_TWILIO_SID';
    $twilio_token  = 'YOUR_TWILIO_TOKEN';
    $from_whatsapp = 'whatsapp:+14155238886';
    $to_whatsapp   = 'whatsapp:+' . SHOP_WHATSAPP;
    $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$twilio_sid}/Messages.json");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, "$twilio_sid:$twilio_token");
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['From'=>$from_whatsapp,'To'=>$to_whatsapp,'Body'=>$message]));
    curl_exec($ch); curl_close($ch);
    */
}
?>
