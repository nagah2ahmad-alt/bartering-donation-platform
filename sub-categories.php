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

$type = isset($_GET['type']) ? $_GET['type'] : 'استبدال';
$category = isset($_GET['cat']) ? $_GET['cat'] : 'ملابس';

// ترجمة اسم الفئة الرئيسية للعرض إذا كانت اللغة إنجليزية
$cat_translations = [
    'ملابس' => 'Clothing',
    'شنط' => 'Bags',
    'أحذية' => 'Shoes',
    'لابتوب' => 'Laptops',
    'أجهزة محمول' => 'Mobile Phones',
    'أدوات منزلية' => 'Household Items',
    'أجهزة كهربائية' => 'Electrical Appliances',
    'أشياء أخرى' => 'Other Items'
];

$display_category = ($lang == 'en' && isset($cat_translations[$category])) 
    ? $cat_translations[$category] 
    : $category;

$icon = 'fa-shirt';
if ($category == 'شنط') $icon = 'fa-bag-shopping';
if ($category == 'أحذية') $icon = 'fa-shoe-prints';
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php 
        echo ($lang == 'en') 
            ? 'Subcategory — ' . htmlspecialchars($display_category) . ' — Barter & Donate' 
            : 'تفريعة ' . htmlspecialchars($display_category) . ' — تبادل وتبّرع'; 
        ?>
    </title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg sticky-top custom-navbar">
        <div class="container">
            <div class="d-flex align-items-center gap-2">
                <a href="dashboard.php" class="btn-apple-ghost">
                    <i class="fa-solid fa-house me-1"></i> <?php echo ($lang == 'en') ? 'Dashboard' : 'الرئيسية'; ?>
                </a>
                <a href="javascript:history.back();" class="btn-apple-ghost">
                    <i class="fa-solid <?php echo ($lang == 'en') ? 'fa-arrow-left' : 'fa-arrow-right'; ?> me-1"></i> <?php echo ($lang == 'en') ? 'Back' : 'رجوع'; ?>
                </a>
                <?php if ($lang == 'ar'): ?>
                    <a href="?type=<?php echo urlencode($type); ?>&cat=<?php echo urlencode($category); ?>&lang=en" class="btn btn-sm btn-outline-light px-2 py-1" style="font-size: 0.85rem;">English</a>
                <?php else: ?>
                    <a href="?type=<?php echo urlencode($type); ?>&cat=<?php echo urlencode($category); ?>&lang=ar" class="btn btn-sm btn-outline-light px-2 py-1" style="font-size: 0.85rem;">العربية</a>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a class="navbar-brand text-white text-decoration-none fw-bold fs-4 d-flex align-items-center gap-2 m-0" href="dashboard.php">
                    <span><?php echo ($lang == 'en') ? 'Barter & Donate' : 'تبادل وتبّرع'; ?></span>
                    <span style="color: var(--color-apple-blue);">■</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 900px;">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-white mb-2">
                <i class="fa-solid <?php echo $icon; ?> text-info me-2"></i>
                <?php 
                echo ($lang == 'en') 
                    ? 'Browsing Category: ' . htmlspecialchars($display_category) 
                    : 'تصفح قسم: ' . htmlspecialchars($display_category); 
                ?>
            </h2>
            <p class="text-secondary">
                <?php 
                echo ($lang == 'en') 
                    ? 'Choose the target category (Men, Women, Kids) to display matching items' 
                    : 'اختر الفئة المستهدفة (رجالي، حريمي، أطفال) لعرض المعروضات المناسبة'; 
                ?>
            </p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- رجالي / Men -->
            <div class="col-md-4">
                <a href="category-items.php?type=<?php echo urlencode($type); ?>&cat=<?php echo urlencode($category); ?>&sub=<?php echo urlencode('رجالي'); ?>" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3 text-info">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <h4 class="fw-bold text-white mb-0"><?php echo ($lang == 'en') ? 'Men' : 'رجالي'; ?></h4>
                </a>
            </div>

            <!-- حريمي / Women -->
            <div class="col-md-4">
                <a href="category-items.php?type=<?php echo urlencode($type); ?>&cat=<?php echo urlencode($category); ?>&sub=<?php echo urlencode('حريمي'); ?>" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3" style="color: #ff3366;">
                        <i class="fa-solid fa-person-dress"></i>
                    </div>
                    <h4 class="fw-bold text-white mb-0"><?php echo ($lang == 'en') ? 'Women' : 'حريمي'; ?></h4>
                </a>
            </div>

            <!-- أطفال / Kids -->
            <div class="col-md-4">
                <a href="category-items.php?type=<?php echo urlencode($type); ?>&cat=<?php echo urlencode($category); ?>&sub=<?php echo urlencode('أطفال'); ?>" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3" style="color: var(--color-vital-green);">
                        <i class="fa-solid fa-child"></i>
                    </div>
                    <h4 class="fw-bold text-white mb-0"><?php echo ($lang == 'en') ? 'Kids' : 'أطفال'; ?></h4>
                </a>
            </div>
        </div>
    </div>

</body>
</html>