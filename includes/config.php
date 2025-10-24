<?php
/**
 * CineStream - نظام إدارة الأفلام والمسلسلات
 * ملف الإعدادات الرئيسي
 * 
 * يحتوي على إعدادات قاعدة البيانات والثوابت العامة
 */

// تحديد المسار الأساسي للموقع
define('BASE_PATH', dirname(dirname(__FILE__)));
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('ADMIN_PATH', BASE_PATH . '/admin');
define('UPLOADS_PATH', BASE_PATH . '/uploads');
define('POSTERS_PATH', UPLOADS_PATH . '/posters');
define('LIB_PATH', BASE_PATH . '/lib');

// إعدادات قاعدة البيانات (سيتم ملؤها من صفحة التثبيت)
// يتم تضمين ملف config.php الذي يحتوي على الثوابت بعد التثبيت
if (!defined('DB_HOST')) {
    // إعدادات وهمية لمنع الأخطاء قبل التثبيت
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'cinestream_install');
}

// إعدادات الموقع
if (!defined('SITE_TITLE')) {
    define('SITE_TITLE', 'CineStream');
}
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$uri = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
define('SITE_URL', $protocol . '://' . $host . $uri);
define('ADMIN_URL', SITE_URL . '/admin');

// إعدادات الأمان
define('SESSION_TIMEOUT', 3600); // ساعة واحدة
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// إعدادات API
if (!defined('OMDB_API_KEY')) {
    define('OMDB_API_KEY', getenv('OMDB_API_KEY') ?: '');
}
if (!defined('TMDB_API_KEY')) {
    define('TMDB_API_KEY', getenv('TMDB_API_KEY') ?: '');
}

// اللغة الافتراضية
if (!defined('DEFAULT_LANGUAGE')) {
    define('DEFAULT_LANGUAGE', 'ar'); // ar أو en
}

// إعدادات الصفحات
define('ITEMS_PER_PAGE', 12);

// بدء جلسة العمل
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// دالة للحصول على إعدادات الموقع من قاعدة البيانات
function getSiteSettings() {
    static $settings = null;
    
    if ($settings === null) {
        try {
            $db = getDB();
            $stmt = $db->query("SELECT * FROM settings LIMIT 1");
            $settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            $settings = [];
        }
    }
    
    return $settings;
}

// دالة للحصول على اتصال قاعدة البيانات
function getDB() {
    static $db = null;
    
    if ($db === null) {
        // التحقق من وجود ثوابت قاعدة البيانات
        if (DB_NAME === 'cinestream_install') {
            // إذا كانت الإعدادات هي الإعدادات الوهمية، هذا يعني أن النظام غير مثبت بعد
            throw new Exception("لم يتم إعداد قاعدة البيانات. يرجى تشغيل معالج التثبيت.");
        }
        
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $db = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die('خطأ في الاتصال بقاعدة البيانات: ' . htmlspecialchars($e->getMessage()));
        }
    }
    
    return $db;
}

// دالة للتحقق من تسجيل دخول المدير
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// دالة للحصول على معرف المدير الحالي
function getCurrentAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

// دالة لتسجيل الخروج
function logoutAdmin() {
    session_destroy();
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}

// دالة لتطهير المخرجات (منع XSS)
function sanitizeOutput($data) {
    if (is_array($data)) {
        return array_map('sanitizeOutput', $data);
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// دالة للتحقق من صحة البريد الإلكتروني
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// دالة لتوليد slug من النص
function generateSlug($text, $language = 'en') {
    if ($language === 'ar') {
        // للعربية: استخدم النص كما هو مع استبدال المسافات بـ -
        $slug = trim($text);
        $slug = str_replace(' ', '-', $slug);
        $slug = preg_replace('/[^ا-ي0-9\-]/u', '', $slug);
    } else {
        // للإنجليزية: تحويل إلى lowercase وإزالة الأحرف غير المسموحة
        $slug = strtolower($text);
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
    }
    return trim($slug, '-');
}

// دالة لتسجيل الأنشطة
function logActivity($adminId, $action, $details = '') {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO activity_logs (admin_id, action, details, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$adminId, $action, $details]);
    } catch (Exception $e) {
        // تجاهل الأخطاء في التسجيل
    }
}
?>

