# LENDS (Laboratory Equipment Navigation and Distribution System)

An lab equipment reservation and inventory tracking system built for UP Baguio using PHP, MySQL/MariaDB, HTML/CSS, and JavaScript,

## REQUIREMENTS
- PHP
- MySQL/MariaDB
- Local web server (e.g., XAMPP)

## FEATURES
### Users
- search equipment catalog and check availability of equipment for a chosen date and time
- request several items at once, anytime between 8AM to 8PM on a future date
- able to view and track own requests
- can cancel any requests that are pending or approved

### Admins
- add, edit, and archive equipments
- approve, reject, check out, and process returned requests
- record, damaged, repaired, and retired equipment
- search users and suspend or reactivate accounts

### System
- register with UP email ('@up.edu.ph'), verified with a one-time code
- requests not approved or checked out within 30 mins of start time are cancelled
- items not returned by end time are marked overdue, the requester is suspended
- pending requests are cancelled if another approval uses the remaining items for that time frame
- daily backups at 2am are included for the database

## BUILT USING
- PHP and MySQL/MariaDB
- HTML, CSS, and Javascript
- [PHPMailer] for emails
- [Chart.js] for bar graph
- [Lucide] for icons

## SETUP
1. Copy repository file into 'htdocs' folder inside xampp
2. Open xampp control panel and start 'Apache' and 'MySQL'
3. open http://localhost/phpmyadmin and import files in order:
  - sql/schema.sql
  - sql/sample-data.sql
4. open http://localhost/lab-equipment-management/src/index.php

## SAMPLE ACCOUNTS
### Admin
- admin@up.edu.ph | password: admin123
- shalomasa9@up.edu.ph | unregistered
### User
- mjdelacruz@up.edu.ph | password: user123
- jpdelacruz@up.edu.ph (suspended account) | password: user123
- jsdoe@up.edu.ph | password: user123
- jsdoe1@up.edu.ph | password: user123

* to add another admin, insert their name and email into the 'admin' table with 'NULL' password and it will be available for account registration

## Authors
- Antonio Asa III
- Jose Dadson Cerdenola
- Charlene Anne Joaquin
- Rafael Mamaba
