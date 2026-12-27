<?php

namespace Sakura\API;

class QQ
{
    public static function get_qq_info($qq) {
        if (!is_string($qq) || !ctype_digit($qq)) {
            return array(
                'status' => 400,
                'success' => false,
                'message' => 'Invalid QQ number.'
            );
        }
        $response = wp_remote_get('https://r.qzone.qq.com/fcg-bin/cgi_get_portrait.fcg?get_nick=1&uins=' . rawurlencode($qq), array('timeout' => 5));
        if (is_wp_error($response)) {
            return array(
                'status' => 502,
                'success' => false,
                'message' => 'QQ info service unavailable.'
            );
        }
        $get_info = mb_convert_encoding(wp_remote_retrieve_body($response), "UTF-8", "GBK");
        $start = strpos($get_info, '(');
        $end = strrpos($get_info, ')');
        $name = ($start !== false && $end !== false && $end > $start) ? json_decode(substr($get_info, $start + 1, $end - $start - 1), true) : null;
        if (is_array($name) && isset($name[$qq][6]) && $name[$qq][6] !== '') {
            $output = array(
                'status' => 200,
                'success' => true,
                'message' => 'success',
                'avatar' => 'https://q.qlogo.cn/headimg_dl?dst_uin=' . $qq . '&spec=100',
                'name' => $name[$qq][6],
            );
        } else {
            $output = array(
                'status' => 404,
                'success' => false,
                'message' => 'QQ number not exist.'
            );
        }
        return $output;
    }

    public static function get_qq_avatar($encrypted) {
        global $sakura_privkey;
        if (is_string($encrypted) && $encrypted !== '' && !empty($sakura_privkey)) {
            $iv = str_repeat($sakura_privkey, 2);
            $decoded = base64_decode(urldecode($encrypted), true);
            if ($decoded === false) {
                return false;
            }
            $qq_number = openssl_decrypt($decoded, 'aes-128-cbc', $sakura_privkey, 0, $iv);
            if (is_string($qq_number) && preg_match('/^\d{5,12}$/', $qq_number)) {
                return 'https://q2.qlogo.cn/headimg_dl?dst_uin=' . $qq_number . '&spec=100';
            }
        }
        return false;
    }
}