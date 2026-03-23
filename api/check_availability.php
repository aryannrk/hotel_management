<?php
/**
 * Hotel Management System - Room Availability Check API
 * This file handles both AJAX requests and direct API calls for checking room availability
 */

// Allow cross-origin requests for API (if needed)
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

// Include database configuration
require_once '../config/database.php';

class AvailabilityChecker {
    private $db;
    private $response = [];
    
    public function __construct($db) {
        $this->db = $db;
        $this->response = [
            'success' => false,
            'message' => '',
            'data' => [],
            'errors' => []
        ];
    }
    
    /**
     * Check if a specific room is available for given dates
     */
    public function checkRoomAvailability($room_id, $check_in, $check_out, $exclude_booking_id = null) {
        $errors = [];
        
        // Validate inputs
        if(empty($room_id)) {
            $errors[] = "Room ID is required";
        }
        if(empty($check_in)) {
            $errors[] = "Check-in date is required";
        }
        if(empty($check_out)) {
            $errors[] = "Check-out date is required";
        }
        
        // Validate date format
        if($check_in && !$this->validateDate($check_in)) {
            $errors[] = "Invalid check-in date format";
        }
        if($check_out && !$this->validateDate($check_out)) {
            $errors[] = "Invalid check-out date format";
        }
        
        // Validate date range
        if($check_in && $check_out) {
            if(strtotime($check_in) >= strtotime($check_out)) {
                $errors[] = "Check-out date must be after check-in date";
            }
            if(strtotime($check_in) < strtotime(date('Y-m-d'))) {
                $errors[] = "Check-in date cannot be in the past";
            }
        }
        
        if(!empty($errors)) {
            $this->response['success'] = false;
            $this->response['message'] = "Validation failed";
            $this->response['errors'] = $errors;
            return $this->response;
        }
        
        // Check if room exists
        $room_query = "SELECT id, room_number, room_type, price_per_night, status FROM rooms WHERE id = :room_id";
        $room_stmt = $this->db->prepare($room_query);
        $room_stmt->bindParam(':room_id', $room_id);
        $room_stmt->execute();
        
        if($room_stmt->rowCount() == 0) {
            $this->response['success'] = false;
            $this->response['message'] = "Room not found";
            return $this->response;
        }
        
        $room = $room_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Check for conflicting bookings
        $conflict_query = "SELECT COUNT(*) as conflict_count, 
                          GROUP_CONCAT(booking_number) as conflicting_bookings,
                          GROUP_CONCAT(check_in_date) as conflict_check_in,
                          GROUP_CONCAT(check_out_date) as conflict_check_out
                          FROM bookings 
                          WHERE room_id = :room_id 
                          AND booking_status IN ('confirmed', 'checked_in')
                          AND (
                              (check_in_date <= :check_out AND check_out_date >= :check_in)
                          )";
        
        if($exclude_booking_id) {
            $conflict_query .= " AND id != :exclude_booking_id";
        }
        
        $conflict_stmt = $this->db->prepare($conflict_query);
        $conflict_stmt->bindParam(':room_id', $room_id);
        $conflict_stmt->bindParam(':check_in', $check_in);
        $conflict_stmt->bindParam(':check_out', $check_out);
        
        if($exclude_booking_id) {
            $conflict_stmt->bindParam(':exclude_booking_id', $exclude_booking_id);
        }
        
        $conflict_stmt->execute();
        $conflict = $conflict_stmt->fetch(PDO::FETCH_ASSOC);
        
        $is_available = ($conflict['conflict_count'] == 0);
        
        // Calculate total nights and cost
        $nights = ceil((strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24));
        $total_cost = $nights * $room['price_per_night'];
        
        $this->response['success'] = true;
        $this->response['data'] = [
            'room_id' => $room['id'],
            'room_number' => $room['room_number'],
            'room_type' => $room['room_type'],
            'price_per_night' => $room['price_per_night'],
            'is_available' => $is_available,
            'check_in' => $check_in,
            'check_out' => $check_out,
            'nights' => $nights,
            'total_cost' => $total_cost,
            'room_status' => $room['status']
        ];
        
        if(!$is_available) {
            $this->response['data']['conflicts'] = [
                'count' => $conflict['conflict_count'],
                'bookings' => $conflict['conflicting_bookings']
            ];
            $this->response['message'] = "Room is not available for selected dates";
        } else {
            $this->response['message'] = "Room is available";
        }
        
        return $this->response;
    }
    
