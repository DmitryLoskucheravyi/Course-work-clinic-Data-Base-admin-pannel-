-- =========================================================
-- clinic_full.sql
-- Course DB: Polyclinic / Clinic
-- DBMS: MySQL 8+
-- =========================================================

DROP DATABASE IF EXISTS clinic_db;
CREATE DATABASE clinic_db
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_0900_ai_ci;

USE clinic_db;

-- ----------------------------
-- Safety SQL mode (optional)
-- ----------------------------
SET sql_safe_updates = 0;

-- =========================================================
-- 1) TABLES (Normalized)
-- =========================================================

-- ---------- Specialities (directory) ----------
CREATE TABLE specialities (
  speciality_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  UNIQUE KEY uq_specialities_name (name)
) ENGINE=InnoDB;

-- ---------- Doctors ----------
CREATE TABLE doctors (
  doctor_id INT AUTO_INCREMENT PRIMARY KEY,
  speciality_id INT NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  room VARCHAR(20) NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_doctors_speciality
    FOREIGN KEY (speciality_id) REFERENCES specialities(speciality_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  UNIQUE KEY uq_doctors_email (email),
  KEY idx_doctors_speciality (speciality_id),
  KEY idx_doctors_name (full_name)
) ENGINE=InnoDB;

-- ---------- Patients ----------
CREATE TABLE patients (
  patient_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  birth_date DATE NOT NULL,
  sex ENUM('M','F') NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NULL,
  address VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_patients_phone (phone),
  UNIQUE KEY uq_patients_email (email),
  KEY idx_patients_name (full_name),
  KEY idx_patients_birth (birth_date)
) ENGINE=InnoDB;

-- ---------- Users (for web app auth) ----------
-- Roles in application: admin / registrar / doctor
-- doctor_id is optional for doctor-role users.
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NULL,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','registrar','doctor') NOT NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role (role),
  CONSTRAINT fk_users_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Appointments ----------
-- Типовий кейс: запис до лікаря на дату+час, із статусом
-- Унікальний індекс на (doctor_id, appt_date, appt_time) блокує дублювання часу
CREATE TABLE appointments (
  appointment_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  doctor_id INT NOT NULL,
  appt_date DATE NOT NULL,
  appt_time TIME NOT NULL,
  duration_minutes INT NOT NULL DEFAULT 30,
  status ENUM('scheduled','completed','cancelled','no_show') NOT NULL DEFAULT 'scheduled',
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_appt_patient
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_appt_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_duration_pos CHECK (duration_minutes BETWEEN 10 AND 240),
  UNIQUE KEY uq_doctor_slot (doctor_id, appt_date, appt_time),
  KEY idx_appt_patient_date (patient_id, appt_date),
  KEY idx_appt_doctor_date (doctor_id, appt_date),
  KEY idx_appt_date (appt_date)
) ENGINE=InnoDB;

-- ---------- Prescriptions ----------
CREATE TABLE prescriptions (
  prescription_id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL,
  doctor_id INT NOT NULL,
  patient_id INT NOT NULL,
  medication VARCHAR(150) NOT NULL,
  dosage VARCHAR(100) NOT NULL,
  instructions VARCHAR(255) NULL,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_presc_appt
    FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_presc_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_presc_patient
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  KEY idx_presc_patient (patient_id),
  KEY idx_presc_doctor (doctor_id),
  KEY idx_presc_issued (issued_at)
) ENGINE=InnoDB;

-- ---------- Payments (optional but required by task) ----------
CREATE TABLE payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'UAH',
  method ENUM('cash','card','transfer') NOT NULL DEFAULT 'card',
  status ENUM('pending','paid','refunded') NOT NULL DEFAULT 'paid',
  paid_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pay_appt
    FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT chk_amount_pos CHECK (amount >= 0),
  KEY idx_pay_appt (appointment_id),
  KEY idx_pay_paidat (paid_at)
) ENGINE=InnoDB;

-- ---------- Many-to-many example (if needed): Doctor <-> Services ----------
-- Для демонстрації M:N (як у вимозі "там де потрібно").
-- У поліклініці часто є послуги/процедури, які можуть виконувати різні лікарі.
CREATE TABLE services (
  service_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  base_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_services_name (name),
  CONSTRAINT chk_service_price CHECK (base_price >= 0)
) ENGINE=InnoDB;

