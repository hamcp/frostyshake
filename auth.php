<?php
session_start();
require_once 'db.php';

$action = $_POST['action'] ?? '';

// REGISTER
if ($action === 'register') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password'];

    // Password strength check
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&_#])[A-Za-z\d@$!%*?&_#]{6,}$/', $password)) {
        echo json_encode(['success'=>false,'message'=>'Password: Aa@123 format venum! (Upper+Lower+Number+Special)']);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $check  = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s",$email); $check->execute(); $check->store_result();
    if ($check->num_rows > 0) { echo json_encode(['success'=>false,'message'=>'Email already registered!']); exit; }

    $stmt = $conn->prepare("INSERT INTO users (name,email,phone,password) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss",$name,$email,$phone,$hashed);
    if ($stmt->execute()) {
        $_SESSION['user_id']   = $conn->insert_id;
        $_SESSION['user_name'] = $name;
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Registration failed!']);
    }
}

// LOGIN
if ($action === 'login') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id,name,password,is_blocked FROM users WHERE email=?");
    $stmt->bind_param("s",$email); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) { echo json_encode(['success'=>false,'message'=>'Email not found!']); exit; }
    if ($row['is_blocked']) { echo json_encode(['success'=>false,'message'=>'Your account is blocked! Contact shop. 🚫']); exit; }
    if (!password_verify($password,$row['password'])) { echo json_encode(['success'=>false,'message'=>'Wrong password!']); exit; }

    $_SESSION['user_id']   = $row['id'];
    $_SESSION['user_name'] = $row['name'];
    echo json_encode(['success'=>true,'message'=>'Login successful!']);
}

// LOGOUT
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success'=>true]);
}

// CHECK SESSION
if ($action === 'check') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['logged_in'=>false,'name'=>'']);
        exit;
    }
    // Check if still blocked
    $stmt = $conn->prepare("SELECT name,is_blocked FROM users WHERE id=?");
    $stmt->bind_param("i",$_SESSION['user_id']); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row || $row['is_blocked']) {
        session_destroy();
        echo json_encode(['logged_in'=>false,'name'=>'','blocked'=>true]);
        exit;
    }
    echo json_encode(['logged_in'=>true,'name'=>$row['name']]);
}
