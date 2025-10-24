/**
 * CineStream - Main JavaScript File
 */

// تهيئة عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    initializeTooltips();
    initializeModals();
    initializeFormValidation();
});

/**
 * تهيئة Tooltips من Bootstrap
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * تهيئة Modals من Bootstrap
 */
function initializeModals() {
    const modalTriggers = document.querySelectorAll('[data-bs-toggle="modal"]');
    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function() {
            const targetId = this.getAttribute('data-bs-target');
            const modal = new bootstrap.Modal(document.querySelector(targetId));
            modal.show();
        });
    });
}

/**
 * التحقق من صحة النماذج
 */
function initializeFormValidation() {
    const forms = document.querySelectorAll('form[data-validate="true"]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
}

/**
 * عرض رسالة نجاح
 */
function showSuccess(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success alert-dismissible fade show';
    alertDiv.setAttribute('role', 'alert');
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('main') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

/**
 * عرض رسالة خطأ
 */
function showError(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-danger alert-dismissible fade show';
    alertDiv.setAttribute('role', 'alert');
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('main') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

/**
 * تحميل محتوى عبر AJAX
 */
function loadContent(url, targetElement) {
    const target = document.querySelector(targetElement);
    if (!target) return;
    
    target.innerHTML = '<div class="spinner"></div>';
    
    fetch(url)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(data => {
            target.innerHTML = data;
            initializeTooltips();
            initializeModals();
        })
        .catch(error => {
            console.error('Error:', error);
            target.innerHTML = '<div class="alert alert-danger">حدث خطأ في تحميل المحتوى</div>';
        });
}

/**
 * حذف عنصر مع تأكيد
 */
function confirmDelete(url, message = 'هل أنت متأكد من حذف هذا العنصر؟') {
    if (confirm(message)) {
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccess(data.message || 'تم الحذف بنجاح');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showError(data.message || 'حدث خطأ أثناء الحذف');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('حدث خطأ في الاتصال بالخادم');
        });
    }
}

/**
 * تحميل صورة معاينة
 */
function previewImage(inputElement, previewElement) {
    const file = inputElement.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.querySelector(previewElement);
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        };
        reader.readAsDataURL(file);
    }
}

/**
 * تنسيق الأرقام بفواصل
 */
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

/**
 * تحويل التقييم إلى نجوم
 */
function renderStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 !== 0;
    let stars = '';
    
    for (let i = 0; i < fullStars; i++) {
        stars += '<i class="fas fa-star"></i>';
    }
    
    if (hasHalfStar) {
        stars += '<i class="fas fa-star-half-alt"></i>';
    }
    
    const emptyStars = 5 - Math.ceil(rating);
    for (let i = 0; i < emptyStars; i++) {
        stars += '<i class="far fa-star"></i>';
    }
    
    return stars;
}

/**
 * تنسيق التاريخ
 */
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('ar-SA', options);
}

/**
 * تحميل أكثر (Infinite Scroll)
 */
function initializeInfiniteScroll(loadMoreUrl, containerSelector) {
    let isLoading = false;
    let page = 1;
    
    window.addEventListener('scroll', function() {
        if (isLoading) return;
        
        const scrollPosition = window.innerHeight + window.scrollY;
        const documentHeight = document.documentElement.scrollHeight;
        
        if (scrollPosition >= documentHeight - 500) {
            isLoading = true;
            page++;
            
            fetch(loadMoreUrl + '?page=' + page)
                .then(response => response.text())
                .then(data => {
                    const container = document.querySelector(containerSelector);
                    container.insertAdjacentHTML('beforeend', data);
                    isLoading = false;
                    initializeTooltips();
                })
                .catch(error => {
                    console.error('Error:', error);
                    isLoading = false;
                });
        }
    });
}

/**
 * البحث الفوري (Live Search)
 */
function initializeLiveSearch(inputSelector, resultsSelector, searchUrl) {
    const searchInput = document.querySelector(inputSelector);
    const resultsContainer = document.querySelector(resultsSelector);
    
    if (!searchInput || !resultsContainer) return;
    
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            resultsContainer.innerHTML = '';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(searchUrl + '?q=' + encodeURIComponent(query))
                .then(response => response.text())
                .then(data => {
                    resultsContainer.innerHTML = data;
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }, 300);
    });
}

/**
 * تحويل رابط Google Drive إلى رابط عرض
 */
function convertGoogleDriveLink(shareLink) {
    // استخراج معرف الملف من رابط المشاركة
    const match = shareLink.match(/\/d\/([a-zA-Z0-9-_]+)/);
    if (match && match[1]) {
        return 'https://drive.google.com/file/d/' + match[1] + '/preview';
    }
    return shareLink;
}

/**
 * إنشاء مشغل فيديو آمن
 */
function createSafeVideoPlayer(containerId, videoData) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    let playerHTML = '';
    
    if (videoData.type === 'google_drive') {
        const previewLink = convertGoogleDriveLink(videoData.url);
        playerHTML = `
            <iframe 
                src="${previewLink}" 
                width="100%" 
                height="600" 
                allow="autoplay" 
                sandbox="allow-same-origin allow-scripts allow-popups"
            ></iframe>
        `;
    } else if (videoData.type === 'iframe') {
        // تصفية iframe للأمان
        playerHTML = sanitizeIframe(videoData.url);
    } else if (videoData.type === 'html5') {
        playerHTML = `
            <video width="100%" height="600" controls>
                <source src="${videoData.url}" type="video/mp4">
                متصفحك لا يدعم تشغيل الفيديو
            </video>
        `;
    }
    
    container.innerHTML = playerHTML;
}

/**
 * تصفية iframe للأمان
 */
function sanitizeIframe(iframeCode) {
    // إزالة أي سكريبتات خطيرة
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = iframeCode;
    
    const iframe = tempDiv.querySelector('iframe');
    if (iframe) {
        // إضافة sandbox للأمان
        iframe.setAttribute('sandbox', 'allow-same-origin allow-scripts allow-popups');
        
        // إزالة أي معالجات أحداث
        const attributes = iframe.attributes;
        for (let i = attributes.length - 1; i >= 0; i--) {
            const attr = attributes[i];
            if (attr.name.startsWith('on')) {
                iframe.removeAttribute(attr.name);
            }
        }
    }
    
    return tempDiv.innerHTML;
}

/**
 * مراقب الأداء
 */
function logPerformance() {
    if (window.performance && window.performance.timing) {
        const timing = window.performance.timing;
        const loadTime = timing.loadEventEnd - timing.navigationStart;
        console.log('Page Load Time: ' + loadTime + 'ms');
    }
}

// تسجيل الأداء عند تحميل الصفحة
window.addEventListener('load', logPerformance);

/**
 * معالج الأخطاء العام
 */
window.addEventListener('error', function(event) {
    console.error('Global Error:', event.error);
    // يمكن إرسال الخطأ إلى خادم للتسجيل
});

/**
 * معالج الأخطاء غير المعالجة في Promises
 */
window.addEventListener('unhandledrejection', function(event) {
    console.error('Unhandled Promise Rejection:', event.reason);
});

