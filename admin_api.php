<?php
header('Content-Type: application/json');
require_once 'db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── STATS ──
if ($action === 'stats') {
    $orders   = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
    $revenue  = $conn->query("SELECT COALESCE(SUM(total),0) as s FROM orders WHERE payment_status='paid'")->fetch_assoc()['s'];
    $users    = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
    $products = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
    echo json_encode(['orders'=>$orders,'revenue'=>number_format($revenue,0),'users'=>$users,'products'=>$products]);
}

// ── RECENT ORDERS ──
if ($action === 'recent_orders') {
    $sql = "SELECT o.id,o.total,o.status,o.payment_status,u.name as customer_name,GROUP_CONCAT(p.name SEPARATOR ', ') as items
            FROM orders o LEFT JOIN users u ON o.user_id=u.id
            LEFT JOIN order_items oi ON o.id=oi.order_id LEFT JOIN products p ON oi.product_id=p.id
            GROUP BY o.id ORDER BY o.created_at DESC LIMIT 8";
    echo json_encode(['orders'=>$conn->query($sql)->fetch_all(MYSQLI_ASSOC)]);
}

// ── ALL ORDERS ──
if ($action === 'all_orders') {
    $sql = "SELECT o.*,u.name as customer_name FROM orders o LEFT JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC";
    echo json_encode(['orders'=>$conn->query($sql)->fetch_all(MYSQLI_ASSOC)]);
}

// ── ORDER DETAIL ──
if ($action === 'order_detail') {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT o.*,u.name as customer_name,u.phone as uphone FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=?");
    $stmt->bind_param("i",$id); $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    if ($order && !$order['phone']) $order['phone'] = $order['uphone'];
    $stmt2 = $conn->prepare("SELECT oi.*,p.name,p.image_emoji FROM order_items oi JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
    $stmt2->bind_param("i",$id); $stmt2->execute();
    $items = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['order'=>$order,'items'=>$items]);
}

// ── UPDATE STATUS ──
if ($action === 'update_status') {
    $oid = (int)$_POST['order_id'];
    $st  = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE orders SET status='$st' WHERE id=$oid");
    echo json_encode(['success'=>true]);
}

// ── ALL USERS ──
if ($action === 'all_users') {
    $sql = "SELECT u.*,(SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count FROM users u ORDER BY u.created_at DESC";
    echo json_encode(['users'=>$conn->query($sql)->fetch_all(MYSQLI_ASSOC)]);
}

// ── BLOCK USER ──
if ($action === 'block_user') {
    $uid = (int)$_POST['user_id'];
    $conn->query("UPDATE users SET is_blocked=1 WHERE id=$uid");
    echo json_encode(['success'=>true]);
}

// ── UNBLOCK USER ──
if ($action === 'unblock_user') {
    $uid = (int)$_POST['user_id'];
    $conn->query("UPDATE users SET is_blocked=0 WHERE id=$uid");
    echo json_encode(['success'=>true]);
}

// ── ADD PRODUCT ──
if ($action === 'add_product') {
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $image_url = uploadProductImage($_FILES['image']);
    }
    $stmt = $conn->prepare("INSERT INTO products (name,description,price,category_id,image_emoji,image_url,color,available,is_bestseller) VALUES (?,?,?,?,?,?,?,?,?)");
    $color = '#ff6b9d';
    $stmt->bind_param("ssdissisi",
        $_POST['name'],$_POST['description'],$_POST['price'],
        $_POST['category_id'],$_POST['image_emoji'],$image_url,$color,
        $_POST['available'],$_POST['is_bestseller']
    );
    $stmt->execute();
    echo json_encode(['success'=>true,'id'=>$conn->insert_id]);
}

// ── UPDATE PRODUCT ──
if ($action === 'update_product') {
    $id = (int)$_POST['id'];
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $image_url = uploadProductImage($_FILES['image']);
    }
    if ($image_url) {
        $stmt = $conn->prepare("UPDATE products SET name=?,description=?,price=?,category_id=?,image_emoji=?,image_url=?,available=?,is_bestseller=? WHERE id=?");
        $stmt->bind_param("ssdissiii",$_POST['name'],$_POST['description'],$_POST['price'],$_POST['category_id'],$_POST['image_emoji'],$image_url,$_POST['available'],$_POST['is_bestseller'],$id);
    } else {
        $stmt = $conn->prepare("UPDATE products SET name=?,description=?,price=?,category_id=?,image_emoji=?,available=?,is_bestseller=? WHERE id=?");
        $stmt->bind_param("ssdiisii",$_POST['name'],$_POST['description'],$_POST['price'],$_POST['category_id'],$_POST['image_emoji'],$_POST['available'],$_POST['is_bestseller'],$id);
    }
    $stmt->execute();
    echo json_encode(['success'=>true]);
}

// ── DELETE PRODUCT ──
if ($action === 'delete_product') {
    $id = (int)$_POST['id'];
    $conn->query("DELETE FROM products WHERE id=$id");
    echo json_encode(['success'=>true]);
}

// ── UPLOAD HELPER ──
function uploadProductImage($file) {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','webp','gif'];
    if (!in_array($ext,$allowed)) return null;
    $dir = '../uploads/products/';
    if (!is_dir($dir)) mkdir($dir,0755,true);
    $filename = 'prod_'.time().'_'.rand(100,999).'.'.$ext;
    if (move_uploaded_file($file['tmp_name'],$dir.$filename)) {
        return 'uploads/products/'.$filename;
    }
    return null;
}
