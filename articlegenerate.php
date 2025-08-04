<?php
/**
 * Plugin Name: content-autometion
 * Plugin URI: https://waatechdigital.com/
 * Description: A WordPress plugin that automates content creation using AI, enhancing your blogging experience with intelligent suggestions and optimizations.
 * Version: 1.0.1
 * Tested up to: 6.8.1
 * Author: waatechdigital
 * Author URI: https://waatechdigital.com
 * License: GPL2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: content-autometion
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/include/Class_content_setting_managment.php';



class Auto_Article_Publisher {

    private $apikey;

    private $otco_sett_instanc;
    
   /*private $gemini_api_key = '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';
    private $google_api_key = 'YOUR_GOOGLE_API_KEY';
    private $google_cx_id   = 'b07a0407ce79c42c8';*/
    
    private $keywords       = [
        "best wireless earbuds 2025",
        "best gaming laptops",
        "best coffee makers 2025"
    ];

    public function __construct() {
        $this->apikey = trim(get_option('otco_geminiApi'));

        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('admin_init', [$this, 'otco_initialize_settings']);
    }

    public function register_admin_menu() {
        // Main menu
        add_menu_page(
            'Auto Post Generator',
            'Auto Post Generator',
            'manage_options',
            'auto-post-generator',
            [$this, 'generate_and_publish_articles']
        );

        // Submenu under "Auto Post Generator"
        add_submenu_page(
            'auto-post-generator', // Parent slug
            'Setting', // Page title
            'Setting', // Menu title
            'manage_options', // Capability
            'manual-post-generator', // Menu slug
            [$this, 'setting_page_auto'] // Callback function
        );
    }


    public function setting_page_auto() {
        echo '<div class="wrap"><h2>Auto Post Generator Settings</h2>';
        echo '<p>Configure your settings here.</p>';
        
          $this->otco_setting_fields();

        echo '</div>';
    }


    public function otco_initialize_settings() {
        $content_setting_manager = new Class_content_setting_managment();
        $content_setting_manager->otco_settings_init();
    }

    public function otco_setting_fields() {
        $content_setting_manager = new Class_content_setting_managment();
        $content_setting_manager->otco_all_setting_fields();
    }


    public function generate_and_publish_articles() {
    $keywords = ["best wireless earbuds 2025", "best gaming laptops", "best coffee makers 2025"];

    $api_key = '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';  // Your OpenRouter API key
    $model = 'google/gemini-2.5-pro';

    $google_api_key = 'AIzaSyBhPf_XRg3bepj6QlEYL3IRjcBcNrLfcEI'; //get_option('otco_google_api');  // Your Google Custom Search API key
    $google_cx = 'b07a0407ce79c42c8'; //get_option('otco_google_cx');   // Your Google Custom Search Engine ID

    if (empty($api_key) || empty($google_api_key) || empty($google_cx)) {
        error_log('Missing API key or Google CX');
        return;
    }

    foreach ($keywords as $keyword) {
        $content = $this->generate_article_with_openrouter($keyword, $api_key, $model);
        $image_url = $this->fetch_featured_image_from_google($keyword, $google_api_key, $google_cx);

        $post_id = wp_insert_post([
            'post_title'   => ucfirst($keyword),
            'post_content' => $content,
            'post_status'  => 'publish',
            'post_author'  => get_current_user_id(),
            'post_type'    => 'post',
        ]);

        if ($post_id && $image_url) {
            $this->attach_featured_image($image_url, $post_id);
        }
    }
}

    public function generate_article_with_openrouter($keyword, $api_key, $model) {
        $endpoint = "https://openrouter.ai/api/v1/chat/completions";

        $post_fields = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful assistant that writes SEO-optimized blog posts.'],
                ['role' => 'user', 'content' => "Write a detailed, SEO-optimized blog article about: {$keyword}"]
            ]
        ];

        $args = [
            'method'  => 'POST',
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key
            ],
            'body'    => json_encode($post_fields),
            'timeout' => 60,
        ];

        $response = wp_remote_post($endpoint, $args);

        if (is_wp_error($response)) {
            error_log('OpenRouter API error: ' . $response->get_error_message());
            return '';
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        return $body['choices'][0]['message']['content'] ?? '';
    }

    public function fetch_featured_image_from_google($keyword, $google_api_key, $google_cx) {
        $url = 'https://www.googleapis.com/customsearch/v1?q=' . urlencode($keyword) . '&searchType=image&num=1&key=' . $google_api_key . '&cx=' . $google_cx;

        $response = wp_remote_get($url);

        if (is_wp_error($response)) {
            error_log('Google Image Fetch Error: ' . $response->get_error_message());
            return '';
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        return $body['items'][0]['link'] ?? '';
    }

    public function attach_featured_image($image_url, $post_id) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $tmp = download_url($image_url);

        if (is_wp_error($tmp)) {
            error_log('Download failed: ' . $tmp->get_error_message());
            return;
        }

        $file = [
            'name'     => basename($image_url),
            'type'     => mime_content_type($tmp),
            'tmp_name' => $tmp,
            'error'    => 0,
            'size'     => filesize($tmp),
        ];

        $attachment_id = media_handle_sideload($file, $post_id);

        if (!is_wp_error($attachment_id)) {
            set_post_thumbnail($post_id, $attachment_id);
        } else {
            error_log('Image sideload failed: ' . $attachment_id->get_error_message());
        }
    }



}

// Initialize plugin
new Auto_Article_Publisher();
