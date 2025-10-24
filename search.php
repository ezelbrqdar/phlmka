<?php
/**
 * CineStream - Search Page
 * صفحة البحث
 */

require_once dirname(__FILE__) . '/includes/config.php';

$currentLanguage = $_GET['lang'] ?? $_SESSION['language'] ?? DEFAULT_LANGUAGE;
$_SESSION['language'] = $currentLanguage;

$textDirection = ($currentLanguage === 'ar') ? 'rtl' : 'ltr';
$langClass = ($currentLanguage === 'ar') ? 'ar' : 'en';

$langFile = INCLUDES_PATH . '/lang/' . $currentLanguage . '.php';
if (file_exists($langFile)) {
    require_once $langFile;
} else {
    require_once INCLUDES_PATH . '/lang/en.php';
}

$db = getDB();
$query = $_GET['q'] ?? '';
$results = [];

if (!empty($query)) {
    $titleColumn = ($currentLanguage === 'ar') ? 'title_ar' : 'title_en';
    $searchTerm = '%' . $query . '%';
    
    // البحث في الأفلام
    $stmt = $db->prepare("
        SELECT id, $titleColumn as title, poster_local, poster_url, rating, year, 'movie' as type
        FROM movies
        WHERE ($titleColumn LIKE ? OR description_ar LIKE ? OR description_en LIKE ?)
        AND is_published = 1
        LIMIT 20
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $movieResults = $stmt->fetchAll();
    
    // البحث في المسلسلات
    $stmt = $db->prepare("
        SELECT id, $titleColumn as title, poster_local, poster_url, rating, year_start as year, 'series' as type
        FROM series
        WHERE ($titleColumn LIKE ? OR description_ar LIKE ? OR description_en LIKE ?)
        AND is_published = 1
        LIMIT 20
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $seriesResults = $stmt->fetchAll();
    
    $results = array_merge($movieResults, $seriesResults);
}

?>
<!DOCTYPE html>
<html lang="<?php echo $currentLanguage; ?>" dir="<?php echo $textDirection; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['search_results'] ?? 'نتائج البحث'; ?> - CineStream</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
</head>
<body class="<?php echo $langClass; ?>">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-film"></i> CineStream
            </a>
        </div>
    </nav>
    
    <main class="py-4">
        <div class="container-fluid">
            <h1 class="section-title mb-4">
                <i class="fas fa-search"></i> <?php echo $lang['search_results'] ?? 'نتائج البحث'; ?>
            </h1>
            
            <?php if (!empty($query)): ?>
                <p class="mb-4">
                    <?php echo $lang['search_query'] ?? 'البحث عن'; ?>: <strong><?php echo sanitizeOutput($query); ?></strong>
                </p>
                
                <?php if (!empty($results)): ?>
                    <div class="row g-4">
                        <?php foreach ($results as $result): ?>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6">
                                <div class="movie-card">
                                    <div class="movie-card-image">
                                        <img src="<?php echo $result['poster_local'] ? SITE_URL . '/uploads/posters/' . $result['poster_local'] : $result['poster_url']; ?>" 
                                             alt="<?php echo sanitizeOutput($result['title']); ?>"
                                             onerror="this.src='https://via.placeholder.com/300x450?text=No+Image'">
                                        <div class="movie-card-overlay">
                                            <a href="<?php echo SITE_URL; ?>/<?php echo $result['type']; ?>.php?id=<?php echo $result['id']; ?>" class="btn btn-primary">
                                                <i class="fas fa-play"></i> <?php echo $lang['watch_now'] ?? 'شاهد'; ?>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="movie-card-body">
                                        <a href="<?php echo SITE_URL; ?>/<?php echo $result['type']; ?>.php?id=<?php echo $result['id']; ?>" class="movie-card-title">
                                            <?php echo sanitizeOutput($result['title']); ?>
                                        </a>
                                        <div class="movie-card-meta">
                                            <i class="fas fa-calendar"></i> <?php echo $result['year'] ?? 'N/A'; ?>
                                            <span class="badge bg-info"><?php echo ($result['type'] === 'movie') ? $lang['movies'] : $lang['series']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <?php echo $lang['no_results'] ?? 'لا توجد نتائج'; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> يرجى إدخال كلمة البحث
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
