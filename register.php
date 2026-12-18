<?php
include 'db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = $conn->real_escape_string(trim($_POST['fullname']));
    $email    = $conn->real_escape_string(trim($_POST['email']));
    $phone    = $conn->real_escape_string(trim($_POST['phone']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // التحقق من عدم تكرار البريد الإلكتروني
    $check_email = "SELECT id FROM users WHERE email = '$email' LIMIT 1";
    $result = $conn->query($check_email);

    if ($result && $result->num_rows > 0) {
        $message = '<div class="alert alert-danger text-center rounded-4 border-0 py-2 small">هذا البريد الإلكتروني مسجل بالفعل!</div>';
    } else {
        // إدخال المستخدم الجديد في قاعدة البيانات
        $sql = "INSERT INTO users (fullname, email, phone, password) VALUES ('$fullname', '$email', '$phone', '$password')";
        
        if ($conn->query($sql) === TRUE) {
            header("Location: login.php?status=success");
            exit();
        } else {
            $message = '<div class="alert alert-danger text-center rounded-4 border-0 py-2 small">حدث خطأ أثناء التسجيل: ' . htmlspecialchars($conn->error) . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب جديد — Bizz&amp;Buy</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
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
            right: -90px;
            background: rgba(56, 189, 248, 0.22);
        }

        .glow-orb-2 {
            width: 460px;
            height: 460px;
            bottom: -120px;
            left: -100px;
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
            padding: 11px 18px;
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
                <span class="badge bg-info bg-opacity-20 text-info border border-info border-opacity-40 rounded-pill fs-6">تبادل وتبرع</span>
            </a>
            <div class="d-flex gap-2">
                <a href="login.php" class="mini-link">تسجيل الدخول</a>
            </div>
        </div>

        <div class="auth-wrapper">
            <div class="container">
                <div class="row align-items-center g-5">
                    <!-- جانب الشرح والجذب للمنصة -->
                    <div class="col-lg-7">
                        <div class="hero-badge">
                            <i class="fa-solid fa-rocket text-info"></i>
                            <span>انضم لمجتمع Bizz&amp;Buy في خطوة واحدة</span>
                        </div>

                        <h1 class="hero-title">
                            ابدأ رحلتك في <span>الاستبدال والتبرع الموثق</span>
                        </h1>

                        <p class="hero-desc">
                            سجّل حسابك مجاناً وخلّي أغراضك الزايدة تلاقي صاحبها الجديد؛ سواء عن طريق التبادل المباشر مع الأعضاء أو عبر التبرع المجاني المراجع إدارياً عشان يوصل لمستحقيه بأمان وشفافية تامة.
                        </p>

                        <div class="steps-strip">
                            <span class="step-chip"><span class="step-num">1</span> إنشاء حساب سريع</span>
                            <span class="step-chip"><span class="step-num">2</span> إضافة غرض أو طلب تبرع</span>
                            <span class="step-chip"><span class="step-num">3</span> متابعة فورية من الرسائل</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-info fs-5 mb-1"><i class="fa-solid fa-bolt"></i></div>
                                    <div class="fw-bold text-white small mb-1">نشر وإدارة سهلة</div>
                                    <div class="text-secondary small">تحكم في حالة أغراضك بين متاح ومحجوز في أي وقت.</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-success fs-5 mb-1"><i class="fa-solid fa-user-check"></i></div>
                                    <div class="fw-bold text-white small mb-1">مراجعة مستندات آمنة</div>
                                    <div class="text-secondary small">الإدارة تفحص المستندات وتعتمد التبرع قبل حجزه.</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-warning fs-5 mb-1"><i class="fa-solid fa-bell"></i></div>
                                    <div class="fw-bold text-white small mb-1">إشعارات ذكية</div>
                                    <div class="text-secondary small">اعرف فوراً لو تم قبول طلبك أو رفضه داخل الشات.</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="feature-pill-card">
                                    <div class="text-info fs-5 mb-1"><i class="fa-solid fa-seedling"></i></div>
                                    <div class="fw-bold text-white small mb-1">أثر مجتمعي حقيقي</div>
                                    <div class="text-secondary small">إعادة استخدام ذكية تقلل الهدر وتدعم الأسر المستحقة.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- كارت إنشاء الحساب -->
                    <div class="col-lg-5">
                        <div class="login-glass-card">
                            <div class="text-center mb-4">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 58px; height: 58px; background: rgba(56, 189, 248, 0.16); border: 1px solid rgba(56, 189, 248, 0.4);">
                                    <i class="fa-solid fa-user-plus text-info fs-4"></i>
                                </div>
                                <h3 class="fw-bold text-white mb-1">إنشاء حساب جديد</h3>
                                <p class="text-secondary small mb-0">انضم للمنصة وابدأ بالاستبدال أو التبرع في ثوانٍ</p>
                            </div>

                            <?php echo $message; ?>

                            <form action="register.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label text-light small">الاسم بالكامل</label>
                                    <input type="text" name="fullname" class="form-control form-control-dark rounded-pill" placeholder="أدخل اسمك" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-light small">البريد الإلكتروني</label>
                                    <input type="email" name="email" class="form-control form-control-dark rounded-pill" placeholder="name@example.com" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-light small">رقم الهاتف</label>
                                    <input type="tel" name="phone" class="form-control form-control-dark rounded-pill" placeholder="010xxxxxxxx" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label text-light small">كلمة المرور</label>
                                    <input type="password" name="password" class="form-control form-control-dark rounded-pill" placeholder="********" required>
                                </div>

                                <button type="submit" class="btn btn-hero-login w-100 rounded-pill mb-3">
                                    <i class="fa-solid fa-check-circle me-1"></i> إنشاء الحساب
                                </button>

                                <div class="text-center small">
                                    <span class="text-secondary">لديك حساب بالفعل؟</span>
                                    <a href="login.php" class="text-info fw-bold text-decoration-none">تسجيل الدخول</a>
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