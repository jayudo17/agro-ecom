<?php
// Get user information for the navbar
$user_name = $_SESSION['user_full_name'] ?? 'User';
$user_email = $_SESSION['user_email'] ?? '';

// Get current user's profile image from database to ensure it's up-to-date
$user_profile_pic = 'assets/default-profile.png'; // Default fallback
if (isset($_SESSION['user_id'])) {
    require_once 'config_files/config.php';
    $conn = createConnection();
    $stmt = mysqli_prepare($conn, "SELECT profile_image FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    closeConnection($conn);
    
    if ($user_data && !empty($user_data['profile_image'])) {
        $user_profile_pic = 'uploads/profile/' . $user_data['profile_image'];
    }
}

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar nav-sticky" role="navigation" aria-label="Main navigation">
  <!-- Logo Section -->
  <a href="home.php" class="logo" aria-label="Farm2Door Home">
 
    <div class="logo-text">Farm2Door</div>
  </a>

  <!-- Navigation Links (Desktop) -->
  <div class="nav-links desktop-nav" id="nav-links" role="menubar">
    <a href="home.php" 
       class="nav-item <?php echo ($current_page == 'home.php') ? 'active' : ''; ?>" 
       role="menuitem"
       aria-current="<?php echo ($current_page == 'home.php') ? 'page' : 'false'; ?>">
      Home
    </a>
    
    <a href="seller-shop-orders.php" 
       class="nav-item <?php echo ($current_page == 'seller-shop-orders.php') ? 'active' : ''; ?>" 
       role="menuitem"
       aria-current="<?php echo ($current_page == 'seller-shop-orders.php') ? 'page' : 'false'; ?>">
      Shop Account
    </a>
    
    <a href="unified-cart.php" 
       class="nav-item nav-notification <?php echo ($current_page == 'unified-cart.php') ? 'active' : ''; ?>" 
       role="menuitem"
       aria-current="<?php echo ($current_page == 'unified-cart.php') ? 'page' : 'false'; ?>"
       aria-label="Shopping cart">
      Cart
      <span class="nav-badge" id="cart-badge" style="display: none;">0</span>
    </a>
  </div>

  <!-- Mobile Menu and User Menu Container -->
  <div class="mobile-user-container">
    <!-- Mobile Hamburger Menu -->
    <button class="hamburger-menu" 
            aria-label="Toggle navigation menu" 
            aria-expanded="false" 
            aria-controls="mobile-nav-links">
      <div class="hamburger-icon">
        <div class="hamburger-line"></div>
        <div class="hamburger-line"></div>
        <div class="hamburger-line"></div>
      </div>
    </button>

    <!-- Mobile Navigation Menu -->
    <div class="mobile-nav-menu" id="mobile-nav-links" role="menubar">
      <a href="home.php" 
         class="nav-item <?php echo ($current_page == 'home.php') ? 'active' : ''; ?>" 
         role="menuitem"
         aria-current="<?php echo ($current_page == 'home.php') ? 'page' : 'false'; ?>">
        <span>🏠</span> Home
      </a>
      
      <a href="user-dashboard.php" 
         class="nav-item <?php echo ($current_page == 'user-dashboard.php') ? 'active' : ''; ?>" 
         role="menuitem"
         aria-current="<?php echo ($current_page == 'user-dashboard.php') ? 'page' : 'false'; ?>">
        <span>📊</span> Dashboard
      </a>
      
      <a href="my-orders.php" 
         class="nav-item <?php echo ($current_page == 'my-orders.php') ? 'active' : ''; ?>" 
         role="menuitem"
         aria-current="<?php echo ($current_page == 'my-orders.php') ? 'page' : 'false'; ?>">
        <span>📦</span> My Orders
      </a>
      
      <a href="seller-shop-orders.php" 
         class="nav-item <?php echo ($current_page == 'seller-shop-orders.php') ? 'active' : ''; ?>" 
         role="menuitem"
         aria-current="<?php echo ($current_page == 'seller-shop-orders.php') ? 'page' : 'false'; ?>">
        <span>🏪</span> Shop Account
      </a>
      
      <a href="favorites.php" 
         class="nav-item <?php echo ($current_page == 'favorites.php') ? 'active' : ''; ?>" 
         role="menuitem"
         aria-current="<?php echo ($current_page == 'favorites.php') ? 'page' : 'false'; ?>">
        <span>❤️</span> Favorites
      </a>
      
      <a href="unified-cart.php" 
         class="nav-item nav-notification <?php echo ($current_page == 'unified-cart.php') ? 'active' : ''; ?>" 
         role="menuitem"
         aria-current="<?php echo ($current_page == 'unified-cart.php') ? 'page' : 'false'; ?>"
         aria-label="Shopping cart">
        <span>🛒</span> Cart
        <span class="nav-badge" id="cart-badge-mobile" style="display: none;">0</span>
      </a>
    </div>

  <div class="user-menu-container" role="button" aria-haspopup="true" aria-expanded="false">
    <div class="user-icon" id="userMenuToggle" tabindex="0" role="button" aria-label="User menu">
      <img src="<?php echo htmlspecialchars($user_profile_pic); ?>" 
           alt="<?php echo htmlspecialchars($user_name); ?> profile picture">
      <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
      <svg class="user-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
      </svg>
    </div>
    
    <!-- User Dropdown Menu -->
    <div class="user-menu" id="userMenu" role="menu" aria-labelledby="userMenuToggle">
      <!-- User Info Header -->
      <div class="user-menu-header">
      <div class="user-menu-name"><?php echo htmlspecialchars($user_name); ?></div>
      <?php if (!empty($user_email)): ?>
        <div class="user-menu-email"><?php echo htmlspecialchars($user_email); ?></div>
      <?php endif; ?>
      </div>

      <!-- User Dashboard Page Navigation -->
      <div class="user-menu-section">
      <a href="user-dashboard.php" class="nav-item" role="menuitem">
        <!-- Dashboard Icon -->
        <svg class="user-menu-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <rect x="3" y="13" width="7" height="8" rx="1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <rect x="14" y="3" width="7" height="18" rx="1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        User Dashboard
      </a>
      </div>

      <!-- My Orders Page Navigation -->
      <div class="user-menu-section">
      <a href="my-orders.php" class="nav-item" role="menuitem">
        <!-- Orders/Box Icon -->
        <svg class="user-menu-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <polyline points="3.27 6.96 12 12.01 20.73 6.96" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <line x1="12" y1="22.08" x2="12" y2="12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        My Orders
      </a>
      </div>

      <!-- Favorites Page Navigation -->
      <div class="user-menu-section">
      <a href="favorites.php" class="nav-item" role="menuitem">
        <!-- Heart/Favorite Icon -->
        <svg class="user-menu-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M12 21C12 21 4 13.5 4 8.5C4 5.42 6.42 3 9.5 3C11.24 3 12.91 3.81 14 5.08C15.09 3.81 16.76 3 18.5 3C21.58 3 24 5.42 24 8.5C24 13.5 16 21 16 21H12Z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Favorites
      </a>
      </div>

      <!-- Account Management Section -->
      <div class="user-menu-section">
      <a href="settings.php" class="nav-item" role="menuitem">
        <!-- Settings/Gear Icon -->
        <svg class="user-menu-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.09a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Account Settings
      </a>
      </div>

      <!-- Logout Section -->
      <div class="user-menu-section">
      <a href="config_files/logout.php" class="nav-item danger" role="menuitem">
        <!-- Logout/Sign Out Icon -->
        <svg class="user-menu-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M17 16l4-4m0 0l-4-4m4 4H7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M7 8v8a4 4 0 0 0 4 4h1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Sign Out
      </a>
      </div>
    </div>
  </div>
  </div>
</nav>

<script>
// Enhanced Navigation System - Integrated JavaScript
document.addEventListener("DOMContentLoaded", function() {
  
  // Enhanced User Menu Dropdown
  const userMenuToggle = document.getElementById('userMenuToggle');
  const userMenu = document.getElementById('userMenu');
  const userMenuContainer = document.querySelector('.user-menu-container');
  
  if (userMenuToggle && userMenu) {
    // Toggle menu on click
    userMenuToggle.addEventListener('click', function(event) {
      event.stopPropagation();
      const isActive = userMenu.classList.contains('active');
      
      console.log('User menu toggle clicked, currently active:', isActive);
      
      // Update container state
      if (userMenuContainer) {
        userMenuContainer.classList.toggle('active');
        userMenuContainer.setAttribute('aria-expanded', !isActive);
      }
      
      // Toggle menu with animation
      userMenu.classList.toggle('active');
      
      // Focus management for accessibility
      if (!isActive) {
        const firstMenuItem = userMenu.querySelector('.nav-item');
        if (firstMenuItem) {
          firstMenuItem.focus();
        }
      }
    });
    
    // Keyboard navigation support
    userMenuToggle.addEventListener('keydown', function(event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        userMenuToggle.click();
      }
    });

    // Close menu when clicking menu items
    userMenu.querySelectorAll('.nav-item').forEach(function(item) {
      item.addEventListener('click', function() {
        userMenu.classList.remove('active');
        if (userMenuContainer) {
          userMenuContainer.classList.remove('active');
          userMenuContainer.setAttribute('aria-expanded', 'false');
        }
      });
    });

    // Prevent menu close when clicking inside menu
    userMenu.addEventListener('click', function(event) {
      event.stopPropagation();
    });
  }

  // Enhanced Hamburger Menu (for mobile)
  const hamburger = document.querySelector('.hamburger-menu');
  const mobileNavLinks = document.querySelector('.mobile-nav-menu');
  
  if (hamburger && mobileNavLinks) {
    // Toggle menu with animation
    hamburger.addEventListener('click', function(e) {
      e.stopPropagation();
      const isActive = mobileNavLinks.classList.contains('active');
      
      // Update hamburger icon
      hamburger.classList.toggle('active');
      hamburger.setAttribute('aria-expanded', !isActive);
      
      // Toggle navigation
      mobileNavLinks.classList.toggle('active');
      
      // Prevent body scroll when menu is open
      if (!isActive) {
        document.body.classList.add('mobile-menu-open');
        document.body.style.overflow = 'hidden';
      } else {
        document.body.classList.remove('mobile-menu-open');
        document.body.style.overflow = '';
      }
    });
    
    // Close menu when clicking nav items
    mobileNavLinks.querySelectorAll('.nav-item').forEach(item => {
      item.addEventListener('click', () => {
        mobileNavLinks.classList.remove('active');
        hamburger.classList.remove('active');
        hamburger.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('mobile-menu-open');
        document.body.style.overflow = '';
      });
    });
  }

  // Global click handler for closing menus
  document.addEventListener('click', function(event) {
    // Close mobile navigation
    if (hamburger && mobileNavLinks) {
      if (!mobileNavLinks.contains(event.target) && !hamburger.contains(event.target)) {
        mobileNavLinks.classList.remove('active');
        hamburger.classList.remove('active');
        hamburger.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('mobile-menu-open');
        document.body.style.overflow = '';
      }
    }

    // Close user menu
    if (userMenu && userMenuToggle) {
      if (!userMenu.contains(event.target) && !userMenuToggle.contains(event.target)) {
        userMenu.classList.remove('active');
        if (userMenuContainer) {
          userMenuContainer.classList.remove('active');
          userMenuContainer.setAttribute('aria-expanded', 'false');
        }
      }
    }
  });

  // Keyboard navigation for accessibility
  document.addEventListener('keydown', function(event) {
    // Escape key closes all menus
    if (event.key === 'Escape') {
      if (navLinks?.classList.contains('active')) {
        navLinks.classList.remove('active');
        hamburger?.classList.remove('active');
        hamburger?.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
      }
      
      if (userMenu?.classList.contains('active')) {
        userMenu.classList.remove('active');
        if (userMenuContainer) {
          userMenuContainer.classList.remove('active');
          userMenuContainer.setAttribute('aria-expanded', 'false');
        }
      }
    }
  });


    // Cart badge management - sync both desktop and mobile badges
  function updateCartBadge() {
    const cartBadge = document.getElementById('cart-badge');
    const cartBadgeMobile = document.getElementById('cart-badge-mobile');
    
    // Get cart count from localStorage or API
    const cartCount = localStorage.getItem('cartCount') || 0;
    
    // Update both badges
    if (cartBadge) {
      cartBadge.textContent = cartCount;
      if (cartCount > 0) {
        cartBadge.style.display = 'flex';
      } else {
        cartBadge.style.display = 'none';
      }
    }
    
    if (cartBadgeMobile) {
      cartBadgeMobile.textContent = cartCount;
      if (cartCount > 0) {
        cartBadgeMobile.style.display = 'flex';
      } else {
        cartBadgeMobile.style.display = 'none';
      }
    }
  }

  console.log('Navigation system initialized successfully');
});
</script>