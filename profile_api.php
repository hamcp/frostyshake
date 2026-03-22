<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Not logged in!']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// GET profile
if ($action === 'get') {
    $stmt = $conn->prepare("SELECT id, name, email, phone, photo, created_at FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    echo json_encode(['success' => true, 'user' => $user]);
}

// UPDATE profile
if ($action === 'update') {
    $name  = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    // Check email not taken by another user
    $check = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
    $check->bind_param("si", $email, $user_id);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already used!']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $email, $phone, $user_id);
    if ($stmt->execute()) {
        $_SESSION['user_name'] = $name;
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed!']);
    }
}

// CHANGE PASSWORD
if ($action === 'change_password') {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!password_verify($old_password, $row['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is wrong!']);
        exit;
    }

    $hashed = password_hash($new_password, PASSWORD_BCRYPT);
    $upd = $conn->prepare("UPDATE users SET password=? WHERE id=?");
    $upd->bind_param("si", $hashed, $user_id);
    $upd->execute();
    echo json_encode(['success' => true]);
}

// UPLOAD PHOTO
if ($action === 'upload_photo') {
    if (!isset($_FILES['photo'])) {
        echo json_encode(['success' => false, 'message' => 'No file!']);
        exit;
    }

    $file = $_FILES['photo'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];

    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Only images allowed!']);
        exit;
    }

    // Create uploads folder if not exists
    $upload_dir = '../uploads/profiles/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
    $filepath = $upload_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $photo_url = 'uploads/profiles/' . $filename;
        $stmt = $conn->prepare("UPDATE users SET photo=? WHERE id=?");
        $stmt->bind_param("si", $photo_url, $user_id);
        $stmt->execute();
        echo json_encode(['success' => true, 'photo' => $photo_url]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Upload failed!']);
    }
}
?>