CREATE TABLE doctor_services (
  doctor_id INT NOT NULL,
  service_id INT NOT NULL,
  PRIMARY KEY (doctor_id, service_id),
  CONSTRAINT fk_ds_doctor
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_ds_service
    FOREIGN KEY (service_id) REFERENCES services(service_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- Audit log ----------
CREATE TABLE audit_log (
  audit_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  event_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actor_user VARCHAR(100) NULL,         -- MySQL user(), for DB-level actions
  table_name VARCHAR(64) NOT NULL,
  action ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  row_pk VARCHAR(128) NOT NULL,
  old_data JSON NULL,
  new_data JSON NULL
) ENGINE=InnoDB;

-- =========================================================
-- 2) TEST DATA (>= 3 in key tables)
-- =========================================================

INSERT INTO specialities (name, description) VALUES
('Терапевт', 'Первинна медична допомога'),
('Кардіолог', 'Діагностика та лікування серцево-судинних захворювань'),
('Дерматолог', 'Шкірні захворювання');

INSERT INTO doctors (speciality_id, full_name, phone, email, room, is_active) VALUES
(1, 'Іваненко Олена Сергіївна', '+380671111111', 'ivanenko@clinic.local', '101', 1),
(2, 'Петренко Андрій Олегович', '+380672222222', 'petrenko@clinic.local', '203', 1),
(3, 'Коваль Марія Вікторівна', '+380673333333', 'koval@clinic.local', '305', 1);

INSERT INTO patients (full_name, birth_date, sex, phone, email, address) VALUES
('Шевченко Ірина Миколаївна', '1997-04-12', 'F', '+380931111111', 'shevchenko@gmail.com', 'Житомир, вул. Київська 10'),
('Бондаренко Максим Ігорович', '1990-09-30', 'M', '+380932222222', 'bondarenko@gmail.com', 'Житомир, вул. Перемоги 5'),
('Сидоренко Оксана Петрівна', '1985-02-18', 'F', '+380933333333', 'sydorenko@gmail.com', 'Житомир, вул. Велика Бердичівська 20');

-- services + M:N mapping
INSERT INTO services (name, base_price) VALUES
('Консультація', 300.00),
('ЕКГ', 250.00),
('Дерматоскопія', 400.00);

INSERT INTO doctor_services (doctor_id, service_id) VALUES
(1, 1),
(2, 1),
(2, 2),
(3, 1),
(3, 3);

-- Users for web app (passwords are set later via UPDATE with real hashes in app seed section).
-- For SQL-only demo we can insert placeholder and replace after.
INSERT INTO users (doctor_id, username, password_hash, role, is_active) VALUES
(NULL, 'admin',    '$2y$10$REPLACE_IN_APP_SEED_ADMIN', 'admin', 1),
(NULL, 'registrar','$2y$10$REPLACE_IN_APP_SEED_REG',   'registrar', 1),
(2,    'doctor',   '$2y$10$REPLACE_IN_APP_SEED_DOC',   'doctor', 1);

-- Appointments (>=3)
INSERT INTO appointments (patient_id, doctor_id, appt_date, appt_time, duration_minutes, status, note) VALUES
(1, 1, '2026-03-05', '10:00:00', 30, 'scheduled', 'Первинний огляд'),
(2, 2, '2026-03-05', '11:00:00', 30, 'scheduled', 'Скарги на біль у грудях'),
(3, 3, '2026-03-06', '09:30:00', 30, 'scheduled', 'Висип на шкірі');

-- Prescriptions (>=3)
INSERT INTO prescriptions (appointment_id, doctor_id, patient_id, medication, dosage, instructions) VALUES
(1, 1, 1, 'Парацетамол', '500mg', 'По 1 таб 2 рази на день після їжі'),
(2, 2, 2, 'Аспірин', '75mg', 'По 1 таб 1 раз на день'),
(3, 3, 3, 'Крем з пантенолом', 'наносити', '2 рази на день на уражену ділянку');

-- Payments (>=3)
INSERT INTO payments (appointment_id, amount, currency, method, status, paid_at) VALUES
(1, 300.00, 'UAH', 'card', 'paid', '2026-03-05 10:05:00'),
(2, 550.00, 'UAH', 'transfer', 'paid', '2026-03-05 11:10:00'),
(3, 300.00, 'UAH', 'cash', 'paid', '2026-03-06 09:35:00');

-- =========================================================
-- 3) VIEWS (>=2)
-- =========================================================

