<?php
header('Content-Type: application/json');
require_once 'db.php';

$action = $_GET['action'] ?? '';

// --- ระบบสมัครสมาชิก ---
if ($action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = trim($data['password'] ?? '');
    $role = $data['role'] ?? 'department';

    if (empty($username) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "กรุณากรอกข้อมูลให้ครบ"]);
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $hashedPassword, $role);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "ชื่อผู้ใช้นี้มีในระบบแล้ว"]);
    }
    exit;
}

// --- ระบบเข้าสู่ระบบ ---
if ($action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = trim($data['password'] ?? '');

    if ($username === 'admin' && $password === 'admin123') {
        echo json_encode([
            "status" => "success", 
            "user" => [
                "username" => "admin",
                "role" => "admin"
            ]
        ]);
        exit;
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        echo json_encode([
            "status" => "success", 
            "user" => [
                "username" => $user['username'],
                "role" => $user['role']
            ]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง"]);
    }
    exit;
}

// --- การดึงรายการใบแจ้งซ่อม ---
if ($action === 'get_tickets') {
    $result = $conn->query("SELECT * FROM tickets ORDER BY id DESC");
    $tickets = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $tickets[] = $row;
        }
    }
    echo json_encode($tickets);
    exit;
}

// --- การสร้างใบแจ้งซ่อม ---
if ($action === 'create_ticket') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $code = 'TK-' . rand(1000, 9999);
    $sender = $data['sender_dept'] ?? '';
    $tech = $data['target_tech'] ?? '';
    $desc = $data['description'] ?? '';
    $media = $data['media_url'] ?? '';

    $stmt = $conn->prepare("INSERT INTO tickets (ticket_code, sender_dept, target_tech, description, media_url) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $code, $sender, $tech, $desc, $media);
    
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "id" => $stmt->insert_id, "ticket_code" => $code]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
    exit;
}

// --- อัปเดตสถานะงาน ---
if ($action === 'update_status') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['ticket_id'];
    $status = $data['status'];

    $stmt = $conn->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();

    $sysMsg = "📌 อัปเดตสถานะงานเป็น: \"{$status}\"";
    $sysStmt = $conn->prepare("INSERT INTO messages (ticket_id, sender, message, is_system) VALUES (?, 'ระบบ', ?, 1)");
    $sysStmt->bind_param("is", $id, $sysMsg);
    $sysStmt->execute();

    echo json_encode(["status" => "success"]);
    exit;
}

// --- ดึงข้อความในห้องแชท (รวมเวลาส่ง) ---
if ($action === 'get_messages') {
    $ticket_id = $_GET['ticket_id'] ?? 0;
    $stmt = $conn->prepare("SELECT id, ticket_id, sender, message, media_url, is_system, DATE_FORMAT(created_at, '%H:%i') as time_sent FROM messages WHERE ticket_id = ? ORDER BY id ASC");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $msgs = [];
    while ($row = $result->fetch_assoc()) {
        $msgs[] = $row;
    }
    echo json_encode($msgs);
    exit;
}

// --- ส่งข้อความในห้องแชท ---
if ($action === 'send_message') {
    $data = json_decode(file_get_contents('php://input'), true);
    $ticket_id = $data['ticket_id'];
    $sender = $data['sender'];
    $msg = $data['message'] ?? '';
    $media = $data['media_url'] ?? '';

    $stmt = $conn->prepare("INSERT INTO messages (ticket_id, sender, message, media_url) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $ticket_id, $sender, $msg, $media);
    $stmt->execute();

    echo json_encode(["status" => "success"]);
    exit;
}
?>