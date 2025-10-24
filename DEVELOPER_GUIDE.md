# دليل المطورين - CineStream

## مقدمة

هذا الدليل موجه للمطورين الذين يرغبون في فهم وتطوير نظام CineStream. يشرح البنية الداخلية والمفاهيم الأساسية والممارسات الأفضل.

---

## 1. البنية المعمارية

### نمط MVC المبسط

CineStream يتبع نمط معماري مبسط يشبه MVC:

- **Model**: قاعدة البيانات والاستعلامات (في `includes/config.php`)
- **View**: ملفات PHP التي تعرض المحتوى (صفحات `.php`)
- **Controller**: منطق المعالجة (في نفس ملفات PHP)

### تدفق الطلب

```
المستخدم → الصفحة (.php) → includes/config.php → قاعدة البيانات → العرض (HTML)
```

---

## 2. الدوال الأساسية

### الاتصال بقاعدة البيانات

```php
$db = getDB();
```

هذه الدالة تعيد كائن PDO للاتصال بقاعدة البيانات. يتم استدعاؤها مرة واحدة فقط (Singleton pattern).

### التحقق من تسجيل الدخول

```php
if (!isAdminLoggedIn()) {
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}
```

تتحقق من وجود `$_SESSION['admin_id']`.

### الحصول على معرف المدير الحالي

```php
$adminId = getCurrentAdminId();
```

### تطهير المخرجات

```php
echo sanitizeOutput($data);
```

تحول جميع الأحرف الخاصة إلى HTML entities لمنع XSS.

### التحقق من البريد الإلكتروني

```php
if (isValidEmail($email)) {
    // البريد صحيح
}
```

### توليد Slug

```php
$slug = generateSlug('عنوان الفيلم', 'ar');
// النتيجة: 'unwan-alfilm'
```

### تسجيل النشاطات

```php
logActivity($adminId, 'action_name', 'تفاصيل الإجراء');
```

---

## 3. استخدام Prepared Statements

### الطريقة الصحيحة (آمنة)

```php
$stmt = $db->prepare("SELECT * FROM movies WHERE id = ? AND year = ?");
$stmt->execute([$movieId, $year]);
$movie = $stmt->fetch();
```

### الطريقة الخاطئة (غير آمنة)

```php
// لا تفعل هذا!
$query = "SELECT * FROM movies WHERE id = $movieId";
$stmt = $db->query($query);
```

---

## 4. جلب البيانات من IMDb

### الاستخدام الأساسي

```php
require_once 'lib/imdb_fetcher.php';

$omdbKey = 'YOUR_OMDB_API_KEY';
$tmdbKey = 'YOUR_TMDB_API_KEY';

$fetcher = new IMDbFetcher($omdbKey, $tmdbKey);

// جلب فيلم باستخدام IMDb ID
$movieData = $fetcher->fetchMovie('tt0111161');

// أو باستخدام العنوان والسنة
$movieData = $fetcher->fetchMovie('', 'The Shawshank Redemption', 1994);
```

### البيانات المرجعة

```php
$movieData = [
    'title' => 'The Shawshank Redemption',
    'description' => 'Two imprisoned men bond...',
    'year' => 1994,
    'genres' => ['Drama', 'Crime'],
    'actors' => ['Tim Robbins', 'Morgan Freeman'],
    'director' => 'Frank Darabont',
    'rating' => 9.3,
    'votes' => 2500000,
    'poster' => 'https://...',
    'imdb_id' => 'tt0111161',
    'source' => 'OMDb',
    'imported_at' => '2025-10-24 12:00:00'
];
```

### تحميل صورة البوستر محليًا

```php
$posterUrl = $movieData['poster'];
$filename = 'movie_' . $movieId . '.jpg';

if ($fetcher->downloadPoster($posterUrl, $filename)) {
    // تم التحميل بنجاح
    $db->prepare("UPDATE movies SET poster_local = ? WHERE id = ?")
       ->execute([$filename, $movieId]);
}
```

---

## 5. العمل مع الجلسات (Sessions)

### بدء جلسة

```php
session_start();
```

يتم استدعاؤها تلقائياً في `includes/config.php`.

### حفظ بيانات في الجلسة

```php
$_SESSION['admin_id'] = $admin['id'];
$_SESSION['admin_username'] = $admin['username'];
```

### حذف الجلسة

```php
session_destroy();
```

---

## 6. التعامل مع الملفات

### رفع صورة

```php
if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['poster'];
    
    // التحقق من نوع الملف
    if (!in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
        $error = 'نوع الملف غير مدعوم';
    }
    
    // التحقق من حجم الملف
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $error = 'حجم الملف كبير جداً';
    }
    
    // نقل الملف
    if (move_uploaded_file($file['tmp_name'], POSTERS_PATH . '/' . $filename)) {
        // تم النقل بنجاح
    }
}
```

---

## 7. معالجة الأخطاء

### Try-Catch

```php
try {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO movies (title_ar) VALUES (?)");
    $stmt->execute([$title]);
} catch (PDOException $e) {
    $error = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
    logActivity(0, 'database_error', $error);
}
```

### رسائل الخطأ

```php
if (!empty($error)) {
    echo '<div class="alert alert-danger">' . $error . '</div>';
}
```

---

## 8. إضافة صفحة جديدة

### الخطوات

1. **إنشاء الملف**
```php
<?php
require_once dirname(__FILE__) . '/includes/config.php';

// التحقق من تسجيل الدخول (إذا لزم الأمر)
if (!isAdminLoggedIn()) {
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}

$db = getDB();

// منطق المعالجة
// ...

?>
<!-- HTML -->
```

