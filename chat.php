<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'lang.php';
include 'db.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$receiver_id = isset($_GET['receiver_id']) ? intval($_GET['receiver_id']) : 0;
$item_id = isset($_GET['item_id']) ? intval($_GET['item_id']) : 0;

if ($receiver_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

// جلب معلومات الشخص الآخر (المستقبل)
$receiver_res = $conn->query("SELECT fullname FROM users WHERE id = $receiver_id");
$receiver_name = ($receiver_res && $receiver_res->num_rows > 0) ? $receiver_res->fetch_assoc()['fullname'] : 'مستخدم';

// جلب معلومات الغرض إن وُجد
$item_title = '';
if ($item_id > 0) {
    $item_res = $conn->query("SELECT title FROM items WHERE id = $item_id");
    if ($item_res && $item_res->num_rows > 0) {
        $item_title = $item_res->fetch_assoc()['title'];
    }
}

// جلب المحادثة بين الطرفين بخصوص هذا الغرض
$messages_sql = "SELECT * FROM messages 
                 WHERE (sender_id = $current_user_id AND receiver_id = $receiver_id) 
                    OR (sender_id = $receiver_id AND receiver_id = $current_user_id)";
if ($item_id > 0) {
    $messages_sql .= " AND item_id = $item_id";
}
$messages_sql .= " ORDER BY created_at ASC";
$messages_res = $conn->query($messages_sql);
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المحادثة مع <?php echo htmlspecialchars($receiver_name); ?> — تبادل وتبّرع</title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .chat-box {
            height: 400px;
            overflow-y: auto;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
        }
        .message-bubble {
            max-width: 75%;
            padding: 12px 16px;
            border-radius: 16px;
            margin-bottom: 15px;
            word-break: break-word;
        }
        .message-sent {
            background-color: var(--color-apple-blue);
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }
        .message-received {
            background-color: rgba(255, 255, 255, 0.08);
            color: white;
            margin-right: auto;
            border-bottom-left-radius: 4px;
        }
    </style>
</head>
<body>

    <!-- شريط التنقل العلوي -->
    <nav class="navbar navbar-expand-lg sticky-top custom-navbar">
      <div class="container">
        <div class="d-flex align-items-center gap-2">
            <a href="dashboard.php" class="btn-apple-ghost">
                <i class="fa-solid fa-house me-1"></i> الرئيسية
            </a>
            <?php if($item_id > 0): ?>
                <a href="item-details.php?id=<?php echo $item_id; ?>" class="btn-apple-ghost">
                    <i class="fa-solid fa-arrow-right me-1"></i> الغرض
                </a>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a class="navbar-brand text-white text-decoration-none fw-bold fs-4 d-flex align-items-center gap-2 m-0" href="dashboard.php">
              <span>تبادل وتبّرع</span>
              <span style="color: var(--color-apple-blue);">■</span>
            </a>
        </div>
      </div>
    </nav>

    <div class="container my-5" style="max-width: 800px;">
        
        <div class="apple-card p-4">
            <!-- رأس الشات -->
            <div class="border-bottom border-secondary border-opacity-25 pb-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h4 class="fw-bold text-white mb-1">
                        <i class="fa-solid fa-comments text-info me-2"></i> <?php echo htmlspecialchars($receiver_name); ?>
                    </h4>
                    <?php if(!empty($item_title)): ?>
                        <p class="text-secondary small mb-0">بخصوص الغرض: <span class="text-white fw-semibold"><?php echo htmlspecialchars($item_title); ?></span></p>
                    <?php endif; ?>
                </div>
                <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 px-3 py-2">
                    محادثة مباشرة
                </span>
            </div>

            <!-- صندوق عرض الرسائل -->
            <div class="chat-box mb-4 d-flex flex-column" id="chatContainer">
                <?php
                if ($messages_res && $messages_res->num_rows > 0) {
                    while ($msg = $messages_res->fetch_assoc()) {
                        $is_sent = ($msg['sender_id'] == $current_user_id);
                        $bubble_class = $is_sent ? 'message-sent' : 'message-received';
                ?>
                        <div class="message-bubble <?php echo $bubble_class; ?>">
                            <div class="mb-1"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                            <div class="text-end" style="font-size: 0.75rem; opacity: 0.7;">
                                <?php echo date('H:i', strtotime($msg['created_at'])); ?>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo '<div class="text-center text-secondary my-auto">لا توجد رسائل سابقة. ابدأ المحادثة الآن!</div>';
                }
                ?>
            </div>

            <!-- نموذج إرسال رسالة جديدة -->
            <form action="send-message.php" method="POST" class="d-flex gap-2">
                <input type="hidden" name="receiver_id" value="<?php echo $receiver_id; ?>">
                <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
                <input type="text" name="message" class="form-control bg-dark text-white border-secondary py-2 px-3" placeholder="اكتب رسالتك هنا..." required autocomplete="off">
                <button type="submit" class="btn-apple-primary px-4 py-2 fw-bold d-flex align-items-center gap-1">
                    <i class="fa-solid fa-paper-plane"></i> إرسال
                </button>
            </form>
        </div>

    </div>

    <script>
        // التمرير تلقائياً لآخر رسالة عند فتح الصفحة
        const chatBox = document.getElementById('chatContainer');
        chatBox.scrollTop = chatBox.scrollHeight;
    </script>
</body>
</html>