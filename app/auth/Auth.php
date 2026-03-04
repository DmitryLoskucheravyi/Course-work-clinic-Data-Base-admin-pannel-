<?php
// app/auth/Auth.php

require_once __DIR__ . '/../db/Database.php';

final class Auth
{
  public static function user(): ?array
  {
    return $_SESSION['user'] ?? null;
  }

  public static function check(): bool
  {
    return isset($_SESSION['user']);
  }

  public static function attempt(string $username, string $password): bool
  {
    $pdo = Database::pdo();

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) return false;

    if (!password_verify($password, $user['password_hash'])) {
      return false;
    }

    // Update last login
    $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE user_id = ?")->execute([$user['user_id']]);

    $_SESSION['user'] = [
      'user_id' => (int)$user['user_id'],
      'username' => $user['username'],
      'role' => $user['role'],
      'doctor_id' => $user['doctor_id'] ? (int)$user['doctor_id'] : null,
    ];

    return true;
  }

  public static function logout(): void
  {
    unset($_SESSION['user']);
  }
}