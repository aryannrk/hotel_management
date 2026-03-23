<?php
session_start();
// No login required - this is the public facing page
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Management System - Book Your Stay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.9), rgba(26, 26, 46, 0.9)), 
                        url('https://images.unsplash.com/photo-1566073771259-6a8506099945') center/cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
        }
        
        .hero-content {
            color: white;
            text-align: center;
            width: 100%;
        }
        
        .hero h1 {
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 20px;
            animation: fadeInUp 1s ease;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 40px;
            animation: fadeInUp 1s ease 0.2s;
            opacity: 0;
            animation-fill-mode: forwards;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Booking Form */
        .booking-form {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 40px;
            max-width: 900px;
            margin: 0 auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            animation: fadeInUp 1s ease 0.4s;
            opacity: 0;
            animation-fill-mode: forwards;
        }
        
        .booking-form h3 {
            color: var(--secondary-color);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(196,154,108,0.1);
        }
        
        .btn-book-now {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 15px 40px;
            color: white;
            font-size: 18px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-book-now:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        /* Room Features */
        .features {
            padding: 80px 0;
            background: #f8f9fa;
        }
        
        .feature-card {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            margin-bottom: 30px;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
        }
        
        .feature-card i {
            font-size: 50px;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        /* Room Types */
        .room-types {
            padding: 80px 0;
        }
        
        .room-type-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            margin-bottom: 30px;
        }
        
        .room-type-card:hover {
            transform: translateY(-10px);
        }
        
        .room-type-image {
            height: 250px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .room-type-image i {
            font-size: 80px;
            color: white;
        }
        
        .room-type-info {
            padding: 20px;
        }
        
        .room-price {
            font-size: 28px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            .booking-form {
                padding: 20px;
                margin: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <div class="hero">
        <div class="hero-content">
            <div class="container">
                <h1>Welcome to Hotel Delta</h1>
                <p>Experience luxury and comfort at its finest. Book your stay with us today!</p>
                
                <!-- Quick Booking Form -->
                <div class="booking-form">
                    <h3><i class="fas fa-calendar-check"></i> Check Availability & Book Now</h3>
                    <form action="search_rooms.php" method="GET">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-alt"></i> Check-in Date</label>
                                    <input type="date" name="check_in" class="form-control" required 
                                           min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-alt"></i> Check-out Date</label>
                                    <input type="date" name="check_out" class="form-control" required 
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" 
                                           value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-users"></i> Guests</label>
                                    <select name="guests" class="form-control">
                                        <option value="1">1 Guest</option>
                                        <option value="2" selected>2 Guests</option>
                                        <option value="3">3 Guests</option>
                                        <option value="4">4 Guests</option>
                                        <option value="5">5 Guests</option>
                                        <option value="6">6 Guests</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn-book-now">
                            <i class="fas fa-search"></i> Check Availability
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Features Section -->
    <div class="features">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Us?</h2>
            <div class="row">
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-wifi"></i>
                        <h4>Free WiFi</h4>
                        <p>High-speed internet access throughout the hotel</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-utensils"></i>
                        <h4>Restaurant & Bar</h4>
                        <p>Delicious meals and refreshing drinks</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-swimming-pool"></i>
                        <h4>Swimming Pool</h4>
                        <p>Relax and unwind in our pool</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-dumbbell"></i>
                        <h4>Fitness Center</h4>
                        <p>Stay fit with modern equipment</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-parking"></i>
                        <h4>Free Parking</h4>
                        <p>Secure parking for your vehicle</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-concierge-bell"></i>
                        <h4>24/7 Service</h4>
                        <p>Round-the-clock room service</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Room Types Section -->
    <div class="room-types">
        <div class="container">
            <h2 class="text-center mb-5">Our Rooms</h2>
            <div class="row">
                <div class="col-md-3">
                    <div class="room-type-card">
                        <div class="room-type-image">
                            <i class="fas fa-bed"></i>
                        </div>
                        <div class="room-type-info">
                            <h4>Standard Room</h4>
                            <p>Comfortable room with basic amenities</p>
                            <div class="room-price">NPR 2,500<small>/night</small></div>
                            <a href="room_details.php?type=standard" class="btn btn-outline-primary mt-2">View Details</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="room-type-card">
                        <div class="room-type-image">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="room-type-info">
                            <h4>Deluxe Room</h4>
                            <p>Spacious room with premium amenities</p>
                            <div class="room-price">NPR 4,500<small>/night</small></div>
                            <a href="room_details.php?type=deluxe" class="btn btn-outline-primary mt-2">View Details</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="room-type-card">
                        <div class="room-type-image">
                            <i class="fas fa-crown"></i>
                        </div>
                        <div class="room-type-info">
                            <h4>Suite</h4>
                            <p>Luxury suite with separate living area</p>
                            <div class="room-price">NPR 8,500<small>/night</small></div>
                            <a href="room_details.php?type=suite" class="btn btn-outline-primary mt-2">View Details</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="room-type-card">
                        <div class="room-type-image">
                            <i class="fas fa-gem"></i>
                        </div>
                        <div class="room-type-info">
                            <h4>Presidential Suite</h4>
                            <p>Ultimate luxury experience</p>
                            <div class="room-price">NPR 15,000<small>/night</small></div>
                            <a href="room_details.php?type=presidential" class="btn btn-outline-primary mt-2">View Details</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum check-out date based on check-in
        $('input[name="check_in"]').change(function() {
            var checkIn = $(this).val();
            var checkOut = $('input[name="check_out"]');
            checkOut.attr('min', checkIn);
            if(checkOut.val() <= checkIn) {
                var nextDay = new Date(checkIn);
                nextDay.setDate(nextDay.getDate() + 1);
                checkOut.val(nextDay.toISOString().split('T')[0]);
            }
        });
    </script>
</body>
</html>