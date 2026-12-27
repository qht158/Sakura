<?php

/**
 * Classes
 */
include_once('classes/Aplayer.php');
include_once('classes/Bilibili.php');
include_once('classes/Cache.php');
include_once('classes/Images.php');
include_once('classes/QQ.php');

use Sakura\API\Images;
use Sakura\API\QQ;
use Sakura\API\Cache;

/**
 * Router
 */
add_action('rest_api_init', function () {
    register_rest_route('sakura/v1', '/image/upload', array(
        'methods' => 'POST',
        'callback' => 'upload_image',
        'permission_callback' => function () { return is_user_logged_in(); },
    ));
    register_rest_route('sakura/v1', '/cache_search/json', array(
        'methods' => 'GET',
        'callback' => 'cache_search_json',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('sakura/v1', '/image/cover', array(
        'methods' => 'GET',
        'callback' => 'cover_gallery',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('sakura/v1', '/image/feature', array(
        'methods' => 'GET',
        'callback' => 'feature_gallery',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('sakura/v1', '/database/update', array(
        'methods' => array('GET', 'POST'),
        'callback' => 'update_database',
        'permission_callback' => function () { return current_user_can('manage_options'); },
    ));
    register_rest_route('sakura/v1', '/qqinfo/json', array(
        'methods' => 'GET',
        'callback' => 'get_qq_info',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('sakura/v1', '/qqinfo/avatar', array(
        'methods' => 'GET',
        'callback' => 'get_qq_avatar',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('sakura/v1', '/bangumi/bilibili', array(
        'methods' => 'POST',
        'callback' => 'bgm_bilibili',
        'permission_callback' => '__return_true',
    ));
    register_rest_route('sakura/v1', '/meting/aplayer', array(
        'methods' => 'GET',
        'callback' => 'meting_aplayer',
        'permission_callback' => '__return_true',
    ));
});

function sakura_clear_live_search_cache() {
    delete_transient('sakura_live_search_index');
}
add_action('save_post', 'sakura_clear_live_search_cache');
add_action('deleted_post', 'sakura_clear_live_search_cache');
add_action('comment_post', 'sakura_clear_live_search_cache');
add_action('wp_set_comment_status', 'sakura_clear_live_search_cache');

/**
 * Image uploader response
 */
function upload_image(WP_REST_Request $request) {
    if (!is_user_logged_in() || !check_ajax_referer('wp_rest', '_wpnonce', false)) {
        $output = array('status' => 403,
            'success' => false,
            'message' => 'Unauthorized client.',
        );
        $result = new WP_REST_Response($output, 403);
        $result->set_headers(array('Content-Type' => 'application/json'));
        return $result;
    }

    $files = $request->get_file_params();
    $file = isset($files['cmt_img_file']) && is_array($files['cmt_img_file']) ? $files['cmt_img_file'] : array();
    $tmp_name = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
    $name = isset($file['name']) && is_string($file['name']) ? $file['name'] : '';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $size = isset($file['size']) ? (int) $file['size'] : 0;
    $upload_error = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
    $is_uploaded = $tmp_name !== '' && is_uploaded_file($tmp_name);
    $image_info = $is_uploaded ? @getimagesize($tmp_name) : false;
    $mime_ok = is_array($image_info) && isset($image_info['mime']) && in_array($image_info['mime'], array('image/jpeg', 'image/png', 'image/gif', 'image/webp'), true);
    if ($upload_error !== UPLOAD_ERR_OK || !$is_uploaded || $size <= 0 || $size > 5242880 || !in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true) || !$mime_ok) {
        return new WP_REST_Response(array(
            'status' => 400,
            'success' => false,
            'message' => 'Invalid image file. Allowed: jpg, png, gif, webp; max size 5 MB.'
        ), 400);
    }

    $images = new \Sakura\API\Images();
    switch (akina_option("img_upload_api")) {
        case 'imgur':
            $image = file_get_contents($tmp_name);
            $API_Request = $images->Imgur_API($image);
            break;
        case 'smms':
            $API_Request = $images->SMMS_API($files);
            break;
        case 'chevereto':
            $image = file_get_contents($tmp_name);
            $API_Request = $images->Chevereto_API($image);
            break;
        default:
            $API_Request = array('status' => 400, 'success' => false, 'message' => 'Unsupported image upload API.');
            break;
    }

    $status = isset($API_Request['status']) ? (int) $API_Request['status'] : 502;
    if ($status < 100 || $status > 599) $status = 502;
    $result = new WP_REST_Response($API_Request, $status);
    $result->set_headers(array('Content-Type' => 'application/json'));
    return $result;
}


/*
 * 随机封面图 rest api
 * @rest api接口路径：https://sakura.2heng.xin/wp-json/sakura/v1/image/cover
 */
function cover_gallery() {
    $imgurl = Images::cover_gallery();
    $data = array('cover image');
    $response = new WP_REST_Response($data);
    $response->set_status(302);
    $response->header('Location', $imgurl);
    return $response;
}

/*
 * 随机文章特色图 rest api
 * @rest api接口路径：https://sakura.2heng.xin/wp-json/sakura/v1/image/feature
 */
function feature_gallery() {
    return cover_gallery();
}

/*
 * update database rest api
 * @rest api接口路径：https://sakura.2heng.xin/wp-json/sakura/v1/database/update
 */
function update_database() {
    if (!current_user_can('manage_options')) {
        return new WP_REST_Response(array('status' => 403, 'message' => 'Forbidden'), 403);
    }
    if (akina_option('cover_cdn_options') == "type_1") {
        $output = Cache::update_database();
        $result = new WP_REST_Response($output, 200);
        return $result;
    } else {
        return new WP_REST_Response("Invalid access", 200);
    }
}

/*
 * 定制实时搜索 rest api
 * @rest api接口路径：https://sakura.2heng.xin/wp-json/sakura/v1/cache_search/json
 * @可在cache_search_json()函数末尾通过设置 HTTP header 控制 json 缓存时间
 */
function cache_search_json() {
    if (!check_ajax_referer('wp_rest', '_wpnonce', false)) {
        $output = array(
            'status' => 403,
            'success' => false,
            'message' => 'Unauthorized client.'
        );
        $result = new WP_REST_Response($output, 403);
    } else {
        $output = Cache::search_json();
        $result = new WP_REST_Response($output, 200);
    }
    $result->set_headers(
        array(
            'Content-Type' => 'application/json',
            'Cache-Control' => 'max-age=3600', // json 缓存控制
        )
    );
    return $result;
}

/**
 * QQ info
 * https://sakura.2heng.xin/wp-json/sakura/v1/qqinfo/json
 */
function get_qq_info(WP_REST_Request $request) {
    $qq = $request->get_param('qq');
    if (!check_ajax_referer('wp_rest', '_wpnonce', false)) {
        $output = array(
            'status' => 403,
            'success' => false,
            'message' => 'Unauthorized client.'
        );
    } elseif (is_string($qq) && strlen($qq) >= 5 && strlen($qq) <= 12 && ctype_digit($qq)) {
        $output = QQ::get_qq_info($qq);
    } else {
        $output = array(
            'status' => 400,
            'success' => false,
            'message' => 'Bad Request'
        );
    }

    $result = new WP_REST_Response($output, $output['status']);
    $result->set_headers(array('Content-Type' => 'application/json'));
    return $result;
}

/**
 * QQ头像链接解密
 * https://sakura.2heng.xin/wp-json/sakura/v1/qqinfo/avatar
 */
function get_qq_avatar(WP_REST_Request $request) {
    $encrypted = $request->get_param('qq');
    $imgurl = is_string($encrypted) && $encrypted !== '' ? QQ::get_qq_avatar($encrypted) : false;
    if (!is_string($imgurl) || $imgurl === '') {
        return new WP_REST_Response(array('status' => 400, 'success' => false, 'message' => 'Invalid or missing qq parameter.'), 400);
    }
    if (akina_option('qq_avatar_link') == 'type_2') {
        $imgdata = wp_remote_get($imgurl, array('timeout' => 5));
        if (is_wp_error($imgdata)) {
            return new WP_REST_Response(array('status' => 502, 'success' => false, 'message' => 'Avatar upstream unavailable.'), 502);
        }
        $response = new WP_REST_Response(null, 200);
        $response->set_headers(array(
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'max-age=86400'
        ));
        $body = wp_remote_retrieve_body($imgdata);
        add_filter('rest_pre_serve_request', function ($served) use ($body) { echo $body; return true; }, 10);
    } else {
        $response = new WP_REST_Response(null, 301);
        $response->header('Location', $imgurl);
    }
    return $response;
}

function bgm_bilibili(WP_REST_Request $request) {
    if (!check_ajax_referer('wp_rest', '_wpnonce', false)) {
        $output = array(
            'status' => 403,
            'success' => false,
            'message' => 'Unauthorized client.'
        );
        $response = new WP_REST_Response($output, 403);
    } else {
        $page = $request->get_param('page');
        $page = is_scalar($page) && (int) $page > 0 ? (int) $page : 2;
        $bgm = new \Sakura\API\Bilibili();
        $html = preg_replace("/\s+|\n+|\r/", ' ', $bgm->get_bgm_items($page));
        $response = new WP_REST_Response($html, 200);
    }
    return $response;
}

function meting_aplayer(WP_REST_Request $request) {
    $type = $request->get_param('type');
    $id = $request->get_param('id');
    $wpnonce = $request->get_param('_wpnonce');
    $meting_nonce = $request->get_param('meting_nonce');
    if (!is_string($type) || !in_array($type, array('song', 'url', 'pic', 'lyric', 'playlist'), true)
        || ($id !== null && !is_scalar($id)) || ($wpnonce !== null && !is_scalar($wpnonce)) || ($meting_nonce !== null && !is_scalar($meting_nonce))) {
        return new WP_REST_Response(array('status' => 400, 'success' => false, 'message' => 'Invalid parameters.'), 400);
    }
    $id = $id === null ? '' : (string) $id;
    if ($type !== 'playlist' && trim($id) === '') {
        return new WP_REST_Response(array('status' => 400, 'success' => false, 'message' => 'Missing id.'), 400);
    }
    $wpnonce = is_string($wpnonce) ? $wpnonce : '';
    $meting_nonce = is_string($meting_nonce) ? $meting_nonce : '';
    if (($wpnonce === '' && $meting_nonce === '')
        || ($wpnonce !== '' && !wp_verify_nonce($wpnonce, 'wp_rest'))
        || ($meting_nonce !== '' && !wp_verify_nonce($meting_nonce, $type . '#:' . $id))) {
        return new WP_REST_Response(array('status' => 403, 'success' => false, 'message' => 'Unauthorized client.'), 403);
    }
    try {
        $Meting_API = new \Sakura\API\Aplayer();
        $data = $Meting_API->get_data($type, $id);
    } catch (\Throwable $e) {
        return new WP_REST_Response(array('status' => 502, 'success' => false, 'message' => 'Music upstream error.'), 502);
    }
    if ($type === 'playlist') {
        if (!is_array($data) || empty($data)) {
            return new WP_REST_Response(array('status' => 404, 'success' => false, 'message' => 'Playlist not found.'), 404);
        }
        $response = new WP_REST_Response($data, 200);
        $response->set_headers(array('cache-control' => 'max-age=3600'));
    } elseif ($type === 'lyric') {
        if (!is_string($data) || trim($data) === '') {
            return new WP_REST_Response(array('status' => 404, 'success' => false, 'message' => 'Lyric not found.'), 404);
        }
        $response = new WP_REST_Response(null, 200);
        $response->set_headers(array('cache-control' => 'max-age=3600'));
        add_filter('rest_pre_serve_request', function ($served) use ($data) { echo $data; return true; }, 10);
    } else {
        if (!is_string($data) || !filter_var($data, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $data)) {
            return new WP_REST_Response(array('status' => 404, 'success' => false, 'message' => 'Resource URL not found.'), 404);
        }
        $response = new WP_REST_Response(null, 301);
        $response->header('Location', $data);
    }
    return $response;
}