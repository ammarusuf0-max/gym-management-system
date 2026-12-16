-- Web-Based Gym Management System, release 1.0
-- MySQL / MariaDB schema. Run once on an empty database (for example gym_db).
-- Table and column names follow the SDD (lowercase snake_case).

CREATE TABLE IF NOT EXISTS admin (
    admin_id   INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL            -- bcrypt hash from password_hash()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS membership_plans (
    plan_id    INT AUTO_INCREMENT PRIMARY KEY,
    plan_name  VARCHAR(50)   NOT NULL UNIQUE,
    duration   VARCHAR(20)   NOT NULL,          -- Monthly, Quarterly or Yearly
    fee_amount DECIMAL(10,2) NOT NULL,
    CONSTRAINT chk_plan_fee CHECK (fee_amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS members (
    member_id    INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL,
    phone        VARCHAR(20)  NOT NULL,
    address      VARCHAR(255) NULL,
    plan_id      INT          NOT NULL,
    joining_date DATE         NOT NULL,
    status       VARCHAR(20)  NOT NULL DEFAULT 'Active',   -- Active or Inactive
    CONSTRAINT fk_member_plan FOREIGN KEY (plan_id)
        REFERENCES membership_plans (plan_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id     INT  NOT NULL,
    `date`        DATE NOT NULL,
    CONSTRAINT uq_member_day UNIQUE (member_id, `date`),     -- one check-in per member per day
    CONSTRAINT fk_attendance_member FOREIGN KEY (member_id)
        REFERENCES members (member_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
    payment_id   INT AUTO_INCREMENT PRIMARY KEY,
    member_id    INT           NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    payment_date DATE          NOT NULL,
    CONSTRAINT chk_payment_amount CHECK (amount > 0),
    CONSTRAINT fk_payment_member FOREIGN KEY (member_id)
        REFERENCES members (member_id) ON DELETE RESTRICT,
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default administrator. Username: admin   Password: Admin@123
-- Change it after the first login with:  php tools/set_password.php admin "NewPassword"
INSERT IGNORE INTO admin (username, password)
VALUES ('admin', '$2y$10$0dMn893.aXDFY9GCHOf46eZCxD9zZgdGqSXBgpxOZflt7NuQ9VeDu');
