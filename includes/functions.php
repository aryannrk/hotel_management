<?php
// Helper functions for the hotel management system

function generateBookingNumber() {
    return 'BK' . date('Ymd') . rand(1000, 9999);
}

function generateInvoiceNumber() {
    return 'INV' . date('Ymd') . rand(1000, 9999);
}

function calculateTotalNights($check_in, $check_out) {
    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    $interval = $date1->diff($date2);
    return $interval->days;
}

function calculateTotalAmount($price_per_night, $nights) {
    return $price_per_night * $nights;
}

function getRoomStatusBadge($status) {
    $badges = [
        'available' => '<span class="badge bg-success">Available</span>',
        'occupied' => '<span class="badge bg-danger">Occupied</span>',
        'maintenance' => '<span class="badge bg-warning">Maintenance</span>',
        'reserved' => '<span class="badge bg-info">Reserved</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

function getBookingStatusBadge($status) {
    $badges = [
        'confirmed' => '<span class="badge bg-warning">Confirmed</span>',
        'checked_in' => '<span class="badge bg-success">Checked In</span>',
        'checked_out' => '<span class="badge bg-info">Checked Out</span>',
        'cancelled' => '<span class="badge bg-danger">Cancelled</span>'
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function isRoomAvailable($db, $room_id, $check_in, $check_out) {
    $query = "SELECT COUNT(*) as count FROM bookings 
              WHERE room_id = :room_id 
              AND booking_status IN ('confirmed', 'checked_in')
              AND (
                  (check_in_date <= :check_out AND check_out_date >= :check_in)
              )";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_id', $room_id);
    $stmt->bindParam(':check_in', $check_in);
    $stmt->bindParam(':check_out', $check_out);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] == 0;
}

function getAvailableRooms($db, $check_in, $check_out) {
    $query = "SELECT * FROM rooms WHERE status = 'available' 
              AND id NOT IN (
                  SELECT room_id FROM bookings 
                  WHERE booking_status IN ('confirmed', 'checked_in')
                  AND (
                      (check_in_date <= :check_out AND check_out_date >= :check_in)
                  )
              )";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':check_in', $check_in);
    $stmt->bindParam(':check_out', $check_out);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function formatCurrency($amount) {
    return 'NPR ' . number_format($amount, 2);
}

function getDaysDifference($date1, $date2) {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}
?>