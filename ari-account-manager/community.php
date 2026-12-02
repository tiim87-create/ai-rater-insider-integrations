<?php
defined('ABSPATH') || exit;
// Staging adapter; integration and runtime tests required before enabling.
function ari_community_topics($user) {
    if (!ari_account_staging() || !ari_account_can_edit($user) ||
        (int)$user->ID !== get_current_user_id() || !function_exists('WPF')) return null;
    $api = WPF();
    if (!isset($api->topic, $api->forum) ||
        !is_callable(array($api->topic,'get_topics')) ||
        !is_callable(array($api->forum,'get_forumid_and_childids'))) return null;
    try {
        $rows = $api->topic->get_topics(array(
            'userid'=>(int)$user->ID, 'private'=>0, 'status'=>0,
            'orderby'=>'topicid', 'order'=>'DESC', 'row_count'=>10,
            'access_filter'=>true
        ));
        if (!is_array($rows)) return null;
        $out=array();
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['userid'],$row['forumid'],$row['topicid'],$row['private'],$row['status'],$row['title'])) continue;
            if ((int)$row['userid'] !== (int)$user->ID || (int)$row['private']!==0 || (int)$row['status']!==0) continue;
            $allowed=$api->forum->get_forumid_and_childids((int)$row['forumid'],true);
            if (!is_array($allowed) || !in_array((int)$row['forumid'],array_map('intval',$allowed),true)) continue;
            $url='';
            if (is_callable(array($api->topic,'get_topic_url'))) {
                try {
                    $candidate=$api->topic->get_topic_url($row);
                    if (is_string($candidate)) $url=wp_validate_redirect($candidate,'');
                } catch (Throwable $ignored) {}
            }
            $out[]=array('title'=>(string)$row['title'],'url'=>$url);
            if (count($out)>=10) break;
        }
        return $out;
    } catch (Throwable $e) { return null; }
}
function ari_community_render($user) {
    echo '<h3>My Community</h3><p><a href="'.esc_url(home_url('/community/')).'">Open Community Space</a></p>';
    $topics=ari_community_topics($user);
    if ($topics===null) return;
    echo '<h4>My Topics — recent published discussions</h4>';
    if (!$topics) { echo '<p>No eligible discussions found.</p>'; return; }
    echo '<ul>';
    foreach ($topics as $topic) {
        echo '<li>';
        if ($topic['url']) echo '<a href="'.esc_url($topic['url']).'">'.esc_html($topic['title']).'</a>';
        else echo esc_html($topic['title']);
        echo '</li>';
    }
    echo '</ul>';
}
