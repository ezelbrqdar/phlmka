<?php
/**
 * CineStream - IMDb Data Fetcher
 * 
 * يجلب بيانات الأفلام والمسلسلات من IMDb عبر:
 * 1. OMDb API (الأفضل)
 * 2. TMDb API (بديل)
 * 3. Web Scraping (fallback)
 */

class IMDbFetcher {
    private $omdbKey;
    private $tmdbKey;
    private $cacheDir;
    private $cacheExpiry = 604800; // 7 أيام
    
    public function __construct($omdbKey = '', $tmdbKey = '') {
        $this->omdbKey = $omdbKey;
        $this->tmdbKey = $tmdbKey;
        $this->cacheDir = sys_get_temp_dir() . '/cinestream_cache';
        
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }
    
    /**
     * جلب بيانات فيلم من IMDb
     * 
     * @param string $imdbId معرف IMDb (مثل: tt0111161)
     * @param string $title عنوان الفيلم (للبحث إذا لم يتوفر ID)
     * @param string $year سنة الإنتاج
     * @return array بيانات الفيلم
     */
    public function fetchMovie($imdbId = '', $title = '', $year = '') {
        // محاولة جلب من الـ cache أولاً
        if ($imdbId) {
            $cached = $this->getFromCache($imdbId);
            if ($cached) {
                return $cached;
            }
        }
        
        $data = [];
        
        // محاولة جلب من OMDb API
        if ($this->omdbKey) {
            $data = $this->fetchFromOMDb($imdbId, $title, $year);
            if (!empty($data)) {
                if ($imdbId) {
                    $this->saveToCache($imdbId, $data);
                }
                return $data;
            }
        }
        
        // محاولة جلب من TMDb API
        if ($this->tmdbKey) {
            $data = $this->fetchFromTMDb($title, $year);
            if (!empty($data)) {
                if ($imdbId) {
                    $this->saveToCache($imdbId, $data);
                }
                return $data;
            }
        }
        
        // fallback: Web Scraping
        if ($imdbId) {
            $data = $this->scrapeIMDb($imdbId);
            if (!empty($data)) {
                $this->saveToCache($imdbId, $data);
                return $data;
            }
        }
        
        return [];
    }
    
    /**
     * جلب البيانات من OMDb API
     */
    private function fetchFromOMDb($imdbId = '', $title = '', $year = '') {
        $url = 'https://www.omdbapi.com/?apikey=' . urlencode($this->omdbKey);
        
        if ($imdbId) {
            $url .= '&i=' . urlencode($imdbId);
        } else {
            $url .= '&t=' . urlencode($title);
            if ($year) {
                $url .= '&y=' . urlencode($year);
            }
        }
        
        $url .= '&type=movie&plot=full';
        
        try {
            $response = $this->curlRequest($url);
            $json = json_decode($response, true);
            
            if ($json && $json['Response'] === 'True') {
                return $this->normalizeOMDbData($json);
            }
        } catch (Exception $e) {
            error_log('OMDb API Error: ' . $e->getMessage());
        }
        
        return [];
    }
    
    /**
     * تحويل بيانات OMDb إلى الصيغة الموحدة
     */
    private function normalizeOMDbData($data) {
        return [
            'title' => $data['Title'] ?? '',
            'description' => $data['Plot'] ?? '',
            'year' => (int)($data['Year'] ?? 0),
            'genres' => array_filter(explode(', ', $data['Genre'] ?? '')),
            'actors' => array_filter(explode(', ', $data['Actors'] ?? '')),
            'director' => $data['Director'] ?? '',
            'rating' => (float)($data['imdbRating'] ?? 0),
            'votes' => (int)($data['imdbVotes'] ?? 0),
            'poster' => ($data['Poster'] !== 'N/A') ? $data['Poster'] : '',
            'imdb_id' => $data['imdbID'] ?? '',
            'source' => 'OMDb',
            'imported_at' => date('Y-m-d H:i:s'),
        ];
    }
    
