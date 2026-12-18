<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'lang.php';
include 'db.php';

// التحقق من تسجيل الدخول وصلاحية الأدمن
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = intval($_SESSION['user_id']);
$admin_check = $conn->query("SELECT id, fullname, role, status FROM users WHERE id = '$admin_id' LIMIT 1");
if (!$admin_check || $admin_check->num_rows === 0) {
    header("Location: login.php");
    exit();
}

$admin_user = $admin_check->fetch_assoc();
if (($admin_user['role'] ?? 'user') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$admin_name = $admin_user['fullname'];
$feedback = "";

// دالة مساعدة للتحقق من وجود عمود في جدول
function hasColumn($conn, $table, $col) {
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($col);
    $res = $conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
    return ($res && $res->num_rows > 0);
}

// دالة مساعدة للتحقق من وجود جدول
function hasTable($conn, $table) {
    $t = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '$t'");
    return ($res && $res->num_rows > 0);
}

// معالجة إجراءات الأدمن (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 0. مراجعة وموافقة/رفض طلبات التبرع المجاني ومستندات الحالة المادية
    if ($action === 'update_donation_request' && isset($_POST['request_id'], $_POST['donation_status']) && hasTable($conn, 'donation_requests')) {
        $req_id = intval($_POST['request_id']);
        $d_status_raw = $_POST['donation_status'];
        if (in_array($d_status_raw, ['approved', 'rejected', 'pending'], true)) {
            $d_status = $conn->real_escape_string($d_status_raw);

            // جلب بيانات الطلب والغرض قبل التحديث لإرسال إشعار وتحديث حالة الغرض
            $req_info_q = $conn->query("SELECT dr.item_id, dr.requester_id, items.title AS item_title 
                                        FROM donation_requests dr 
                                        LEFT JOIN items ON dr.item_id = items.id 
                                        WHERE dr.id = '$req_id' LIMIT 1");
            $req_info = ($req_info_q && $req_info_q->num_rows > 0) ? $req_info_q->fetch_assoc() : null;

            $conn->query("UPDATE donation_requests SET status = '$d_status', admin_id = '$admin_id', updated_at = NOW() WHERE id = '$req_id'");

            if ($req_info) {
                $req_item_id = intval($req_info['item_id']);
                if ($req_item_id > 0 && hasColumn($conn, 'items', 'status')) {
                    if ($d_status_raw === 'approved') {
                        $conn->query("UPDATE items SET status = 'محجوز' WHERE id = '$req_item_id'");
                    } elseif ($d_status_raw === 'rejected') {
                        $still_app = $conn->query("SELECT id FROM donation_requests WHERE item_id = '$req_item_id' AND status = 'approved' LIMIT 1");
                        if (!$still_app || $still_app->num_rows === 0) {
                            $conn->query("UPDATE items SET status = 'متاح' WHERE id = '$req_item_id'");
                        }
                    }
                }

                if (intval($req_info['requester_id']) > 0 && hasTable($conn, 'messages')) {
                    $target_requester_id = intval($req_info['requester_id']);
                    $req_item_title = $req_info['item_title'] ?? ('غرض #' . $req_item_id);

                    if ($d_status_raw === 'approved') {
                        $notify_msg = "تمت موافقة الإدارة على طلب التبرع والمستند الخاص بالغرض #" . $req_item_id . " (" . $req_item_title . ") وتم حجز الغرض لك. يمكنك الآن الدخول إلى صفحة الغرض وتأكيد استلام التبرع.";
                    } elseif ($d_status_raw === 'rejected') {
                        $notify_msg = "نأسف، تم رفض طلب التبرع الخاص بالغرض #" . $req_item_id . " (" . $req_item_title . ") بعد مراجعة المستند المرفق من قِبل الإدارة.";
                    } else {
                        $notify_msg = "تم إعادة طلب التبرع الخاص بالغرض #" . $req_item_id . " (" . $req_item_title . ") إلى حالة قيد المراجعة.";
                    }

                    $notify_msg_esc = $conn->real_escape_string($notify_msg);
                    if (hasColumn($conn, 'messages', 'item_id')) {
                        $conn->query("INSERT INTO messages (sender_id, receiver_id, item_id, message, created_at) VALUES ('$admin_id', '$target_requester_id', '$req_item_id', '$notify_msg_esc', NOW())");
                    } else {
                        $conn->query("INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES ('$admin_id', '$target_requester_id', '$notify_msg_esc', NOW())");
                    }
                }
            }

            $feedback = ($d_status_raw === 'approved')
                ? '<div class="alert alert-success">تمت الموافقة على طلب التبرع، تحديث حالة الغرض إلى محجوز، وإرسال إشعار للمستخدم.</div>'
                : '<div class="alert alert-warning">تم تحديث حالة طلب التبرع إلى مرفوض وإرسال إشعار للمستخدم.</div>';
        }
    }

    // 1. إدارة الأغراض
    elseif ($action === 'delete_item' && isset($_POST['item_id'])) {
        $item_id = intval($_POST['item_id']);
        $conn->query("DELETE FROM items WHERE id = '$item_id'");
        $feedback = '<div class="alert alert-success">تم حذف الغرض بنجاح.</div>';
    } elseif ($action === 'update_item_status' && isset($_POST['item_id'], $_POST['status'])) {
        $item_id = intval($_POST['item_id']);
        $status = $conn->real_escape_string($_POST['status']);
        if (hasColumn($conn, 'items', 'status')) {
            $conn->query("UPDATE items SET status = '$status' WHERE id = '$item_id'");
            $feedback = '<div class="alert alert-success">تم تحديث حالة الغرض.</div>';
        }
    } elseif ($action === 'toggle_featured' && isset($_POST['item_id'])) {
        $item_id = intval($_POST['item_id']);
        if (hasColumn($conn, 'items', 'is_featured')) {
            $conn->query("UPDATE items SET is_featured = IF(is_featured = 1, 0, 1) WHERE id = '$item_id'");
            $feedback = '<div class="alert alert-success">تم تحديث حالة التمييز للغرض.</div>';
        }
    }

    // 2. إدارة المستخدمين
    elseif ($action === 'toggle_user_role' && isset($_POST['target_user_id'])) {
        $target_id = intval($_POST['target_user_id']);
        if ($target_id !== $admin_id && hasColumn($conn, 'users', 'role')) {
            $conn->query("UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = '$target_id'");
            $feedback = '<div class="alert alert-success">تم تغيير صلاحية المستخدم.</div>';
        }
    } elseif ($action === 'toggle_user_ban' && isset($_POST['target_user_id'])) {
        $target_id = intval($_POST['target_user_id']);
        if ($target_id !== $admin_id && hasColumn($conn, 'users', 'status')) {
            $conn->query("UPDATE users SET status = IF(status = 'banned', 'active', 'banned') WHERE id = '$target_id'");
            $feedback = '<div class="alert alert-success">تم تحديث حالة حظر المستخدم.</div>';
        }
    } elseif ($action === 'delete_user' && isset($_POST['target_user_id'])) {
        $target_id = intval($_POST['target_user_id']);
        if ($target_id !== $admin_id) {
            $conn->query("DELETE FROM items WHERE user_id = '$target_id'");
            $conn->query("DELETE FROM users WHERE id = '$target_id'");
            $feedback = '<div class="alert alert-success">تم حذف المستخدم وأغراضه.</div>';
        }
    }

    // 3. إدارة البلاغات
    elseif ($action === 'update_report' && isset($_POST['report_id'], $_POST['report_status']) && hasTable($conn, 'reports')) {
        $report_id = intval($_POST['report_id']);
        $r_status = $conn->real_escape_string($_POST['report_status']);
        $conn->query("UPDATE reports SET status = '$r_status' WHERE id = '$report_id'");
        $feedback = '<div class="alert alert-success">تم تحديث حالة البلاغ.</div>';
    }

    // 4. إضافة وحذف الأقسام
    elseif ($action === 'add_category' && hasTable($conn, 'categories')) {
        $name_ar = $conn->real_escape_string(trim($_POST['name_ar'] ?? ''));
        $name_en = $conn->real_escape_string(trim($_POST['name_en'] ?? ''));
        $cat_type = $conn->real_escape_string($_POST['cat_type'] ?? 'الكل');
        if ($name_ar !== '') {
            $conn->query("INSERT INTO categories (name_ar, name_en, type) VALUES ('$name_ar', '$name_en', '$cat_type')");
            $feedback = '<div class="alert alert-success">تمت إضافة القسم الجديد.</div>';
        }
    } elseif ($action === 'delete_category' && isset($_POST['cat_id']) && hasTable($conn, 'categories')) {
        $cat_id = intval($_POST['cat_id']);
        $conn->query("DELETE FROM categories WHERE id = '$cat_id'");
        $feedback = '<div class="alert alert-success">تم حذف القسم.</div>';
    }

    // 5. إرسال وتبديل التنبيهات العامة
    elseif ($action === 'add_announcement' && hasTable($conn, 'announcements')) {
        $title = $conn->real_escape_string(trim($_POST['title'] ?? ''));
        $body = $conn->real_escape_string(trim($_POST['body'] ?? ''));
        if ($title !== '' && $body !== '') {
            $conn->query("INSERT INTO announcements (title, body, is_active) VALUES ('$title', '$body', 1)");
            $feedback = '<div class="alert alert-success">تم نشر التنبيه العام للمستخدمين.</div>';
        }
    } elseif ($action === 'toggle_announcement' && isset($_POST['ann_id']) && hasTable($conn, 'announcements')) {
        $ann_id = intval($_POST['ann_id']);
        $conn->query("UPDATE announcements SET is_active = IF(is_active = 1, 0, 1) WHERE id = '$ann_id'");
        $feedback = '<div class="alert alert-success">تم تحديث حالة التنبيه.</div>';
    }
}

// جلب الإحصائيات
$total_users = intval($conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0);
$total_items = intval($conn->query("SELECT COUNT(*) AS c FROM items")->fetch_assoc()['c'] ?? 0);
$exchange_items = intval($conn->query("SELECT COUNT(*) AS c FROM items WHERE type LIKE '%استبدال%' OR type LIKE '%Exchange%'")->fetch_assoc()['c'] ?? 0);
$donate_items = intval($conn->query("SELECT COUNT(*) AS c FROM items WHERE type LIKE '%تبرع%' OR type LIKE '%Donate%'")->fetch_assoc()['c'] ?? 0);
$total_messages = hasTable($conn, 'messages') ? intval($conn->query("SELECT COUNT(*) AS c FROM messages")->fetch_assoc()['c'] ?? 0) : 0;
$pending_reports = hasTable($conn, 'reports') ? intval($conn->query("SELECT COUNT(*) AS c FROM reports WHERE status = 'pending'")->fetch_assoc()['c'] ?? 0) : 0;
$pending_donations = hasTable($conn, 'donation_requests') ? intval($conn->query("SELECT COUNT(*) AS c FROM donation_requests WHERE status = 'pending'")->fetch_assoc()['c'] ?? 0) : 0;

// جلب القوائم
$items_list = $conn->query("SELECT items.*, users.fullname FROM items LEFT JOIN users ON items.user_id = users.id ORDER BY items.id DESC");
$users_list = $conn->query("SELECT * FROM users ORDER BY id DESC");
$reports_list = hasTable($conn, 'reports') ? $conn->query("SELECT * FROM reports ORDER BY id DESC") : false;
$categories_list = hasTable($conn, 'categories') ? $conn->query("SELECT * FROM categories ORDER BY id DESC") : false;
$announcements_list = hasTable($conn, 'announcements') ? $conn->query("SELECT * FROM announcements ORDER BY id DESC") : false;
$messages_list = hasTable($conn, 'messages') ? $conn->query("SELECT * FROM messages ORDER BY id DESC LIMIT 25") : false;
$donation_requests_list = hasTable($conn, 'donation_requests')
    ? $conn->query("SELECT dr.*, items.title AS item_title, u_req.fullname AS requester_name, u_req.phone AS requester_phone, u_req.email AS requester_email
                      FROM donation_requests dr
                      LEFT JOIN items ON dr.item_id = items.id
                      LEFT JOIN users u_req ON dr.requester_id = u_req.id
                      ORDER BY dr.id DESC")
    : false;
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الإدارة — Bizz&amp;Buy</title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .stat-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 20px;
        }
        .table-dark-custom {
            --bs-table-bg: transparent;
            --bs-table-color: #e5e7eb;
            --bs-table-border-color: rgba(255,255,255,0.08);
        }
        .thumb-img {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: 10px;
        }
        .doc-thumb-preview {
            width: 68px;
            height: 68px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid rgba(56, 189, 248, 0.45);
            transition: transform 0.2s ease;
        }
        .doc-thumb-preview:hover {
            transform: scale(1.06);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg sticky-top custom-navbar">
        <div class="container d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <a class="navbar-brand text-white text-decoration-none fw-bold fs-4 m-0" href="admin.php">
                    Bizz&amp;Buy <span class="badge bg-danger fs-6 align-middle">ADMIN</span>
                </a>
                <span class="bb-user-chip">
                    <i class="fa-solid fa-shield-halved text-warning"></i>
                    <span><?php echo htmlspecialchars($admin_name); ?></span>
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="dashboard.php" class="bb-nav-pill">
                    <i class="fa-solid fa-gauge text-info"></i>
                    <span>واجهة المستخدم</span>
                </a>
                <a href="logout.php" class="bb-logout-btn" title="تسجيل الخروج">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 1250px;">
        <div class="mb-4">
            <h2 class="fw-bold text-white mb-1">لوحة تحكم الإدارة والرقابة</h2>
            <p class="text-secondary small mb-0">إدارة كاملة للمستخدمين، الأغراض، طلبات التبرع والمستندات، البلاغات، الأقسام، والتنبيهات</p>
        </div>

        <?php echo $feedback; ?>

        <!-- كروت الإحصائيات -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-2">
                <div class="stat-box text-center">
                    <div class="text-info fs-4 mb-1"><i class="fa-solid fa-users"></i></div>
                    <div class="fs-4 fw-bold text-white"><?php echo $total_users; ?></div>
                    <div class="text-secondary small">المستخدمون</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-box text-center">
                    <div class="text-primary fs-4 mb-1"><i class="fa-solid fa-boxes-stacked"></i></div>
                    <div class="fs-4 fw-bold text-white"><?php echo $total_items; ?></div>
                    <div class="text-secondary small">إجمالي الأغراض</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-box text-center">
                    <div class="text-warning fs-4 mb-1"><i class="fa-solid fa-repeat"></i></div>
                    <div class="fs-4 fw-bold text-white"><?php echo $exchange_items; ?></div>
                    <div class="text-secondary small">الاستبدال</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-box text-center">
                    <div class="text-success fs-4 mb-1"><i class="fa-solid fa-hand-holding-heart"></i></div>
                    <div class="fs-4 fw-bold text-white"><?php echo $donate_items; ?></div>
                    <div class="text-secondary small">التبرع المجاني</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-box text-center">
                    <div class="text-warning fs-4 mb-1"><i class="fa-solid fa-file-contract"></i></div>
                    <div class="fs-4 fw-bold text-white"><?php echo $pending_donations; ?></div>
                    <div class="text-secondary small">طلبات تبرع معلقة</div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="stat-box text-center">
                    <div class="text-danger fs-4 mb-1"><i class="fa-solid fa-flag"></i></div>
                    <div class="fs-4 fw-bold text-white"><?php echo $pending_reports; ?></div>
                    <div class="text-secondary small">بلاغات معلقة</div>
                </div>
            </div>
        </div>

        <!-- التبويبات -->
        <ul class="nav nav-pills gap-2 mb-4 flex-wrap" id="adminTabs" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-items">إدارة الأغراض</button></li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-donations">
                    طلبات التبرع والمستندات
                    <?php if ($pending_donations > 0): ?>
                        <span class="badge bg-warning text-dark ms-1"><?php echo $pending_donations; ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-users">إدارة المستخدمين</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-reports">البلاغات والشكاوى</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-cats">الأقسام والتنبيهات</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-activity">مراقبة الرسائل (<?php echo $total_messages; ?>)</button></li>
        </ul>

        <div class="tab-content">
            <!-- 1. إدارة الأغراض -->
            <div class="tab-pane fade show active" id="tab-items">
                <div class="apple-card p-4">
                    <h5 class="fw-bold text-white mb-3">الأغراض المنشورة في المنصة</h5>
                    <div class="table-responsive">
                        <table class="table table-dark-custom align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الصورة</th>
                                    <th>العنوان</th>
                                    <th>النوع / القسم</th>
                                    <th>المالك</th>
                                    <th>الحالة</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($items_list && $items_list->num_rows > 0): ?>
                                    <?php while ($it = $items_list->fetch_assoc()): ?>
                                        <?php $is_feat = intval($it['is_featured'] ?? 0) === 1; ?>
                                        <tr>
                                            <td><?php echo $it['id']; ?></td>
                                            <td>
                                                <?php if (!empty($it['image'])): ?>
                                                    <img src="uploads/<?php echo htmlspecialchars($it['image']); ?>" class="thumb-img" alt="">
                                                <?php else: ?>
                                                    <span class="text-secondary small">بدون</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-white"><?php echo htmlspecialchars($it['title']); ?></div>
                                                <?php if ($is_feat): ?>
                                                    <span class="badge bg-warning text-dark">مميز</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-secondary">
                                                <?php echo htmlspecialchars($it['type'] ?? ''); ?> / <?php echo htmlspecialchars($it['category'] ?? ''); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($it['fullname'] ?? 'غير معروف'); ?></td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="update_item_status">
                                                    <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                                                    <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                                        <?php $cur_st = $it['status'] ?? 'متاح'; ?>
                                                        <option value="متاح" <?php if ($cur_st === 'متاح') echo 'selected'; ?>>متاح</option>
                                                        <option value="محجوز" <?php if ($cur_st === 'محجوز') echo 'selected'; ?>>محجوز</option>
                                                        <option value="قيد المراجعة" <?php if ($cur_st === 'قيد المراجعة') echo 'selected'; ?>>قيد المراجعة</option>
                                                        <option value="تم التبادل" <?php if ($cur_st === 'تم التبادل') echo 'selected'; ?>>تم التبادل</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td class="d-flex gap-1">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="toggle_featured">
                                                    <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="تمييز/إلغاء التمييز">
                                                        <i class="fa-solid fa-star"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('حذف هذا الغرض نهائياً؟');">
                                                    <input type="hidden" name="action" value="delete_item">
                                                    <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-secondary py-4">لا توجد أغراض حالياً.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- طلبات التبرع المجاني ومستندات الحالة المادية -->
            <div class="tab-pane fade" id="tab-donations">
                <div class="apple-card p-4">
                    <h5 class="fw-bold text-white mb-3">طلبات التبرع المجاني ومراجعة مستندات الحالة المادية</h5>
                    <div class="table-responsive">
                        <table class="table table-dark-custom align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الغرض</th>
                                    <th>مقدم الطلب</th>
                                    <th>مستند الحالة المادية</th>
                                    <th>ملاحظات</th>
                                    <th>الحالة</th>
                                    <th>قرار الأدمن</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($donation_requests_list && $donation_requests_list->num_rows > 0): ?>
                                    <?php while ($dr = $donation_requests_list->fetch_assoc()): ?>
                                        <?php
                                            $dr_status = $dr['status'] ?? 'pending';
                                            $dr_badge = 'bg-warning text-dark';
                                            $dr_label = 'قيد المراجعة';
                                            if ($dr_status === 'approved') {
                                                $dr_badge = 'bg-success text-white';
                                                $dr_label = 'موافق عليه';
                                            } elseif ($dr_status === 'rejected') {
                                                $dr_badge = 'bg-danger text-white';
                                                $dr_label = 'مرفوض';
                                            }
                                            $doc_path = $dr['document_path'] ?? '';
                                            $doc_ext = strtolower(pathinfo($doc_path, PATHINFO_EXTENSION));
                                            $is_doc_image = in_array($doc_ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                                        ?>
                                        <tr>
                                            <td><?php echo intval($dr['id']); ?></td>
                                            <td>
                                                <div class="fw-bold text-white"><?php echo htmlspecialchars($dr['item_title'] ?? ('غرض #' . $dr['item_id'])); ?></div>
                                                <div class="text-secondary small">#<?php echo intval($dr['item_id']); ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-white"><?php echo htmlspecialchars($dr['requester_name'] ?? ('مستخدم #' . $dr['requester_id'])); ?></div>
                                                <?php if (!empty($dr['requester_phone'])): ?>
                                                    <div class="text-secondary small" dir="ltr"><?php echo htmlspecialchars($dr['requester_phone']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($doc_path)): ?>
                                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                                        <?php if ($is_doc_image): ?>
                                                            <a href="<?php echo htmlspecialchars($doc_path); ?>" target="_blank" title="معاينة بالحجم الكامل">
                                                                <img src="<?php echo htmlspecialchars($doc_path); ?>" alt="معاينة المستند" class="doc-thumb-preview">
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="<?php echo htmlspecialchars($doc_path); ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                                            <i class="fa-solid <?php echo $is_doc_image ? 'fa-up-right-from-square' : 'fa-file-pdf'; ?> me-1"></i>
                                                            <?php echo $is_doc_image ? 'تكبير المستند' : 'فتح الملف'; ?>
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-secondary small">لا يوجد مستند</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-light"><?php echo htmlspecialchars($dr['notes'] ?? '-'); ?></td>
                                            <td><span class="badge <?php echo $dr_badge; ?>"><?php echo htmlspecialchars($dr_label); ?></span></td>
                                            <td>
                                                <form method="POST" class="d-flex gap-1">
                                                    <input type="hidden" name="action" value="update_donation_request">
                                                    <input type="hidden" name="request_id" value="<?php echo intval($dr['id']); ?>">
                                                    <button type="submit" name="donation_status" value="approved" class="btn btn-sm btn-success">موافقة</button>
                                                    <button type="submit" name="donation_status" value="rejected" class="btn btn-sm btn-danger">رفض</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-secondary py-4">لا توجد طلبات تبرع مرفقة بمستندات حتى الآن.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 2. إدارة المستخدمين -->
            <div class="tab-pane fade" id="tab-users">
                <div class="apple-card p-4">
                    <h5 class="fw-bold text-white mb-3">المستخدمون المسجلون</h5>
                    <div class="table-responsive">
                        <table class="table table-dark-custom align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الاسم</th>
                                    <th>البريد الإلكتروني</th>
                                    <th>الهاتف</th>
                                    <th>الدور</th>
                                    <th>الحالة</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($users_list && $users_list->num_rows > 0): ?>
                                    <?php while ($u = $users_list->fetch_assoc()): ?>
                                        <?php
                                            $u_role = $u['role'] ?? 'user';
                                            $u_stat = $u['status'] ?? 'active';
                                        ?>
                                        <tr>
                                            <td><?php echo $u['id']; ?></td>
                                            <td class="fw-bold text-white"><?php echo htmlspecialchars($u['fullname']); ?></td>
                                            <td class="small"><?php echo htmlspecialchars($u['email']); ?></td>
                                            <td class="small"><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                                            <td>
                                                <span class="badge <?php echo $u_role === 'admin' ? 'bg-danger' : 'bg-secondary'; ?>">
                                                    <?php echo $u_role === 'admin' ? 'أدمن' : 'مستخدم'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $u_stat === 'banned' ? 'bg-warning text-dark' : 'bg-success'; ?>">
                                                    <?php echo $u_stat === 'banned' ? 'محظور' : 'نشط'; ?>
                                                </span>
                                            </td>
                                            <td class="d-flex gap-1">
                                                <?php if (intval($u['id']) !== $admin_id): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="toggle_user_role">
                                                        <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-info" title="تبديل الصلاحية">
                                                            <i class="fa-solid fa-user-shield"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="toggle_user_ban">
                                                        <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="حظر / فك حظر">
                                                            <i class="fa-solid fa-ban"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('حذف هذا المستخدم وكل أغراضه؟');">
                                                        <input type="hidden" name="action" value="delete_user">
                                                        <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-secondary small">حسابك الحالي</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 3. البلاغات والشكاوى -->
            <div class="tab-pane fade" id="tab-reports">
                <div class="apple-card p-4">
                    <h5 class="fw-bold text-white mb-3">البلاغات والشكاوى</h5>
                    <div class="table-responsive">
                        <table class="table table-dark-custom align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>النوع / الهدف</th>
                                    <th>السبب</th>
                                    <th>الحالة</th>
                                    <th>إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($reports_list && $reports_list->num_rows > 0): ?>
                                    <?php while ($rep = $reports_list->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $rep['id']; ?></td>
                                            <td><?php echo htmlspecialchars($rep['target_type'] . ' #' . $rep['target_id']); ?></td>
                                            <td><?php echo htmlspecialchars($rep['reason']); ?></td>
                                            <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($rep['status']); ?></span></td>
                                            <td>
                                                <form method="POST" class="d-flex gap-1">
                                                    <input type="hidden" name="action" value="update_report">
                                                    <input type="hidden" name="report_id" value="<?php echo $rep['id']; ?>">
                                                    <button name="report_status" value="resolved" class="btn btn-sm btn-success">تم الحل</button>
                                                    <button name="report_status" value="dismissed" class="btn btn-sm btn-secondary">رفض</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-secondary py-4">لا توجد بلاغات مسجلة حتى الآن.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 4. الأقسام والتنبيهات العامة -->
            <div class="tab-pane fade" id="tab-cats">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="apple-card p-4">
                            <h5 class="fw-bold text-white mb-3">إضافة قسم جديد</h5>
                            <form method="POST" class="row g-2 mb-4">
                                <input type="hidden" name="action" value="add_category">
                                <div class="col-md-5">
                                    <input type="text" name="name_ar" class="form-control bg-dark text-white border-secondary" placeholder="اسم القسم بالعربية" required>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="name_en" class="form-control bg-dark text-white border-secondary" placeholder="English Name">
                                </div>
                                <div class="col-md-3">
                                    <select name="cat_type" class="form-select bg-dark text-white border-secondary">
                                        <option value="الكل">الكل</option>
                                        <option value="استبدال">استبدال</option>
                                        <option value="تبرع مجاني">تبرع مجاني</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-sm px-3">إضافة القسم</button>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-dark-custom align-middle">
                                    <thead><tr><th>القسم</th><th>النوع</th><th>حذف</th></tr></thead>
                                    <tbody>
                                        <?php if ($categories_list && $categories_list->num_rows > 0): ?>
                                            <?php while ($c = $categories_list->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($c['name_ar']); ?> <span class="text-secondary small">(<?php echo htmlspecialchars($c['name_en'] ?? ''); ?>)</span></td>
                                                    <td><?php echo htmlspecialchars($c['type']); ?></td>
                                                    <td>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="action" value="delete_category">
                                                            <input type="hidden" name="cat_id" value="<?php echo $c['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="3" class="text-center text-secondary small">لا توجد أقسام مضافة بعد.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="apple-card p-4">
                            <h5 class="fw-bold text-white mb-3">إرسال تنبيه عام للمستخدمين</h5>
                            <form method="POST" class="row g-2 mb-4">
                                <input type="hidden" name="action" value="add_announcement">
                                <div class="col-12">
                                    <input type="text" name="title" class="form-control bg-dark text-white border-secondary" placeholder="عنوان التنبيه" required>
                                </div>
                                <div class="col-12">
                                    <textarea name="body" rows="2" class="form-control bg-dark text-white border-secondary" placeholder="نص التنبيه الذي سيظهر للمستخدمين..." required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-success btn-sm px-3">نشر التنبيه</button>
                                </div>
                            </form>

                            <?php if ($announcements_list && $announcements_list->num_rows > 0): ?>
                                <?php while ($ann = $announcements_list->fetch_assoc()): ?>
                                    <div class="p-3 mb-2 rounded bg-dark border border-secondary d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-bold text-white small"><?php echo htmlspecialchars($ann['title']); ?></div>
                                            <div class="text-secondary small"><?php echo htmlspecialchars($ann['body']); ?></div>
                                        </div>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="toggle_announcement">
                                            <input type="hidden" name="ann_id" value="<?php echo $ann['id']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo intval($ann['is_active']) === 1 ? 'btn-warning' : 'btn-outline-secondary'; ?>">
                                                <?php echo intval($ann['is_active']) === 1 ? 'مفعل' : 'متوقف'; ?>
                                            </button>
                                        </form>
                                    </div>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. مراقبة الرسائل -->
            <div class="tab-pane fade" id="tab-activity">
                <div class="apple-card p-4">
                    <h5 class="fw-bold text-white mb-3">آخر الرسائل المتبادلة في المنصة</h5>
                    <div class="table-responsive">
                        <table class="table table-dark-custom align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>المرسل</th>
                                    <th>المستقبل</th>
                                    <th>الرسالة</th>
                                    <th>الوقت</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($messages_list && $messages_list->num_rows > 0): ?>
                                    <?php while ($m = $messages_list->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $m['id']; ?></td>
                                            <td>#<?php echo htmlspecialchars($m['sender_id'] ?? '-'); ?></td>
                                            <td>#<?php echo htmlspecialchars($m['receiver_id'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($m['message'] ?? $m['body'] ?? $m['content'] ?? ''); ?></td>
                                            <td class="small text-secondary"><?php echo htmlspecialchars($m['created_at'] ?? ''); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-secondary py-4">لا توجد رسائل لعرضها.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>