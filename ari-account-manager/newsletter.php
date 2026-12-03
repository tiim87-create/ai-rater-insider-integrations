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
    $page=get_page_by_path('subscribe');
    if (in_array($status,array('Not subscribed','Unsubscribed'),true) && $page && $page->post_status==='publish') {
        echo '<p><a href="'.esc_url(get_permalink($page)).'">'.($status==='Unsubscribed'?'Subscribe Again':'Subscribe to Newsletter').'</a></p>';
    } elseif ($status==='Unconfirmed') {
        echo '<p>Check your inbox or spam folder for your subscription confirmation email.</p>';
    } elseif ($status==='Unavailable') {
        echo '<p>Subscription status is temporarily unavailable.</p>';
    }
    echo '<p>Manage your subscription using the link in your newsletter. Account registration does not subscribe you automatically. Newsletter subscriptions are independent of community subscriptions.</p>';
}
