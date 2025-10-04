<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/Booking.php';

class BookingTest extends TestCase {
    private $booking;

    protected function setUp(): void {
        // Mock the Database connection
        $mockDb = $this->createMock(PDO::class);

        // Create a partial mock of Booking to avoid constructor
        $this->booking = $this->getMockBuilder(Booking::class)
                              ->onlyMethods([])
                              ->disableOriginalConstructor()
                              ->getMock();

        // Use reflection to set the private $db property
        $reflection = new ReflectionClass($this->booking);
        $dbProperty = $reflection->getProperty('db');
        $dbProperty->setAccessible(true);
        $dbProperty->setValue($this->booking, $mockDb);
    }

    public function testCheckTimeAvailabilityReturnsBoolean() {
        $result = $this->booking->checkTimeAvailability(1, '2025-01-01', '10:00', '11:00');
        $this->assertIsBool($result);
    }

    public function testCreateBookingReturnsBoolean() {
        $bookingData = [
            'user_id' => 1,
            'stadium_id' => 1,
            'sport_type' => 'soccer',
            'booking_date' => '2025-01-01',
            'booking_date_hijri' => '1446-05-01',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration' => 60,
            'total_amount' => 100,
            'payment_method' => 'credit_card',
            'payment_proof' => 'proof.jpg',
            'customer_notes' => 'No notes'
        ];
        $result = $this->booking->createBooking($bookingData);
        $this->assertIsBool($result);
    }

    public function testGetUserBookingsReturnsArray() {
        $result = $this->booking->getUserBookings(1);
        $this->assertIsArray($result);
    }

    public function testGetBookingByIdReturnsArrayOrNull() {
        $result = $this->booking->getBookingById(1);
        $this->assertTrue(is_array($result) || is_null($result));
    }

    public function testUpdateBookingStatusReturnsBoolean() {
        $result = $this->booking->updateBookingStatus(1, 'confirmed');
        $this->assertIsBool($result);
    }

    public function testCancelBookingReturnsBoolean() {
        $result = $this->booking->cancelBooking(1, 1, 'Change of plans');
        $this->assertIsBool($result);
    }

    public function testGetAllBookingsReturnsArray() {
        $result = $this->booking->getAllBookings();
        $this->assertIsArray($result);
    }

    public function testGetStadiumBookingsByDateReturnsArray() {
        $result = $this->booking->getStadiumBookingsByDate(1, '2025-01-01');
        $this->assertIsArray($result);
    }

    public function testCheckUserBookingConflictReturnsBoolean() {
        $result = $this->booking->checkUserBookingConflict(1, '2025-01-01', '10:00', '11:00');
        $this->assertIsBool($result);
    }
}
?>
