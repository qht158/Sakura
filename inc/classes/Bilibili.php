<?php

namespace Sakura\API;

class Bilibili
{
    private $uid;
    private $cookies;

    public function __construct() {
        $this->uid = akina_option('bilibili_id');
        $this->cookies = akina_option('bilibili_cookie');
    }

    public function get_the_bgm_items($page = 1) {
        $uid = rawurlencode((string) $this->uid);
        $page = max(1, (int) $page);
        $cookies = $this->cookies;
        $url = 'https://api.bilibili.com/x/space/bangumi/follow/list?type=1&pn=' . $page . '&ps=15&follow_status=0&vmid=' . $uid;
        $args = array(
            'timeout' => 10,
            'headers' => array(
                'Cookie' => $cookies,
                'Host' => 'api.bilibili.com',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/78.0.3904.97'
            )
        );
        $response = wp_remote_get($url, $args);
        $data = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
        $bgmdata = (is_array($data) && isset($data['data']) && is_array($data['data'])) ? $data['data'] : array('total' => 0, 'list' => array());
        return json_encode($bgmdata);
    }

    public function get_bgm_items($page = 1) {
        $page = max(1, (int) $page);
        $bgm = json_decode($this->get_the_bgm_items($page), true);
        $total = is_array($bgm) && isset($bgm['total']) ? (int) $bgm['total'] : 0;
        $lists = is_array($bgm) && isset($bgm['list']) && is_array($bgm['list']) ? $bgm['list'] : array();
        if ($total <= 0 && empty($lists)) {
            return '<div id="bangumi-pagination"><span>暂无追番数据</span></div>';
        }
        $totalpage = $total / 15;
        if ($totalpage - $page < 0) {
            $next = '<span>共追番' . $total . '部，继续加油吧！٩(ˊᗜˋ*)و</span>';
        } else {
            $next = '<a class="bangumi-next" href="' . esc_url(rest_url('sakura/v1/bangumi/bilibili')) . '?page=' . ($page + 1) . '"><i class="fa fa-bolt" aria-hidden="true"></i> NEXT </a>';
        }
        $html = "";
        foreach ($lists as $list) {
            if (!is_array($list)) continue;
            $progress_text = isset($list['progress']) && is_string($list['progress']) ? $list['progress'] : '';
            $index_show = isset($list['new_ep']['index_show']) ? (string) $list['new_ep']['index_show'] : '';
            if (preg_match('/看完/m', $progress_text)) {
                $percent = 100;
            } else {
                preg_match('/第(\d+)./m', $progress_text, $matches_progress);
                preg_match('/第(\d+)./m', $index_show, $matches_new);
                $progress = isset($matches_progress[1]) && is_numeric($matches_progress[1]) ? (int) $matches_progress[1] : 0;
                $ep_total = isset($matches_new[1]) && is_numeric($matches_new[1]) ? (int) $matches_new[1] : (isset($list['total_count']) ? (int) $list['total_count'] : 0);
                $percent = $ep_total > 0 ? $progress / $ep_total * 100 : 0;
            }
            $season_id = isset($list['season_id']) ? (int) $list['season_id'] : 0;
            $cover = isset($list['cover']) ? esc_url(str_replace('http://', 'https://', $list['cover'])) : '';
            $title = isset($list['title']) ? (string) $list['title'] : '';
            $evaluate = isset($list['evaluate']) ? (string) $list['evaluate'] : '';
            $html .= '<div class="column">
                <a class="bangumi-item" href="https://bangumi.bilibili.com/anime/' . $season_id . '/" target="_blank" rel="nofollow">
                    <img class="bangumi-image" src="' . $cover . '"/>
                    <div class="bangumi-info">
                        <h3 class="bangumi-title" title="' . esc_attr($title) . '">' . esc_html($title) . '</h2>
                        <div class="bangumi-summary"> ' . esc_html($evaluate) . ' </div>
                        <div class="bangumi-status">
                            <div class="bangumi-status-bar" style="width: ' . $percent . '%"></div>
                            <p>' . esc_html($index_show) . '</p>
                        </div>
                    </div>
                </a>
            </div>';
        }
        $html .= '</div><br><div id="bangumi-pagination">' . $next . '</div>';
        return $html;
    }
}