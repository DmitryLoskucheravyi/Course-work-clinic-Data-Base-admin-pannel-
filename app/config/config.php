<?php
// app/config/config.php

return [
  'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'clinic_db',
    'user' => 'root',
    'pass' => 'admin',
    'charset' => 'utf8mb4',
  ],

  // change if you deploy to subfolder, e.g. /clinic-admin/public
  'base_url' => '/clinic-admin',

  'session_name' => 'CLINICSESSID',
];