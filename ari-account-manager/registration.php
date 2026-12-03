<?php
defined('ABSPATH') || exit;
// Controlled registration module for approved sites.
function ari_reg_allowed($email) {
    return ari_reg_pilot_enabled() && (ari_reg_mode()==='public' || in_array(strtolower($email), ari_reg_test_emails(), true));
}
function ari_reg_table() {
    global $wpdb;
    return $wpdb->prefix . 'ari_registration';
}
function ari_reg_rate_table() {
    global $wpdb;
    return $wpdb->prefix . 'ari_registration_rate';
}
function ari_reg_limit($scope, $value, $limit, $seconds) {
    global $wpdb;
    $table=ari_reg_rate_table();
    $window=intdiv(time(),$seconds)*$seconds;
    $key=hash_hmac('sha256',$scope.':'.$value.':'.$window,wp_salt('auth'));
    // Atomic increment; fail closed if storage is unavailable.
    $result=$wpdb->query($wpdb->prepare("INSERT INTO $table (bucket,hits,expires) VALUES (%s,1,%d) ON DUPLICATE KEY UPDATE hits=hits+1",$key,$window+$seconds));
    if ($result===false) return false;
    $hits=$wpdb->get_var($wpdb->prepare("SELECT hits FROM $table WHERE bucket=%s",$key));
    return $hits!==null && (int)$hits <= $limit;
}
function ari_reg_request_limits($email) {
    $ip=isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    if (!filter_var($ip,FILTER_VALIDATE_IP)) $ip='unknown';
    return ari_reg_limit('global','request',60,3600) &&
        ari_reg_limit('ip',$ip,10,3600) &&
        ari_reg_limit('email',$email,3,3600);
}
function ari_reg_install() {
    if (!ari_account_site_allowed()) return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = ari_reg_table();
    $collation = $wpdb->get_charset_collate();
    $rate=ari_reg_rate_table();
    dbDelta("CREATE TABLE $rate (
        bucket char(64) NOT NULL,
        hits bigint unsigned NOT NULL DEFAULT 0,
        expires bigint unsigned NOT NULL,
        PRIMARY KEY  (bucket),
        KEY expires (expires)
    ) $collation;");
    dbDelta("CREATE TABLE $table (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        email varchar(191) NOT NULL,
        pseudonym varchar(120) NOT NULL,
        token_hash char(64) NOT NULL,
        expires bigint unsigned NOT NULL,
        state varchar(16) NOT NULL DEFAULT 'pending',
        PRIMARY KEY  (id),
        UNIQUE KEY token_hash (token_hash),
        UNIQUE KEY email (email),
        KEY expires (expires)
    ) $collation;");
}
function ari_reg_diag($stage) {
    if (ari_account_site_allowed()) update_option('ari_reg_last_diagnostic',array('stage'=>$stage,'utc'=>gmdate('c')),false);
    return false;
}
function ari_reg_request($email, $name) {
    global $wpdb;
    $email = strtolower(trim($email));
    $name = sanitize_text_field($name);
    if (!ari_account_site_allowed()) return false;
    if (!ari_reg_request_limits($email)) return ari_reg_diag('rate_limit_or_storage');
    if (!ari_reg_allowed($email)) return ari_reg_diag('allowlist_or_pilot');
    if (!is_email($email) || strlen($email)>191 || !$name || strlen($name)>120 || strpos($name,'@')!==false) return ari_reg_diag('invalid_input');
    if (email_exists($email)) return ari_reg_diag('existing_account');
    $table = ari_reg_table();
    $now = time();
    $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE expires < %d AND state = 'pending'", $now));
    $rate=ari_reg_rate_table();
    $wpdb->query($wpdb->prepare("DELETE FROM $rate WHERE expires < %d",$now));
    // Unique email prevents repeated mail requests during the token lifetime.
    $token = bin2hex(random_bytes(32));
    $ok = $wpdb->insert($table, array('email'=>$email,'pseudonym'=>$name,
        'token_hash'=>hash('sha256',$token),'expires'=>$now+1800,'state'=>'pending'));
    if (!$ok) return ari_reg_diag('pending_request_or_database_error');
    ari_reg_diag('token_created');
    $url = add_query_arg('ari_verify',$token,ari_account_url());
    $sent = wp_mail($email,'Verify your AI Rater Insider email',
        "Confirm your email and set your password using this link (valid for 30 minutes):\n".$url);
    if (!$sent) $wpdb->delete($table,array('token_hash'=>hash('sha256',$token),'state'=>'pending'));
    ari_reg_diag($sent?'mail_accepted_not_delivery_confirmed':'mail_failed');
    return $sent;
}
function ari_reg_lookup($token) {
    if (!ari_account_site_allowed() || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
    global $wpdb;
    $table=ari_reg_table();
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE token_hash=%s AND state='pending' AND expires >= %d",hash('sha256',$token),time()));
}

function ari_reg_activate($token, $password) {
    if (!ari_account_site_allowed() || is_user_logged_in() || !is_string($password) ||
        strlen($password)<12 || strlen($password)>128 || strpos($password, chr(0))!==false) return false;
    $row=ari_reg_lookup($token);
    if (!$row || !ari_reg_allowed($row->email)) return false;
    global $wpdb;
    $table=ari_reg_table();
    // Atomic claim: only one request can consume this pending token.
    $claimed=$wpdb->query($wpdb->prepare("UPDATE $table SET state='claimed' WHERE id=%d AND state='pending' AND expires >= %d AND token_hash=%s", $row->id,time(),hash('sha256',$token)));
    if ($claimed!==1) return false;
    // Never reopen a claimed token, even on failure. Request a fresh link.
    try {
        if (email_exists($row->email)) return false;
        $login='ari_'.bin2hex(random_bytes(16));
        $id=wp_insert_user(array('user_login'=>$login,'user_nicename'=>$login,
            'user_email'=>$row->email,'display_name'=>$row->pseudonym,
            'nickname'=>$row->pseudonym,'user_pass'=>$password,'role'=>'subscriber'));
        if (is_wp_error($id)) return false;
        return (int)$id;
    } finally {
        $wpdb->delete($table,array('id'=>$row->id,'state'=>'claimed'));
    }
}

add_action('ari_reg_cleanup',function(){
    if (!ari_account_site_allowed() || get_option('ari_reg_schema_version')!=='1') return;
    global $wpdb;
    $table=ari_reg_table(); $rate=ari_reg_rate_table();
    $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE expires < %d AND state='pending'",time()));
    $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE expires < %d AND state='claimed'",time()-86400));
    $wpdb->query($wpdb->prepare("DELETE FROM $rate WHERE expires < %d",time()));
});
add_action('admin_init',function(){
    if (ari_account_site_allowed() && current_user_can('manage_options') && get_option('ari_reg_schema_version')==='1' && !wp_next_scheduled('ari_reg_cleanup')) wp_schedule_event(time()+3600,'hourly','ari_reg_cleanup');
});
