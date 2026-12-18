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
$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($item_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

// جلب اسم صاحب الحساب الحالي للشريط العلوي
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

// جلب حساب الأدمن لاستقبال رسائل وطلبات التبرع المجاني
$admin_id = 0;
$admin_name = ($lang == 'en') ? 'Administration' : 'الإدارة';
$check_role_col = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($check_role_col && $check_role_col->num_rows > 0) {
    $adm_q = $conn->query("SELECT id, fullname FROM users WHERE LOWER(role) IN ('admin', 'administrator', 'superadmin') ORDER BY id ASC LIMIT 1");
    if ($adm_q && $adm_q->num_rows > 0) {
        $adm_row = $adm_q->fetch_assoc();
        $admin_id = intval($adm_row['id']);
        if (!empty($adm_row['fullname'])) {
            $admin_name = $adm_row['fullname'];
        }
    }
}
if ($admin_id <= 0) {
    $adm_fallback = $conn->query("SELECT id, fullname FROM users ORDER BY id ASC LIMIT 1");
    if ($adm_fallback && $adm_fallback->num_rows > 0) {
        $adm_row = $adm_fallback->fetch_assoc();
        $admin_id = intval($adm_row['id']);
        if (!empty($adm_row['fullname'])) {
            $admin_name = $adm_row['fullname'];
        }
    }
}

// إنشاء جدول طلبات التبرع والمستندات إن لم يكن موجوداً
$conn->query("CREATE TABLE IF NOT EXISTS donation_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    requester_id INT NOT NULL,
    owner_id INT NOT NULL,
    admin_id INT NOT NULL DEFAULT 0,
    document_path VARCHAR(255) NOT NULL,
    notes TEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$msg_success = '';
$msg_error = '';

// جلب بيانات الغرض وصاحبه
$sql = "SELECT items.*, users.fullname, users.phone, users.email 
        FROM items 
        JOIN users ON items.user_id = users.id 
        WHERE items.id = $item_id LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows === 0) {
    header("Location: dashboard.php");
    exit();
}

$item = $result->fetch_assoc();
$owner_id = intval($item['user_id']);
$is_free_donation = (($item['type'] ?? '') === 'تبرع مجاني');

// التحقق من وجود طلب تبرع سابق للمستخدم الحالي على هذا الغرض
$donation_req = null;
if ($is_free_donation) {
    $req_q = $conn->query("SELECT * FROM donation_requests WHERE item_id = '$item_id' AND requester_id = '$user_id' ORDER BY id DESC LIMIT 1");
    if ($req_q && $req_q->num_rows > 0) {
        $donation_req = $req_q->fetch_assoc();
    }
}
$is_donation_approved = ($donation_req && ($donation_req['status'] ?? '') === 'approved');

// إرسال رسالة (للأدمن في حالة التبرع المجاني، ولصاحب الغرض في حالة الاستبدال)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $raw_msg = trim($_POST['message_text'] ?? '');
    if (empty($raw_msg)) {
        $msg_error = ($lang == 'en') ? "Please write a message before sending." : "من فضلك اكتب نص الرسالة قبل الإرسال.";
    } else {
        $receiver_target_id = $is_free_donation ? $admin_id : $owner_id;

        if ($receiver_target_id <= 0) {
            $msg_error = ($lang == 'en') ? "Admin account is not configured." : "حساب الأدمن غير متاح حالياً.";
        } elseif ($receiver_target_id === $user_id) {
            $msg_error = ($lang == 'en') ? "You cannot send a message to your own account." : "لا يمكنك إرسال رسالة إلى حسابك نفسه.";
        } else {
            if ($is_free_donation) {
                $prefix = ($lang == 'en')
                    ? "[Free Donation Inquiry - Item #" . $item_id . ": " . $item['title'] . "]\n"
                    : "[استفسار عن تبرع مجاني - غرض #" . $item_id . ": " . $item['title'] . "]\n";
                $final_msg = $prefix . $raw_msg;
            } else {
                $final_msg = $raw_msg;
            }

            $message_text = $conn->real_escape_string($final_msg);
            $check_has_item = $conn->query("SHOW COLUMNS FROM messages LIKE 'item_id'");
            if ($check_has_item && $check_has_item->num_rows > 0) {
                $insert_msg = "INSERT INTO messages (sender_id, receiver_id, item_id, message, created_at) 
                               VALUES ('$user_id', '$receiver_target_id', '$item_id', '$message_text', NOW())";
            } else {
                $insert_msg = "INSERT INTO messages (sender_id, receiver_id, message, created_at) 
                               VALUES ('$user_id', '$receiver_target_id', '$message_text', NOW())";
            }

            if ($conn->query($insert_msg) === TRUE) {
                $msg_success = $is_free_donation
                    ? (($lang == 'en') ? "Your message has been sent to the admin." : "تم إرسال رسالتك إلى الأدمن بنجاح.")
                    : (($lang == 'en') ? "Your message has been sent successfully!" : "تم إرسال رسالتك بنجاح!");
            } else {
                $msg_error = ($lang == 'en') ? "Failed to send message: " . $conn->error : "تعذر إرسال الرسالة: " . $conn->error;
            }
        }
    }
}

