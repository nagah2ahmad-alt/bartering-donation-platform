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

$type = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : 'استبدال';
$category = isset($_GET['cat']) ? $conn->real_escape_string($_GET['cat']) : '';
$sub = isset($_GET['sub']) ? $conn->real_escape_string($_GET['sub']) : '';

// التحقق من وجود الأعمدة الاختيارية بأمان
$has_featured = false;
$c_feat = $conn->query("SHOW COLUMNS FROM items LIKE 'is_featured'");
if ($c_feat && $c_feat->num_rows > 0) {
    $has_featured = true;
}

$has_status = false;
$c_st = $conn->query("SHOW COLUMNS FROM items LIKE 'status'");
if ($c_st && $c_st->num_rows > 0) {
    $has_status = true;
}

$has_approval = false;
$c_app = $conn->query("SHOW COLUMNS FROM items LIKE 'approval_status'");
if ($c_app && $c_app->num_rows > 0) {
    $has_approval = true;
}

// مصفوفات ترجمة الفئات والأقسام والأنواع للعرض عند اختيار الإنجليزية
$cat_translations = [
    'لابتوب' => 'Laptops',
    'ملابس' => 'Clothing',
    'أجهزة محمول' => 'Mobile Phones',
    'شنط' => 'Bags',
    'أحذية' => 'Shoes',
    'أدوات منزلية' => 'Household Items',
    'أجهزة كهربائية' => 'Electrical Appliances',
    'أشياء أخرى' => 'Other Items',
    'أثاث' => 'Furniture',
    'أشجار ونباتات' => 'Trees & Plants',
    'معدات وأدوات حديقة' => 'Garden Tools & Equipment',
    'أغراض ومستلزمات خارجية' => 'Outdoor Gear & Supplies',
    'أخرى' => 'Other'
];

$sub_translations = [
    'رجالي' => 'Men',
    'حريمي' => 'Women',
    'أطفال' => 'Kids',
    'عام' => 'General'
];

$type_translations = [
    'استبدال' => 'Exchange',
    'تبرع مجاني' => 'Free Donation'
];

$display_cat = ($lang == 'en' && isset($cat_translations[$category])) ? $cat_translations[$category] : $category;
$display_sub = (!empty($sub) && isset($sub_translations[$sub])) ? (($lang == 'en') ? $sub_translations[$sub] : $sub) : $sub;
$display_type = ($lang == 'en' && isset($type_translations[$type])) ? $type_translations[$type] : $type;

$extra_where = "";
if ($has_status) {
    $extra_where .= " AND (items.status IS NULL OR items.status != 'قيد المراجعة')";
}
if ($has_approval) {
    $extra_where .= " AND (items.approval_status IS NULL OR items.approval_status != 'pending')";
}

$order_by = $has_featured ? "ORDER BY COALESCE(items.is_featured, 0) DESC, items.id DESC" : "ORDER BY items.id DESC";

if ($sub != '') {
    $sql = "SELECT items.*, users.fullname FROM items 
            JOIN users ON items.user_id = users.id 
            WHERE items.type = '$type' 
              AND (items.category = '$category' OR items.sub_category = '$category' OR items.sub_category LIKE '%$category%') 
              AND items.sub_category = '$sub'
              $extra_where
            $order_by";
} else {
    $sql = "SELECT items.*, users.fullname FROM items 
            JOIN users ON items.user_id = users.id 
            WHERE items.type = '$type' 
              AND (
                  items.category = '$category' 
                  OR items.sub_category = '$category' 
                  OR items.sub_category LIKE '%$category%'
                  OR ('$category' = 'لابتوب' AND items.sub_category LIKE '%لابتوب%')
              )
              $extra_where
            $order_by";
}

$result = $conn->query($sql);

