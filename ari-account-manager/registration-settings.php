<?php
defined('ABSPATH') || exit;
function ari_reg_test_emails() {
    $raw = defined('ARI_REG_TEST_EMAILS') ? ARI_REG_TEST_EMAILS : get_option('ari_reg_test_emails','');
    return array_values(array_unique(array_filter(array_map(function($v){return strtolower(trim($v));},preg_split('/[\s,;]+/',(string)$raw)), 'is_email')));
}
add_action('admin_menu',function(){
    if (!ari_account_site_allowed()) return;
    add_options_page('ARI Account Settings','ARI Account','manage_options','ari-account-settings','ari_reg_settings_page');
});
add_action('admin_post_ari_reg_settings',function(){
    if (!ari_account_site_allowed() || !current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die('Forbidden','',array('response'=>403));
    check_admin_referer('ari_reg_settings');
    $raw=isset($_POST['emails']) && is_string($_POST['emails']) ? wp_unslash($_POST['emails']) : '';
    $emails=array_values(array_unique(array_filter(array_map(function($v){return strtolower(trim($v));},preg_split('/[\s,;]+/',substr($raw,0,4000))), 'is_email')));
    $emails=array_slice($emails,0,20);
    update_option('ari_reg_test_emails',implode(',',$emails),false);
    $mode=isset($_POST['mode']) && is_string($_POST['mode']) ? sanitize_key($_POST['mode']) : 'closed';
    if (!in_array($mode,array('closed','pilot','public'),true) || ($mode==='public' && (!ari_reg_public_ready() || !isset($_POST['confirm_public']))) || ($mode==='pilot' && empty(ari_reg_test_emails()))) $mode='closed';
    update_option('ari_reg_mode',$mode,false);
    update_option('ari_reg_enabled',$mode==='pilot'?'1':'0',false);
    wp_safe_redirect(admin_url('options-general.php?page=ari-account-settings&saved=1')); exit;
});
function ari_reg_settings_page(){
    if (!ari_account_site_allowed() || !current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>ARI Account Settings</h1><p>Approved sites only. Native public registration remains closed.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_reg_settings">';
    wp_nonce_field('ari_reg_settings');
    echo '<p><label for="ari-mode">Registration mode</label> <select id="ari-mode" name="mode">';
    foreach (array('closed'=>'Closed','pilot'=>'Controlled Pilot','public'=>'Public Registration') as $value=>$label) echo '<option value="'.esc_attr($value).'" '.selected(ari_reg_mode(),$value,false).'>'.esc_html($label).'</option>';
    echo '</select></p><p><label><input type="checkbox" name="confirm_public" value="1"> Confirm public registration (required when saving Public mode)</label></p>';
    echo '<p>Public mode requires native WordPress registration to be disabled and the production hostname.</p>';
    echo '<p><label for="ari-emails">Approved test email addresses (maximum 20)</label></p><textarea id="ari-emails" name="emails" rows="6" cols="60">'.esc_textarea(get_option('ari_reg_test_emails','')).'</textarea>';
    if (defined('ARI_REG_TEST_EMAILS')) echo '<p>Configuration constant overrides the saved allowlist.</p>';
    echo '<p>Schema: '.esc_html(get_option('ari_reg_schema_version','not ready')).'</p>';
    submit_button(); echo '</form>';
    $diag=get_option('ari_reg_last_diagnostic',array());
    echo '<h2>Registration Diagnostics</h2><p>Last request stage: '.esc_html($diag['stage']??'No recorded request').'</p><p>UTC: '.esc_html($diag['utc']??'—').'</p>';
    echo '<p>Mail accepted means wp_mail returned true, not that delivery succeeded.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_reg_test_mail">';
    wp_nonce_field('ari_reg_test_mail');
    echo '<label>Approved test email <input type="email" name="email" required></label> ';
    submit_button('Send test email','secondary','submit',false);
    echo '</form></div>';
}

add_action('admin_post_ari_reg_test_mail',function(){
    if (!ari_account_site_allowed() || !current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die('Forbidden','',array('response'=>403));
    check_admin_referer('ari_reg_test_mail');
    $email=isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim(wp_unslash($_POST['email']))) : '';
    if (!ari_reg_pilot_enabled() || !is_email($email) || !in_array($email,ari_reg_test_emails(),true)) ari_reg_diag('test_mail_not_allowed');
    elseif (!ari_reg_limit('admin_test','mail',3,3600)) ari_reg_diag('test_mail_rate_limit');
    else ari_reg_diag(wp_mail($email,'ARI registration mail diagnostic','This is a transactional mail delivery test. No account was created.')?'test_mail_accepted_not_delivery_confirmed':'test_mail_failed');
    wp_safe_redirect(admin_url('options-general.php?page=ari-account-settings')); exit;
});