// إرسال طلب تبرع مرفق بصورة/مستند الحالة المادية للإدمن (تبرع مجاني فقط)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_donation_request'])) {
    if (!$is_free_donation) {
        $msg_error = ($lang == 'en') ? "This option is available for free donations only." : "هذا الخيار متاح للتبرع المجاني فقط.";
    } elseif ($owner_id === $user_id) {
        $msg_error = ($lang == 'en') ? "You cannot request your own listed donation." : "لا يمكنك طلب التبرع الخاص بغرضك.";
    } elseif ($admin_id <= 0) {
        $msg_error = ($lang == 'en') ? "Admin account is unavailable." : "حساب الأدمن غير متاح حالياً.";
    } elseif (($item['status'] ?? 'متاح') === 'محجوز' && !$is_donation_approved) {
        $msg_error = ($lang == 'en')
            ? "This donation item is currently reserved."
            : "هذا الغرض محجوز حالياً ولا يمكن إرسال طلب جديد عليه في الوقت الحالي.";
    } elseif (!isset($_FILES['financial_doc']) || $_FILES['financial_doc']['error'] !== 0) {
        $msg_error = ($lang == 'en')
            ? "You must attach a document/image showing your financial situation before requesting the donation."
            : "يجب إرفاق صورة أو مستند يوضح حالتك المادية قبل طلب التبرع.";
    } else {
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        $orig_name = $_FILES['financial_doc']['name'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $file_size = intval($_FILES['financial_doc']['size']);

        if (!in_array($ext, $allowed_exts, true)) {
            $msg_error = ($lang == 'en')
                ? "Allowed formats: JPG, JPEG, PNG, WEBP, PDF."
                : "الصيغ المسموحة للمستند هي: JPG, JPEG, PNG, WEBP, PDF.";
        } elseif ($file_size > 5 * 1024 * 1024) {
            $msg_error = ($lang == 'en')
                ? "Document size must not exceed 5 MB."
                : "حجم المستند يجب ألا يتجاوز 5 ميجابايت.";
        } else {
            $doc_dir = "uploads/donation_docs/";
            if (!is_dir($doc_dir)) {
                mkdir($doc_dir, 0777, true);
            }
            $new_doc_name = 'doc_item' . $item_id . '_u' . $user_id . '_' . uniqid() . '.' . $ext;
            $full_doc_path = $doc_dir . $new_doc_name;

            if (move_uploaded_file($_FILES['financial_doc']['tmp_name'], $full_doc_path)) {
                $doc_path_esc = $conn->real_escape_string($full_doc_path);
                $notes_esc = $conn->real_escape_string(trim($_POST['financial_notes'] ?? ''));

                if ($donation_req) {
                    $req_id = intval($donation_req['id']);
                    $upd_sql = "UPDATE donation_requests 
                                SET document_path = '$doc_path_esc', notes = '$notes_esc', admin_id = '$admin_id', status = 'pending', updated_at = NOW() 
                                WHERE id = '$req_id'";
                    $ok_req = $conn->query($upd_sql);
                } else {
                    $ins_sql = "INSERT INTO donation_requests (item_id, requester_id, owner_id, admin_id, document_path, notes, status, created_at) 
                                VALUES ('$item_id', '$user_id', '$owner_id', '$admin_id', '$doc_path_esc', '$notes_esc', 'pending', NOW())";
                    $ok_req = $conn->query($ins_sql);
                }

                if ($ok_req) {
                    // إرسال تنبيه تلقائي للأدمن في الرسائل بوجود مستند حالة مادية للمراجعة
                    $admin_alert = ($lang == 'en')
                        ? "New free donation request for item #" . $item_id . " (" . $item['title'] . ") with financial status document attached. Please review and approve."
                        : "طلب تبرع مجاني جديد على الغرض #" . $item_id . " (" . $item['title'] . ") مرفق بصورة/مستند الحالة المادية. يرجى المراجعة والموافقة.";
                    $admin_alert_esc = $conn->real_escape_string($admin_alert);
                    $has_item_col = $conn->query("SHOW COLUMNS FROM messages LIKE 'item_id'");
                    if ($has_item_col && $has_item_col->num_rows > 0) {
                        $conn->query("INSERT INTO messages (sender_id, receiver_id, item_id, message, created_at) VALUES ('$user_id', '$admin_id', '$item_id', '$admin_alert_esc', NOW())");
                    } else {
                        $conn->query("INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES ('$user_id', '$admin_id', '$admin_alert_esc', NOW())");
                    }

                    $msg_success = ($lang == 'en')
                        ? "Your financial document and donation request were sent to the admin for approval."
                        : "تم إرسال صورة المستند وطلب التبرع إلى الأدمن للمراجعة والموافقة.";

                    $refresh_q = $conn->query("SELECT * FROM donation_requests WHERE item_id = '$item_id' AND requester_id = '$user_id' ORDER BY id DESC LIMIT 1");
                    if ($refresh_q && $refresh_q->num_rows > 0) {
                        $donation_req = $refresh_q->fetch_assoc();
                        $is_donation_approved = (($donation_req['status'] ?? '') === 'approved');
                    }
                } else {
                    $msg_error = ($lang == 'en') ? "Could not save donation request: " . $conn->error : "تعذر حفظ طلب التبرع: " . $conn->error;
                }
            } else {
                $msg_error = ($lang == 'en') ? "Failed to upload the document file." : "فشل رفع ملف المستند.";
            }
        }
    }
}

