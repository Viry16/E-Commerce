<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Check if user is already verified
$user = $_SESSION['user'];
if (isset($user['is_verified']) && $user['is_verified'] == 1) {
    header('Location: ../seller/dashboard.php');
    exit;
}

// Include database functions
require_once '../includes/database.php';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $success = false;
    
    // Validate required fields
    $requiredFields = [
        'full_name' => 'Full Name',
        'phone' => 'Phone Number',
        'address' => 'Address',
        'id_card' => 'ID Card Number',
        'bank_account' => 'Bank Account Number',
        'bank_name' => 'Bank Name'
    ];
    
    foreach ($requiredFields as $field => $label) {
        if (empty($_POST[$field])) {
            $errors[] = "$label is required";
        }
    }
    
    // Validate phone number format
    if (!empty($_POST['phone']) && !preg_match('/^[0-9]{10,13}$/', $_POST['phone'])) {
        $errors[] = "Phone number must be 10-13 digits";
    }
    
    // Validate ID card format
    if (!empty($_POST['id_card']) && !preg_match('/^[0-9]{16}$/', $_POST['id_card'])) {
        $errors[] = "ID Card number must be 16 digits";
    }
    
    // Process file uploads if no errors
    if (empty($errors)) {
        $uploadDir = '../uploads/verification/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $uploads = [];
        $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        
        // Handle ID card photo upload
        if (isset($_FILES['id_card_photo']) && $_FILES['id_card_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['id_card_photo'];
            if (in_array($file['type'], $allowedTypes)) {
                $filename = uniqid('id_card_') . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                    $uploads['id_card_photo'] = $filename;
                }
            } else {
                $errors[] = "ID Card photo must be JPG, PNG, or PDF";
            }
        } else {
            $errors[] = "ID Card photo is required";
        }
        
        // Handle selfie with ID card upload
        if (isset($_FILES['selfie_id_card']) && $_FILES['selfie_id_card']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['selfie_id_card'];
            if (in_array($file['type'], $allowedTypes)) {
                $filename = uniqid('selfie_') . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                    $uploads['selfie_id_card'] = $filename;
                }
            } else {
                $errors[] = "Selfie with ID Card must be JPG, PNG, or PDF";
            }
        } else {
            $errors[] = "Selfie with ID Card is required";
        }
        
        // If all uploads successful, update user data
        if (empty($errors) && count($uploads) === 2) {
            $verificationData = [
                'full_name' => $_POST['full_name'],
                'phone' => $_POST['phone'],
                'address' => $_POST['address'],
                'id_card' => $_POST['id_card'],
                'bank_account' => $_POST['bank_account'],
                'bank_name' => $_POST['bank_name'],
                'id_card_photo' => $uploads['id_card_photo'],
                'selfie_id_card' => $uploads['selfie_id_card'],
                'is_verified' => 0, // Set to 0 initially, admin will verify
                'verification_date' => date('Y-m-d H:i:s')
            ];
            
            if (updateUserVerification($user['id'], $verificationData)) {
                $success = true;
                // Update session
                $_SESSION['user']['is_verified'] = 0;
                $_SESSION['user']['verification_status'] = 'pending';
            } else {
                $errors[] = "Failed to save verification data. Please try again.";
            }
        }
    }
}

