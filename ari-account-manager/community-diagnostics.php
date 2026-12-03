<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    if (!ari_account_site_allowed()) return;
    add_management_page('ARI Community Diagnostics','ARI Community Diagnostics','manage_options','ari-community-diagnostics','ari_community_diagnostics');
});
function ari_community_diagnostics(){
    if (!ari_account_site_allowed() || !current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>ARI Community Diagnostics</h1><p>Read-only method signatures. No member records or content queried.</p>';
    if (!function_exists('WPF')) { echo '<p>wpForo unavailable.</p></div>'; return; }
    $api=WPF();
    foreach (array('member','post','topic','forum','subscribe','subscription','notification','notifications','activity') as $key){
        echo '<h2>'.esc_html($key).'</h2>';
        try {
            $obj=$api->$key ?? null;
            if (!is_object($obj)) { echo '<p>Unavailable</p>'; continue; }
            $lines=array();
            foreach ((new ReflectionObject($obj))->getMethods(ReflectionMethod::IS_PUBLIC) as $m){
                if (!preg_match('/^(get_|is_|can_|has_)/',$m->getName())) continue;
                $args=array();
                foreach ($m->getParameters() as $p) $args[]='$'.$p->getName().($p->isOptional()?' (optional)':'');
                $lines[]=$m->getName().'('.implode(', ',$args).')';
            }
            sort($lines);
            echo '<pre>'.esc_html(implode("\n",$lines)).'</pre>';
        } catch (Throwable $e) { echo '<p>Inspection unavailable.</p>'; }
    }
    echo '<h2>Selected method implementations</h2>';
    $selected=array(
        'member'=>array('get_profile_url','get_activity_url','get_favored_url'),
        'post'=>array('get_posts','get_posts_conditions','get_posts_filtered','get_post_url'),
        'activity'=>array('get_activities','get_notifications'),
        'forum'=>array('get_forumid_and_childids')
    );
    foreach ($selected as $key=>$methods) {
        foreach ($methods as $method) {
            echo '<h3>'.esc_html($key.'::'.$method).'</h3>';
            try {
                $obj=$api->$key ?? null;
                if (!is_object($obj) || !method_exists($obj,$method)) { echo '<p>Unavailable</p>'; continue; }
                $m=new ReflectionMethod($obj,$method);
                $file=realpath($m->getFileName() ?: '');
                $root=realpath(WP_PLUGIN_DIR.'/wpforo');
                if (!$file || !$root || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !$m->isUserDefined()) { echo '<p>Source unavailable.</p>'; continue; }
                $start=$m->getStartLine(); $end=$m->getEndLine();
                if ($end-$start>1200 || filesize($file)>2000000) { echo '<p>Source exceeds inspection limit.</p>'; continue; }
                $lines=file($file);
                echo '<pre style="white-space:pre-wrap">'.esc_html(implode('',array_slice($lines,$start-1,$end-$start+1))).'</pre>';
            } catch (Throwable $e) { echo '<p>Source unavailable.</p>'; }
        }
    }
    echo '</div>';
}
