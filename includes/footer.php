<?php
/**
 * CineStream - Footer المشترك
 */
?>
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