// مصفوفات الترجمة للعرض (مطلوبة هنا لتحديث حالة الغرض بعد تأكيد الاستلام)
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

$status_translations = [
    'متاح' => 'Available',
    'محجوز' => 'Reserved',
    'تم التبادل' => 'Exchanged'
];

$item_status = !empty($item['status']) ? $item['status'] : 'متاح';

// محاولة تأكيد أخذ/استلام التبرع (تُمنع إلا بعد موافقة الأدمن)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_donation'])) {
    if (!$is_free_donation) {
        $msg_error = ($lang == 'en') ? "Not a free donation item." : "هذا الغرض ليس تبرعاً مجانياً.";
    } elseif (!$is_donation_approved) {
        $msg_error = ($lang == 'en')
            ? "You cannot receive this donation until you submit your financial status document to the admin and get admin approval."
            : "لا يمكنك أخذ التبرع إلا بعد إرسال صورة/مستند الحالة المادية للأدمن وموافقة الأدمن على الطلب.";
    } else {
        $check_item_status_col = $conn->query("SHOW COLUMNS FROM items LIKE 'status'");
        if ($check_item_status_col && $check_item_status_col->num_rows > 0) {
            $conn->query("UPDATE items SET status = 'محجوز' WHERE id = '$item_id'");
            $item_status = 'محجوز';
        }

        $msg_success = ($lang == 'en')
            ? "Approved by admin! Donation confirmed and item status updated to reserved."
            : "تمت موافقة الأدمن! تم تأكيد استلام التبرع وتحديث حالة الغرض إلى محجوز.";
    }
}

// إرسال بلاغ عن هذا الغرض للإدارة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_item'])) {
    $reason = trim($conn->real_escape_string($_POST['report_reason'] ?? ''));
    $check_rep = $conn->query("SHOW TABLES LIKE 'reports'");
    if ($check_rep && $check_rep->num_rows > 0 && $reason !== '') {
        $conn->query("INSERT INTO reports (reporter_id, target_type, target_id, reason, status) VALUES ('$user_id', 'item', '$item_id', '$reason', 'pending')");
        $msg_success = ($lang == 'en') ? "Report submitted to administration." : "تم إرسال البلاغ عن هذا الغرض إلى الإدارة بنجاح.";
    } else {
        $msg_error = ($lang == 'en') ? "Please enter a report reason." : "من فضلك اكتب سبب البلاغ.";
    }
}

$is_featured_item = intval($item['is_featured'] ?? 0) === 1;
$display_cat = ($lang == 'en' && isset($cat_translations[$item['category']])) ? $cat_translations[$item['category']] : $item['category'];
$display_sub = (!empty($item['sub_category']) && $item['sub_category'] != 'عام')
    ? (($lang == 'en' && isset($sub_translations[$item['sub_category']])) ? $sub_translations[$item['sub_category']] : $item['sub_category'])
    : '';