2. **إضافة رابط في التنقل**
```php
<a href="<?php echo SITE_URL; ?>/new-page.php">صفحة جديدة</a>
```

---

## 9. إضافة ميزة جديدة

### مثال: إضافة نظام التقييمات

1. **إنشاء جدول**
```sql
CREATE TABLE ratings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    movie_id INT NOT NULL,
    user_ip VARCHAR(45),
    rating INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);
```

2. **إضافة دالة في config.php**
```php
function addRating($movieId, $rating) {
    $db = getDB();
    $userIp = $_SERVER['REMOTE_ADDR'];
    
    $stmt = $db->prepare("
        INSERT INTO ratings (movie_id, user_ip, rating)
        VALUES (?, ?, ?)
    ");
    return $stmt->execute([$movieId, $userIp, $rating]);
}
```

3. **استخدام الدالة**
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $movieId = $_POST['movie_id'];
    $rating = $_POST['rating'];
    
    if (addRating($movieId, $rating)) {
        $success = 'تم حفظ التقييم بنجاح';
    }
}
```

---

## 10. الأمان

### قائمة التحقق الأمنية

- ✅ استخدام Prepared Statements دائماً
- ✅ تطهير جميع المخرجات
- ✅ التحقق من المدخلات على الخادم
- ✅ استخدام HTTPS في الإنتاج
- ✅ حماية ملفات حساسة بـ .htaccess
- ✅ تسجيل جميع الأنشطة الحساسة
- ✅ استخدام كلمات مرور قوية
- ✅ تحديث جميع المكتبات والتبعيات

### منع XSS

```php
// خطأ
echo $_GET['name'];

// صحيح
echo sanitizeOutput($_GET['name']);
```

### منع SQL Injection

```php
// خطأ
$query = "SELECT * FROM users WHERE id = " . $_GET['id'];

// صحيح
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_GET['id']]);
```

---

## 11. الأداء

### تحسينات الأداء

1. **استخدام الفهارس (Indexes)**
```sql
CREATE INDEX idx_movie_id ON video_sources(movie_id);
```

2. **Caching**
```php
// في IMDbFetcher
$cached = $this->getFromCache($imdbId);
if ($cached) return $cached;
```

3. **Lazy Loading**
```php
// تحميل البيانات عند الحاجة فقط
$genres = null;
if ($showGenres) {
    $genres = getMovieGenres($movieId);
}
```

4. **Pagination**
```php
$page = $_GET['page'] ?? 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

$stmt = $db->query("SELECT * FROM movies LIMIT $offset, $perPage");
```

---

## 12. الاختبار

### اختبار يدوي

1. اختبر جميع الصفحات
2. اختبر جميع النماذج
3. اختبر البحث والتصفية
4. اختبر على متصفحات مختلفة
5. اختبر على أجهزة مختلفة

### اختبار الأمان

```bash
# اختبر SQL Injection
?id=1' OR '1'='1

# اختبر XSS
?name=<script>alert('XSS')</script>

# اختبر Path Traversal
?file=../../../../etc/passwd
```

---

## 13. النشر (Deployment)

### قائمة التحقق قبل النشر

- ✅ تحديث جميع البيانات الحساسة (API Keys، كلمات المرور)
- ✅ تفعيل HTTPS
- ✅ إنشاء نسخة احتياطية من قاعدة البيانات
- ✅ اختبار شامل
- ✅ تحسين الأداء
- ✅ إعداد المراقبة والتنبيهات

### خطوات النشر

```bash
# 1. رفع الملفات
scp -r cinestream/ user@server:/var/www/

# 2. تعيين الصلاحيات
chmod 755 /var/www/cinestream/
chmod 755 /var/www/cinestream/uploads/
chmod 755 /var/www/cinestream/uploads/posters/

# 3. الوصول إلى معالج التثبيت
# http://yourdomain.com/install/

# 4. حذف مجلد التثبيت (اختياري)
rm -rf /var/www/cinestream/install/
```

---

## 14. استكشاف الأخطاء

### الخطأ: "خطأ في الاتصال بقاعدة البيانات"

**الحل**:
- تحقق من بيانات الاتصال في `includes/config.php`
- تأكد من أن خادم MySQL يعمل
- تأكد من أن المستخدم لديه صلاحيات

### الخطأ: "صور البوستر لا تظهر"

**الحل**:
- تأكد من أن المجلد `/uploads/posters/` موجود وقابل للكتابة
- تحقق من صلاحيات الملفات
- تحقق من رابط الصورة

### الخطأ: "فشل استيراد البيانات من IMDb"

**الحل**:
- تأكد من توفر مفتاح API
- تحقق من اتصالك بالإنترنت
- تحقق من صيغة معرف IMDb (يجب أن يكون مثل: tt0111161)

---

## 15. الموارد الإضافية

- [PHP Documentation](https://www.php.net/docs.php)
- [PDO Tutorial](https://www.php.net/manual/en/book.pdo.php)
- [Bootstrap Documentation](https://getbootstrap.com/docs/)
- [OMDb API](http://www.omdbapi.com/)
- [TMDb API](https://www.themoviedb.org/settings/api)

---

## الخلاصة

CineStream مصمم ليكون سهل الفهم والتطوير. اتبع الممارسات الأفضل والمبادئ الموضحة في هذا الدليل لضمان كود نظيف وآمن وقابل للصيانة.

**آخر تحديث**: 2025-10-24

