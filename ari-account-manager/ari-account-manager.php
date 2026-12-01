<?php
/**
 * Plugin Name: ARI Account Manager
 * Description: Staging-only unified account dashboard using WordPress authentication.
 * Version: 0.1.0
 */
defined('ABSPATH') || exit;
function ari_account_staging() { return (int) get_current_blog_id() === 259046232 || wp_parse_url(home_url(), PHP_URL_HOST) === 'staging-4e15-timallen87-zwkba.wpcomstaging.com'; }
function ari_account_url() { return home_url('/my-account/'); }
add_action('template_redirect', function () {
    if (!ari_account_staging() || !is_page('my-account')) return;
    nocache_headers();
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
});
add_shortcode('ari_my_account', function () {
    if (!ari_account_staging()) return '';
    ob_start();
    echo '<section class="ari-account"><h2>My Account</h2>';
    if (!is_user_logged_in()) {
        echo '<p>Sign in to your AI Rater Insider account.</p>';
        wp_login_form(array('redirect'=>ari_account_url(), 'remember'=>true));
        echo '<p><a href="'.esc_url(wp_lostpassword_url(ari_account_url())).'">Forgot password?</a></p>';
        echo '<p>New account registration is not yet open.</p>';
    } else {
        $user=wp_get_current_user();
        echo '<p>Welcome, '.esc_html($user->display_name).'.</p>';
        echo '<h3>My Profile</h3><p>Public display name: '.esc_html($user->display_name).'</p>';
        echo '<h3>My Community</h3><p><a href="'.esc_url(home_url('/community/')).'">Open Community Space</a></p>';
        echo '<h3>Newsletter Preferences</h3><p>Manage your subscription using the link in your newsletter. Account registration does not subscribe you automatically.</p>';
        echo '<h3>Account &amp; Security</h3><p><a href="'.esc_url(wp_lostpassword_url(ari_account_url())).'">Reset password</a> · <a href="'.esc_url(wp_logout_url(ari_account_url())).'">Sign out</a></p>';
        echo '<h3>Coming later</h3><p>Learning progress, exam results and membership.</p>';
    }
    echo '</section>';
    return ob_get_clean();
});
