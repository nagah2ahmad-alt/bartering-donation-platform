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
$chat_with_id = isset($_GET['with']) ? intval($_GET['with']) : 0;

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

// التحقق من أعمدة جدول messages
$has_item_id = false;
$check_item_col = $conn->query("SHOW COLUMNS FROM messages LIKE 'item_id'");
if ($check_item_col && $check_item_col->num_rows > 0) {
    $has_item_id = true;
}

$has_is_read = false;
$check_read_col = $conn->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
if ($check_read_col && $check_read_col->num_rows > 0) {
    $has_is_read = true;
}

// دالة مساعدة لتحديد نوع رسالة التبرع وعرض شارة واضحة لها
function classifyDonationMessage($body, $itemType) {
    $text = (string)$body;
    $isDonationItem = (($itemType ?? '') === 'تبرع مجاني' || stripos((string)$itemType, 'donation') !== false);
    $hasDonationTag = (
        mb_strpos($text, 'تبرع') !== false ||
        stripos($text, 'donation') !== false ||
        mb_strpos($text, 'مستند') !== false ||
        mb_strpos($text, 'الحالة المادية') !== false
    );

    if (!$isDonationItem && !$hasDonationTag) {
        return null;
    }

    if (mb_strpos($text, 'موافقة الإدارة') !== false || mb_strpos($text, 'تمت موافقة') !== false) {
        return ['key' => 'approved', 'ar' => 'موافقة تبرع', 'en' => 'Donation Approved', 'badge' => 'bg-success text-white'];
    }
    if (mb_strpos($text, 'رفض طلب التبرع') !== false || mb_strpos($text, 'تم رفض') !== false) {
        return ['key' => 'rejected', 'ar' => 'رفض تبرع', 'en' => 'Donation Rejected', 'badge' => 'bg-danger text-white'];
    }
    if (mb_strpos($text, 'مرفق بصورة/مستند') !== false || mb_strpos($text, 'financial status document') !== false) {
        return ['key' => 'doc_request', 'ar' => 'طلب + مستند تبرع', 'en' => 'Donation + Doc', 'badge' => 'bg-warning text-dark'];
    }

    return ['key' => 'donation', 'ar' => 'تبرع مجاني', 'en' => 'Free Donation', 'badge' => 'bg-warning text-dark'];
}

$msg_success = '';
$msg_error = '';

// إرسال رسالة جديدة داخل الشات المفتوح أو للمستخدم المحدد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_chat_msg'])) {
    $target_id = isset($_POST['receiver_id']) && intval($_POST['receiver_id']) > 0
        ? intval($_POST['receiver_id'])
        : $chat_with_id;
    $item_id = intval($_POST['item_id'] ?? 0);
    $message_body = trim($conn->real_escape_string($_POST['message_body'] ?? ''));

    if ($target_id <= 0 || $target_id === $user_id) {
        $msg_error = ($lang == 'en') ? "Please choose a valid user to chat with." : "من فضلك اختر شخصاً لبدء المحادثة معه.";
    } elseif (empty($message_body)) {
        $msg_error = ($lang == 'en') ? "Please type your message." : "من فضلك اكتب رسالتك أولاً.";
    } else {
        if ($has_item_id && $item_id > 0) {
            $ins_sql = "INSERT INTO messages (sender_id, receiver_id, item_id, message, created_at) 
                        VALUES ('$user_id', '$target_id', '$item_id', '$message_body', NOW())";
        } else {
            $ins_sql = "INSERT INTO messages (sender_id, receiver_id, message, created_at) 
                        VALUES ('$user_id', '$target_id', '$message_body', NOW())";
        }

        if ($conn->query($ins_sql) === TRUE) {
            header("Location: messages.php?with=" . $target_id);
            exit();
        } else {
            $msg_error = ($lang == 'en') ? "Error sending message: " . $conn->error : "تعذر إرسال الرسالة: " . $conn->error;
        }
    }
}

