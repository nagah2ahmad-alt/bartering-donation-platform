<?php
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    
    $fullname = $conn->real_escape_string(trim($_POST['fullname']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $phone = $conn->real_escape_string(trim($_POST['phone']));

    if (!empty($fullname) && !empty($email) && !empty($phone)) {
        $sql = "UPDATE users SET fullname = '$fullname', email = '$email', phone = '$phone' WHERE id = $user_id";
        $conn->query($sql);
    }
}

header("Location: profile.php");
exit();
?>