<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'lang.php';
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

// جلب اسم صاحب الحساب الحالي من قاعدة البيانات مباشرة بناءً على user_id
$user_name = '';
$u_q = $conn->query("SELECT fullname FROM users WHERE id = '$user_id' LIMIT 1");
if ($u_q && $u_q->num_rows > 0) {
    $u_row = $u_q->fetch_assoc();
    $user_name = $u_row['fullname'];
    $_SESSION['user_fullname'] = $user_name;
}

// جلب عدد رسائل الوارد غير المقروءة
$unread_count = 0;
$check_col = $conn->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
if ($check_col && $check_col->num_rows > 0) {
    $msg_q = $conn->query("SELECT COUNT(*) AS cnt FROM messages WHERE receiver_id = '$user_id' AND is_read = 0");
    if ($msg_q && $msg_q->num_rows > 0) {
        $unread_count = intval($msg_q->fetch_assoc()['cnt']);
    }
}

$categories = [
    ['ar' => 'لابتوب', 'en' => 'Laptops', 'icon' => 'fa-laptop', 'color' => 'text-info'],
    ['ar' => 'ملابس', 'en' => 'Clothing', 'icon' => 'fa-shirt', 'color' => 'text-success'],
    ['ar' => 'أجهزة محمول', 'en' => 'Mobile Phones', 'icon' => 'fa-mobile-screen-button', 'color' => 'text-primary'],
    ['ar' => 'شنط', 'en' => 'Bags', 'icon' => 'fa-bag-shopping', 'color' => 'text-warning'],
    ['ar' => 'أحذية', 'en' => 'Shoes', 'icon' => 'fa-shoe-prints', 'color' => 'text-secondary'],
    ['ar' => 'أدوات منزلية', 'en' => 'Household Items', 'icon' => 'fa-house-chimney', 'color' => 'text-danger'],
    ['ar' => 'أجهزة كهربائية', 'en' => 'Electrical Appliances', 'icon' => 'fa-blender', 'color' => 'text-warning'],
    ['ar' => 'أشياء أخرى', 'en' => 'Other Items', 'icon' => 'fa-box-open', 'color' => 'text-light']
];

// إضافة الأقسام المضافة من لوحة الإدارة الخاصة بالاستبدال أو الكل
$check_cats = $conn->query("SHOW TABLES LIKE 'categories'");
if ($check_cats && $check_cats->num_rows > 0) {
    $cat_q = $conn->query("SELECT name_ar, name_en, type FROM categories WHERE type IN ('استبدال', 'الكل') ORDER BY id DESC");
    if ($cat_q && $cat_q->num_rows > 0) {
        $existing_ar = array_column($categories, 'ar');
        while ($c_row = $cat_q->fetch_assoc()) {
            $ar_name = trim($c_row['name_ar'] ?? '');
            if ($ar_name !== '' && !in_array($ar_name, $existing_ar, true)) {
                $en_name = trim($c_row['name_en'] ?? '');
                $categories[] = [
                    'ar'    => $ar_name,
                    'en'    => $en_name !== '' ? $en_name : $ar_name,
                    'icon'  => 'fa-layer-group',
                    'color' => 'text-info'
                ];
                $existing_ar[] = $ar_name;
            }
        }
    }
}

$query_params = $_GET;
$query_params['lang'] = ($lang == 'ar') ? 'en' : 'ar';
$lang_switch_url = '?' . http_build_query($query_params);
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($lang == 'en') ? 'Exchange Categories — Bizz&Buy' : 'أقسام الاستبدال — Bizz&Buy'; ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
</head>
<body>

    <div class="bb-ambient-orbs">
        <div class="bb-orb bb-orb-1"></div>
        <div class="bb-orb bb-orb-2"></div>
    </div>

    <nav class="navbar navbar-expand-lg sticky-top custom-navbar">
        <div class="container d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <a class="navbar-brand text-white text-decoration-none fw-bold fs-4 d-flex align-items-center gap-2 m-0" href="dashboard.php">
                    <span>Bizz&amp;Buy</span>
                    <span style="color: var(--color-apple-blue);">■</span>
                </a>

                <?php if (!empty($user_name)): ?>
                    <span class="bb-user-chip">
                        <i class="fa-solid fa-circle-user text-info"></i>
                        <span><?php echo htmlspecialchars($user_name); ?></span>
                    </span>
                <?php endif; ?>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="dashboard.php" class="bb-nav-pill">
                    <i class="fa-solid fa-house text-info"></i>
                    <span><?php echo ($lang == 'en') ? 'Dashboard' : 'الرئيسية'; ?></span>
                </a>

                <a href="my-items.php" class="bb-nav-pill">
                    <i class="fa-solid fa-box-archive text-info"></i>
                    <span><?php echo ($lang == 'en') ? 'My Items' : 'أغراضي'; ?></span>
                </a>

                <a href="messages.php" class="bb-nav-pill position-relative">
                    <i class="fa-solid fa-envelope text-warning"></i>
                    <span><?php echo ($lang == 'en') ? 'Messages' : 'الرسائل'; ?></span>
                    <?php if ($unread_count > 0): ?>
                        <span class="badge rounded-pill bg-danger ms-1"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>

                <a href="profile.php" class="bb-nav-pill">
                    <i class="fa-solid fa-user text-success"></i>
                    <span><?php echo ($lang == 'en') ? 'My Account' : 'حسابي'; ?></span>
                </a>

                <a href="add-item.php" class="btn-apple-primary py-1 px-3 fs-6 d-inline-flex align-items-center gap-1">
                    <i class="fa-solid fa-plus"></i>
                    <span><?php echo ($lang == 'en') ? 'Add Item' : 'إضافة عرض'; ?></span>
                </a>

                <a href="<?php echo htmlspecialchars($lang_switch_url); ?>" class="bb-lang-btn">
                    <i class="fa-solid fa-globe"></i>
                    <span><?php echo ($lang == 'ar') ? 'English' : 'العربية'; ?></span>
                </a>

                <a href="logout.php" class="bb-logout-btn" title="<?php echo ($lang == 'en') ? 'Logout' : 'تسجيل الخروج'; ?>">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 1050px;">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-white mb-2">
                <i class="fa-solid fa-repeat text-info me-2"></i>
                <?php echo ($lang == 'en') ? 'Available Exchange Categories' : 'أقسام الاستبدال المتاحة'; ?>
            </h2>
            <p class="text-secondary">
                <?php echo ($lang == 'en') ? 'Choose the required category to browse items available for exchange.' : 'اختر القسم المطلوب لتصفح الأغراض المتاحة للاستبدال.'; ?>
            </p>
        </div>

        <div class="row g-4">
            <?php foreach ($categories as $cat):
                $cat_label = ($lang == 'en') ? $cat['en'] : $cat['ar'];
                $target_url = "category-items.php?type=" . urlencode('استبدال') . "&cat=" . urlencode($cat['ar']);
            ?>
                <div class="col-md-4">
                    <a href="<?php echo htmlspecialchars($target_url); ?>" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-5 text-center">
                        <div class="fs-1 mb-3 <?php echo $cat['color']; ?>">
                            <i class="fa-solid <?php echo $cat['icon']; ?>"></i>
                        </div>
                        <h5 class="fw-bold text-white mb-0"><?php echo htmlspecialchars($cat_label); ?></h5>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</body>
</html>