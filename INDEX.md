# فهرس CineStream الشامل

## ملفات التوثيق

| الملف | الوصف | الاستخدام |
|------|-------|---------|
| README.md | دليل المستخدم والتثبيت | ابدأ هنا |
| QUICK_START.md | دليل البدء السريع | تثبيت سريع |
| DEVELOPER_GUIDE.md | دليل المطورين | للمطورين |
| TESTING_GUIDE.md | دليل الاختبار | اختبار النظام |
| FILES_STRUCTURE.md | هيكل الملفات | فهم البنية |
| INDEX.md | هذا الملف | الملاحة |

## الملفات الرئيسية

### الصفحات الأمامية

| الملف | الوصف | الميزات |
|------|-------|--------|
| index.php | الصفحة الرئيسية | أحدث الأفلام، التصنيفات |
| movie.php | صفحة الفيلم | معلومات، فيديو، أفلام مشابهة |
| series.php | قائمة المسلسلات | عرض جميع المسلسلات |
| search.php | البحث | بحث في الأفلام والمسلسلات |
| sitemap.php | خريطة الموقع | XML Sitemap للـ SEO |

### لوحة التحكم

| الملف | الوصف | الوظائف |
|------|-------|--------|
| admin/login.php | تسجيل الدخول | تسجيل دخول آمن |
| admin/logout.php | تسجيل الخروج | إنهاء الجلسة |
| admin/dashboard.php | لوحة التحكم | إحصائيات وملخص |
| admin/movies.php | إدارة الأفلام | إضافة، تعديل، حذف |

### ملفات الإعدادات

| الملف | الوصف | المحتوى |
|------|-------|--------|
| includes/config.php | الإعدادات الرئيسية | ثوابت، دوال، اتصال DB |
| includes/header.php | رأس الصفحة | navbar، بحث |
| includes/footer.php | تذييل الصفحة | معلومات، روابط |
| includes/lang/ar.php | اللغة العربية | ترجمات عربية |
| includes/lang/en.php | اللغة الإنجليزية | ترجمات إنجليزية |

### المكتبات

| الملف | الوصف | الفئات |
|------|-------|--------|
| lib/imdb_fetcher.php | جلب بيانات IMDb | IMDbFetcher class |

### الأصول

| الملف | الوصف | الاستخدام |
|------|-------|---------|
| assets/css/style.css | ملف CSS | تصميم الموقع |
| assets/js/main.js | ملف JavaScript | وظائف الموقع |

### الإعدادات

| الملف | الوصف | الاستخدام |
|------|-------|---------|
| .htaccess | إعدادات Apache | روابط صديقة، أمان |
| install/index.php | معالج التثبيت | تثبيت النظام |
| install/database.sql | ملف قاعدة البيانات | إنشاء الجداول |

## الدوال الرئيسية

### دوال قاعدة البيانات

```php
getDB()                    // الحصول على اتصال قاعدة البيانات
isAdminLoggedIn()          // التحقق من تسجيل الدخول
getCurrentAdminId()        // الحصول على معرف المدير الحالي
```

### دوال الأمان

```php
sanitizeOutput($data)      // تطهير المخرجات (منع XSS)
isValidEmail($email)       // التحقق من البريد الإلكتروني
validateInput($data)       // التحقق من المدخلات
```

### دوال المساعدة

```php
generateSlug($text, $lang) // توليد slug من النص
logActivity($id, $action, $details) // تسجيل النشاطات
formatDate($date)          // تنسيق التاريخ
```

## جداول قاعدة البيانات

| الجدول | الوصف | الحقول الرئيسية |
|-------|-------|-----------------|
| settings | إعدادات الموقع | site_name, site_url, logo |
| admins | حسابات المديرين | username, email, password |
| genres | التصنيفات | name_ar, name_en, slug_ar |
| movies | الأفلام | title_ar, title_en, rating |
| movie_genres | ربط الأفلام بالتصنيفات | movie_id, genre_id |
| series | المسلسلات | title_ar, title_en, year_start |
| seasons | مواسم المسلسلات | series_id, season_number |
| episodes | حلقات المسلسلات | season_id, episode_number |
| video_sources | مصادر الفيديو | movie_id, type, url |
| import_logs | سجل الاستيراد | movie_id, source, status |
| activity_logs | سجل النشاطات | admin_id, action, details |

## الثوابت المهمة

```php
SITE_URL              // رابط الموقع
SITE_NAME             // اسم الموقع
ADMIN_URL             // رابط لوحة التحكم
INCLUDES_PATH         // مسار مجلد includes
POSTERS_PATH          // مسار مجلد البوستر
DEFAULT_LANGUAGE      // اللغة الافتراضية
ITEMS_PER_PAGE        // عدد العناصر في الصفحة
MAX_UPLOAD_SIZE       // حد أقصى لحجم الملف
ALLOWED_IMAGE_TYPES   // أنواع الصور المسموحة
```

## المتغيرات العامة

```php
$_SESSION['admin_id']        // معرف المدير الحالي
$_SESSION['admin_username']  // اسم المستخدم
$_SESSION['language']        // اللغة الحالية
$lang                        // مصفوفة الترجمات
$db                          // كائن قاعدة البيانات
```

## الروابط المهمة

| الرابط | الوصف |
|-------|-------|
| / | الصفحة الرئيسية |
| /movie.php?id=1 | صفحة الفيلم |
| /series.php | قائمة المسلسلات |
| /search.php?q=keyword | البحث |
| /sitemap.php | خريطة الموقع |
| /admin/ | لوحة التحكم |
| /admin/login.php | تسجيل الدخول |
| /admin/movies.php | إدارة الأفلام |
| /install/ | معالج التثبيت |

## نصائح سريعة

### للمستخدمين
- ابدأ بقراءة README.md
- استخدم QUICK_START.md للتثبيت السريع
- راجع الأسئلة الشائعة عند الحاجة

### للمطورين
- اقرأ DEVELOPER_GUIDE.md أولاً
- افهم البنية من FILES_STRUCTURE.md
- استخدم TESTING_GUIDE.md للاختبار

### للأمان
- استخدم Prepared Statements دائماً
- طهّر جميع المخرجات
- تحقق من المدخلات على الخادم
- استخدم HTTPS في الإنتاج

### للأداء
- استخدم CDN للصور
- فعّل Caching
- استخدم Pagination
- راقب قاعدة البيانات

## الإصدار والتاريخ

**الإصدار**: 1.0.0  
**تاريخ الإنشاء**: 2025-10-24  
**آخر تحديث**: 2025-10-24

---

**ملاحظة**: هذا الفهرس يساعدك على الملاحة السريعة في المشروع. استخدمه كمرجع سريع.