// Get user's display name
$displayName = $user['displayName'] ?? $user['email'] ?? 'User';
if (filter_var($displayName, FILTER_VALIDATE_EMAIL)) {
    $displayName = explode('@', $displayName)[0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Account - LapakKita</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/elegant-icons.css">
    <link rel="stylesheet" href="../css/nice-select.css">
    <link rel="stylesheet" href="../css/jquery-ui.min.css">
    <link rel="stylesheet" href="../css/owl.carousel.min.css">
    <link rel="stylesheet" href="../css/slicknav.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .verify-section {
            padding: 100px 0;
            background: linear-gradient(135deg, #f5f5f5 0%, #e8f4ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .verify-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 50px;
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .verify-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0088ff, #00c6ff);
        }
        
        .verify-icon {
            font-size: 72px;
            color: #0088ff;
            margin-bottom: 25px;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        
        .verify-title {
            color: #333;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
        }
        
        .verify-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: linear-gradient(90deg, #0088ff, #00c6ff);
            border-radius: 3px;
        }
        
        .verify-subtitle {
            color: #666;
            font-size: 18px;
            line-height: 1.8;
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .verify-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 40px;
        }
        
        .verify-btn {
            padding: 15px 35px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .verify-btn-primary {
            background: linear-gradient(45deg, #0088ff, #00c6ff);
            color: #fff;
            border: none;
        }
        
        .verify-btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,136,255,0.3);
            color: #fff;
        }
        
        .verify-btn-outline {
            background: transparent;
            color: #666;
            border: 2px solid #ddd;
        }
        
        .verify-btn-outline:hover {
            background: #f8f9fa;
            color: #333;
            border-color: #ccc;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .verify-features {
            margin-top: 50px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }
        
        .feature-item {
            background: rgba(255,255,255,0.8);
            padding: 30px;
            border-radius: 15px;
            text-align: left;
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }
        
        .feature-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #0088ff, #00c6ff);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }
        
        .feature-item:hover::before {
            transform: scaleX(1);
        }
        
        .feature-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .feature-icon {
            color: #0088ff;
            font-size: 32px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .feature-item:hover .feature-icon {
            transform: scale(1.1);
        }
        
        .feature-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
        }
        
        .feature-desc {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
        }
        
        .verify-steps {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid rgba(0,0,0,0.1);
        }
        
        .step-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255,255,255,0.8);
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: linear-gradient(45deg, #0088ff, #00c6ff);
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .step-content {
            flex: 1;
        }
        
        .step-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .step-desc {
            color: #666;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .verify-section {
                padding: 50px 0;
            }
            
            .verify-card {
                padding: 30px 20px;
            }
            
            .verify-buttons {
                flex-direction: column;
            }
            
            .verify-btn {
                width: 100%;
                justify-content: center;
            }
            
            .verify-title {
                font-size: 28px;
            }
            
            .verify-subtitle {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="verify-section">
        <div class="container">
            <div class="verify-card">
                <i class="fa fa-user-check verify-icon"></i>
                <h2 class="verify-title">Welcome, <?php echo htmlspecialchars($displayName); ?>!</h2>
                <p class="verify-subtitle">Thank you for joining LapakKita. To start selling your products, you need to verify your account and register as a seller.</p>
                
                <div class="verify-buttons">
                    <a href="verify_form.php" class="verify-btn verify-btn-primary">
                        <i class="fa fa-store"></i> Register as a Seller
                    </a>
                    <a href="../index.php" class="verify-btn verify-btn-outline">
                        <i class="fa fa-arrow-left"></i> Back to Home
                    </a>
                </div>
                
                <div class="verify-features">
                    <div class="feature-item">
                        <i class="fa fa-shield-alt feature-icon"></i>
                        <h3 class="feature-title">Secure Verification</h3>
                        <p class="feature-desc">Your information is protected with industry-standard security measures and encryption.</p>
                    </div>
                    <div class="feature-item">
                        <i class="fa fa-store feature-icon"></i>
                        <h3 class="feature-title">Start Selling</h3>
                        <p class="feature-desc">Access all seller features and start growing your business with our powerful tools.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/jquery-3.3.1.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/jquery.nice-select.min.js"></script>
    <script src="../js/jquery-ui.min.js"></script>
    <script src="../js/jquery.slicknav.js"></script>
    <script src="../js/mixitup.min.js"></script>
    <script src="../js/owl.carousel.min.js"></script>
    <script src="../js/main.js"></script>
</body>
</html> 