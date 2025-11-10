<?php
session_start();

// Error handling - don't display errors to users
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Include database functions
require_once '../includes/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Get user info from session
$user = $_SESSION['user'];

// If user has an ID, get fresh data from database
try {
    if (isset($user['id'])) {
        $dbUser = getUserById($user['id']);
        if ($dbUser) {
            // Update session with fresh database data
            $user = array_merge($user, $dbUser);
            $_SESSION['user'] = $user;
        }
    }
    
    // Get user's addresses - using try-catch to handle any potential errors
    $addresses = isset($user['id']) ? getUserAddresses($user['id']) : [];
    
    // Get user's recent orders - using try-catch to handle any potential errors
    $recentOrders = isset($user['id']) ? getUserOrders($user['id'], 3) : [];
} catch (Exception $e) {
    // Log the error but don't display it to the user
    error_log('Error in profile.php: ' . $e->getMessage());
    
    // Initialize empty data structures to prevent errors
    $addresses = [];
    $recentOrders = [];
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>My Profile - Lapak Kita</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="../css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="../css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="../css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="../css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="../css/jquery-ui.min.css" type="text/css">
    <link rel="stylesheet" href="../css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="../css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="../css/style.css" type="text/css">
    
    <style>
        .profile-section {
            padding: 80px 0;
            background-color: #f5f5f5;
        }
        
        .profile-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 20px;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: #0088ff;
            border: 3px solid #fff;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
        }
        
        .profile-avatar:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-info h2 {
            margin-bottom: 5px;
            color: #333;
        }
        
        .profile-info p {
            color: #6c757d;
            margin-bottom: 0;
        }
        
        .profile-stats {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            flex: 1;
            min-width: 120px;
            border-radius: 8px;
            background-color: #f8f9fa;
            margin: 5px;
        }
        
        .stat-item h4 {
            font-size: 24px;
            color: #0088ff;
            margin-bottom: 5px;
        }
        
        .stat-item p {
            margin-bottom: 0;
            color: #6c757d;
        }
        
        .profile-action-btn {
            display: block;
            background-color: #0088ff;
            color: #fff;
            padding: 10px 20px;
            border-radius: 5px;
            text-align: center;
            text-decoration: none;
            margin-top: 10px;
            transition: all 0.3s;
        }
        
        .profile-action-btn:hover {
            background-color: #0066cc;
            color: #fff;
        }
        
        .tab-section {
            margin-top: 30px;
        }
        
        .nav-tabs {
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 20px;
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            padding: 10px 15px;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link.active {
            color: #0088ff;
            background: transparent;
            border-bottom: 2px solid #0088ff;
        }
        
        .order-item {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .order-products {
            margin-bottom: 10px;
        }
        
        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .order-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-processing {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .header__top__right__auth.dropdown {
            position: relative;
        }
        
        .header__top__right__auth .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            z-index: 1000;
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
        
        .address-card {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .address-type {
            font-weight: 600;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
        }
        
        .settings-form .form-group {
            margin-bottom: 20px;
        }
        
        .settings-form label {
            font-weight: 600;
            color: #333;
        }
        
        /* Improved hamburger menu styles */
        .humberger__menu__wrapper {
            z-index: 1000;
        }
        
        .humberger__menu__overlay {
            z-index: 999;
        }
        
        .humberger__open {
            color: #0088ff;
        }
        
        .humberger__open:hover {
            color: #0066cc;
        }
        
        .site-btn {
            background-color: #0088ff;
        }
        
        .site-btn:hover {
            background-color: #0066cc;
        }
        
        /* Media queries for responsiveness */
        @media (max-width: 768px) {
            .profile-avatar {
                width: 80px;
                height: 80px;
                font-size: 30px;
                margin-right: 15px;
            }
            
            .profile-header {
                justify-content: center;
                text-align: center;
            }
            
            .profile-info {
                margin-top: 15px;
                text-align: center;
                width: 100%;
            }
            
            .profile-stats .stat-item {
                min-width: 90px;
                padding: 10px;
            }
            
            .humberger__menu__wrapper.show {
                left: 0;
            }
        }
        
        @media (max-width: 576px) {
            .profile-card {
                padding: 20px 15px;
            }
            
            .profile-avatar {
                width: 70px;
                height: 70px;
                font-size: 25px;
                margin: 0 auto 15px;
            }
            
            .profile-header {
                flex-direction: column;
            }
            
            .profile-info {
                text-align: center;
            }
            
            .profile-stats {
                justify-content: center;
            }
            
            .profile-stats .stat-item {
                min-width: 80px;
                margin: 5px 2px;
            }
            
            .nav-tabs .nav-link {
                padding: 8px 10px;
                font-size: 14px;
            }
        }
        
        /* Profile image styles for header */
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
    </style>
</head>

<body>
    <?php include '../includes/header.php'; ?> 

    <!-- Breadcrumb Section Begin -->
    <section class="breadcrumb-section set-bg" data-setbg="../img/breadcrumb.jpg">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="breadcrumb__text">
                        <h2>My Profile</h2>
                        <div class="breadcrumb__option">
                            <a href="./index.php">Home</a>
                            <span>Profile</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Profile Section Begin -->
    <section class="profile-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <div class="profile-card">
                        <div class="profile-header">
                            <div class="profile-avatar">
                                <?php if(isset($user['avatar']) && !empty($user['avatar'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Profile Avatar">
                                <?php else: ?>
                                    <i class="fa fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <div class="profile-info">
                                <?php 
                                // Get display name or email
                                $displayName = $user['displayName'] ?? $user['display_name'] ?? $user['name'] ?? 'User';
                                
                                // Extract username from email if it's an email address
                                if (filter_var($displayName, FILTER_VALIDATE_EMAIL)) {
                                    $displayName = explode('@', $displayName)[0];
                                }
                                ?>
                                <h2><?php echo htmlspecialchars($displayName); ?></h2>
                                <p><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                                <?php if(isset($user['residence']) && !empty($user['residence'])): ?>
                                <p>
                                    <i class="fa fa-home"></i> 
                                    <?php echo $user['residence'] == 'SBH' ? 'Student Boarding Housing' : 'New Beverly Hills'; ?>
                                    <?php if(isset($user['room_number']) && !empty($user['room_number'])): ?>
                                        - Room <?php echo htmlspecialchars($user['room_number']); ?>
                                    <?php endif; ?>
                                </p>
                                <?php endif; ?>
                                <?php if(isset($user['phone']) && !empty($user['phone'])): ?>
                                <p><i class="fa fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="profile-stats">
                            <div class="stat-item">
                                <h4>0</h4>
                                <p>Orders</p>
                            </div>
                            <div class="stat-item">
                                <h4>0</h4>
                                <p>Reviews</p>
                            </div>
                            <div class="stat-item">
                                <h4>0</h4>
                                <p>Points</p>
                            </div>
                        </div>
                        
                        <a href="edit_profile.php" class="profile-action-btn">Edit Profile</a>
                    </div>
                    
                    <div class="profile-card">
                        <h4>Account Menu</h4>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><a href="#" class="text-dark"><i class="fa fa-shopping-basket mr-2"></i> My Orders</a></li>
                            <li class="list-group-item"><a href="#" class="text-dark"><i class="fa fa-heart mr-2"></i> Wishlist</a></li>
                            <li class="list-group-item"><a href="#" class="text-dark"><i class="fa fa-map-marker mr-2"></i> Addresses</a></li>
                            <li class="list-group-item"><a href="#" class="text-dark"><i class="fa fa-credit-card mr-2"></i> Payment Methods</a></li>
                            <li class="list-group-item"><a href="#" class="text-dark"><i class="fa fa-cog mr-2"></i> Account Settings</a></li>
                        </ul>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="profile-card tab-section">
                        <ul class="nav nav-tabs" id="profileTab" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="orders-tab" data-toggle="tab" href="#orders" role="tab">Recent Orders</a>
                            </li>
                        </ul>
                        
                        <div class="tab-content" id="profileTabContent">
                            <!-- Orders Tab -->
                            <div class="tab-pane fade show active" id="orders" role="tabpanel">
                                <h4 class="mb-4">Your Recent Orders</h4>
                                
                                <?php if (empty($recentOrders)): ?>
                                <div class="alert alert-info">
                                    You don't have any orders yet. <a href="./shop-grid.php">Start shopping</a> to place your first order!
                                </div>
                                <?php else: ?>
                                
                                <?php foreach ($recentOrders as $order): ?>
                                <div class="order-item">
                                    <div class="order-header">
                                        <span><strong>Order #:</strong> <?php echo htmlspecialchars($order['order_number']); ?></span>
                                        <span><?php echo date('F j, Y', strtotime($order['order_date'])); ?></span>
                                    </div>
                                    <div class="order-products">
                                        <?php if (!empty($order['items'])): ?>
                                        <p>
                                            <?php 
                                            $itemList = [];
                                            foreach ($order['items'] as $item) {
                                                $itemList[] = $item['quantity'] . ' x ' . $item['product_name'];
                                            }
                                            echo implode(', ', $itemList);
                                            ?>
                                        </p>
                                        <?php else: ?>
                                        <p>Order details not available</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="order-footer">
                                        <span><strong>Total:</strong> Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                                        <span class="order-status status-<?php echo strtolower($order['status']); ?>"><?php echo ucfirst($order['status']); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                
                                <?php endif; ?>
                                
                                <div class="text-center mt-4">
                                    <a href="#" class="site-btn">View All Orders</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Profile Section End -->

    <!-- Footer Section Begin -->
    <footer class="footer spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__about">
                        <div class="footer__about__logo">
                            <a href="../index.php"><img src="../img/logo.png" alt="" /></a>
                        </div>
                        <ul>
                            <li>Cikarang Utara, Jawa Barat</li>
                            <li>Phone: +62 888-777-2111</li>
                            <li>Email: lapakkita@gmail.com</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 col-sm-6 offset-lg-1">
                    <div class="footer__widget">
                        <h6>Useful Links</h6>
                        <ul>
                            <li><a href="#">About Us</a></li>
                            <li><a href="#">About Our Shop</a></li>
                            <li><a href="#">Secure Shopping</a></li>
                            <li><a href="#">Delivery infomation</a></li>
                            <li><a href="#">Privacy Policy</a></li>
                            <li><a href="#">Our Sitemap</a></li>
                        </ul>
                        <ul>
                            <li><a href="#">Who We Are</a></li>
                            <li><a href="#">Our Services</a></li>
                            <li><a href="#">Projects</a></li>
                            <li><a href="#">Contact</a></li>
                            <li><a href="#">Innovation</a></li>
                            <li><a href="#">Testimonials</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-12">
                    <div class="footer__widget">
                        <h6>Join Our Newsletter Now</h6>
                        <p>
                            Get E-mail updates about our latest shop and special offers.
                        </p>
                        <form action="#">
                            <input type="text" placeholder="Enter your mail" />
                            <button type="submit" class="site-btn">Subscribe</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="footer__copyright">
                        <div class="footer__copyright__text">
                            <p>
                                Copyright &copy;
                                <script>
                                    document.write(new Date().getFullYear());
                                </script>
                                All rights reserved | Project Group 5 Empowerment
                            </p>
                        </div>
                        <div class="footer__copyright__payment">
                            <img src="img/qris.png" alt="" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer Section End -->

    <!-- Js Plugins -->
    <script src="../js/jquery-3.3.1.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/jquery.nice-select.min.js"></script>
    <script src="../js/jquery-ui.min.js"></script>
    <script src="../js/jquery.slicknav.js"></script>
    <script src="../js/mixitup.min.js"></script>
    <script src="../js/owl.carousel.min.js"></script>
    <script src="../js/main.js"></script>
    
    <!-- Custom dropdown and mobile menu script -->
    <script>
    $(document).ready(function() {
        // Profile dropdown functionality
        $('.header__top__right__auth.dropdown .dropdown-toggle').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).siblings('.dropdown-menu').toggleClass('show');
        });
        
        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.header__top__right__auth.dropdown').length) {
                $('.header__top__right__auth .dropdown-menu').removeClass('show');
            }
        });
    });
    </script>
    
    <!-- Direct hamburger menu implementation -->
    <script>
    // Execute immediately after page load
    $(window).on('load', function() {
        console.log("Window loaded - initializing hamburger menu");
        
        // Try to manually fix the hamburger menu
        $(".humberger__open").off('click').on("click", function() {
            console.log("Hamburger clicked");
            $(".humberger__menu__wrapper").addClass("show__humberger__menu__wrapper");
            $(".humberger__menu__overlay").addClass("active");
            $("body").addClass("over_hid");
        });
        
        $(".humberger__menu__overlay").off('click').on("click", function() {
            console.log("Overlay clicked");
            $(".humberger__menu__wrapper").removeClass("show__humberger__menu__wrapper");
            $(".humberger__menu__overlay").removeClass("active");
            $("body").removeClass("over_hid");
        });
        
        // Add click handler directly to the element as a backup
        const hamburgerOpen = document.querySelector('.humberger__open');
        if (hamburgerOpen) {
            hamburgerOpen.addEventListener('click', function() {
                console.log("Direct click handler triggered");
                document.querySelector('.humberger__menu__wrapper').classList.add('show__humberger__menu__wrapper');
                document.querySelector('.humberger__menu__overlay').classList.add('active');
                document.body.classList.add('over_hid');
            });
        }
    });
    </script>
</body>

</html> 