<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $item_id = $conn->real_escape_string($_GET['id']);
    $user_id = $_SESSION['user_id'];

    // التأكد أن الغرض يخص المستخدم الحالي قبل حذفه لأمان النظام
    $sql = "DELETE FROM items WHERE id = '$item_id' AND user_id = '$user_id'";
    $conn->query($sql);
}

header("Location: profile.php");
exit();
?>