    /**
     * جلب البيانات من TMDb API
     */
    private function fetchFromTMDb($title = '', $year = '') {
        $searchUrl = 'https://api.themoviedb.org/3/search/movie?api_key=' . urlencode($this->tmdbKey);
        $searchUrl .= '&query=' . urlencode($title);
        if ($year) {
            $searchUrl .= '&year=' . urlencode($year);
        }
        
        try {
            $response = $this->curlRequest($searchUrl);
            $json = json_decode($response, true);
            
            if ($json && isset($json['results']) && !empty($json['results'])) {
                $movie = $json['results'][0];
                $movieId = $movie['id'];
                
                // جلب التفاصيل الكاملة
                $detailsUrl = 'https://api.themoviedb.org/3/movie/' . $movieId . '?api_key=' . urlencode($this->tmdbKey);
                $detailsResponse = $this->curlRequest($detailsUrl);
                $details = json_decode($detailsResponse, true);
                
                return $this->normalizeTMDbData($details);
            }
        } catch (Exception $e) {
            error_log('TMDb API Error: ' . $e->getMessage());
        }
        
        return [];
    }
    
    /**
     * تحويل بيانات TMDb إلى الصيغة الموحدة
     */
    private function normalizeTMDbData($data) {
        $genres = [];
        if (isset($data['genres'])) {
            foreach ($data['genres'] as $genre) {
                $genres[] = $genre['name'];
            }
        }
        
        return [
            'title' => $data['title'] ?? '',
            'description' => $data['overview'] ?? '',
            'year' => (int)(substr($data['release_date'] ?? '', 0, 4)),
            'genres' => $genres,
            'actors' => [], // TMDb يتطلب طلب منفصل للممثلين
            'director' => '',
            'rating' => (float)($data['vote_average'] ?? 0),
            'votes' => (int)($data['vote_count'] ?? 0),
            'poster' => $data['poster_path'] ? 'https://image.tmdb.org/t/p/w500' . $data['poster_path'] : '',
            'imdb_id' => $data['imdb_id'] ?? '',
            'source' => 'TMDb',
            'imported_at' => date('Y-m-d H:i:s'),
        ];
    }
    
    /**
     * جلب البيانات من خلال Web Scraping
     */
    private function scrapeIMDb($imdbId) {
        $url = 'https://www.imdb.com/title/' . urlencode($imdbId) . '/';
        
        try {
            $html = $this->curlRequest($url);
            
            // استخدام DOMDocument و XPath لاستخراج البيانات
            if (!extension_loaded('dom')) {
                throw new Exception('DOM extension is not loaded.');
            }
            $dom = new DOMDocument();
            @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
            $xpath = new DOMXPath($dom);
            
            $data = [
                'title' => $this->scrapeTitle($xpath),
                'description' => $this->scrapeDescription($xpath),
                'year' => $this->scrapeYear($xpath),
                'genres' => $this->scrapeGenres($xpath),
                'actors' => $this->scrapeActors($xpath),
                'director' => $this->scrapeDirector($xpath),
                'rating' => $this->scrapeRating($xpath),
                'votes' => $this->scrapeVotes($xpath),
                'poster' => $this->scrapePoster($xpath),
                'imdb_id' => $imdbId,
                'source' => 'Scraped',
                'imported_at' => date('Y-m-d H:i:s'),
            ];
            
            return array_filter($data, function($v) { return $v !== null && $v !== ''; });
        } catch (Exception $e) {
            error_log('IMDb Scraping Error: ' . $e->getMessage());
        }
        
        return [];
    }
    
