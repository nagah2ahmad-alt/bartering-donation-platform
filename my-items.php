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

// جلب اسم صاحب الحساب من الجلسة أو من قاعدة البيانات مباشرة
$user_name = '';
if (!empty($_SESSION['user_fullname'])) {
    $user_name = $_SESSION['user_fullname'];
} else {
    $u_q = $conn->query("SELECT fullname FROM users WHERE id = '$user_id' LIMIT 1");
    if ($u_q && $u_q->num_rows > 0) {
        $u_row = $u_q->fetch_assoc();
        $user_name = $u_row['fullname'];
        $_SESSION['user_fullname'] = $user_name;
    }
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

// معالجة تبديل حالة الغرض (متاح / محجوز)
if (isset($_GET['toggle_status']) && isset($_GET['item_id'])) {
    $item_id = intval($_GET['item_id']);
    $check_item = $conn->query("SELECT status FROM items WHERE id = $item_id AND user_id = $user_id");
    if ($check_item && $check_item->num_rows > 0) {
        $row_it = $check_item->fetch_assoc();
        $current_status = (!empty($row_it['status'])) ? $row_it['status'] : 'متاح';
        $new_status = ($current_status == 'متاح') ? 'محجوز' : 'متاح';
        $conn->query("UPDATE items SET status = '$new_status' WHERE id = $item_id AND user_id = $user_id");
        header("Location: my-items.php");
        exit();
    }
}

// تجميع ملخص طلبات التبرع المجاني لأغراض المستخدم إن وُجد الجدول
$donation_stats_by_item = [];
$has_donation_table_q = $conn->query("SHOW TABLES LIKE 'donation_requests'");
if ($has_donation_table_q && $has_donation_table_q->num_rows > 0) {
    $dr_stats_q = $conn->query("SELECT dr.item_id, dr.status, COUNT(*) AS cnt 
                                 FROM donation_requests dr 
                                 INNER JOIN items i ON dr.item_id = i.id 
                                 WHERE i.user_id = '$user_id' 
                                 GROUP BY dr.item_id, dr.status");
    if ($dr_stats_q && $dr_stats_q->num_rows > 0) {
        while ($drs = $dr_stats_q->fetch_assoc()) {
            $iid = intval($drs['item_id']);
            $st = $drs['status'] ?? 'pending';
            $cnt = intval($drs['cnt']);
            if (!isset($donation_stats_by_item[$iid])) {
                $donation_stats_by_item[$iid] = ['approved' => 0, 'pending' => 0, 'rejected' => 0];
            }
            if (isset($donation_stats_by_item[$iid][$st])) {
                $donation_stats_by_item[$iid][$st] += $cnt;
            }
        }
    }
}

// مصفوفات الترجمة للعرض عند اختيار الإنجليزية
$cat_translations = [
    'إلكترونيات' => 'Electronics',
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

$type_translations = [
    'استبدال' => 'Exchange',
    'تبرع مجاني' => 'Free Donation'
];

$status_translations = [
    'متاح' => 'Available',
    'محجوز' => 'Reserved'
];

$items_result = $conn->query("SELECT * FROM items WHERE user_id = $user_id ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($lang == 'en') ? 'My Items — Bizz&Buy' : 'أغراضي المعروضة — Bizz&Buy'; ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .my-item-thumb {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 12px;
        }
    </style>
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

                <?php if ($lang == 'ar'): ?>
                    <a href="?lang=en" class="bb-lang-btn">
                        <i class="fa-solid fa-globe"></i>
                        <span>English</span>
                    </a>
                <?php else: ?>
                    <a href="?lang=ar" class="bb-lang-btn">
                        <i class="fa-solid fa-globe"></i>
                        <span>العربية</span>
                    </a>
                <?php endif; ?>

                <a href="logout.php" class="bb-logout-btn" title="<?php echo ($lang == 'en') ? 'Logout' : 'تسجيل الخروج'; ?>">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 1050px;">
        <div class="apple-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h3 class="fw-bold text-white mb-1">
                        <i class="fa-solid fa-box-archive text-info me-2"></i>
                        <?php echo ($lang == 'en') ? 'My Listed Items' : 'أغراضي المعروضة'; ?>
                    </h3>
                    <p class="text-secondary small mb-0">
                        <?php echo ($lang == 'en') ? 'Manage all your listed items, check reservation or donation status, toggle availability, or delete listings' : 'إدارة جميع الأغراض المعروضة، متابعة حالة الحجز أو التبرع، تغيير الإتاحة، أو الحذف'; ?>
                    </p>
                </div>
                <a href="add-item.php" class="btn-apple-primary py-2 px-4">
                    <i class="fa-solid fa-plus me-1"></i>
                    <?php echo ($lang == 'en') ? 'Add New Item' : 'إضافة غرض جديد'; ?>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0" style="background: transparent;">
                    <thead>
                        <tr class="text-secondary border-bottom border-secondary border-opacity-50">
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Image' : 'الصورة'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Title' : 'العنوان'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Category' : 'القسم'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Type & Donation' : 'النوع والتبرع'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Status' : 'الحالة'; ?></th>
                            <th scope="col" class="py-3 text-center"><?php echo ($lang == 'en') ? 'Actions' : 'الإجراءات'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($items_result && $items_result->num_rows > 0) {
                            while ($item = $items_result->fetch_assoc()) {
                                $iid = intval($item['id']);
                                $item_status = (!empty($item['status'])) ? $item['status'] : 'متاح';
                                $is_reserved = ($item_status === 'محجوز');
                                $status_badge_color = ($item_status == 'متاح') ? 'success' : 'warning';

                                $item_cat = $item['category'] ?? '';
                                $item_type = $item['type'] ?? '';
                                $item_title = $item['title'] ?? '';
                                $item_image = $item['image'] ?? '';
                                $is_free_donation = ($item_type === 'تبرع مجاني');

                                $display_cat = ($lang == 'en' && isset($cat_translations[$item_cat])) ? $cat_translations[$item_cat] : $item_cat;
                                $display_type = ($lang == 'en' && isset($type_translations[$item_type])) ? $type_translations[$item_type] : $item_type;
                                $display_status = ($lang == 'en' && isset($status_translations[$item_status])) ? $status_translations[$item_status] : $item_status;
                                $confirm_msg = ($lang == 'en') ? 'Are you sure you want to delete this item?' : 'هل أنت متأكد من حذف هذا الغرض؟';

                                $d_stat = $donation_stats_by_item[$iid] ?? null;
                        ?>
                                <tr class="border-bottom border-secondary border-opacity-25">
                                    <td class="py-3">
                                        <?php if (!empty($item_image)): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($item_image); ?>" class="my-item-thumb" alt="Item">
                                        <?php else: ?>
                                            <div class="bg-secondary bg-opacity-25 my-item-thumb d-flex align-items-center justify-content-center text-secondary">
                                                <i class="fa-solid fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3">
                                        <a href="item-details.php?id=<?php echo $iid; ?>" class="fw-bold text-white text-decoration-none">
                                            <?php echo htmlspecialchars($item_title); ?>
                                        </a>
                                        <?php if ($is_reserved): ?>
                                            <div class="small text-warning mt-1">
                                                <i class="fa-solid fa-lock me-1"></i>
                                                <?php echo ($lang == 'en') ? 'Currently Reserved' : 'محجوز حالياً'; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 text-secondary">
                                        <?php echo htmlspecialchars($display_cat); ?>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge <?php echo $is_free_donation ? 'bg-warning text-dark' : 'bg-info bg-opacity-10 text-info border border-info border-opacity-25'; ?> px-2 py-1">
                                            <?php if ($is_free_donation): ?><i class="fa-solid fa-hand-holding-heart me-1"></i><?php endif; ?>
                                            <?php echo htmlspecialchars($display_type); ?>
                                        </span>
                                        <?php if ($is_free_donation && $d_stat !== null): ?>
                                            <div class="mt-1 d-flex flex-wrap gap-1" style="font-size: 0.72rem;">
                                                <?php if ($d_stat['approved'] > 0): ?>
                                                    <span class="badge bg-success"><?php echo ($lang == 'en') ? 'Approved:' : 'مقبول:'; ?> <?php echo $d_stat['approved']; ?></span>
                                                <?php endif; ?>
                                                <?php if ($d_stat['pending'] > 0): ?>
                                                    <span class="badge bg-info text-dark"><?php echo ($lang == 'en') ? 'Pending:' : 'معلق:'; ?> <?php echo $d_stat['pending']; ?></span>
                                                <?php endif; ?>
                                                <?php if ($d_stat['rejected'] > 0): ?>
                                                    <span class="badge bg-danger"><?php echo ($lang == 'en') ? 'Rejected:' : 'مرفوض:'; ?> <?php echo $d_stat['rejected']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3">
                                        <a href="my-items.php?toggle_status=1&item_id=<?php echo $iid; ?>" class="badge bg-<?php echo $status_badge_color; ?> bg-opacity-25 text-<?php echo $status_badge_color; ?> border border-<?php echo $status_badge_color; ?> text-decoration-none px-2 py-1" title="<?php echo ($lang == 'en') ? 'Click to toggle status' : 'اضغط لتغيير الحالة'; ?>">
                                            <i class="fa-solid fa-circle-dot me-1"></i>
                                            <?php echo htmlspecialchars($display_status); ?>
                                        </a>
                                    </td>
                                    <td class="py-3 text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="item-details.php?id=<?php echo $iid; ?>" class="btn btn-sm btn-outline-light" title="<?php echo ($lang == 'en') ? 'View Details' : 'عرض التفاصيل'; ?>">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="delete-item.php?id=<?php echo $iid; ?>" class="btn btn-sm btn-outline-danger" title="<?php echo ($lang == 'en') ? 'Delete' : 'حذف'; ?>" onclick="return confirm('<?php echo $confirm_msg; ?>');">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                        <?php
                            }
                        } else {
                            $no_items_msg = ($lang == 'en') ? 'You have not listed any items yet.' : 'لم تقم بعرض أي أغراض حتى الآن.';
                            echo '<tr><td colspan="6" class="text-center py-5 text-secondary">' . $no_items_msg . '</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>