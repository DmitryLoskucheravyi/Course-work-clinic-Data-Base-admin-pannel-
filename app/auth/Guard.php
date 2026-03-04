<?php
// app/auth/Guard.php

require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/../helpers/helpers.php';

final class Guard
{
  public static function requireLogin(): void
  {
    if (!Auth::check()) {
      set_flash('warning', 'Будь ласка, увійдіть у систему.');
      redirect(base_url('public/index.php?r=auth/login'));
    }
  }

  public static function requireRole(array $roles): void
  {
    self::requireLogin();
    $user = Auth::user();
    if (!$user || !in_array($user['role'], $roles, true)) {
      http_response_code(403);
      echo "403 Forbidden";
      exit;
    }
  }
}