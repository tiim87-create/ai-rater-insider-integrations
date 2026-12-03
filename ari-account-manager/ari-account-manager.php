<?php
/**
 * Plugin Name: ARI Account Manager
 * Description: Unified account dashboard for approved sites using WordPress authentication.
 * Version: 0.6.0
 */
defined('ABSPATH') || exit;
function ari_account_staging() { return (int) get_current_blog_id() === 259046232 || wp_parse_url(home_url(), PHP_URL_HOST) === 'staging-4e15-timallen87-zwkba.wpcomstaging.com'; }
function ari_account_site_allowed() { return ari_account_staging() || wp_parse_url(home_url(), PHP_URL_HOST) === 'airaterinsider.com'; }
function ari_account_url() { return home_url('/my-account/'); }
require_once __DIR__.'/registration-settings.php';
require_once __DIR__.'/registration.php';
require_once __DIR__.'/registration-ui.php';
require_once __DIR__.'/community.php';
require_once __DIR__.'/community-diagnostics.php';
require_once __DIR__.'/mailpoet-diagnostics.php';
require_once __DIR__.'/newsletter.php';
add_action('admin_init', function () {
    if (!ari_account_site_allowed() || !current_user_can('manage_options')) return;
    if (get_option('ari_reg_schema_version') !== '1') {
        ari_reg_install();
        global $wpdb;
        foreach (array(ari_reg_table(),ari_reg_rate_table()) as $table) {
            if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s",$wpdb->esc_like($table))) !== $table) return;
        }
        update_option('ari_reg_schema_version','1',false);
    }
});
add_action('template_redirect', function () {
    if (!ari_account_site_allowed() || !is_page('my-account')) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
    if (isset($_GET['ari_verify'])) {
        header("Content-Security-Policy: default-src 'none'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Verify account</title><body><main><h1>AI Rater Insider</h1>';
        if (is_user_logged_in()) echo '<p>Sign out before activating a new account.</p>';
        elseif (ari_reg_pilot_enabled()) ari_reg_render();
        else echo '<p>Registration unavailable.</p>';
        echo '</main></body></html>'; exit;
    }
});
function ari_account_can_edit($user) {
    return $user->exists() && in_array('subscriber', $user->roles, true) && count($user->roles) === 1;
}
add_action('admin_post_ari_save_profile', function () {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !ari_account_site_allowed() || !ari_account_can_edit(wp_get_current_user())) wp_die('Access denied', '', array('response'=>403));
    check_admin_referer('ari_save_profile');
    $name = isset($_POST['ari_display_name']) && is_string($_POST['ari_display_name']) ? sanitize_text_field(wp_unslash($_POST['ari_display_name'])) : '';
    $user = wp_get_current_user();
    if ($name === '' || strlen($name)>120 || strpos($name,'@')!==false || strcasecmp($name,$user->user_login)===0) {
        wp_safe_redirect(add_query_arg('profile','invalid',ari_account_url())); exit;
    }
    $result=wp_update_user(array('ID'=>$user->ID,'display_name'=>$name));
    wp_safe_redirect(add_query_arg('profile',is_wp_error($result)?'error':'saved',ari_account_url())); exit;
});
add_shortcode('ari_my_account', function () {
    if (!ari_account_site_allowed()) return '';
    ob_start();
    echo '<section class="ari-account"><h2>My Account</h2>';
    if (!is_user_logged_in()) {
        echo '<p>Sign in to your AI Rater Insider account.</p>';
        wp_login_form(array('redirect'=>ari_account_url(), 'remember'=>true));
        echo '<p><a href="'.esc_url(wp_lostpassword_url(ari_account_url())).'">Forgot password?</a></p>';
        if (ari_reg_pilot_enabled()) ari_reg_render();
        else echo '<p>New account registration is not yet open.</p>';
    } else {
        $user=wp_get_current_user();
        echo '<p>Welcome, '.esc_html($user->display_name).'.</p>';
        echo '<h3>My Profile</h3><p>Public display name: '.esc_html($user->display_name).'</p>';
        if (ari_account_can_edit($user)) {
            echo '<p>Email (private account information): '.esc_html($user->user_email).'</p>';
            $status=isset($_GET['profile']) && is_string($_GET['profile']) ? sanitize_key($_GET['profile']) : '';
            $messages=array('saved'=>'Profile saved.','invalid'=>'Choose a nonempty pseudonym, not your login or email (maximum 120 bytes).','error'=>'Profile could not be saved.');
            if (isset($messages[$status])) echo '<p role="status">'.esc_html($messages[$status]).'</p>';
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_save_profile">';
            wp_nonce_field('ari_save_profile');
            echo '<label for="ari-display-name">Public pseudonym</label><input id="ari-display-name" name="ari_display_name" required maxlength="120" value="'.esc_attr($user->display_name).'"><p>Do not use your real name or email if you wish to remain pseudonymous.</p><button type="submit">Save profile</button></form>';
        }
        ari_community_render($user);
        ari_newsletter_render($user);
        echo '<h3>Account &amp; Security</h3><p><a href="'.esc_url(wp_lostpassword_url(ari_account_url())).'">Reset password</a> · <a href="'.esc_url(wp_logout_url(ari_account_url())).'">Sign out</a></p>';
        echo '<h3>Coming later</h3><p>Learning progress, exam results and membership.</p>';
    }
    echo '</section>';
    return ob_get_clean();
});
