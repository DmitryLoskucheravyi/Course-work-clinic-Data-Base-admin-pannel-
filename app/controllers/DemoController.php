<?php
// app/controllers/DemoController.php

require_once __DIR__ . '/../db/Database.php';
require_once __DIR__ . '/../auth/Guard.php';
require_once __DIR__ . '/../helpers/helpers.php';

final class DemoController
{
  public function index(): void
  {
    Guard::requireRole(['admin', 'registrar', 'doctor']);

    $pdo = Database::pdo();

    $result = null;
    $columns = [];
    $title = null;
    $error = null;

    $action = $_POST['action'] ?? null;

    try {
      if ($action === 'q1') {
        // Query 1: find patients by name fragment (demo)
        $title = 'Запит 1: Пошук пацієнтів (Ірина)';
        $stmt = $pdo->prepare("SELECT patient_id, full_name, phone, birth_date FROM patients WHERE full_name LIKE ?");
        $stmt->execute(['%Ірина%']);
        $result = $stmt->fetchAll();
      }

      if ($action === 'q2') {
        // Query 2: doctor schedule for a date (demo)
        $title = 'Запит 2: Розклад лікарів (VIEW v_doctor_schedule) на 2026-03-05';
        $stmt = $pdo->prepare("
          SELECT appointment_id, appt_date, appt_time, doctor_name, speciality, patient_name, status
          FROM v_doctor_schedule
          WHERE appt_date = ?
          ORDER BY appt_time
        ");
        $stmt->execute(['2026-03-05']);
        $result = $stmt->fetchAll();
      }

      if ($action === 'q3') {
        // Procedure no params
        $title = 'Процедура: sp_clinic_stats()';
        $stmt = $pdo->query("CALL sp_clinic_stats()");
        $result = $stmt->fetchAll();
        while ($pdo->nextRowset()) { /* flush additional sets */ }
      }

      if ($action === 'q4') {
        // Patient history view
        $title = 'VIEW: v_patient_history (patient_id = 1)';
        $stmt = $pdo->prepare("
          SELECT patient_name, appt_date, appt_time, doctor_name, speciality, medication, dosage, amount, payment_status
          FROM v_patient_history
          WHERE patient_id = ?
          ORDER BY appt_date DESC, appt_time DESC
        ");
        $stmt->execute([1]);
        $result = $stmt->fetchAll();
      }

      if (is_array($result) && count($result) > 0) {
        $columns = array_keys($result[0]);
      }
    } catch (PDOException $e) {
      $error = $e->getMessage();
    }

    $this->render('demo/index.php', compact('result', 'columns', 'title', 'error'));
  }

  private function render(string $view, array $data): void
  {
    extract($data);
    $viewFile = __DIR__ . '/../views/' . $view;
    require __DIR__ . '/../views/layout.php';
  }
}