<?php 
/**
 *
 *  orange setting managment
 *
 **/
if (!defined('ABSPATH')) {  
    exit; // Exit if accessed directly
}

class AffiliateArticleFacade {
    protected $scheduler;
    protected $generator;

    public function __construct() {
        $this->scheduler = new ArticleScheduler();
        $this->generator = new ArticleProcessor();

        add_action('wp', [$this->scheduler, 'schedule'] );
        add_action('generate_affiliate_article_hook', [$this->generator, 'process'] );
    }

    public function manual_generate() {
        $this->generator->process();
    }

    public function reset_process() {
        delete_option('processed_affiliate_keywords');
        delete_option('affiliate_generation_complete');
        wp_clear_scheduled_hook('generate_affiliate_article_hook');
    }
}

// Scheduler
class ArticleScheduler {
    public function schedule() {
        if (!wp_next_scheduled('generate_affiliate_article_hook')) {
            wp_schedule_event(time(), 'every_minute', 'generate_affiliate_article_hook');
        }
    }
}

// Main Processor
class ArticleProcessor {
    private $keywords_queue = [
        "best wireless earbuds 2025",
        "best gaming laptops",
        "best coffee makers 2025"
    ];

    public function process() {
        $processed = get_option('processed_affiliate_keywords', []);
        error_log("Processing affiliate articles" . implode(', ', $processed));

        foreach ($this->keywords_queue as $keyword) {
            if (!in_array($keyword, $processed)) {
                $article = new ArticleGenerator($keyword);
                $article->generate();

                $processed[] = $keyword;
                update_option('processed_affiliate_keywords', $processed);
                break;
            }
        }

        if (count($processed) >= count($this->keywords_queue)) {
            wp_clear_scheduled_hook('generate_affiliate_article_hook');
            update_option('affiliate_generation_complete', true);
            error_log("All affiliate articles generated successfully.");
        }
    }
}

// Responsible for a single article generation
class ArticleGenerator {
    private $keyword;
    private $gemini_api_key = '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';
    private $google_api_key = 'YOUR_GOOGLE_CUSTOM_SEARCH_API_KEY_HERE';
    private $google_cx_id   = 'b07a0407ce79c42c8';

    public function __construct($keyword) {
        $this->keyword = $keyword;
    }

    public function generate() {
        $content = $this->generate_content();
        if (!$content) return;
        error_log("Content generated for keyword: {$this->keyword}");
        $images = $this->fetch_images();
        $post_id = $this->create_post($content, $images);

        if ($post_id) {
            error_log("Article created for '{$this->keyword}' with Post ID: $post_id");
        }
    }

    private function generate_content() {
        $prompt = "Write a comprehensive product review article about '{$this->keyword}'..."; // (trimmed)

        error_log("Generating content for keyword: {$this->keyword}");

        if (empty($this->gemini_api_key)) {
            error_log("Gemini API key is not set.");
            return false;
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . $this->gemini_api_key;

        $data = [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 8192
            ]
        ];

        $response = wp_remote_post($url, [
            'headers' => ['Content-Type' => 'application/json'],
            'body'    => json_encode($data),
            'timeout' => 60
        ]);

        if (is_wp_error($response)) return false;

        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);

        return $result['candidates'][0]['content']['parts'][0]['text'] ?? false;
    }

    private function fetch_images() {
        $url = "https://www.googleapis.com/customsearch/v1";
        $params = [
            'key' => $this->google_api_key,
            'cx' => $this->google_cx_id,
            'q' => $this->keyword,
            'searchType' => 'image',
            'num' => 5,
            'safe' => 'active',
        ];

        $response = wp_remote_get($url . '?' . http_build_query($params));

        if (is_wp_error($response)) return [];

        $result = json_decode(wp_remote_retrieve_body($response), true);

        $images = [];
        foreach ($result['items'] ?? [] as $item) {
            $images[] = [
                'url' => $item['link'],
                'title' => $item['title'] ?? '',
                'thumbnail' => $item['image']['thumbnailLink'] ?? ''
            ];
        }

        return $images;
    }

    private function create_post($content, $images) {

        $title = $this->extract_title($content) ?: $this->fallback_title();
        $content = $this->add_images_to_content($content, $images);


        $post_id = wp_insert_post([
            'post_title'   => sanitize_text_field($title),
            'post_content' => $content,
            'post_status'  => 'publish',
            'post_type'    => 'post',
            'post_author'  => 1,
            'meta_input'   => [
                'generated_keyword' => $this->keyword,
                'generation_date'   => current_time('mysql')
            ]
        ]);
        error_log("Post created with ID: $post_id for keyword: {$this->keyword}");

        if ($post_id && !is_wp_error($post_id)) {
            if (!empty($images)) $this->set_featured_image($post_id, $images[0]['url']);
            return $post_id;
        }

        return false;
    }

    private function extract_title($content) {
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/i', $content, $matches)) return strip_tags($matches[1]);
        if (preg_match('/^#\s*(.+)$/m', $content, $matches)) return strip_tags($matches[1]);
        return false;
    }

    private function fallback_title() {
        return "Top {$this->keyword} in 2025";
    }

    private function add_images_to_content($content, $images) {
        $paragraphs = explode('</p>', $content);
        foreach ($images as $i => $img) {
            if ($i >= 3) break;
            $html = '<div class="img-block"><img src="' . esc_url($img['url']) . '" style="max-width:100%"></div>';
            $index = min(($i + 1) * 3, count($paragraphs) - 1);
            if (isset($paragraphs[$index])) $paragraphs[$index] .= $html;
        }
        return implode('</p>', $paragraphs);
    }

    private function set_featured_image($post_id, $url) {
        $upload_dir = wp_upload_dir();
        $get = wp_remote_get($url);

        if (is_wp_error($get)) return;

        $filename = basename($url);
        $path = $upload_dir['path'] . '/' . $filename;
        file_put_contents($path, wp_remote_retrieve_body($get));

        $filetype = wp_check_filetype($filename);
        $attachment = [
            'post_mime_type' => $filetype['type'],
            'post_title'     => sanitize_file_name($filename),
            'post_status'    => 'inherit'
        ];

        $attach_id = wp_insert_attachment($attachment, $path, $post_id);

        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attach_data = wp_generate_attachment_metadata($attach_id, $path);
        wp_update_attachment_metadata($attach_id, $attach_data);
        set_post_thumbnail($post_id, $attach_id);
    }
}

    // Initialization
    /* add_action('init', function() {
        new AffiliateArticleFacade();
    }); */

// Cron schedule
add_filter('cron_schedules', function($schedules) {
    $schedules['every_minute'] = ['interval' => 60, 'display' => __('Every Minute')];
    return $schedules;
});




