<?php
// public/index.php


error_reporting(E_ALL);
ini_set('display_errors', 1);
$config = require __DIR__ . '/../app/config/config.php';
session_name($config['session_name']);
session_start();

require_once __DIR__ . '/../app/helpers/helpers.php';
require_once __DIR__ . '/../app/db/Database.php';

require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/PatientsController.php';
require_once __DIR__ . '/../app/controllers/DoctorsController.php';
require_once __DIR__ . '/../app/controllers/AppointmentsController.php';
require_once __DIR__ . '/../app/controllers/PrescriptionsController.php';
require_once __DIR__ . '/../app/controllers/DemoController.php';

require_once __DIR__ . '/../app/auth/Auth.php';
require_once __DIR__ . '/../app/auth/Guard.php';

// --------------------
// 0) Seed demo passwords (safe minimal approach)
// --------------------
try {
  $pdo = Database::pdo();
  $users = $pdo->query("SELECT user_id, username, password_hash FROM users")->fetchAll();

  $map = [
    'admin' => 'Admin123!',
    'registrar' => 'Registrar123!',
    'doctor' => 'Doctor123!',
  ];

  foreach ($users as $u) {
    $ph = (string)$u['password_hash'];
    if (str_contains($ph, 'REPLACE_IN_APP_SEED')) {
      $plain = $map[$u['username']] ?? null;
      if ($plain) {
        $hash = password_hash($plain, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash=? WHERE user_id=?")->execute([$hash, $u['user_id']]);
      }
    }
  }
} catch (Throwable $e) {
  // ignore seed errors to not break app startup
}

// --------------------
// 1) Router
// --------------------
$route = $_GET['r'] ?? '';
$route = $route ?: (Auth::check() ? 'patients/index' : 'auth/login');

[$ctrl, $action] = array_pad(explode('/', $route, 2), 2, 'index');

$controllerMap = [
  'auth' => AuthController::class,
  'patients' => PatientsController::class,
  'doctors' => DoctorsController::class,
  'appointments' => AppointmentsController::class,
  'prescriptions' => PrescriptionsController::class,
  'demo' => DemoController::class,
];

if (!isset($controllerMap[$ctrl])) {
  http_response_code(404);
  echo "404 Not Found";
  exit;
}

$controller = new $controllerMap[$ctrl]();

if (!method_exists($controller, $action)) {
  http_response_code(404);
  echo "404 Not Found";
  exit;
}

$controller->$action();