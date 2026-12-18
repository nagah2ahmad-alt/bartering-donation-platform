<?php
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

$user_id = intval($_SESSION['user_id']);
$success_msg = '';
$error_msg = '';

// جلب بيانات المستخدم الحالية بأمان
$user = [
    'fullname' => isset($_SESSION['user_fullname']) ? $_SESSION['user_fullname'] : '',
    'phone' => '',
    'email' => ''
];

$user_result = $conn->query("SELECT * FROM users WHERE id = $user_id");
if ($user_result && $user_result->num_rows > 0) {
    $fetched_user = $user_result->fetch_assoc();
    $user = array_merge($user, $fetched_user);
}

// معالجة تحديث البيانات الشخصية
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = $conn->real_escape_string($_POST['fullname']);
    $phone = $conn->real_escape_string($_POST['phone']);

    $update_sql = "UPDATE users SET fullname = '$fullname', phone = '$phone' WHERE id = $user_id";
    if ($conn->query($update_sql) === TRUE) {
        $success_msg = ($lang == 'en') ? "Account details updated successfully!" : "تم تحديث بيانات الحساب بنجاح!";
        $_SESSION['user_fullname'] = $fullname;
        $user['fullname'] = $fullname;
        $user['phone'] = $phone;
    } else {
        $error_msg = ($lang == 'en') ? "Error while updating: " . $conn->error : "حدث خطأ أثناء التحديث: " . $conn->error;
    }
}

// معالجة تبديل حالة الغرض (متاح / محجوز) إذا تم طلب ذلك
if (isset($_GET['toggle_status']) && isset($_GET['item_id'])) {
    $item_id = intval($_GET['item_id']);
    $check_item = $conn->query("SELECT * FROM items WHERE id = $item_id AND user_id = $user_id");
    if ($check_item && $check_item->num_rows > 0) {
        $row_it = $check_item->fetch_assoc();
        $current_status = (isset($row_it['status']) && !empty($row_it['status'])) ? $row_it['status'] : 'متاح';
        $new_status = ($current_status == 'متاح') ? 'محجوز' : 'متاح';
        
        $conn->query("UPDATE items SET status = '$new_status' WHERE id = $item_id AND user_id = $user_id");
        header("Location: profile.php");
        exit();
    }
}

// مصفوفات الترجمة للعرض في الجدول عند اختيار الإنجليزية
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

// جلب الأغراض الخاصة بالمستخدم
$items_result = $conn->query("SELECT * FROM items WHERE user_id = $user_id ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($lang == 'en') ? 'Profile & Item Management — Barter & Donate' : 'الحساب الشخصي وإدارة الأغراض — تبادل وتبّرع'; ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .profile-img-thumb {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 10px;
        }
    </style>