-- View 1: Doctor schedule with patient names
CREATE OR REPLACE VIEW v_doctor_schedule AS
SELECT
  a.appointment_id,
  a.appt_date,
  a.appt_time,
  a.duration_minutes,
  a.status,
  d.doctor_id,
  d.full_name AS doctor_name,
  s.name AS speciality,
  p.patient_id,
  p.full_name AS patient_name
FROM appointments a
JOIN doctors d ON d.doctor_id = a.doctor_id
JOIN specialities s ON s.speciality_id = d.speciality_id
JOIN patients p ON p.patient_id = a.patient_id;

-- View 2: Patient history (appointments + prescriptions + payments)
CREATE OR REPLACE VIEW v_patient_history AS
SELECT
  p.patient_id,
  p.full_name AS patient_name,
  a.appointment_id,
  a.appt_date,
  a.appt_time,
  a.status,
  d.full_name AS doctor_name,
  sp.name AS speciality,
  pr.prescription_id,
  pr.medication,
  pr.dosage,
  pr.instructions,
  pay.payment_id,
  pay.amount,
  pay.status AS payment_status,
  pay.paid_at
FROM patients p
LEFT JOIN appointments a ON a.patient_id = p.patient_id
LEFT JOIN doctors d ON d.doctor_id = a.doctor_id
LEFT JOIN specialities sp ON sp.speciality_id = d.speciality_id
LEFT JOIN prescriptions pr ON pr.appointment_id = a.appointment_id
LEFT JOIN payments pay ON pay.appointment_id = a.appointment_id;

-- =========================================================
-- 4) STORED PROCEDURES (>=2)
-- =========================================================
DELIMITER $$

-- Procedure 1 (no params): Simple clinic statistics
CREATE OR REPLACE PROCEDURE sp_clinic_stats()
BEGIN
  SELECT
    (SELECT COUNT(*) FROM patients) AS patients_total,
    (SELECT COUNT(*) FROM doctors) AS doctors_total,
    (SELECT COUNT(*) FROM appointments) AS appointments_total,
    (SELECT COUNT(*) FROM appointments WHERE status='scheduled') AS scheduled_total,
    (SELECT COUNT(*) FROM prescriptions) AS prescriptions_total,
    (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid') AS revenue_paid_total;
END$$

-- Procedure 2 (IN/OUT): create appointment and return new ID
-- Note: collision safety is handled by UNIQUE + trigger with SIGNAL message.
CREATE OR REPLACE PROCEDURE sp_create_appointment(
  IN in_patient_id INT,
  IN in_doctor_id INT,
  IN in_date DATE,
  IN in_time TIME,
  IN in_duration INT,
  IN in_note VARCHAR(255),
  OUT out_appointment_id INT
)
BEGIN
  INSERT INTO appointments(patient_id, doctor_id, appt_date, appt_time, duration_minutes, status, note)
  VALUES(in_patient_id, in_doctor_id, in_date, in_time, COALESCE(in_duration, 30), 'scheduled', in_note);

  SET out_appointment_id = LAST_INSERT_ID();
END$$

DELIMITER ;

-- =========================================================
-- 5) TRIGGERS (>=2)
-- =========================================================
DELIMITER $$

