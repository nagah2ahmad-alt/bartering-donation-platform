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

// جلب اسم صاحب الحساب الحالي من قاعدة البيانات مباشرة بناءً على user_id
$user_name = '';
$u_q = $conn->query("SELECT fullname FROM users WHERE id = '$user_id' LIMIT 1");
if ($u_q && $u_q->num_rows > 0) {
    $u_row = $u_q->fetch_assoc();
    $user_name = $u_row['fullname'];
    $_SESSION['user_fullname'] = $user_name;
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

// جلب الأقسام المضافة من لوحة الإدارة (جدول categories)
$admin_categories = [];
$check_cats = $conn->query("SHOW TABLES LIKE 'categories'");
if ($check_cats && $check_cats->num_rows > 0) {
    $cat_q = $conn->query("SELECT name_ar, name_en, type FROM categories ORDER BY id DESC");
    if ($cat_q && $cat_q->num_rows > 0) {
        while ($c_row = $cat_q->fetch_assoc()) {
            $admin_categories[] = $c_row;
        }
    }
}

// التحقق من وجود عمود approval_status في جدول items
$has_approval_col = false;
$check_app = $conn->query("SHOW COLUMNS FROM items LIKE 'approval_status'");
if ($check_app && $check_app->num_rows > 0) {
    $has_approval_col = true;
}

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $conn->real_escape_string($_POST['title'] ?? '');
    $type = $conn->real_escape_string($_POST['type'] ?? '');
    $category = $conn->real_escape_string($_POST['category'] ?? '');

    // التعامل مع القسم الفرعي (سواء تم اختياره من القائمة أو كتابته)
    $raw_sub = trim($_POST['sub_category'] ?? '');
    $custom_sub = trim($_POST['custom_sub_category'] ?? '');
    if (($raw_sub === 'أخرى' || $raw_sub === 'Other') && $custom_sub !== '') {
        $sub_category = $conn->real_escape_string($custom_sub);
    } else {
        $sub_category = $conn->real_escape_string($raw_sub);
    }

    $governorate = $conn->real_escape_string(trim($_POST['governorate'] ?? ''));
    $map_link = $conn->real_escape_string(trim($_POST['map_link'] ?? ''));
    $full_location = $governorate . ' | رابط الخريطة: ' . $map_link;

    $raw_desc = trim($_POST['description'] ?? '');
    $raw_specs = trim($_POST['specifications'] ?? '');

    if (!empty($raw_specs)) {
        $specs_label = ($lang == 'en') ? 'Specifications:' : 'المواصفات:';
        $combined_desc = $raw_desc . "\n\n" . $specs_label . "\n" . $raw_specs;
    } else {
        $combined_desc = $raw_desc;
    }

    $description = $conn->real_escape_string($combined_desc);

    // معالجة رفع الصورة
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_name = uniqid('item_') . '.' . $image_ext;
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image_name);
    }

    if ($has_approval_col) {
        $insert_sql = "INSERT INTO items (user_id, title, type, category, sub_category, location, description, image, status, approval_status, created_at) 
                       VALUES ('$user_id', '$title', '$type', '$category', '$sub_category', '$full_location', '$description', '$image_name', 'متاح', 'approved', NOW())";
    } else {
        $insert_sql = "INSERT INTO items (user_id, title, type, category, sub_category, location, description, image, status, created_at) 
                       VALUES ('$user_id', '$title', '$type', '$category', '$sub_category', '$full_location', '$description', '$image_name', 'متاح', NOW())";
    }

    if ($conn->query($insert_sql) === TRUE) {
        $success_msg = ($lang == 'en') ? "Item added and published successfully!" : "تم إضافة الغرض ونشره بنجاح!";
    } else {
        $error_msg = ($lang == 'en') ? "Error while publishing: " . $conn->error : "حدث خطأ أثناء النشر: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($lang == 'en') ? 'Add New Item — Bizz&Buy' : 'إضافة عرض جديد — Bizz&Buy'; ?></title>
    <link rel="stylesheet" href="<?php echo $bootstrap_css; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .apple-card:hover {
            transform: none;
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

    <div class="container my-5" style="max-width: 800px;">

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success bg-dark text-success border-success text-center mb-4 rounded-4">
                <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger bg-dark text-danger border-danger text-center mb-4 rounded-4">
                <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <div class="apple-card p-4 p-md-5">
            <div class="text-center mb-4">
                <h3 class="fw-bold text-white mb-1"><?php echo ($lang == 'en') ? 'Publish a New Offer' : 'انشر عرضاً جديداً للمنصة'; ?></h3>
                <p class="text-secondary small"><?php echo ($lang == 'en') ? 'Fill in the details below to list your items for exchange or free donation easily.' : 'املأ التفاصيل أدناه لعرض أغراضك للاستبدال أو التبرع المجاني بكل سهولة.'; ?></p>
            </div>

            <form action="add-item.php" method="POST" enctype="multipart/form-data">

                <div class="mb-3">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Offer Title or Item Name' : 'عنوان العرض أو اسم الغرض'; ?></label>
                    <input type="text" name="title" class="form-control bg-dark text-white border-secondary py-2" placeholder="<?php echo ($lang == 'en') ? 'Example: Toshiba laptop in excellent condition' : 'مثال: لابتوب توشيبا بحالة ممتازة'; ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Offer Type' : 'نوع العرض'; ?></label>
                        <select id="typeSelect" name="type" class="form-select bg-dark text-white border-secondary py-2" onchange="updateCategoriesByType()" required>
                            <option value="استبدال"><?php echo ($lang == 'en') ? 'Exchange' : 'استبدال'; ?></option>
                            <option value="تبرع مجاني"><?php echo ($lang == 'en') ? 'Free Donation' : 'تبرع مجاني'; ?></option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Main Category' : 'القسم الرئيسي'; ?></label>
                        <select id="categorySelect" name="category" class="form-select bg-dark text-white border-secondary py-2" onchange="updateSubCategories()" required></select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Subcategory' : 'القسم الفرعي'; ?></label>
                    <select id="subCategorySelect" name="sub_category" class="form-select bg-dark text-white border-secondary py-2" onchange="checkCustomSub(this)" required></select>
                </div>

                <div class="mb-3 d-none" id="customSubDiv">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Enter Subcategory Manually' : 'اكتب القسم الفرعي يدوياً'; ?></label>
                    <input type="text" id="customSubInput" name="custom_sub_category" class="form-control bg-dark text-white border-secondary py-2" placeholder="<?php echo ($lang == 'en') ? 'Enter subcategory name...' : 'أدخل اسم القسم الفرعي...'; ?>">
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label text-secondary small mb-0"><?php echo ($lang == 'en') ? 'Location (Governorate & Map Link)' : 'الموقع الجغرافي (المحافظة ورابط الخريطة)'; ?></label>
                        <button type="button" onclick="getGoogleMapsLink()" class="btn btn-sm btn-outline-info py-0 px-2" style="font-size: 0.8rem;">
                            <i class="fa-solid fa-map-location-dot me-1"></i> <?php echo ($lang == 'en') ? 'Generate My Google Maps Link' : 'توليد رابط موقعي في جوجل مابس'; ?>
                        </button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <input type="text" name="governorate" class="form-control bg-dark text-white border-secondary py-2" placeholder="<?php echo ($lang == 'en') ? 'Governorate (e.g. Menoufia)' : 'المحافظة (مثال: المنوفية)'; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <input type="text" id="mapLinkInput" name="map_link" class="form-control bg-dark text-white border-secondary py-2" placeholder="<?php echo ($lang == 'en') ? 'Click generate button or paste link' : 'اضغط زر التوليد أو الصق رابط الخريطة'; ?>" required>
                        </div>
                    </div>
                    <small id="locationMsg" class="text-info d-block mt-1"></small>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Specifications (Optional)' : 'المواصفات الفنية أو التفاصيل الإضافية (اختياري)'; ?></label>
                    <textarea name="specifications" class="form-control bg-dark text-white border-secondary py-2" rows="2" placeholder="<?php echo ($lang == 'en') ? 'Example: Core i5, 8GB RAM, 256GB SSD, battery holds 3 hours...' : 'مثال: معالج Core i5، رامات 8 جيجا، SSD 256، بطارية ممتازة...'; ?>"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Detailed Item Description' : 'وصف الغرض بالتفصيل'; ?></label>
                    <textarea name="description" class="form-control bg-dark text-white border-secondary py-2" rows="4" placeholder="<?php echo ($lang == 'en') ? 'Write details about item condition and reason for offer...' : 'اكتب تفاصيل حالة الغرض وسبب العرض...'; ?>" required></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label text-secondary small"><?php echo ($lang == 'en') ? 'Item Image' : 'صورة الغرض'; ?></label>
                    <input type="file" name="image" class="form-control bg-dark text-white border-secondary py-2" accept="image/*" required>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn-apple-primary py-2 fw-bold">
                        <i class="fa-solid fa-plus me-2"></i> <?php echo ($lang == 'en') ? 'Publish Item Now' : 'نشر الغرض الآن'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const currentLang = "<?php echo $lang; ?>";
        const adminCategories = <?php echo json_encode($admin_categories, JSON_UNESCAPED_UNICODE); ?>;

        const categoriesByType = {
            "استبدال": [
                { val: "إلكترونيات", label: currentLang === 'en' ? "Electronics" : "إلكترونيات" },
                { val: "ملابس", label: currentLang === 'en' ? "Clothing" : "ملابس" },
                { val: "أثاث", label: currentLang === 'en' ? "Furniture" : "أثاث" },
                { val: "أدوات منزلية", label: currentLang === 'en' ? "Household Items" : "أدوات منزلية" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "تبرع مجاني": [
                // أقسام داخل المنزل (donate-indoor.php)
                { val: "ملابس", label: currentLang === 'en' ? "Clothing (Indoor)" : "ملابس (داخل المنزل)" },
                { val: "أحذية", label: currentLang === 'en' ? "Shoes (Indoor)" : "أحذية (داخل المنزل)" },
                { val: "شنط", label: currentLang === 'en' ? "Bags (Indoor)" : "شنط (داخل المنزل)" },
                { val: "أدوات منزلية", label: currentLang === 'en' ? "Household Items (Indoor)" : "أدوات منزلية (داخل المنزل)" },
                { val: "أجهزة كهربائية", label: currentLang === 'en' ? "Electrical Appliances (Indoor)" : "أجهزة كهربائية (داخل المنزل)" },
                { val: "أثاث", label: currentLang === 'en' ? "Furniture (Indoor)" : "أثاث (داخل المنزل)" },
                // أقسام خارج المنزل (donate-outdoor.php)
                { val: "أشجار ونباتات", label: currentLang === 'en' ? "Trees & Plants (Outdoor)" : "أشجار ونباتات (خارج المنزل)" },
                { val: "معدات وأدوات حديقة", label: currentLang === 'en' ? "Garden Tools & Equipment (Outdoor)" : "معدات وأدوات حديقة (خارج المنزل)" },
                { val: "أغراض ومستلزمات خارجية", label: currentLang === 'en' ? "Outdoor Gear & Supplies (Outdoor)" : "أغراض ومستلزمات خارجية (خارج المنزل)" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ]
        };

        // دمج الأقسام المضافة من لوحة الإدارة بدون تكرار
        if (Array.isArray(adminCategories) && adminCategories.length > 0) {
            adminCategories.forEach((cat) => {
                const arName = (cat.name_ar || '').trim();
                const enName = (cat.name_en || '').trim();
                if (!arName) return;

                const labelText = (currentLang === 'en' && enName) ? enName : arName;
                const entry = { val: arName, label: labelText };
                const targetTypes = (cat.type === 'الكل')
                    ? ["استبدال", "تبرع مجاني"]
                    : [cat.type];

                targetTypes.forEach((t) => {
                    if (categoriesByType[t]) {
                        const exists = categoriesByType[t].some((item) => item.val === arName);
                        if (!exists) {
                            const otherIdx = categoriesByType[t].findIndex((item) => item.val === "أخرى");
                            if (otherIdx !== -1) {
                                categoriesByType[t].splice(otherIdx, 0, entry);
                            } else {
                                categoriesByType[t].push(entry);
                            }
                        }
                    }
                });
            });
        }

        const subCategoriesData = {
            "إلكترونيات": [
                { val: "هواتف ذكية", label: currentLang === 'en' ? "Smartphones" : "هواتف ذكية" },
                { val: "لابتوب وأجهزة كمبيوتر", label: currentLang === 'en' ? "Laptops & Computers" : "لابتوب وأجهزة كمبيوتر" },
                { val: "شاشات وتلفزيونات", label: currentLang === 'en' ? "Monitors & TVs" : "شاشات وتلفزيونات" },
                { val: "كاميرات التصوير", label: currentLang === 'en' ? "Cameras" : "كاميرات التصوير" },
                { val: "ألعاب فيديو وملحقاتها", label: currentLang === 'en' ? "Video Games & Accessories" : "ألعاب فيديو وملحقاتها" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "ملابس": [
                { val: "رجالي", label: currentLang === 'en' ? "Men" : "رجالي" },
                { val: "حريمي", label: currentLang === 'en' ? "Women" : "حريمي" },
                { val: "أطفال", label: currentLang === 'en' ? "Kids" : "أطفال" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "أحذية": [
                { val: "رجالي", label: currentLang === 'en' ? "Men" : "رجالي" },
                { val: "حريمي", label: currentLang === 'en' ? "Women" : "حريمي" },
                { val: "أطفال", label: currentLang === 'en' ? "Kids" : "أطفال" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "شنط": [
                { val: "رجالي", label: currentLang === 'en' ? "Men" : "رجالي" },
                { val: "حريمي", label: currentLang === 'en' ? "Women" : "حريمي" },
                { val: "أطفال", label: currentLang === 'en' ? "Kids" : "أطفال" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "أثاث": [
                { val: "غرف نوم ومعيشة", label: currentLang === 'en' ? "Bedroom & Living Room" : "غرف نوم ومعيشة" },
                { val: "مكاتب وكراسي", label: currentLang === 'en' ? "Desks & Chairs" : "مكاتب وكراسي" },
                { val: "سجاد ومفروشات", label: currentLang === 'en' ? "Carpets & Rugs" : "سجاد ومفروشات" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "أدوات منزلية": [
                { val: "أجهزة مطبخ", label: currentLang === 'en' ? "Kitchen Appliances" : "أجهزة مطبخ" },
                { val: "أواني وأدوات طعام", label: currentLang === 'en' ? "Cookware & Tableware" : "أواني وأدوات طعام" },
                { val: "ديكور منزلي", label: currentLang === 'en' ? "Home Decor" : "ديكور منزلي" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "أجهزة كهربائية": [
                { val: "عام", label: currentLang === 'en' ? "General" : "عام" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "أشجار ونباتات": [
                { val: "عام", label: currentLang === 'en' ? "General" : "عام" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "معدات وأدوات حديقة": [
                { val: "عام", label: currentLang === 'en' ? "General" : "عام" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "أغراض ومستلزمات خارجية": [
                { val: "عام", label: currentLang === 'en' ? "General" : "عام" },
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ],
            "أخرى": [
                { val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }
            ]
        };

        function updateCategoriesByType() {
            const typeSelect = document.getElementById("typeSelect");
            const categorySelect = document.getElementById("categorySelect");
            const selectedType = typeSelect.value;
            const list = categoriesByType[selectedType] || categoriesByType["استبدال"];

            categorySelect.innerHTML = "";
            list.forEach((item) => {
                const option = document.createElement("option");
                option.value = item.val;
                option.textContent = item.label;
                categorySelect.appendChild(option);
            });

            updateSubCategories();
        }

        function updateSubCategories() {
            const categorySelect = document.getElementById("categorySelect");
            const subCategorySelect = document.getElementById("subCategorySelect");
            const selectedCategory = categorySelect.value;
            const subs = subCategoriesData[selectedCategory] || [{ val: "أخرى", label: currentLang === 'en' ? "Other" : "أخرى" }];

            subCategorySelect.innerHTML = "";
            subs.forEach((sub) => {
                const option = document.createElement("option");
                option.value = sub.val;
                option.textContent = sub.label;
                subCategorySelect.appendChild(option);
            });

            checkCustomSub(subCategorySelect);
        }

        function checkCustomSub(selectEl) {
            const customDiv = document.getElementById("customSubDiv");
            const customInput = document.getElementById("customSubInput");
            if (selectEl.value === "أخرى" || selectEl.value === "Other") {
                customDiv.classList.remove("d-none");
            } else {
                customDiv.classList.add("d-none");
                customInput.value = "";
            }
        }

        function getGoogleMapsLink() {
            const mapInput = document.getElementById("mapLinkInput");
            const msgEl = document.getElementById("locationMsg");

            if (!navigator.geolocation) {
                msgEl.textContent = currentLang === 'en'
                    ? "Your browser does not support geolocation. You can paste a Google Maps link manually."
                    : "المتصفح لا يدعم تحديد الموقع تلقائياً؛ يمكنك لصق رابط جوجل مابس يدوياً.";
                return;
            }

            msgEl.textContent = currentLang === 'en' ? "Detecting your location..." : "جاري تحديد موقعك...";

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const lat = position.coords.latitude.toFixed(6);
                    const lng = position.coords.longitude.toFixed(6);
                    mapInput.value = "https://www.google.com/maps?q=" + lat + "," + lng;
                    msgEl.textContent = currentLang === 'en'
                        ? "Google Maps link generated successfully."
                        : "تم توليد رابط الموقع في جوجل مابس بنجاح.";
                },
                function () {
                    msgEl.textContent = currentLang === 'en'
                        ? "Location permission denied or unavailable. Please allow location access in browser or paste the link manually."
                        : "تعذر الوصول للموقع تلقائياً؛ فعّل صلاحية الموقع من المتصفح أو الصق رابط الخريطة يدوياً.";
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        // تشغيل تعبئة الأقسام عند فتح الصفحة
        updateCategoriesByType();
    </script>
</body>
</html>