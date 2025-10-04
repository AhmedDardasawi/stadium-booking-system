# TODO for Booking System Fixes and Enhancements

- [ ] Fix assets/js/booking.js
  - Correct response status handling from API
  - Add support for payment receipt file upload in booking form submission

- [ ] Update booking.php
  - Add file input for payment receipt upload in booking form

- [ ] Modify process_booking.php
  - Handle uploaded payment receipt file securely
  - Save file to assets/uploads/payments/
  - Store filename in bookings.payment_proof field

- [ ] Verify booking status flow
  - Booking status is 'pending' initially
  - Admin can confirm or reject bookings (already implemented in admin/bookings.php)

- [ ] Verify date/time and duration display in booking summary and admin panel

- [ ] Test entire booking flow for errors and fix any issues
