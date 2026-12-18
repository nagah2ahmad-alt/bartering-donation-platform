<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: profile.php");
    exit();
}

$item_id = $conn->real_escape_string($_GET['id']);
$user_id = $_SESSION['user_id'];

// جلب بيانات المنتج والتأكد أنه يخص المستخدم الحالي
$sql = "SELECT * FROM items WHERE id = '$item_id' AND user_id = '$user_id'";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    echo "<h3 style='text-align:center; margin-top:50px; font-family:Tahoma;'>عذراً، هذا الغرض غير موجود أو ليس لديك صلاحية لتعديله!</h3>";
    echo "<div style='text-align:center;'><a href='profile.php'>العودة لصفحة حسابي</a></div>";
    exit();
}

$item = $result->fetch_assoc();
$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $conn->real_escape_string($_POST['title']);
    $type = $conn->real_escape_string($_POST['type']);
    $category = $conn->real_escape_string($_POST['category']);
    $sub_category = isset($_POST['sub_category']) ? $conn->real_escape_string($_POST['sub_category']) : 'عام';
    $phone = $conn->real_escape_string($_POST['phone']);
    $city = $conn->real_escape_string($_POST['city']);
    $location_link = $conn->real_escape_string($_POST['location_link']);
    $description = $conn->real_escape_string($_POST['description']);

    // معالجة تحديث الصورة إذا تم رفع صورة جديدة
    $image_name = $item['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        $image_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "webp");

        if (in_array($image_ext, $allowed_extensions)) {
            $image_name = uniqid() . "_" . time() . "." . $image_ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $image_name);
        }
    }

    $update_sql = "UPDATE items SET title='$title', type='$type', category='$category', sub_category='$sub_category', phone='$phone', city='$city', location_link='$location_link', description='$description', image='$image_name' WHERE id='$item_id' AND user_id='$user_id'";

    if ($conn->query($update_sql) === TRUE) {
        $success = "تم تحديث بيانات العرض بنجاح!";
        // تحديث بيانات الغرض المعروضة في الفورم
        $item['title'] = $title;
        $item['type'] = $type;
        $item['category'] = $category;
        $item['sub_category'] = $sub_category;
        $item['phone'] = $phone;
        $item['city'] = $city;
        $item['location_link'] = $location_link;
        $item['description'] = $description;
        $item['image'] = $image_name;
    } else {
        $error = "حدث خطأ أثناء التحديث: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل العرض - منصة التبادل والتبرع</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .custom-navbar { background: linear-gradient(135deg, #0d5c3a 0%, #198754 100%); }
        .form-container { background: #ffffff; border-radius: 1.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.05); padding: 40px; }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark custom-navbar shadow">
      <div class="container">
        <a class="navbar-brand fw-bold fs-3" href="dashboard.php">
          <i class="fa-solid fa-hand-holding-heart me-2 text-warning"></i>تبادل وتبرّع
        </a>
        <div class="d-flex align-items-center gap-3">
          <a href="profile.php" class="btn btn-light text-success btn-sm rounded-pill px-3 fw-bold">حسابي</a>
          <a href="dashboard.php" class="btn btn-light text-success btn-sm rounded-pill px-3 fw-bold">الرئيسية</a>
        </div>
      </div>
    </nav>

    <div class="container my-5" style="max-width: 750px;">
        <div class="mb-4">
            <a href="profile.php" class="btn btn-outline-secondary rounded-pill px-4 btn-sm fw-bold">
                <i class="fa-solid fa-arrow-right me-1"></i> العودة لصفحة حسابي
            </a>
        </div>

        <div class="form-container">
            <div class="text-center mb-4">
                <h3 class="fw-bold text-success"><i class="fa-solid fa-pen-to-square me-2"></i>تعديل بيانات العرض</h3>
                <p class="text-muted small">قم بتحديث الحقول التي تريد تغييرها</p>
            </div>

            <?php if (!empty($success)): ?>
                <script>
                    window.addEventListener('DOMContentLoaded', () => {
                        Swal.fire({
                            title: 'تم التعديل!',
                            text: '<?php echo $success; ?>',
                            icon: 'success',
                            confirmButtonText: 'حسناً',
                            confirmButtonColor: '#198754'
                        }).then(() => {
                            window.location.href = 'profile.php';
                        });
                    });
                </script>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger rounded-4 text-center"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="edit-item.php?id=<?php echo $item_id; ?>" method="POST" enctype="multipart/form-data">
                
                <div class="mb-3">
                    <label class="form-label fw-bold">عنوان الغرض</label>
                    <input type="text" name="title" class="form-control rounded-pill py-2 px-3" value="<?php echo htmlspecialchars($item['title']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">نوع العرض</label>
                    <select name="type" class="form-select rounded-pill py-2 px-3" required>
                        <option value="استبدال" <?php if($item['type']=='استبدال') echo 'selected'; ?>>استبدال</option>
                        <option value="تبرع مجاني" <?php if($item['type']=='تبرع مجاني') echo 'selected'; ?>>تبرع مجاني</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">الفئة الرئيسية</label>
                    <input type="text" name="category" class="form-control rounded-pill py-2 px-3" value="<?php echo htmlspecialchars($item['category']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">التصنيف الفرعي</label>
                    <input type="text" name="sub_category" class="form-control rounded-pill py-2 px-3" value="<?php echo htmlspecialchars($item['sub_category']); ?>">
                </div>

                <!-- عرض الصورة الحالية -->
                <?php if(!empty($item['image'])): ?>
                    <div class="mb-3 text-center">
                        <label class="form-label fw-bold d-block">الصورة الحالية:</label>
                        <img src="uploads/<?php echo $item['image']; ?>" class="rounded-4 shadow-sm mb-2" style="max-height: 120px; object-fit: cover;">
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label fw-bold">تغيير صورة الغرض (اختياري)</label>
                    <input type="file" name="image" class="form-control rounded-pill py-2 px-3" accept="image/*">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">رقم الهاتف</label>
                    <input type="tel" name="phone" class="form-control rounded-pill py-2 px-3" value="<?php echo htmlspecialchars($item['phone']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">المدينة / المحافظة</label>
                    <input type="text" name="city" class="form-control rounded-pill py-2 px-3" value="<?php echo htmlspecialchars($item['city']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">رابط موقع الاستلام (Google Maps)</label>
                    <input type="url" name="location_link" class="form-control rounded-pill py-2 px-3" value="<?php echo htmlspecialchars($item['location_link']); ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">وصف الغرض وحالته</label>
                    <textarea name="description" rows="4" class="form-control rounded-4 p-3" required><?php echo htmlspecialchars($item['description']); ?></textarea>
                </div>

                <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold text-white fs-5 shadow-sm">
                    <i class="fa-solid fa-floppy-disk me-2"></i> حفظ التعديلات
                </button>

            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>