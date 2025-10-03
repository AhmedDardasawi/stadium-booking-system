<?php
require_once 'Database.php';

class Booking {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Check if a time slot is available for booking
     *
     * @param int $stadium_id
     * @param string $booking_date
     * @param string $start_time
     * @param string $end_time
     * @return bool
     */
    public function checkTimeAvailability($stadium_id, $booking_date, $start_time, $end_time) {
        try {
            $query = "SELECT COUNT(*) as count FROM bookings
                     WHERE stadium_id = :stadium_id
                     AND booking_date = :booking_date
                     AND status IN ('pending', 'confirmed')
                     AND (
                         (start_time <= :start_time AND end_time > :start_time) OR
                         (start_time < :end_time AND end_time >= :end_time) OR
                         (start_time >= :start_time AND end_time <= :end_time)
                     )";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':stadium_id', $stadium_id, PDO::PARAM_INT);
            $stmt->bindParam(':booking_date', $booking_date);
            $stmt->bindParam(':start_time', $start_time);
            $stmt->bindParam(':end_time', $end_time);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] == 0;
        } catch (PDOException $e) {
            error_log("Error checking time availability: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a new booking
     *
     * @param array $booking_data
     * @return bool
     */
    public function createBooking($booking_data) {
        try {
            $query = "INSERT INTO bookings (
                        user_id, stadium_id, sport_type, booking_date, booking_date_hijri,
                        start_time, end_time, duration, total_amount,
                        payment_method, payment_proof, customer_notes
                      ) VALUES (
                        :user_id, :stadium_id, :sport_type, :booking_date, :booking_date_hijri,
                        :start_time, :end_time, :duration, :total_amount,
                        :payment_method, :payment_proof, :customer_notes
                      )";

            $stmt = $this->db->prepare($query);

            $stmt->bindParam(':user_id', $booking_data['user_id'], PDO::PARAM_INT);
            $stmt->bindParam(':stadium_id', $booking_data['stadium_id'], PDO::PARAM_INT);
            $stmt->bindParam(':sport_type', $booking_data['sport_type']);
            $stmt->bindParam(':booking_date', $booking_data['booking_date']);
            $stmt->bindParam(':booking_date_hijri', $booking_data['booking_date_hijri']);
            $stmt->bindParam(':start_time', $booking_data['start_time']);
            $stmt->bindParam(':end_time', $booking_data['end_time']);
            $stmt->bindParam(':duration', $booking_data['duration'], PDO::PARAM_INT);
            $stmt->bindParam(':total_amount', $booking_data['total_amount']);
            $stmt->bindParam(':payment_method', $booking_data['payment_method']);
            $stmt->bindParam(':payment_proof', $booking_data['payment_proof']);
            $stmt->bindParam(':customer_notes', $booking_data['customer_notes']);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error creating booking: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get bookings for a user
     *
     * @param int $user_id
     * @param string $status Optional status filter
     * @return array
     */
    public function getUserBookings($user_id, $status = null) {
        try {
            $query = "SELECT b.*, s.name_ar, s.name_en, s.location_ar, s.location_en, s.price_per_hour
                     FROM bookings b
                     JOIN stadiums s ON b.stadium_id = s.id
                     WHERE b.user_id = :user_id";

            if ($status) {
                $query .= " AND b.status = :status";
            }

            $query .= " ORDER BY b.created_at DESC";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);

            if ($status) {
                $stmt->bindParam(':status', $status);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting user bookings: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get booking by ID
     *
     * @param int $booking_id
     * @param int $user_id Optional user ID for security
     * @return array|null
     */
    public function getBookingById($booking_id, $user_id = null) {
        try {
            $query = "SELECT b.*, s.name_ar, s.name_en, s.location_ar, s.location_en, s.price_per_hour
                     FROM bookings b
                     JOIN stadiums s ON b.stadium_id = s.id
                     WHERE b.id = :booking_id";

            if ($user_id) {
                $query .= " AND b.user_id = :user_id";
            }

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);

            if ($user_id) {
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting booking: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update booking status
     *
     * @param int $booking_id
     * @param string $status
     * @param string $admin_notes Optional admin notes
     * @return bool
     */
    public function updateBookingStatus($booking_id, $status, $admin_notes = null) {
        try {
            $query = "UPDATE bookings SET status = :status, updated_at = CURRENT_TIMESTAMP";

            if ($admin_notes) {
                $query .= ", admin_notes = :admin_notes";
            }

            $query .= " WHERE id = :booking_id";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
            $stmt->bindParam(':status', $status);

            if ($admin_notes) {
                $stmt->bindParam(':admin_notes', $admin_notes);
            }

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating booking status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cancel booking
     *
     * @param int $booking_id
     * @param int $user_id
     * @param string $reason
     * @return bool
     */
    public function cancelBooking($booking_id, $user_id, $reason = null) {
        try {
            $query = "UPDATE bookings SET
                     status = 'cancelled',
                     cancellation_reason = :reason,
                     updated_at = CURRENT_TIMESTAMP
                     WHERE id = :booking_id AND user_id = :user_id
                     AND status IN ('pending', 'confirmed')";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':reason', $reason);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error cancelling booking: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all bookings for admin
     *
     * @param string $status Optional status filter
     * @param int $limit Optional limit
     * @param int $offset Optional offset
     * @return array
     */
    public function getAllBookings($status = null, $limit = null, $offset = 0) {
        try {
            $query = "SELECT b.*, s.name_ar, s.name_en, u.name as user_name, u.email, u.phone
                     FROM bookings b
                     JOIN stadiums s ON b.stadium_id = s.id
                     JOIN users u ON b.user_id = u.id";

            if ($status) {
                $query .= " WHERE b.status = :status";
            }

            $query .= " ORDER BY b.created_at DESC";

            if ($limit) {
                $query .= " LIMIT :limit OFFSET :offset";
            }

            $stmt = $this->db->prepare($query);

            if ($status) {
                $stmt->bindParam(':status', $status);
            }

            if ($limit) {
                $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting all bookings: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get bookings for a specific stadium and date
     *
     * @param int $stadium_id
     * @param string $date
     * @return array
     */
    public function getStadiumBookingsByDate($stadium_id, $date) {
        try {
            $query = "SELECT start_time, end_time, status
                     FROM bookings
                     WHERE stadium_id = :stadium_id
                     AND booking_date = :date
                     AND status IN ('pending', 'confirmed')
                     ORDER BY start_time";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':stadium_id', $stadium_id, PDO::PARAM_INT);
            $stmt->bindParam(':date', $date);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting stadium bookings: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if user has booking conflict
     *
     * @param int $user_id
     * @param string $booking_date
     * @param string $start_time
     * @param string $end_time
     * @param int $exclude_booking_id Optional booking ID to exclude
     * @return bool
     */
    public function checkUserBookingConflict($user_id, $booking_date, $start_time, $end_time, $exclude_booking_id = null) {
        try {
            $query = "SELECT COUNT(*) as count FROM bookings
                     WHERE user_id = :user_id
                     AND booking_date = :booking_date
                     AND status IN ('pending', 'confirmed')
                     AND (
                         (start_time <= :start_time AND end_time > :start_time) OR
                         (start_time < :end_time AND end_time >= :end_time) OR
                         (start_time >= :start_time AND end_time <= :end_time)
                     )";

            if ($exclude_booking_id) {
                $query .= " AND id != :exclude_booking_id";
            }

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':booking_date', $booking_date);
            $stmt->bindParam(':start_time', $start_time);
            $stmt->bindParam(':end_time', $end_time);

            if ($exclude_booking_id) {
                $stmt->bindParam(':exclude_booking_id', $exclude_booking_id, PDO::PARAM_INT);
            }

            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return $result['count'] == 0;
        } catch (PDOException $e) {
            error_log("Error checking user booking conflict: " . $e->getMessage());
            return false;
        }
    }
}
?>
