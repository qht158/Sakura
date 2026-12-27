<?php
/**
 * Plugin Name: Sakura Site Optimizations
 * Description: Removes dead USTC font mirror on frontend, silences PHP 8.2 deprecation noise, and improves Sakura top-bar readability on bright hero covers.
 */
if (!defined('ABSPATH')) exit;

// 1. Dequeue broken USTC Google Fonts mirror from adminify-pro on frontend
add_action('wp_enqueue_scripts', function () {
    if (!is_admin()) {
        wp_dequeue_style('adminify-google-web-fonts');
        wp_deregister_style('adminify-google-web-fonts');
    }
}, 999);

add_filter('wp_resource_hints', function ($urls, $relation_type) {
    return array_values(array_filter($urls, function ($u) {
        $href = is_array($u) ? ($u['href'] ?? '') : (string)$u;
        return strpos($href, 'fonts.lug.ustc.edu.cn') === false;
    }));
}, 999, 2);

// 2. Frosted glass top-bar readability over bright/dark random anime covers
add_action('wp_head', function () {
    if (is_admin()) return;
    echo '<style id="ob-sakura-polish">' .
        '.site-header:not(.yya){background:rgba(255,255,255,0.68)!important;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);box-shadow:0 1px 12px rgba(0,0,0,0.06);}' .
        'body.dark .site-header:not(.yya){background:rgba(49,54,59,0.78)!important;}' .
        '</style>' . "\n";
}, 99);