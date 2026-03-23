/**
 * Room Availability Checker JavaScript Module
 * Handles real-time availability checking and display
 */

class AvailabilityChecker {
    constructor(apiUrl = '../api/check_availability.php') {
        this.apiUrl = apiUrl;
    }
    
    /**
     * Check if a specific room is available
     */
    async checkRoomAvailability(roomId, checkIn, checkOut, excludeBooking = null) {
        let url = `${this.apiUrl}?action=check_room&room_id=${roomId}&check_in=${checkIn}&check_out=${checkOut}`;
        if (excludeBooking) {
            url += `&exclude_booking=${excludeBooking}`;
        }
        
        try {
            const response = await fetch(url);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error checking availability:', error);
            return {
                success: false,
                message: 'Network error',
                errors: [error.message]
            };
        }
    }
    
    /**
     * Get all available rooms
     */
    async getAvailableRooms(checkIn, checkOut, filters = {}) {
        let url = `${this.apiUrl}?action=available_rooms&check_in=${checkIn}&check_out=${checkOut}`;
        
        if (filters.room_type && filters.room_type !== 'all') {
            url += `&room_type=${filters.room_type}`;
        }
        if (filters.min_price) {
            url += `&min_price=${filters.min_price}`;
        }
        if (filters.max_price) {
            url += `&max_price=${filters.max_price}`;
        }
        
        try {
            const response = await fetch(url);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching available rooms:', error);
            return {
                success: false,
                message: 'Network error',
                errors: [error.message]
            };
        }
    }
    
    /**
     * Get availability calendar for a room
     */
    async getAvailabilityCalendar(roomId, year, month) {
        const url = `${this.apiUrl}?action=calendar&room_id=${roomId}&year=${year}&month=${month}`;
        
        try {
            const response = await fetch(url);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching calendar:', error);
            return {
                success: false,
                message: 'Network error',
                errors: [error.message]
            };
        }
    }
    
    /**
     * Check bulk availability for multiple rooms
     */
    async checkBulkAvailability(roomIds, checkIn, checkOut) {
        try {
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'bulk',
                    room_ids: roomIds,
                    check_in: checkIn,
                    check_out: checkOut
                })
            });
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error checking bulk availability:', error);
            return {
                success: false,
                message: 'Network error',
                errors: [error.message]
            };
        }
    }
    
    /**
     * Display availability result in UI
     */
    displayAvailabilityResult(result, elementId) {
        const container = document.getElementById(elementId);
        if (!container) return;
        
        if (result.success) {
            const data = result.data;
            if (data.is_available) {
                container.innerHTML = `
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Room Available!</strong><br>
                        Room ${data.room_number} (${data.room_type})<br>
                        Price: NPR ${data.price_per_night}/night<br>
                        Total: NPR ${data.total_cost} for ${data.nights} nights
                    </div>
                `;
            } else {
                container.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle"></i>
                        <strong>Room Not Available!</strong><br>
                        This room is already booked for the selected dates.<br>
                        ${data.conflicts ? `Conflicting bookings: ${data.conflicts.count}` : ''}
                    </div>
                `;
            }
        } else {
            container.innerHTML = `
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Error:</strong> ${result.message}
                </div>
            `;
        }
    }
    
    /**
     * Display available rooms in a grid
     */
    displayAvailableRooms(result, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        if (result.success && result.data.rooms.length > 0) {
            let html = '<div class="row">';
            result.data.rooms.forEach(room => {
                html += `
                    <div class="col-md-4 mb-3">
                        <div class="card room-card">
                            <div class="card-body">
                                <h5 class="card-title">Room ${room.room_number}</h5>
                                <h6 class="card-subtitle mb-2 text-muted">${room.room_type.charAt(0).toUpperCase() + room.room_type.slice(1)}</h6>
                                <p class="card-text">
                                    <i class="fas fa-users"></i> Capacity: ${room.capacity}<br>
                                    <i class="fas fa-dollar-sign"></i> Price: NPR ${room.price_per_night}/night<br>
                                    <i class="fas fa-calendar"></i> Total: NPR ${room.total_cost} for ${room.nights} nights
                                </p>
                                <button class="btn btn-primary btn-sm" onclick="selectRoom(${room.id})">
                                    <i class="fas fa-check"></i> Select Room
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No rooms available for the selected dates.
                </div>
            `;
        }
    }
    
    /**
     * Display availability calendar
     */
    displayCalendar(result, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        if (result.success) {
            const data = result.data;
            let html = `
                <h5>Room ${data.room.room_number} - ${data.month_name} ${data.year}</h5>
                <div class="calendar-grid">
                    <div class="calendar-header">
                        <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                    </div>
                    <div class="calendar-body">
            `;
            
            // Add empty cells for first week
            for (let i = 0; i < data.first_day; i++) {
                html += '<div class="calendar-day empty"></div>';
            }
            
            // Add days
            data.calendar.forEach(day => {
                const bookedClass = day.is_booked ? 'booked' : 'available';
                html += `
                    <div class="calendar-day ${bookedClass}" data-date="${day.date}">
                        <span class="day-number">${day.day}</span>
                        ${day.is_booked ? '<span class="booked-badge">Booked</span>' : ''}
                    </div>
                `;
            });
            
            html += '</div></div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
        }
    }
}

// Create global instance
const availabilityChecker = new AvailabilityChecker();

// Example usage in booking form
document.addEventListener('DOMContentLoaded', function() {
    // Check availability when dates change
    const checkInDate = document.getElementById('check_in_date');
    const checkOutDate = document.getElementById('check_out_date');
    const roomSelect = document.getElementById('roomSelect');
    const availabilityResult = document.getElementById('availabilityResult');
    
    if (checkInDate && checkOutDate && roomSelect) {
        async function checkAvailability() {
            const checkIn = checkInDate.value;
            const checkOut = checkOutDate.value;
            const roomId = roomSelect.value;
            const excludeBooking = document.getElementById('booking_id')?.value;
            
            if (checkIn && checkOut && roomId) {
                const result = await availabilityChecker.checkRoomAvailability(
                    roomId, checkIn, checkOut, excludeBooking
                );
                availabilityChecker.displayAvailabilityResult(result, 'availabilityResult');
            }
        }
        
        checkInDate.addEventListener('change', checkAvailability);
        checkOutDate.addEventListener('change', checkAvailability);
        roomSelect.addEventListener('change', checkAvailability);
    }
});