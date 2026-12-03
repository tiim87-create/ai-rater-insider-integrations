<?php
/**
 * Plugin Name: ARI Account Manager
 * Description: Unified account dashboard for approved sites using WordPress authentication.
 * Version: 0.7.0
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
add_action('wp_enqueue_scripts', function () {
    if (!ari_account_site_allowed() || !is_page('my-account')) return;
    wp_register_style('ari-account-ui', false, array(), '0.7.0');
    wp_enqueue_style('ari-account-ui');
    wp_add_inline_style('ari-account-ui', '
.ari-account{max-width:100%;margin:0 auto 2rem;line-height:1.55;overflow-wrap:anywhere}
.ari-account h2{font-size:clamp(1.8rem,4vw,2.6rem);margin:0 0 .75rem}
.ari-account h3{font-size:1.2rem;margin:0 0 1rem}
.ari-account h4{font-size:1rem;margin:1.25rem 0 .5rem}
.ari-account p{margin:.5rem 0 1rem}
.ari-account-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;align-items:stretch}
.ari-account-panel-wide{grid-column:1/-1}
.ari-community-links,.ari-community-history{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem 1rem}
.ari-community-links p{margin:0}
.ari-community-links a{display:block;padding:.65rem .8rem;border:1px solid #d5d9de;border-radius:6px}
.ari-account .ari-account-help{font-size:.875em}
.ari-account-panel-wide h4{margin-top:.75rem}
.ari-account-panel{min-width:0;border:1px solid #d5d9de;border-radius:12px;padding:clamp(1rem,3vw,1.5rem);background:transparent}
.ari-account label{display:block;font-weight:600;margin:.5rem 0}
.ari-account input:not([type=checkbox]):not([type=hidden]):not([type=submit]){box-sizing:border-box;width:100%;max-width:100%;padding:.75rem;border:1px solid #9299a1;border-radius:6px;font:inherit}
.ari-account input[type=checkbox]{margin-right:.4rem}
.ari-account button,.ari-account input[type=submit]{background:#222;color:#fff;border:1px solid #222;border-radius:6px;padding:.65rem 1rem;font:inherit;cursor:pointer}
.ari-account a:focus-visible,.ari-account button:focus-visible,.ari-account input:focus-visible{outline:2px solid #3566b8;outline-offset:3px}
.ari-account [role=status]{border-left:3px solid #64748b;padding:.6rem .8rem}
.ari-account-status{display:inline-block;border:1px solid currentColor;border-radius:999px;padding:.15rem .65rem;font-size:.9em;font-weight:600}
.ari-account-status-subscribed{color:#197044}
.ari-account-status-unconfirmed{color:#805600}
.ari-account-status-unsubscribed{color:#9a3434}
.ari-account-future{margin-top:1rem;font-size:.9em}
@media(max-width:700px){.ari-account-grid,.ari-community-links,.ari-community-history{grid-template-columns:1fr}}
');
});
add_shortcode('ari_my_account', function () {
    if (!ari_account_site_allowed()) return '';
    ob_start();
    echo '<section class="ari-account"><h2>My Account</h2>';
    if (!is_user_logged_in()) {
        echo '<div class="ari-account-grid"><section class="ari-account-panel"><h3>Log In</h3><p>Sign in to your AI Rater Insider account.</p>';
        wp_login_form(array('redirect'=>ari_account_url(), 'remember'=>true));
        echo '<p><a href="'.esc_url(wp_lostpassword_url(ari_account_url())).'">Forgot password?</a></p>';
        echo '</section><section class="ari-account-panel">';
        if (ari_reg_pilot_enabled()) ari_reg_render();
        else echo '<p>New account registration is not yet open.</p>';
        echo '</section></div>';
    } else {
        $user=wp_get_current_user();
        echo '<p>Welcome, '.esc_html($user->display_name).'.</p>';
        echo '<div class="ari-account-grid"><section class="ari-account-panel"><h3>My Profile</h3><p>Public display name: '.esc_html($user->display_name).'</p>';
        if (ari_account_can_edit($user)) {
            echo '<p>Private email: '.esc_html($user->user_email).'</p>';
            $status=isset($_GET['profile']) && is_string($_GET['profile']) ? sanitize_key($_GET['profile']) : '';
            $messages=array('saved'=>'Profile saved.','invalid'=>'Choose a nonempty pseudonym, not your login or email (maximum 120 bytes).','error'=>'Profile could not be saved.');
            if (isset($messages[$status])) echo '<p role="status">'.esc_html($messages[$status]).'</p>';
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_save_profile">';
            wp_nonce_field('ari_save_profile');
            echo '<label for="ari-display-name">Public pseudonym</label><input id="ari-display-name" name="ari_display_name" required maxlength="120" value="'.esc_attr($user->display_name).'"><p>Use a pseudonym to protect your privacy.</p><button type="submit">Save profile</button></form>';
        }
        echo '</section><section class="ari-account-panel">';
        ari_newsletter_render($user);
        echo '</section><section class="ari-account-panel ari-account-panel-wide">';
        ari_community_render($user);
        echo '</section><section class="ari-account-panel ari-account-panel-wide">';
        echo '<h3>Account &amp; Security</h3><p><a href="'.esc_url(wp_lostpassword_url(ari_account_url())).'">Reset password</a> · <a href="'.esc_url(wp_logout_url(ari_account_url())).'">Sign out</a></p>';
        echo '</section></div>';
    }
    echo '</section>';
    return ob_get_clean();
});
