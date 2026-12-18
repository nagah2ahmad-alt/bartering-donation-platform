<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$username = "root";
$password = "";
$database = "bartering_db"; // الاسم الصحيح لقاعدة البيانات

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// دالة لحساب عدد الرسائل (محدثة لتجنب أي خطأ لو عمود القراءة غير موجود)
function getUnreadMessagesCount($conn, $user_id) {
    // نتأكد أولاً هل عمود is_read موجود في جدول messages أم لا
    $check_col = $conn->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
    if ($check_col && $check_col->num_rows > 0) {
        $sql = "SELECT COUNT(*) as unread FROM messages WHERE receiver_id = $user_id AND is_read = 0";
    } else {
        // لو العمود مش موجود، نجيب عدد رسائل المستلم بشكل آمن تماماً بدون أخطاء
        $sql = "SELECT COUNT(*) as unread FROM messages WHERE receiver_id = $user_id";
    }
    
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        return intval($row['unread']);
    }
    return 0;
}
?>