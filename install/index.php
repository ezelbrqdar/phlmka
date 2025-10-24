<?php
/**
 * CineStream - Installation Wizard
 * صفحة التثبيت الرئيسية
 */

// التحقق من وجود ملف الإعدادات
$configFile = dirname(dirname(__FILE__)) . '/includes/config.php';
$isInstalled = file_exists($configFile);

// إذا كان النظام مثبتاً بالفعل، إعادة التوجيه
if ($isInstalled) {
    // التحقق من وجود قاعدة البيانات
    try {
        require_once $configFile;
        $db = getDB();
        // إذا كانت قاعدة البيانات موجودة، إعادة التوجيه إلى الصفحة الرئيسية
        header('Location: ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']);
        exit;
    } catch (Exception $e) {
        // المتابعة مع التثبيت إذا حدث خطأ
    }
}

$step = $_GET['step'] ?? 1;
$errors = [];
$success = [];

// معالجة نموذج التثبيت
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = $_POST['step'] ?? 1;
    
    if ($step == 1) {
        // التحقق من متطلبات النظام
        $step = 2;
    } elseif ($step == 2) {
        // إعدادات قاعدة البيانات
        $dbHost = $_POST['db_host'] ?? '';
        $dbUser = $_POST['db_user'] ?? '';
        $dbPass = $_POST['db_pass'] ?? '';
        $dbName = $_POST['db_name'] ?? '';
        
        if (empty($dbHost) || empty($dbUser) || empty($dbName)) {
            $errors[] = 'جميع حقول قاعدة البيانات مطلوبة';
        } else {
            // محاولة الاتصال بقاعدة البيانات
            try {
                $dsn = 'mysql:host=' . $dbHost . ';charset=utf8mb4';
                $pdo = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                
                // إنشاء قاعدة البيانات إذا لم تكن موجودة
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . $dbName . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                
                // الانتقال إلى الخطوة التالية
                $_SESSION['db_host'] = $dbHost;
                $_SESSION['db_user'] = $dbUser;
                $_SESSION['db_pass'] = $dbPass;
                $_SESSION['db_name'] = $dbName;
                $step = 3;
            } catch (PDOException $e) {
                $errors[] = 'خطأ في الاتصال بقاعدة البيانات: ' . $e->getMessage();
            }
        }
    } elseif ($step == 3) {
        // إنشاء جداول قاعدة البيانات
        $dbHost = $_SESSION['db_host'] ?? '';
        $dbUser = $_SESSION['db_user'] ?? '';
        $dbPass = $_SESSION['db_pass'] ?? '';
        $dbName = $_SESSION['db_name'] ?? '';
        
        try {
            $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            
            // إنشاء الجداول
            $sql = file_get_contents(__DIR__ . '/database.sql');
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            foreach ($statements as $statement) {
                if (!empty($statement)) {
                    $pdo->exec($statement);
                }
            }
            
            $success[] = 'تم إنشاء جداول قاعدة البيانات بنجاح';
            $step = 4;
        } catch (PDOException $e) {
            $errors[] = 'خطأ في إنشاء الجداول: ' . $e->getMessage();
        }
    } elseif ($step == 4) {
        // إنشاء حساب المدير
        $adminUsername = $_POST['admin_username'] ?? '';
        $adminEmail = $_POST['admin_email'] ?? '';
        $adminPassword = $_POST['admin_password'] ?? '';
        $adminPasswordConfirm = $_POST['admin_password_confirm'] ?? '';
        
        if (empty($adminUsername) || empty($adminEmail) || empty($adminPassword)) {
            $errors[] = 'جميع حقول المدير مطلوبة';
        } elseif ($adminPassword !== $adminPasswordConfirm) {
            $errors[] = 'كلمات المرور غير متطابقة';
        } elseif (strlen($adminPassword) < 6) {
            $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
        } else {
            $dbHost = $_SESSION['db_host'] ?? '';
            $dbUser = $_SESSION['db_user'] ?? '';
            $dbPass = $_SESSION['db_pass'] ?? '';
            $dbName = $_SESSION['db_name'] ?? '';
            
            try {
                $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
                $pdo = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                
                // إدراج حساب المدير
                $hashedPassword = password_hash($adminPassword, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("
                    INSERT INTO admins (username, email, password, is_active, created_at)
                    VALUES (?, ?, ?, 1, NOW())
                ");
                $stmt->execute([$adminUsername, $adminEmail, $hashedPassword]);
                
                $success[] = 'تم إنشاء حساب المدير بنجاح';
                $step = 5;
            } catch (PDOException $e) {
                $errors[] = 'خطأ في إنشاء حساب المدير: ' . $e->getMessage();
            }
        }
    } elseif ($step == 5) {
        // إعدادات الموقع
        $siteTitle = $_POST['site_title'] ?? 'CineStream';
        $defaultLanguage = $_POST['default_language'] ?? 'ar';
        $omdbApiKey = $_POST['omdb_api_key'] ?? '';
        $tmdbApiKey = $_POST['tmdb_api_key'] ?? '';
        
        $dbHost = $_SESSION['db_host'] ?? '';
        $dbUser = $_SESSION['db_user'] ?? '';
        $dbPass = $_SESSION['db_pass'] ?? '';
        $dbName = $_SESSION['db_name'] ?? '';
        
        try {
            $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            
            // إدراج إعدادات الموقع
            $stmt = $pdo->prepare("
                INSERT INTO settings (site_title, default_language, omdb_api_key, tmdb_api_key, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$siteTitle, $defaultLanguage, $omdbApiKey, $tmdbApiKey]);
            
            // إنشاء ملف الإعدادات
            $configContent = "<?php\n";
            $configContent .= "// تم إنشاء هذا الملف تلقائياً بواسطة معالج التثبيت\n";
            $configContent .= "// لا تعدل هذا الملف مباشرة\n\n";
            $configContent .= "define('DB_HOST', '" . addslashes($dbHost) . "');\n";
            $configContent .= "define('DB_USER', '" . addslashes($dbUser) . "');\n";
            $configContent .= "define('DB_PASS', '" . addslashes($dbPass) . "');\n";
            $configContent .= "define('DB_NAME', '" . addslashes($dbName) . "');\n";
            $configContent .= "\n";
            $configContent .= "// إعدادات الموقع
            define('SITE_TITLE', '" . addslashes($siteTitle) . "');\n";
            $configContent .= "define('DEFAULT_LANGUAGE', '" . addslashes($defaultLanguage) . "');\n";
            $configContent .= "define('OMDB_API_KEY', '" . addslashes($omdbApiKey) . "');\n";
            $configContent .= "define('TMDB_API_KEY', '" . addslashes($tmdbApiKey) . "');\n";
            $configContent .= "?>\n";
            
          // حفظ الملف في المسار الصحيح
            $configPath = dirname(dirname(__FILE__)) . '/includes/config.php';            file_put_contents($configPath, $configContent);
            
            $success[] = 'تم إنشاء ملف الإعدادات بنجاح';
            $step = 6;
        } catch (PDOException $e) {
            $errors[] = 'خطأ في حفظ الإعدادات: ' . $e->getMessage();
        }
    }
}

// دالة للتحقق من متطلبات النظام
function checkSystemRequirements() {
    $requirements = [
        'PHP Version' => [
            'required' => '7.4',
            'current' => phpversion(),
            'passed' => version_compare(phpversion(), '7.4', '>=')
        ],
        'MySQLi Extension' => [
            'required' => 'Yes',
            'current' => extension_loaded('mysqli') ? 'Yes' : 'No',
            'passed' => extension_loaded('mysqli')
        ],
        'PDO Extension' => [
            'required' => 'Yes',
            'current' => extension_loaded('pdo') ? 'Yes' : 'No',
            'passed' => extension_loaded('pdo')
        ],
        'cURL Extension' => [
            'required' => 'Yes',
            'current' => extension_loaded('curl') ? 'Yes' : 'No',
            'passed' => extension_loaded('curl')
        ],
        'GD Extension' => [
            'required' => 'Yes',
            'current' => extension_loaded('gd') ? 'Yes' : 'No',
            'passed' => extension_loaded('gd')
        ],
        'File Uploads' => [
            'required' => 'Yes',
            'current' => ini_get('file_uploads') ? 'Yes' : 'No',
            'passed' => ini_get('file_uploads')
        ],
    ];
    
    return $requirements;
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معالج تثبيت CineStream</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Cairo', sans-serif;
        }
        
        .install-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }
        
        .install-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .install-header h1 {
            color: #667eea;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .progress {
            margin-bottom: 30px;
            height: 8px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border: 1px solid #ddd;
            padding: 10px 15px;
            border-radius: 5px;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-primary {
            background-color: #667eea;
            border: none;
            padding: 10px 30px;
            font-weight: bold;
            border-radius: 5px;
        }
        
        .btn-primary:hover {
            background-color: #764ba2;
        }
        
        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .requirement-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .requirement-item:last-child {
            border-bottom: none;
        }
        
        .badge-success {
            background-color: #28a745;
        }
        
        .badge-danger {
            background-color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="install-header">
            <h1><i class="fas fa-film"></i> CineStream</h1>
            <p>معالج التثبيت</p>
        </div>
        
        <!-- Progress Bar -->
        <div class="progress">
            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo ($step / 6) * 100; ?>%"></div>
        </div>
        
        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- Success Messages -->
        <?php if (!empty($success)): ?>
            <?php foreach ($success as $msg): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- Step 1: Welcome -->
        <?php if ($step == 1): ?>
            <h3 class="mb-4">مرحباً بك في معالج التثبيت</h3>
            
            <p>سيساعدك هذا المعالج في تثبيت CineStream بسهولة. يرجى التأكد من توفر المتطلبات التالية:</p>
            
            <div class="requirements mt-4">
                <?php foreach (checkSystemRequirements() as $name => $req): ?>
                    <div class="requirement-item">
                        <span><?php echo $name; ?></span>
                        <span>
                            <?php if ($req['passed']): ?>
                                <span class="badge badge-success"><i class="fas fa-check"></i> متوفر</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><i class="fas fa-times"></i> غير متوفر</span>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <form method="POST" class="mt-4">
                <input type="hidden" name="step" value="1">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-arrow-left"></i> المتابعة
                </button>
            </form>
        
        <!-- Step 2: Database Configuration -->
        <?php elseif ($step == 2): ?>
            <h3 class="mb-4">إعدادات قاعدة البيانات</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">اسم المضيف (Host)</label>
                    <input type="text" name="db_host" class="form-control" value="localhost" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">اسم المستخدم</label>
                    <input type="text" name="db_user" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" name="db_pass" class="form-control">
                </div>
                
                <div class="form-group">
                    <label class="form-label">اسم قاعدة البيانات</label>
                    <input type="text" name="db_name" class="form-control" value="cinestream" required>
                </div>
                
                <input type="hidden" name="step" value="2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-arrow-left"></i> المتابعة
                </button>
            </form>
        
        <!-- Step 3: Database Creation -->
        <?php elseif ($step == 3): ?>
            <h3 class="mb-4">إنشاء جداول قاعدة البيانات</h3>
            
            <p>جاري إنشاء جداول قاعدة البيانات...</p>
            
            <form method="POST">
                <input type="hidden" name="step" value="3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-database"></i> إنشاء الجداول
                </button>
            </form>
        
        <!-- Step 4: Admin Account -->
        <?php elseif ($step == 4): ?>
            <h3 class="mb-4">إنشاء حساب المدير</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">اسم المستخدم</label>
                    <input type="text" name="admin_username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني</label>
                    <input type="email" name="admin_email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" name="admin_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">تأكيد كلمة المرور</label>
                    <input type="password" name="admin_password_confirm" class="form-control" required>
                </div>
                
                <input type="hidden" name="step" value="4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-user"></i> إنشاء الحساب
                </button>
            </form>
        
        <!-- Step 5: Site Settings -->
        <?php elseif ($step == 5): ?>
            <h3 class="mb-4">إعدادات الموقع</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">عنوان الموقع</label>
                    <input type="text" name="site_title" class="form-control" value="CineStream" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">اللغة الافتراضية</label>
                    <select name="default_language" class="form-control">
                        <option value="ar">العربية</option>
                        <option value="en">English</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">مفتاح OMDb API (اختياري)</label>
                    <input type="text" name="omdb_api_key" class="form-control">
                    <small class="text-muted">احصل على المفتاح من <a href="http://www.omdbapi.com/apikey.aspx" target="_blank">omdbapi.com</a></small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">مفتاح TMDb API (اختياري)</label>
                    <input type="text" name="tmdb_api_key" class="form-control">
                    <small class="text-muted">احصل على المفتاح من <a href="https://www.themoviedb.org/settings/api" target="_blank">themoviedb.org</a></small>
                </div>
                
                <input type="hidden" name="step" value="5">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-cog"></i> إنهاء التثبيت
                </button>
            </form>
        
        <!-- Step 6: Completion -->
        <?php elseif ($step == 6): ?>
            <div class="text-center">
                <i class="fas fa-check-circle" style="font-size: 60px; color: #28a745; margin-bottom: 20px;"></i>
                <h3>تم التثبيت بنجاح!</h3>
                <p class="mt-3">تم تثبيت CineStream بنجاح. يمكنك الآن تسجيل الدخول إلى لوحة التحكم.</p>
                
                <a href="<?php echo (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/admin/login.php'; ?>" class="btn btn-primary mt-4">
                    <i class="fas fa-sign-in-alt"></i> الذهاب إلى لوحة التحكم
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

