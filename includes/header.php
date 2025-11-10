<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error handling - don't display errors to users
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Include database functions
require_once __DIR__ . '/database.php';

// Convert old session format to new format if needed
if (!isset($_SESSION['user']) && isset($_SESSION['user_id']) && isset($_SESSION['email'])) {
    $_SESSION['user'] = [
        'id' => $_SESSION['user_id'],
        'email' => $_SESSION['email'],
        'displayName' => $_SESSION['email']
    ];
}

// Check if user is logged in
$userLoggedIn = isset($_SESSION['user']) && !empty($_SESSION['user']);
$displayText = '';

// Load data
$categories = getCategories();
$userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;
$userProducts = $userId ? getUserProducts($userId) : [];
$userOrders = $userId ? getUserOrders($userId, 5) : [];
$topProducts = getTopSellingProducts($userId);


// Try to refresh user data and prepare display name
try {
    if ($userLoggedIn) {
        $user = $_SESSION['user'];

        // If user has an ID, get fresh data from database
        if (isset($user['id'])) {
            $dbUser = getUserById($user['id']);
            if ($dbUser) {
                // Update session with fresh database data
                $user = array_merge($user, $dbUser);
                $_SESSION['user'] = $user;
            }
        }

        // Prepare display text
        $displayText = $user['displayName'] ?? $user['email'] ?? 'Profile';

        // If displayName looks like an email, extract the username part
        if (filter_var($displayText, FILTER_VALIDATE_EMAIL)) {
            $displayText = explode('@', $displayText)[0];
        }
    }
} catch (Exception $e) {
    // Log the error but don't show it to users
    error_log('Error in header.php: ' . $e->getMessage());

    // Safe fallback if something goes wrong
    $userLoggedIn = false;
    $displayText = 'Profile';
}
// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Required meta tags -->
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

<!-- Bootstrap CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<!-- Custom CSS -->
<link rel="stylesheet" href="css/style.css">

<!-- jQuery first, then Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<style>
/* Reset and cleanup for hero section - with !important */
.hero {
    padding: 30px 0 !important;
    background: none !important;
}

.hero__search {
    background: #f8f9fa !important;
    border-radius: 10px !important;
    padding: 30px !important;
    box-shadow: 0 2px 15px rgba(0,0,0,0.08) !important;
    margin-bottom: 30px !important;
}

.hero__inner {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 20px !important;
}

/* Search form styling with !important */
.hero__search__form {
    flex: 1 !important;
    min-width: 300px !important;
    margin: 0 !important;
    position: relative !important;
}

.search-container {
    display: flex !important;
    align-items: center !important;
    background: #fff !important;
    border-radius: 50px !important;
    padding: 5px !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
    overflow: hidden !important;
}

.hero__search__form input {
    flex: 1 !important;
    height: 48px !important;
    border: none !important;
    padding: 0 20px !important;
    font-size: 16px !important;
    background: transparent !important;
}

.hero__search__form input:focus {
    outline: none !important;
}

.hero__search__form .site-btn {
    height: 46px !important;
    min-width: 46px !important;
    border-radius: 50% !important;
    background: #0088ff !important;
    color: #fff !important;
    border: none !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
    transition: all 0.3s !important;
    margin-right: 2px !important;
    padding: 0 !important;
}

.hero__search__form .site-btn:hover {
    background: #0077dd !important;
    transform: scale(1.05) !important;
}

.hero__search__form .site-btn i {
    font-size: 18px !important;
}

/* Phone support styling with !important */
.hero__search__phone {
    display: flex !important;
    align-items: center !important;
    padding: 5px 15px !important;
    border-radius: 50px !important;
    background: #fff !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
}

.hero__search__phone__icon {
    width: 46px !important;
    height: 46px !important;
    background: #f5f5f5 !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin-right: 15px !important;
}

.hero__search__phone__icon i {
    font-size: 18px !important;
    color: #0088ff !important;
}

.hero__search__phone__text {
    padding-right: 10px !important;
}

.hero__search__phone__text h5 {
    color: #1c1c1c !important;
    font-weight: 700 !important;
    margin-bottom: 2px !important;
    font-size: 16px !important;
}

.hero__search__phone__text span {
    font-size: 13px !important;
    color: #6f6f6f !important;
}

/* Responsive adjustments with !important */
@media (max-width: 991px) {
    .hero__search__phone {
        margin: 0 auto !important;
    }
}

@media (max-width: 767px) {
    .hero__search {
        padding: 20px !important;
    }
}

.header__top__right__auth.dropdown {
    position: relative;
}
        
.header__top__right__auth .dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    z-index: 9999;
    min-width: 10rem;
    padding: 0.5rem 0;
    margin: 0.125rem 0 0;
    background-color: #fff;
    border: 1px solid rgba(0,0,0,.15);
    border-radius: 0.25rem;
    display: none;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}
        
.header__top__right__auth .dropdown-menu.show {
    display: block;
}
        
.header__top__right__auth .dropdown-item {
    display: block;
    width: 100%;
    padding: 0.5rem 1.5rem;
    clear: both;
    text-align: inherit;
    white-space: nowrap;
    background-color: transparent;
    border: 0;
    color: #333;
    text-decoration: none;
}
        
