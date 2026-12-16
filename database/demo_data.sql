-- Demonstration data for release 1.0. All names and phone numbers are fictional.
-- Load after schema.sql. Dates are relative to the day you load the file,
-- so the dashboard always shows a realistic "this month" picture.

INSERT INTO membership_plans (plan_name, duration, fee_amount) VALUES
('Monthly Standard', 'Monthly',   3000.00),
('Quarterly Saver',  'Quarterly', 8000.00),
('Yearly Pro',       'Yearly',   30000.00);

INSERT INTO members (name, phone, address, plan_id, joining_date, status) VALUES
('Ahmed Khan',      '03001110001', 'Model Town, Bahawalpur',     1, CURDATE() - INTERVAL 140 DAY, 'Active'),
('Bilal Hussain',   '03001110002', 'Satellite Town, Bahawalpur', 2, CURDATE() - INTERVAL 120 DAY, 'Active'),
('Fatima Noor',     '03001110003', 'Cantt Area, Bahawalpur',     1, CURDATE() - INTERVAL 95 DAY,  'Active'),
('Usman Tariq',     '03001110004', NULL,                         3, CURDATE() - INTERVAL 300 DAY, 'Active'),
('Ayesha Malik',    '03001110005', 'Shahdara, Bahawalpur',       1, CURDATE() - INTERVAL 60 DAY,  'Active'),
('Hassan Raza',     '03001110006', 'Baghdad-ul-Jadeed Colony',   2, CURDATE() - INTERVAL 45 DAY,  'Active'),
('Zainab Ali',      '03001110007', NULL,                         1, CURDATE() - INTERVAL 30 DAY,  'Active'),
('Imran Shah',      '03001110008', 'Abbasia Town, Bahawalpur',   1, CURDATE() - INTERVAL 200 DAY, 'Inactive'),
('Sara Javed',      '03001110009', 'Islamic Colony, Bahawalpur', 3, CURDATE() - INTERVAL 20 DAY,  'Active'),
('Daniyal Ahmed',   '03001110010', 'Fareed Gate, Bahawalpur',    1, CURDATE() - INTERVAL 12 DAY,  'Active');

-- Fee payments: six members have paid this month, the rest are due.
INSERT INTO payments (member_id, amount, payment_date) VALUES
(1, 3000.00,  LEAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 1 DAY, CURDATE())),
(2, 8000.00,  LEAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 2 DAY, CURDATE())),
(4, 30000.00, LEAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 3 DAY, CURDATE())),
(5, 3000.00,  LEAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 4 DAY, CURDATE())),
(9, 30000.00, LEAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 5 DAY, CURDATE())),
(10, 3000.00, LEAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 6 DAY, CURDATE())),
(1, 3000.00,  DATE_FORMAT(CURDATE(), '%Y-%m-01') - INTERVAL 28 DAY),
(3, 3000.00,  DATE_FORMAT(CURDATE(), '%Y-%m-01') - INTERVAL 25 DAY),
(8, 3000.00,  DATE_FORMAT(CURDATE(), '%Y-%m-01') - INTERVAL 70 DAY);

-- Attendance for the last few days.
INSERT INTO attendance (member_id, `date`) VALUES
(1, CURDATE() - INTERVAL 2 DAY), (2, CURDATE() - INTERVAL 2 DAY), (3, CURDATE() - INTERVAL 2 DAY),
(1, CURDATE() - INTERVAL 1 DAY), (4, CURDATE() - INTERVAL 1 DAY), (5, CURDATE() - INTERVAL 1 DAY),
(6, CURDATE() - INTERVAL 1 DAY), (1, CURDATE()), (2, CURDATE()), (9, CURDATE());
