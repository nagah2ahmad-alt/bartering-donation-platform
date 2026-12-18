<?php
// إظهار الأخطاء لاكتشاف أي مشكلة برمجية فوراً //
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'lang.php';
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($lang == 'en') ? 'Indoor Donation — Barter & Donate' : 'التبرع من داخل المنزل — تبادل وتبّرع'; ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg sticky-top custom-navbar">
        <div class="container">
            <div class="d-flex align-items-center gap-2">
                <a href="donate-items.php" class="btn-apple-ghost">
                    <i class="fa-solid <?php echo ($lang == 'en') ? 'fa-arrow-left' : 'fa-arrow-right'; ?> me-1"></i> <?php echo ($lang == 'en') ? 'Back' : 'رجوع'; ?>
                </a>
                <a href="dashboard.php" class="btn-apple-ghost">
                    <i class="fa-solid fa-house me-1"></i> <?php echo ($lang == 'en') ? 'Dashboard' : 'الرئيسية'; ?>
                </a>
                <?php if ($lang == 'ar'): ?>
                    <a href="?lang=en" class="btn btn-sm btn-outline-light px-2 py-1" style="font-size: 0.85rem;">English</a>
                <?php else: ?>
                    <a href="?lang=ar" class="btn btn-sm btn-outline-light px-2 py-1" style="font-size: 0.85rem;">العربية</a>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a class="navbar-brand text-white text-decoration-none fw-bold fs-4 d-flex align-items-center gap-2 m-0" href="dashboard.php">
                    <span><?php echo ($lang == 'en') ? 'Barter & Donate' : 'تبادل وتبّرع'; ?></span>
                    <span style="color: var(--color-vital-green);">■</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 1000px;">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-white mb-2" style="color: var(--color-vital-green) !important;">
                <i class="fa-solid fa-house-chimney me-2"></i>
                <?php echo ($lang == 'en') ? 'Indoor Donation Categories' : 'أقسام التبرع من داخل المنزل'; ?>
            </h2>
            <p class="text-secondary">
                <?php echo ($lang == 'en') ? 'Choose the appropriate category to browse items available for free donation' : 'اختر القسم المناسب لتصفح الأغراض المتاحة للتبرع المجاني'; ?>
            </p>
        </div>

        <div class="row g-4">
            <?php
            $indoor_categories = [
                ['name_ar' => 'ملابس', 'name_en' => 'Clothing', 'icon' => 'fa-shirt', 'color' => '#3ad389', 'sub' => true],
                ['name_ar' => 'أحذية', 'name_en' => 'Shoes', 'icon' => 'fa-shoe-prints', 'color' => '#0dcaf0', 'sub' => true],
                ['name_ar' => 'شنط', 'name_en' => 'Bags', 'icon' => 'fa-bag-shopping', 'color' => '#3b9eff', 'sub' => true],
                ['name_ar' => 'أدوات منزلية', 'name_en' => 'Household Items', 'icon' => 'fa-house-chimney', 'color' => '#ff3037', 'sub' => false],
                ['name_ar' => 'أجهزة كهربائية', 'name_en' => 'Electrical Appliances', 'icon' => 'fa-blender', 'color' => '#ffc107', 'sub' => false],
                ['name_ar' => 'أثاث', 'name_en' => 'Furniture', 'icon' => 'fa-couch', 'color' => '#9281f7', 'sub' => false]
            ];

            foreach ($indoor_categories as $cat) {
                $display_name = ($lang == 'en') ? $cat['name_en'] : $cat['name_ar'];
                $cat_param = urlencode($cat['name_ar']);
                if ($cat['sub']) {
                    $link = "sub-categories.php?type=" . urlencode('تبرع مجاني') . "&cat=" . $cat_param;
                } else {
                    $link = "category-items.php?type=" . urlencode('تبرع مجاني') . "&cat=" . $cat_param;
                }
            ?>
                <div class="col-md-4">
                    <a href="<?php echo $link; ?>" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                        <div class="fs-1 mb-3" style="color: <?php echo $cat['color']; ?>;">
                            <i class="fa-solid <?php echo $cat['icon']; ?>"></i>
                        </div>
                        <h5 class="fw-bold text-white mb-0"><?php echo $display_name; ?></h5>
                    </a>
                </div>
            <?php } ?>
        </div>
    </div>

</body>
</html>