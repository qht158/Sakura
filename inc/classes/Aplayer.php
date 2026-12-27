<?php

namespace Sakura\API;

class Aplayer
{
    public $server;
    public $playlist_id;
    private $cookies;
    public $api_url;

    public function __construct() {
        $this->server = akina_option('aplayer_server');
        $this->playlist_id = akina_option('aplayer_playlistid');
        $this->cookies = akina_option('aplayer_cookie');
        $this->api_url = rest_url('sakura/v1/meting/aplayer');
        require('Meting.php');
    }

    public function get_data($type, $id) {
        $server = $this->server;
        $cookies = $this->cookies;
        $playlist_id = $this->playlist_id;
        $api = new \Sakura\API\Meting($server);
        if (!empty($cookies) && $server === "netease") $api->cookie($cookies);
        switch ($type) {
            case 'song':
                $data = json_decode($api->format(true)->song($id), true);
                $url = is_array($data) && isset($data['url']) && is_string($data['url']) ? $data['url'] : '';
                return $url !== '' ? $this->song_url($url) : '';
            case 'playlist':
                $data = $api->format(true)->playlist($playlist_id);
                return $this->format_playlist($data);
            case 'lyric':
                $data = $api->format(true)->lyric($id);
                return $this->format_lyric($data);
            case 'pic':
                $data = json_decode($api->format(true)->pic($id), true);
                return is_array($data) && isset($data['url']) && is_string($data['url']) ? $data['url'] : '';
            default:
                $data = json_decode($api->format(true)->url($id), true);
                $url = is_array($data) && isset($data['url']) && is_string($data['url']) ? $data['url'] : '';
                return $url !== '' ? $this->song_url($url) : '';
        }
    }

    private function format_playlist($data) {
        $server = $this->server;
        $api_url = $this->api_url;
        $data = json_decode($data);
        $playlist = array();
        foreach (is_array($data) ? $data : array() as $value) {
            if (!is_object($value) || !isset($value->url_id) || !is_scalar($value->url_id)) continue;
            $url_id = (string) $value->url_id;
            $pic_id = isset($value->pic_id) && is_scalar($value->pic_id) ? (string) $value->pic_id : $url_id;
            $lyric_id = isset($value->lyric_id) && is_scalar($value->lyric_id) ? (string) $value->lyric_id : $url_id;
            $name = isset($value->name) ? $value->name : '';
            $artists = isset($value->artist) ? implode(" / ", (array)$value->artist) : '';
            $mp3_url = "$api_url?server=$server&type=url&id=" . rawurlencode($url_id) . '&meting_nonce=' . wp_create_nonce('url#:' . $url_id);
            $cover = "$api_url?server=$server&type=pic&id=" . rawurlencode($pic_id) . '&meting_nonce=' . wp_create_nonce('pic#:' . $pic_id);
            $lyric = "$api_url?server=$server&type=lyric&id=" . rawurlencode($lyric_id) . '&meting_nonce=' . wp_create_nonce('lyric#:' . $lyric_id);
            $playlist[] = array(
                "name" => $name,
                "artist" => $artists,
                "url" => $mp3_url,
                "cover" => $cover,
                "lrc" => $lyric
            );
        }
        return $playlist;
    }

    private function song_url($url){
        $url = (string) $url;
        $server = $this->server;
        if ($server == 'netease') {
            $url = str_replace('://m7c.', '://m7.', $url);
            $url = str_replace('://m8c.', '://m8.', $url);
            $url = str_replace('http://m8.', 'https://m9.', $url);
            $url = str_replace('http://m7.', 'https://m9.', $url);
            $url = str_replace('http://m10.', 'https://m10.', $url);
        }elseif ($server == 'xiami') {
            $url = str_replace('http://', 'https://', $url);
        }elseif ($server == 'baidu') {
            $url = str_replace('http://zhangmenshiting.qianqian.com', 'https://gss3.baidu.com/y0s1hSulBw92lNKgpU_Z2jR7b2w6buu', $url);
        }else{
            $url = $url;
        }
        return $url;
    }

    private function format_lyric($data) {
        $server = $this->server;
        $data = json_decode($data, true);
        $data = is_array($data) ? $data : array();
        $data = $this->lrctran(isset($data['lyric']) ? $data['lyric'] : '', isset($data['tlyric']) ? $data['tlyric'] : '');
        if (empty($data)) {
            $data = "[00:00.000]此歌曲暂无歌词，请您欣赏";
        }
        if ($server === 'tencent') {
            $data = html_entity_decode($data, ENT_QUOTES | ENT_HTML5);
        }
        return $data;
    }

    private function lrctran($lyric, $tlyric) {
        $lyric = $this->lrctrim($lyric);
        $tlyric = $this->lrctrim($tlyric);
        $len1 = count($lyric);
        $len2 = count($tlyric);
        $result = "";
        for ($i = 0, $j = 0; $i < $len1 && $j < $len2; $i++) {
            while ($lyric[$i][0] > $tlyric[$j][0] && $j + 1 < $len2) {
                $j++;
            }
            if ($lyric[$i][0] == $tlyric[$j][0]) {
                $tlyric[$j][2] = str_replace('/', '', $tlyric[$j][2]);
                if (!empty($tlyric[$j][2])) {
                    $lyric[$i][2] .= " ({$tlyric[$j][2]})";
                }
                $j++;
            }
        }
        for ($i = 0; $i < $len1; $i++) {
            $t = $lyric[$i][0];
            $result .= sprintf("[%02d:%02d.%03d]%s\n", $t / 60000, $t % 60000 / 1000, $t % 1000, $lyric[$i][2]);
        }
        return $result;
    }

    private function lrctrim($lyrics) {
        $lyrics = explode("\n", (string) $lyrics);
        $data = array();
        foreach ($lyrics as $key => $lyric) {
            preg_match('/\[(\d{2}):(\d{2}[\.:]?\d*)]/', $lyric, $lrcTimes);
            $lrcText = preg_replace('/\[(\d{2}):(\d{2}[\.:]?\d*)]/', '', $lyric);
            if (empty($lrcTimes)) {
                continue;
            }
            $lrcTimes = intval($lrcTimes[1]) * 60000 + intval(floatval($lrcTimes[2]) * 1000);
            $lrcText = preg_replace('/\s\s+/', ' ', $lrcText);
            $lrcText = trim($lrcText);
            $data[] = array($lrcTimes, $key, $lrcText);
        }
        sort($data);
        return $data;
    }
}