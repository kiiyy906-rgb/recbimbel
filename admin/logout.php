<?php
require_once __DIR__ . '/../app/bootstrap.php';

if (!is_post()) {
    redirect(admin_url('index.php'));
}

require_admin();
require_csrf();

logout_admin();
session_start();
flash('success', 'Anda telah logout.');
redirect(admin_url('login.php'));