$display_type = ($lang == 'en' && isset($type_translations[$item['type']])) ? $type_translations[$item['type']] : $item['type'];
$display_status = ($lang == 'en' && isset($status_translations[$item_status])) ? $status_translations[$item_status] : $item_status;
$status_color = ($item_status == 'متاح') ? 'success' : 'warning';

$raw_desc = $item['description'] ?? '';
$main_desc = $raw_desc;
$extra_specs = '';

foreach (['specs', 'specifications', 'details', 'features', 'condition_text', 'item_condition', 'device_info'] as $spec_col) {
    if (!empty($item[$spec_col])) {
        $extra_specs = $item[$spec_col];
        break;
    }
}

if (empty($extra_specs)) {
    foreach (["المواصفات:", "Specifications:"] as $marker) {
        $pos = stripos($raw_desc, $marker);
        if ($pos !== false) {
            $main_desc = trim(substr($raw_desc, 0, $pos));
            $extra_specs = trim(substr($raw_desc, $pos + strlen($marker)));
            break;
        }
    }
}

$raw_location = $item['location'] ?? '';
$map_url = '';
$map_pos = stripos($raw_location, 'http');
if ($map_pos !== false) {
    $possible_url = trim(substr($raw_location, $map_pos));
    $parts = explode(' ', $possible_url);
    $map_url = trim($parts[0]);
}

$clean_location = str_replace('| رابط الخريطة:', '', $raw_location);
if (!empty($map_url)) {
    $clean_location = str_replace($map_url, '', $clean_location);
}
$clean_location = trim($clean_location);

$clean_phone = '';
$raw_phone = $item['phone'] ?? '';
for ($i = 0; $i < strlen($raw_phone); $i++) {
    $ch = $raw_phone[$i];
    if ($ch >= '0' && $ch <= '9') {
        $clean_phone .= $ch;
    }
}
if (strlen($clean_phone) === 11 && substr($clean_phone, 0, 2) === '01') {
    $clean_phone = '2' . $clean_phone;
}
$wa_text = ($lang == 'en')
    ? "Hello " . $item['fullname'] . ", I'm interested in your item on Bizz&Buy: " . $item['title']
    : "مرحباً " . $item['fullname'] . "، أنا مهتم بالغرض المعروض على Bizz&Buy: " . $item['title'];
$wa_link = !empty($clean_phone) ? "https://wa.me/" . $clean_phone . "?text=" . urlencode($wa_text) : '';

// في التبرع المجاني: الشات والرسالة المباشرة يروحوا للإدمن مش لصاحب الغرض
$chat_target_id = ($is_free_donation && $admin_id > 0) ? $admin_id : $owner_id;
$chat_link = "messages.php?with=" . $chat_target_id;

$query_params = $_GET;
$query_params['lang'] = ($lang == 'ar') ? 'en' : 'ar';
$lang_switch_url = '?' . http_build_query($query_params);

$lbl_dashboard  = ($lang == 'en') ? 'Dashboard' : 'الرئيسية';
$lbl_my_items   = ($lang == 'en') ? 'My Items' : 'أغراضي';
$lbl_messages   = ($lang == 'en') ? 'Messages' : 'الرسائل';
$lbl_account    = ($lang == 'en') ? 'My Account' : 'حسابي';
$lbl_add_item   = ($lang == 'en') ? 'Add Item' : 'إضافة عرض';
$lbl_lang_btn   = ($lang == 'ar') ? 'English' : 'العربية';
$lbl_logout     = ($lang == 'en') ? 'Logout' : 'تسجيل الخروج';
$lbl_location   = ($lang == 'en') ? 'Location & Address' : 'الموقع والعنوان';
$lbl_map_btn    = ($lang == 'en') ? 'Open on Google Maps' : 'فتح الموقع في خرائط جوجل';
$lbl_specs      = ($lang == 'en') ? 'Specifications & Details' : 'المواصفات والتفاصيل';
$lbl_registered = ($lang == 'en') ? 'Registered Info' : 'بيانات التسجيل والإتاحة';
$lbl_back       = ($lang == 'en') ? 'Back' : 'رجوع';
$lbl_owner_hdr  = ($is_free_donation)
    ? (($lang == 'en') ? 'Donation via Admin' : 'التبرع عبر الأدمن')
    : (($lang == 'en') ? 'Owner & Contact' : 'صاحب الغرض والتواصل');
