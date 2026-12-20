<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

date_default_timezone_set('Asia/Manila');
require __DIR__ . '/connect.php';
require __DIR__ . '/mailer.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$interval = 5; 
$now = new DateTime('now');
$now->setTime((int)$now->format('H'), (int)$now->format('i'), 0);
$from = (clone $now)->modify('+' . (30 - $interval) . ' minutes')->format('Y-m-d H:i:s');
$to   = (clone $now)->modify('+30 minutes')->format('Y-m-d H:i:s');
$stmt = $conn->prepare(
    "SELECT u.first_name, u.email,
            t.`date`, t.start_time, t.end_time,
            GROUP_CONCAT(CONCAT(i.item_name, ' x', r.quantity, ' (', i.location, ')')
                         ORDER BY i.item_name SEPARATOR ', ') AS items
     FROM request r
     JOIN current_request_status crs ON crs.request_id = r.request_id
     JOIN regular_user u ON u.user_id = r.user_id
     JOIN timeslot t ON t.timeslot_id = r.timeslot_id
     JOIN item i ON i.item_id = r.item_id
     WHERE crs.request_status IN ('Approved', 'Confirmed')
       AND u.account_status = 'Active'
       AND TIMESTAMP(t.`date`, t.start_time) > ?
       AND TIMESTAMP(t.`date`, t.start_time) <= ?
     GROUP BY u.user_id, t.timeslot_id"
);
$stmt->bind_param('ss', $from, $to);
$stmt->execute();

foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    $day   = date('l, F j, Y', strtotime($r['date']));
    $start = date('g:i A', strtotime($r['start_time']));
    $end   = date('g:i A', strtotime($r['end_time']));
    $name  = htmlspecialchars($r['first_name']);
    $items = htmlspecialchars($r['items']);

    $html = "<p>Hi {$name},</p>"
          . "<p>This is a reminder that your equipment checkout starts in about 30 minutes.</p>"
          . "<p><strong>{$day}, {$start} - {$end}</strong></p>"
          . "<p>Items: {$items}</p>"
          . "<p>See you soon!<br>LENDS</p>";
    $text = "Hi {$r['first_name']},\n\n"
          . "This is a reminder that your equipment checkout starts in about 30 minutes.\n"
          . "{$day}, {$start} - {$end}\nItems: {$r['items']}\n\nSee you soon!\nLENDS\n";

    $ok = send_mail($r['email'], 'Reminder: your LENDS checkout is at ' . $start, $html, $text);
    echo date('c') . ($ok ? " reminder sent to " : " FAILED for ") . $r['email'] . "\n";
}