<?php

require_once __DIR__ . '/../../includes/functions.php';

function is_admin_logged_in()
{
    return isset($_SESSION['admin_id']);
}

function require_admin_login()
{
    if (!is_admin_logged_in()) {
        redirect('login.php');
    }
}
