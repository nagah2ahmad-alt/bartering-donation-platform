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

// جلب الأقسام المخصصة للتبرع المجاني المضافة من لوحة الإدارة
$admin_donate_cats = [];
$check_cats = $conn->query("SHOW TABLES LIKE 'categories'");
if ($check_cats && $check_cats->num_rows > 0) {
    $cat_q = $conn->query("SELECT name_ar, name_en FROM categories WHERE type IN ('تبرع مجاني', 'الكل') ORDER BY id DESC");
    if ($cat_q && $cat_q->num_rows > 0) {
        while ($c_row = $cat_q->fetch_assoc()) {
            $admin_donate_cats[] = $c_row;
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
    <title><?php echo ($lang == 'en') ? 'Free Donation — Bizz&Buy' : 'التبرع المجاني — Bizz&Buy'; ?></title>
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
                    <span style="color: var(--color-vital-green);">■</span>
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

    <div class="container my-5" style="max-width: 1000px;">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-white mb-2">
                <i class="fa-solid fa-hand-holding-heart text-success me-2"></i>
                <?php echo ($lang == 'en') ? 'Free Donation' : 'التبرع المجاني'; ?>
            </h2>
            <p class="text-secondary">
                <?php echo ($lang == 'en') ? 'Choose the donation method that suits you to browse items or share your own' : 'اختر طريقة التبرع المناسبة لك لتصفح المعروضات أو مشاركتها'; ?>
            </p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- التبرع من داخل المنزل / Indoor Donation -->
            <div class="col-md-5">
                <a href="donate-indoor.php" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3" style="color: var(--color-vital-green);">
                        <i class="fa-solid fa-house-chimney"></i>
                    </div>
                    <h4 class="fw-bold text-white mb-2">
                        <?php echo ($lang == 'en') ? 'Indoor Donation' : 'التبرع من داخل المنزل'; ?>
                    </h4>
                    <p class="text-secondary small mb-0">
                        <?php echo ($lang == 'en') ? 'Clothing, shoes, bags, household items, appliances, and furniture' : 'ملابس، أحذية، شنط، أدوات منزلية، أجهزة وأثاث'; ?>
                    </p>
                </a>
            </div>

            <!-- التبرع من خارج المنزل / Outdoor Donation -->
            <div class="col-md-5">
                <a href="donate-outdoor.php" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3" style="color: #3b9eff;">
                        <i class="fa-solid fa-tree"></i>
                    </div>
                    <h4 class="fw-bold text-white mb-2">
                        <?php echo ($lang == 'en') ? 'Outdoor Donation' : 'التبرع من خارج المنزل'; ?>
                    </h4>
                    <p class="text-secondary small mb-0">
                        <?php echo ($lang == 'en') ? 'Garden supplies, equipment, bicycles, and outdoor furniture' : 'مستلزمات حديقة، معدات، دراجات، وأثاث خارجي'; ?>
                    </p>
                </a>
            </div>
        </div>

        <?php if (!empty($admin_donate_cats)): ?>
            <div class="mt-5">
                <h5 class="fw-bold text-white text-center mb-4">
                    <?php echo ($lang == 'en') ? 'Additional Donation Categories' : 'أقسام تبرع إضافية'; ?>
                </h5>
                <div class="row g-4 justify-content-center">
                    <?php foreach ($admin_donate_cats as $cat):
                        $label = ($lang == 'en' && !empty($cat['name_en'])) ? $cat['name_en'] : $cat['name_ar'];
                        $target_url = "category-items.php?type=" . urlencode('تبرع مجاني') . "&cat=" . urlencode($cat['name_ar']);
                    ?>
                        <div class="col-md-4">
                            <a href="<?php echo htmlspecialchars($target_url); ?>" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                                <div class="fs-2 mb-2 text-success">
                                    <i class="fa-solid fa-layer-group"></i>
                                </div>
                                <h5 class="fw-bold text-white mb-0"><?php echo htmlspecialchars($label); ?></h5>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>