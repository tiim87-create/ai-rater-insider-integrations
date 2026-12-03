<?php
defined('ABSPATH') || exit;
add_action('admin_menu', function () {
    if (!ari_account_site_allowed()) return;
    add_management_page('ARI MailPoet Diagnostics','ARI MailPoet Diagnostics','manage_options','ari-mailpoet-diagnostics','ari_mailpoet_diagnostics');
});
function ari_mailpoet_diagnostics() {
    if (!ari_account_site_allowed() || !current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>ARI MailPoet Diagnostics</h1><p>Read-only. No subscriber records, email addresses, or sending credentials.</p>';
    try {
        $api=\MailPoet\API\API::MP('v1');
        foreach (array('getLists','getSubscriber','getSubscriberLists','subscribeToList','unsubscribeFromList','addSubscriber','subscribeToLists','unsubscribeFromLists') as $name) {
            echo '<h2>'.esc_html($name).'</h2>';
            if (!method_exists($api,$name)) { echo '<p>Unavailable</p>'; continue; }
            $m=new ReflectionMethod($api,$name);
            $file=realpath($m->getFileName() ?: '');
            $root=realpath(WP_PLUGIN_DIR.'/mailpoet');
            if (!$file || !$root || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !$m->isUserDefined() || $m->getEndLine()-$m->getStartLine()>300 || filesize($file)>2000000) { echo '<p>Source unavailable.</p>'; continue; }
            echo '<pre style="white-space:pre-wrap">'.esc_html(implode('',array_slice(file($file),$m->getStartLine()-1,$m->getEndLine()-$m->getStartLine()+1))).'</pre>';
        }
        echo '<h2>Subscriber service implementation</h2>';
        $reflection=new ReflectionObject($api);
        if ($reflection->hasProperty('subscribers')) {
            $prop=$reflection->getProperty('subscribers');
            $service=$prop->getValue($api);
            foreach (array('getSubscriber','addSubscriber','findSubscriber','subscribeToLists','unsubscribeFromLists') as $name) {
                if (!is_object($service) || !method_exists($service,$name)) continue;
                $m=new ReflectionMethod($service,$name);
                $file=realpath($m->getFileName() ?: '');
                $root=realpath(WP_PLUGIN_DIR.'/mailpoet');
                if (!$file || !$root || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !$m->isUserDefined() || $m->getEndLine()-$m->getStartLine()>300 || filesize($file)>2000000) continue;
                echo '<h3>'.esc_html($name).'</h3><pre style="white-space:pre-wrap">'.esc_html(implode('',array_slice(file($file),$m->getStartLine()-1,$m->getEndLine()-$m->getStartLine()+1))).'</pre>';
            }
        }
        if (isset($service) && is_object($service)) {
            $sr=new ReflectionObject($service);
            if ($sr->hasProperty('subscribersResponseBuilder')) {
                $builder=$sr->getProperty('subscribersResponseBuilder')->getValue($service);
                foreach (array('build','buildSubscriptions','buildUnsubscribes') as $name) {
                    $m=new ReflectionMethod($builder,$name);
                    $file=realpath($m->getFileName() ?: '');
                    $root=realpath(WP_PLUGIN_DIR.'/mailpoet');
                    if (!$file || !$root || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !$m->isUserDefined() || $m->getEndLine()-$m->getStartLine()>300 || filesize($file)>2000000) continue;
                    echo '<h2>Subscriber response builder</h2><pre style="white-space:pre-wrap">'.esc_html(implode('',array_slice(file($file),$m->getStartLine()-1,$m->getEndLine()-$m->getStartLine()+1))).'</pre>';
                }
            }
        }
        echo '<h2>Editorial list</h2>';
        $matches=array();
        foreach ($api->getLists() as $list) {
            if (is_array($list) && ($list['name'] ?? '')==='AI Rater Insider Newsletter') $matches[]=array('id'=>(int)($list['id'] ?? 0),'type'=>(string)($list['type'] ?? 'unknown'));
        }
        echo '<pre>'.esc_html(wp_json_encode($matches)).'</pre>';
    } catch (Throwable $e) { echo '<p>API inspection unavailable.</p>'; }
    echo '</div>';
}
