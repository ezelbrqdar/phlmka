<?php
/**
 * CineStream - Movie Detail Page
 * صفحة تفاصيل الفيلم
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
$movieId = $_GET['id'] ?? null;

if (!$movieId) {
    header('HTTP/1.0 404 Not Found');
    die($lang['not_found'] ?? 'الصفحة غير موجودة');
}

// الحصول على بيانات الفيلم
$titleColumn = ($currentLanguage === 'ar') ? 'title_ar' : 'title_en';
$descColumn = ($currentLanguage === 'ar') ? 'description_ar' : 'description_en';
$directorColumn = ($currentLanguage === 'ar') ? 'director_ar' : 'director_en';
$actorsColumn = ($currentLanguage === 'ar') ? 'actors_ar' : 'actors_en';

$stmt = $db->prepare("
    SELECT id, $titleColumn as title, $descColumn as description, 
           $directorColumn as director, $actorsColumn as actors,
           year, rating, votes, poster_local, poster_url, imdb_id, views
    FROM movies
    WHERE id = ? AND is_published = 1
    LIMIT 1
");
$stmt->execute([$movieId]);
$movie = $stmt->fetch();

if (!$movie) {
    header('HTTP/1.0 404 Not Found');
    die($lang['not_found'] ?? 'الصفحة غير موجودة');
}

// تحديث عدد المشاهدات
$updateStmt = $db->prepare("UPDATE movies SET views = views + 1 WHERE id = ?");
$updateStmt->execute([$movieId]);

// الحصول على التصنيفات
$genreColumn = ($currentLanguage === 'ar') ? 'name_ar' : 'name_en';
$stmt = $db->prepare("
    SELECT g.id, g.$genreColumn as name
    FROM genres g
    JOIN movie_genres mg ON g.id = mg.genre_id
    WHERE mg.movie_id = ?
");
$stmt->execute([$movieId]);
$genres = $stmt->fetchAll();

// الحصول على مصادر الفيديو
$stmt = $db->prepare("
    SELECT id, type, url, embed_code, quality, language, is_primary
    FROM video_sources
    WHERE movie_id = ? AND is_active = 1
    ORDER BY is_primary DESC, quality DESC
");
$stmt->execute([$movieId]);
$videoSources = $stmt->fetchAll();

// الحصول على أفلام مشابهة
$stmt = $db->prepare("
    SELECT DISTINCT m.id, m.$titleColumn as title, m.poster_local, m.poster_url, m.rating
    FROM movies m
    JOIN movie_genres mg1 ON m.id = mg1.movie_id
    WHERE mg1.genre_id IN (
        SELECT genre_id FROM movie_genres WHERE movie_id = ?
    )
    AND m.id != ? AND m.is_published = 1
    LIMIT 6
");
$stmt->execute([$movieId, $movieId]);
$similarMovies = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="<?php echo $currentLanguage; ?>" dir="<?php echo $textDirection; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitizeOutput($movie['title']); ?> - CineStream</title>
    <meta name="description" content="<?php echo substr(sanitizeOutput($movie['description']), 0, 160); ?>">
    <meta property="og:title" content="<?php echo sanitizeOutput($movie['title']); ?>">
    <meta property="og:description" content="<?php echo substr(sanitizeOutput($movie['description']), 0, 160); ?>">
    <meta property="og:image" content="<?php echo $movie['poster_local'] ? SITE_URL . '/uploads/posters/' . $movie['poster_local'] : $movie['poster_url']; ?>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    
    <style>
        .movie-detail {
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.6)), 
                        url('<?php echo $movie['poster_local'] ? SITE_URL . '/uploads/posters/' . $movie['poster_local'] : $movie['poster_url']; ?>');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 50px 0;
            margin-bottom: 50px;
        }
    </style>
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
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>/movies.php">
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
                            <li><a class="dropdown-item" href="?id=<?php echo $movieId; ?>&lang=ar">العربية</a></li>
                            <li><a class="dropdown-item" href="?id=<?php echo $movieId; ?>&lang=en">English</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Movie Detail Section -->
    <div class="movie-detail">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-3 text-center mb-4 mb-md-0">
                    <img src="<?php echo $movie['poster_local'] ? SITE_URL . '/uploads/posters/' . $movie['poster_local'] : $movie['poster_url']; ?>" 
                         alt="<?php echo sanitizeOutput($movie['title']); ?>"
                         class="movie-poster"
                         onerror="this.src='https://via.placeholder.com/300x450?text=No+Image'">
                </div>
                
                <div class="col-md-9">
                    <h1><?php echo sanitizeOutput($movie['title']); ?></h1>
                    
                    <div class="movie-meta-info">
                        <div class="meta-item">
                            <label><?php echo $lang['year'] ?? 'السنة'; ?></label>
                            <div class="value"><?php echo $movie['year'] ?? 'N/A'; ?></div>
                        </div>
                        
                        <div class="meta-item">
                            <label><?php echo $lang['rating'] ?? 'التقييم'; ?></label>
                            <div class="value">
                                <i class="fas fa-star" style="color: #ffc107;"></i> <?php echo $movie['rating'] ?? 'N/A'; ?>/10
                            </div>
                        </div>
                        
                        <div class="meta-item">
                            <label><?php echo $lang['votes'] ?? 'الأصوات'; ?></label>
                            <div class="value"><?php echo number_format($movie['votes']); ?></div>
                        </div>
                        
                        <div class="meta-item">
                            <label><?php echo $lang['imdb_rating'] ?? 'المشاهدات'; ?></label>
                            <div class="value"><i class="fas fa-eye"></i> <?php echo number_format($movie['views']); ?></div>
                        </div>
                    </div>
                    
                    <?php if ($movie['director']): ?>
                        <div class="mt-3">
                            <strong><?php echo $lang['director'] ?? 'المخرج'; ?>:</strong> <?php echo sanitizeOutput($movie['director']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($movie['actors']): ?>
                        <div class="mt-2">
                            <strong><?php echo $lang['actors'] ?? 'الممثلون'; ?>:</strong> <?php echo sanitizeOutput($movie['actors']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($genres)): ?>
                        <div class="mt-3">
                            <strong><?php echo $lang['genres_label'] ?? 'التصنيفات'; ?>:</strong>
                            <div class="movie-genres mt-2">
                                <?php foreach ($genres as $genre): ?>
                                    <span class="genre-badge"><?php echo sanitizeOutput($genre['name']); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <main class="py-4">
        <div class="container-fluid">
            <!-- Video Player -->
            <?php if (!empty($videoSources)): ?>
                <div class="row mb-5">
                    <div class="col-md-8">
                        <div class="video-player-container">
                            <div class="video-player-wrapper" id="videoPlayer">
                                <?php 
                                $primaryVideo = $videoSources[0];
                                
                                if ($primaryVideo['type'] === 'google_drive') {
                                    // تحويل رابط Google Drive إلى رابط عرض
                                    $driveLink = preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $primaryVideo['url'], $matches) 
                                        ? 'https://drive.google.com/file/d/' . $matches[1] . '/preview'
                                        : $primaryVideo['url'];
                                    ?>
                                    <iframe src="<?php echo $driveLink; ?>" 
                                            width="100%" 
                                            height="600" 
                                            allow="autoplay" 
                                            sandbox="allow-same-origin allow-scripts allow-popups">
                                    </iframe>
                                    <?php
                                } elseif ($primaryVideo['type'] === 'iframe') {
                                    // تصفية iframe للأمان
                                    echo $primaryVideo['embed_code'];
                                } elseif ($primaryVideo['type'] === 'html5') {
                                    ?>
                                    <video width="100%" height="600" controls>
                                        <source src="<?php echo sanitizeOutput($primaryVideo['url']); ?>" type="video/mp4">
                                        <?php echo $lang['error'] ?? 'خطأ'; ?>
                                    </video>
                                    <?php
                                }
                                ?>
                            </div>
                        </div>
                        
                        <!-- Description -->
                        <div class="movie-description mt-4">
                            <h3><?php echo $lang['plot'] ?? 'الحبكة'; ?></h3>
                            <p><?php echo nl2br(sanitizeOutput($movie['description'])); ?></p>
                        </div>
                    </div>
                    
                    <!-- Video Sources -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <i class="fas fa-video"></i> <?php echo $lang['watch_now'] ?? 'مصادر الفيديو'; ?>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($videoSources as $video): ?>
                                    <a href="#" class="list-group-item list-group-item-action" onclick="switchVideo(<?php echo $video['id']; ?>)">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>
                                                <i class="fas fa-play-circle"></i>
                                                <?php echo ucfirst($video['type']); ?> - <?php echo $video['quality']; ?>
                                            </span>
                                            <?php if ($video['is_primary']): ?>
                                                <span class="badge bg-success">نشط</span>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $lang['error'] ?? 'لا توجد مصادر فيديو متاحة'; ?>
                </div>
            <?php endif; ?>
            
            <!-- Similar Movies -->
            <?php if (!empty($similarMovies)): ?>
                <div class="row mt-5">
                    <div class="col-md-12">
                        <h2 class="section-title"><?php echo $lang['popular_movies'] ?? 'أفلام مشابهة'; ?></h2>
                        <div class="row g-4">
                            <?php foreach ($similarMovies as $similar): ?>
                                <div class="col-lg-2 col-md-3 col-sm-4 col-6">
                                    <div class="movie-card">
                                        <div class="movie-card-image">
                                            <img src="<?php echo $similar['poster_local'] ? SITE_URL . '/uploads/posters/' . $similar['poster_local'] : $similar['poster_url']; ?>" 
                                                 alt="<?php echo sanitizeOutput($similar['title']); ?>"
                                                 onerror="this.src='https://via.placeholder.com/300x450?text=No+Image'">
                                            <div class="movie-card-overlay">
                                                <a href="<?php echo SITE_URL; ?>/movie.php?id=<?php echo $similar['id']; ?>" class="btn btn-primary">
                                                    <i class="fas fa-play"></i> <?php echo $lang['watch_now'] ?? 'شاهد'; ?>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="movie-card-body">
                                            <a href="<?php echo SITE_URL; ?>/movie.php?id=<?php echo $similar['id']; ?>" class="movie-card-title">
                                                <?php echo sanitizeOutput($similar['title']); ?>
                                            </a>
                                            <?php if ($similar['rating']): ?>
                                                <div class="movie-card-rating">
                                                    <span class="stars">
                                                        <?php 
                                                        $rating = $similar['rating'];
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
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5 border-top border-secondary">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><?php echo $lang['about_us'] ?? 'عن الموقع'; ?></h5>
                    <p><?php echo $lang['about_description'] ?? 'منصة متخصصة في عرض الأفلام والمسلسلات بجودة عالية'; ?></p>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h5><?php echo $lang['quick_links'] ?? 'روابط سريعة'; ?></h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>" class="text-light text-decoration-none"><?php echo $lang['home'] ?? 'الرئيسية'; ?></a></li>
                        <li><a href="<?php echo SITE_URL; ?>/movies.php" class="text-light text-decoration-none"><?php echo $lang['movies'] ?? 'الأفلام'; ?></a></li>
                        <li><a href="<?php echo SITE_URL; ?>/series.php" class="text-light text-decoration-none"><?php echo $lang['series'] ?? 'المسلسلات'; ?></a></li>
                    </ul>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h5><?php echo $lang['contact_us'] ?? 'تواصل معنا'; ?></h5>
                    <p>
                        <i class="fas fa-envelope"></i> 
                        <a href="mailto:info@cinestream.local" class="text-light text-decoration-none">info@cinestream.local</a>
                    </p>
                </div>
            </div>
            
            <hr class="border-secondary">
            
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> CineStream. <?php echo $lang['all_rights_reserved'] ?? 'جميع الحقوق محفوظة'; ?></p>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    
    <script>
        function switchVideo(videoId) {
            // يمكن تطبيق تبديل الفيديو هنا
            console.log('Switch to video: ' + videoId);
        }
    </script>
</body>
</html>

