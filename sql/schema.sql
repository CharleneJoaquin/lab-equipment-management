CREATE DATABASE IF NOT EXISTS lendsDB;
USE lendsDB;

CREATE TABLE regular_user (
  user_id INT NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  account_status ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (user_id)
);

CREATE TABLE admin (
  admin_id INT NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255),
  PRIMARY KEY (admin_id)
);

CREATE TABLE item (
  item_id INT NOT NULL AUTO_INCREMENT,
  item_name VARCHAR(100) NOT NULL UNIQUE,
  category VARCHAR(100) NOT NULL,
  location ENUM('Chemistry lab','KA basement') NOT NULL DEFAULT 'Chemistry lab',
  tracking_type ENUM('Count','Serialized') NOT NULL DEFAULT 'Count',
  total_quantity INT NOT NULL DEFAULT 0,
  under_maintenance_count INT NOT NULL DEFAULT 0,
  retired_count INT NOT NULL DEFAULT 0,
  is_archived BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (item_id),
  CHECK (under_maintenance_count >= 0),
  CHECK (retired_count >= 0),
  CHECK (total_quantity >= under_maintenance_count + retired_count)
);

CREATE TABLE timeslot (
  timeslot_id INT NOT NULL AUTO_INCREMENT,
  `date` DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  PRIMARY KEY (timeslot_id),
  UNIQUE (`date`, start_time, end_time),
  CHECK (end_time > start_time)
);

CREATE TABLE request (
  request_id INT NOT NULL AUTO_INCREMENT,
  user_id INT NOT NULL,
  item_id INT NOT NULL,
  timeslot_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  purpose VARCHAR(100) NOT NULL,
  damaged_count INT NOT NULL DEFAULT 0,
  PRIMARY KEY (request_id),
  CHECK (quantity > 0),
  FOREIGN KEY (user_id) REFERENCES regular_user(user_id),
  FOREIGN KEY (item_id) REFERENCES item(item_id),
  FOREIGN KEY (timeslot_id) REFERENCES timeslot(timeslot_id)
);

CREATE TABLE request_status (
  request_id INT NOT NULL,
  status_sequence INT NOT NULL DEFAULT 0,
  admin_id INT,
  request_status ENUM('Pending','Approved','Rejected','Cancelled','Active','Overdue','Under Maintenance','Completed') NOT NULL,
  last_updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  remark VARCHAR(100),
  PRIMARY KEY (request_id, status_sequence),
  FOREIGN KEY (request_id) REFERENCES request(request_id),
  FOREIGN KEY (admin_id) REFERENCES admin(admin_id)
);

CREATE TABLE serialized_unit (
  unit_id INT NOT NULL AUTO_INCREMENT,
  item_id INT NOT NULL,
  serial_number VARCHAR(100) NOT NULL,
  item_status ENUM('Available','Checked Out','Under Maintenance','Retired') NOT NULL DEFAULT 'Available',
  unit_condition VARCHAR(100) NOT NULL,
  PRIMARY KEY (unit_id),
  UNIQUE (item_id, serial_number),
  FOREIGN KEY (item_id) REFERENCES item(item_id)
);

CREATE TABLE request_unit (
  request_id INT NOT NULL,
  unit_id INT NOT NULL,
  PRIMARY KEY (request_id, unit_id),
  FOREIGN KEY (request_id) REFERENCES request(request_id),
  FOREIGN KEY (unit_id) REFERENCES serialized_unit(unit_id)
);

CREATE INDEX idx_item_search ON item (item_name, category, location);
CREATE INDEX idx_item_serialized ON serialized_unit (item_status, unit_condition);
CREATE INDEX idx_timeslot ON timeslot (`date`, start_time, end_time);
CREATE INDEX idx_request_status ON request_status (request_id, request_status);

-- FOR DERIVED ATTRIBUTES
CREATE OR REPLACE VIEW latest_status_sequence AS
SELECT request_id, MAX(status_sequence) 
AS status_sequence
FROM request_status
GROUP BY request_id;

CREATE OR REPLACE VIEW current_request_status AS
SELECT request_status.*
FROM request_status
JOIN latest_status_sequence 
USING (request_id, status_sequence);

