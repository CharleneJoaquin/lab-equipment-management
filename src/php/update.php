<?php
function slot_availability(
    mysqli $conn,
    string $date,
    string $start,
    string $end,
    ?int $onlyItem = null,
    ?int $excludeRequestId = null
): array {
    $excludeSql = $excludeRequestId === null ? '' : ' AND r.request_id <> ?';
    $sql = "SELECT i.item_id,
                GREATEST(0,
                    CASE WHEN i.tracking_type = 'Serialized'
                         THEN (SELECT COUNT(*) FROM serialized_unit su
                               WHERE su.item_id = i.item_id AND su.item_status IN ('Available', 'Checked Out'))
                         ELSE i.total_quantity - i.under_maintenance_count - i.retired_count
                    END
                    - COALESCE((SELECT SUM(r.quantity)
                                FROM request r
                                JOIN current_request_status crs ON crs.request_id = r.request_id
                                JOIN timeslot t ON t.timeslot_id = r.timeslot_id
                                WHERE r.item_id = i.item_id
                                  AND crs.request_status NOT IN ('Pending', 'Rejected', 'Cancelled', 'Under Maintenance', 'Completed')
                                  AND (crs.request_status = 'Overdue'
                                       OR (t.`date` = ? AND t.start_time < ? AND t.end_time > ?))
                                  $excludeSql), 0)
                ) AS available
            FROM item i
            WHERE i.is_archived = FALSE";
    $types = 'sss';
    $params = [$date, $end, $start];

    if ($excludeRequestId !== null) {
        $types .= 'i';
        $params[] = $excludeRequestId;
    }

    if ($onlyItem !== null) {
        $sql .= ' AND i.item_id = ?';
        $types .= 'i';
        $params[] = $onlyItem;
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $available = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $available[(int) $row['item_id']] = (int) $row['available'];
    }

    return $available;
}

function cancel_pending_requests_unavailable_after_approval(mysqli $conn, int $approvedRequestId): void {
    $approvedStmt = $conn->prepare(
        "SELECT r.item_id, t.`date`, t.start_time, t.end_time
         FROM request r
         JOIN timeslot t ON t.timeslot_id = r.timeslot_id
         WHERE r.request_id = ?"
    );
    $approvedStmt->bind_param('i', $approvedRequestId);
    $approvedStmt->execute();
    $approved = $approvedStmt->get_result()->fetch_assoc();

    if (!$approved) {
        throw new UnexpectedValueException('Approved request was not found.');
    }

    $itemId = (int) $approved['item_id'];
    $pendingStmt = $conn->prepare(
        "SELECT r.request_id, r.quantity, t.`date`, t.start_time, t.end_time
         FROM request r
         JOIN timeslot t ON t.timeslot_id = r.timeslot_id
         JOIN current_request_status crs ON crs.request_id = r.request_id
         WHERE r.item_id = ?
           AND crs.request_status = 'Pending'
           AND t.`date` = ?
           AND t.start_time < ?
           AND t.end_time > ?
         ORDER BY r.request_id"
    );
    $pendingStmt->bind_param(
        'isss',
        $itemId,
        $approved['date'],
        $approved['end_time'],
        $approved['start_time']
    );
    $pendingStmt->execute();
    $pendingRequests = $pendingStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $insertCancelled = $conn->prepare(
        "INSERT INTO request_status
         (request_id, status_sequence, admin_id, request_status, remark)
         SELECT ?, COALESCE(MAX(status_sequence), 0) + 1, NULL, 'Cancelled', ?
         FROM request_status
         WHERE request_id = ?"
    );
    $remark = 'Cancelled: unavailable after another approval';

    foreach ($pendingRequests as $pending) {
        $pendingId = (int) $pending['request_id'];
        $pendingQuantity = (int) $pending['quantity'];
        $pendingDate = $pending['date'];
        $pendingStart = $pending['start_time'];
        $pendingEnd = $pending['end_time'];

        $availableBefore = slot_availability(
            $conn,
            $pendingDate,
            $pendingStart,
            $pendingEnd,
            $itemId,
            $approvedRequestId
        )[$itemId] ?? 0;
        $availableAfter = slot_availability(
            $conn,
            $pendingDate,
            $pendingStart,
            $pendingEnd,
            $itemId
        )[$itemId] ?? 0;

        if ($availableBefore >= $pendingQuantity && $availableAfter < $pendingQuantity) {
            $insertCancelled->bind_param('isi', $pendingId, $remark, $pendingId);
            $insertCancelled->execute();
        }
    }
}