    /**
     * استخراج العنوان من صفحة IMDb
     */
    private function scrapeTitle($xpath) {
        $nodes = $xpath->query("//h1[@data-testid='hero-title-block__title']");
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->textContent);
        }
        return null;
    }
    
    /**
     * استخراج الوصف من صفحة IMDb
     */
    private function scrapeDescription($xpath) {
        $nodes = $xpath->query("//span[@data-testid='plot-xl']");
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->textContent);
        }
        return null;
    }
    
    /**
     * استخراج سنة الإنتاج
     */
    private function scrapeYear($xpath) {
        $nodes = $xpath->query("//a[contains(@href, '/year/')]");
        if ($nodes->length > 0) {
            return (int)trim($nodes->item(0)->textContent);
        }
        return null;
    }
    
    /**
     * استخراج التصنيفات
     */
    private function scrapeGenres($xpath) {
        $genres = [];
        $nodes = $xpath->query("//a[contains(@href, '/search/title/?genres=')]");
        foreach ($nodes as $node) {
            $genres[] = trim($node->textContent);
        }
        return $genres;
    }
    
    /**
     * استخراج الممثلين
     */
    private function scrapeActors($xpath) {
        $actors = [];
        $nodes = $xpath->query("//a[contains(@href, '/name/')]");
        for ($i = 0; $i < min(5, $nodes->length); $i++) {
            $actors[] = trim($nodes->item($i)->textContent);
        }
        return $actors;
    }
    
    /**
     * استخراج المخرج
     */
    private function scrapeDirector($xpath) {
        $nodes = $xpath->query("//a[contains(., 'Director')]");
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->textContent);
        }
        return null;
    }
    
    /**
     * استخراج التقييم
     */
    private function scrapeRating($xpath) {
        $nodes = $xpath->query("//span[@data-testid='ratingGroup--imdb-rating']");
        if ($nodes->length > 0) {
            $rating = trim($nodes->item(0)->textContent);
            return (float)$rating;
        }
        return null;
    }
    
    /**
     * استخراج عدد الأصوات
     */
    private function scrapeVotes($xpath) {
        $nodes = $xpath->query("//span[@data-testid='ratingGroup--vote-count']");
        if ($nodes->length > 0) {
            $votes = trim($nodes->item(0)->textContent);
            $votes = preg_replace('/[^0-9]/', '', $votes);
            return (int)$votes;
        }
        return null;
    }
    
    /**
     * استخراج صورة البوستر
     */
    private function scrapePoster($xpath) {
        $nodes = $xpath->query("//img[@alt='Poster']");
        if ($nodes->length > 0) {
            $src = $nodes->item(0)->getAttribute('src');
            // تحويل رابط الصورة إلى نسخة عالية الجودة
            $src = preg_replace('/_V1_.*?\.jpg/', '_V1_QL75.jpg', $src);
            return $src;
        }
        return null;
    }
    
    /**
     * تنفيذ طلب cURL
     */
    private function curlRequest($url) {
        if (!extension_loaded('curl')) {
            throw new Exception('cURL extension is not loaded.');
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception('HTTP Error: ' . $httpCode);
        }
        
        return $response;
    }
    
    /**
     * حفظ البيانات في الـ cache
     */
    private function saveToCache($key, $data) {
        $cacheFile = $this->cacheDir . '/' . md5($key) . '.json';
        file_put_contents($cacheFile, json_encode($data));
    }
    
    /**
     * جلب البيانات من الـ cache
     */
    private function getFromCache($key) {
        $cacheFile = $this->cacheDir . '/' . md5($key) . '.json';
        
        if (file_exists($cacheFile)) {
            $age = time() - filemtime($cacheFile);
            if ($age < $this->cacheExpiry) {
                return json_decode(file_get_contents($cacheFile), true);
            }
            unlink($cacheFile);
        }
        
        return null;
    }
    
    /**
     * تحميل صورة البوستر محليًا
     */
    public function downloadPoster($posterUrl, $filename) {
        if (empty($posterUrl)) {
            return false;
        }
        
        try {
            if (!extension_loaded('curl')) {
                throw new Exception('cURL extension is not loaded.');
            }
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $posterUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            
            $imageData = curl_exec($ch);
            curl_close($ch);
            
            if ($imageData) {
                $filepath = POSTERS_PATH . '/' . $filename;
                file_put_contents($filepath, $imageData);
                return true;
            }
        } catch (Exception $e) {
            error_log('Poster Download Error: ' . $e->getMessage());
        }
        
        return false;
    }
}
?>