    /**
     * Get all available rooms for given dates
     */
    public function getAvailableRooms($check_in, $check_out, $room_type = null, $min_price = null, $max_price = null) {
        $errors = [];
        
        // Validate inputs
        if(empty($check_in)) {
            $errors[] = "Check-in date is required";
        }
        if(empty($check_out)) {
            $errors[] = "Check-out date is required";
        }
        
        // Validate date format
        if($check_in && !$this->validateDate($check_in)) {
            $errors[] = "Invalid check-in date format";
        }
        if($check_out && !$this->validateDate($check_out)) {
            $errors[] = "Invalid check-out date format";
        }
        
        // Validate date range
        if($check_in && $check_out) {
            if(strtotime($check_in) >= strtotime($check_out)) {
                $errors[] = "Check-out date must be after check-in date";
            }
        }
        
        if(!empty($errors)) {
            $this->response['success'] = false;
            $this->response['message'] = "Validation failed";
            $this->response['errors'] = $errors;
            return $this->response;
        }
        
        // Build query to get available rooms
        $query = "SELECT r.* FROM rooms r 
                  WHERE r.status = 'available' 
                  AND r.id NOT IN (
                      SELECT room_id FROM bookings 
                      WHERE booking_status IN ('confirmed', 'checked_in')
                      AND (
                          (check_in_date <= :check_out AND check_out_date >= :check_in)
                      )
                  )";
        
        $params = [
            ':check_in' => $check_in,
            ':check_out' => $check_out
        ];
        
        // Add room type filter
        if($room_type && $room_type != 'all') {
            $query .= " AND r.room_type = :room_type";
            $params[':room_type'] = $room_type;
        }
        
        // Add price range filter
        if($min_price && is_numeric($min_price)) {
            $query .= " AND r.price_per_night >= :min_price";
            $params[':min_price'] = $min_price;
        }
        
        if($max_price && is_numeric($max_price)) {
            $query .= " AND r.price_per_night <= :max_price";
            $params[':max_price'] = $max_price;
        }
        
        $query .= " ORDER BY r.price_per_night ASC, r.room_number ASC";
        
        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate nights
        $nights = ceil((strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24));
        
        // Add total cost to each room
        foreach($rooms as &$room) {
            $room['nights'] = $nights;
            $room['total_cost'] = $nights * $room['price_per_night'];
        }
        
        $this->response['success'] = true;
        $this->response['message'] = count($rooms) . " rooms found";
        $this->response['data'] = [
            'check_in' => $check_in,
            'check_out' => $check_out,
            'nights' => $nights,
            'rooms' => $rooms,
            'count' => count($rooms)
        ];
        
        return $this->response;
    }
    
    /**
     * Get room availability calendar for a specific month
     */
    public function getAvailabilityCalendar($room_id, $year, $month) {
        if(empty($room_id)) {
            $this->response['success'] = false;
            $this->response['message'] = "Room ID is required";
            return $this->response;
        }
        
        // Get room details
        $room_query = "SELECT id, room_number, room_type FROM rooms WHERE id = :room_id";
        $room_stmt = $this->db->prepare($room_query);
        $room_stmt->bindParam(':room_id', $room_id);
        $room_stmt->execute();
        
        if($room_stmt->rowCount() == 0) {
            $this->response['success'] = false;
            $this->response['message'] = "Room not found";
            return $this->response;
        }
        
        $room = $room_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get bookings for this room in the specified month
        $start_date = date('Y-m-01', strtotime("$year-$month-01"));
        $end_date = date('Y-m-t', strtotime("$year-$month-01"));
        
        $booking_query = "SELECT check_in_date, check_out_date, booking_number, booking_status 
                          FROM bookings 
                          WHERE room_id = :room_id 
                          AND booking_status IN ('confirmed', 'checked_in')
                          AND check_in_date <= :end_date 
                          AND check_out_date >= :start_date
                          ORDER BY check_in_date";
        
        $booking_stmt = $this->db->prepare($booking_query);
        $booking_stmt->bindParam(':room_id', $room_id);
        $booking_stmt->bindParam(':start_date', $start_date);
        $booking_stmt->bindParam(':end_date', $end_date);
        $booking_stmt->execute();
        
        $bookings = $booking_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Generate calendar
        $days_in_month = date('t', strtotime("$year-$month-01"));
        $first_day = date('w', strtotime("$year-$month-01"));
        $calendar = [];
        
        for($day = 1; $day <= $days_in_month; $day++) {
            $current_date = date('Y-m-d', strtotime("$year-$month-$day"));
            $is_booked = false;
            $booking_info = null;
            
            foreach($bookings as $booking) {
                if($current_date >= $booking['check_in_date'] && $current_date < $booking['check_out_date']) {
                    $is_booked = true;
                    $booking_info = [
                        'booking_number' => $booking['booking_number'],
                        'status' => $booking['booking_status']
                    ];
                    break;
                }
            }
            
            $calendar[] = [
                'date' => $current_date,
                'day' => $day,
                'is_booked' => $is_booked,
                'booking_info' => $booking_info,
                'is_weekend' => (date('N', strtotime($current_date)) >= 6)
            ];
        }
        
        $this->response['success'] = true;
        $this->response['data'] = [
            'room' => $room,
            'year' => $year,
            'month' => $month,
            'month_name' => date('F', strtotime("$year-$month-01")),
            'days_in_month' => $days_in_month,
            'first_day' => $first_day,
            'calendar' => $calendar,
            'bookings' => $bookings
        ];
        
        return $this->response;
    }
    
