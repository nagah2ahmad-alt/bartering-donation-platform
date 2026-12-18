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

// جلب اسم وصلاحية صاحب الحساب الحالي من قاعدة البيانات مباشرة
$user_name = '';
$user_role = 'user';
$u_q = $conn->query("SELECT fullname, role FROM users WHERE id = '$user_id' LIMIT 1");
if ($u_q && $u_q->num_rows > 0) {
    $u_row = $u_q->fetch_assoc();
    $user_name = $u_row['fullname'];
    $user_role = !empty($u_row['role']) ? $u_row['role'] : 'user';
    $_SESSION['user_fullname'] = $user_name;
    $_SESSION['role'] = $user_role;
}

// معالجة إرسال بلاغ/شكوى للإدارة
$report_feedback = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    $target_type = $conn->real_escape_string($_POST['target_type'] ?? 'general');
    $target_id   = intval($_POST['target_id'] ?? 0);
    $reason      = $conn->real_escape_string(trim($_POST['reason'] ?? ''));

    $check_rep = $conn->query("SHOW TABLES LIKE 'reports'");
    if ($check_rep && $check_rep->num_rows > 0 && $reason !== '') {
        $conn->query("INSERT INTO reports (reporter_id, target_type, target_id, reason, status) VALUES ('$user_id', '$target_type', '$target_id', '$reason', 'pending')");
        $report_feedback = ($lang == 'en')
            ? '<div class="alert alert-success text-center">Your report has been sent to the administration.</div>'
            : '<div class="alert alert-success text-center">تم إرسال بلاغك إلى الإدارة بنجاح وسيتم مراجعته.</div>';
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

// جلب التنبيهات العامة النشطة من الإدارة
$active_announcements = [];
$check_ann = $conn->query("SHOW TABLES LIKE 'announcements'");
if ($check_ann && $check_ann->num_rows > 0) {
    $ann_q = $conn->query("SELECT title, body FROM announcements WHERE is_active = 1 ORDER BY id DESC LIMIT 3");
    if ($ann_q && $ann_q->num_rows > 0) {
        while ($row = $ann_q->fetch_assoc()) {
            $active_announcements[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($lang == 'en') ? 'Dashboard — Bizz&Buy' : 'لوحة التحكم — Bizz&Buy'; ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .icon-badge-ring {
            width: 78px;
            height: 78px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            transition: transform 0.3s ease;
        }

        .apple-card:hover .icon-badge-ring {
            transform: scale(1.08);
        }

        .exchange-ring {
            background: rgba(56, 189, 248, 0.12);
            border: 1px solid rgba(56, 189, 248, 0.28);
        }

        .donate-ring {
            background: rgba(58, 211, 137, 0.12);
            border: 1px solid rgba(58, 211, 137, 0.28);
        }

        .bb-announcement-banner {
            background: rgba(56, 189, 248, 0.08);
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 16px;
            padding: 14px 18px;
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
            <!-- العلامة التجارية + اسم المستخدم -->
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

            <!-- روابط التنقل وأدوات الحساب واللغة -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($user_role === 'admin'): ?>
                    <a href="admin.php" class="bb-nav-pill border border-danger">
                        <i class="fa-solid fa-shield-halved text-danger"></i>
                        <span><?php echo ($lang == 'en') ? 'Admin Panel' : 'لوحة الإدارة'; ?></span>
                    </a>
                <?php endif; ?>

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

                <button type="button" class="bb-nav-pill border-0" data-bs-toggle="modal" data-bs-target="#reportModal">
                    <i class="fa-solid fa-flag text-danger"></i>
                    <span><?php echo ($lang == 'en') ? 'Report' : 'إبلاغ'; ?></span>
                </button>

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

    <div class="container my-5" style="max-width: 1000px;">
        <?php echo $report_feedback; ?>

        <!-- عرض التنبيهات العامة القادمة من لوحة الإدارة -->
        <?php if (!empty($active_announcements)): ?>
            <div class="mb-4 d-flex flex-column gap-2">
                <?php foreach ($active_announcements as $ann): ?>
                    <div class="bb-announcement-banner d-flex align-items-start gap-3">
                        <i class="fa-solid fa-bullhorn text-info fs-5 mt-1"></i>
                        <div>
                            <div class="fw-bold text-white"><?php echo htmlspecialchars($ann['title']); ?></div>
                            <div class="text-secondary small"><?php echo htmlspecialchars($ann['body']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="text-center mb-5">
            <h2 class="fw-bold text-white mb-2">
                <?php
                if ($lang == 'en') {
                    echo !empty($user_name) ? 'Welcome, ' . htmlspecialchars($user_name) : 'Welcome';
                } else {
                    echo !empty($user_name) ? 'أهلاً بك، ' . htmlspecialchars($user_name) : 'أهلاً بك';
                }
                ?>
            </h2>
            <p class="text-secondary">
                <?php echo ($lang == 'en') ? 'Choose what you want to do today on Bizz&Buy' : 'اختر ما تود القيام به اليوم داخل Bizz&Buy'; ?>
            </p>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-md-5">
                <a href="exchange-items.php" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-5 text-center">
                    <div class="icon-badge-ring exchange-ring fs-1 text-info">
                        <i class="fa-solid fa-repeat"></i>
                    </div>
                    <h4 class="fw-bold text-white mb-2">
                        <?php echo ($lang == 'en') ? 'Exchange Items' : 'استبدال الأغراض'; ?>
                    </h4>
                    <p class="text-secondary small mb-0">
                        <?php echo ($lang == 'en') ? 'Browse items available for exchange and swap with other users' : 'تصفح الأغراض المتاحة للتبادل وبادل مع المستخدمين الآخرين'; ?>
                    </p>
                </a>
            </div>

            <div class="col-md-5">
                <a href="donate-items.php" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-5 text-center">
                    <div class="icon-badge-ring donate-ring fs-1" style="color: var(--color-vital-green);">
                        <i class="fa-solid fa-hand-holding-heart"></i>
                    </div>
                    <h4 class="fw-bold text-white mb-2">
                        <?php echo ($lang == 'en') ? 'Free Donation' : 'التبرع المجاني'; ?>
                    </h4>
                    <p class="text-secondary small mb-0">
                        <?php echo ($lang == 'en') ? 'Browse indoor and outdoor donations or share items for free' : 'تصفح التبرعات المنزلية والخارجية أو قدم أغراضك مجاناً'; ?>
                    </p>
                </a>
            </div>
        </div>
    </div>

    <!-- نافذة إرسال بلاغ للإدارة -->
    <div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border border-secondary rounded-4">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-flag text-danger me-2"></i>
                        <?php echo ($lang == 'en') ? 'Send Report to Admin' : 'إرسال بلاغ أو شكوى للإدارة'; ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small text-secondary"><?php echo ($lang == 'en') ? 'Report Type' : 'نوع البلاغ'; ?></label>
                            <select name="target_type" class="form-select bg-dark text-white border-secondary">
                                <option value="item"><?php echo ($lang == 'en') ? 'Item / Listing' : 'بلاغ عن غرض'; ?></option>
                                <option value="user"><?php echo ($lang == 'en') ? 'User' : 'بلاغ عن مستخدم'; ?></option>
                                <option value="general"><?php echo ($lang == 'en') ? 'General Issue' : 'شكوى عامة'; ?></option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary"><?php echo ($lang == 'en') ? 'Item/User ID (Optional)' : 'رقم الغرض أو المستخدم (اختياري)'; ?></label>
                            <input type="number" name="target_id" class="form-control bg-dark text-white border-secondary" placeholder="0">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small text-secondary"><?php echo ($lang == 'en') ? 'Details' : 'تفاصيل البلاغ'; ?></label>
                            <textarea name="reason" rows="3" class="form-control bg-dark text-white border-secondary" required placeholder="<?php echo ($lang == 'en') ? 'Describe the issue...' : 'اكتب سبب البلاغ بالتفصيل...'; ?>"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal"><?php echo ($lang == 'en') ? 'Cancel' : 'إلغاء'; ?></button>
                        <button type="submit" name="submit_report" class="btn btn-danger btn-sm px-4"><?php echo ($lang == 'en') ? 'Submit Report' : 'إرسال البلاغ'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>