<?php
require_once 'config/database.php';

// Check if the file exists and is accessible
if (!file_exists(__FILE__)) {
    http_response_code(404);
    echo "Payment page not found";
    exit;
}

// Initialize database connection
try {
    $db = getDB();
} catch (Exception $e) {
    // If database connection fails, still show the page but with limited functionality
    error_log("Database connection failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="mr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Options | Khavane Kayaks</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/responsive.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    .container {
      max-width: 800px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .header {
      text-align: center;
      color: white;
      margin-bottom: 30px;
    }
    
    .header h1 {
      font-size: 2.5rem;
      margin-bottom: 10px;
    }
    
    .header p {
      font-size: 1.1rem;
      opacity: 0.9;
    }
    
    .booking-summary {
      background: white;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 30px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .summary-title {
      font-size: 1.3rem;
      font-weight: 600;
      color: #333;
      margin-bottom: 20px;
      text-align: center;
    }
    
    .summary-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px solid #f0f0f0;
    }
    
    .summary-row:last-child {
      border-bottom: none;
      font-weight: 600;
      font-size: 1.1rem;
      color: #333;
    }
    
    .payment-options {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    
    .payment-card {
      background: white;
      border-radius: 15px;
      padding: 30px;
      text-align: center;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      cursor: pointer;
      border: 2px solid transparent;
      max-width: 400px;
      width: 100%;
    }
    
    .payment-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 40px rgba(0,0,0,0.15);
    }
    
    .payment-card.selected {
      border-color: #667eea;
      background: linear-gradient(135deg, #f8f9ff 0%, #e8f0ff 100%);
    }
    
    .payment-icon {
      font-size: 3rem;
      margin-bottom: 15px;
      color: #667eea;
    }
    
    .payment-title {
      font-size: 1.3rem;
      font-weight: 600;
      color: #333;
      margin-bottom: 10px;
    }
    
    .payment-description {
      color: #666;
      margin-bottom: 20px;
      line-height: 1.5;
    }
    
    .payment-amount {
      font-size: 1.5rem;
      font-weight: 700;
      color: #333;
      margin-bottom: 20px;
    }
    
    .btn {
      width: 100%;
      padding: 15px;
      border: none;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-block;
      text-align: center;
    }
    
    .btn-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
    }
    
    .btn-secondary {
      background: #f8f9fa;
      color: #6c757d;
      border: 2px solid #e9ecef;
    }
    
    .btn-secondary:hover {
      background: #e9ecef;
    }
    
    .payment-details {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 20px;
      margin-top: 20px;
      text-align: left;
    }
    
    .payment-details h4 {
      color: #333;
      margin-bottom: 15px;
    }
    
    .qr-code {
      text-align: center;
      margin: 20px 0;
    }
    
    .qr-code img {
      max-width: 200px;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .location-info {
      background: #e8f5e8;
      border-radius: 10px;
      padding: 20px;
      margin-top: 20px;
    }
    
    .location-info h4 {
      color: #2d5a2d;
      margin-bottom: 15px;
    }
    
    .location-info p {
      color: #4a6741;
      margin-bottom: 10px;
    }
    
    .back-link {
      position: absolute;
      top: 20px;
      left: 20px;
      color: white;
      text-decoration: none;
      font-size: 18px;
    }
    
    .back-link:hover {
      color: #f0f0f0;
    }
    
    .user-menu {
      position: absolute;
      top: 20px;
      right: 20px;
      z-index: 1000;
    }
    
    .user-btn {
      background: rgba(255, 255, 255, 0.9);
      border: none;
      border-radius: 25px;
      padding: 10px 15px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 14px;
      font-weight: 500;
      color: #333;
      transition: all 0.3s ease;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .user-btn:hover {
      background: white;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }
    
    .user-dropdown {
      position: absolute;
      top: 100%;
      right: 0;
      background: white;
      border-radius: 10px;
      box-shadow: 0 5px 20px rgba(0,0,0,0.15);
      min-width: 150px;
      display: none;
      overflow: hidden;
      margin-top: 5px;
    }
    
    .user-dropdown.show {
      display: block;
    }
    
    .user-dropdown a {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 15px;
      color: #333;
      text-decoration: none;
      transition: background 0.3s ease;
    }
    
    .user-dropdown a:hover {
      background: #f8f9fa;
    }
    
    @media (max-width: 768px) {
      .user-menu {
        top: 15px;
        right: 15px;
      }
      
      .user-btn {
        padding: 8px 12px;
        font-size: 12px;
      }
    }
    
    .success-message {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
      border-radius: 10px;
      padding: 15px;
      margin-bottom: 20px;
      text-align: center;
    }
    
    @media (max-width: 768px) {
      .container {
        padding: 10px;
      }
      
      .header h1 {
        font-size: 2rem;
      }
      
      .payment-options {
        justify-content: center;
      }
      
      .payment-card {
        max-width: 100%;
        margin: 0 10px;
      }
    }
  </style>
</head>
<body>
  <a href="bookingform_new.html" class="back-link">
    <i class="fa-solid fa-arrow-left"></i> Back to Booking
  </a>
  
  <div class="user-menu">
    <button class="user-btn" onclick="toggleUserMenu()">
      <i class="fa-solid fa-user"></i>
      <span id="userName">User</span>
      <i class="fa-solid fa-chevron-down"></i>
    </button>
    <div id="userDropdown" class="user-dropdown">
      <a href="#" onclick="logout()">
        <i class="fa-solid fa-sign-out-alt"></i> Logout
      </a>
    </div>
  </div>
  
  <div class="container">
    <div class="header">
      <h1><i class="fa-solid fa-qrcode"></i> Pay Now</h1>
      <p>₹<span id="headerAmount">0</span> - Payment Options</p>
    </div>
    
    <div class="booking-summary">
      <div class="summary-title">Quick Summary</div>
      <div class="summary-row">
        <span id="packageName">-</span>
        <span id="bookingDateTime">-</span>
      </div>
      <div class="summary-row">
        <span>People: <span id="peopleCount">-</span></span>
        <span id="totalAmount">₹0</span>
      </div>
      <div class="summary-row" style="border-top: 2px solid #667eea; margin-top: 10px; padding-top: 15px;">
        <span style="font-weight: 700; font-size: 1.2rem;">Total Amount:</span>
        <span id="totalAmountDisplay" style="font-weight: 700; font-size: 1.5rem; color: #667eea;">₹0</span>
      </div>
    </div>
    
    <div class="payment-options">

      <!-- Card Payment Option -->
      <div class="payment-card" onclick="selectPaymentMethod('card', event)">
        <div style="text-align: center; margin-bottom: 20px;">
          <div class="payment-icon">
            <i class="fa-solid fa-credit-card"></i>
          </div>
          <div class="payment-title">Card Payment</div>
          <div class="payment-amount" id="cardAmount" style="font-size: 2rem; margin: 15px 0;">₹0</div>
          <p style="color: #666; margin: 10px 0;">Pay with Credit/Debit Card</p>
        </div>
        
        <button class="btn btn-primary" onclick="processCardPayment(event)" style="width: 100%; font-size: 18px; padding: 15px; font-weight: 600;">
          <i class="fa-solid fa-credit-card"></i> Pay with Card
        </button>

        <div id="cardDetails" class="payment-details" style="display: none;">
          <h4><i class="fa-solid fa-credit-card"></i> Card Payment Details</h4>
          <p style="margin-bottom: 15px; color: #333;">Pay securely using card details for ₹<span id="cardAmountDetail">0</span></p>
          
          <div style="margin-bottom: 10px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #333;">Card Number</label>
            <input type="text" id="cardNumber" placeholder="1234 5678 9012 3456" 
                   style="width:100%; padding:12px; border-radius:6px; border:2px solid #ddd; font-size:16px; outline:none; transition:border-color 0.3s; background:white; cursor:text; pointer-events:auto;"
                   onfocus="this.style.borderColor='#667eea'; this.style.backgroundColor='#fff'" 
                   onblur="this.style.borderColor='#ddd'; this.style.backgroundColor='white'"
                   oninput="formatCardNumber(this)"
                   onclick="this.focus()"
                   onmousedown="event.stopPropagation()"
                   maxlength="19"
                   autocomplete="off"
                   spellcheck="false">
          </div>
          
          <div style="display:flex; gap:10px; margin-bottom: 10px;">
            <div style="flex:1;">
              <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #333;">Expiry</label>
              <input type="text" id="cardExpiry" placeholder="MM/YY" 
                     style="width:100%; padding:12px; border-radius:6px; border:2px solid #ddd; font-size:16px; outline:none; transition:border-color 0.3s; background:white; cursor:text; pointer-events:auto;"
                     onfocus="this.style.borderColor='#667eea'; this.style.backgroundColor='#fff'" 
                     onblur="this.style.borderColor='#ddd'; this.style.backgroundColor='white'"
                     oninput="formatExpiry(this)"
                     onclick="this.focus()"
                     onmousedown="event.stopPropagation()"
                     maxlength="5"
                     autocomplete="off"
                     spellcheck="false">
            </div>
            <div style="flex:1;">
              <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #333;">CVV</label>
              <input type="password" id="cardCvv" placeholder="123" 
                     style="width:100%; padding:12px; border-radius:6px; border:2px solid #ddd; font-size:16px; outline:none; transition:border-color 0.3s; background:white; cursor:text; pointer-events:auto;"
                     onfocus="this.style.borderColor='#667eea'; this.style.backgroundColor='#fff'" 
                     onblur="this.style.borderColor='#ddd'; this.style.backgroundColor='white'"
                     oninput="formatCVV(this)"
                     onclick="this.focus()"
                     onmousedown="event.stopPropagation()"
                     maxlength="4"
                     autocomplete="off"
                     spellcheck="false">
            </div>
          </div>
          
          <button class="btn btn-primary" onclick="confirmCardPayment()" style="width:100%;">
            <i class="fa-solid fa-lock"></i> Pay ₹<span id="cardAmountButton">0</span>
          </button>
        </div>
      </div>

      <!-- Pay at Location Option -->
      <div class="payment-card" onclick="selectPaymentMethod('cash', event)">
        <div style="text-align: center; margin-bottom: 20px;">
          <div class="payment-icon">
            <i class="fa-solid fa-map-marker-alt"></i>
          </div>
          <div class="payment-title">Pay at Location</div>
          <div class="payment-amount" id="cashAmount" style="font-size: 2rem; margin: 15px 0;">₹0</div>
          <p style="color: #666; margin: 10px 0;">Pay when you arrive</p>
        </div>
        
        <button class="btn btn-primary" onclick="processCashPayment(event)" style="width: 100%; font-size: 18px; padding: 15px; font-weight: 600;">
          <i class="fa-solid fa-hand-holding-dollar"></i> Pay at Location
        </button>

        <div id="cashDetails" class="location-info" style="display: none;">
          <h4><i class="fa-solid fa-map-marker-alt"></i> Location Details</h4>
          <p><strong>Address:</strong> Khavane Beach Road, Konkan, Maharashtra 402108</p>
          <p><strong>Payment:</strong> Cash payment accepted on arrival</p>
          <p><strong>Contact:</strong> +91 9322361033 / 9137083019</p>
          <p><strong>Note:</strong> Please arrive 15 minutes before your scheduled time</p>
          
          <button class="btn btn-primary" onclick="confirmCashPayment()">
            <i class="fa-solid fa-check"></i> Confirm Cash Payment
          </button>
        </div>
      </div>
      
    </div>
    
    <div id="successMessage" class="success-message" style="display: none;">
      <i class="fa-solid fa-check-circle"></i>
      <strong>Payment Confirmed!</strong> Your booking has been successfully processed.
    </div>
  </div>

  <script>
    let selectedPaymentMethod = null;
    let bookingData = null;
    
    // Check if user is logged in
    if (localStorage.getItem('kk_user_logged_in') !== 'true') {
      window.location.href = 'user_login.html';
    }
    
    // Get booking data from localStorage or URL parameters
    function loadBookingData() {
      // Try to get from localStorage first
      let storedBooking = localStorage.getItem('kk_pending_booking');
      if (storedBooking) {
        try {
          bookingData = JSON.parse(storedBooking);
          console.log('Loaded booking data from localStorage:', bookingData);
        } catch (error) {
          console.error('Error parsing booking data:', error);
          bookingData = null;
        }
      }

      // If not in localStorage, try URL parameters
      if (!bookingData) {
        const urlParams = new URLSearchParams(window.location.search);
        const name = urlParams.get('name');
        if (name) {
          bookingData = {
            name: name,
            phone: urlParams.get('phone') || '',
            email: urlParams.get('email') || '',
            date: urlParams.get('date') || '',
            slot: urlParams.get('slot') || '',
            package: urlParams.get('package') || '',
            packageText: urlParams.get('packageText') || '',
            people: parseInt(urlParams.get('people')) || 1,
            totalAmount: parseFloat(urlParams.get('totalAmount')) || 0,
            notes: urlParams.get('notes') || ''
          };
          // Save to localStorage for consistency
          localStorage.setItem('kk_pending_booking', JSON.stringify(bookingData));
          console.log('Loaded booking data from URL and saved to localStorage:', bookingData);
        }
      }

      // If no booking data or amount is 0, redirect to booking form
      if (!bookingData || bookingData.totalAmount === 0) {
        console.log('No booking data found, redirecting to booking form');
        window.location.href = 'bookingform.html';
        return;
      }

      updateBookingSummary();
    }
    
    function updateBookingSummary() {
      if (!bookingData) {
        console.log('No booking data available');
        return;
      }
      
      console.log('Updating booking summary with:', bookingData);
      
      document.getElementById('packageName').textContent = bookingData.packageText || 'N/A';
      document.getElementById('bookingDateTime').textContent = 
        `${bookingData.date} at ${getSlotTime(bookingData.slot)}`;
      document.getElementById('peopleCount').textContent = bookingData.people;
      document.getElementById('totalAmount').textContent = `₹${bookingData.totalAmount}`;
      document.getElementById('totalAmountDisplay').textContent = `₹${bookingData.totalAmount}`;
      document.getElementById('cardAmount').textContent = `₹${bookingData.totalAmount}`;
      document.getElementById('cashAmount').textContent = `₹${bookingData.totalAmount}`;
      document.getElementById('headerAmount').textContent = bookingData.totalAmount;
      document.getElementById('cardAmountDetail').textContent = bookingData.totalAmount;
      document.getElementById('cardAmountButton').textContent = bookingData.totalAmount;
    }
    
    function getSlotTime(slot) {
      const slotTimes = {
        'sunrise': '6:00 AM',
        'morning': '9:00 AM',
        'sunset': '5:30 PM'
      };
      return slotTimes[slot] || slot;
    }
    
    function selectPaymentMethod(method, evt) {
      selectedPaymentMethod = method;
      const e = evt || window.event;
      
      // Remove selected class from all cards
      document.querySelectorAll('.payment-card').forEach(card => {
        card.classList.remove('selected');
      });
      
      // Add selected class to clicked card
      if (e && e.currentTarget) {
        e.currentTarget.classList.add('selected');
      }
      
      // Toggle details based on method
      const cardDetails = document.getElementById('cardDetails');
      const cashDetails = document.getElementById('cashDetails');
      if (method === 'card') {
        cardDetails.style.display = 'block';
        cashDetails.style.display = 'none';
        // Immediately focus and ensure inputs are interactive
        const cardNumberInput = document.getElementById('cardNumber');
        const cardExpiryInput = document.getElementById('cardExpiry');
        const cardCvvInput = document.getElementById('cardCvv');
        [cardNumberInput, cardExpiryInput, cardCvvInput].forEach(input => {
          if (!input) return;
          input.disabled = false;
          input.readOnly = false;
          input.style.pointerEvents = 'auto';
          input.style.cursor = 'text';
        });
        if (cardNumberInput) {
          cardNumberInput.focus();
        }
      } else if (method === 'cash') {
        cardDetails.style.display = 'none';
        cashDetails.style.display = 'block';
      }
    }
    
    

    function processCardPayment(event) {
      event.stopPropagation();
      selectPaymentMethod('card', event);
    }

    function processCashPayment(event) {
      event.stopPropagation();
      selectPaymentMethod('cash');
      document.getElementById('cashDetails').style.display = 'block';
    }


    function confirmCardPayment() {
      if (!bookingData) return;
      
      const cardNumber = document.getElementById('cardNumber').value.trim();
      const expiry = document.getElementById('cardExpiry').value.trim();
      const cvv = document.getElementById('cardCvv').value.trim();

      if (!cardNumber || !expiry || !cvv) {
        alert('Please fill all card details.');
        return;
      }

      // Simple fake validation
      if (cardNumber.length < 12 || cvv.length < 3) {
        alert('Invalid card details.');
        return;
      }

      const confirmed = confirm(`Confirm payment of ₹${bookingData.totalAmount} with card ending ${cardNumber.slice(-4)}?`);
      if (confirmed) {
        completeBooking('card');
      }
    }

    function confirmCashPayment() {
      if (!bookingData) return;
      
      const confirmed = confirm(`Confirm cash payment of ₹${bookingData.totalAmount} at location?\n\nYou will pay when you arrive at Khavane Beach.`);
      
      if (confirmed) {
        completeBooking('cash');
      }
    }
    
      
    
    function completeBooking(paymentMethod) {
      if (!bookingData) {
        alert('No booking data available. Please try again.');
        return;
      }
      
      // Validate required fields
      const requiredFields = ['name', 'phone', 'email', 'date', 'slot', 'package', 'packageText', 'people', 'totalAmount'];
      const missingFields = [];
      
      for (const field of requiredFields) {
        if (!bookingData[field] || bookingData[field] === '') {
          missingFields.push(field);
        }
      }
      
      if (missingFields.length > 0) {
        console.error('Missing required fields:', missingFields);
        console.log('Current booking data:', bookingData);
        
        // Try to get missing data from user info
        const userPhone = localStorage.getItem('kk_user_phone') || '';
        const userName = localStorage.getItem('kk_user_name') || '';
        const userEmail = localStorage.getItem('kk_user_email') || '';
        
        // Fill missing fields with user data
        if (!bookingData.phone && userPhone) bookingData.phone = userPhone;
        if (!bookingData.name && userName) bookingData.name = userName;
        if (!bookingData.email && userEmail) bookingData.email = userEmail;
        
        // Check again after filling user data
        const stillMissing = [];
        for (const field of requiredFields) {
          if (!bookingData[field] || bookingData[field] === '') {
            stillMissing.push(field);
          }
        }
        
        if (stillMissing.length > 0) {
          alert(`Missing required information: ${stillMissing.join(', ')}. Please complete the booking form again.`);
          window.location.href = 'bookingform.html';
          return;
        }
      }
      
      console.log('Sending booking data:', bookingData);
      
      // Generate booking ID
      const bookingId = 'KK' + Date.now().toString().slice(-8);
      
      // Save booking to database
      fetch('api/save_booking.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          ...bookingData,
          bookingId: bookingId,
          paymentMethod: paymentMethod,
          paymentStatus: paymentMethod === 'cash' ? 'pending' : 'paid'
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Update payment status in database
          updatePaymentStatus(bookingId, paymentMethod, paymentMethod === 'cash' ? 'pending' : 'paid');
          
          // Show success message
          document.getElementById('successMessage').style.display = 'block';
          
          // Clear pending booking
          localStorage.removeItem('kk_pending_booking');
          
          // Redirect to thank you page after 3 seconds
          setTimeout(() => {
            // Create URL parameters with all booking data
            const params = new URLSearchParams({
              bookingId: bookingId,
              amount: bookingData.totalAmount,
              method: paymentMethod,
              name: bookingData.name,
              phone: bookingData.phone,
              email: bookingData.email,
              date: bookingData.date,
              slot: bookingData.slot,
              packageText: bookingData.packageText,
              people: bookingData.people,
              notes: bookingData.notes || ''
            });
            
            window.location.href = `thankyou_booking_new.html?${params.toString()}`;
          }, 3000);
        } else {
          alert('Booking failed: ' + (data.message || 'Unknown error'));
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Booking failed. Please try again.');
      });
    }
    
    // User menu functions
    function toggleUserMenu() {
      const dropdown = document.getElementById('userDropdown');
      dropdown.classList.toggle('show');
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
      const userMenu = document.querySelector('.user-menu');
      const dropdown = document.getElementById('userDropdown');
      
      if (!userMenu.contains(event.target)) {
        dropdown.classList.remove('show');
      }
    });
    
    // Logout function
    async function logout() {
      if (confirm('Are you sure you want to logout?')) {
        try {
          const sessionToken = localStorage.getItem('kk_user_session_token');
          const phone = localStorage.getItem('kk_user_phone');
          
          // Call logout API
          await fetch('api/user_logout.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              session_token: sessionToken,
              phone: phone
            })
          });
          
          // Clear localStorage
          localStorage.removeItem('kk_user_logged_in');
          localStorage.removeItem('kk_user_name');
          localStorage.removeItem('kk_user_email');
          localStorage.removeItem('kk_user_phone');
          localStorage.removeItem('kk_user_session_token');
          localStorage.removeItem('kk_user_login_time');
          localStorage.removeItem('kk_pending_booking');
          
          // Redirect to login page
          window.location.href = 'user_login.html';
          
        } catch (error) {
          console.error('Logout error:', error);
          // Still clear localStorage and redirect even if API call fails
          localStorage.clear();
          window.location.href = 'user_login.html';
        }
  }
}


    // Function to manually create and save booking data (for testing)
    function createTestBookingData() {
      const testData = {
        name: 'Test User',
        phone: '9876543210',
        email: 'test@example.com',
        date: new Date().toISOString().split('T')[0],
        slot: 'morning',
        package: 'mangrove',
        packageText: 'Mangrove Trail – ₹299',
        people: 2,
        totalAmount: 598,
        notes: 'Test booking'
      };
      
      localStorage.setItem('kk_pending_booking', JSON.stringify(testData));
      console.log('Test booking data created and saved:', testData);
      
      // Reload the page to see the changes
      location.reload();
    }
    
    // Make function available globally for testing
    window.createTestBookingData = createTestBookingData;
    
    // Function to test input field functionality
    function testCardInputs() {
      const cardNumberInput = document.getElementById('cardNumber');
      const cardExpiryInput = document.getElementById('cardExpiry');
      const cardCvvInput = document.getElementById('cardCvv');
      
      console.log('Testing card inputs...');
      console.log('Card Number Input:', cardNumberInput);
      console.log('Card Number disabled:', cardNumberInput?.disabled);
      console.log('Card Number readOnly:', cardNumberInput?.readOnly);
      console.log('Card Number style.pointerEvents:', cardNumberInput?.style.pointerEvents);
      
      if (cardNumberInput) {
        cardNumberInput.disabled = false;
        cardNumberInput.readOnly = false;
        cardNumberInput.style.pointerEvents = 'auto';
        cardNumberInput.style.cursor = 'text';
        cardNumberInput.focus();
        console.log('Card number input should now be active');
      }
    }
    
    // Make test function available globally
    window.testCardInputs = testCardInputs;
    
    // Card input formatting functions
    function formatCardNumber(input) {
      let value = input.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
      let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
      if (formattedValue.length > 19) {
        formattedValue = formattedValue.substr(0, 19);
      }
      input.value = formattedValue;
    }
    
    function formatExpiry(input) {
      let value = input.value.replace(/\D/g, '');
      if (value.length >= 2) {
        value = value.substring(0, 2) + '/' + value.substring(2, 4);
      }
      input.value = value;
    }
    
    function formatCVV(input) {
      let value = input.value.replace(/\D/g, '');
      if (value.length > 4) {
        value = value.substring(0, 4);
      }
      input.value = value;
    }

    // Function to update payment status in database
    function updatePaymentStatus(bookingId, paymentMethod, paymentStatus) {
      fetch('api/update_payment.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          bookingId: bookingId,
          paymentMethod: paymentMethod,
          paymentStatus: paymentStatus
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          console.log('Payment status updated successfully');
        } else {
          console.error('Failed to update payment status:', data.message);
        }
      })
      .catch(error => {
        console.error('Error updating payment status:', error);
      });
    }

    // Load user info and booking data when page loads
    document.addEventListener('DOMContentLoaded', function() {
      // Load user info
      const userName = localStorage.getItem('kk_user_name') || 'User';
      document.getElementById('userName').textContent = userName;
      
      // Load booking data
      loadBookingData();
      
    });
  </script>
</body>
</html>
