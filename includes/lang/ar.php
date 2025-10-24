<?php
/**
 * CineStream - ملف اللغة العربية
 */

if (!isset($lang)) { $lang = []; }
$lang = array_merge($lang, [
    // العام
    'site_name' => 'CineStream',
    'site_description' => 'منصة متخصصة في عرض الأفلام والمسلسلات بجودة عالية',
    'all_rights_reserved' => 'جميع الحقوق محفوظة',
    
    // التنقل
    'home' => 'الرئيسية',
    'movies' => 'الأفلام',
    'series' => 'المسلسلات',
    'search' => 'ابحث عن فيلم أو مسلسل...',
    'about_us' => 'عن الموقع',
    'about_description' => 'منصة متخصصة في عرض الأفلام والمسلسلات بجودة عالية',
    'quick_links' => 'روابط سريعة',
    'contact_us' => 'تواصل معنا',
    
    // الصفحة الرئيسية
    'latest_movies' => 'أحدث الأفلام',
    'latest_episodes' => 'أحدث الحلقات',
    'popular_movies' => 'الأفلام الشهيرة',
    'top_rated' => 'الأفضل تقييماً',
    'genres' => 'التصنيفات',
    'view_more' => 'عرض المزيد',
    
    // صفحة الفيلم/المسلسل
    'title' => 'العنوان',
    'year' => 'السنة',
    'rating' => 'التقييم',
    'director' => 'المخرج',
    'actors' => 'الممثلون',
    'genres_label' => 'التصنيفات',
    'description' => 'الوصف',
    'plot' => 'الحبكة',
    'watch_now' => 'شاهد الآن',
    'play' => 'تشغيل',
    'episode' => 'حلقة',
    'season' => 'موسم',
    'episodes' => 'الحلقات',
    'seasons' => 'المواسم',
    'imdb_rating' => 'تقييم IMDb',
    'votes' => 'أصوات',
    
    // البحث
    'search_results' => 'نتائج البحث',
    'no_results' => 'لم يتم العثور على نتائج',
    'search_query' => 'البحث عن',
    
    // الأخطاء
    'error' => 'خطأ',
    'not_found' => 'لم يتم العثور على الصفحة',
    'server_error' => 'حدث خطأ في الخادم',
    'database_error' => 'خطأ في قاعدة البيانات',
    
    // لوحة التحكم
    'admin_panel' => 'لوحة التحكم',
    'login' => 'تسجيل الدخول',
    'logout' => 'تسجيل الخروج',
    'username' => 'اسم المستخدم',
    'password' => 'كلمة المرور',
    'email' => 'البريد الإلكتروني',
    'remember_me' => 'تذكرني',
    'login_button' => 'دخول',
    'invalid_credentials' => 'بيانات دخول غير صحيحة',
    'session_expired' => 'انتهت جلسة العمل',
    
    // إدارة الأفلام
    'manage_movies' => 'إدارة الأفلام',
    'add_movie' => 'إضافة فيلم',
    'edit_movie' => 'تعديل الفيلم',
    'delete_movie' => 'حذف الفيلم',
    'movie_title' => 'عنوان الفيلم',
    'movie_description' => 'وصف الفيلم',
    'movie_year' => 'سنة الإنتاج',
    'movie_director' => 'المخرج',
    'movie_actors' => 'الممثلون',
    'movie_genres' => 'التصنيفات',
    'movie_poster' => 'صورة البوستر',
    'movie_rating' => 'التقييم',
    'import_from_imdb' => 'استيراد من IMDb',
    'imdb_id' => 'معرف IMDb',
    'imdb_url' => 'رابط IMDb',
    'import_preview' => 'معاينة الاستيراد',
    'confirm_import' => 'تأكيد الاستيراد',
    'import_success' => 'تم استيراد الفيلم بنجاح',
    'import_error' => 'حدث خطأ أثناء الاستيراد',
    
    // إدارة المسلسلات
    'manage_series' => 'إدارة المسلسلات',
    'add_series' => 'إضافة مسلسل',
    'edit_series' => 'تعديل المسلسل',
    'delete_series' => 'حذف المسلسل',
    'series_title' => 'عنوان المسلسل',
    'series_description' => 'وصف المسلسل',
    'add_season' => 'إضافة موسم',
    'add_episode' => 'إضافة حلقة',
    'episode_title' => 'عنوان الحلقة',
    'episode_number' => 'رقم الحلقة',
    'season_number' => 'رقم الموسم',
    'episode_description' => 'وصف الحلقة',
    
    // إدارة الفيديو
    'manage_videos' => 'إدارة الفيديوهات',
    'video_source' => 'مصدر الفيديو',
    'video_type' => 'نوع المشغل',
    'iframe_embed' => 'iframe خارجي',
    'google_drive' => 'Google Drive',
    'video_url' => 'رابط الفيديو',
    'embed_code' => 'كود التضمين',
    'google_drive_link' => 'رابط Google Drive',
    'google_drive_instructions' => 'الرجاء نسخ رابط المشاركة من Google Drive والصقه هنا',
    
    // إدارة التصنيفات
    'manage_genres' => 'إدارة التصنيفات',
    'add_genre' => 'إضافة تصنيف',
    'edit_genre' => 'تعديل التصنيف',
    'delete_genre' => 'حذف التصنيف',
    'genre_name' => 'اسم التصنيف',
    'genre_description' => 'وصف التصنيف',
    
    // إدارة المستخدمين
    'manage_users' => 'إدارة المستخدمين',
    'add_user' => 'إضافة مستخدم',
    'edit_user' => 'تعديل المستخدم',
    'delete_user' => 'حذف المستخدم',
    'user_role' => 'الدور',
    'admin' => 'مدير',
    'editor' => 'محرر',
    'viewer' => 'مشاهد',
    
    // الإعدادات
    'settings' => 'الإعدادات',
    'site_settings' => 'إعدادات الموقع',
    'site_title' => 'عنوان الموقع',
    'site_logo' => 'شعار الموقع',
    'site_description' => 'وصف الموقع',
    'primary_color' => 'اللون الأساسي',
    'default_language' => 'اللغة الافتراضية',
    'api_settings' => 'إعدادات API',
    'omdb_api_key' => 'مفتاح OMDb API',
    'tmdb_api_key' => 'مفتاح TMDb API',
    'save_settings' => 'حفظ الإعدادات',
    'settings_saved' => 'تم حفظ الإعدادات بنجاح',
    
    // الأزرار
    'save' => 'حفظ',
    'cancel' => 'إلغاء',
    'delete' => 'حذف',
    'edit' => 'تعديل',
    'add' => 'إضافة',
    'back' => 'رجوع',
    'submit' => 'إرسال',
    'close' => 'إغلاق',
    'confirm' => 'تأكيد',
    'confirm_delete' => 'هل أنت متأكد من حذف هذا العنصر؟',
    'yes' => 'نعم',
    'no' => 'لا',
    
    // الرسائل
    'success' => 'تم بنجاح',
    'error_message' => 'حدث خطأ',
    'required_field' => 'هذا الحقل مطلوب',
    'invalid_email' => 'البريد الإلكتروني غير صحيح',
    'file_too_large' => 'حجم الملف كبير جداً',
    'invalid_file_type' => 'نوع الملف غير مدعوم',
];
?>