-- EQUIPMENT CATALOG PAGE (ADMIN)
-- item counts of checked out and retired
CREATE OR REPLACE VIEW item_counts AS
SELECT item.*,
  -- units currently borrowed
  CASE WHEN item.tracking_type = 'Serialized'
    THEN (SELECT COUNT(*) FROM serialized_unit
      WHERE serialized_unit.item_id = item.item_id 
      AND serialized_unit.item_status = 'Checked Out')
    -- for items tracked by count
    ELSE COALESCE((SELECT SUM(request.quantity) FROM request
      JOIN current_request_status ON current_request_status.request_id = request.request_id
      WHERE request.item_id = item.item_id
      AND current_request_status.request_status IN ('Active', 'Overdue')), 0)
  END AS checked_out,
  -- items retired
  CASE WHEN item.tracking_type = 'Serialized'
    THEN (SELECT COUNT(*) FROM serialized_unit
      WHERE serialized_unit.item_id = item.item_id
      AND serialized_unit.item_status = 'Retired')
    ELSE item.retired_count
  END AS retired,
  -- items under maintenance
  CASE WHEN item.tracking_type = 'Serialized'
    THEN (SELECT COUNT(*) FROM serialized_unit
      WHERE serialized_unit.item_id = item.item_id
      AND serialized_unit.item_status = 'Under Maintenance')
    ELSE item.under_maintenance_count
  END AS under_maintenance
FROM item;

-- has the total number of available units
CREATE OR REPLACE VIEW item_availability AS
SELECT item_counts.*,
  CASE WHEN item_counts.tracking_type = 'Serialized'
  THEN (SELECT COUNT(*) FROM serialized_unit
    WHERE serialized_unit.item_id = item_counts.item_id
    AND serialized_unit.item_status = 'Available')
  ELSE item_counts.total_quantity - item_counts.under_maintenance_count - item_counts.retired - item_counts.checked_out
  END AS available
FROM item_counts;

-- REQUESTS PAGE (ADMIN)
CREATE OR REPLACE VIEW request_details AS
SELECT request.request_id,
  CONCAT(regular_user.first_name, ' ', regular_user.last_name) AS full_name, 
  regular_user.account_status, item.item_name, request.quantity, timeslot.date,
  CONCAT(timeslot.start_time, '-', timeslot.end_time) AS timeslot,
  request.purpose, current_request_status.request_status
FROM request
JOIN regular_user ON regular_user.user_id = request.user_id
JOIN item ON item.item_id = request.item_id
JOIN timeslot ON timeslot.timeslot_id = request.timeslot_id
JOIN current_request_status ON current_request_status.request_id = request.request_id;

-- USER PROFILES PAGE (ADMIN) and HOME PAGE (USER)
-- count of request status per user
CREATE OR REPLACE VIEW user_request_counts AS
SELECT regular_user.user_id, regular_user.first_name, regular_user.last_name, regular_user.email, regular_user.account_status,
  COUNT(CASE WHEN current_request_status.request_status = 'Active' THEN 1 END) AS active,
  COUNT(CASE WHEN current_request_status.request_status = 'Pending' THEN 1 END) AS pending,
  COUNT(CASE WHEN current_request_status.request_status = 'Completed' THEN 1 END) AS completed,
  COUNT(CASE WHEN current_request_status.request_status = 'Overdue' THEN 1 END) AS overdue
FROM regular_user
LEFT JOIN request ON request.user_id = regular_user.user_id
LEFT JOIN current_request_status ON current_request_status.request_id = request.request_id
GROUP BY regular_user.user_id, regular_user.first_name, regular_user.last_name, regular_user.email, regular_user.account_status;

-- HOME PAGE (ADMIN)
-- for dashboard statistic cards
CREATE OR REPLACE VIEW dashboard_stats AS
SELECT
  COUNT(CASE WHEN current_request_status.request_status = 'Active' THEN 1 END) AS active,
  COUNT(CASE WHEN current_request_status.request_status = 'Pending' THEN 1 END) AS pending,
  COUNT(CASE WHEN current_request_status.request_status = 'Overdue' THEN 1 END) AS overdue,
  (SELECT COALESCE(SUM(item_counts.under_maintenance), 0) FROM item_counts
    WHERE item_counts.is_archived = FALSE) AS under_maintenance
FROM current_request_status;

-- HOME PAGE (ADMIN)
-- for bar graph and equipment summary table
CREATE OR REPLACE VIEW equipment_report AS
SELECT item.item_name,
  COUNT(request.request_id) AS requests,
  (SELECT COUNT(*) FROM request
    JOIN request_status ON request_status.request_id = request.request_id
    WHERE request.item_id = item.item_id
    AND request_status.request_status = 'Under Maintenance') AS maintenance
FROM item
LEFT JOIN request ON request.item_id = item.item_id
WHERE item.is_archived = FALSE
GROUP BY item.item_id, item.item_name
HAVING requests > 0;

-- MY REQUESTS PAGE (USER)
CREATE OR REPLACE VIEW my_request_details AS
SELECT request.request_id, regular_user.email, item.item_name, request.quantity, timeslot.date,
  CONCAT(timeslot.start_time, '-', timeslot.end_time) AS timeslot,
  current_request_status.request_status, current_request_status.remark
FROM request
JOIN regular_user ON regular_user.user_id = request.user_id
JOIN item ON item.item_id = request.item_id
JOIN timeslot ON timeslot.timeslot_id = request.timeslot_id
JOIN current_request_status ON current_request_status.request_id = request.request_id;