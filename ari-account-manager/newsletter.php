<?php
defined('ABSPATH') || exit;
function ari_newsletter_membership($items,$id) {
    if (!is_array($items)) return null;
    $found='absent';
    foreach ($items as $item) {
        if (!is_array($item) || !isset($item['segment_id'],$item['status'])) return null;
        $value=$item['segment_id'];
        if (!(is_int($value) || (is_string($value) && ctype_digit($value))) || (int)$value<1) return null;
        if ((int)$value!==$id) continue;
        if ($found!=='absent' || !in_array($item['status'],array('subscribed','unconfirmed','unsubscribed'),true)) return null;
        $found=$item['status'];
    }
    return $found;
}
function ari_newsletter_status($user) {
    if (!ari_account_site_allowed() || !ari_account_can_edit($user) || (int)$user->ID!==get_current_user_id()) return 'Unavailable';
    try {
        $api=\MailPoet\API\API::MP('v1');
        $ids=array();
        foreach ($api->getLists() as $list) {
            if (($list['name'] ?? '')==='AI Rater Insider Newsletter') {
                if (($list['type'] ?? '')!=='default' || empty($list['id'])) return 'Unavailable';
                $ids[]=(int)$list['id'];
            }
        }
        if (count($ids)!==1) return 'Unavailable';
        try { $s=$api->getSubscriber($user->user_email); }
        catch (\MailPoet\API\MP\v1\APIException $e) {
            return $e->getCode()===\MailPoet\API\MP\v1\APIException::SUBSCRIBER_NOT_EXISTS ? 'Not subscribed' : 'Unavailable';
        }
        if (!is_array($s) || !isset($s['email'],$s['status']) || strcasecmp($s['email'],$user->user_email)!==0) return 'Unavailable';
        if (!empty($s['wp_user_id']) && (int)$s['wp_user_id']!==(int)$user->ID) return 'Unavailable';
        if (!empty($s['deleted_at'])) return 'Unavailable';
        $membership=ari_newsletter_membership($s['subscriptions'] ?? null,$ids[0]);
        if ($membership===null || !in_array($s['status'],array('subscribed','unconfirmed','unsubscribed'),true)) return 'Unavailable';
        if ($membership==='absent') return 'Not subscribed';
        if ($membership==='unsubscribed' || $s['status']==='unsubscribed') return 'Unsubscribed';
        if ($membership==='unconfirmed' || $s['status']==='unconfirmed') return 'Unconfirmed';
        return 'Subscribed';
    } catch (Throwable $e) { return 'Unavailable'; }
}
function ari_newsletter_render($user) {
    echo '<h3>Newsletter Preferences</h3>';
    if (!ari_account_can_edit($user)) return;
    $status=ari_newsletter_status($user);
    echo '<p><strong>AI Rater Insider Newsletter</strong></p><p>Subscription status: <span class="ari-account-status ari-account-status-'.esc_attr(sanitize_title($status)).'">'.esc_html($status).'</span></p>';
    $notice=isset($_GET['newsletter']) && is_string($_GET['newsletter']) ? sanitize_key($_GET['newsletter']) : '';
    if ($notice==='error') echo '<p role="status">Unable to update subscription. Please try again or use the link in your newsletter.</p>';
    if ($notice==='updated' && $status==='Unsubscribed') echo '<p role="status">You have unsubscribed from the newsletter.</p>';
    $page=get_page_by_path('subscribe');
    if (in_array($status,array('Not subscribed','Unsubscribed'),true) && $page && $page->post_status==='publish') {
        echo '<p><a href="'.esc_url(get_permalink($page)).'">'.($status==='Unsubscribed'?'Subscribe Again':'Subscribe to Newsletter').'</a></p>';
    } elseif ($status==='Subscribed') {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_newsletter_unsubscribe">';
        wp_nonce_field('ari_newsletter_unsubscribe');
        echo '<button type="submit">Unsubscribe from Newsletter</button></form>';
    } elseif ($status==='Unconfirmed') {
        echo '<p>Check your inbox or spam folder for your subscription confirmation email.</p>';
    } elseif ($status==='Unavailable') {
        echo '<p>Subscription status is temporarily unavailable.</p>';
    }
    echo '<p>Manage or cancel your subscription using the link in your newsletter. Newsletter and community subscriptions are independent.</p>';
}

add_action('admin_post_ari_newsletter_unsubscribe', function () {
    $user=wp_get_current_user();
    if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST' || !ari_account_site_allowed() || !ari_account_can_edit($user)) wp_die('Forbidden','',array('response'=>403));
    check_admin_referer('ari_newsletter_unsubscribe');
    $result='error';
    try {
        if (ari_newsletter_status($user)==='Subscribed') {
            $api=\MailPoet\API\API::MP('v1');
            $ids=array();
            foreach ($api->getLists() as $list) {
                if (($list['name']??'')==='AI Rater Insider Newsletter' && ($list['type']??'')==='default' && empty($list['deleted_at']) && !empty($list['id'])) $ids[]=(int)$list['id'];
            }
            $s=$api->getSubscriber($user->user_email);
            if (count($ids)===1 && !empty($s['id']) && isset($s['email']) && strcasecmp($s['email'],$user->user_email)===0 && empty($s['deleted_at']) && (empty($s['wp_user_id']) || (int)$s['wp_user_id']===(int)$user->ID) && ari_newsletter_membership($s['subscriptions']??null,$ids[0])==='subscribed' && is_callable(array($api,'unsubscribeFromList'))) {
                $api->unsubscribeFromList((string)$s['id'],(string)$ids[0]);
            }
        }
        if (ari_newsletter_status($user)==='Unsubscribed') $result='updated';
    } catch (Throwable $e) {}
    wp_safe_redirect(add_query_arg('newsletter',$result,ari_account_url())); exit;
});
