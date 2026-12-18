<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تغيير اللغة وحفظها في الجلسة عند الضغط على زر اللغة
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = ($_GET['lang'] == 'en') ? 'en' : 'ar';
}

// تحديد اللغة الحالية للموقع (افتراضياً عربي)
$lang = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar';
$dir = ($lang == 'en') ? 'ltr' : 'rtl';
$bootstrap_css = ($lang == 'en') ? "https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" : "https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css";

// قاموس الترجمات الشامل لكل كلمات وأقسام المنصة
$translations = [
    'ar' => [
        'brand' => 'تبادل وتبرّع',
        'home' => 'الرئيسية',
        'profile' => 'حسابي',
        'logout' => 'تسجيل الخروج',
        'dashboard_title' => 'لوحة التحكم الرئيسية',
        'dashboard_desc' => 'اختر القسم الذي تريد استعراضه أو أضف عرضاً جديداً لمنصة التبادل والتبرع',
        'add_item' => 'إضافة عرض جديد',
        'total_items' => 'إجمالي المعروضات',
        'exchange_items' => 'أغراض الاستبدال',
        'donate_items' => 'أغراض التبرع المجاني',
        'exchange_section' => 'قسم الاستبدال فقط',
        'donate_section' => 'قسم التبرع المجاني فقط',
        'exchange_title' => 'قسم الاستبدال',
        'donate_title' => 'قسم التبرع المجاني',
        'indoor_donation' => 'التبرع من داخل المنزل',
        'outdoor_donation' => 'التبرع من خارج المنزل',
        'indoor_desc' => 'ملابس، أحذية، ومستلزمات منزلية متنوعة',
        'outdoor_desc' => 'أشياء وأغراض أخرى خارج نطاق المنزل',
        'clothes' => 'ملابس',
        'shoes' => 'أحذية',
        'mobiles' => 'أجهزة محمول',
        'laptops' => 'لابتوب',
        'household_tools' => 'أدوات منزلية',
        'bags' => 'شنط',
        'electrical_appliances' => 'أجهزة كهربائية',
        'other_items' => 'مستلزمات أخرى',
        'men' => 'رجالي',
        'women' => 'حريمي',
        'kids' => 'أطفال',
        'indoor_clothes' => 'ملابس منزلية',
        'indoor_shoes' => 'أحذية منزلية',
        'other_indoor' => 'مستلزمات منزلية أخرى',
        'outdoor_cat' => 'خارج المنزل',
        'cancel' => 'إلغاء',
        'save_changes' => 'حفظ التغييرات',
        'view' => 'عرض',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'no_items' => 'لا توجد أي أغراض معروضة في هذا القسم حتى الآن.',
        'confirm_logout_title' => 'هل تريد تسجيل الخروج؟',
        'yes_logout' => 'نعم، خروج',
        'category_label' => 'قسم: '
    ],
    'en' => [
        'brand' => 'Barter & Donate',
        'home' => 'Home',
        'profile' => 'My Account',
        'logout' => 'Logout',
        'dashboard_title' => 'Main Dashboard',
        'dashboard_desc' => 'Choose a section to browse or add a new item to the platform',
        'add_item' => 'Add New Item',
        'total_items' => 'Total Items',
        'exchange_items' => 'Exchange Items',
        'donate_items' => 'Free Donations',
        'exchange_section' => 'Exchange Section',
        'donate_section' => 'Free Donation Section',
        'exchange_title' => 'Exchange Section',
        'donate_title' => 'Free Donation Section',
        'indoor_donation' => 'Indoor Donation',
        'outdoor_donation' => 'Outdoor Donation',
        'indoor_desc' => 'Clothes, shoes, and various household items',
        'outdoor_desc' => 'Items and stuff outside the house scope',
        'clothes' => 'Clothes',
        'shoes' => 'Shoes',
        'mobiles' => 'Mobiles',
        'laptops' => 'Laptops',
        'household_tools' => 'Household Tools',
        'bags' => 'Bags',
        'electrical_appliances' => 'Electrical Appliances',
        'other_items' => 'Other Items',
        'men' => 'Men',
        'women' => 'Women',
        'kids' => 'Kids',
        'indoor_clothes' => 'Indoor Clothes',
        'indoor_shoes' => 'Indoor Shoes',
        'other_indoor' => 'Other Household Items',
        'outdoor_cat' => 'Outdoor',
        'cancel' => 'Cancel',
        'save_changes' => 'Save Changes',
        'view' => 'View',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'no_items' => 'No items available in this category yet.',
        'confirm_logout_title' => 'Do you want to logout?',
        'yes_logout' => 'Yes, logout',
        'category_label' => 'Category: '
    ]
];

// دالة جلب الترجمة
function __($key) {
    global $translations, $lang;
    return isset($translations[$lang][$key]) ? $translations[$lang][$key] : $key;
}

// دالة ذكية لترجمة أسماء الفئات والأقسام القادمة من الروابط أو القاعدة تلقائياً
function translate_cat($text) {
    global $lang;
    if ($lang == 'ar') return $text;
    
    $map = [
        'ملابس منزلية' => 'Indoor Clothes',
        'أحذية منزلية' => 'Indoor Shoes',
        'مستلزمات منزلية أخرى' => 'Other Household Items',
        'خارج المنزل' => 'Outdoor',
        'رجالي' => 'Men',
        'حريمي' => 'Women',
        'أطفال' => 'Kids',
        'ملابس' => 'Clothes',
        'أحذية' => 'Shoes',
        'أجهزة محمول' => 'Mobiles',
        'لابتوب' => 'Laptops',
        'أدوات منزلية' => 'Household Tools',
        'شنط' => 'Bags',
        'أجهزة كهربائية' => 'Electrical Appliances',
        'أشياء أخرى' => 'Other Items'
    ];
    
    return isset($map[$text]) ? $map[$text] : $text;
}
?>