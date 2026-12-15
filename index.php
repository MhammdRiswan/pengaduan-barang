<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $user = current_user();
    redirect(dashboard_url_for_role($user['role']));
}

redirect(url('/login.php'));
