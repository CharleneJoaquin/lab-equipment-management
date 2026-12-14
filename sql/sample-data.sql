USE lendsDB;

INSERT INTO admin (admin_id, first_name, last_name, email, password) VALUES
(1, 'Shalom', 'Asa', 'shalomasa9@up.edu.ph', NULL),
(2, 'Rafael', 'Asa', 'rlmamaba@up.edu.ph', NULL);

INSERT INTO regular_user (user_id, first_name, last_name, email, password, account_status) VALUES
-- (1, 'Maria', 'Dela Cruz', 'mjdelacruz@up.edu.ph', 'user123', 'Active'),
-- (2, 'Juan', 'Dela Cruz', 'jpdelacruz@up.edu.ph', 'user123', 'Active'),
-- (3, 'Jane', 'Doe', 'jsdoe@up.edu.ph', 'user123', 'Active'),
-- (4, 'John', 'Doe', 'jsdoe1@up.edu.ph', 'user123', 'Active');

INSERT INTO item (item_id, item_name, category, location, tracking_type, total_quantity) VALUES
(1, 'Beaker', 'Glassware', 'Chemistry lab', 'Count', 20),
(2, 'Petri Dish', 'Glassware', 'Chemistry lab', 'Count', 50),
(3, 'Test Tube', 'Glassware', 'KA basement', 'Count', 100),
(4, 'Graduated Cylinder', 'Glassware', 'KA basement', 'Count', 25),
(5, 'Microscope', 'Optics', 'Chemistry lab', 'Serialized', 2),
(6, 'Triple Beam Balance', 'Measurement', 'KA basement', 'Serialized', 2),
(7, 'Digital Multimeter', 'Electronics', 'KA basement', 'Serialized', 2);

INSERT INTO serialized_unit (unit_id, item_id, serial_number, item_status, unit_condition) VALUES
(1, 5, 'MIC-001', 'Available', 'good'),
(2, 5, 'MIC-002', 'Under Maintenance', 'broken lens'),
(3, 6, 'TBB-001', 'Available', 'good but has small scratches'),
(4, 6, 'TBB-002', 'Available', 'good'),
(5, 7, 'DMM-001', 'Available', 'good'),
(6, 7, 'DMM-002', 'Available', 'good');

INSERT INTO timeslot (timeslot_id, `date`, start_time, end_time) VALUES
(1, '2026-12-10', '09:00', '10:30'),
(2, '2026-12-15', '09:00', '11:00'),
(3, '2026-12-16', '13:00', '14:30');

INSERT INTO request (request_id, user_id, item_id, timeslot_id, quantity, purpose) VALUES
(1, 1, 1, 1, 5, 'thesis experiment'),
(2, 1, 5, 2, 1, 'BIO class project'),
(3, 3, 1, 2, 8, 'BIO class project'),
(4, 4, 2, 3, 2, 'class activity');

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