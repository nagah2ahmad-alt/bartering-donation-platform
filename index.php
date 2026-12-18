<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة التبادل والتبرع</title>
    
    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">

    <!-- القائمة العلوية (Navbar) -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
      <div class="container">
        <a class="navbar-brand fw-bold fs-3" href="#">
          <i class="fa-solid fa-hand-holding-heart me-2"></i>تبادل وتبرّع
        </a>
        <div class="d-flex gap-2">
          <a href="#" class="btn btn-light text-success fw-bold rounded-pill">تسجيل الدخول</a>
        </div>
      </div>
    </nav>

    <!-- الواجهة الرئيسية (Hero Section) -->
    <div class="container text-center my-5 py-4">
        <h1 class="fw-bold display-5 text-dark mb-3">بدّل الأشياء التي لا تحتاجها.. أو تبرّع بها لمن يستحق</h1>
        <p class="lead text-muted mb-4">منصة واحدة تجمع بين التبادل والتكافل الاجتماعي بكل سهولة وبدون مقابل.</p>
        
        <div class="d-flex justify-content-center gap-3 mb-5">
            <a href="#" class="btn btn-success btn-lg px-4 rounded-pill shadow-sm">
                <i class="fa-solid fa-rotate me-2"></i>استبدل الآن
            </a>
            <a href="#" class="btn btn-outline-success btn-lg px-4 rounded-pill shadow-sm">
                <i class="fa-solid fa-heart me-2"></i>تبرّع الآن
            </a>
        </div>
    </div>

    <!-- قسم المعروضات والأغراض المتاحة -->
    <div class="container mb-5">
        <h3 class="fw-bold mb-4 text-dark text-center">أحدث الأغراض المضافة</h3>
        
        <div class="row g-4">
            
            <!-- كارت غرض 1 (تبادل) -->
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-3 overflow-hidden">
                    <img src="https://via.placeholder.com/400x250/e9ecef/6c757d?text=شاشة+كمبيوتر" class="card-img-top" alt="منتج">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2">استبدال</span>
                        <h5 class="card-title fw-bold">شاشة كمبيوتر 24 بوصة</h5>
                        <p class="card-text text-muted">شاشة بحالة ممتازة أود استبدالها بلابتوب قديم أو طابعة.</p>
                    </div>
                    <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center pb-3">
                        <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i>القاهرة</small>
                        <a href="#" class="btn btn-sm btn-outline-success rounded-pill px-3">التفاصيل</a>
                    </div>
                </div>
            </div>

            <!-- كارت غرض 2 (تبرع) -->
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-3 overflow-hidden">
                    <img src="https://via.placeholder.com/400x250/e9ecef/6c757d?text=مجموعة+كتب" class="card-img-top" alt="منتج">
                    <div class="card-body">
                        <span class="badge bg-success mb-2">تبرع مجاني</span>
                        <h5 class="card-title fw-bold">مجموعة كتب وبرمجة</h5>
                        <p class="card-text text-muted">مجموعة كتب جامعية في نظم المعلومات متوفرة للتبرع مجاناً.</p>
                    </div>
                    <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center pb-3">
                        <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i>الجيزة</small>
                        <a href="#" class="btn btn-sm btn-outline-success rounded-pill px-3">التفاصيل</a>
                    </div>
                </div>
            </div>

            <!-- كارت غرض 3 (تبادل) -->
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-3 overflow-hidden">
                    <img src="https://via.placeholder.com/400x250/e9ecef/6c757d?text=دراجة+هوائية" class="card-img-top" alt="منتج">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2">استبدال</span>
                        <h5 class="card-title fw-bold">دراجة هوائية مقاس 26</h5>
                        <p class="card-text text-muted">دراجة مستعملة بحالة جيدة جداً، يرغب المالك في تبديلها بساعة ذكية.</p>
                    </div>
                    <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center pb-3">
                        <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i>الإسكندرية</small>
                        <a href="#" class="btn btn-sm btn-outline-success rounded-pill px-3">التفاصيل</a>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>