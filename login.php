<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'lang.php';
include 'db.php';

$message = "";
$email_value = "";

$login_texts = [
    'ar' => [
        'page_title' => 'تسجيل الدخول — Bizz&Buy',
        'badge_type' => 'تبادل وتبرع',
        'register_btn' => 'إنشاء حساب جديد',
        'hero_badge' => 'أول منصة تجمع بين الاستبدال الذكي والتبرع المجاني الموثق',
        'hero_title_1' => 'اللي مش محتاجُه النهاردة..',
        'hero_title_2' => 'ممكن يغيّر يوم حد تاني',
        'hero_desc' => 'في <strong>Bizz&amp;Buy</strong> مش بنسيب الأغراض تتركن؛ تقدر تبدّل حاجتك بسهولة مع ناس قريبة منك، أو تتبرع بيها مجاناً تحت إشراف الإدارة اللي بتراجع مستندات الحالة المادية وتحجز الغرض للمستحق وتبعت إشعارات فورية في الشات.',
        'step_1' => 'اعرض أو اطلب غرضك',
        'step_2' => 'مراجعة وتنبيه لحظي',
        'step_3' => 'حجز وتسليم آمن',
        'f1_title' => 'استبدال مباشر ومرن',
        'f1_desc' => 'بدّل إلكترونياتك، كتبك، أو أثاثك بدون تكلفة شراء جديدة.',
        'f2_title' => 'تبرع مجاني بموافقة الإدارة',
        'f2_desc' => 'رفع مستند الحالة المادية ومراجعته لحماية خصوصية الجميع.',
        'f3_title' => 'محادثات وتنبيهات فورية',
        'f3_desc' => 'تمييز واضح لرسائل التبرع وقرارات القبول أو الرفض.',
        'f4_title' => 'حجز تلقائي يمنع التضارب',
        'f4_desc' => 'بمجرد اعتماد التبرع يتحول الغرض إلى محجوز تلقائياً.',
        'card_title' => 'تسجيل الدخول',
        'card_sub' => 'ادخل بحسابك وتابع أغراضك، رسائلك، وحالة طلبات التبرع',
        'email_label' => 'البريد الإلكتروني',
        'password_label' => 'كلمة المرور',
        'submit_btn' => 'دخول إلى المنصة',
        'no_account' => 'لسه معندكش حساب؟',
        'create_account' => 'ابدأ مجاناً الآن',
        'reg_success' => 'تم إنشاء الحساب بنجاح! يمكنك تسجيل الدخول الآن.',
        'banned' => 'تم حظر هذا الحساب من قِبل الإدارة.',
        'wrong_pass' => 'كلمة المرور غير صحيحة!',
        'email_not_found' => 'البريد الإلكتروني غير مسجل!'
    ],
    'en' => [
        'page_title' => 'Sign In — Bizz&Buy',
        'badge_type' => 'Exchange & Donate',
        'register_btn' => 'Create Account',
        'hero_badge' => 'Smart item exchange meets verified free donations',
        'hero_title_1' => 'What you no longer need..',
        'hero_title_2' => 'can change someone else’s day',
        'hero_desc' => 'On <strong>Bizz&amp;Buy</strong>, unused items don’t sit idle. Exchange items easily with people nearby, or donate them freely with admin document review, automatic reservation, and instant chat notifications.',
        'step_1' => 'List or request an item',
        'step_2' => 'Review & live alert',
        'step_3' => 'Reserved & safe handover',
        'f1_title' => 'Direct & Flexible Exchange',
        'f1_desc' => 'Swap electronics, books, or furniture without buying new.',
        'f2_title' => 'Admin-Verified Donations',
        'f2_desc' => 'Financial documents are reviewed to protect everyone’s privacy.',
        'f3_title' => 'Instant Chat & Alerts',
        'f3_desc' => 'Clear tags for donation messages, approvals, and rejections.',
        'f4_title' => 'Conflict-Free Reservation',
        'f4_desc' => 'Approved donations automatically mark the item as reserved.',
        'card_title' => 'Sign In',
        'card_sub' => 'Sign in to manage your items, messages, and donation requests',
        'email_label' => 'Email Address',
        'password_label' => 'Password',
        'submit_btn' => 'Sign In to Platform',
        'no_account' => 'Don’t have an account?',
        'create_account' => 'Start for free',
        'reg_success' => 'Account created successfully! You can sign in now.',
        'banned' => 'This account has been suspended by administration.',
        'wrong_pass' => 'Incorrect password!',
        'email_not_found' => 'Email address is not registered!'
    ]
];

