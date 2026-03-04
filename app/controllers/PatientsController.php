<?php
// app/controllers/PatientsController.php

require_once __DIR__ . '/../db/Database.php';
require_once __DIR__ . '/../auth/Guard.php';
require_once __DIR__ . '/../helpers/helpers.php';

final class PatientsController
{
  public function index(): void
  {
    Guard::requireRole(['admin', 'registrar', 'doctor']);

    $pdo = Database::pdo();
    $q = trim($_GET['q'] ?? '');

    if ($q !== '') {
      $stmt = $pdo->prepare("SELECT * FROM patients WHERE full_name LIKE ? OR phone LIKE ? ORDER BY patient_id DESC");
      $like = "%{$q}%";
      $stmt->execute([$like, $like]);
    } else {
      $stmt = $pdo->query("SELECT * FROM patients ORDER BY patient_id DESC");
    }

    $patients = $stmt->fetchAll();

    $this->render('patients/index.php', compact('patients', 'q'));
  }

  public function create(): void
  {
    Guard::requireRole(['admin', 'registrar']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $data = $this->collectPatientPost();

      $errors = $this->validate($data);
      if ($errors) {
        set_flash('danger', implode("<br>", $errors));
        $this->render('patients/create.php', ['old' => $data]);
        return;
      }

      $pdo = Database::pdo();
      $stmt = $pdo->prepare("
        INSERT INTO patients(full_name, birth_date, sex, phone, email, address)
        VALUES(?,?,?,?,?,?)
      ");
      try {
        $stmt->execute([
          $data['full_name'], $data['birth_date'], $data['sex'], $data['phone'], $data['email'], $data['address']
        ]);
        set_flash('success', 'Пацієнта додано.');
        redirect(base_url('public/index.php?r=patients/index'));
      } catch (PDOException $e) {
        set_flash('danger', 'Помилка збереження: ' . e($e->getMessage()));
      }
    }

    $this->render('patients/create.php', ['old' => []]);
  }

  public function edit(): void
  {
    Guard::requireRole(['admin', 'registrar']);

    $id = (int)($_GET['id'] ?? 0);
    $pdo = Database::pdo();

    $stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id = ?");
    $stmt->execute([$id]);
    $patient = $stmt->fetch();

    if (!$patient) {
      set_flash('danger', 'Пацієнта не знайдено.');
      redirect(base_url('public/index.php?r=patients/index'));
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $data = $this->collectPatientPost();

      $errors = $this->validate($data);
      if ($errors) {
        set_flash('danger', implode("<br>", $errors));
        $this->render('patients/edit.php', ['patient' => $patient, 'old' => $data]);
        return;
      }

      $upd = $pdo->prepare("
        UPDATE patients
        SET full_name=?, birth_date=?, sex=?, phone=?, email=?, address=?
        WHERE patient_id=?
      ");

      try {
        $upd->execute([
          $data['full_name'], $data['birth_date'], $data['sex'], $data['phone'], $data['email'], $data['address'], $id
        ]);
        set_flash('success', 'Дані пацієнта оновлено.');
        redirect(base_url('public/index.php?r=patients/index'));
      } catch (PDOException $e) {
        set_flash('danger', 'Помилка оновлення: ' . e($e->getMessage()));
      }
    }

    $this->render('patients/edit.php', ['patient' => $patient, 'old' => $patient]);
  }

  public function delete(): void
  {
    Guard::requireRole(['admin']);

    $id = (int)($_POST['id'] ?? 0);
    $pdo = Database::pdo();

    try {
      $pdo->prepare("DELETE FROM patients WHERE patient_id=?")->execute([$id]);
      set_flash('success', 'Пацієнта видалено.');
    } catch (PDOException $e) {
      // Likely restricted due to FK from appointments
      set_flash('danger', 'Неможливо видалити (є пов’язані записи).');
    }

    redirect(base_url('public/index.php?r=patients/index'));
  }

  private function collectPatientPost(): array
  {
    return [
      'full_name' => trim($_POST['full_name'] ?? ''),
      'birth_date' => trim($_POST['birth_date'] ?? ''),
      'sex' => trim($_POST['sex'] ?? ''),
      'phone' => trim($_POST['phone'] ?? ''),
      'email' => trim($_POST['email'] ?? '') ?: null,
      'address' => trim($_POST['address'] ?? '') ?: null,
    ];
  }

  private function validate(array $d): array
  {
    $errors = [];
    if ($d['full_name'] === '') $errors[] = 'ПІБ обов’язкове.';
    if (!validate_date($d['birth_date'])) $errors[] = 'Некоректна дата народження (YYYY-MM-DD).';
    if (!in_array($d['sex'], ['M','F'], true)) $errors[] = 'Стать має бути M або F.';
    if (!validate_phone($d['phone'])) $errors[] = 'Некоректний телефон.';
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