</head>
<body>

    <!-- شريط التنقل العلوي -->
    <nav class="navbar navbar-expand-lg sticky-top custom-navbar">
      <div class="container">
        <div class="d-flex align-items-center gap-2">
            <a href="dashboard.php" class="btn-apple-ghost">
                <i class="fa-solid fa-house me-1"></i> <?php echo ($lang == 'en') ? 'Dashboard' : 'الرئيسية'; ?>
            </a>
            <a href="add-item.php" class="btn-apple-primary py-1 px-3 fs-6">
                <i class="fa-solid fa-plus me-1"></i> <?php echo ($lang == 'en') ? 'Add New Item' : 'إضافة غرض جديد'; ?>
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
              <span style="color: var(--color-apple-blue);">■</span>
            </a>
        </div>
      </div>
    </nav>

    <div class="container my-5" style="max-width: 950px;">
        
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success bg-dark text-success border-success text-center mb-4 rounded-4">
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger bg-dark text-danger border-danger text-center mb-4 rounded-4">
                <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <!-- قسم تعديل البيانات -->
        <div class="apple-card p-4 p-md-5 mb-5">
            <div class="text-center mb-4">
                <div class="fs-1 text-info mb-2"><i class="fa-solid fa-user-gear"></i></div>
                <h3 class="fw-bold text-white mb-1"><?php echo ($lang == 'en') ? 'Account Settings' : 'إعدادات الحساب الشخصي'; ?></h3>
                <p class="text-secondary small"><?php echo ($lang == 'en') ? 'Edit your contact details and display name' : 'تعديل معلومات التواصل والاسم الخاص بك'; ?></p>
            </div>

            <form action="profile.php" method="POST">
                <div class="mb-3">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Full Name' : 'الاسم بالكامل'; ?></label>
                    <input type="text" name="fullname" class="form-control bg-dark text-white border-secondary py-2" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Phone Number (WhatsApp)' : 'رقم الهاتف (الواتساب)'; ?></label>
                    <input type="text" name="phone" class="form-control bg-dark text-white border-secondary py-2" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Email Address (Cannot be modified)' : 'البريد الإلكتروني (غير قابل للتعديل)'; ?></label>
                    <input type="email" class="form-control bg-dark text-secondary border-secondary py-2" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                </div>

                <div class="d-grid">
                    <button type="submit" name="update_profile" class="btn-apple-primary py-2 fw-bold">
                        <i class="fa-solid fa-floppy-disk me-2"></i> <?php echo ($lang == 'en') ? 'Save Changes' : 'حفظ التغييرات'; ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- قسم إدارة الأغراض المعروضة -->
        <div class="apple-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h3 class="fw-bold text-white mb-1">
                        <i class="fa-solid fa-box-archive text-info me-2"></i> <?php echo ($lang == 'en') ? 'My Listed Items' : 'أغراضي المعروضة'; ?>
                    </h3>
                    <p class="text-secondary small mb-0"><?php echo ($lang == 'en') ? 'Manage your items and change their status (Available / Reserved)' : 'إدارة الأغراض وتغيير حالتها (متاح / محجوز)'; ?></p>
                </div>
                <a href="add-item.php" class="btn-apple-ghost text-info border border-info border-opacity-25">
                    <i class="fa-solid fa-plus me-1"></i> <?php echo ($lang == 'en') ? 'New Item' : 'غرض جديد'; ?>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0" style="background: transparent;">
                    <thead>
                        <tr class="text-secondary border-bottom border-secondary">
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Image' : 'الصورة'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Title' : 'العنوان'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Category' : 'القسم'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Type' : 'النوع'; ?></th>
                            <th scope="col" class="py-3"><?php echo ($lang == 'en') ? 'Status' : 'الحالة'; ?></th>
                            <th scope="col" class="py-3 text-center"><?php echo ($lang == 'en') ? 'Actions' : 'الإجراءات'; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($items_result && $items_result->num_rows > 0) {
                            while ($item = $items_result->fetch_assoc()) {
                                $item_status = (isset($item['status']) && !empty($item['status'])) ? $item['status'] : 'متاح';
                                $status_badge_color = ($item_status == 'متاح') ? 'success' : 'warning';
                                
                                $item_cat = isset($item['category']) ? $item['category'] : '';
                                $item_type = isset($item['type']) ? $item['type'] : '';
                                $item_title = isset($item['title']) ? $item['title'] : '';
                                $item_image = isset($item['image']) ? $item['image'] : '';

                                $display_cat = ($lang == 'en' && isset($cat_translations[$item_cat])) ? $cat_translations[$item_cat] : $item_cat;
                                $display_type = ($lang == 'en' && isset($type_translations[$item_type])) ? $type_translations[$item_type] : $item_type;
                                $display_status = ($lang == 'en' && isset($status_translations[$item_status])) ? $status_translations[$item_status] : $item_status;
                                $confirm_msg = ($lang == 'en') ? 'Are you sure you want to delete this item?' : 'هل أنت متأكد من حذف هذا الغرض؟';
                        ?>
                                <tr class="border-bottom border-secondary border-opacity-25">
                                    <td class="py-3">
                                        <?php if (!empty($item_image)): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($item_image); ?>" class="profile-img-thumb" alt="Item">
                                        <?php else: ?>
                                            <div class="bg-secondary bg-opacity-25 profile-img-thumb d-flex align-items-center justify-content-center text-secondary">
                                                <i class="fa-solid fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 fw-bold text-white">
                                        <?php echo htmlspecialchars($item_title); ?>
                                    </td>
                                    <td class="py-3 text-secondary">
                                        <?php echo htmlspecialchars($display_cat); ?>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
                                            <?php echo htmlspecialchars($display_type); ?>
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        <a href="profile.php?toggle_status=1&item_id=<?php echo $item['id']; ?>" class="badge bg-<?php echo $status_badge_color; ?> bg-opacity-25 text-<?php echo $status_badge_color; ?> border border-<?php echo $status_badge_color; ?> text-decoration-none px-2 py-1" title="<?php echo ($lang == 'en') ? 'Click to toggle status' : 'اضغط لتغيير الحالة'; ?>">
                                            <i class="fa-solid fa-circle-dot me-1"></i> <?php echo htmlspecialchars($display_status); ?>
                                        </a>
                                    </td>
                                    <td class="py-3 text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="item-details.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-light" title="<?php echo ($lang == 'en') ? 'View Details' : 'عرض التفاصيل'; ?>">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <a href="delete-item.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger" title="<?php echo ($lang == 'en') ? 'Delete' : 'حذف'; ?>" onclick="return confirm('<?php echo $confirm_msg; ?>');">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                        <?php
                            }
                        } else {
                            $no_items_msg = ($lang == 'en') ? 'You have not listed any items yet.' : 'لم تقم بعرض أي أغراض حتى الآن.';
                            echo '<tr><td colspan="6" class="text-center py-4 text-secondary">' . $no_items_msg . '</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>