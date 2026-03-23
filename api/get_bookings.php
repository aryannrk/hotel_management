<?php
/**
 * Hotel Management System - Get Bookings API
 * This file handles retrieving bookings data with various filters and pagination
 */

// Allow cross-origin requests for API
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Include database configuration
require_once '../config/database.php';

class BookingAPI {
    private $db;
    private $response;
    
    public function __construct($db) {
        $this->db = $db;
        $this->response = [
            'success' => false,
            'message' => '',
            'data' => [],
            'pagination' => [],
            'summary' => []
        ];
    }
    
    /**
     * Get all bookings with filters
     */
    public function getBookings($filters = [], $page = 1, $limit = 20) {
        $conditions = [];
        $params = [];
        
        // Apply filters
        if(isset($filters['booking_id']) && !empty($filters['booking_id'])) {
            $conditions[] = "b.id = :booking_id";
            $params[':booking_id'] = $filters['booking_id'];
        }
        
        if(isset($filters['booking_number']) && !empty($filters['booking_number'])) {
            $conditions[] = "b.booking_number LIKE :booking_number";
            $params[':booking_number'] = '%' . $filters['booking_number'] . '%';
        }
        
        if(isset($filters['customer_id']) && !empty($filters['customer_id'])) {
            $conditions[] = "b.customer_id = :customer_id";
            $params[':customer_id'] = $filters['customer_id'];
        }
        
        if(isset($filters['customer_name']) && !empty($filters['customer_name'])) {
            $conditions[] = "c.full_name LIKE :customer_name";
            $params[':customer_name'] = '%' . $filters['customer_name'] . '%';
        }
        
        if(isset($filters['customer_phone']) && !empty($filters['customer_phone'])) {
            $conditions[] = "c.phone LIKE :customer_phone";
            $params[':customer_phone'] = '%' . $filters['customer_phone'] . '%';
        }
        
        if(isset($filters['room_id']) && !empty($filters['room_id'])) {
            $conditions[] = "b.room_id = :room_id";
            $params[':room_id'] = $filters['room_id'];
        }
        
        if(isset($filters['room_number']) && !empty($filters['room_number'])) {
            $conditions[] = "r.room_number LIKE :room_number";
            $params[':room_number'] = '%' . $filters['room_number'] . '%';
        }
        
        if(isset($filters['room_type']) && !empty($filters['room_type'])) {
            $conditions[] = "r.room_type = :room_type";
            $params[':room_type'] = $filters['room_type'];
        }
        
        if(isset($filters['booking_status']) && !empty($filters['booking_status'])) {
            $conditions[] = "b.booking_status = :booking_status";
            $params[':booking_status'] = $filters['booking_status'];
        }
        
        if(isset($filters['check_in_from']) && !empty($filters['check_in_from'])) {
            $conditions[] = "b.check_in_date >= :check_in_from";
            $params[':check_in_from'] = $filters['check_in_from'];
        }
        
        if(isset($filters['check_in_to']) && !empty($filters['check_in_to'])) {
            $conditions[] = "b.check_in_date <= :check_in_to";
            $params[':check_in_to'] = $filters['check_in_to'];
        }
        
        if(isset($filters['check_out_from']) && !empty($filters['check_out_from'])) {
            $conditions[] = "b.check_out_date >= :check_out_from";
            $params[':check_out_from'] = $filters['check_out_from'];
        }
        
        if(isset($filters['check_out_to']) && !empty($filters['check_out_to'])) {
            $conditions[] = "b.check_out_date <= :check_out_to";
            $params[':check_out_to'] = $filters['check_out_to'];
        }
        
        if(isset($filters['booking_date_from']) && !empty($filters['booking_date_from'])) {
            $conditions[] = "DATE(b.booking_date) >= :booking_date_from";
            $params[':booking_date_from'] = $filters['booking_date_from'];
        }
        
        if(isset($filters['booking_date_to']) && !empty($filters['booking_date_to'])) {
            $conditions[] = "DATE(b.booking_date) <= :booking_date_to";
            $params[':booking_date_to'] = $filters['booking_date_to'];
        }
        
        if(isset($filters['min_amount']) && !empty($filters['min_amount'])) {
            $conditions[] = "b.total_amount >= :min_amount";
            $params[':min_amount'] = $filters['min_amount'];
        }
        
        if(isset($filters['max_amount']) && !empty($filters['max_amount'])) {
            $conditions[] = "b.total_amount <= :max_amount";
            $params[':max_amount'] = $filters['max_amount'];
        }
        
        if(isset($filters['created_by']) && !empty($filters['created_by'])) {
            $conditions[] = "b.created_by = :created_by";
            $params[':created_by'] = $filters['created_by'];
        }
        
        $where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
        
        // Get total count for pagination
        $count_query = "SELECT COUNT(DISTINCT b.id) as total 
                        FROM bookings b
                        JOIN customers c ON b.customer_id = c.id
                        JOIN rooms r ON b.room_id = r.id
                        $where_clause";
        
        $count_stmt = $this->db->prepare($count_query);
        foreach($params as $key => $value) {
            $count_stmt->bindValue($key, $value);
        }
        $count_stmt->execute();
        $total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Calculate pagination
        $offset = ($page - 1) * $limit;
        $total_pages = ceil($total_records / $limit);
        
        // Get booking data
        $query = "SELECT 
                    b.id,
                    b.booking_number,
                    b.check_in_date,
                    b.check_out_date,
                    b.total_nights,
                    b.total_amount,
                    b.advance_payment,
                    b.booking_status,
                    b.special_requests,
                    b.booking_date,
                    b.created_by,
                    c.id as customer_id,
                    c.full_name as customer_name,
                    c.phone as customer_phone,
                    c.email as customer_email,
                    c.address as customer_address,
                    r.id as room_id,
                    r.room_number,
                    r.room_type,
                    r.price_per_night,
                    r.capacity as room_capacity,
                    u.full_name as created_by_name
                  FROM bookings b
                  JOIN customers c ON b.customer_id = c.id
                  JOIN rooms r ON b.room_id = r.id
                  LEFT JOIN users u ON b.created_by = u.id
                  $where_clause
                  ORDER BY b.booking_date DESC, b.id DESC
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($query);
        
        // Bind all parameters
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate balance due for each booking
        foreach($bookings as &$booking) {
            $booking['balance_due'] = $booking['total_amount'] - $booking['advance_payment'];
            
            // Get payment summary
            $payment_query = "SELECT 
                                COUNT(*) as payment_count,
                                SUM(amount) as total_paid
                              FROM payments 
                              WHERE booking_id = :booking_id 
                              AND status = 'completed'";
            $payment_stmt = $this->db->prepare($payment_query);
            $payment_stmt->bindParam(':booking_id', $booking['id']);
            $payment_stmt->execute();
            $payment_summary = $payment_stmt->fetch(PDO::FETCH_ASSOC);
            
            $booking['payments'] = [
                'count' => $payment_summary['payment_count'],
                'total_paid' => $payment_summary['total_paid']
            ];
            
            // Add status label
            $booking['status_label'] = $this->getStatusLabel($booking['booking_status']);
        }
        
        // Get summary statistics
        $summary_query = "SELECT 
                            COUNT(*) as total_bookings,
                            SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                            SUM(CASE WHEN booking_status = 'checked_in' THEN 1 ELSE 0 END) as checked_in,
                            SUM(CASE WHEN booking_status = 'checked_out' THEN 1 ELSE 0 END) as checked_out,
                            SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                            SUM(total_amount) as total_revenue,
                            SUM(advance_payment) as total_advance,
                            AVG(total_nights) as avg_stay,
                            AVG(total_amount) as avg_booking_value
                          FROM bookings b
                          $where_clause";
        
        $summary_stmt = $this->db->prepare($summary_query);
        foreach($params as $key => $value) {
            $summary_stmt->bindValue($key, $value);
        }
        $summary_stmt->execute();
        $summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);
        