.header__top__right__auth .dropdown-item:hover,
.header__top__right__auth .dropdown-item:focus {
    color: #0088ff;
    background-color: #f8f9fa;
}
        
.header__top__right__auth .dropdown-divider {
    height: 0;
    margin: 0.5rem 0;
    overflow: hidden;
    border-top: 1px solid #e9ecef;
}

/* Profile image styles */
.header-profile-img {
    width: 25px;
    height: 25px;
    border-radius: 50%;
    margin-right: 5px;
    border: 1px solid #eee;
    display: inline-block;
    vertical-align: middle;
    object-fit: cover;
}
        
.header-profile-icon {
    display: inline-flex;
    width: 25px;
    height: 25px;
    border-radius: 50%;
    background-color: #f1f1f1;
    margin-right: 5px;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
}
        
.header-profile-icon i {
    font-size: 14px;
    color: #0088ff;
}

/* Loading Screen Styles */
#preloader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: #ffffff;
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
}

.loader {
    width: 50px;
    height: 50px;
    border: 5px solid #f3f3f3;
    border-top: 5px solid #0088ff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.loader-text {
    position: absolute;
    bottom: 40%;
    color: #0088ff;
    font-weight: 600;
    font-size: 18px;
}
</style>

<!-- Updated Profile Dropdown Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Profile dropdown toggle functionality
    const dropdownToggles = document.querySelectorAll('.header__top__right__auth.dropdown .dropdown-toggle');
    
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
            
            // Toggle the dropdown menu
            const dropdownMenu = this.nextElementSibling;
            const isOpen = dropdownMenu.classList.contains('show');
            
            // Close all dropdowns first
            document.querySelectorAll('.header__top__right__auth .dropdown-menu').forEach(menu => {
                menu.classList.remove('show');
            });
            
            // Open this dropdown if it was closed
            if (!isOpen) {
                dropdownMenu.classList.add('show');
            }
        });
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.header__top__right__auth.dropdown')) {
            document.querySelectorAll('.header__top__right__auth .dropdown-menu').forEach(menu => {
                menu.classList.remove('show');
            });
        }
    });
});
</script>

<!-- Loading Screen HTML -->
<div id="preloader">
    <div class="loader"></div>
    <div class="loader-text">Loading...</div>
</div>

<script>
// Loading Screen Script
window.addEventListener('load', function() {
    const preloader = document.getElementById('preloader');
    setTimeout(function() {
        preloader.style.opacity = '0';
        setTimeout(function() {
            preloader.style.display = 'none';
        }, 500);
    }, 500);
});
</script>

<!-- Humberger Begin -->
<div class="humberger__menu__overlay"></div>
<div class="humberger__menu__wrapper">
  <div class="humberger__menu__logo">
    <a href="#"><img src="img/logo.png" alt="Lapak Kita"></a>
  </div>
  <div class="humberger__menu__cart">
    <ul>
      <li><a href="#"><i class="fa fa-heart"></i> <span>1</span></a></li>
      <li><a href="#"><i class="fa fa-shopping-bag"></i> <span>3</span></a></li>
    </ul>
    <div class="header__cart__price">item: <span>$150.00</span></div>
  </div>
  <div class="humberger__menu__widget">
    <div class="header__top__right__auth">
      <?php if($userLoggedIn): ?>
        <a href="profile/profile.php"><i class="fa fa-user"></i> <?php echo htmlspecialchars($displayText); ?></a>
      <?php else: ?>
        <a href="profile/login.php"><i class="fa fa-user"></i> Login</a>
      <?php endif; ?>
    </div>
  </div>
  <nav class="humberger__menu__nav mobile-menu">
    <ul>
      <li <?php echo ($current_page == 'index.php') ? 'class="active"' : ''; ?>><a href="./index.php">Home</a></li>
      <li <?php echo ($current_page == 'shop-grid.php') ? 'class="active"' : ''; ?>><a href="./shop-grid.php">Shop</a></li>
      <li <?php echo (in_array($current_page, ['shop-details.php', 'shoping-cart.php', 'checkout.php'])) ? 'class="active"' : ''; ?>>
        <a href="#">Pages</a>
        <ul class="header__menu__dropdown">
          <li><a href="./shop-details.php">Shop Details</a></li>
          <li><a href="./shoping-cart.php">Shoping Cart</a></li>
          <li><a href="./checkout.php">Check Out</a></li>
        </ul>
      </li>
      <li <?php echo ($current_page == 'contact.php') ? 'class="active"' : ''; ?>><a href="./contact.php">Contact</a></li>
      <li <?php echo ($current_page == 'seller/dashboard.php') ? 'class="active"' : ''; ?>><a href="./seller/dashboard.php">Dashboard</a></li>
    </ul>
  </nav>
  <div id="mobile-menu-wrap"></div>
  <div class="humberger__menu__contact">
    <ul>
      <li><i class="fa fa-envelope"></i> lapakkita@gmail.com</li>
      <li>Find Your Perfect Buy!</li>
    </ul>
  </div>