-- Trigger 1: Prevent double booking with user-friendly error (in addition to UNIQUE)
CREATE TRIGGER trg_appointments_no_double_booking
BEFORE INSERT ON appointments
FOR EACH ROW
BEGIN
  IF EXISTS (
    SELECT 1
    FROM appointments a
    WHERE a.doctor_id = NEW.doctor_id
      AND a.appt_date = NEW.appt_date
      AND a.appt_time = NEW.appt_time
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Неможливо створити запис: лікар уже зайнятий на цей час.';
  END IF;

  -- Minimal validation alternative if CHECK isn’t enforced
  IF NEW.duration_minutes < 10 OR NEW.duration_minutes > 240 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Некоректна тривалість прийому (10..240 хв).';
  END IF;
END$$

-- Trigger 2: Audit log for UPDATE on appointments
CREATE TRIGGER trg_audit_appointments_update
AFTER UPDATE ON appointments
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(actor_user, table_name, action, row_pk, old_data, new_data)
  VALUES(
    USER(),
    'appointments',
    'UPDATE',
    CAST(NEW.appointment_id AS CHAR),
    JSON_OBJECT(
      'patient_id', OLD.patient_id,
      'doctor_id', OLD.doctor_id,
      'appt_date', OLD.appt_date,
      'appt_time', OLD.appt_time,
      'duration_minutes', OLD.duration_minutes,
      'status', OLD.status,
      'note', OLD.note
    ),
    JSON_OBJECT(
      'patient_id', NEW.patient_id,
      'doctor_id', NEW.doctor_id,
      'appt_date', NEW.appt_date,
      'appt_time', NEW.appt_time,
      'duration_minutes', NEW.duration_minutes,
      'status', NEW.status,
      'note', NEW.note
    )
  );
END$$

DELIMITER ;

-- (Optional) If you also want DELETE auditing:
-- CREATE TRIGGER trg_audit_appointments_delete AFTER DELETE ON appointments ...

-- =========================================================
-- 6) ROLES / USERS / PRIVILEGES (MySQL level)
-- =========================================================
-- NOTE:
-- This is DB-level security demonstration for the course.
-- Web app itself uses table `users` and PHP sessions (separate from MySQL accounts).
-- Run as MySQL user with privileges to CREATE USER / GRANT.

-- Create roles
CREATE ROLE IF NOT EXISTS clinic_admin;
CREATE ROLE IF NOT EXISTS clinic_registrar;
CREATE ROLE IF NOT EXISTS clinic_doctor;

-- Admin: full privileges on schema
GRANT ALL PRIVILEGES ON clinic_db.* TO clinic_admin;

-- Registrar: can read/write patients & appointments, but no DROP/ALTER
-- MySQL doesn’t have "no delete on specific tables" in one GRANT, so we grant granular privileges:
GRANT SELECT, INSERT, UPDATE ON clinic_db.patients TO clinic_registrar;
GRANT SELECT, INSERT, UPDATE ON clinic_db.appointments TO clinic_registrar;
GRANT SELECT ON clinic_db.doctors TO clinic_registrar;
GRANT SELECT ON clinic_db.specialities TO clinic_registrar;
GRANT SELECT ON clinic_db.v_doctor_schedule TO clinic_registrar;
GRANT EXECUTE ON PROCEDURE clinic_db.sp_create_appointment TO clinic_registrar;
GRANT EXECUTE ON PROCEDURE clinic_db.sp_clinic_stats TO clinic_registrar;

-- Doctor: can view schedule/history, and insert prescriptions.
-- DB-level cannot easily limit "only own doctor_id" without extra security layer.
GRANT SELECT ON clinic_db.v_doctor_schedule TO clinic_doctor;
GRANT SELECT ON clinic_db.v_patient_history TO clinic_doctor;
GRANT SELECT ON clinic_db.appointments TO clinic_doctor;
GRANT INSERT, SELECT ON clinic_db.prescriptions TO clinic_doctor;

-- Create sample MySQL users and assign roles
DROP USER IF EXISTS 'clinic_admin_user'@'localhost';
DROP USER IF EXISTS 'clinic_registrar_user'@'localhost';
DROP USER IF EXISTS 'clinic_doctor_user'@'localhost';

CREATE USER 'clinic_admin_user'@'localhost' IDENTIFIED BY 'Admin!12345';
CREATE USER 'clinic_registrar_user'@'localhost' IDENTIFIED BY 'Registrar!12345';
CREATE USER 'clinic_doctor_user'@'localhost' IDENTIFIED BY 'Doctor!12345';

GRANT clinic_admin TO 'clinic_admin_user'@'localhost';
GRANT clinic_registrar TO 'clinic_registrar_user'@'localhost';
GRANT clinic_doctor TO 'clinic_doctor_user'@'localhost';

SET DEFAULT ROLE clinic_admin FOR 'clinic_admin_user'@'localhost';
SET DEFAULT ROLE clinic_registrar FOR 'clinic_registrar_user'@'localhost';
SET DEFAULT ROLE clinic_doctor FOR 'clinic_doctor_user'@'localhost';

FLUSH PRIVILEGES;

-- =========================================================
-- END
-- =========================================================