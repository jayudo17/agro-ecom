<?php
session_start();

// Get errors and form data from session
$errors = $_SESSION['errors'] ?? [];
$formData = $_SESSION['form_data'] ?? [];

// Clear session data after retrieving
unset($_SESSION['errors']);
unset($_SESSION['form_data']);
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Sign Up - Farm2Door</title>
    <link rel="stylesheet" href="./assets/fonts/inter.css"/>
    <link rel="stylesheet" href="./styles/styles.css?v=<?php echo time(); ?>"/>
    <style>
      * {
        font-family: 'Inter', sans-serif;
      }
      
      /* Background image for sign-up page */
      .page-wrapper {
        background-image: url('assets/images/farm.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
        min-height: 100vh;
      }
      
      /* Add overlay to improve text readability */
      .page-wrapper::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.4);
        z-index: -1;
      }
      
      /* Ensure content appears above the overlay */
      .navbar,
      .main-section,
      .footer {
        position: relative;
        z-index: 1;
      }
    </style>
  </head>

  <body>
    <div class="page-wrapper">
      <!-- Navbar -->
      <nav class="navbar">
        <div class="logo">
          <div class="logo-text">Farm2Door</div>
        </div>
        <div style="gap: 32px; display: flex;">
          <a href="home.php" class="nav-item">Home</a>
          <a href="sign-in.php" class="nav-item">Sign In</a>
        </div>
      </nav>

      <!-- Main Content -->
      <main class="main-section">
        <div class="auth-container">
          <div class="auth-card">
            <div class="auth-header">
              <h1 class="auth-title">Join Farm2Door</h1>
              <p class="auth-subtitle">Create your account to start buying or selling fresh produce</p>
            </div>

            <!-- Display error messages -->
            <?php if (!empty($errors)): ?>
              <div class="error-messages" style="color: #ff6b6b; background: rgba(255, 107, 107, 0.1); padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #ff6b6b;">
                <?php foreach ($errors as $error): ?>
                  <div style="margin: 5px 0;">• <?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="config_files/process_signup.php" >
              <!-- User Type Toggle -->
              <div class="user-type-toggle">
              <div class="toggle-label">I want to:</div>
              <div class="toggle-switch">
                <input type="radio" id="buyer" name="userType" value="buyer" <?php echo (!isset($formData['userType']) || $formData['userType'] === 'buyer') ? 'checked' : ''; ?>>
                <input type="radio" id="seller" name="userType" value="seller" <?php echo (isset($formData['userType']) && $formData['userType'] === 'seller') ? 'checked' : ''; ?>>
                <div class="toggle-slider">
                <label for="buyer" class="toggle-option">
                  <span class="toggle-icon">🛒</span>
                  <span class="toggle-text">Buy</span>
                </label>
                <label for="seller" class="toggle-option">
                  <span class="toggle-icon">🌾</span>
                  <span class="toggle-text">Sell</span>
                </label>
                </div>
              </div>
              </div>

              <!-- Form Fields -->
              <div class="form-row">
              <div class="form-group">
                <label for="firstName" class="form-label" style="color: white;">First Name</label>
                <input type="text" id="firstName" name="firstName" class="form-input" value="<?php echo htmlspecialchars($formData['firstName'] ?? ''); ?>" required>
              </div>
              <div class="form-group">
                <label for="lastName" class="form-label" style="color: white;">Last Name</label>
                <input type="text" id="lastName" name="lastName" class="form-input" value="<?php echo htmlspecialchars($formData['lastName'] ?? ''); ?>" required>
              </div>
              </div>

              <div class="form-group">
              <label for="email" class="form-label" style="color: white;">Email Address</label>
              <input type="email" id="email" name="email" class="form-input" value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" required>
              </div>

              <div class="form-group">
              <label for="phone" class="form-label" style="color: white;">Phone Number</label>
              <input type="tel" id="phone" name="phone" class="form-input" value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>" required>
              </div>

              <div class="form-row">
              <div class="form-group">
                <label for="city" class="form-label" style="color: white;">City</label>
                <input type="text" id="city" name="city" class="form-input" value="<?php echo htmlspecialchars($formData['city'] ?? ''); ?>" required>
              </div>
              <div class="form-group">
                <label for="region" class="form-label" style="color: white;">Region</label>
                <input type="text" id="region" name="region" class="form-input" value="<?php echo htmlspecialchars($formData['region'] ?? ''); ?>" required>
              </div>
              </div>

              <div class="form-group">
              <label for="address" class="form-label" style="color: white;">Full Address</label>
              <textarea id="address" name="address" class="form-textarea" rows="3" required><?php echo htmlspecialchars($formData['address'] ?? ''); ?></textarea>
              </div>

              <div class="form-group">
              <label for="password" class="form-label" style="color: white;">Password</label>
              <input type="password" id="password" name="password" class="form-input" required>
              </div>

              <div class="form-group">
              <label for="confirmPassword" class="form-label" style="color: white;">Confirm Password</label>
              <input type="password" id="confirmPassword" name="confirmPassword" class="form-input" required>
              </div>

              <!-- Seller-specific fields (hidden by default) -->
              <div class="seller-fields" style="display: none;">
              <div class="form-group">
                <label for="farmName" class="form-label" style="color: white;">Farm/Business Name</label>
                <input type="text" id="farmName" name="farmName" class="form-input" value="<?php echo htmlspecialchars($formData['farmName'] ?? ''); ?>">
              </div>
              
              <div class="form-group">
                <label for="businessType" class="form-label" style="color: white;">Business Type</label>
                <select id="businessType" name="businessType" class="form-select" style="-webkit-appearance: none; -moz-appearance: none; appearance: none; background-image: url('data:image/svg+xml;utf8,<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;12&quot; height=&quot;12&quot; viewBox=&quot;0 0 12 12&quot;><path fill=&quot;%23666&quot; d=&quot;M6 9L1.5 4.5h9L6 9z&quot;/></svg>'); background-repeat: no-repeat; background-position: right 12px center; background-size: 12px;">
                <option value="">Select business type</option>
                <option value="individual" <?php echo (isset($formData['businessType']) && $formData['businessType'] === 'individual') ? 'selected' : ''; ?>>Individual Farmer</option>
                <option value="cooperative" <?php echo (isset($formData['businessType']) && $formData['businessType'] === 'cooperative') ? 'selected' : ''; ?>>Cooperative</option>
                <option value="company" <?php echo (isset($formData['businessType']) && $formData['businessType'] === 'company') ? 'selected' : ''; ?>>Company</option>
                </select>
              </div>

              <div class="form-group">
                <label for="description" class="form-label" style="color: white;">Business Description</label>
                <textarea id="description" name="description" class="form-textarea" rows="3" placeholder="Tell us about your farm and what you grow..."><?php echo htmlspecialchars($formData['description'] ?? ''); ?></textarea>
              </div>
              </div>

              <div class="form-group checkbox-group">
              <label class="checkbox-label" style="color: white;">
                <input type="checkbox" name="terms" <?php echo (isset($formData['terms'])) ? 'checked' : ''; ?> required>
                <span class="checkmark"></span>
                I agree to the <a href="#" class="link">Terms of Service</a> and <a href="#" class="link">Privacy Policy</a>
              </label>
              </div>

              <button type="submit" class="auth-button">Create Account</button>
            </form>

            <div class="auth-footer">
              <p class="auth-link-text">
                Already have an account? 
                <a href="sign-in.php" class="auth-link">Sign in here</a>
              </p>
            </div>
          </div>
        </div>
      </main>

      <!-- Footer -->
      <footer class="footer">
        <div class="footer-links">
          <a href="home.php" class="nav-item">Home</a>
          <a href="sign-in.php" class="nav-item">Sign In</a>
        </div>
        <div class="footer-brand">
          <h2 class="brand-name">FARM2DOOR.COM</h2>
          <p class="brand-tagline" style="color: white;">Leveraging innovative e-commerce technology to solve food problems</p>
        </div>
      </footer>
    </div>

    <script>
      // Toggle between buyer and seller forms
      const buyerRadio = document.getElementById('buyer');
      const sellerRadio = document.getElementById('seller');
      const sellerFields = document.querySelector('.seller-fields');
      const toggleSlider = document.querySelector('.toggle-slider');

      function updateToggle() {
        if (sellerRadio.checked) {
          sellerFields.style.display = 'block';
          toggleSlider.classList.add('seller-active');
        } else {
          sellerFields.style.display = 'none';
          toggleSlider.classList.remove('seller-active');
        }
      }

      buyerRadio.addEventListener('change', updateToggle);
      sellerRadio.addEventListener('change', updateToggle);

      // Initialize
      updateToggle();
    </script>
  </body>
</html>
