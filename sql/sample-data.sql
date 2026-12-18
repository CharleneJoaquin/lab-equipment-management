USE lendsDB;

INSERT INTO admin (first_name, last_name, email, password) VALUES
('Shalom', 'Asa', 'shalomasa9@up.edu.ph', NULL),
('Rafael', 'Asa', 'rlmamaba@up.edu.ph', NULL),
-- password is "admin123" in hash
('admin', 'user', 'admin@up.edu.ph', '$2y$10$jgHrTEJavL5UDdDakFJ/f.xg9IdIE1Eg1WeeSw51pkGRySIegTya2');

INSERT INTO regular_user (first_name, last_name, email, password, account_status) VALUES
-- password for all users is "user123" in hash
('Maria', 'Dela Cruz', 'mjdelacruz@up.edu.ph', '$2y$10$WbP7sbjc2.zbUj.WtiZwxeqi6mY3Ag8hKgPaOJblc4yh4BHSIO1CG', 'Active'),
-- jpdelacruz@up.edu.ph sample suspended acc
('Juan', 'Dela Cruz', 'jpdelacruz@up.edu.ph', '$2y$10$WbP7sbjc2.zbUj.WtiZwxeqi6mY3Ag8hKgPaOJblc4yh4BHSIO1CG', 'Suspended'),
('Jane', 'Doe', 'jsdoe@up.edu.ph', '$2y$10$WbP7sbjc2.zbUj.WtiZwxeqi6mY3Ag8hKgPaOJblc4yh4BHSIO1CG', 'Active'),
('John', 'Doe', 'jsdoe1@up.edu.ph', '$2y$10$WbP7sbjc2.zbUj.WtiZwxeqi6mY3Ag8hKgPaOJblc4yh4BHSIO1CG', 'Active');

INSERT INTO item (item_name, category, location, tracking_type, total_quantity) VALUES
('Beaker', 'Glassware', 'Chemistry lab', 'Count', 20),
('Petri Dish', 'Glassware', 'Chemistry lab', 'Count', 50),
('Test Tube', 'Glassware', 'KA basement', 'Count', 100),
('Graduated Cylinder', 'Glassware', 'KA basement', 'Count', 25),
('Microscope', 'Optics', 'Chemistry lab', 'Serialized', 2),
('Triple Beam Balance', 'Measurement', 'KA basement', 'Serialized', 2),
('Digital Multimeter', 'Electronics', 'KA basement', 'Serialized', 2);

INSERT INTO serialized_unit (item_id, serial_number, item_status, unit_condition) VALUES
(5, 'MIC-001', 'Available', 'good'),
(5, 'MIC-002', 'Under Maintenance', 'broken lens'),
(6, 'TBB-001', 'Available', 'good but has small scratches'),
(6, 'TBB-002', 'Available', 'good'),
(7, 'DMM-001', 'Available', 'good'),
(7, 'DMM-002', 'Available', 'good');

INSERT INTO timeslot (`date`, start_time, end_time) VALUES
('2027-01-05', '13:00', '15:00'),
('2026-12-16', '13:00', '14:30'),
('2027-01-07', '09:00', '11:00'),
('2026-12-25', '08:00', '20:00'),
('2026-12-15', '10:00', '12:00'),
('2026-12-14', '13:00', '15:00'),
('2026-12-10', '09:00', '10:30');

INSERT INTO request (user_id, item_id, timeslot_id, quantity, purpose, condition_out, condition_in) VALUES
(3, 1, 1, 8, 'BIO class project', NULL, NULL),
(4, 2, 2, 2, 'class activity', NULL, NULL),
(1, 5, 3, 1, 'BIO class project', NULL, NULL),
(3, 3, 4, 20, 'CHEM 10 lab activity', 'good', NULL),
(2, 4, 5, 3, 'thesis experiment', 'good', NULL),
(2, 5, 6, 1, 'CHEM 10 lab activity', 'good', 'broken lens'),
(1, 1, 7, 5, 'thesis experiment', 'good', 'good');

INSERT INTO request_unit (request_id, unit_id, condition_out, condition_in) VALUES
(3, 1, NULL, NULL),
(6, 2, 'good', 'broken lens');

INSERT INTO request_status (request_id, status_sequence, admin_id, request_status, last_updated, remark) VALUES
-- pending
(1, 1, NULL, 'Pending', '2026-12-16 08:30', NULL),
-- rejected
(2, 1, NULL, 'Pending', '2026-12-12 15:00', NULL),
(2, 2, 1, 'Rejected', '2026-12-13 09:00', 'reserved for a class'),
-- approved
(3, 1, NULL, 'Pending', '2026-12-15 09:00', NULL),
(3, 2, 1, 'Approved', '2026-12-15 13:00', NULL),
-- active
(4, 1, NULL, 'Pending', '2026-12-14 10:00', NULL),
(4, 2, 1, 'Approved', '2026-12-14 15:00', NULL),
(4, 3, 1, 'Active', '2026-12-25 08:05', 'good'),
-- overdue
(5, 1, NULL, 'Pending', '2026-12-11 09:00', NULL),
(5, 2, 1, 'Approved', '2026-12-11 13:00', NULL),
(5, 3, 1, 'Active', '2026-12-15 10:00', 'good'),
(5, 4, NULL, 'Overdue', '2026-12-15 12:00', NULL),
-- under maintenance
(6, 1, NULL, 'Pending', '2026-12-09 10:00', NULL),
(6, 2, 1, 'Approved', '2026-12-09 14:00', NULL),
(6, 3, 1, 'Active', '2026-12-14 13:00', 'good'),
(6, 4, 1, 'Under Maintenance', '2026-12-14 15:00', 'broken lens'),
-- completed
(7, 1, NULL, 'Pending', '2026-12-08 10:00', NULL),
(7, 2, 1, 'Approved', '2026-12-08 14:00', NULL),
(7, 3, 1, 'Active', '2026-12-10 09:00', 'good'),
(7, 4, 1, 'Completed', '2026-12-10 10:30', 'good');