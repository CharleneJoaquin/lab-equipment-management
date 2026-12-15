USE lendsDB;

INSERT INTO admin (first_name, last_name, email, password) VALUES
('Shalom', 'Asa', 'shalomasa9@up.edu.ph', NULL),
('Rafael', 'Asa', 'rlmamaba@up.edu.ph', NULL),
('admin', 'user', 'admin@up.edu.ph', '$2y$10$jgHrTEJavL5UDdDakFJ/f.xg9IdIE1Eg1WeeSw51pkGRySIegTya2');

INSERT INTO regular_user (first_name, last_name, email, password, account_status) VALUES
('Maria', 'Dela Cruz', 'mjdelacruz@up.edu.ph', '$2y$10$WbP7sbjc2.zbUj.WtiZwxeqi6mY3Ag8hKgPaOJblc4yh4BHSIO1CG', 'Active'),
('Juan', 'Dela Cruz', 'jpdelacruz@up.edu.ph', '$2y$10$WbP7sbjc2.zbUj.WtiZwxeqi6mY3Ag8hKgPaOJblc4yh4BHSIO1CG', 'Active'),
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
('2026-12-10', '09:00', '10:30'),
('2026-12-25', '09:00', '11:00'),
('2026-12-16', '13:00', '14:30');

INSERT INTO request (user_id, item_id, timeslot_id, quantity, purpose) VALUES
(1, 1, 1, 5, 'thesis experiment'),
(1, 5, 2, 1, 'BIO class project'),
(3, 1, 2, 8, 'BIO class project'),
(4, 2, 3, 2, 'class activity');

INSERT INTO request_unit (request_id, unit_id) VALUES
(2, 1);

INSERT INTO request_status (request_id, status_sequence, admin_id, request_status, last_updated, remark) VALUES
(1, 1, NULL, 'Pending', '2026-12-08 10:00', NULL),
(1, 2, 1, 'Confirmed', '2026-12-08 14:00', NULL),
(1, 3, 1, 'Active', '2026-12-10 09:00', NULL),
(1, 4, 1, 'Completed', '2026-12-10 10:30', NULL),
(2, 1, NULL, 'Pending', '2026-12-11 09:00', NULL),
(2, 2, 1, 'Confirmed', '2026-12-11 13:00', NULL),
(3, 1, NULL, 'Pending', '2026-12-12 08:30', NULL),
(4, 1, NULL, 'Pending', '2026-12-12 15:00', NULL),
(4, 2, 1, 'Rejected', '2026-12-13 09:00', 'reserved for a class');