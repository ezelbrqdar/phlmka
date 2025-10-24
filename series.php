<?php
/**
 * CineStream - Series List Page
 * صفحة قائمة المسلسلات
 */

require_once dirname(__FILE__) . '/includes/config.php';

// الحصول على اللغة الحالية
$currentLanguage = $_GET['lang'] ?? $_SESSION['language'] ?? DEFAULT_LANGUAGE;
$_SESSION['language'] = $currentLanguage;

// تحديد اتجاه النص
$textDirection = ($currentLanguage === 'ar') ? 'rtl' : 'ltr';
$langClass = ($currentLanguage === 'ar') ? 'ar' : 'en';

// ملفات اللغة
$langFile = INCLUDES_PATH . '/lang/' . $currentLanguage . '.php';
if (file_exists($langFile)) {
    require_once $langFile;
} else {
    require_once INCLUDES_PATH . '/lang/en.php';
}

$db = getDB();

// الحصول على اللغة الحالية
$titleColumn = ($currentLanguage === 'ar') ? 'title_ar' : 'title_en';

// الحصول على المسلسلات
$page = $_GET['page'] ?? 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$stmt = $db->query("
    SELECT id, $titleColumn as title, poster_local, poster_url, rating, year_start, is_published
    FROM series
    WHERE is_published = 1
    ORDER BY created_at DESC
    LIMIT $offset, $perPage
");
$series = $stmt->fetchAll();

// عد إجمالي المسلسلات
$stmt = $db->query("SELECT COUNT(*) as count FROM series WHERE is_published = 1");
$totalSeries = $stmt->fetch()['count'];
$totalPages = ceil($totalSeries / $perPage);

?>
<!DOCTYPE html>
<html lang="<?php echo $currentLanguage; ?>" dir="<?php echo $textDirection; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['series'] ?? 'المسلسلات'; ?> - CineStream</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
</head>
<body class="<?php echo $langClass; ?>">
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-film"></i> CineStream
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
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/series.php">
                            <i class="fas fa-tv"></i> <?php echo $lang['series'] ?? 'المسلسلات'; ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Search Bar -->
    <div class="bg-dark py-3 border-bottom border-secondary">
        <div class="container-fluid">
            <form method="GET" action="<?php echo SITE_URL; ?>/search.php" class="d-flex gap-2">
                <input type="text" name="q" class="form-control" placeholder="<?php echo $lang['search'] ?? 'ابحث...'; ?>" required>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
    </div>
    
    <!-- Main Content -->
    <main class="py-4">
        <div class="container-fluid">
            <h1 class="section-title mb-4"><?php echo $lang['series'] ?? 'المسلسلات'; ?></h1>
            
            <?php if (!empty($series)): ?>
                <div class="row g-4">
                    <?php foreach ($series as $s): ?>
                        <div class="col-lg-2 col-md-3 col-sm-4 col-6">
                            <div class="movie-card">
                                <div class="movie-card-image">
                                    <img src="<?php echo $s['poster_local'] ? SITE_URL . '/uploads/posters/' . $s['poster_local'] : $s['poster_url']; ?>" 
                                         alt="<?php echo sanitizeOutput($s['title']); ?>"
                                         onerror="this.src='https://via.placeholder.com/300x450?text=No+Image'">
                                    <div class="movie-card-overlay">
                                        <a href="<?php echo SITE_URL; ?>/series.php?id=<?php echo $s['id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-play"></i> <?php echo $lang['watch_now'] ?? 'شاهد'; ?>
                                        </a>
                                    </div>
                                </div>
                                <div class="movie-card-body">
                                    <a href="<?php echo SITE_URL; ?>/series.php?id=<?php echo $s['id']; ?>" class="movie-card-title">
                                        <?php echo sanitizeOutput($s['title']); ?>
                                    </a>
                                    <div class="movie-card-meta">
                                        <i class="fas fa-calendar"></i> <?php echo $s['year_start'] ?? 'N/A'; ?>
                                    </div>
                                    <?php if ($s['rating']): ?>
                                        <div class="movie-card-rating">
                                            <span class="stars">
                                                <?php 
                                                $rating = $s['rating'];
                                                for ($i = 0; $i < floor($rating); $i++) {
                                                    echo '<i class="fas fa-star"></i>';
                                                }
                                                if ($rating - floor($rating) >= 0.5) {
                                                    echo '<i class="fas fa-star-half-alt"></i>';
                                                }
                                                ?>
                                            </span>
                                            <span><?php echo $rating; ?>/10</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo ($i === $page) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&lang=<?php echo $currentLanguage; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> <?php echo $lang['no_results'] ?? 'لا توجد مسلسلات'; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5 border-top border-secondary">
        <div class="container-fluid">
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> CineStream. <?php echo $lang['all_rights_reserved'] ?? 'جميع الحقوق محفوظة'; ?></p>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
