<?php
/**
 * Plugin Name: Local & Reliable China Avatar Resolver
 * Description: Uses local user avatar meta first, official QQ avatar for numeric QQ emails, and WeAvatar mirror for all others (replaces dead gravatar.2heng.xin).
 */
function ob_resolve_avatar_identity($id_or_email) {
    $uid = 0;
    $email = '';
    if (is_numeric($id_or_email)) {
        $uid = (int) $id_or_email;
    } elseif ($id_or_email instanceof WP_User) {
        $uid = (int) $id_or_email->ID;
        $email = (string) $id_or_email->user_email;
    } elseif ($id_or_email instanceof WP_Post) {
        $uid = (int) $id_or_email->post_author;
    } elseif ($id_or_email instanceof WP_Comment) {
        if (!empty($id_or_email->user_id)) $uid = (int) $id_or_email->user_id;
        if (!empty($id_or_email->comment_author_email)) $email = (string) $id_or_email->comment_author_email;
    } elseif (is_string($id_or_email) && is_email($id_or_email)) {
        $email = $id_or_email;
        $u = get_user_by('email', $email);
        if ($u) $uid = (int) $u->ID;
    }
    if ($uid > 0 && $email === '') {
        $u = get_user_by('id', $uid);
        if ($u) $email = (string) $u->user_email;
    }
    return [$uid, strtolower(trim($email))];
}

function ob_build_reliable_avatar_url($id_or_email, $size = 96) {
    list($uid, $email) = ob_resolve_avatar_identity($id_or_email);
    if ($uid > 0) {
        $local = get_user_meta($uid, '_ob_local_avatar_url', true);
        if (!empty($local)) return $local;
    }
    if ($email !== '' && preg_match('/^([1-9]\d{4,11})@qq\.com$/', $email, $m)) {
        $qqSize = ($size > 100) ? 640 : 100;
        return 'https://q1.qlogo.cn/g?b=qq&nk=' . $m[1] . '&s=' . $qqSize;
    }
    if ($email !== '') {
        return 'https://weavatar.com/avatar/' . md5($email) . '?s=' . ((int) $size ?: 96) . '&d=mp&r=g';
    }
    return '';
}

add_filter('pre_get_avatar_data', function ($args, $id_or_email) {
    $size = isset($args['size']) ? (int) $args['size'] : 96;
    $resolved = ob_build_reliable_avatar_url($id_or_email, $size);
    if ($resolved !== '') {
        $args['url'] = $resolved;
        $args['found_avatar'] = true;
    }
    return $args;
}, 999, 2);

add_filter('get_avatar_url', function ($url, $id_or_email, $args) {
    $size = (is_array($args) && isset($args['size'])) ? (int) $args['size'] : 96;
    $resolved = ob_build_reliable_avatar_url($id_or_email, $size);
    if ($resolved !== '') return $resolved;
    if (is_string($url) && (strpos($url, 'gravatar.2heng.xin') !== false || strpos($url, 'gravatar.com') !== false)) {
        $url = preg_replace('#https?://[^/]+/avatar/#', 'https://weavatar.com/avatar/', $url);
    }
    return $url;
}, 999, 3);