$lbl_wa_btn     = ($lang == 'en') ? 'Contact via WhatsApp' : 'تواصل عبر واتساب';
$lbl_chat_btn   = ($is_free_donation)
    ? (($lang == 'en') ? 'Chat with Admin' : 'مراسلة الأدمن في الشات')
    : (($lang == 'en') ? 'Open In-App Chat' : 'فتح شات داخل البرنامج');
$lbl_msg_hdr    = ($is_free_donation)
    ? (($lang == 'en') ? 'Message Admin About Donation' : 'إرسال رسالة للأدمن بخصوص التبرع')
    : (($lang == 'en') ? 'Send Direct Message' : 'إرسال رسالة مباشرة');
$lbl_msg_ph     = ($is_free_donation)
    ? (($lang == 'en') ? 'Write your message to the admin regarding this donation...' : 'اكتب رسالتك للأدمن بخصوص هذا التبرع...')
    : (($lang == 'en') ? 'Write your offer or question to the owner...' : 'اكتب عرضك أو استفسارك لصاحب الغرض...');
$lbl_send_btn   = ($lang == 'en') ? 'Send Message' : 'إرسال الرسالة';
$back_icon      = ($lang == 'en') ? 'fa-arrow-left' : 'fa-arrow-right';
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($item['title']); ?> — Bizz&amp;Buy</title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .details-hero-img {
            width: 100%;
            max-height: 410px;
            object-fit: cover;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .apple-card {
            background-color: rgba(15, 23, 42, 0.78) !important;
            color: #f8fafc !important;
        }

        .apple-card:hover {
            transform: none;
        }

        .bb-info-box {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.10);
            border-radius: 16px;
            padding: 14px 16px;
            color: #f1f5f9;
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

                <?php if (!empty($user_name)) { ?>
                    <span class="bb-user-chip">
                        <i class="fa-solid fa-circle-user text-info"></i>
                        <span><?php echo htmlspecialchars($user_name); ?></span>
                    </span>
                <?php } ?>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="dashboard.php" class="bb-nav-pill">
                    <i class="fa-solid fa-house text-info"></i>
                    <span><?php echo htmlspecialchars($lbl_dashboard); ?></span>
                </a>

                <a href="my-items.php" class="bb-nav-pill">
                    <i class="fa-solid fa-box-archive text-info"></i>
                    <span><?php echo htmlspecialchars($lbl_my_items); ?></span>
                </a>

                <a href="messages.php" class="bb-nav-pill position-relative">
                    <i class="fa-solid fa-envelope text-warning"></i>
                    <span><?php echo htmlspecialchars($lbl_messages); ?></span>
                    <?php if ($unread_count > 0) { ?>
                        <span class="badge rounded-pill bg-danger ms-1"><?php echo $unread_count; ?></span>
                    <?php } ?>
                </a>

                <a href="profile.php" class="bb-nav-pill">
                    <i class="fa-solid fa-user text-success"></i>
                    <span><?php echo htmlspecialchars($lbl_account); ?></span>
                </a>

                <a href="add-item.php" class="btn-apple-primary py-1 px-3 fs-6 d-inline-flex align-items-center gap-1">
                    <i class="fa-solid fa-plus"></i>
                    <span><?php echo htmlspecialchars($lbl_add_item); ?></span>
                </a>

                <a href="<?php echo htmlspecialchars($lang_switch_url); ?>" class="bb-lang-btn">
                    <i class="fa-solid fa-globe"></i>
                    <span><?php echo htmlspecialchars($lbl_lang_btn); ?></span>
                </a>

                <a href="logout.php" class="bb-logout-btn" title="<?php echo htmlspecialchars($lbl_logout); ?>">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 1080px;">

        <?php if (!empty($msg_success)) { ?>
            <div class="alert alert-success bg-dark text-success border-success text-center mb-4 rounded-4">
                <?php echo htmlspecialchars($msg_success); ?>
            </div>
        <?php } ?>

        <?php if (!empty($msg_error)) { ?>
            <div class="alert alert-danger bg-dark text-danger border-danger text-center mb-4 rounded-4">
                <?php echo htmlspecialchars($msg_error); ?>
            </div>
        <?php } ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="apple-card p-4 p-md-5 h-100">
                    <?php if (!empty($item['image'])) { ?>
                        <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" class="details-hero-img mb-4" alt="Item Image">
                    <?php } else { ?>
                        <div class="bg-dark text-light d-flex align-items-center justify-content-center details-hero-img mb-4" style="height: 280px;">
                            <i class="fa-solid fa-image fs-1 opacity-50"></i>
                        </div>
                    <?php } ?>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php if ($is_featured_item) { ?>
                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">
                                <i class="fa-solid fa-star me-1"></i>
                                <?php echo ($lang == 'en') ? 'Featured' : 'مميز'; ?>
                            </span>
                        <?php } ?>
                        <span class="badge bg-info bg-opacity-20 text-info border border-info border-opacity-40 px-3 py-2 rounded-pill">
                            <?php echo htmlspecialchars($display_type); ?>
                        </span>
                        <span class="badge bg-primary bg-opacity-20 text-info border border-info border-opacity-40 px-3 py-2 rounded-pill">
                            <?php
                            echo htmlspecialchars($display_cat);
                            if (!empty($display_sub)) {
                                echo ' / ' . htmlspecialchars($display_sub);
                            }
                            ?>
                        </span>
                        <span class="badge bg-<?php echo $status_color; ?> bg-opacity-20 text-<?php echo $status_color; ?> border border-<?php echo $status_color; ?> border-opacity-40 px-3 py-2 rounded-pill">
                            <?php echo htmlspecialchars($display_status); ?>
                        </span>
                    </div>

                    <h2 class="fw-bold text-white mb-3"><?php echo htmlspecialchars($item['title']); ?></h2>

                    <div class="bb-info-box mb-3">
                        <div class="text-info small fw-semibold mb-1">
                            <i class="fa-solid fa-align-right me-1"></i>
                            <?php echo ($lang == 'en') ? 'Description' : 'الوصف'; ?>
                        </div>
                        <div class="text-white lh-lg"><?php echo nl2br(htmlspecialchars($main_desc)); ?></div>
                    </div>

                    <?php if (!empty($extra_specs)) { ?>
                        <div class="bb-info-box mb-3">
                            <div class="text-info small fw-semibold mb-1">
                                <i class="fa-solid fa-microchip me-1"></i>
                                <?php echo htmlspecialchars($lbl_specs); ?>
                            </div>
                            <div class="text-white lh-lg"><?php echo nl2br(htmlspecialchars($extra_specs)); ?></div>
                        </div>
                    <?php } ?>

                    <div class="bb-info-box mb-3">
                        <div class="text-info small fw-semibold mb-2">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            <?php echo htmlspecialchars($lbl_registered); ?>
                        </div>
                        <div class="row g-2 small text-light">
                            <div class="col-sm-6">
                                <span class="text-info"><?php echo ($lang == 'en') ? 'Category:' : 'القسم:'; ?></span>
                                <span><?php echo htmlspecialchars($display_cat); ?></span>
                            </div>
                            <?php if (!empty($display_sub)) { ?>
                                <div class="col-sm-6">
                                    <span class="text-info"><?php echo ($lang == 'en') ? 'Subcategory:' : 'القسم الفرعي:'; ?></span>
                                    <span><?php echo htmlspecialchars($display_sub); ?></span>
                                </div>
                            <?php } ?>
                            <div class="col-sm-6">
                                <span class="text-info"><?php echo ($lang == 'en') ? 'Type:' : 'النوع:'; ?></span>
                                <span><?php echo htmlspecialchars($display_type); ?></span>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-info"><?php echo ($lang == 'en') ? 'Status:' : 'الحالة:'; ?></span>
                                <span><?php echo htmlspecialchars($display_status); ?></span>
                            </div>
                            <?php if (!empty($item['created_at'])) { ?>
                                <div class="col-12">
                                    <span class="text-info"><?php echo ($lang == 'en') ? 'Listed At:' : 'تاريخ الإضافة:'; ?></span>
                                    <span dir="ltr"><?php echo htmlspecialchars($item['created_at']); ?></span>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <?php if (!empty($clean_location) || !empty($map_url)) { ?>
                        <div class="bb-info-box mb-4">
                            <div class="text-warning small fw-semibold mb-1">
                                <i class="fa-solid fa-location-dot me-1"></i>
                                <?php echo htmlspecialchars($lbl_location); ?>
                            </div>
                            <?php if (!empty($clean_location)) { ?>
                                <div class="text-white fw-medium mb-2"><?php echo htmlspecialchars($clean_location); ?></div>
                            <?php } ?>
                            <?php if (!empty($map_url)) { ?>
                                <a href="<?php echo htmlspecialchars($map_url); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info">
                                    <i class="fa-solid fa-map-location-dot me-1"></i>
                                    <?php echo htmlspecialchars($lbl_map_btn); ?>
                                </a>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <a href="javascript:history.back();" class="bb-nav-pill">
                        <i class="fa-solid <?php echo $back_icon; ?>"></i>
                        <span><?php echo htmlspecialchars($lbl_back); ?></span>
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="apple-card p-4 mb-4">
                    <h5 class="fw-bold text-white mb-3">
                        <i class="fa-solid <?php echo $is_free_donation ? 'fa-user-shield text-warning' : 'fa-user-check text-info'; ?> me-2"></i>
                        <?php echo htmlspecialchars($lbl_owner_hdr); ?>
                    </h5>

                    <?php if ($is_free_donation) { ?>
                        <div class="mb-2 text-white fw-semibold">
                            <i class="fa-solid fa-shield-halved text-warning me-2"></i>
                            <?php echo htmlspecialchars($admin_name); ?>
                            <span class="badge bg-warning text-dark ms-1"><?php echo ($lang == 'en') ? 'Admin' : 'الأدمن'; ?></span>
                        </div>
                        <div class="mb-3 text-light small">
                            <?php echo ($lang == 'en')
                                ? 'For free donation items, contact and approval go through the admin first.'
                                : 'في عروض التبرع المجاني، يتم التواصل وطلب التبرع عبر الأدمن أولاً بعد إرفاق صورة الحالة المادية.'; ?>
                        </div>
                    <?php } else { ?>
                        <div class="mb-2 text-white fw-semibold">
                            <i class="fa-solid fa-user text-info me-2"></i>
                            <?php echo htmlspecialchars($item['fullname']); ?>
                        </div>

                        <?php if (!empty($item['phone'])) { ?>
                            <div class="mb-3 text-light small">
                                <i class="fa-solid fa-phone text-success me-2"></i>
                                <span dir="ltr"><?php echo htmlspecialchars($item['phone']); ?></span>
                            </div>
                        <?php } ?>
                    <?php } ?>

                    <?php if ($owner_id !== $user_id) { ?>
                        <div class="d-grid gap-2">
                            <?php if (!$is_free_donation && !empty($wa_link)) { ?>
                                <a href="<?php echo htmlspecialchars($wa_link); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success fw-semibold rounded-3 py-2">
                                    <i class="fa-brands fa-whatsapp me-2"></i>
                                    <?php echo htmlspecialchars($lbl_wa_btn); ?>
                                </a>
                            <?php } ?>

                            <a href="<?php echo htmlspecialchars($chat_link); ?>" class="btn btn-outline-info fw-semibold rounded-3 py-2">
                                <i class="fa-regular fa-comments me-2"></i>
                                <?php echo htmlspecialchars($lbl_chat_btn); ?>
                            </a>
                        </div>
                    <?php } ?>
                </div>

                <?php if ($is_free_donation && $owner_id !== $user_id) { ?>
                    <div class="apple-card p-4 mb-4 border border-warning border-opacity-50">
                        <h5 class="fw-bold text-white mb-2">
                            <i class="fa-solid fa-file-circle-plus text-warning me-2"></i>
                            <?php echo ($lang == 'en') ? 'Attach Document & Request Donation' : 'إضافة مستند وطلب التبرع'; ?>
                        </h5>
                        <p class="text-light small mb-3">
                            <?php echo ($lang == 'en')
                                ? 'Upload a photo/document of your financial situation to send to the admin. You cannot receive the donation until the admin approves.'
                                : 'ارفع صورة أو مستند يوضح حالتك المادية ليصل إلى الأدمن؛ لا يمكنك أخذ التبرع إلا بعد موافقة الأدمن.'; ?>
                        </p>

                        <?php if ($donation_req) {
                            $req_st = $donation_req['status'] ?? 'pending';
                            $st_badge_class = 'bg-warning text-dark';
                            $st_label = ($lang == 'en') ? 'Pending Admin Approval' : 'قيد مراجعة الأدمن';
                            if ($req_st === 'approved') {
                                $st_badge_class = 'bg-success text-white';
                                $st_label = ($lang == 'en') ? 'Approved by Admin' : 'موافق عليه من الأدمن';
                            } elseif ($req_st === 'rejected') {
                                $st_badge_class = 'bg-danger text-white';
                                $st_label = ($lang == 'en') ? 'Rejected by Admin' : 'مرفوض من الأدمن';
                            }
                        ?>
                            <div class="bb-info-box mb-3 small">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-info fw-semibold"><?php echo ($lang == 'en') ? 'Request Status:' : 'حالة طلبك:'; ?></span>
                                    <span class="badge <?php echo $st_badge_class; ?>"><?php echo htmlspecialchars($st_label); ?></span>
                                </div>
                                <?php if (!empty($donation_req['document_path'])) { ?>
                                    <div>
                                        <a href="<?php echo htmlspecialchars($donation_req['document_path']); ?>" target="_blank" class="text-info text-decoration-underline">
                                            <i class="fa-solid fa-paperclip me-1"></i>
                                            <?php echo ($lang == 'en') ? 'View Uploaded Document' : 'عرض المستند المرفق'; ?>
                                        </a>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>

                        <form method="POST" action="item-details.php?id=<?php echo $item_id; ?>" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label text-warning small fw-semibold">
                                    <?php echo ($lang == 'en') ? 'Financial Situation Document (Image / PDF)' : 'إضافة مستند (صورة الحالة المادية / PDF)'; ?>
                                </label>
                                <input type="file" name="financial_doc" class="form-control bg-dark text-white border-secondary" accept="image/*,.pdf" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-secondary small">
                                    <?php echo ($lang == 'en') ? 'Notes for Admin (Optional)' : 'ملاحظات إضافية للأدمن (اختياري)'; ?>
                                </label>
                                <textarea name="financial_notes" rows="2" class="form-control bg-dark text-white border-secondary" placeholder="<?php echo ($lang == 'en') ? 'Briefly explain your situation...' : 'اكتب توضيحاً مختصراً لحالتك المادية...'; ?>"></textarea>
                            </div>

                            <button type="submit" name="submit_donation_request" class="btn btn-warning text-dark w-100 py-2 fw-bold mb-2">
                                <i class="fa-solid fa-upload me-1"></i>
                                <?php echo ($lang == 'en') ? 'Send Document to Admin' : 'إرسال المستند للأدمن'; ?>
                            </button>
                        </form>

                        <form method="POST" action="item-details.php?id=<?php echo $item_id; ?>">
                            <?php if ($is_donation_approved) { ?>
                                <button type="submit" name="claim_donation" class="btn btn-success w-100 py-2 fw-bold">
                                    <i class="fa-solid fa-circle-check me-1"></i>
                                    <?php echo ($lang == 'en') ? 'Confirm Receiving Donation' : 'تأكيد استلام التبرع (موافق عليه)'; ?>
                                </button>
                            <?php } else { ?>
                                <button type="submit" name="claim_donation" class="btn btn-outline-secondary w-100 py-2 fw-semibold">
                                    <i class="fa-solid fa-lock me-1"></i>
                                    <?php echo ($lang == 'en') ? 'Receive Donation (Requires Admin Approval)' : 'أخذ التبرع (يتطلب موافقة الأدمن)'; ?>
                                </button>
                            <?php } ?>
                        </form>
                    </div>
                <?php } ?>

                <?php if ($owner_id !== $user_id) { ?>
                    <div class="apple-card p-4 mb-4">
                        <h5 class="fw-bold text-white mb-3">
                            <i class="fa-solid fa-paper-plane text-info me-2"></i>
                            <?php echo htmlspecialchars($lbl_msg_hdr); ?>
                        </h5>

                        <form method="POST" action="item-details.php?id=<?php echo $item_id; ?>">
                            <div class="mb-3">
                                <textarea name="message_text" rows="4" class="form-control bg-dark text-white border-secondary" placeholder="<?php echo htmlspecialchars($lbl_msg_ph); ?>" required></textarea>
                            </div>
                            <button type="submit" name="send_message" class="btn-apple-primary w-100 py-2 fw-bold">
                                <i class="fa-solid fa-paper-plane me-1"></i>
                                <?php echo htmlspecialchars($lbl_send_btn); ?>
                            </button>
                        </form>
                    </div>

                    <div class="apple-card p-4">
                        <h6 class="fw-bold text-white mb-2">
                            <i class="fa-solid fa-flag text-danger me-2"></i>
                            <?php echo ($lang == 'en') ? 'Report This Item' : 'إبلاغ عن هذا الغرض'; ?>
                        </h6>
                        <form method="POST" action="item-details.php?id=<?php echo $item_id; ?>">
                            <div class="mb-2">
                                <input type="text" name="report_reason" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="<?php echo ($lang == 'en') ? 'Reason (spam, misleading info...)' : 'سبب البلاغ (محتوى مخالف، بيانات غير صحيحة...)'; ?>" required>
                            </div>
                            <button type="submit" name="report_item" class="btn btn-sm btn-outline-danger w-100">
                                <?php echo ($lang == 'en') ? 'Submit Item Report' : 'إرسال بلاغ للإدارة'; ?>
                            </button>
                        </form>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

</body>
</html>