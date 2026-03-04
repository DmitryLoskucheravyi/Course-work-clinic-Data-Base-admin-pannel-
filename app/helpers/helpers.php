<?php
// app/helpers/helpers.php

function e(string $s): string
{
  return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
  header("Location: {$url}");
  exit;
}

function base_url(string $path = ''): string
{
  $config = require __DIR__ . '/../config/config.php';
  $base = rtrim((string)$config['base_url'], '/');
  $path = ltrim($path, '/');
  return $base . '/' . $path;
}

function set_flash(string $type, string $message): void
{
  $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
  if (!isset($_SESSION['flash'])) return null;
  $f = $_SESSION['flash'];
  unset($_SESSION['flash']);
  return $f;
}

function validate_phone(string $phone): bool
{
  // Minimal phone validation (+380..., digits, spaces, dashes)
  return (bool)preg_match('/^[\+\d][\d\s\-]{7,25}$/', $phone);
}

function validate_date(string $date): bool
{
  $d = DateTime::createFromFormat('Y-m-d', $date);
  return $d && $d->format('Y-m-d') === $date;
}

function validate_time(string $time): bool
{
  $t = DateTime::createFromFormat('H:i', $time);
  return $t && $t->format('H:i') === $time;
}