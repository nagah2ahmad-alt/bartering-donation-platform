<?php
include 'lang.php';
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$cat = isset($_GET['cat']) ? $_GET['cat'] : 'ملابس منزلية';
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo translate_cat($cat); ?> - <?php echo __('brand'); ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <style>
        .custom-navbar { background: linear-gradient(135deg, #0d5c3a 0%, #198754 100%); }
        .sub-card {
            transition: all 0.3s ease-in-out;
            border: none;
            border-radius: 1rem;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            text-align: center;
            padding: 40px 20px;
            text-decoration: none;
            display: block;
        }
        .sub-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(25, 135, 84, 0.2);
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        .sub-icon {
            font-size: 3rem;
            color: #198754;
            margin-bottom: 15px;
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark custom-navbar shadow">
      <div class="container">
        <a class="navbar-brand fw-bold fs-3 animate__animated animate__fadeInLeft" href="dashboard.php">
          <i class="fa-solid fa-hand-holding-heart me-2 text-warning"></i><?php echo __('brand'); ?>
        </a>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <a href="donate-indoor.php" class="btn btn-light text-success btn-sm rounded-pill px-3 fw-bold"><?php echo ($lang == 'en') ? 'Back to Indoor' : 'العودة للتبرع الداخلي'; ?></a>
          
          <!-- زر تبديل اللغة مع الحفاظ على الفئة الحالية -->
          <?php if($lang == 'ar'): ?>
              <a href="?cat=<?php echo urlencode($cat); ?>&lang=en" class="btn btn-warning text-dark btn-sm rounded-pill px-3 fw-bold"><i class="fa-solid fa-globe me-1"></i> English</a>
          <?php else: ?>
              <a href="?cat=<?php echo urlencode($cat); ?>&lang=ar" class="btn btn-warning text-dark btn-sm rounded-pill px-3 fw-bold"><i class="fa-solid fa-globe me-1"></i> عربي</a>
          <?php endif; ?>

          <a href="#" onclick="confirmLogout(event)" class="btn btn-outline-light btn-sm rounded-pill px-3"><?php echo __('logout'); ?></a>
        </div>
      </div>
    </nav>

    <div class="container my-5" style="max-width: 800px;">
        <div class="text-center mb-5 animate__animated animate__fadeIn">
            <h2 class="fw-bold text-success mb-2">
                <i class="fa-solid fa-layer-group me-2"></i>
                <?php echo ($lang == 'en') ? 'Browse: ' . translate_cat($cat) : 'تصفح قسم: ' . htmlspecialchars($cat); ?>
            </h2>
            <p class="text-muted"><?php echo ($lang == 'en') ? 'Choose target sub-category (Men, Women, Kids)' : 'اختر الفئة المستهدفة (رجالي، حريمي، أطفال) لعرض المعروضات المناسبة'; ?></p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- رجالي -->
            <div class="col-md-4 animate__animated animate__fadeInUp">
                <a href="category-items.php?type=تبرع مجاني&cat=<?php echo urlencode($cat); ?>&sub=رجالي" class="sub-card">
                    <i class="fa-solid fa-user-tie sub-icon text-primary"></i>
                    <h5 class="fw-bold text-dark mb-0"><?php echo __('men'); ?></h5>
                </a>
            </div>

            <!-- حريمي -->
            <div class="col-md-4 animate__animated animate__fadeInUp">
                <a href="category-items.php?type=تبرع مجاني&cat=<?php echo urlencode($cat); ?>&sub=حريمي" class="sub-card">
                    <i class="fa-solid fa-person-dress sub-icon text-danger"></i>
                    <h5 class="fw-bold text-dark mb-0"><?php echo __('women'); ?></h5>
                </a>
            </div>

            <!-- أطفال -->
            <div class="col-md-4 animate__animated animate__fadeInUp">
                <a href="category-items.php?type=تبرع مجاني&cat=<?php echo urlencode($cat); ?>&sub=أطفال" class="sub-card">
                    <i class="fa-solid fa-child sub-icon text-warning"></i>
                    <h5 class="fw-bold text-dark mb-0"><?php echo __('kids'); ?></h5>
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmLogout(event) {
            event.preventDefault();
            Swal.fire({
                title: '<?php echo __('confirm_logout_title'); ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo __('yes_logout'); ?>',
                cancelButtonText: '<?php echo __('cancel'); ?>'
            }).then((result) => {
                if (result.isConfirmed) { window.location.href = 'logout.php'; }
            });
        }
    </script>
</body>
</html>