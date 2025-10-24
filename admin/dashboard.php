<?php
/**
 * CineStream - Admin Dashboard
 * لوحة التحكم الرئيسية
 */

require_once dirname(dirname(__FILE__)) . '/includes/config.php';

// التحقق من تسجيل الدخول
if (!isAdminLoggedIn()) {
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}

$db = getDB();
$currentAdminId = getCurrentAdminId();

// الحصول على إحصائيات عامة
$stats = [];

// عدد الأفلام
$stmt = $db->query("SELECT COUNT(*) as count FROM movies WHERE is_published = 1");
$stats['movies'] = $stmt->fetch()['count'];

// عدد المسلسلات
$stmt = $db->query("SELECT COUNT(*) as count FROM series WHERE is_published = 1");
$stats['series'] = $stmt->fetch()['count'];

// عدد الحلقات
$stmt = $db->query("SELECT COUNT(*) as count FROM episodes WHERE is_published = 1");
$stats['episodes'] = $stmt->fetch()['count'];

// إجمالي المشاهدات
$stmt = $db->query("SELECT SUM(views) as total FROM movies WHERE is_published = 1");
$movieViews = $stmt->fetch()['total'] ?? 0;

$stmt = $db->query("SELECT SUM(views) as total FROM series WHERE is_published = 1");
$seriesViews = $stmt->fetch()['total'] ?? 0;

$stats['total_views'] = $movieViews + $seriesViews;

// أحدث الأفلام المضافة
$stmt = $db->query("
    SELECT id, title_ar, title_en, created_at, rating 
    FROM movies 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recentMovies = $stmt->fetchAll();

// أحدث المسلسلات المضافة
$stmt = $db->query("
    SELECT id, title_ar, title_en, created_at, rating 
    FROM series 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recentSeries = $stmt->fetchAll();

// الأفلام الأكثر مشاهدة
$stmt = $db->query("
    SELECT id, title_ar, title_en, views, rating 
    FROM movies 
    WHERE is_published = 1
    ORDER BY views DESC 
    LIMIT 5
");
$topMovies = $stmt->fetchAll();

// الحصول على معلومات المدير الحالي
$stmt = $db->prepare("SELECT username, email, last_login FROM admins WHERE id = ?");
$stmt->execute([$currentAdminId]);
$adminInfo = $stmt->fetch();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - CineStream</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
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
        
        .sidebar .nav-link i {
            margin-left: 10px;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #34495e;
            margin-bottom: 20px;
        }
        
        .sidebar-header h4 {
            color: #3498db;
            margin: 0;
            font-weight: bold;
        }
        
        .main-content {
            margin-right: 250px;
            padding: 30px;
        }
        
        .topbar {
            background-color: white;
            padding: 15px 30px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border-right: 4px solid #3498db;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .stat-card h3 {
            margin: 0;
            font-size: 2rem;
            color: #2c3e50;
            font-weight: bold;
        }
        
        .stat-card p {
            margin: 5px 0 0 0;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .stat-card i {
            font-size: 2.5rem;
            color: #3498db;
            opacity: 0.2;
            float: left;
            margin-right: 10px;
        }
        
        .stat-card.movies {
            border-right-color: #e74c3c;
        }
        
        .stat-card.movies i {
            color: #e74c3c;
        }
        
        .stat-card.series {
            border-right-color: #f39c12;
        }
        
        .stat-card.series i {
            color: #f39c12;
        }
        
        .stat-card.episodes {
            border-right-color: #9b59b6;
        }
        
        .stat-card.episodes i {
            color: #9b59b6;
        }
        
        .stat-card.views {
            border-right-color: #1abc9c;
        }
        
        .stat-card.views i {
            color: #1abc9c;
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
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            color: #2c3e50;
            font-weight: bold;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.85rem;
        }
        
        .badge {
            padding: 5px 10px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-film"></i> CineStream</h4>
            <small class="text-muted">لوحة التحكم</small>
        </div>
        
        <nav class="nav flex-column">
            <a class="nav-link active" href="<?php echo ADMIN_URL; ?>/dashboard.php">
                <i class="fas fa-chart-line"></i> لوحة التحكم
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/movies.php">
                <i class="fas fa-film"></i> إدارة الأفلام
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/series.php">
                <i class="fas fa-tv"></i> إدارة المسلسلات
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/genres.php">
                <i class="fas fa-list"></i> إدارة التصنيفات
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/users.php">
                <i class="fas fa-users"></i> إدارة المستخدمين
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/settings.php">
                <i class="fas fa-cog"></i> الإعدادات
            </a>
            
            <hr class="my-3" style="border-color: #34495e;">
            
            <a class="nav-link" href="<?php echo SITE_URL; ?>" target="_blank">
                <i class="fas fa-external-link-alt"></i> عرض الموقع
            </a>
            <a class="nav-link" href="<?php echo ADMIN_URL; ?>/logout.php">
                <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="topbar">
            <div>
                <h2 class="mb-0">مرحباً، <?php echo sanitizeOutput($adminInfo['username']); ?></h2>
                <small class="text-muted">آخر دخول: <?php echo $adminInfo['last_login'] ? date('d/m/Y H:i', strtotime($adminInfo['last_login'])) : 'أول مرة'; ?></small>
            </div>
            <div>
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminInfo['username']); ?>&background=3498db&color=fff" alt="Avatar" class="rounded-circle" width="50" height="50">
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card movies">
                    <i class="fas fa-film"></i>
                    <h3><?php echo $stats['movies']; ?></h3>
                    <p>الأفلام</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card series">
                    <i class="fas fa-tv"></i>
                    <h3><?php echo $stats['series']; ?></h3>
                    <p>المسلسلات</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card episodes">
                    <i class="fas fa-play-circle"></i>
                    <h3><?php echo $stats['episodes']; ?></h3>
                    <p>الحلقات</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card views">
                    <i class="fas fa-eye"></i>
                    <h3><?php echo number_format($stats['total_views']); ?></h3>
                    <p>المشاهدات</p>
                </div>
            </div>
        </div>
        
        <!-- Recent Content -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-film"></i> أحدث الأفلام
                    </div>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>العنوان</th>
                                <th>التقييم</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentMovies as $movie): ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo ADMIN_URL; ?>/movies.php?edit=<?php echo $movie['id']; ?>">
                                            <?php echo sanitizeOutput($movie['title_ar']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning"><?php echo $movie['rating'] ?? 'N/A'; ?></span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($movie['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-tv"></i> أحدث المسلسلات
                    </div>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>العنوان</th>
                                <th>التقييم</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSeries as $series): ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo ADMIN_URL; ?>/series.php?edit=<?php echo $series['id']; ?>">
                                            <?php echo sanitizeOutput($series['title_ar']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning"><?php echo $series['rating'] ?? 'N/A'; ?></span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($series['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Top Movies -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-star"></i> الأفلام الأكثر مشاهدة
                    </div>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>العنوان</th>
                                <th>المشاهدات</th>
                                <th>التقييم</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topMovies as $movie): ?>
                                <tr>
                                    <td><?php echo sanitizeOutput($movie['title_ar']); ?></td>
                                    <td><span class="badge bg-info"><?php echo number_format($movie['views']); ?></span></td>
                                    <td><span class="badge bg-warning"><?php echo $movie['rating'] ?? 'N/A'; ?></span></td>
                                    <td>
                                        <a href="<?php echo ADMIN_URL; ?>/movies.php?edit=<?php echo $movie['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> تعديل
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