    /**
     * Check multiple rooms availability in bulk
     */
    public function checkBulkAvailability($room_ids, $check_in, $check_out) {
        if(empty($room_ids) || !is_array($room_ids)) {
            $this->response['success'] = false;
            $this->response['message'] = "Invalid room IDs provided";
            return $this->response;
        }
        
        $results = [];
        foreach($room_ids as $room_id) {
            $result = $this->checkRoomAvailability($room_id, $check_in, $check_out);
            $results[] = $result['data'];
        }
        
        $this->response['success'] = true;
        $this->response['data'] = $results;
        $this->response['message'] = "Bulk availability check completed";
        
        return $this->response;
    }
    
    /**
     * Validate date format (YYYY-MM-DD)
     */
    private function validateDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
    
    /**
     * Send JSON response
     */
    public function sendResponse() {
        echo json_encode($this->response, JSON_PRETTY_PRINT);
        exit();
    }
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Create availability checker instance
$checker = new AvailabilityChecker($db);

// Handle different request methods
$method = $_SERVER['REQUEST_METHOD'];

if($method == 'GET') {
    // Handle GET requests (check availability)
    $action = isset($_GET['action']) ? $_GET['action'] : 'check';
    
    switch($action) {
        case 'check_room':
            // Check specific room availability
            $room_id = isset($_GET['room_id']) ? $_GET['room_id'] : null;
            $check_in = isset($_GET['check_in']) ? $_GET['check_in'] : null;
            $check_out = isset($_GET['check_out']) ? $_GET['check_out'] : null;
            $exclude_booking = isset($_GET['exclude_booking']) ? $_GET['exclude_booking'] : null;
            
            $result = $checker->checkRoomAvailability($room_id, $check_in, $check_out, $exclude_booking);
            $checker->sendResponse();
            break;
            
        case 'available_rooms':
            // Get all available rooms
            $check_in = isset($_GET['check_in']) ? $_GET['check_in'] : null;
            $check_out = isset($_GET['check_out']) ? $_GET['check_out'] : null;
            $room_type = isset($_GET['room_type']) ? $_GET['room_type'] : null;
            $min_price = isset($_GET['min_price']) ? $_GET['min_price'] : null;
            $max_price = isset($_GET['max_price']) ? $_GET['max_price'] : null;
            
            $result = $checker->getAvailableRooms($check_in, $check_out, $room_type, $min_price, $max_price);
            $checker->sendResponse();
            break;
            
        case 'calendar':
            // Get availability calendar
            $room_id = isset($_GET['room_id']) ? $_GET['room_id'] : null;
            $year = isset($_GET['year']) ? $_GET['year'] : date('Y');
            $month = isset($_GET['month']) ? $_GET['month'] : date('m');
            
            $result = $checker->getAvailabilityCalendar($room_id, $year, $month);
            $checker->sendResponse();
            break;
            
        default:
            $checker->response['success'] = false;
            $checker->response['message'] = "Invalid action specified";
            $checker->sendResponse();
    }
    
} elseif($method == 'POST') {
    // Handle POST requests (bulk check)
    $input = json_decode(file_get_contents('php://input'), true);
    
    if(!$input) {
        $input = $_POST;
    }
    
    $action = isset($input['action']) ? $input['action'] : 'bulk';
    
    switch($action) {
        case 'bulk':
            $room_ids = isset($input['room_ids']) ? $input['room_ids'] : [];
            $check_in = isset($input['check_in']) ? $input['check_in'] : null;
            $check_out = isset($input['check_out']) ? $input['check_out'] : null;
            
            $result = $checker->checkBulkAvailability($room_ids, $check_in, $check_out);
            $checker->sendResponse();
            break;
            
        default:
            $checker->response['success'] = false;
            $checker->response['message'] = "Invalid action specified";
            $checker->sendResponse();
    }
    
} else {
    // Unsupported method
    $checker->response['success'] = false;
    $checker->response['message'] = "Method not supported";
    $checker->sendResponse();
}
?>