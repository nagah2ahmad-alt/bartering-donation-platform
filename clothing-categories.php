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

$type = isset($_GET['type']) ? $_GET['type'] : 'استبدال';
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قسم الملابس — تبادل وتبّرع</title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg sticky-top custom-navbar">
      <div class="container">
        <div class="d-flex align-items-center gap-2">
            <a href="dashboard.php" class="btn-apple-ghost">
                <i class="fa-solid fa-house me-1"></i> الرئيسية
            </a>
            <a href="javascript:history.back();" class="btn-apple-ghost">
                <i class="fa-solid fa-arrow-right me-1"></i> رجوع
            </a>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a class="navbar-brand text-white text-decoration-none fw-bold fs-4 d-flex align-items-center gap-2 m-0" href="dashboard.php">
              <span>تبادل وتبّرع</span>
              <span style="color: var(--color-apple-blue);">■</span>
            </a>
        </div>
      </div>
    </nav>

    <div class="container my-5" style="max-width: 900px;">
        
        <div class="text-center mb-5">
            <h2 class="fw-bold text-white mb-2">
                <i class="fa-solid fa-shirt text-info me-2"></i> تصنيفات قسم الملابس (<?php echo htmlspecialchars($type); ?>)
            </h2>
            <p class="text-secondary">اختر الفئة المستهدفة لتصفح الملابس المعروضة بدقة</p>
        </div>

        <div class="row g-4 justify-content-center">
            
            <div class="col-md-4">
                <a href="category-items.php?type=<?php echo urlencode($type); ?>&cat=ملابس&sub=رجالي" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3 text-info">
                        <i class="fa-solid fa-user-tie"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-0">ملابس رجالي</h5>
                </a>
            </div>

            <div class="col-md-4">
                <a href="category-items.php?type=<?php echo urlencode($type); ?>&cat=ملابس&sub=حريمي" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3" style="color: #ff3366;">
                        <i class="fa-solid fa-person-dress"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-0">ملابس حريمي</h5>
                </a>
            </div>

            <div class="col-md-4">
                <a href="category-items.php?type=<?php echo urlencode($type); ?>&cat=ملابس&sub=أطفال" class="apple-card h-100 text-decoration-none d-flex flex-column align-items-center justify-content-center p-4 text-center">
                    <div class="fs-1 mb-3" style="color: var(--color-vital-green);">
                        <i class="fa-solid fa-child"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-0">ملابس أطفال</h5>
                </a>
            </div>

        </div>

    </div>

</body>
</html>