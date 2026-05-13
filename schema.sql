-- HealthBridge database schema and sample records.

CREATE DATABASE IF NOT EXISTS healthbridge
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE healthbridge;

-- Rebuild tables safely.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS patient_notifications;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- User accounts.
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)                     NOT NULL,
    email      VARCHAR(150)                     NOT NULL UNIQUE,
    password   VARCHAR(255)                     NOT NULL,
    role       ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient',
    phone      VARCHAR(20)                      NULL,
    created_at DATETIME                         NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Public doctor profiles.
CREATE TABLE doctors (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(100) NOT NULL,
    specialty VARCHAR(100) NOT NULL,
    rating    DECIMAL(3,1) NOT NULL DEFAULT 4.5,
    exp       INT          NOT NULL DEFAULT 5,
    available TINYINT(1)   NOT NULL DEFAULT 1,
    emoji     VARCHAR(10)  NOT NULL DEFAULT 'DR'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appointment bookings.
CREATE TABLE appointments (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id    INT          NOT NULL,
    user_id      INT          NULL,
    patient_name VARCHAR(100) NOT NULL,
    department   VARCHAR(100) NOT NULL,
    doctor       VARCHAR(100) NOT NULL,
    date         DATE         NOT NULL,
    time         VARCHAR(20)  NOT NULL,
    notes        TEXT         NULL,
    status       ENUM('Pending','Confirmed','Cancelled') NOT NULL DEFAULT 'Pending',
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_appointments_doctor
      FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_appointments_user
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Doctor notifications.
CREATE TABLE notifications (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id      INT          NOT NULL,
    appointment_id INT          NOT NULL,
    title          VARCHAR(200) NOT NULL,
    message        TEXT         NOT NULL,
    is_read        TINYINT(1)   NOT NULL DEFAULT 0,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_doctor
      FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_appointment
      FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Patient notifications.
CREATE TABLE patient_notifications (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT          NOT NULL,
    appointment_id INT          NULL,
    title          VARCHAR(200) NOT NULL,
    message        TEXT         NOT NULL,
    is_read        TINYINT(1)   NOT NULL DEFAULT 0,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_patient_notifications_user
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_patient_notifications_appointment
      FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample records.

INSERT INTO users (name, email, password, role) VALUES
('Admin', 'admin@healthbridge.com',
 '$2y$12$fih1RK9ubiSX4PTRokU7/ObwovH/e8JJr3HGFlTyE20L/y.r66YBu', 'admin'),
('Ahmed Hassan', 'patient@healthbridge.com',
 '$2y$12$fih1RK9ubiSX4PTRokU7/ObwovH/e8JJr3HGFlTyE20L/y.r66YBu', 'patient');

-- Doctor accounts.
INSERT INTO users (name, email, password, role, phone) VALUES
('Dr. Ahmed Hassan',  'ahmed.hassan@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456789'),
('Dr. Sarah Johnson', 'sarah.johnson@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456780'),
('Dr. Mohamed Ali',   'mohamed.ali@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456781'),
('Dr. Fatima Nour',   'fatima.nour@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456782'),
('Dr. Karim Salah',   'karim.salah@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456783'),
('Dr. Layla Ibrahim', 'layla.ibrahim@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456784'),
('Dr. Omar Khaled',   'omar.khaled@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456785'),
('Dr. Nadia Rashid',  'nadia.rashid@healthbridge.com',
 '$2y$12$ic05MMhtVlT/1eRXcU.UZeroPCaxiGgOAr5vWP16JXBvZha.EEPaq', 'doctor', '+20123456786');

INSERT INTO doctors (name, specialty, rating, exp, available, emoji) VALUES
('Dr. Ahmed Hassan',  'Cardiology',    4.9, 12, 1, 'DR'),
('Dr. Sarah Johnson', 'Dermatology',   4.8,  8, 1, 'DR'),
('Dr. Mohamed Ali',   'Neurology',     4.7, 15, 0, 'DR'),
('Dr. Fatima Nour',   'Pediatrics',    4.9, 10, 1, 'DR'),
('Dr. Karim Salah',   'Orthopedics',   4.6,  9, 1, 'DR'),
('Dr. Layla Ibrahim', 'Dentistry',     4.8,  6, 1, 'DR'),
('Dr. Omar Khaled',   'Ophthalmology', 4.7, 11, 0, 'DR'),
('Dr. Nadia Rashid',  'Gynecology',    4.9, 14, 1, 'DR');

INSERT INTO appointments
    (doctor_id, user_id, patient_name, department, doctor, date, time, status)
VALUES
    (3, 2, 'Ahmed Hassan', 'Cardiology',  'Dr. Ahmed Hassan',  '2026-06-15', '10:00 AM', 'Confirmed'),
    (4, 2, 'Ahmed Hassan', 'Dermatology', 'Dr. Sarah Johnson', '2026-07-01', '02:00 PM', 'Pending');

INSERT INTO notifications (doctor_id, appointment_id, title, message, is_read) VALUES
(4, 2, 'New Booking Request', 'Ahmed Hassan booked an appointment on 2026-07-01 at 02:00 PM.', 0);
