<?php
// app/controllers/AppointmentsController.php

require_once __DIR__ . '/../db/Database.php';
require_once __DIR__ . '/../auth/Guard.php';
require_once __DIR__ . '/../auth/Auth.php';
require_once __DIR__ . '/../helpers/helpers.php';

final class AppointmentsController
{
  public function index(): void
  {
    Guard::requireRole(['admin', 'registrar', 'doctor']);

    $pdo = Database::pdo();
    $user = Auth::user();

    $date = trim($_GET['date'] ?? '');
    $doctorId = (int)($_GET['doctor_id'] ?? 0);

    // Doctors see only their appointments
    if ($user['role'] === 'doctor') {
      $doctorId = (int)($user['doctor_id'] ?? 0);
    }

    $doctors = $pdo->query("SELECT doctor_id, full_name FROM doctors WHERE is_active=1 ORDER BY full_name")->fetchAll();

    $sql = "
      SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name
      FROM appointments a
      JOIN patients p ON p.patient_id = a.patient_id
      JOIN doctors d ON d.doctor_id = a.doctor_id
      WHERE 1=1
    ";
    $params = [];

    if ($date !== '') {
      $sql .= " AND a.appt_date = ? ";
      $params[] = $date;
    }
    if ($doctorId > 0) {
      $sql .= " AND a.doctor_id = ? ";
      $params[] = $doctorId;
    }

    $sql .= " ORDER BY a.appt_date DESC, a.appt_time DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll();

    $this->render('appointments/index.php', compact('appointments', 'doctors', 'date', 'doctorId', 'user'));
  }

  public function create(): void
  {
    Guard::requireRole(['admin', 'registrar']);

    $pdo = Database::pdo();
    $patients = $pdo->query("SELECT patient_id, full_name, phone FROM patients ORDER BY full_name")->fetchAll();
    $doctors = $pdo->query("SELECT doctor_id, full_name FROM doctors WHERE is_active=1 ORDER BY full_name")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $d = $this->collect();
      $errors = $this->validate($d);
      if ($errors) {
        set_flash('danger', implode("<br>", $errors));
        $this->render('appointments/create.php', ['patients' => $patients, 'doctors' => $doctors, 'old' => $d]);
        return;
      }

      // Use procedure with OUT param
      try {
        $pdo->beginTransaction();

        $pdo->exec("SET @new_id = 0");
        $stmt = $pdo->prepare("CALL sp_create_appointment(?,?,?,?,?,?, @new_id)");
        $stmt->execute([
          $d['patient_id'],
          $d['doctor_id'],
          $d['appt_date'],
          $d['appt_time'] . ':00',
          $d['duration_minutes'],
          $d['note']
        ]);

        $newId = $pdo->query("SELECT @new_id AS id")->fetch()['id'] ?? null;

        $pdo->commit();

        set_flash('success', 'Запис створено. ID: ' . (int)$newId);
        redirect(base_url('public/index.php?r=appointments/index'));
      } catch (PDOException $e) {
        $pdo->rollBack();
        // Will include trigger SIGNAL message if slot is taken
        set_flash('danger', 'Помилка створення: ' . e($e->getMessage()));
      }
    }

    $this->render('appointments/create.php', ['patients' => $patients, 'doctors' => $doctors, 'old' => []]);
  }

  public function edit(): void
  {
    Guard::requireRole(['admin', 'registrar']);

    $id = (int)($_GET['id'] ?? 0);
    $pdo = Database::pdo();

    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE appointment_id=?");
    $stmt->execute([$id]);
    $appt = $stmt->fetch();

    if (!$appt) {
      set_flash('danger', 'Запис не знайдено.');
      redirect(base_url('public/index.php?r=appointments/index'));
    }

    $patients = $pdo->query("SELECT patient_id, full_name, phone FROM patients ORDER BY full_name")->fetchAll();
    $doctors = $pdo->query("SELECT doctor_id, full_name FROM doctors WHERE is_active=1 ORDER BY full_name")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $d = $this->collect();
      $errors = $this->validate($d, true);
      if ($errors) {
        set_flash('danger', implode("<br>", $errors));
        $this->render('appointments/edit.php', ['patients' => $patients, 'doctors' => $doctors, 'appt' => $appt, 'old' => $d]);
        return;
      }

      try {
        $upd = $pdo->prepare("
          UPDATE appointments
          SET patient_id=?, doctor_id=?, appt_date=?, appt_time=?, duration_minutes=?, status=?, note=?
          WHERE appointment_id=?
        ");
        $upd->execute([
          $d['patient_id'],
          $d['doctor_id'],
          $d['appt_date'],
          $d['appt_time'] . ':00',
          $d['duration_minutes'],
          $d['status'],
          $d['note'],
          $id
        ]);
        set_flash('success', 'Запис оновлено.');
        redirect(base_url('public/index.php?r=appointments/index'));
      } catch (PDOException $e) {
        set_flash('danger', 'Помилка оновлення: ' . e($e->getMessage()));
      }
    }

    // Prepare old values for form (HH:MM)
    $appt['appt_time'] = substr((string)$appt['appt_time'], 0, 5);
    $this->render('appointments/edit.php', ['patients' => $patients, 'doctors' => $doctors, 'appt' => $appt, 'old' => $appt]);
  }

  public function delete(): void
  {
    Guard::requireRole(['admin']);

    $id = (int)($_POST['id'] ?? 0);
    $pdo = Database::pdo();

    try {
      $pdo->prepare("DELETE FROM appointments WHERE appointment_id=?")->execute([$id]);
      set_flash('success', 'Запис видалено.');
    } catch (PDOException $e) {
      set_flash('danger', 'Неможливо видалити: ' . e($e->getMessage()));
    }

    redirect(base_url('public/index.php?r=appointments/index'));
  }

  private function collect(): array
  {
    return [
      'patient_id' => (int)($_POST['patient_id'] ?? 0),
      'doctor_id' => (int)($_POST['doctor_id'] ?? 0),
      'appt_date' => trim($_POST['appt_date'] ?? ''),
      'appt_time' => trim($_POST['appt_time'] ?? ''),
      'duration_minutes' => (int)($_POST['duration_minutes'] ?? 30),
      'status' => trim($_POST['status'] ?? 'scheduled'),
      'note' => trim($_POST['note'] ?? '') ?: null,
    ];
  }

  private function validate(array $d, bool $isEdit = false): array
  {
    $errors = [];
    if ($d['patient_id'] <= 0) $errors[] = 'Оберіть пацієнта.';
    if ($d['doctor_id'] <= 0) $errors[] = 'Оберіть лікаря.';
    if (!validate_date($d['appt_date'])) $errors[] = 'Некоректна дата (YYYY-MM-DD).';
    if (!validate_time($d['appt_time'])) $errors[] = 'Некоректний час (HH:MM).';
    if ($d['duration_minutes'] < 10 || $d['duration_minutes'] > 240) $errors[] = 'Тривалість 10..240 хв.';
    if ($isEdit) {
      $allowed = ['scheduled','completed','cancelled','no_show'];
      if (!in_array($d['status'], $allowed, true)) $errors[] = 'Некоректний статус.';
    }
    return $errors;
  }

  private function render(string $view, array $data): void
  {
    extract($data);
    $viewFile = __DIR__ . '/../views/' . $view;
    require __DIR__ . '/../views/layout.php';
  }
}