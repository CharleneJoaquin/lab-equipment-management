<?php
$host="localhost";
$user="root";
$pass="";
$db="lendsDB";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error){
    echo "Failed to connect DB".$conn->connect_error;
}

//runs whenever a page (that calls connect.php) is refreshed/loaded

//requests not approved or checked out within 30 minutes of their start time are cancelled
$conn->query("INSERT INTO request_status (request_id, status_sequence, request_status, remark)
    SELECT crs.request_id, crs.status_sequence + 1, 'Cancelled', 'Not approved or checked out within 30 minutes of start'
    FROM current_request_status crs
    JOIN request r ON r.request_id = crs.request_id
    JOIN timeslot t ON t.timeslot_id = r.timeslot_id
    WHERE crs.request_status IN ('Pending', 'Approved') AND TIMESTAMP(t.date, t.start_time) <= DATE_SUB(NOW(), INTERVAL 30 MINUTE)");

//active requests past scheduled time has status changed to overdue
$conn->query("INSERT INTO request_status (request_id, status_sequence, request_status, remark)
    SELECT crs.request_id, crs.status_sequence + 1, 'Overdue', 'Not returned on time'
    FROM current_request_status crs
    JOIN request r ON r.request_id = crs.request_id
    JOIN timeslot t ON t.timeslot_id = r.timeslot_id
    WHERE crs.request_status = 'Active' AND TIMESTAMP(t.date, t.end_time) < NOW()");

//any account with overdue request becomes suspended
$conn->query("UPDATE regular_user SET account_status = 'Suspended'
    WHERE user_id IN (SELECT r.user_id FROM request r
    JOIN current_request_status crs ON crs.request_id = r.request_id
    WHERE crs.request_status = 'Overdue')");
?>