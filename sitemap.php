<?php
/**
 * CineStream - XML Sitemap
 * خريطة الموقع
 */

require_once dirname(__FILE__) . '/includes/config.php';

header('Content-Type: application/xml; charset=utf-8');

$db = getDB();

// الحصول على الأفلام
$stmt = $db->query("
    SELECT id, slug_ar, created_at, updated_at 
    FROM movies 
    WHERE is_published = 1 
    ORDER BY updated_at DESC
");
$movies = $stmt->fetchAll();

// الحصول على المسلسلات
$stmt = $db->query("
    SELECT id, slug_ar, created_at, updated_at 
    FROM series 
    WHERE is_published = 1 
    ORDER BY updated_at DESC
");
$series = $stmt->fetchAll();

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Home Page -->
    <url>
        <loc><?php echo SITE_URL; ?>/</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    
    <!-- Movies Page -->
    <url>
        <loc><?php echo SITE_URL; ?>/movies.php</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    
    <!-- Series Page -->
    <url>
        <loc><?php echo SITE_URL; ?>/series.php</loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    
    <!-- Movies -->
    <?php foreach ($movies as $movie): ?>
    <url>
        <loc><?php echo SITE_URL; ?>/movie.php?id=<?php echo $movie['id']; ?></loc>
        <lastmod><?php echo date('Y-m-d', strtotime($movie['updated_at'])); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    <?php endforeach; ?>
    
    <!-- Series -->
    <?php foreach ($series as $s): ?>
    <url>
        <loc><?php echo SITE_URL; ?>/series.php?id=<?php echo $s['id']; ?></loc>
        <lastmod><?php echo date('Y-m-d', strtotime($s['updated_at'])); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    <?php endforeach; ?>
</urlset>
