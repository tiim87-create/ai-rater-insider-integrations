<?php
defined('ABSPATH') || exit;
function ari_reg_test_emails() {
    $raw = defined('ARI_REG_TEST_EMAILS') ? ARI_REG_TEST_EMAILS : get_option('ari_reg_test_emails','');
    return array_values(array_unique(array_filter(array_map(function($v){return strtolower(trim($v));},preg_split('/[\s,;]+/',(string)$raw)), 'is_email')));
}
add_action('admin_menu',function(){
    if (!ari_account_staging()) return;
    add_options_page('ARI Account Settings','ARI Account','manage_options','ari-account-settings','ari_reg_settings_page');
});
add_action('admin_post_ari_reg_settings',function(){
    if (!ari_account_staging() || !current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die('Forbidden','',array('response'=>403));
    check_admin_referer('ari_reg_settings');
    $raw=isset($_POST['emails']) && is_string($_POST['emails']) ? wp_unslash($_POST['emails']) : '';
    $emails=array_values(array_unique(array_filter(array_map(function($v){return strtolower(trim($v));},preg_split('/[\s,;]+/',substr($raw,0,4000))), 'is_email')));
    $emails=array_slice($emails,0,20);
    update_option('ari_reg_test_emails',implode(',',$emails),false);
    update_option('ari_reg_enabled',isset($_POST['enabled']) && !empty(ari_reg_test_emails()) ? '1':'0',false);
    wp_safe_redirect(admin_url('options-general.php?page=ari-account-settings&saved=1')); exit;
});
function ari_reg_settings_page(){
    if (!ari_account_staging() || !current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>ARI Account Settings</h1><p>Staging only. Native public registration remains closed.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_reg_settings">';
    wp_nonce_field('ari_reg_settings');
    echo '<p><label><input type="checkbox" name="enabled" value="1" '.checked(get_option('ari_reg_enabled','0'),'1',false).'> Enable controlled registration pilot</label></p>';
    echo '<p><label for="ari-emails">Approved test email addresses (maximum 20)</label></p><textarea id="ari-emails" name="emails" rows="6" cols="60">'.esc_textarea(get_option('ari_reg_test_emails','')).'</textarea>';
    if (defined('ARI_REG_TEST_EMAILS')) echo '<p>Configuration constant overrides the saved allowlist.</p>';
    echo '<p>Schema: '.esc_html(get_option('ari_reg_schema_version','not ready')).'</p>';
    submit_button(); echo '</form></div>';
}
