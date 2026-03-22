<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id && $action !== 'get') {
    echo json_encode(['success' => false, 'message' => 'Please login first!', 'login_required' => true]);
    exit;
}

// Check if user is blocked
if ($user_id && $action === 'add') {
    $chk = $conn->prepare("SELECT is_blocked FROM users WHERE id=?");
    $chk->bind_param("i", $user_id); $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    if ($row && $row['is_blocked']) {
        echo json_encode(['success' => false, 'message' => 'Account blocked!', 'blocked' => true]);
        exit;
    }
}

if ($action === 'add') {
    $product_id = (int)$_POST['product_id'];
    $qty = (int)($_POST['qty'] ?? 1);

    $check = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=?");
    $check->bind_param("ii", $user_id, $product_id);
    $check->execute();
    $res = $check->get_result()->fetch_assoc();

    if ($res) {
        $new_qty = $res['quantity'] + $qty;
        $upd = $conn->prepare("UPDATE cart SET quantity=? WHERE id=?");
        $upd->bind_param("ii", $new_qty, $res['id']);
        $upd->execute();
    } else {
        $ins = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?,?,?)");
        $ins->bind_param("iii", $user_id, $product_id, $qty);
        $ins->execute();
    }
    echo json_encode(['success' => true, 'message' => 'Added to cart!', 'count' => getCartCount($conn, $user_id)]);
}

if ($action === 'remove') {
    $cart_id = (int)$_POST['cart_id'];
    $stmt = $conn->prepare("DELETE FROM cart WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    echo json_encode(['success' => true, 'count' => getCartCount($conn, $user_id)]);
}

if ($action === 'update') {
    $cart_id = (int)$_POST['cart_id'];
    $qty = (int)$_POST['qty'];
    if ($qty < 1) $qty = 1;
    $stmt = $conn->prepare("UPDATE cart SET quantity=? WHERE id=? AND user_id=?");
    $stmt->bind_param("iii", $qty, $cart_id, $user_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
}

if ($action === 'get') {
    if (!$user_id) { echo json_encode(['items' => [], 'total' => 0, 'count' => 0]); exit; }
    $stmt = $conn->prepare("SELECT c.id, c.quantity, p.name, p.price, p.image_emoji, p.color FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
    echo json_encode(['items' => $items, 'total' => $total, 'count' => array_sum(array_column($items, 'quantity'))]);
}

if ($action === 'clear') {
    $conn->prepare("DELETE FROM cart WHERE user_id=?")->bind_param("i", $user_id) && true;
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
}

function getCartCount($conn, $user_id) {
    $s = $conn->prepare("SELECT SUM(quantity) as cnt FROM cart WHERE user_id=?");
    $s->bind_param("i", $user_id);
    $s->execute();
    return (int)($s->get_result()->fetch_assoc()['cnt'] ?? 0);
}
?>
