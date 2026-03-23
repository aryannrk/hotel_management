/**
 * Bookings API Client
 * Handles all booking-related API calls
 */

class BookingsAPI {
    constructor(baseUrl = '../api/get_bookings.php') {
        this.baseUrl = baseUrl;
    }
    
    /**
     * Get all bookings with filters
     */
    async getBookings(filters = {}, page = 1, limit = 20) {
        const params = new URLSearchParams({
            action: 'list',
            page: page,
            limit: limit,
            ...filters
        });
        
        try {
            const response = await fetch(`${this.baseUrl}?${params}`);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching bookings:', error);
            return {
                success: false,
                message: 'Network error',
                data: []
            };
        }
    }
    
    /**
     * Get single booking by ID
     */
    async getBookingById(id) {
        const params = new URLSearchParams({
            action: 'single',
            id: id
        });
        
        try {
            const response = await fetch(`${this.baseUrl}?${params}`);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching booking:', error);
            return {
                success: false,
                message: 'Network error'
            };
        }
    }
    
    /**
     * Get upcoming bookings
     */
    async getUpcomingBookings(days = 7) {
        const params = new URLSearchParams({
            action: 'upcoming',
            days: days
        });
        
        try {
            const response = await fetch(`${this.baseUrl}?${params}`);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching upcoming bookings:', error);
            return {
                success: false,
                message: 'Network error',
                data: []
            };
        }
    }
    
    /**
     * Get current bookings (checked-in)
     */
    async getCurrentBookings() {
        const params = new URLSearchParams({
            action: 'current'
        });
        
        try {
            const response = await fetch(`${this.baseUrl}?${params}`);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching current bookings:', error);
            return {
                success: false,
                message: 'Network error',
                data: []
            };
        }
    }
    
    /**
     * Get bookings by date range
     */
    async getBookingsByDateRange(startDate, endDate, status = null) {
        const params = new URLSearchParams({
            action: 'date_range',
            start_date: startDate,
            end_date: endDate
        });
        
        if (status) {
            params.append('status', status);
        }
        
        try {
            const response = await fetch(`${this.baseUrl}?${params}`);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching bookings by date range:', error);
            return {
                success: false,
                message: 'Network error',
                data: []
            };
        }
    }
    
    /**
     * Get booking statistics
     */
    async getBookingStatistics() {
        const params = new URLSearchParams({
            action: 'statistics'
        });
        
        try {
            const response = await fetch(`${this.baseUrl}?${params}`);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching booking statistics:', error);
            return {
                success: false,
                message: 'Network error'
            };
        }
    }
    
    /**
     * Bulk update booking status
     */
    async bulkUpdateStatus(bookingIds, status) {
        try {
            const response = await fetch(this.baseUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'bulk_status',
                    booking_ids: bookingIds,
                    status: status
                })
            });
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error updating bookings:', error);
            return {
                success: false,
                message: 'Network error'
            };
        }
    }
    
    /**
     * Display bookings in table
     */
    displayBookings(bookings, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        if (!bookings || bookings.length === 0) {
            container.innerHTML = '<tr><td colspan="10" class="text-center">No bookings found</td></tr>';
            return;
        }
        
        let html = '';
        bookings.forEach(booking => {
            const statusClass = this.getStatusClass(booking.booking_status);
            html += `
                <tr>
                    <td><strong>${booking.booking_number}</strong></td>
                    <td>
                        ${this.escapeHtml(booking.customer_name)}<br>
                        <small class="text-muted">${booking.customer_phone}</small>
                    </td>
                    <td>${booking.room_number}<br><small>${booking.room_type}</small></td>
                    <td>${this.formatDate(booking.check_in_date)}</td>
                    <td>${this.formatDate(booking.check_out_date)}</td>
                    <td>${booking.total_nights}</td>
                    <td>NPR ${this.formatNumber(booking.total_amount)}</td>
                    <td>
                        <span class="badge bg-${statusClass}">
                            <i class="${booking.status_label.icon}"></i>
                            ${booking.status_label.text}
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="viewBooking(${booking.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="editBooking(${booking.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
        
        container.innerHTML = html;
    }
    
    /**
     * Display booking statistics on dashboard
     */
    displayStatistics(stats, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        container.innerHTML = `
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">${stats.total_bookings}</div>
                        <div>Total Bookings</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">${stats.checked_in}</div>
                        <div>Checked In</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">${stats.today_checkins}</div>
                        <div>Today's Check-ins</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">NPR ${this.formatNumber(stats.monthly_revenue)}</div>
                        <div>Monthly Revenue</div>
                    </div>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="stat-card">
                        <div class="stat-number">${stats.occupancy_rate}%</div>
                        <div>Occupancy Rate (${stats.occupied_rooms}/${stats.total_rooms} rooms)</div>
                        <div class="progress mt-2">
                            <div class="progress-bar" style="width: ${stats.occupancy_rate}%"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card">
                        <div class="stat-number">${stats.upcoming_week}</div>
                        <div>Upcoming Bookings (Next 7 days)</div>
                    </div>
                </div>
            </div>
        `;
    }
    
    /**
     * Helper: Format date
     */
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }
    
    /**
     * Helper: Format number
     */
    formatNumber(num) {
        return parseFloat(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    
    /**
     * Helper: Escape HTML
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    /**
     * Helper: Get status class for badge
     */
    getStatusClass(status) {
        const classes = {
            'confirmed': 'warning',
            'checked_in': 'success',
            'checked_out': 'info',
            'cancelled': 'danger'
        };
        return classes[status] || 'secondary';
    }
}

// Create global instance
const bookingsAPI = new BookingsAPI();

// Example usage in dashboard
document.addEventListener('DOMContentLoaded', async function() {
    // Load booking statistics
    const stats = await bookingsAPI.getBookingStatistics();
    if (stats.success) {
        bookingsAPI.displayStatistics(stats.data, 'bookingStats');
    }
    
    // Load upcoming bookings
    const upcoming = await bookingsAPI.getUpcomingBookings(7);
    if (upcoming.success) {
        bookingsAPI.displayBookings(upcoming.data, 'upcomingBookings');
    }
    
    // Load current bookings
    const current = await bookingsAPI.getCurrentBookings();
    if (current.success) {
        bookingsAPI.displayBookings(current.data, 'currentBookings');
    }
});