// تعليم الرسائل الواردة من الشخص المفتوح شاته كمقروءة
if ($has_is_read && $chat_with_id > 0) {
    $conn->query("UPDATE messages SET is_read = 1 WHERE receiver_id = '$user_id' AND sender_id = '$chat_with_id' AND is_read = 0");
}

// جلب جميع الرسائل المتعلقة بالمستخدم لبناء قائمة المحادثات
if ($has_item_id) {
    $all_sql = "SELECT m.*, 
                       s.fullname AS sender_name, 
                       r.fullname AS receiver_name,
                       i.title AS item_title,
                       i.type AS item_type
                FROM messages m
                JOIN users s ON m.sender_id = s.id
                JOIN users r ON m.receiver_id = r.id
                LEFT JOIN items i ON m.item_id = i.id
                WHERE m.sender_id = '$user_id' OR m.receiver_id = '$user_id'
                ORDER BY m.id ASC";
} else {
    $all_sql = "SELECT m.*, 
                       s.fullname AS sender_name, 
                       r.fullname AS receiver_name,
                       NULL AS item_title,
                       NULL AS item_type
                FROM messages m
                JOIN users s ON m.sender_id = s.id
                JOIN users r ON m.receiver_id = r.id
                WHERE m.sender_id = '$user_id' OR m.receiver_id = '$user_id'
                ORDER BY m.id ASC";
}

$all_res = $conn->query($all_sql);
$conversations = [];
$thread_messages = [];

if ($all_res && $all_res->num_rows > 0) {
    while ($m = $all_res->fetch_assoc()) {
        $is_incoming = (intval($m['receiver_id']) === $user_id);
        $partner_id = $is_incoming ? intval($m['sender_id']) : intval($m['receiver_id']);
        $partner_name = $is_incoming ? $m['sender_name'] : $m['receiver_name'];
        $m_body = $m['message'] ?? ($m['body'] ?? '');
        $m_time = $m['created_at'] ?? '';
        $m_item_id = isset($m['item_id']) ? intval($m['item_id']) : 0;
        $m_item_title = $m['item_title'] ?? '';
        $m_item_type = $m['item_type'] ?? '';
        $is_unread_in = ($has_is_read && $is_incoming && isset($m['is_read']) && intval($m['is_read']) === 0);
        $donation_badge = classifyDonationMessage($m_body, $m_item_type);

        if (!isset($conversations[$partner_id])) {
            $conversations[$partner_id] = [
                'partner_id' => $partner_id,
                'partner_name' => $partner_name,
                'last_message' => $m_body,
                'last_time' => $m_time,
                'last_item_id' => $m_item_id,
                'last_item_title' => $m_item_title,
                'last_donation_badge' => $donation_badge,
                'unread_count' => 0
            ];
        }

        $conversations[$partner_id]['last_message'] = $m_body;
        $conversations[$partner_id]['last_time'] = $m_time;
        if ($donation_badge !== null) {
            $conversations[$partner_id]['last_donation_badge'] = $donation_badge;
        }
        if ($m_item_id > 0) {
            $conversations[$partner_id]['last_item_id'] = $m_item_id;
            $conversations[$partner_id]['last_item_title'] = $m_item_title;
        }
        if ($is_unread_in) {
            $conversations[$partner_id]['unread_count']++;
        }

        if ($chat_with_id > 0 && $partner_id === $chat_with_id) {
            $m['is_mine'] = (intval($m['sender_id']) === $user_id);
            $m['body_clean'] = $m_body;
            $m['item_id_clean'] = $m_item_id;
            $m['item_title_clean'] = $m_item_title;
            $m['donation_badge'] = $donation_badge;
            $thread_messages[] = $m;
        }
    }
}

// عكس ترتيب قائمة المحادثات ليظهر الأحدث في الأعلى
$conversations = array_reverse($conversations, true);

