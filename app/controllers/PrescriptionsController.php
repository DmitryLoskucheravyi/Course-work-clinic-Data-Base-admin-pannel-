<?php
// app/controllers/PrescriptionsController.php

require_once __DIR__ . '/../db/Database.php';
require_once __DIR__ . '/../auth/Guard.php';
require_once __DIR__ . '/../auth/Auth.php';
require_once __DIR__ . '/../helpers/helpers.php';

final class PrescriptionsController
{
  public function index(): void
  {
    Guard::requireRole(['admin', 'registrar', 'doctor']);

    $pdo = Database::pdo();
    $user = Auth::user();

    $sql = "
      SELECT pr.*, p.full_name AS patient_name, d.full_name AS doctor_name, a.appt_date, a.appt_time
      FROM prescriptions pr
      JOIN patients p ON p.patient_id = pr.patient_id
      JOIN doctors d ON d.doctor_id = pr.doctor_id
      JOIN appointments a ON a.appointment_id = pr.appointment_id
      WHERE 1=1
    ";
    $params = [];

    if ($user['role'] === 'doctor') {
      $sql .= " AND pr.doctor_id = ? ";
      $params[] = (int)$user['doctor_id'];
    }

    $sql .= " ORDER BY pr.issued_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $prescriptions = $stmt->fetchAll();

    $this->render('prescriptions/index.php', compact('prescriptions', 'user'));
  }

  public function create(): void
  {
    Guard::requireRole(['admin', 'doctor']);

    $pdo = Database::pdo();
    $user = Auth::user();

    // Doctor can only create for own appointments (simple enforcement)
    if ($user['role'] === 'doctor') {
      $stmt = $pdo->prepare("
        SELECT a.appointment_id, a.appt_date, a.appt_time, p.full_name AS patient_name
        FROM appointments a
        JOIN patients p ON p.patient_id = a.patient_id
        WHERE a.doctor_id = ?
        ORDER BY a.appt_date DESC, a.appt_time DESC
      ");
      $stmt->execute([(int)$user['doctor_id']]);
      $appointments = $stmt->fetchAll();
      $doctors = []; // not needed
    } else {
      $appointments = $pdo->query("
        SELECT a.appointment_id, a.appt_date, a.appt_time,
               p.full_name AS patient_name, d.full_name AS doctor_name
        FROM appointments a
        JOIN patients p ON p.patient_id = a.patient_id
        JOIN doctors d ON d.doctor_id = a.doctor_id
        ORDER BY a.appt_date DESC, a.appt_time DESC
      ")->fetchAll();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $appointmentId = (int)($_POST['appointment_id'] ?? 0);
      $medication = trim($_POST['medication'] ?? '');
      $dosage = trim($_POST['dosage'] ?? '');
      $instructions = trim($_POST['instructions'] ?? '') ?: null;

      $errors = [];
      if ($appointmentId <= 0) $errors[] = 'Оберіть прийом.';
      if ($medication === '') $errors[] = 'Ліки обов’язкові.';
      if ($dosage === '') $errors[] = 'Дозування обов’язкове.';

      if ($errors) {
        set_flash('danger', implode("<br>", $errors));
        $this->render('prescriptions/create.php', compact('appointments', 'user'));
        return;
      }

      // Resolve doctor_id + patient_id from appointment, and enforce ownership for doctor
      $stmt = $pdo->prepare("SELECT appointment_id, doctor_id, patient_id FROM appointments WHERE appointment_id=?");
      $stmt->execute([$appointmentId]);
      $appt = $stmt->fetch();

      if (!$appt) {
        set_flash('danger', 'Прийом не знайдено.');
        $this->render('prescriptions/create.php', compact('appointments', 'user'));
        return;
      }

      if ($user['role'] === 'doctor' && (int)$appt['doctor_id'] !== (int)$user['doctor_id']) {
        http_response_code(403);
        echo "403 Forbidden";
        exit;
      }

      $ins = $pdo->prepare("
        INSERT INTO prescriptions(appointment_id, doctor_id, patient_id, medication, dosage, instructions)
        VALUES(?,?,?,?,?,?)
      ");

      try {
        $ins->execute([$appt['appointment_id'], $appt['doctor_id'], $appt['patient_id'], $medication, $dosage, $instructions]);
        set_flash('success', 'Призначення додано.');
        redirect(base_url('public/index.php?r=prescriptions/index'));
      } catch (PDOException $e) {
        set_flash('danger', 'Помилка збереження: ' . e($e->getMessage()));
      }
    }

    $this->render('prescriptions/create.php', compact('appointments', 'user'));
  }

  private function render(string $view, array $data): void
  {
    extract($data);
    $viewFile = __DIR__ . '/../views/' . $view;
    require __DIR__ . '/../views/layout.php';
  }
}