<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_id = $_SESSION['user_id'];
    $receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
    $item_id = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    if (!empty($message) && $receiver_id > 0) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, item_id, message, created_at) VALUES (?, ?, ?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("iiis", $sender_id, $receiver_id, $item_id, $message);
            $stmt->execute();
            $stmt->close();
        }
    }

    // إعادة التوجيه لصفحة الشات مع الشخص والغرض بوضوح عشان تفضل جوه المحادثة
    header("Location: chat.php?item_id=" . $item_id . "&receiver_id=" . $receiver_id);
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
?>