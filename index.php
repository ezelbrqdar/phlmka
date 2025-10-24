<?php
/**
 * CineStream - Homepage
 * الصفحة الرئيسية
 */

require_once dirname(__FILE__) . '/includes/config.php';

// الحصول على اللغة الحالية
$currentLanguage = $_GET['lang'] ?? $_SESSION['language'] ?? DEFAULT_LANGUAGE;
$_SESSION['language'] = $currentLanguage;

// تحديد اتجاه النص
$textDirection = ($currentLanguage === 'ar') ? 'rtl' : 'ltr';
$langClass = ($currentLanguage === 'ar') ? 'ar' : 'en';

// الحصول على إعدادات الموقع
$settings = getSiteSettings();
$siteTitle = $settings['site_title'] ?? SITE_TITLE;

// ملفات اللغة
$langFile = INCLUDES_PATH . '/lang/' . $currentLanguage . '.php';
if (file_exists($langFile)) {
    require_once $langFile;
} else {
    require_once INCLUDES_PATH . '/lang/en.php';
}

$db = getDB();

// الحصول على أحدث الأفلام
$titleColumn = ($currentLanguage === 'ar') ? 'title_ar' : 'title_en';
$descColumn = ($currentLanguage === 'ar') ? 'description_ar' : 'description_en';

