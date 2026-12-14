DROP DATABASE IF EXISTS lendsDB;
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
  PRIMARY KEY (item_id)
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
  condition_in VARCHAR(100),
  condition_out VARCHAR(100),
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
  request_status ENUM('Pending','Confirmed','Rejected','Cancelled','Active','Overdue','Completed') NOT NULL,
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
  condition_in VARCHAR(100),
  condition_out VARCHAR(100),
  PRIMARY KEY (request_id, unit_id),
  FOREIGN KEY (request_id) REFERENCES request(request_id),
  FOREIGN KEY (unit_id) REFERENCES serialized_unit(unit_id)
);

CREATE INDEX idx_item_search ON item (item_name, category, location);
CREATE INDEX idx_item_serialized ON serialized_unit (item_status, unit_condition);
CREATE INDEX idx_timeslot ON timeslot (`date`, start_time, end_time);
CREATE INDEX idx_request_status ON request_status (request_id, request_status);