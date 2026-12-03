<?php
defined('ABSPATH') || exit;
// Community adapter for approved sites; runtime permission checks retained.
function ari_community_topics($user) {
    if (!ari_account_site_allowed() || !ari_account_can_edit($user) ||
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
            if (!$api->perm->forum_can('vt',(int)$row['forumid'])) continue;
            $url='';
            if (is_callable(array($api->topic,'get_topic_url'))) {
                try {
                    $candidate=$api->topic->get_topic_url($row);
                    $url=ari_community_safe_url($candidate);
                } catch (Throwable $ignored) {}
            }
            $out[]=array('title'=>(string)$row['title'],'url'=>$url);
            if (count($out)>=10) break;
        }
        return $out;
    } catch (Throwable $e) { return null; }
}
function ari_community_safe_url($url) {
    return is_string($url) && wp_parse_url($url,PHP_URL_HOST)===wp_parse_url(home_url(),PHP_URL_HOST) && wp_parse_url($url,PHP_URL_SCHEME)==='https' ? $url : '';
}
function ari_community_native_links($user) {
    if (!ari_account_site_allowed() || !ari_account_can_edit($user) || (int)$user->ID!==get_current_user_id() || !function_exists('WPF')) return;
    try {
        $member=WPF()->member;
        foreach (array('Community Profile','My Activity','My Favorites','My Subscriptions') as $label) {
            $url=$label==='Community Profile' ? $member->get_profile_url((int)$user->ID) : ($label==='My Activity' ? $member->get_activity_url('',null,(int)$user->ID) : ($label==='My Favorites' ? $member->get_favored_url('',null,(int)$user->ID) : $member->get_profile_url((int)$user->ID,'subscriptions')));
            if ($url=ari_community_safe_url($url)) echo '<p><a href="'.esc_url($url).'">'.esc_html($label).'</a></p>';
        }
    } catch (Throwable $e) { return; }
}
function ari_community_replies($user) {
    if (!ari_account_site_allowed() || !ari_account_can_edit($user) || (int)$user->ID!==get_current_user_id() || !function_exists('WPF')) return null;
    try {
        $api=WPF();
        $rows=$api->post->get_posts_filtered(array('userid'=>(int)$user->ID,'status'=>0,'private'=>0,'is_first_post'=>0,'check_private'=>true,'orderby'=>'postid','order'=>'DESC','row_count'=>10));
        if (!is_array($rows)) return null;
        $out=array();
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['userid'],$row['forumid'],$row['topicid'],$row['postid'],$row['status'],$row['private'],$row['is_first_post'])) continue;
            if ((int)$row['userid']!==(int)$user->ID || (int)$row['status']!==0 || (int)$row['private']!==0 || (int)$row['is_first_post']!==0) continue;
            if (!$api->perm->forum_can('vf',(int)$row['forumid']) || !$api->perm->forum_can('vr',(int)$row['forumid']) || !$api->perm->forum_can('vt',(int)$row['forumid'])) continue;
            $topic=$api->topic->get_topic((int)$row['topicid'],true);
            if (!is_array($topic) || !isset($topic['private'],$topic['status'],$topic['title'],$topic['forumid']) || (int)$topic['private']!==0 || (int)$topic['status']!==0 || (int)$topic['forumid']!==(int)$row['forumid']) continue;
            $url=ari_community_safe_url($api->post->get_post_url((int)$row['postid']));
            $out[]=array('title'=>(string)$topic['title'],'url'=>$url);
            if (count($out)>=10) break;
        }
        return $out;
    } catch (Throwable $e) { return null; }
}
function ari_community_render_replies($user) {
    $rows=ari_community_replies($user);
    if ($rows===null) return;
    echo '<h4>My Replies</h4>';
    if (!$rows) { echo '<p>No eligible replies found.</p>'; return; }
    echo '<ul>';
    foreach ($rows as $row) echo '<li>'.($row['url']?'<a href="'.esc_url($row['url']).'">'.esc_html($row['title']).'</a>':esc_html($row['title'])).'</li>';
    echo '</ul>';
}
function ari_community_render($user) {
    echo '<h3>My Community</h3><p><a href="'.esc_url(home_url('/community/')).'">Open Community Space</a></p>';
    echo '<div class="ari-community-links">';
    ari_community_native_links($user);
    echo '</div>';
    if (ari_account_can_edit($user)) echo '<p>Community notifications are available in the forum interface.</p>';
    echo '<div class="ari-community-history"><div>';
    ari_community_render_topics($user);
    echo '</div><div>';
    ari_community_render_replies($user);
    echo '</div></div>';
}
function ari_community_render_topics($user) {
    $topics=ari_community_topics($user);
    if ($topics===null) return;
    echo '<h4>My Topics</h4>';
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
