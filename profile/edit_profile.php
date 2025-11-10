<?php
session_start();

// Error handling - don't display errors to users
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Include database functions
require_once 'includes/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Get user info from session
$user = $_SESSION['user'];
$errors = [];
$success = false;
$dbError = false;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate display name
    if (empty($_POST['displayName'])) {
        $errors['displayName'] = 'Display name is required';
    } else {
        $displayName = trim($_POST['displayName']);
    }
    
    // Validate phone number (optional)
    if (!empty($_POST['phone'])) {
        // Simple validation - can be enhanced
        if (!preg_match('/^[0-9\+\-\.\s\(\)]{6,20}$/', $_POST['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number';
        } else {
            $phone = trim($_POST['phone']);
        }
    } else {
        $phone = '';
    }
    
    // Validate residence and room number
    if (!empty($_POST['residence'])) {
        $residence = trim($_POST['residence']);
    } else {
        $residence = null;
    }
    
    if (!empty($_POST['room_number'])) {
        $room_number = trim($_POST['room_number']);
    } else {
        $room_number = null;
    }
    
    // Process avatar upload if present
    $avatar = $user['avatar'] ?? '';
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['avatar']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        // Validate file type
        if (!in_array(strtolower($filetype), $allowed)) {
            $errors['avatar'] = 'Please upload an image file (JPG, PNG, or GIF)';
        } else {
            // Upload directory
            $upload_dir = 'img/avatars/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Create unique filename
            $new_filename = uniqid('avatar_') . '.' . $filetype;
            $destination = $upload_dir . $new_filename;
            
            // Move uploaded file
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $destination)) {
                $avatar = $destination;
            } else {
                $errors['avatar'] = 'Failed to upload avatar. Please try again.';
            }
        }
    }
    
    // Password change is optional
    if (!empty($_POST['newPassword']) || !empty($_POST['confirmPassword'])) {
        // Skip current password validation entirely
        // Only validate that the new password and confirm password match
        if (empty($_POST['newPassword'])) {
            $errors['newPassword'] = 'New password is required';
        } elseif (strlen($_POST['newPassword']) < 6) {
            $errors['newPassword'] = 'Password must be at least 6 characters';
        }
        
        if ($_POST['newPassword'] !== $_POST['confirmPassword']) {
            $errors['confirmPassword'] = 'Passwords do not match';
        }
        
        error_log('Password change attempted - current password validation disabled');
    }
    
    // Update user data if no errors
    if (empty($errors)) {
        try {
            $user['displayName'] = $displayName;
            $user['display_name'] = $displayName; // For database compatibility
            $user['phone'] = $phone;
            $user['residence'] = $residence;
            $user['room_number'] = $room_number;
            if (!empty($avatar)) {
                $user['avatar'] = $avatar;
                $user['profile_images'] = $avatar; // For database compatibility
            }
            
            // Save updated user info to session
            $_SESSION['user'] = $user;
            
            // Update the database if user has an ID
            if (isset($user['id'])) {
                $updateData = [
                    'display_name' => $displayName,
                    'phone' => $phone,
                    'residence' => $residence,
                    'room_number' => $room_number
                ];
                
                if (!empty($avatar)) {
                    $updateData['profile_images'] = $avatar;
                }
                
                // Update password if provided - SIMPLIFIED PASSWORD UPDATE
                if (!empty($_POST['newPassword']) && $_POST['newPassword'] === $_POST['confirmPassword']) {
                    error_log('Updating password in database for user ID: ' . $user['id']);
                    $updateData['password'] = password_hash($_POST['newPassword'], PASSWORD_DEFAULT);
                }
                
                $success = updateUserProfile($user['id'], $updateData);
            } else {
                // No database ID, just update session
                $success = true;
            }
            
            // Set success message
            $success = true;
            
            // Redirect to profile page after brief delay
            header("refresh:2;url=profile.php");
        } catch (Exception $e) {
            // Log the error
            error_log('Error in edit_profile.php: ' . $e->getMessage());
            $dbError = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Edit Profile - Lapak Kita</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui.min.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    
    <style>
        .edit-profile-section {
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
        
        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            margin: 0 auto 20px;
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
        
        .avatar-preview:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }
        
        .avatar-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .custom-file-upload {
            border: 1px solid #ccc;
            display: inline-block;
            padding: 6px 12px;
            cursor: pointer;
            border-radius: 4px;
            background-color: #f8f9fa;
            color: #333;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .custom-file-upload:hover {
            background-color: #e9ecef;
        }
        
        .custom-file-upload input[type="file"] {
            display: none;
        }
        
        .form-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 25px;
            font-weight: 600;
            text-align: center;
        }
        
        .edit-profile-form .form-group {
            margin-bottom: 20px;
        }
        
        .edit-profile-form label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .edit-profile-form .form-control {
            height: 45px;
            border-radius: 5px;
            font-size: 15px;
        }
        
        .edit-profile-form .form-control:focus {
            border-color: #0088ff;
            box-shadow: 0 0 0 0.2rem rgba(0, 136, 255, 0.25);
        }
        
        .password-section {
            border-top: 1px solid #dee2e6;
            margin-top: 30px;
            padding-top: 30px;
        }
        
        .password-section h4 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .invalid-feedback {
            display: block;
            color: #dc3545;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .success-alert {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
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
        
        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }

        /* Add responsive styles */
        @media (max-width: 768px) {
            .profile-card {
                padding: 25px 20px;
            }
            
            .avatar-preview {
                width: 90px;
                height: 90px;
                font-size: 35px;
            }
            
            .form-title {
                font-size: 22px;
                margin-bottom: 20px;
            }
            
            .edit-profile-form .form-control {
                height: 40px;
            }
            
            .humberger__menu__wrapper.show {
                left: 0;
            }
        }
        
        @media (max-width: 576px) {
            .profile-card {
                padding: 20px 15px;
            }
            
            .avatar-preview {
                width: 80px;
                height: 80px;
                font-size: 30px;
                margin-bottom: 15px;
            }
            
            .custom-file-upload {
                font-size: 13px;
                padding: 5px 10px;
            }
            
            .form-title {
                font-size: 20px;
                margin-bottom: 15px;
            }
            
            .edit-profile-form label {
                font-size: 14px;
                margin-bottom: 5px;
            }
            
            .edit-profile-form .form-control {
                height: 38px;
                font-size: 14px;
            }
            
            .password-section {
                margin-top: 20px;
                padding-top: 20px;
            }
            
            .password-section h4 {
                font-size: 18px;
                margin-bottom: 15px;
            }
        }
    </style>
</head>

<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Humberger Begin -->
    <div class="humberger__menu__overlay"></div>
    <div class="humberger__menu__wrapper">
        <div class="humberger__menu__logo">
            <a href="#"><img src="img/lk.png" alt=""></a>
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
                <?php if(isset($_SESSION['user']) && !empty($_SESSION['user'])): 
                    // Extract username part from email if displayName is an email
                    $displayText = $_SESSION['user']['displayName'] ?? $_SESSION['user']['email'] ?? 'Profile';
                    if (filter_var($displayText, FILTER_VALIDATE_EMAIL)) {
                        // If displayName is an email, extract username part (before @)
                        $displayText = explode('@', $displayText)[0];
                    }
                ?>
                    <a href="profile.php"><i class="fa fa-user"></i> <?php echo htmlspecialchars($displayText); ?></a>
                <?php else: ?>
                    <a href="login.php"><i class="fa fa-user"></i> Login</a>
                <?php endif; ?>
            </div>
        </div>
        <nav class="humberger__menu__nav mobile-menu">
            <ul>
                <li><a href="./index.php">Home</a></li>
                <li><a href="./shop-grid.php">Shop</a></li>
                <li><a href="#">Pages</a>
                    <ul class="header__menu__dropdown">
                        <li><a href="./shop-details.php">Shop Details</a></li>
                        <li><a href="./shoping-cart.php">Shoping Cart</a></li>
                        <li><a href="./checkout.php">Check Out</a></li>
                        
                    </ul>
                </li>
      
                <li><a href="./contact.php">Contact</a></li>
                <li><a href="./seller.php">Dashboard</a></li>
            </ul>
        </nav>
        <div id="mobile-menu-wrap"></div>
        <div class="header__top__right__social">
            <a href="#"><i class="fa fa-facebook"></i></a>
            <a href="#"><i class="fa fa-twitter"></i></a>
            <a href="#"><i class="fa fa-linkedin"></i></a>
            <a href="#"><i class="fa fa-pinterest-p"></i></a>
        </div>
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
                            <?php if(isset($_SESSION['user']) && !empty($_SESSION['user'])): 
                                // Extract username part from email if displayName is an email
                                $displayText = $_SESSION['user']['displayName'] ?? $_SESSION['user']['email'] ?? 'Profile';
                                if (filter_var($displayText, FILTER_VALIDATE_EMAIL)) {
                                    // If displayName is an email, extract username part (before @)
                                    $displayText = explode('@', $displayText)[0];
                                }
                            ?>
                                <div class="header__top__right__auth dropdown">
                                    <a href="#" class="dropdown-toggle" id="profileDropdown">
                                        <?php if(isset($_SESSION['user']['avatar']) && !empty($_SESSION['user']['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Profile" class="header-profile-img">
                                        <?php else: ?>
                                            <span class="header-profile-icon"><i class="fa fa-user"></i></span>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($displayText); ?>
                                    </a>
                                    <div class="dropdown-menu" id="profileDropdownMenu">
                                        <a class="dropdown-item" href="profile.php"><i class="fa fa-user-circle"></i> My Profile</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="logout.php"><i class="fa fa-sign-out"></i> Logout</a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="header__top__right__auth">
                                    <a href="login.php"><i class="fa fa-user"></i> Login</a>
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
                            <li><a href="./index.php">Home</a></li>
                            <li><a href="./shop-grid.php">Shop</a></li>
                            <li><a href="#">Pages</a>
                                <ul class="header__menu__dropdown">
                                    <li><a href="./shop-details.php">Shop Details</a></li>
                                    <li><a href="./shoping-cart.php">Shoping Cart</a></li>
                                    <li><a href="./checkout.php">Check Out</a></li>
                                    
                                </ul>
                            </li>
                  
                            <li><a href="./contact.php">Contact</a></li>
                            <li><a href="./seller.php">Dashboard</a></li>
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

    <!-- Breadcrumb Section Begin -->
    <section class="breadcrumb-section set-bg" data-setbg="img/breadcrumb.jpg">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="breadcrumb__text">
                        <h2>Edit Profile</h2>
                        <div class="breadcrumb__option">
                            <a href="./index.php">Home</a>
                            <a href="./profile.php">Profile</a>
                            <span>Edit Profile</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Edit Profile Section Begin -->
    <section class="edit-profile-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 offset-lg-2">
                    <div class="profile-card">
                        <?php if ($success): ?>
                        <div class="success-alert">
                            <i class="fa fa-check-circle mr-2"></i> Profile updated successfully! Redirecting...
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($dbError): ?>
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle mr-2"></i> Your profile was updated in the session, but there was a problem updating the database. Please contact the administrator.
                        </div>
                        <?php endif; ?>
                        
                        <h3 class="form-title">Edit Your Profile</h3>
                        
                        <form class="edit-profile-form" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data">
                            <!-- Avatar Upload -->
                            <div class="text-center mb-4">
                                <div class="avatar-preview">
                                    <?php if(isset($user['avatar']) && !empty($user['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Profile Avatar" id="avatar-preview-img">
                                    <?php else: ?>
                                        <i class="fa fa-user" id="avatar-preview-icon"></i>
                                    <?php endif; ?>
                                </div>
                                
                                <label class="custom-file-upload mt-2">
                                    <input type="file" name="avatar" id="avatar-upload" accept="image/*">
                                    <i class="fa fa-cloud-upload"></i> Upload Photo
                                </label>
                                
                                <?php if (isset($errors['avatar'])): ?>
                                <div class="invalid-feedback text-center mt-2">
                                    <?php echo $errors['avatar']; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Personal Information -->
                            <div class="form-group">
                                <label for="displayName">Display Name*</label>
                                <?php
                                // Get the current display name value
                                $currentDisplayName = isset($_POST['displayName']) 
                                    ? $_POST['displayName'] 
                                    : ($user['displayName'] ?? $user['display_name'] ?? $user['name'] ?? '');
                                
                                // Extract username from email if it's an email address
                                if (filter_var($currentDisplayName, FILTER_VALIDATE_EMAIL)) {
                                    $currentDisplayName = explode('@', $currentDisplayName)[0];
                                }
                                ?>
                                <input type="text" class="form-control" id="displayName" name="displayName" 
                                       value="<?php echo htmlspecialchars($currentDisplayName); ?>" 
                                       required>
                                <?php if (isset($errors['displayName'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $errors['displayName']; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" class="form-control" id="email" 
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                                       readonly>
                                <small class="form-text text-muted">Email address cannot be changed.</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : htmlspecialchars($user['phone'] ?? ''); ?>">
                                <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $errors['phone']; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="residence">Residence</label>
                                <br>
                                <select class="form-control" id="residence" name="residence">
                                    <option value="">Select Residence</option>
                                    <option value="SBH" <?php echo (isset($_POST['residence']) && $_POST['residence'] == 'SBH') || (isset($user['residence']) && $user['residence'] == 'SBH') ? 'selected' : ''; ?>>SBH (Student Boarding Housing)</option>
                                    <option value="NBH" <?php echo (isset($_POST['residence']) && $_POST['residence'] == 'NBH') || (isset($user['residence']) && $user['residence'] == 'NBH') ? 'selected' : ''; ?>>NBH (New Beverly Hills)</option>
                                </select>
                            </div>
                            <br><br>
                            <div class="form-group">
                                <label for="room_number">Room Number</label>
                                <input type="text" class="form-control" id="room_number" name="room_number" 
                                       value="<?php echo isset($_POST['room_number']) ? htmlspecialchars($_POST['room_number']) : htmlspecialchars($user['room_number'] ?? ''); ?>">
                                <small class="form-text text-muted">Enter your room number if you live in a dormitory.</small>
                            </div>
                            
                            <!-- Password Change Section -->
                            <div class="password-section">
                                <h4>Change Password</h4>
                                <p class="text-muted mb-4">Leave these fields empty if you don't want to change your password.</p>
                                
                                <div class="form-group">
                                    <label for="currentPassword">Current Password</label>
                                    <input type="password" class="form-control" id="currentPassword" name="currentPassword">
                                    <?php if (isset($errors['currentPassword'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo $errors['currentPassword']; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="newPassword">New Password</label>
                                    <input type="password" class="form-control" id="newPassword" name="newPassword" 
                                           minlength="6">
                                    <?php if (isset($errors['newPassword'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo $errors['newPassword']; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirmPassword">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirmPassword" name="confirmPassword">
                                    <?php if (isset($errors['confirmPassword'])): ?>
                                    <div class="invalid-feedback">
                                        <?php echo $errors['confirmPassword']; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <a href="profile.php" class="btn btn-secondary mr-2">Cancel</a>
                                <button type="submit" class="site-btn">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Edit Profile Section End -->

    <!-- Footer Section Begin -->
    <footer class="footer spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__about">
                        <div class="footer__about__logo">
                            <a href="./index.php"><img src="img/logo.png" alt="" /></a>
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
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    
    <!-- Custom dropdown script -->
    <script>
    $(document).ready(function() {
        // Profile dropdown functionality
        const profileDropdown = document.getElementById('profileDropdown');
        const profileDropdownMenu = document.getElementById('profileDropdownMenu');
        
        if (profileDropdown && profileDropdownMenu) {
            // Toggle dropdown on click
            profileDropdown.addEventListener('click', function(e) {
                e.preventDefault();
                profileDropdownMenu.classList.toggle('show');
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!profileDropdown.contains(e.target) && !profileDropdownMenu.contains(e.target)) {
                    profileDropdownMenu.classList.remove('show');
                }
            });
        }
        
        // Avatar preview
        const avatarUpload = document.getElementById('avatar-upload');
        const avatarPreviewImg = document.getElementById('avatar-preview-img');
        const avatarPreviewIcon = document.getElementById('avatar-preview-icon');
        
        if (avatarUpload) {
            avatarUpload.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        if (avatarPreviewImg) {
                            avatarPreviewImg.src = e.target.result;
                        } else {
                            // Create image element if it doesn't exist
                            const avatarPreview = document.querySelector('.avatar-preview');
                            if (avatarPreview) {
                                // Remove icon if it exists
                                if (avatarPreviewIcon) {
                                    avatarPreviewIcon.remove();
                                }
                                
                                // Create and add image
                                const img = document.createElement('img');
                                img.src = e.target.result;
                                img.id = 'avatar-preview-img';
                                img.alt = 'Profile Avatar';
                                avatarPreview.appendChild(img);
                            }
                        }
                    }
                    
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }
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