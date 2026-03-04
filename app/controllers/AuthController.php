<?php
// app/controllers/AuthController.php

require_once __DIR__ . '/../auth/Auth.php';
require_once __DIR__ . '/../helpers/helpers.php';

final class AuthController
{
  public function login(): void
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $username = trim($_POST['username'] ?? '');
      $password = (string)($_POST['password'] ?? '');

      if ($username === '' || $password === '') {
        set_flash('danger', 'Заповніть логін і пароль.');
        $this->render('auth/login.php', []);
        return;
      }

      if (Auth::attempt($username, $password)) {
        set_flash('success', 'Вхід виконано успішно.');
        redirect(base_url('public/index.php'));
      } else {
        set_flash('danger', 'Невірний логін або пароль.');
        $this->render('auth/login.php', []);
        return;
      }
    }

    $this->render('auth/login.php', []);
  }

  private function render(string $view, array $data): void
  {
    extract($data);
    $viewFile = __DIR__ . '/../views/' . $view;
    require __DIR__ . '/../views/layout.php';
  }
}