<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    if (!ari_account_staging()) return;
    add_management_page('ARI Community Diagnostics','ARI Community Diagnostics','manage_options','ari-community-diagnostics','ari_community_diagnostics');
});
function ari_community_diagnostics(){
    if (!ari_account_staging() || !current_user_can('manage_options')) return;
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
    echo '</div>';
}
