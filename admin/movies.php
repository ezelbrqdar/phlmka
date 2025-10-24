<?php
/**
 * CineStream - Admin Movies Management
 * إدارة الأفلام
 */

require_once dirname(dirname(__FILE__)) . '/includes/config.php';

// التحقق من تسجيل الدخول
if (!isAdminLoggedIn()) {
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}

$db = getDB();
$currentAdminId = getCurrentAdminId();
$action = $_GET['action'] ?? 'list';
$movieId = $_GET['id'] ?? null;

// معالجة إضافة/تعديل فيلم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titleAr = $_POST['title_ar'] ?? '';
    $titleEn = $_POST['title_en'] ?? '';
    $descriptionAr = $_POST['description_ar'] ?? '';
    $descriptionEn = $_POST['description_en'] ?? '';
    $year = $_POST['year'] ?? '';
    $directorAr = $_POST['director_ar'] ?? '';
    $directorEn = $_POST['director_en'] ?? '';
    $actorsAr = $_POST['actors_ar'] ?? '';
    $actorsEn = $_POST['actors_en'] ?? '';
    $rating = $_POST['rating'] ?? '';
    $imdbId = $_POST['imdb_id'] ?? '';
    $genres = $_POST['genres'] ?? [];
    
    // التحقق من البيانات
    if (empty($titleAr)) {
        $error = 'العنوان بالعربية مطلوب';
    } else {
        try {
            // إنشاء slug
            $slugAr = generateSlug($titleAr, 'ar');
            $slugEn = generateSlug($titleEn, 'en');
            
     if ($movieId) {
                // تحديث فيلم موجود
                $stmt = $db->prepare("\n                    UPDATE movies SET\n                        title_ar = ?, title_en = ?,\n                        slug_ar = ?, slug_en = ?,\n                        description_ar = ?, description_en = ?,\n                        year = ?, director_ar = ?, director_en = ?,\n                        actors_ar = ?, actors_en = ?,\n                        rating = ?, imdb_id = ?,\n                        updated_at = NOW()\n                    WHERE id = ?\n                ");
                $stmt->execute([
                    $titleAr, $titleEn, $slugAr, $slugEn,
                    $descriptionAr, $descriptionEn,
                    $year, $directorAr, $directorEn,
                    $actorsAr, $actorsEn,
                    $rating, $imdbId, $movieId
                ]);
                
                // حذف التصنيفات القديمة
                $deleteStmt = $db->prepare("DELETE FROM movie_genres WHERE movie_id = ?");
                $deleteStmt->execute([$movieId]);
                
                $success = 'تم تحديث الفيلم بنجاح';
                logActivity($currentAdminId, 'update_movie', 'تحديث الفيلم: ' . $titleAr);
            }e {
                // إضافة فيلم جديد
                $stmt = $db->prepare("
                    INSERT INTO movies (
                        title_ar, title_en, slug_ar, slug_en,
                        description_ar, description_en,
                        year, director_ar, director_en,
                        actors_ar, actors_en,
                        rating, imdb_id, is_published
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([
                    $titleAr, $titleEn, $slugAr, $slugEn,
                    $descriptionAr, $descriptionEn,
                    $year, $directorAr, $directorEn,
                    $actorsAr, $actorsEn,
                    $rating, $imdbId
                ]);
                
                $movieId = $db->lastInsertId();
                $success = 'تم إضافة الفيلم بنجاح';
                logActivity($currentAdminId, 'add_movie', 'إضافة فيلم: ' . $titleAr);
            }
            
            // إضافة التصنيفات
            if (!empty($genres)) {
                $genreStmt = $db->prepare("INSERT INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");
                foreach ($genres as $genreId) {
                    $genreStmt->execute([$movieId, $genreId]);
                }
            }
            
            // معالجة رفع البوستر
            if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
                $posterFile = $_FILES['poster'];
                $posterName = 'movie_' . $movieId . '_' . time() . '.jpg';
                $posterPath = POSTERS_PATH . '/' . $posterName;
                
                if (move_uploaded_file($posterFile['tmp_name'], $posterPath)) {
                    $updateStmt = $db->prepare("UPDATE movies SET poster_local = ? WHERE id = ?");
                    $updateStmt->execute([$posterName, $movieId]);
                }
            }
            
            header('Location: ' . ADMIN_URL . '/movies.php?success=1');
            exit;
        } catch (Exception $e) {
            $error = 'خطأ: ' . $e->getMessage();
        }
    }
}