// جلب قائمة باقي المستخدمين لبدء محادثة جديدة
$other_users = [];
$u_all_q = $conn->query("SELECT id, fullname FROM users WHERE id != '$user_id' ORDER BY fullname ASC");
if ($u_all_q && $u_all_q->num_rows > 0) {
    while ($ou = $u_all_q->fetch_assoc()) {
        $other_users[intval($ou['id'])] = $ou['fullname'];
    }
}

$active_partner_name = '';
if ($chat_with_id > 0) {
    if (isset($conversations[$chat_with_id])) {
        $active_partner_name = $conversations[$chat_with_id]['partner_name'];
    } elseif (isset($other_users[$chat_with_id])) {
        $active_partner_name = $other_users[$chat_with_id];
    }
}

$active_item_id = ($chat_with_id > 0 && isset($conversations[$chat_with_id]))
    ? intval($conversations[$chat_with_id]['last_item_id'])
    : 0;

$txt_title = ($lang == 'en') ? 'Chat — Bizz&Buy' : 'الشات — Bizz&Buy';
$txt_chats_hdr = ($lang == 'en') ? 'Chats' : 'المحادثات';
$txt_no_chats = ($lang == 'en') ? 'No conversations yet.' : 'لا توجد محادثات بعد.';
$txt_pick_chat = ($lang == 'en') ? 'Select a person from the list to open your chat.' : 'اختر شخصاً من القائمة لفتح الشات بينك وبينه.';
$txt_msg_ph = ($lang == 'en') ? 'Write a message...' : 'اكتب رسالة...';
$txt_send_btn = ($lang == 'en') ? 'Send' : 'إرسال';
$txt_logout_title = ($lang == 'en') ? 'Logout' : 'تسجيل الخروج';
$txt_new_chat_lbl = ($lang == 'en') ? 'Start chat with:' : 'ابدأ شات مع:';
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($txt_title); ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .apple-card {
            background-color: rgba(14, 19, 32, 0.62) !important;
        }
        .apple-card:hover {
            transform: none;
        }
        .chat-list-box {
            max-height: 540px;
            overflow-y: auto;
        }
        .chat-person-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 14px;
            text-decoration: none;
            color: #f3f4f6;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.07);
            transition: all 0.2s ease;
        }
        .chat-person-row:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(56, 189, 248, 0.35);
            color: #ffffff;
        }
        .chat-person-row.active {
            background: rgba(0, 113, 227, 0.22);
            border-color: rgba(56, 189, 248, 0.55);
            color: #ffffff;
        }
        .wa-messages-area {
            height: 410px;
            overflow-y: auto;
            padding: 16px;
            border-radius: 18px;
            background: rgba(5, 8, 15, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.07);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .wa-bubble {
            max-width: 78%;
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 0.95rem;
            line-height: 1.5;
            word-break: break-word;
        }
        .wa-bubble.mine {
            align-self: flex-start;
            background: linear-gradient(135deg, #0071e3, #0284c7);
            color: #ffffff;
            border-bottom-start-radius: 4px;
        }
        .wa-bubble.theirs {
            align-self: flex-end;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #f9fafb;
            border-bottom-end-radius: 4px;
        }
        .wa-bubble.donation-msg {
            border-color: rgba(250, 204, 21, 0.55);
            box-shadow: 0 0 0 1px rgba(250, 204, 21, 0.15);
        }
        .wa-time {
            display: block;
            font-size: 0.72rem;
            opacity: 0.72;
            margin-top: 4px;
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

                <a href="my-items.php" class="bb-nav-pill">
                    <i class="fa-solid fa-box-archive text-info"></i>
                    <span><?php echo ($lang == 'en') ? 'My Items' : 'أغراضي'; ?></span>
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
                    <a href="?lang=en<?php echo ($chat_with_id > 0) ? '&with=' . $chat_with_id : ''; ?>" class="bb-lang-btn">
                        <i class="fa-solid fa-globe"></i>
                        <span>English</span>
                    </a>
                <?php else: ?>
                    <a href="?lang=ar<?php echo ($chat_with_id > 0) ? '&with=' . $chat_with_id : ''; ?>" class="bb-lang-btn">
                        <i class="fa-solid fa-globe"></i>
                        <span>العربية</span>
                    </a>
                <?php endif; ?>

                <a href="logout.php" class="bb-logout-btn" title="<?php echo htmlspecialchars($txt_logout_title); ?>">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-4" style="max-width: 1100px;">

        <?php if (!empty($msg_error)): ?>
            <div class="alert alert-danger bg-dark text-danger border-danger text-center mb-3 rounded-4">
                <?php echo htmlspecialchars($msg_error); ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- قائمة الأشخاص والرسائل الواردة -->
            <div class="col-lg-4">
                <div class="apple-card p-3 p-md-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-white mb-0">
                            <i class="fa-brands fa-whatsapp text-success me-1"></i>
                            <?php echo htmlspecialchars($txt_chats_hdr); ?>
                        </h5>
                        <span class="badge bg-info bg-opacity-15 text-info border border-info border-opacity-25">
                            <?php echo count($conversations); ?>
                        </span>
                    </div>

                    <?php if (!empty($other_users)): ?>
                        <div class="mb-3">
                            <label class="form-label text-secondary small mb-1"><?php echo htmlspecialchars($txt_new_chat_lbl); ?></label>
                            <select class="form-select form-select-sm bg-dark text-white border-secondary" onchange="if(this.value) window.location='messages.php?with=' + this.value;">
                                <option value=""><?php echo ($lang == 'en') ? 'Choose user...' : 'اختر مستخدماً...'; ?></option>
                                <?php foreach ($other_users as $uid_opt => $uname_opt): ?>
                                    <option value="<?php echo $uid_opt; ?>" <?php echo ($uid_opt === $chat_with_id) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($uname_opt); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="chat-list-box d-flex flex-column gap-2">
                        <?php if (!empty($conversations)): ?>
                            <?php foreach ($conversations as $conv):
                                $is_active = ($conv['partner_id'] === $chat_with_id);
                                $c_badge = $conv['last_donation_badge'] ?? null;
                            ?>
                                <a href="messages.php?with=<?php echo $conv['partner_id']; ?>" class="chat-person-row <?php echo $is_active ? 'active' : ''; ?>">
                                    <div class="overflow-hidden flex-grow-1">
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <strong class="text-white text-truncate">
                                                <i class="fa-solid fa-user-circle text-info me-1"></i>
                                                <?php echo htmlspecialchars($conv['partner_name']); ?>
                                            </strong>
                                            <div class="d-flex align-items-center gap-1">
                                                <?php if ($c_badge !== null): ?>
                                                    <span class="badge <?php echo htmlspecialchars($c_badge['badge']); ?>" style="font-size: 0.68rem;">
                                                        <?php echo htmlspecialchars(($lang == 'en') ? $c_badge['en'] : $c_badge['ar']); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($conv['unread_count'] > 0): ?>
                                                    <span class="badge rounded-pill bg-success"><?php echo $conv['unread_count']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="text-secondary small text-truncate mt-1">
                                            <?php echo htmlspecialchars($conv['last_message']); ?>
                                        </div>
                                        <?php if (!empty($conv['last_item_title'])): ?>
                                            <div class="text-info small mt-1" style="font-size: 0.74rem;">
                                                <i class="fa-solid fa-tag me-1"></i><?php echo htmlspecialchars($conv['last_item_title']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <i class="fa-solid <?php echo ($lang == 'en') ? 'fa-chevron-right' : 'fa-chevron-left'; ?> text-secondary small"></i>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-secondary small">
                                <?php echo htmlspecialchars($txt_no_chats); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- نافذة الشات الفردي مع الشخص المحدد -->
            <div class="col-lg-8">
                <div class="apple-card p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
                    <?php if ($chat_with_id > 0 && !empty($active_partner_name)): ?>
                        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom border-secondary border-opacity-25 flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="bb-user-chip">
                                    <i class="fa-solid fa-user text-info"></i>
                                    <span><?php echo htmlspecialchars($active_partner_name); ?></span>
                                </span>
                                <?php if ($active_item_id > 0 && !empty($conversations[$chat_with_id]['last_item_title'])): ?>
                                    <a href="item-details.php?id=<?php echo $active_item_id; ?>" class="badge bg-info bg-opacity-15 text-info text-decoration-none px-2 py-1">
                                        <i class="fa-solid fa-box me-1"></i>
                                        <?php echo htmlspecialchars($conversations[$chat_with_id]['last_item_title']); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="wa-messages-area mb-3" id="waThreadArea">
                            <?php if (!empty($thread_messages)): ?>
                                <?php foreach ($thread_messages as $tm):
                                    $b_class = $tm['is_mine'] ? 'mine' : 'theirs';
                                    $d_badge = $tm['donation_badge'] ?? null;
                                    if ($d_badge !== null) {
                                        $b_class .= ' donation-msg';
                                    }
                                ?>
                                    <div class="wa-bubble <?php echo $b_class; ?>">
                                        <?php if ($d_badge !== null || (!empty($tm['item_id_clean']) && !empty($tm['item_title_clean']))): ?>
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1 flex-wrap">
                                                <?php if ($d_badge !== null): ?>
                                                    <span class="badge <?php echo htmlspecialchars($d_badge['badge']); ?>" style="font-size: 0.7rem;">
                                                        <i class="fa-solid fa-hand-holding-heart me-1"></i>
                                                        <?php echo htmlspecialchars(($lang == 'en') ? $d_badge['en'] : $d_badge['ar']); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($tm['item_id_clean']) && !empty($tm['item_title_clean'])): ?>
                                                    <a href="item-details.php?id=<?php echo intval($tm['item_id_clean']); ?>" class="text-warning small text-decoration-underline" style="font-size: 0.75rem;">
                                                        <?php echo htmlspecialchars($tm['item_title_clean']); ?>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div><?php echo nl2br(htmlspecialchars($tm['body_clean'])); ?></div>
                                        <?php if (!empty($tm['created_at'])): ?>
                                            <span class="wa-time" dir="ltr"><?php echo htmlspecialchars($tm['created_at']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-secondary my-auto small">
                                    <?php echo ($lang == 'en') ? 'Send the first message to start chatting.' : 'أرسل أول رسالة لبدء المحادثة.'; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <form method="POST" action="messages.php?with=<?php echo $chat_with_id; ?>" class="d-flex gap-2">
                            <input type="hidden" name="receiver_id" value="<?php echo $chat_with_id; ?>">
                            <input type="hidden" name="item_id" value="<?php echo $active_item_id; ?>">
                            <input type="text" name="message_body" id="waMsgInput" class="form-control bg-dark text-white border-secondary rounded-pill px-4" placeholder="<?php echo htmlspecialchars($txt_msg_ph); ?>" autocomplete="off" required>
                            <button type="submit" name="send_chat_msg" class="btn-apple-primary px-4 rounded-pill">
                                <i class="fa-solid fa-paper-plane me-1"></i>
                                <span><?php echo htmlspecialchars($txt_send_btn); ?></span>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-5 my-auto text-secondary">
                            <i class="fa-regular fa-comments fs-1 mb-3 text-info opacity-75"></i>
                            <h5 class="text-white fw-bold mb-2"><?php echo htmlspecialchars($txt_chats_hdr); ?></h5>
                            <p class="mb-0 small"><?php echo htmlspecialchars($txt_pick_chat); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', function () {
            const area = document.getElementById('waThreadArea');
            if (area) {
                area.scrollTop = area.scrollHeight;
            }
            const input = document.getElementById('waMsgInput');
            if (input) {
                input.focus();
            }
        });
    </script>

</body>
</html>