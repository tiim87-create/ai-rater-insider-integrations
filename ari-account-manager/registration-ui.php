<?php
defined('ABSPATH') || exit;
function ari_reg_input($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
}
function ari_reg_mode() {
    $mode=get_option('ari_reg_mode','legacy');
    if ($mode==='legacy') return get_option('ari_reg_enabled','0')==='1'?'pilot':'closed';
    return in_array($mode,array('closed','pilot','public'),true)?$mode:'closed';
}
function ari_reg_public_ready() {
    return wp_parse_url(home_url(), PHP_URL_HOST)==='airaterinsider.com' && !get_option('users_can_register');
}
function ari_reg_pilot_enabled() {
    return ari_account_site_allowed() && get_option('ari_reg_schema_version')==='1' && ((ari_reg_mode()==='pilot' && !empty(ari_reg_test_emails())) || (ari_reg_mode()==='public' && ari_reg_public_ready()));
}
add_action('admin_post_nopriv_ari_request_registration', function () {
    if (!ari_reg_pilot_enabled() || is_user_logged_in() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') wp_die('Unavailable','',array('response'=>403));
    check_admin_referer('ari_request_registration');
    $email=ari_reg_input('email');
    $name=ari_reg_input('pseudonym');
    if (ari_reg_input('ari_rules')==='1' && ari_reg_input('website_confirm')==='' && strlen($email)<=191 && strlen($name)<=120) ari_reg_request($email,$name);
    wp_safe_redirect(add_query_arg('registration','requested',ari_account_url())); exit;
});
add_action('admin_post_nopriv_ari_activate_registration', function () {
    if (!ari_reg_pilot_enabled() || is_user_logged_in() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') wp_die('Unavailable','',array('response'=>403));
    check_admin_referer('ari_activate_registration');
    $password=ari_reg_input('password');
    $token=ari_reg_input('token');
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) { wp_safe_redirect(add_query_arg('registration','invalid',ari_account_url())); exit; }
    if ($password!==ari_reg_input('password_confirm') || strlen($password)<12 || strlen($password)>128) {
        wp_safe_redirect(add_query_arg(array('ari_verify'=>$token,'registration'=>'password_invalid'),ari_account_url())); exit;
    }
    if (ari_reg_input('ari_rules')!=='1') {
        wp_safe_redirect(add_query_arg(array('ari_verify'=>$token,'registration'=>'rules_required'),ari_account_url())); exit;
    }
    $id=ari_reg_activate($token,$password);
    if ($id) update_user_meta($id,'ari_rules_acknowledged',array('utc'=>gmdate('c'),'guidelines'=>'2026-12-03','privacy'=>'2026-12-03'));
    wp_safe_redirect(add_query_arg('registration',$id?'activated':'invalid',ari_account_url())); exit;
});
function ari_reg_rules_checkbox() {
    echo '<p><label><input type="checkbox" name="ari_rules" value="1" required> I agree to the <a href="'.esc_url(home_url('/community-guidelines/')).'" target="_blank" rel="noopener noreferrer">Community Guidelines</a> and acknowledge the <a href="'.esc_url(home_url('/privacy-policy/')).'" target="_blank" rel="noopener noreferrer">Privacy Policy</a>.</label></p>';
}
function ari_reg_render() {
    if (!ari_reg_pilot_enabled() || is_user_logged_in()) return;
    $status=isset($_GET['registration']) && is_string($_GET['registration']) ? sanitize_key($_GET['registration']) : '';
    $messages=array('requested'=>'If eligible, you will receive a verification email.','activated'=>'Your account is ready. Sign in with your email and password.','invalid'=>'This link is invalid or expired. Request a new link.','rules_required'=>'Please accept the Community Guidelines and acknowledge the Privacy Policy.','password_invalid'=>'Passwords must match and contain 12–128 bytes.');
    if (isset($messages[$status])) echo '<p role="status">'.esc_html($messages[$status]).'</p>';
    $token=isset($_GET['ari_verify']) && is_string($_GET['ari_verify']) ? wp_unslash($_GET['ari_verify']) : '';
    if ($token!=='') {
        $row=ari_reg_lookup($token);
        if (!$row || !ari_reg_allowed($row->email)) { echo '<p>This link is invalid or expired.</p>'; return; }
        echo '<h3>Set Password</h3><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_activate_registration"><input type="hidden" name="token" value="'.esc_attr($token).'">';
        wp_nonce_field('ari_activate_registration');
        echo '<p><label>New password <input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="128" required></label></p><p><label>Confirm password <input type="password" name="password_confirm" autocomplete="new-password" required></label></p>'; ari_reg_rules_checkbox(); echo '<button type="submit">Activate account</button></form>';
        return;
    }
    echo '<h3>Create Account</h3><p>'.(ari_reg_mode()==='public'?'Create your account with email verification.':'Registration pilot — approved test addresses only.').'</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ari_request_registration">';
    wp_nonce_field('ari_request_registration');
    echo '<div hidden aria-hidden="true"><label>Leave blank <input name="website_confirm" tabindex="-1" autocomplete="off"></label></div>';
    echo '<p><label>Email <input type="email" name="email" autocomplete="email" maxlength="191" required></label></p><p><label>Public pseudonym <input name="pseudonym" maxlength="120" required></label></p><p>Your email is private. Your pseudonym is public. Registration does not subscribe you to our newsletter.</p>'; ari_reg_rules_checkbox(); echo '<button type="submit">Send verification email</button></form>';
}
