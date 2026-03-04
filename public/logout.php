<?php
$config = require __DIR__ . '/../app/config/config.php';
session_name($config['session_name']);
session_start();

require_once __DIR__ . '/../app/auth/Auth.php';
require_once __DIR__ . '/../app/helpers/helpers.php';

Auth::logout();
set_flash('success', 'Ви вийшли з системи.');
redirect(base_url('public/index.php?r=auth/login'));