$t = $login_texts[$lang] ?? $login_texts['ar'];

// إظهار رسالة نجاح إذا جاء من صفحة التسجيل
if (isset($_GET['status']) && $_GET['status'] == 'success') {
    $message = '<div class="alert alert-success text-center rounded-4 border-0 py-2 small">' . htmlspecialchars($t['reg_success']) . '</div>';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email_raw = trim($_POST['email']);
    $email_value = $email_raw;
    $email    = $conn->real_escape_string($email_raw);
    $password = $_POST['password'];

    // البحث عن المستخدم بالإيميل
    $sql = "SELECT * FROM users WHERE email = '$email' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // التحقق من حالة الحساب إذا كان محظوراً
        if (isset($user['status']) && $user['status'] === 'banned') {
            $message = '<div class="alert alert-danger text-center rounded-4 border-0 py-2 small">' . htmlspecialchars($t['banned']) . '</div>';
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['user_id']       = $user['id'];
            $_SESSION['user_fullname'] = $user['fullname'];
            $_SESSION['fullname']      = $user['fullname'];
            $_SESSION['role']          = !empty($user['role']) ? $user['role'] : 'user';

            if ($_SESSION['role'] === 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $message = '<div class="alert alert-danger text-center rounded-4 border-0 py-2 small">' . htmlspecialchars($t['wrong_pass']) . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger text-center rounded-4 border-0 py-2 small">' . htmlspecialchars($t['email_not_found']) . '</div>';
    }
}

$bootstrap_login_css = ($lang == 'en')
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css'
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css';
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($lang); ?>" dir="<?php echo htmlspecialchars($dir); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($t['page_title']); ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_login_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --bg-dark: #070b14;
            --card-glass: rgba(15, 23, 42, 0.74);
            --border-glass: rgba(255, 255, 255, 0.14);
            --accent-blue: #38bdf8;
            --accent-emerald: #10b981;
            --accent-violet: #a855f7;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background-color: var(--bg-dark);
            color: #f8fafc;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            position: relative;
            overflow-x: hidden;
            display: flex;
            align-items: center;
        }

        .wave-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
            background:
                radial-gradient(circle at 12% 20%, rgba(56, 189, 248, 0.22), transparent 45%),
                radial-gradient(circle at 86% 78%, rgba(16, 185, 129, 0.18), transparent 48%),
                radial-gradient(circle at 60% 18%, rgba(168, 85, 247, 0.15), transparent 45%),
                linear-gradient(160deg, #050811 0%, #0d1528 55%, #070b14 100%);
        }

        .wave-bg svg {
            position: absolute;
            width: 150%;
            height: 150%;
            top: -25%;
            left: -25%;
            opacity: 0.78;
        }

        .light-trail {
            stroke-dasharray: 260 940;
            animation: trailFlow 9s linear infinite;
            filter: drop-shadow(0 0 8px rgba(56, 189, 248, 0.65));
        }

        .light-trail-emerald {
            stroke-dasharray: 220 980;
            animation: trailFlowReverse 11s linear infinite;
            filter: drop-shadow(0 0 8px rgba(16, 185, 129, 0.65));
        }

        .light-trail-violet {
            stroke-dasharray: 180 1020;
            animation: trailFlow 13s linear infinite;
            animation-delay: -4s;
            filter: drop-shadow(0 0 9px rgba(168, 85, 247, 0.6));
        }

        .glow-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(95px);
            pointer-events: none;
            animation: orbPulse 8s ease-in-out infinite alternate;
        }

        .glow-orb-1 {
            width: 420px;
            height: 420px;
            top: 8%;
            inset-inline-end: -90px;
            background: rgba(56, 189, 248, 0.22);
        }

        .glow-orb-2 {
            width: 460px;
            height: 460px;
            bottom: -120px;
            inset-inline-start: -100px;
            background: rgba(16, 185, 129, 0.2);
            animation-delay: -3s;
        }

        @keyframes trailFlow {
            0% { stroke-dashoffset: 1200; }
            100% { stroke-dashoffset: 0; }
        }

        @keyframes trailFlowReverse {
            0% { stroke-dashoffset: 0; }
            100% { stroke-dashoffset: 1200; }
        }

        @keyframes orbPulse {
            0% { transform: scale(0.95) translateY(0); opacity: 0.7; }
            100% { transform: scale(1.12) translateY(-18px); opacity: 1; }
        }

        .auth-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            padding: 28px 0;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(56, 189, 248, 0.14);
            border: 1px solid rgba(56, 189, 248, 0.35);
            color: #e0f2fe;
            font-size: 0.85rem;
            margin-bottom: 16px;
        }

        .hero-title {
            font-size: clamp(2.15rem, 4vw, 3.35rem);
            font-weight: 800;
            line-height: 1.18;
            letter-spacing: -0.02em;
            color: #ffffff;
            margin-bottom: 14px;
        }

        .hero-title span {
            background: linear-gradient(90deg, #38bdf8, #34d399, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-desc {
            color: #cbd5e1;
            font-size: 1.04rem;
            line-height: 1.85;
            max-width: 600px;
            margin-bottom: 20px;
        }

        .steps-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 22px;
        }

        .step-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.11);
            font-size: 0.84rem;
            color: #f1f5f9;
        }

        .step-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.75rem;
            background: linear-gradient(135deg, #0284c7, #10b981);
            color: #fff;
        }

        .feature-pill-card {
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 14px 16px;
            height: 100%;
            transition: border-color 0.25s ease, transform 0.25s ease, box-shadow 0.25s ease;
        }

        .feature-pill-card:hover {
            border-color: rgba(56, 189, 248, 0.5);
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(2, 132, 199, 0.18);
        }

        .login-glass-card {
            background: var(--card-glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-glass);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 24px 65px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(56, 189, 248, 0.08);
        }

        .form-control-dark {
            background: rgba(2, 6, 23, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.28);
            color: #f8fafc;
            padding: 12px 18px;
        }

        .form-control-dark:focus {
            background: rgba(2, 6, 23, 0.9);
            border-color: var(--accent-blue);
            color: #ffffff;
            box-shadow: 0 0 0 0.2rem rgba(56, 189, 248, 0.2);
        }

        .form-control-dark::placeholder {
            color: #64748b;
        }

        .btn-hero-login {
            background: linear-gradient(135deg, #0284c7, #10b981);
            border: none;
            color: #ffffff;
            font-weight: 700;
            padding: 12px;
            transition: opacity 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-hero-login:hover {
            opacity: 0.97;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 26px rgba(16, 185, 129, 0.32);
        }

        .top-mini-nav {
            position: relative;
            z-index: 2;
            padding-top: 20px;
        }

        .mini-link {
            color: #e2e8f0;
            text-decoration: none;
            font-size: 0.9rem;
            padding: 6px 14px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.04);
            transition: all 0.2s ease;
        }

        .mini-link:hover {
            color: #ffffff;
            border-color: rgba(56, 189, 248, 0.55);
            box-shadow: 0 0 18px rgba(56, 189, 248, 0.22);
        }

        .lang-toggle-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #f3e8ff;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            padding: 6px 13px;
            border-radius: 999px;
            border: 1px solid rgba(168, 85, 247, 0.45);
            background: rgba(124, 58, 237, 0.22);
            transition: all 0.2s ease;
        }

        .lang-toggle-btn:hover {
            color: #ffffff;
            background: rgba(124, 58, 237, 0.36);
            border-color: rgba(192, 132, 252, 0.7);
        }
    </style>