$stmt = $db->query("
    SELECT id, $titleColumn as title, poster_local, poster_url, rating, year, is_published
    FROM movies
    WHERE is_published = 1
    ORDER BY created_at DESC
    LIMIT 12
");
$latestMovies = $stmt->fetchAll();

// الحصول على أحدث الحلقات
$stmt = $db->query("
    SELECT e.id, e.$titleColumn as title, e.series_id, s.$titleColumn as series_title, e.season_id, e.episode_number, e.air_date
    FROM episodes e
    JOIN series s ON e.series_id = s.id
    WHERE e.is_published = 1
    ORDER BY e.created_at DESC
    LIMIT 12
");
$latestEpisodes = $stmt->fetchAll();

// الحصول على التصنيفات
$genreColumn = ($currentLanguage === 'ar') ? 'name_ar' : 'name_en';
$slugColumn = ($currentLanguage === 'ar') ? 'slug_ar' : 'slug_en';

$stmt = $db->query("
    SELECT id, $genreColumn as name, $slugColumn as slug
    FROM genres
    LIMIT 10
");
$genres = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="<?php echo $currentLanguage; ?>" dir="<?php echo $textDirection; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?php echo sanitizeOutput($siteTitle); ?> - <?php echo $lang['site_name'] ?? 'CineStream'; ?></title>
    <meta name="description" content="<?php echo $lang['site_description'] ?? 'منصة متخصصة في عرض الأفلام والمسلسلات'; ?>">
    <meta name="theme-color" content="#007bff">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    
    <style>
        .hero-section {
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1598899134739-24c46f58b8c0?w=1200&h=400&fit=crop');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            text-align: center;
            margin-bottom: 50px;
        }
        
        .hero-section h1 {
            font-size: 3.5rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .hero-section p {
            font-size: 1.3rem;
            margin-bottom: 30px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        .section-title {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 30px;
            color: #ffffff;
            border-bottom: 3px solid #007bff;
            padding-bottom: 15px;
        }
        
        .genres-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 50px;
        }
        
        .genre-link {
            background-color: rgba(0, 123, 255, 0.2);
            color: #007bff;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid #007bff;
        }
        
        .genre-link:hover {
            background-color: #007bff;
            color: white;
        }
    </style>
</head>
<body class="<?php echo $langClass; ?>">
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-film"></i> <?php echo sanitizeOutput($siteTitle); ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="<?php echo SITE_URL; ?>">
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
    
    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container-fluid">
            <h1><?php echo sanitizeOutput($siteTitle); ?></h1>
            <p><?php echo $lang['site_description'] ?? 'منصة متخصصة في عرض الأفلام والمسلسلات بجودة عالية'; ?></p>
            <a href="<?php echo SITE_URL; ?>/movies.php" class="btn btn-primary btn-lg">
                <i class="fas fa-play"></i> <?php echo $lang['watch_now'] ?? 'شاهد الآن'; ?>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <main class="py-4">
        <div class="container-fluid">
            <!-- Genres -->
            <?php if (!empty($genres)): ?>
                <div class="mb-5">
                    <h2 class="section-title"><?php echo $lang['genres'] ?? 'التصنيفات'; ?></h2>
                    <div class="genres-list">
                        <?php foreach ($genres as $genre): ?>
                            <a href="<?php echo SITE_URL; ?>/movies.php?genre=<?php echo $genre['id']; ?>" class="genre-link">
                                <?php echo sanitizeOutput($genre['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Latest Movies -->
            <?php if (!empty($latestMovies)): ?>
                <div class="mb-5">
                    <h2 class="section-title"><?php echo $lang['latest_movies'] ?? 'أحدث الأفلام'; ?></h2>
                    <div class="row g-4">
                        <?php foreach ($latestMovies as $movie): ?>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6">
                                <div class="movie-card">
                                    <div class="movie-card-image">
                                        <img src="<?php echo $movie['poster_local'] ? SITE_URL . '/uploads/posters/' . $movie['poster_local'] : $movie['poster_url']; ?>" 
                                             alt="<?php echo sanitizeOutput($movie['title']); ?>"
                                             onerror="this.src='https://via.placeholder.com/300x450?text=No+Image'">
                                        <div class="movie-card-overlay">
                                         <a href="<?php echo SITE_URL; ?>/episode.php?id=<?php echo $episode['id']; ?>" class="btn btn-primary">                                                <i class="fas fa-play"></i> <?php echo $lang['watch_now'] ?? 'شاهد'; ?>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="movie-card-body">
                                    <a href="<?php echo SITE_URL; ?>/episode.php?id=<?php echo $episode['id']; ?>" class="movie-card-title">
                                            <?php echo sanitizeOutput($movie['title']); ?>
                                        </a>
                                        <div class="movie-card-meta">
                                            <i class="fas fa-calendar"></i> <?php echo $movie['year'] ?? 'N/A'; ?>
                                        </div>
                                        <?php if ($movie['rating']): ?>
                                            <div class="movie-card-rating">
                                                <span class="stars">
                                                    <?php 
                                                    $rating = $movie['rating'];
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
                    <div class="text-center mt-4">
                        <a href="<?php echo SITE_URL; ?>/movies.php" class="btn btn-outline-primary">
                            <?php echo $lang['view_more'] ?? 'عرض المزيد'; ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Latest Episodes -->
            <?php if (!empty($latestEpisodes)): ?>
                <div class="mb-5">
                    <h2 class="section-title"><?php echo $lang['latest_episodes'] ?? 'أحدث الحلقات'; ?></h2>
                    <div class="row g-4">
                        <?php foreach ($latestEpisodes as $episode): ?>
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <div class="episode-item">
                                    <div class="episode-number">
                                        <?php echo $lang['season'] ?? 'موسم'; ?> <?php echo $episode['season_id']; ?> - 
                                        <?php echo $lang['episode'] ?? 'حلقة'; ?> <?php echo $episode['episode_number']; ?>
                                    </div>
                                    <div class="episode-title">
                                        <a href="<?php echo SITE_URL; ?>/episode.php?id=<?php echo $episode['id']; ?>" class="text-decoration-none text-light">
                                            <?php echo sanitizeOutput($episode['title']); ?>
                                        </a>
                                    </div>
                                    <div class="episode-date">
                                        <small><?php echo $episode['series_title']; ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="<?php echo SITE_URL; ?>/series.php" class="btn btn-outline-primary">
                            <?php echo $lang['view_more'] ?? 'عرض المزيد'; ?>
                        </a>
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
</body>
</html>