// معالجة الحذف
if (isset($_GET['delete'])) {
    $deleteId = $_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM movies WHERE id = ?");
        $stmt->execute([$deleteId]);
        logActivity($currentAdminId, 'delete_movie', 'حذف فيلم برقم: ' . $deleteId);
        header('Location: ' . ADMIN_URL . '/movies.php?deleted=1');
        exit;
    } catch (Exception $e) {
        $error = 'خطأ في الحذف: ' . $e->getMessage();
    }
}

// الحصول على قائمة الأفلام
$page = $_GET['page'] ?? 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$stmt = $db->query("SELECT COUNT(*) as count FROM movies");
$totalMovies = $stmt->fetch()['count'];
$totalPages = ceil($totalMovies / $perPage)$stmt = $db->prepare("\n    SELECT id, title_ar, title_en, year, rating, is_published, created_at\n    FROM movies\n    ORDER BY created_at DESC\n    LIMIT :offset, :limit\n");
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$stmt->execute();
$movies = $stmt->fetchAll();// الحصول على التصنيفات
$stmt = $db->query("SELECT id, name_ar, name_en FROM genres ORDER BY name_ar");
$genres = $stmt->fetchAll();

// إذا كان الإجراء تعديل، الحصول على بيانات الفيلم
$movie = null;
$movieGenres = [];
if ($action === 'edit' && $movieId) {
    $stmt = $db->prepare("SELECT * FROM movies WHERE id = ?");
    $stmt->execute([$movieId]);
    $movie = $stmt->fetch();
    
    $stmt = $db->prepare("SELECT genre_id FROM movie_genres WHERE movie_id = ?");
    $stmt->execute([$movieId]);
    $movieGenres = array_column($stmt->fetchAll(), 'genre_id');
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأفلام - CineStream Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: 'Cairo', sans-serif;
        }
        
        .sidebar {
            background-color: #2c3e50;
            min-height: 100vh;
            padding: 20px 0;
            position: fixed;
            width: 250px;
            right: 0;
            top: 0;
        }
        
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 12px 20px;
            border-right: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: rgba(52, 152, 219, 0.2);
            color: #3498db;
            border-right-color: #3498db;
        }
        
        .main-content {
            margin-right: 250px;
            padding: 30px;
        }
        
        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-control, .form-select {
            border: 1px solid #ddd;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        
        .btn-primary {
            background-color: #3498db;
            border: none;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .table {
            background-color: white;
        }
        
        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            color: #2c3e50;
            font-weight: bold;
        }
        
        .badge {
            padding: 5px 10px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4 pt-4">
            <h4 style="color: #3498db;">CineStream</h4>
        </div>
        
        <nav class="nav flex-column">
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/dashboard.php">
                <i class="fas fa-chart-line"></i> لوحة التحكم
            </a>
            <a class="nav-link active" href="<?php echo ADMIN_URL; ?>/movies.php">
                <i class="fas fa-film"></i> إدارة الأفلام
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/series.php">
                <i class="fas fa-tv"></i> إدارة المسلسلات
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/genres.php">
                <i class="fas fa-list"></i> إدارة التصنيفات
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/settings.php">
                <i class="fas fa-cog"></i> الإعدادات
            </a>
            <hr style="border-color: #34495e;">
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/logout.php">
                <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-film"></i> إدارة الأفلام</h1>
            <a href="<?php echo ADMIN_URL; ?>/movies.php?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> إضافة فيلم جديد
            </a>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> تم الحفظ بنجاح
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-trash"></i> تم الحذف بنجاح
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- Form -->
            <div class="card">
                <div class="card-header">
                    <?php echo ($action === 'add') ? 'إضافة فيلم جديد' : 'تعديل الفيلم'; ?>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العنوان بالعربية *</label>
                                <input type="text" name="title_ar" class="form-control" value="<?php echo $movie['title_ar'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العنوان بالإنجليزية</label>
                                <input type="text" name="title_en" class="form-control" value="<?php echo $movie['title_en'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">سنة الإنتاج</label>
                                <input type="number" name="year" class="form-control" value="<?php echo $movie['year'] ?? ''; ?>" min="1900" max="<?php echo date('Y'); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">التقييم (IMDb)</label>
                                <input type="number" name="rating" class="form-control" value="<?php echo $movie['rating'] ?? ''; ?>" min="0" max="10" step="0.1">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">المخرج بالعربية</label>
                                <input type="text" name="director_ar" class="form-control" value="<?php echo $movie['director_ar'] ?? ''; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">المخرج بالإنجليزية</label>
                                <input type="text" name="director_en" class="form-control" value="<?php echo $movie['director_en'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الممثلون بالعربية</label>
                                <textarea name="actors_ar" class="form-control" rows="2" placeholder="افصل بين الأسماء بفواصل"><?php echo $movie['actors_ar'] ?? ''; ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الممثلون بالإنجليزية</label>
                                <textarea name="actors_en" class="form-control" rows="2" placeholder="افصل بين الأسماء بفواصل"><?php echo $movie['actors_en'] ?? ''; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">الوصف بالعربية</label>
                            <textarea name="description_ar" class="form-control" rows="4"><?php echo $movie['description_ar'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">الوصف بالإنجليزية</label>
                            <textarea name="description_en" class="form-control" rows="4"><?php echo $movie['description_en'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">معرف IMDb</label>
                            <input type="text" name="imdb_id" class="form-control" placeholder="مثال: tt0111161" value="<?php echo $movie['imdb_id'] ?? ''; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">التصنيفات</label>
                            <div class="row">
                                <?php foreach ($genres as $genre): ?>
                                    <div class="col-md-3 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="genres[]" value="<?php echo $genre['id']; ?>" 
                                                   id="genre_<?php echo $genre['id']; ?>"
                                                   <?php echo in_array($genre['id'], $movieGenres) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="genre_<?php echo $genre['id']; ?>">
                                                <?php echo $genre['name_ar']; ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">صورة البوستر</label>
                            <input type="file" name="poster" class="form-control" accept="image/*">
                            <?php if ($movie && $movie['poster_local']): ?>
                                <small class="text-muted">الصورة الحالية: <?php echo $movie['poster_local']; ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> حفظ
                            </button>
                            <a href="<?php echo ADMIN_URL; ?>/movies.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> إلغاء
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Movies List -->
            <div class="card">
                <div class="card-header">
                    قائمة الأفلام (<?php echo $totalMovies; ?> فيلم)
                </div>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>العنوان</th>
                            <th>السنة</th>
                            <th>التقييم</th>
                            <th>الحالة</th>
                            <th>التاريخ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movies as $m): ?>
                            <tr>
                                <td><?php echo sanitizeOutput($m['title_ar']); ?></td>
                                <td><?php echo $m['year'] ?? '-'; ?></td>
                                <td><span class="badge bg-warning"><?php echo $m['rating'] ?? 'N/A'; ?></span></td>
                                <td>
                                    <?php if ($m['is_published']): ?>
                                        <span class="badge bg-success">منشور</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">مسودة</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($m['created_at'])); ?></td>
                                <td>
                                    <a href="<?php echo ADMIN_URL; ?>/movies.php?action=edit&id=<?php echo $m['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?php echo ADMIN_URL; ?>/movies.php?delete=<?php echo $m['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد؟')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo ($i === $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

