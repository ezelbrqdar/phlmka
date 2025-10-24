<?php
/**
 * CineStream - Admin Logout
 * صفحة تسجيل الخروج
 */

require_once dirname(dirname(__FILE__)) . '/includes/config.php';

// التحقق من تسجيل الدخول
if (isAdminLoggedIn()) {
    $adminId = getCurrentAdminId();
    logActivity($adminId, 'logout', 'تسجيل خروج');
}

// حذف بيانات الجلسة
session_destroy();

// حذف ملف تعريف الارتباط
if (isset($_COOKIE['admin_remember'])) {
    setcookie('admin_remember', '', time() - 3600, '/');
}

// إعادة التوجيه إلى صفحة تسجيل الدخول
header('Location: ' . SITE_URL . '/admin/login.php?logout=1');
exit;
?>

