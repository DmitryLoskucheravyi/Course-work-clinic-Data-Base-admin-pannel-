<?php
// app/controllers/DoctorsController.php

require_once __DIR__ . '/../db/Database.php';
require_once __DIR__ . '/../auth/Guard.php';
require_once __DIR__ . '/../helpers/helpers.php';

final class DoctorsController
{
  public function index(): void
  {
    Guard::requireRole(['admin', 'registrar', 'doctor']);

    $pdo = Database::pdo();
    $stmt = $pdo->query("
      SELECT d.*, s.name AS speciality
      FROM doctors d
      JOIN specialities s ON s.speciality_id = d.speciality_id
      ORDER BY d.doctor_id DESC
    ");
    $doctors = $stmt->fetchAll();

    $this->render('doctors/index.php', compact('doctors'));
  }

  public function create(): void
  {
    Guard::requireRole(['admin']);

    $pdo = Database::pdo();
    $specialities = $pdo->query("SELECT * FROM specialities ORDER BY name")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $d = $this->collect();
      $errors = $this->validate($d);
      if ($errors) {
        set_flash('danger', implode("<br>", $errors));
        $this->render('doctors/create.php', ['specialities' => $specialities, 'old' => $d]);
        return;
      }

      $stmt = $pdo->prepare("
        INSERT INTO doctors(speciality_id, full_name, phone, email, room, is_active)
        VALUES(?,?,?,?,?,?)
      ");

      try {
        $stmt->execute([$d['speciality_id'], $d['full_name'], $d['phone'], $d['email'], $d['room'], $d['is_active']]);
        set_flash('success', 'Лікаря додано.');
        redirect(base_url('public/index.php?r=doctors/index'));
      } catch (PDOException $e) {
        set_flash('danger', 'Помилка збереження: ' . e($e->getMessage()));
      }
    }

    $this->render('doctors/create.php', ['specialities' => $specialities, 'old' => []]);
  }

  public function edit(): void
  {
    Guard::requireRole(['admin']);

    $id = (int)($_GET['id'] ?? 0);
    $pdo = Database::pdo();

    $doctor = $pdo->prepare("SELECT * FROM doctors WHERE doctor_id=?");
    $doctor->execute([$id]);
    $doctor = $doctor->fetch();

    if (!$doctor) {
      set_flash('danger', 'Лікаря не знайдено.');
      redirect(base_url('public/index.php?r=doctors/index'));
    }

    $specialities = $pdo->query("SELECT * FROM specialities ORDER BY name")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $d = $this->collect();
      $errors = $this->validate($d);
      if ($errors) {
        set_flash('danger', implode("<br>", $errors));
        $this->render('doctors/edit.php', ['specialities' => $specialities, 'doctor' => $doctor, 'old' => $d]);
        return;
      }

      $upd = $pdo->prepare("
        UPDATE doctors
        SET speciality_id=?, full_name=?, phone=?, email=?, room=?, is_active=?
        WHERE doctor_id=?
      ");

      try {
        $upd->execute([$d['speciality_id'], $d['full_name'], $d['phone'], $d['email'], $d['room'], $d['is_active'], $id]);
        set_flash('success', 'Дані лікаря оновлено.');
        redirect(base_url('public/index.php?r=doctors/index'));
      } catch (PDOException $e) {
        set_flash('danger', 'Помилка оновлення: ' . e($e->getMessage()));
      }
    }

    $this->render('doctors/edit.php', ['specialities' => $specialities, 'doctor' => $doctor, 'old' => $doctor]);
  }

  public function delete(): void
  {
    Guard::requireRole(['admin']);

    $id = (int)($_POST['id'] ?? 0);
    $pdo = Database::pdo();

    try {
      $pdo->prepare("DELETE FROM doctors WHERE doctor_id=?")->execute([$id]);
      set_flash('success', 'Лікаря видалено.');
    } catch (PDOException $e) {
      set_flash('danger', 'Неможливо видалити (є пов’язані записи/користувачі).');
    }

    redirect(base_url('public/index.php?r=doctors/index'));
  }

  private function collect(): array
  {
    return [
      'speciality_id' => (int)($_POST['speciality_id'] ?? 0),
      'full_name' => trim($_POST['full_name'] ?? ''),
      'phone' => trim($_POST['phone'] ?? '') ?: null,
      'email' => trim($_POST['email'] ?? '') ?: null,
      'room' => trim($_POST['room'] ?? '') ?: null,
      'is_active' => (int)($_POST['is_active'] ?? 1),
    ];
  }

  private function validate(array $d): array
  {
    $errors = [];
    if ($d['speciality_id'] <= 0) $errors[] = 'Оберіть спеціальність.';
    if ($d['full_name'] === '') $errors[] = 'ПІБ обов’язкове.';
    if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Некоректний email.';
    return $errors;
  }

  private function render(string $view, array $data): void
  {
    extract($data);
    $viewFile = __DIR__ . '/../views/' . $view;
    require __DIR__ . '/../views/layout.php';
  }
}