</div>
<!-- Humberger End -->

<!-- Header Section Begin -->
    <header class="header">
        <div class="header__top">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="header__top__left">
                            <ul>
                                <li><i class="fa fa-envelope"></i> lapakkita@gmail.com</li>
                                <li>Find Your Perfect Buy!</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="header__top__right">
                            <?php 
                            // Make sure we're using the same session structure as login.php
                            $userLoggedIn = isset($_SESSION['user']) && !empty($_SESSION['user']);
                        
                            if($userLoggedIn): 
                                // Extract username part from email if displayName is an email
                                $displayText = $_SESSION['user']['displayName'];
                                if (filter_var($displayText, FILTER_VALIDATE_EMAIL)) {
                                    // If displayName is an email, extract username part (before @)
                                    $displayText = explode('@', $displayText)[0];
                                }
                            ?>
                                <div class="header__top__right__auth dropdown">
                                    <a href="#" class="dropdown-toggle">
                                        <?php if(isset($_SESSION['user']['avatar']) && !empty($_SESSION['user']['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Profile" class="header-profile-img">
                                        <?php else: ?>
                                            <span class="header-profile-icon"><i class="fa fa-user"></i></span>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($displayText); ?>
                                    </a>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="profile/profile.php"><i class="fa fa-user-circle"></i> My Profile</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="profile/logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="header__top__right__auth">
                                    <a href="profile/login.php"><i class="fa fa-user"></i> Login</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="row">
                <div class="col-lg-3">
                    <div class="header__logo">
                        <a href="./index.php"><img src="img/logo.png" alt=""></a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <nav class="header__menu">
                    <ul>
                        <li <?php echo ($current_page == 'index.php') ? 'class="active"' : ''; ?>><a href="./index.php">Home</a></li>
                        <li <?php echo ($current_page == 'shop-grid.php') ? 'class="active"' : ''; ?>><a href="./shop-grid.php">Shop</a></li>
                        <li <?php echo (in_array($current_page, ['shop-details.php', 'shoping-cart.php', 'checkout.php'])) ? 'class="active"' : ''; ?>>
                        <a href="#">Pages</a>
                        <ul class="header__menu__dropdown">
                            <li><a href="./shop-details.php">Shop Details</a></li>
                            <li><a href="./shoping-cart.php">Shoping Cart</a></li>
                            <li><a href="./checkout.php">Check Out</a></li>
                        </ul>
                        </li>
                        <li <?php echo ($current_page == 'contact.php') ? 'class="active"' : ''; ?>><a href="./contact.php">Contact</a></li>
                        <li <?php echo ($current_page == 'seller/dashboard.php') ? 'class="active"' : ''; ?>><a href="./seller/dashboard.php">Dashboard</a></li>
                    </ul>
                    </nav>
                </div>
                <div class="col-lg-3">
                    <div class="header__cart">
                        <ul>
                            <li><a href="#"><i class="fa fa-heart"></i> <span>1</span></a></li>
                            <li><a href="#"><i class="fa fa-shopping-bag"></i> <span>3</span></a></li>
                        </ul>
                        <div class="header__cart__price">item: <span>$150.00</span></div>
                    </div>
                </div>
            </div>
            <div class="humberger__open">
                <i class="fa fa-bars"></i>
            </div>
        </div>
    </header>
<!-- Header Section End -->

<!-- Hero Section Begin - Completely Rebuilt with Inline Styles -->
<section style="padding: 30px 0; background: none; margin: 0;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <!-- Main search container with fixed styling -->
                <div style="background: #f8f9fa; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; width: 100%;">
                    <!-- Flex container for search and phone -->
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 20px;">
                        <!-- Search form -->
                        <div style="flex: 1; min-width: 280px;">
                            <form action="shop-grid.php" method="GET">
                                <div style="display: flex; align-items: center; background: white; border-radius: 50px; padding: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                                    <!-- Input field -->
                                    <input type="text" name="search" placeholder="What do you need?" 
                                           style="flex: 1; height: 46px; border: none; padding: 0 20px; font-size: 16px; background: transparent; width: 100%; line-height: 46px; vertical-align: middle; box-sizing: border-box;">
                                    <!-- Search button -->
                                    <button type="submit" 
                                            style="height: 42px; width: 42px; min-width: 42px; border-radius: 50%; background: #0088ff; color: white; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; margin-right: 3px; padding: 0;">
                                        <i class="fa fa-search" style="font-size: 16px;"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                        <!-- Phone support -->
                        <div style="display: flex; align-items: center; padding: 8px 15px; background: white; border-radius: 50px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                            <!-- Phone icon -->
                            <div style="width: 40px; height: 40px; min-width: 40px; background: #f5f5f5; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <i class="fa fa-phone" style="font-size: 16px; color: #0088ff;"></i>
                            </div>
                            <!-- Phone text -->
                            <div>
                                <h5 style="margin: 0; padding: 0; font-size: 15px; font-weight: 600; color: #333;">+62 888-777-2111</h5>
                                <span style="font-size: 12px; color: #777;">24/7 Support</span>
                            </div>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Hero Section End -->

