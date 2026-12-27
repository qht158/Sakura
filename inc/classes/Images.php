<?php

namespace Sakura\API;

class Images
{
    private $chevereto_api_key;
    private $imgur_client_id;
    private $smms_client_id;

    public function __construct() {
        $this->chevereto_api_key = akina_option('chevereto_api_key');
        $this->imgur_client_id = akina_option('imgur_client_id');
        $this->smms_client_id = akina_option('smms_client_id');
    }


    /**
     * Chevereto upload interface
     */
    public function Chevereto_API($image) {
        $upload_url = akina_option('cheverto_url') . '/api/1/upload';
        $args = array(
            'body' => array(
                'source' => base64_encode($image),
                'key' => $this->chevereto_api_key,
            ),
        );

        $response = wp_remote_post($upload_url, $args);
        $reply = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response));

        if (is_object($reply) && isset($reply->status_txt, $reply->status_code) && $reply->status_txt == 'OK' && $reply->status_code == 200 && isset($reply->image->image->url)) {
            $status = 200;
            $success = true;
            $message = "success";
            $link = $reply->image->image->url;
            $proxy = akina_option('cmt_image_proxy') . $link;
        } else {
            $status = (is_object($reply) && isset($reply->status_code) && (int) $reply->status_code >= 400) ? (int) $reply->status_code : 502;
            $success = false;
            $message = is_wp_error($response) ? $response->get_error_message() : (isset($reply->error->message) ? $reply->error->message : 'Image upload failed.');
            $link = 'https://view.moezx.cc/images/2019/10/28/default_d_h_large.gif';
            $proxy = akina_option('cmt_image_proxy') . $link;
        }
        $output = array(
            'status' => $status,
            'success' => $success,
            'message' => $message,
            'link' => $link,
            'proxy' => $proxy,
        );
        return $output;
    }

    /**
     * Imgur upload interface
     */
    public function Imgur_API($image) {
        $upload_url = akina_option('imgur_upload_image_proxy');
        $args = array(
            'headers' => array(
                'Authorization' => 'Client-ID ' . $this->imgur_client_id,
            ),
            'body' => array(
                'image' => base64_encode($image),
            ),
        );

        $response = wp_remote_post($upload_url, $args);
        $reply = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response));

        if (is_object($reply) && !empty($reply->success) && isset($reply->status) && (int) $reply->status == 200 && isset($reply->data->link)) {
            $status = 200;
            $success = true;
            $message = "success";
            $link = $reply->data->link;
            $proxy = akina_option('cmt_image_proxy') . $link;
        } else {
            $status = (is_object($reply) && isset($reply->status) && (int) $reply->status >= 400) ? (int) $reply->status : 502;
            $success = false;
            $message = is_wp_error($response) ? $response->get_error_message() : (isset($reply->data->error) && is_string($reply->data->error) ? $reply->data->error : 'Image upload failed.');
            $link = 'https://view.moezx.cc/images/2019/10/28/default_d_h_large.gif';
            $proxy = akina_option('cmt_image_proxy') . $link;
        }
        $output = array(
            'status' => $status,
            'success' => $success,
            'message' => $message,
            'link' => $link,
            'proxy' => $proxy,
        );
        return $output;
    }

    /**
     * smms upload interface
     */
    public function SMMS_API($image) {
        $client_id = $this->smms_client_id;
        $upload_url = "https://sm.ms/api/v2/upload";
        $filename = isset($image['cmt_img_file']['name']) ? sanitize_file_name($image['cmt_img_file']['name']) : 'image';
        $filedata = isset($image['cmt_img_file']['tmp_name']) ? $image['cmt_img_file']['tmp_name'] : '';
        $Boundary = wp_generate_password();
        $bits = is_file($filedata) ? file_get_contents($filedata) : false;
        if ($bits === false) {
            return array('status' => 400, 'success' => false, 'message' => 'Unable to read uploaded file.', 'link' => '', 'proxy' => '');
        }

        $args = array(
            "headers" => "Content-Type: multipart/form-data; boundary=$Boundary\r\n\r\nAuthorization: Basic $client_id\r\n\r\nUser-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/78.0.3904.97",
            "body" => "--$Boundary\r\nContent-Disposition: form-data; name=\"smfile\"; filename=\"$filename\"\r\n\r\n$bits\r\n\r\n--$Boundary--"
        );

        $response = wp_remote_post($upload_url, $args);
        $reply = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response));
        $reply_message = isset($reply->message) && is_string($reply->message) ? $reply->message : '';

        if (is_object($reply) && !empty($reply->success) && isset($reply->code) && $reply->code == 'success' && isset($reply->data->url)) {
            $status = 200;
            $success = true;
            $message = $reply_message;
            $link = $reply->data->url;
            $proxy = akina_option('cmt_image_proxy') . $link;
        } else if ($reply_message !== '' && preg_match("/Image upload repeated limit/i", $reply_message)) {
            $status = 200; // sm.ms 接口不规范，建议检测到重复的情况下返回标准化的 code，并单独把 url 放进一个字段
            $success = true;
            $message = $reply_message;
            $link = str_replace('Image upload repeated limit, this image exists at: ', '', $reply_message);
            $proxy = akina_option('cmt_image_proxy') . $link;
        } else {
            $status = is_wp_error($response) ? 502 : 400;
            $success = false;
            $message = is_wp_error($response) ? $response->get_error_message() : ($reply_message !== '' ? $reply_message : 'Image upload failed.');
            $link = 'https://view.moezx.cc/images/2019/10/28/default_d_h_large.gif';
            $proxy = akina_option('cmt_image_proxy') . $link;
        }
        $output = array(
            'status' => $status,
            'success' => $success,
            'message' => $message,
            'link' => $link,
            'proxy' => $proxy,
        );
        return $output;
    }

    public static function cover_gallery() {
        if (akina_option('cover_cdn_options') == "type_2") {
            $img_array = glob(get_template_directory() . "/manifest/gallary/*.{gif,jpg,png}", GLOB_BRACE);
            $img = array_rand($img_array);
            $imgurl = trim($img_array[$img]);
            $imgurl = str_replace(get_template_directory(), get_template_directory_uri(), $imgurl);
        } elseif (akina_option('cover_cdn_options') == "type_3") {
            $imgurl = akina_option('cover_cdn');
        } else {
            global $sakura_image_array;
            $img_array = json_decode($sakura_image_array, true);
            $img = array_rand($img_array);
            $img_domain = akina_option('cover_cdn') ? akina_option('cover_cdn') : get_template_directory_uri();
            if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'image/webp') !== false) {
                $imgurl = $img_domain . "/manifest/" . $img_array[$img]["webp"][0];
            } else {
                $imgurl = $img_domain . "/manifest/" . $img_array[$img]["jpeg"][0];
            }
        }
        return $imgurl;
    }
}