        $this->response['success'] = true;
        $this->response['message'] = "Successfully retrieved " . count($bookings) . " bookings";
        $this->response['data'] = $bookings;
        $this->response['pagination'] = [
            'current_page' => (int)$page,
            'per_page' => (int)$limit,
            'total_records' => (int)$total_records,
            'total_pages' => (int)$total_pages,
            'has_next' => $page < $total_pages,
            'has_previous' => $page > 1
        ];
        $this->response['summary'] = [
            'total_bookings' => (int)$summary['total_bookings'],
            'confirmed' => (int)$summary['confirmed'],
            'checked_in' => (int)$summary['checked_in'],
            'checked_out' => (int)$summary['checked_out'],
            'cancelled' => (int)$summary['cancelled'],
            'total_revenue' => (float)$summary['total_revenue'],
            'total_advance' => (float)$summary['total_advance'],
            'avg_stay' => round($summary['avg_stay'], 1),
            'avg_booking_value' => round($summary['avg_booking_value'], 2)
        ];
        
        return $this->response;
    }
    
    /**
     * Get single booking by ID
     */
    public function getBookingById($id) {
        $filters = ['booking_id' => $id];
        $result = $this->getBookings($filters, 1, 1);
        
        if(!empty($result['data'])) {
            $booking = $result['data'][0];
            
            // Get all payments for this booking
            $payment_query = "SELECT * FROM payments 
                              WHERE booking_id = :booking_id 
                              ORDER BY payment_date DESC";
            $payment_stmt = $this->db->prepare($payment_query);
            $payment_stmt->bindParam(':booking_id', $id);
            $payment_stmt->execute();
            $booking['payments_list'] = $payment_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get invoice if exists
            $invoice_query = "SELECT * FROM invoices WHERE booking_id = :booking_id";
            $invoice_stmt = $this->db->prepare($invoice_query);
            $invoice_stmt->bindParam(':booking_id', $id);
            $invoice_stmt->execute();
            $booking['invoice'] = $invoice_stmt->fetch(PDO::FETCH_ASSOC);
            
            $this->response['success'] = true;
            $this->response['message'] = "Booking found";
            $this->response['data'] = $booking;
        } else {
            $this->response['success'] = false;
            $this->response['message'] = "Booking not found";
        }
        
        return $this->response;
    }
    
    /**
     * Get upcoming bookings (check-ins in next X days)
     */
    public function getUpcomingBookings($days = 7) {
        $today = date('Y-m-d');
        $future_date = date('Y-m-d', strtotime("+$days days"));
        
        $query = "SELECT 
                    b.*,
                    c.full_name as customer_name,
                    c.phone as customer_phone,
                    r.room_number,
                    r.room_type
                  FROM bookings b
                  JOIN customers c ON b.customer_id = c.id
                  JOIN rooms r ON b.room_id = r.id
                  WHERE b.booking_status = 'confirmed'
                    AND b.check_in_date BETWEEN :today AND :future_date
                  ORDER BY b.check_in_date ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':today', $today);
        $stmt->bindParam(':future_date', $future_date);
        $stmt->execute();
        
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $this->response['success'] = true;
        $this->response['message'] = "Found " . count($bookings) . " upcoming bookings";
        $this->response['data'] = $bookings;
        
        return $this->response;
    }
    
    /**
     * Get current bookings (checked-in guests)
     */
    public function getCurrentBookings() {
        $today = date('Y-m-d');
        
        $query = "SELECT 
                    b.*,
                    c.full_name as customer_name,
                    c.phone as customer_phone,
                    r.room_number,
                    r.room_type
                  FROM bookings b
                  JOIN customers c ON b.customer_id = c.id
                  JOIN rooms r ON b.room_id = r.id
                  WHERE b.booking_status = 'checked_in'
                  ORDER BY b.check_out_date ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $this->response['success'] = true;
        $this->response['message'] = "Found " . count($bookings) . " current bookings";
        $this->response['data'] = $bookings;
        
        return $this->response;
    }
    
    /**
     * Get bookings by date range
     */
    public function getBookingsByDateRange($start_date, $end_date, $status = null) {
        $conditions = ["b.check_in_date <= :end_date AND b.check_out_date >= :start_date"];
        $params = [
            ':start_date' => $start_date,
            ':end_date' => $end_date
        ];
        
        if($status && $status != 'all') {
            $conditions[] = "b.booking_status = :status";
            $params[':status'] = $status;
        }
        
        $where_clause = "WHERE " . implode(" AND ", $conditions);
        
        $query = "SELECT 
                    b.*,
                    c.full_name as customer_name,
                    c.phone as customer_phone,
                    r.room_number,
                    r.room_type
                  FROM bookings b
                  JOIN customers c ON b.customer_id = c.id
                  JOIN rooms r ON b.room_id = r.id
                  $where_clause
                  ORDER BY b.check_in_date ASC";
        
        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $this->response['success'] = true;
        $this->response['message'] = "Found " . count($bookings) . " bookings";
        $this->response['data'] = $bookings;
        
        return $this->response;
    }
    
    /**
     * Get booking statistics for dashboard
     */
    public function getBookingStatistics() {
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $end_of_week = date('Y-m-d', strtotime('+7 days'));
        $end_of_month = date('Y-m-t');
        
        $query = "SELECT 
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN booking_status = 'checked_in' THEN 1 ELSE 0 END) as checked_in,
                    SUM(CASE WHEN booking_status = 'checked_out' THEN 1 ELSE 0 END) as checked_out,
                    SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN check_in_date = :today AND booking_status = 'confirmed' THEN 1 ELSE 0 END) as today_checkins,
                    SUM(CASE WHEN check_out_date = :today AND booking_status = 'checked_in' THEN 1 ELSE 0 END) as today_checkouts,
                    SUM(CASE WHEN check_in_date BETWEEN :tomorrow AND :end_of_week AND booking_status = 'confirmed' THEN 1 ELSE 0 END) as upcoming_week,
                    SUM(CASE WHEN booking_status IN ('confirmed', 'checked_in') AND check_in_date <= :end_of_month THEN 1 ELSE 0 END) as month_bookings,
                    SUM(total_amount) as total_revenue,
                    SUM(CASE WHEN MONTH(booking_date) = MONTH(CURRENT_DATE()) THEN total_amount ELSE 0 END) as monthly_revenue,
                    SUM(CASE WHEN MONTH(booking_date) = MONTH(CURRENT_DATE()) AND DAY(booking_date) <= DAY(CURRENT_DATE()) THEN total_amount ELSE 0 END) as monthly_revenue_to_date
                  FROM bookings";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':today', $today);
        $stmt->bindParam(':tomorrow', $tomorrow);
        $stmt->bindParam(':end_of_week', $end_of_week);
        $stmt->bindParam(':end_of_month', $end_of_month);
        $stmt->execute();
        
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get occupancy rate
        $room_query = "SELECT COUNT(*) as total_rooms FROM rooms WHERE status = 'available'";
        $room_stmt = $this->db->prepare($room_query);
        $room_stmt->execute();
        $total_rooms = $room_stmt->fetch(PDO::FETCH_ASSOC)['total_rooms'];
        
        $occupied_rooms = $stats['checked_in'];
        $occupancy_rate = $total_rooms > 0 ? ($occupied_rooms / $total_rooms) * 100 : 0;
        
        $this->response['success'] = true;
        $this->response['data'] = [
            'total_bookings' => (int)$stats['total_bookings'],
            'confirmed' => (int)$stats['confirmed'],
            'checked_in' => (int)$stats['checked_in'],
            'checked_out' => (int)$stats['checked_out'],
            'cancelled' => (int)$stats['cancelled'],
            'today_checkins' => (int)$stats['today_checkins'],
            'today_checkouts' => (int)$stats['today_checkouts'],
            'upcoming_week' => (int)$stats['upcoming_week'],
            'month_bookings' => (int)$stats['month_bookings'],
            'total_revenue' => (float)$stats['total_revenue'],
            'monthly_revenue' => (float)$stats['monthly_revenue'],
            'monthly_revenue_to_date' => (float)$stats['monthly_revenue_to_date'],
            'occupancy_rate' => round($occupancy_rate, 1),
            'total_rooms' => (int)$total_rooms,
            'occupied_rooms' => (int)$occupied_rooms
        ];
        
        return $this->response;
    }
    
    /**
     * Get status label for booking status
     */
    private function getStatusLabel($status) {
        $labels = [
            'confirmed' => ['text' => 'Confirmed', 'class' => 'warning', 'icon' => 'fas fa-check-circle'],
            'checked_in' => ['text' => 'Checked In', 'class' => 'success', 'icon' => 'fas fa-sign-in-alt'],
            'checked_out' => ['text' => 'Checked Out', 'class' => 'info', 'icon' => 'fas fa-sign-out-alt'],
            'cancelled' => ['text' => 'Cancelled', 'class' => 'danger', 'icon' => 'fas fa-times-circle']
        ];
        
        return isset($labels[$status]) ? $labels[$status] : ['text' => ucfirst($status), 'class' => 'secondary', 'icon' => 'fas fa-question-circle'];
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

// Create booking API instance
$bookingAPI = new BookingAPI($db);

// Handle request
$method = $_SERVER['REQUEST_METHOD'];

if($method == 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    
    switch($action) {
        case 'list':
            // Get all bookings with filters
            $filters = [];
            $filter_fields = ['booking_id', 'booking_number', 'customer_id', 'customer_name', 'customer_phone', 
                             'room_id', 'room_number', 'room_type', 'booking_status', 'check_in_from', 'check_in_to',
                             'check_out_from', 'check_out_to', 'booking_date_from', 'booking_date_to', 
                             'min_amount', 'max_amount', 'created_by'];
            
            foreach($filter_fields as $field) {
                if(isset($_GET[$field]) && !empty($_GET[$field])) {
                    $filters[$field] = $_GET[$field];
                }
            }
            
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
            
            $result = $bookingAPI->getBookings($filters, $page, $limit);
            $bookingAPI->sendResponse();
            break;
            
        case 'single':
            // Get single booking by ID
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            if($id > 0) {
                $result = $bookingAPI->getBookingById($id);
            } else {
                $bookingAPI->response['success'] = false;
                $bookingAPI->response['message'] = "Invalid booking ID";
            }
            $bookingAPI->sendResponse();
            break;
            
        case 'upcoming':
            // Get upcoming bookings
            $days = isset($_GET['days']) ? (int)$_GET['days'] : 7;
            $result = $bookingAPI->getUpcomingBookings($days);
            $bookingAPI->sendResponse();
            break;
            
        case 'current':
            // Get current bookings (checked-in)
            $result = $bookingAPI->getCurrentBookings();
            $bookingAPI->sendResponse();
            break;
            
        case 'date_range':
            // Get bookings by date range
            $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : null;
            $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : null;
            $status = isset($_GET['status']) ? $_GET['status'] : null;
            
            if($start_date && $end_date) {
                $result = $bookingAPI->getBookingsByDateRange($start_date, $end_date, $status);
            } else {
                $bookingAPI->response['success'] = false;
                $bookingAPI->response['message'] = "Start date and end date are required";
            }
            $bookingAPI->sendResponse();
            break;
            
        case 'statistics':
            // Get booking statistics for dashboard
            $result = $bookingAPI->getBookingStatistics();
            $bookingAPI->sendResponse();
            break;
            
        default:
            $bookingAPI->response['success'] = false;
            $bookingAPI->response['message'] = "Invalid action specified";
            $bookingAPI->sendResponse();
    }
    
} elseif($method == 'POST') {
    // Handle POST requests (bulk operations)
    $input = json_decode(file_get_contents('php://input'), true);
    
    if(!$input) {
        $input = $_POST;
    }
    
    $action = isset($input['action']) ? $input['action'] : 'list';
    
    switch($action) {
        case 'bulk_status':
            // Update multiple bookings status
            $booking_ids = isset($input['booking_ids']) ? $input['booking_ids'] : [];
            $new_status = isset($input['status']) ? $input['status'] : null;
            
            if(!empty($booking_ids) && $new_status) {
                $updated = 0;
                $failed = 0;
                
                foreach($booking_ids as $id) {
                    $query = "UPDATE bookings SET booking_status = :status WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':status', $new_status);
                    $stmt->bindParam(':id', $id);
                    if($stmt->execute()) {
                        $updated++;
                    } else {
                        $failed++;
                    }
                }
                
                $bookingAPI->response['success'] = true;
                $bookingAPI->response['message'] = "Updated $updated bookings, $failed failed";
                $bookingAPI->response['data'] = [
                    'updated' => $updated,
                    'failed' => $failed
                ];
            } else {
                $bookingAPI->response['success'] = false;
                $bookingAPI->response['message'] = "Booking IDs and status are required";
            }
            $bookingAPI->sendResponse();
            break;
            
        default:
            $bookingAPI->response['success'] = false;
            $bookingAPI->response['message'] = "Invalid action specified";
            $bookingAPI->sendResponse();
    }
    
} else {
    // Unsupported method
    $bookingAPI->response['success'] = false;
    $bookingAPI->response['message'] = "Method not supported";
    $bookingAPI->sendResponse();
}
?>