// بناء رابط تبديل اللغة مع الحفاظ على جميع باراميترات الصفحة الحالية
$query_params = $_GET;
$query_params['lang'] = ($lang == 'ar') ? 'en' : 'ar';
$lang_switch_url = '?' . http_build_query($query_params);
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php 
        echo ($lang == 'en') 
            ? htmlspecialchars($display_cat) . ' — Bizz&Buy' 
            : htmlspecialchars($display_cat) . ' — Bizz&Buy'; 
        ?>
    </title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .item-img {
            height: 220px;
            object-fit: cover;
            border-bottom: 1px solid #222222;
        }
        .featured-card {
            border: 1px solid rgba(250, 204, 21, 0.45) !important;
        }
    </style>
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
                <a href="<?php echo htmlspecialchars($lang_switch_url); ?>" class="btn btn-sm btn-outline-light px-2 py-1" style="font-size: 0.85rem;">
                    <?php echo ($lang == 'ar') ? 'English' : 'العربية'; ?>
                </a>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a class="navbar-brand text-white text-decoration-none fw-bold fs-4 d-flex align-items-center gap-2 m-0" href="dashboard.php">
                    <span>Bizz&amp;Buy</span>
                    <span style="color: var(--color-apple-blue);">■</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 1100px;">
        
        <div class="apple-card mb-4 p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="fw-bold text-white mb-1">
                    <i class="fa-solid fa-layer-group text-info me-2"></i>
                    <?php 
                    echo ($lang == 'en') 
                        ? 'Items in: ' . htmlspecialchars($display_cat) 
                        : 'معروضات قسم: ' . htmlspecialchars($display_cat); 
                    ?>
                    <?php if (!empty($sub)) echo ' (' . htmlspecialchars($display_sub) . ')'; ?>
                </h2>
                <p class="text-secondary small mb-0">
                    <?php 
                    echo ($lang == 'en') 
                        ? 'All available items under this category for the best exchanges or donations' 
                        : 'جميع الأغراض المتاحة ضمن هذا التصنيف للحصول على أفضل التبادلات أو التبرعات'; 
                    ?>
                </p>
            </div>
            <div>
                <span class="badge px-3 py-2 fs-6 rounded-pill" style="background: rgba(0,113,227,0.1); color: var(--color-apple-blue);">
                    <?php echo ($lang == 'en') ? 'Offer Type: ' : 'نوع العرض: '; ?>
                    <?php echo htmlspecialchars($display_type); ?>
                </span>
            </div>
        </div>

        <div class="row g-4">
            <?php
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $is_featured = intval($row['is_featured'] ?? 0) === 1;
                    $row_cat = ($lang == 'en' && isset($cat_translations[$row['category']])) ? $cat_translations[$row['category']] : $row['category'];
                    $row_sub = (!empty($row['sub_category']) && $row['sub_category'] != 'عام') 
                        ? (($lang == 'en' && isset($sub_translations[$row['sub_category']])) ? $sub_translations[$row['sub_category']] : $row['sub_category']) 
                        : '';
                    $loc_display = !empty($row['city']) ? $row['city'] : ($row['location'] ?? '');
            ?>
                <div class="col-md-4">
                    <div class="apple-card h-100 p-0 overflow-hidden d-flex flex-column <?php echo $is_featured ? 'featured-card' : ''; ?>">
                        <?php if (!empty($row['image'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" class="item-img w-100" alt="Item">
                        <?php else: ?>
                            <div class="bg-dark text-secondary d-flex align-items-center justify-content-center item-img">
                                <i class="fa-solid fa-image fs-1 opacity-50"></i>
                            </div>
                        <?php endif; ?>

                        <div class="card-body p-4 flex-grow-1">
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                <?php if ($is_featured): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="fa-solid fa-star me-1"></i>
                                        <?php echo ($lang == 'en') ? 'Featured' : 'مميز'; ?>
                                    </span>
                                <?php endif; ?>
                                <span class="badge" style="background: rgba(0,113,227,0.1); color: var(--color-apple-blue);">
                                    <?php echo htmlspecialchars($row_cat); ?>
                                    <?php if (!empty($row_sub)) echo ' / ' . htmlspecialchars($row_sub); ?>
                                </span>
                            </div>
                            <h5 class="card-title fw-bold text-white mb-2"><?php echo htmlspecialchars($row['title']); ?></h5>
                            <p class="card-text text-secondary text-truncate small"><?php echo htmlspecialchars($row['description']); ?></p>
                        </div>

                        <div class="card-footer bg-transparent border-0 d-flex justify-content-between align-items-center p-4">
                            <small class="text-secondary">
                                <i class="fa-solid fa-location-dot text-danger me-1"></i><?php echo htmlspecialchars($loc_display); ?>
                                <br>
                                <span class="text-white fw-medium">
                                    <i class="fa-solid fa-user text-info me-1"></i><?php echo htmlspecialchars($row['fullname']); ?>
                                </span>
                            </small>
                            <a href="item-details.php?id=<?php echo $row['id']; ?>" class="btn-apple-primary py-2 px-3 fs-6">
                                <?php echo ($lang == 'en') ? 'Details' : 'التفاصيل'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php
                }
            } else {
                $empty_msg = ($lang == 'en') 
                    ? 'No items currently available in this category.' 
                    : 'لا توجد أغراض متاحة حالياً في هذا القسم.';
                echo '<div class="col-12 text-center py-5"><div class="apple-card py-5"><p class="text-secondary fs-5 mb-0">' . $empty_msg . '</p></div></div>';
            }
            ?>
        </div>

    </div>

</body>
</html>