</head>
<body>
    <div class="wave-bg" aria-hidden="true">
        <div class="glow-orb glow-orb-1"></div>
        <div class="glow-orb glow-orb-2"></div>
        <svg viewBox="0 0 1440 900" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
            <path d="M-80 620C210 380 490 770 820 510C1110 280 1280 430 1520 260" stroke="rgba(148,163,184,0.22)" stroke-width="1.3"/>
            <path d="M-80 670C250 440 520 820 860 565C1145 350 1310 485 1520 325" stroke="rgba(148,163,184,0.18)" stroke-width="1.1"/>
            <path d="M-80 240C250 110 520 430 860 220C1120 60 1320 180 1520 90" stroke="rgba(148,163,184,0.18)" stroke-width="1.1"/>

            <path class="light-trail" d="M-80 620C210 380 490 770 820 510C1110 280 1280 430 1520 260" stroke="url(#beamBlue)" stroke-width="3.2" stroke-linecap="round"/>
            <path class="light-trail-emerald" d="M-80 670C250 440 520 820 860 565C1145 350 1310 485 1520 325" stroke="url(#beamEmerald)" stroke-width="2.8" stroke-linecap="round"/>
            <path class="light-trail-violet" d="M-80 240C250 110 520 430 860 220C1120 60 1320 180 1520 90" stroke="url(#beamViolet)" stroke-width="2.6" stroke-linecap="round"/>

            <defs>
                <linearGradient id="beamBlue" x1="0" y1="0" x2="1440" y2="900" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#38bdf8" stop-opacity="0"/>
                    <stop offset="50%" stop-color="#38bdf8" stop-opacity="1"/>
                    <stop offset="100%" stop-color="#7dd3fc" stop-opacity="0"/>
                </linearGradient>
                <linearGradient id="beamEmerald" x1="1440" y1="0" x2="0" y2="900" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#10b981" stop-opacity="0"/>
                    <stop offset="50%" stop-color="#34d399" stop-opacity="1"/>
                    <stop offset="100%" stop-color="#10b981" stop-opacity="0"/>
                </linearGradient>
                <linearGradient id="beamViolet" x1="0" y1="900" x2="1440" y2="0" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#a855f7" stop-opacity="0"/>
                    <stop offset="50%" stop-color="#c084fc" stop-opacity="0.95"/>
                    <stop offset="100%" stop-color="#38bdf8" stop-opacity="0"/>
                </linearGradient>
            </defs>
        </svg>
    </div>

    <div class="w-100">
        <div class="container top-mini-nav d-flex justify-content-between align-items-center">
            <a href="login.php" class="text-white text-decoration-none fw-bold fs-5 d-flex align-items-center gap-2">
                <span>Bizz&amp;Buy</span>
                <span class="badge bg-info bg-opacity-20 text-info border border-info border-opacity-40 rounded-pill fs-6"><?php echo htmlspecialchars($t['badge_type']); ?></span>
            </a>
            <div class="d-flex gap-2 align-items-center">
                <?php if ($lang == 'ar'): ?>
                    <a href="?lang=en" class="lang-toggle-btn">
                        <i class="fa-solid fa-globe"></i>
                        <span>English</span>
                    </a>
                <?php else: ?>
                    <a href="?lang=ar" class="lang-toggle-btn">
                        <i class="fa-solid fa-globe"></i>
                        <span>العربية</span>
                    </a>
                <?php endif; ?>
                <a href="register.php" class="mini-link"><?php echo htmlspecialchars($t['register_btn']); ?></a>
            </div>
        </div>

        <div class="auth-wrapper">
            <div class="container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-7">
                        <div class="hero-badge">
                            <i class="fa-solid fa-sparkles text-info"></i>
                            <span><?php echo htmlspecialchars($t['hero_badge']); ?></span>
                        </div>

                        <h1 class="hero-title">
                            <?php echo htmlspecialchars($t['hero_title_1']); ?> <span><?php echo htmlspecialchars($t['hero_title_2']); ?></span>
                        </h1>

                        <p class="hero-desc">
                            <?php echo $t['hero_desc']; ?>
                        </p>

                        <div class="steps-strip">
                            <span class="step-chip"><span class="step-num">1</span> <?php echo htmlspecialchars($t['step_1']); ?></span>
                            <span class="step-chip"><span class="step-num">2</span> <?php echo htmlspecialchars($t['step_2']); ?></span>
                            <span class="step-chip"><span class="step-num">3</span> <?php echo htmlspecialchars($t['step_3']); ?></span>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-info fs-5 mb-1"><i class="fa-solid fa-repeat"></i></div>
                                    <div class="fw-bold text-white small mb-1"><?php echo htmlspecialchars($t['f1_title']); ?></div>
                                    <div class="text-secondary small"><?php echo htmlspecialchars($t['f1_desc']); ?></div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-success fs-5 mb-1"><i class="fa-solid fa-shield-heart"></i></div>
                                    <div class="fw-bold text-white small mb-1"><?php echo htmlspecialchars($t['f2_title']); ?></div>
                                    <div class="text-secondary small"><?php echo htmlspecialchars($t['f2_desc']); ?></div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-warning fs-5 mb-1"><i class="fa-solid fa-comments"></i></div>
                                    <div class="fw-bold text-white small mb-1"><?php echo htmlspecialchars($t['f3_title']); ?></div>
                                    <div class="text-secondary small"><?php echo htmlspecialchars($t['f3_desc']); ?></div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-info fs-5 mb-1"><i class="fa-solid fa-lock"></i></div>
                                    <div class="fw-bold text-white small mb-1"><?php echo htmlspecialchars($t['f4_title']); ?></div>
                                    <div class="text-secondary small"><?php echo htmlspecialchars($t['f4_desc']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="login-glass-card">
                            <div class="text-center mb-4">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 58px; height: 58px; background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(16, 185, 129, 0.4);">
                                    <i class="fa-solid fa-hand-holding-heart text-success fs-4"></i>
                                </div>
                                <h3 class="fw-bold text-white mb-1"><?php echo htmlspecialchars($t['card_title']); ?></h3>
                                <p class="text-secondary small mb-0"><?php echo htmlspecialchars($t['card_sub']); ?></p>
                            </div>

                            <?php echo $message; ?>

                            <form action="login.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label text-light small"><?php echo htmlspecialchars($t['email_label']); ?></label>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($email_value); ?>" class="form-control form-control-dark rounded-pill" placeholder="name@example.com" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label text-light small"><?php echo htmlspecialchars($t['password_label']); ?></label>
                                    <input type="password" name="password" class="form-control form-control-dark rounded-pill" placeholder="********" required>
                                </div>

                                <button type="submit" class="btn btn-hero-login w-100 rounded-pill mb-3">
                                    <i class="fa-solid fa-right-to-bracket me-1"></i> <?php echo htmlspecialchars($t['submit_btn']); ?>
                                </button>

                                <div class="text-center small">
                                    <span class="text-secondary"><?php echo htmlspecialchars($t['no_account']); ?></span>
                                    <a href="register.php" class="text-info fw-bold text-decoration-none"><?php echo htmlspecialchars($t['create_account']); ?></a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>