<?php
/**
 * CineStream - Header المشترك
 * يتم تضمينه في جميع صفحات الواجهة الأمامية
 */

require_once dirname(__FILE__) . '/config.php';

// الحصول على اللغة الحالية
$currentLanguage = $_GET['lang'] ?? $_SESSION['language'] ?? DEFAULT_LANGUAGE;
$_SESSION['language'] = $currentLanguage;

// تحديد اتجاه النص
$textDirection = ($currentLanguage === 'ar') ? 'rtl' : 'ltr';
$langClass = ($currentLanguage === 'ar') ? 'ar' : 'en';

// الحصول على إعدادات الموقع
$settings = getSiteSettings();
$siteTitle = $settings['site_title'] ?? SITE_TITLE;
$siteLogo = $settings['site_logo'] ?? '';
$sitePrimaryColor = $settings['primary_color'] ?? '#007bff';

// ملفات اللغة
$langFile = INCLUDES_PATH . '/lang/' . $currentLanguage . '.php';
if (file_exists($langFile)) {
    require_once $langFile;
} else {
    require_once INCLUDES_PATH . '/lang/en.php';
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLanguage; ?>" dir="<?php echo $textDirection; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?php echo sanitizeOutput($siteTitle); ?> - <?php echo $lang['site_name'] ?? 'CineStream'; ?></title>
    <meta name="description" content="<?php echo $lang['site_description'] ?? 'منصة متخصصة في عرض الأفلام والمسلسلات'; ?>">
    <meta name="theme-color" content="<?php echo $sitePrimaryColor; ?>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    
    <style>
        :root {
            --primary-color: <?php echo $sitePrimaryColor; ?>;
        }
        
        body {
            direction: <?php echo $textDirection; ?>;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>">
                <?php if ($siteLogo): ?>
                    <img src="<?php echo sanitizeOutput($siteLogo); ?>" alt="<?php echo sanitizeOutput($siteTitle); ?>" height="40">
                <?php else: ?>
                    <i class="fas fa-film"></i> <?php echo sanitizeOutput($siteTitle); ?>
                <?php endif; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>">
                            <i class="fas fa-home"></i> <?php echo $lang['home'] ?? 'الرئيسية'; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/movies.php">
                            <i class="fas fa-film"></i> <?php echo $lang['movies'] ?? 'الأفلام'; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/series.php">
                            <i class="fas fa-tv"></i> <?php echo $lang['series'] ?? 'المسلسلات'; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="langDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-globe"></i> <?php echo ($currentLanguage === 'ar') ? 'العربية' : 'English'; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="?lang=ar">العربية</a></li>
                            <li><a class="dropdown-item" href="?lang=en">English</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Search Bar -->
    <div class="bg-dark py-3 border-bottom border-secondary">
        <div class="container-fluid">
            <form method="GET" action="<?php echo SITE_URL; ?>/search.php" class="d-flex gap-2">
                <input type="text" name="q" class="form-control" placeholder="<?php echo $lang['search'] ?? 'ابحث عن فيلم أو مسلسل...'; ?>" required>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
    </div>
    
    <!-- Main Content -->
    <main class="py-4">
        <div class="container-fluid">

