CREATE DATABASE IF NOT EXISTS interntrack_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE interntrack_db;

CREATE TABLE accounts (
  account_id    INT NOT NULL AUTO_INCREMENT,
  email         VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('Student','Employer') NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (account_id),
  UNIQUE KEY uq_accounts_email (email)
) ENGINE=InnoDB;

CREATE TABLE students (
  account_id INT NOT NULL,
  first_name VARCHAR(50) NOT NULL,
  last_name  VARCHAR(50) NOT NULL,
  phone      VARCHAR(20) NULL,
  course     VARCHAR(10) NOT NULL,
  year_level ENUM('1st','2nd','3rd','4th','5th') NOT NULL,
  PRIMARY KEY (account_id),
  CONSTRAINT fk_students_account FOREIGN KEY (account_id)
    REFERENCES accounts(account_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE employers (
  account_id   INT NOT NULL,
  first_name   VARCHAR(50)  NOT NULL,
  last_name    VARCHAR(50)  NOT NULL,
  job_title    VARCHAR(80)  NULL,
  phone        VARCHAR(20)  NULL,
  company_name VARCHAR(100) NOT NULL,
  industry     VARCHAR(60)  NULL,
  location     VARCHAR(100) NULL,
  website      VARCHAR(150) NULL,
  is_verified  BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (account_id),
  CONSTRAINT fk_employers_account FOREIGN KEY (account_id)
    REFERENCES accounts(account_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE positions (
  position_id          INT NOT NULL AUTO_INCREMENT,
  employer_id          INT NOT NULL,
  position_title       VARCHAR(70) NOT NULL,
  position_type        ENUM('Voluntary Internship','Required Internship')
                       NOT NULL DEFAULT 'Required Internship',
  description          TEXT NULL,
  allowance            DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  work_setup           ENUM('On-site','Remote','Hybrid') NOT NULL DEFAULT 'On-site',
  application_deadline DATE NULL,
  is_open              BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (position_id),
  CONSTRAINT chk_allowance_nonneg CHECK (allowance >= 0),
  CONSTRAINT fk_positions_employer FOREIGN KEY (employer_id)
    REFERENCES employers(account_id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_positions_browse (is_open, application_deadline)
) ENGINE=InnoDB;

CREATE TABLE applications (
  application_id INT NOT NULL AUTO_INCREMENT,
  student_id     INT NOT NULL,
  position_id    INT NOT NULL,
  resume_path    VARCHAR(255) NOT NULL,
  date_applied   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  current_status ENUM('Applied','Interview/Exam','Accepted','Rejected','Withdrawn')
                 NOT NULL DEFAULT 'Applied',
  notes          TEXT NULL,
  PRIMARY KEY (application_id),
  CONSTRAINT uq_student_position UNIQUE (student_id, position_id),
  CONSTRAINT fk_applications_student FOREIGN KEY (student_id)
    REFERENCES students(account_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_applications_position FOREIGN KEY (position_id)
    REFERENCES positions(position_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
