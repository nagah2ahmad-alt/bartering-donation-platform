<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تبديل وحفظ اللغة في الجلسة
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = ($_GET['lang'] == 'en') ? 'en' : 'ar';
}

// تحديد اللغة الافتراضية
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';
$dir = ($lang == 'en') ? 'ltr' : 'rtl';

// تحديد ملف ستايل البوتستراب المناسب للاتجاه
$bootstrap_css = ($lang == 'en') 
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' 
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css';
?>