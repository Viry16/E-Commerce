<?php
session_start();

// Include database functions
require_once '../includes/database.php';

// Check if user is logged in
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Get user data
$user = $_SESSION['user'];
$userId = $user['id'];

// Check if user is already verified
if (isset($user['is_verified']) && $user['is_verified'] == 1) {
    header('Location: seller/dashboard.php');
    exit;
}

// Get user's existing profile data
$userData = getUserProfile($userId);

// Check if user has already submitted verification
$verificationData = getSellerVerification($userId);
if ($verificationData && $verificationData['status'] === 'pending') {
    $errors[] = "You have already submitted your verification request. Please wait for admin approval.";
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $success = false;
    
    // Validate required fields
    $requiredFields = [
        'full_name' => 'Full Name',
        'phone' => 'Phone Number',
        'bank_account_name' => 'Bank Account Name',
        'bank_account_number' => 'Bank Account Number',
        'bank_name' => 'Bank Name'
    ];
    
    // Add dormitory specific validations
    if ($_POST['is_dormitory'] == 1) {
        $requiredFields['dormitory_type'] = 'Dormitory Type';
        $requiredFields['room_number'] = 'Room Number';
        
        // Validate room number format
        if ($_POST['dormitory_type'] === 'sbh' && !preg_match('/^[A-Z][0-9]{3}$/', $_POST['room_number'])) {
            $errors[] = "Please enter a valid SBH room number (e.g., H101)";
        } elseif ($_POST['dormitory_type'] === 'nbh' && !preg_match('/^[A-Z][0-9]{2}-[0-9]{2}-[0-9]{2}$/', $_POST['room_number'])) {
            $errors[] = "Please enter a valid NBH room number (e.g., A11-11-11)";
        }
    } else {
        $requiredFields['place_name'] = 'Place Name';
        $requiredFields['room_number_non'] = 'Room Number';
        $requiredFields['full_address'] = 'Full Address';
    }
    
    foreach ($requiredFields as $field => $label) {
        if (empty($_POST[$field])) {
            $errors[] = "Please fill in your $label";
        }
    }
    
    // Validate phone number format
    if (!empty($_POST['phone']) && !preg_match('/^[0-9]{10,13}$/', $_POST['phone'])) {
        $errors[] = "Please enter a valid phone number (10-13 digits)";
    }
    
    // Validate bank account number
    if (!empty($_POST['bank_account_number']) && !preg_match('/^[0-9]+$/', $_POST['bank_account_number'])) {
        $errors[] = "Please enter a valid bank account number (numbers only)";
    }
    
    // Process file uploads if no errors
    if (empty($errors)) {
        // Update user profile if needed
        $updateProfile = false;
        $profileData = [];
        
        // Check if profile data needs to be updated
        if (!isset($userData['display_name']) || empty($userData['display_name']) || 
            !isset($userData['phone']) || empty($userData['phone']) ||
            !isset($userData['is_dormitory']) || !isset($userData['full_address'])) {
            
            // Validate and sanitize profile data
            $fullName = trim($_POST['full_name']);
            if (strlen($fullName) < 3) {
                $errors[] = "Your full name should be at least 3 characters long";
            } else {
                $profileData['display_name'] = $fullName;
                $updateProfile = true;
            }
            
            $phone = trim($_POST['phone']);
            if (!preg_match('/^[0-9]{10,13}$/', $phone)) {
                $errors[] = "Please enter a valid phone number (10-13 digits)";
            } else {
                $profileData['phone'] = $phone;
                $updateProfile = true;
            }
            
            // Handle address data
            $profileData['is_dormitory'] = isset($_POST['is_dormitory']) ? 1 : 0;
            if ($profileData['is_dormitory']) {
                $profileData['dormitory_type'] = $_POST['dormitory_type'];
                $profileData['room_number'] = $_POST['room_number'];
                $profileData['full_address'] = $_POST['dormitory_type'] . ' ' . $_POST['room_number'];
            } else {
                $profileData['place_name'] = $_POST['place_name'];
                $profileData['room_number'] = $_POST['room_number_non'];
                $profileData['full_address'] = $_POST['full_address'];
            }
            
            // Always use email from session
            $profileData['email'] = $_SESSION['user']['email'];
            
            // Debug logging
            error_log("Profile Data to Update: " . print_r($profileData, true));
            
            // Only attempt to update if we have new data to update
            if ($updateProfile && !empty($profileData) && empty($errors)) {
                error_log("Attempting to update profile for user ID: " . $userId);
                error_log("SQL Query: " . $sql);
                error_log("Parameters: " . print_r($params, true));
                if (!updateUserProfile($userId, $profileData)) {
                    error_log("Failed to update profile for user ID: " . $userId);
                    $errors[] = "We couldn't save your profile information. Please make sure all fields are filled correctly and try again.";
                } else {
                    error_log("Successfully updated profile for user ID: " . $userId);
                }
            }
        }
        
        // Process verification data
        if (empty($errors)) {
            $verificationData = [
                'is_dormitory' => isset($profileData['is_dormitory']) ? $profileData['is_dormitory'] : $userData['is_dormitory'],
                'dormitory_type' => isset($profileData['dormitory_type']) ? $profileData['dormitory_type'] : $userData['dormitory_type'],
                'room_number' => isset($profileData['room_number']) ? $profileData['room_number'] : $userData['room_number'],
                'place_name' => isset($profileData['place_name']) ? $profileData['place_name'] : $userData['place_name'],
                'full_address' => isset($profileData['full_address']) ? $profileData['full_address'] : $userData['full_address'],
                'bank_account_name' => trim($_POST['bank_account_name']),
                'bank_account_number' => trim($_POST['bank_account_number']),
                'bank_name' => trim($_POST['bank_name']),
                'digital_payments' => isset($_POST['digital_payments']) ? $_POST['digital_payments'] : [],
                'qris_qr_path' => null,
                'dana_qr_path' => null,
                'ovo_qr_path' => null,
                'gopay_qr_path' => null
            ];
            
            // Debug logging
            error_log("Preparing verification data: " . print_r($verificationData, true));
            
            // Process QR code uploads
            $uploadDir = '../uploads/verification/';
            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0755, true)) {
                    $errors[] = "We're having trouble creating the upload directory. Please try again later or contact support.";
                }
            }
            
            $allowedTypes = ['image/jpeg', 'image/png'];
            $qrUploadSuccess = true;
            
            foreach ($_POST['digital_payments'] ?? [] as $paymentType) {
                if (isset($_FILES[$paymentType . '_qr']) && $_FILES[$paymentType . '_qr']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES[$paymentType . '_qr'];
                    if (in_array($file['type'], $allowedTypes)) {
                        $filename = uniqid($paymentType . '_qr_') . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                            $verificationData[$paymentType . '_qr_path'] = $filename;
                            error_log("Successfully uploaded QR code for $paymentType: $filename");
                        } else {
                            $qrUploadSuccess = false;
                            $errors[] = "We couldn't upload your $paymentType QR code. Please try again.";
                            error_log("Failed to upload QR code for $paymentType");
                        }
                    } else {
                        $qrUploadSuccess = false;
                        $errors[] = "Your $paymentType QR code must be in JPG or PNG format";
                        error_log("Invalid file type for $paymentType QR code: " . $file['type']);
                    }
                }
            }
            
            if (empty($errors) && $qrUploadSuccess) {
                error_log("Attempting to update verification data for user ID: " . $userId);
                if (updateUserVerification($userId, $verificationData)) {
                    // Set success message in session
                    $_SESSION['success_message'] = "Your verification request has been submitted successfully! Our team will review your information and get back to you soon.";
                    $_SESSION['redirect_url'] = "verification_loading.php";
                    
                    // Redirect to loading page
                    header('Location: verification_loading.php');
                    exit;
                } else {
                    $errors[] = "We couldn't save your verification data. Please check your information and try again.";
                    error_log("Failed to update verification data for user ID: " . $userId);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Verification - LapakKita</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f5f5 0%, #e8f4ff 100%);
            min-height: 100vh;
            padding: 35px 0;
        }
        
        .verification-section {
            padding: 35px 0;
        }
        
        .verification-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            padding: 40px;
            margin-bottom: 30px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .verification-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 40px;
            color: #333;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 30px;
            background: linear-gradient(45deg, #0088ff, #00c6ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .section-title p {
            font-size: 1.1rem;
            color: #666;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #0088ff;
            box-shadow: 0 0 0 0.2rem rgba(0, 136, 255, 0.25);
        }
        
        .form-check {
            margin-right: 1 0px;
            align-items: center;
            margin-right: 15px;
        }
        
        .form-check-input {
            width: 18px;
            height: 18px;
            margin-top: 0.3rem; 
        }
        
        .form-check-label {
            font-weight: 500;
            color: #333;
            margin-right: 10px;
            margin-top: 0.4rem;
        }
        
        .file-upload-container {
            width: 309px;
            height: 200px;
            position: relative;
            margin-bottom: 20px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            overflow: hidden;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .file-upload-container:hover {
            border-color: #0088ff;
            background: #e9ecef;
        }
        
        .file-upload-container input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        
        .file-upload-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            width: 100%;
            padding: 20px;
        }
        
        .file-upload-content i {
            font-size: 2rem;
            color: #666;
            margin-bottom: 10px;
        }
        
        .file-upload-content p {
            margin: 0;
            color: #666;
            font-size: 0.9rem;
        }
        
        .preview-container {
            position: relative;
            width: 309px;
            height: 200px;
            margin-bottom: 20px;
        }
        
        .preview-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            display: block;
        }
        
        .delete-image {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            color: #dc3545;
        }
        
        .delete-image:hover {
            background: #dc3545;
            color: white;
        }
        
        .digital-payment-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .section-divider {
            margin: 40px 0;
            text-align: center;
            position: relative;
        }
        
        .section-divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(to right, transparent, #ddd, transparent);
        }
        
        .section-divider span {
            background: white;
            padding: 0 20px;
            position: relative;
            color: #666;
            font-weight: 600;
        }
        
        .payment-option {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: left;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid #ddd;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        
        .payment-option input[type="checkbox"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }
        
        .payment-option label {
            margin: 0;
            cursor: pointer;
            flex-grow: 1;
        }
        
        .payment-details {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        
        .payment-details.show {
            display: block;
        }
        
        .payment-upload-container {
            width: 200px;
            height: 309px;
            position: relative;
            margin-bottom: 20px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            overflow: hidden;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .payment-upload-container:hover {
            border-color: #0088ff;
            background: #e9ecef;
        }
        
        .payment-upload-container input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 2;
        }
        
        .payment-upload-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            width: 100%;
            padding: 20px;
            z-index: 1;
        }
        
        .payment-upload-content i {
            font-size: 2rem;
            color: #666;
            margin-bottom: 10px;
        }
        
        .payment-upload-content p {
            margin: 0;
            color: #666;
            font-size: 0.9rem;
        }
        
        .payment-preview {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: none;
            z-index: 1;
        }
        
        .payment-preview.show {
            display: block;
        }
        
        .delete-preview {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 3;
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .payment-upload-container:hover .delete-preview {
            opacity: 1;
        }
        
        .delete-preview i {
            color: #dc3545;
            font-size: 1rem;
        }
        
        .delete-preview:hover {
            background: #dc3545;
        }
        
        .delete-preview:hover i {
            color: white;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #0088ff, #00c6ff);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 136, 255, 0.3);
        }
        
        .btn-outline-secondary {
            border: 2px solid #ddd;
            color: #666;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-outline-secondary:hover {
            background: #f8f9fa;
            border-color: #ccc;
            color: #333;
        }
        
        .alert {
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }
        
        .alert-danger ul {
            margin-left: 7px;
        }
        
        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        .form-control:read-only {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }
        
        .form-control:read-only:focus {
            border-color: #ddd;
            box-shadow: none;
        }
        
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        
        .dormitory-options {
            display: none;
            margin-top: 15px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #ddd;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .dormitory-options.show {
            display: block;
        }
        
        .room-input {
            text-transform: uppercase;
        }
        
        .form-select {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
            background-color: #fff;
            cursor: pointer;
        }
        
        .form-select:focus {
            border-color: #0088ff;
            box-shadow: 0 0 0 0.2rem rgba(0, 136, 255, 0.25);
        }
        
        .form-select option {
            padding: 10px;
        }
        
        .form-select option:first-child {
            color: #666;
        }
        
        @media (max-width: 768px) {
            .verification-section {
                padding: 20px 0;
            }
            
            .verification-card {
                padding: 20px;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <?php if (isset($success) && $success): ?>
        <div class="loading-overlay">
            <div class="loading-spinner"></div>
        </div>
        <script>
            setTimeout(function() {
                window.location.href = '<?php echo $_SESSION['redirect_url'] ?? "seller/dashboard.php"; ?>';
            }, 2000);
        </script>
    <?php endif; ?>
    
    <div class="verification-section">
        <div class="container">
            <div class="section-title">
                <h2>Complete Your Seller Verification</h2>
                <p>Please provide the required information and documents to verify your seller account.</p>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="verification-card">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($success) && $success): ?>
                            <div class="alert alert-success">
                                <h4 class="alert-heading">Verification Submitted!</h4>
                                <p><?php echo htmlspecialchars($success_message); ?></p>
                                <hr>
                                <p class="mb-0">You will receive a notification once the verification is complete.</p>
                            </div>
                        <?php else: ?>
                            <form method="post" enctype="multipart/form-data">
                                <div class="section-divider">
                                    <span>User Information</span>
                                </div>
                                
                                <!-- Personal Information -->
                                <div class="form-group mb-3">
                                    <label for="full_name" class="required-field">Full Name</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                        value="<?php echo htmlspecialchars($userData['display_name'] ?? ''); ?>" 
                                        <?php echo isset($userData['display_name']) ? 'readonly' : 'required'; ?>>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label for="email">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                        value="<?php echo htmlspecialchars($_SESSION['user']['email'] ?? ''); ?>" 
                                        readonly>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label for="phone" class="required-field">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                        value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>" 
                                        <?php echo isset($userData['phone']) ? 'readonly' : 'required'; ?>>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label class="required-field">Address Type</label>
                                    <div class="mb-3">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="is_dormitory" id="dormitory_yes" value="1" <?php echo isset($userData['is_dormitory']) && $userData['is_dormitory'] == 1 ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="dormitory_yes">Dormitory</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="is_dormitory" id="dormitory_no" value="0" <?php echo !isset($userData['is_dormitory']) || $userData['is_dormitory'] == 0 ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="dormitory_no">Non-Dormitory</label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Dormitory Options -->
                                <div class="dormitory-options" id="dormitoryOptions">
                                    <h5 class="mb-4">Dormitory Information</h5>
                                    <div class="form-group mb-3">
                                        <label for="dormitory_type" class="required-field">Dormitory Type</label>
                                        <br>
                                        <select class="form-select" id="dormitory_type" name="dormitory_type" required>
                                            <option value="" disabled <?php echo !isset($userData['dormitory_type']) ? 'selected' : ''; ?>>Select Dormitory</option>
                                            <option value="sbh" <?php echo isset($userData['dormitory_type']) && $userData['dormitory_type'] == 'sbh' ? 'selected' : ''; ?>>SBH (Student Boarding House)</option>
                                            <option value="nbh" <?php echo isset($userData['dormitory_type']) && $userData['dormitory_type'] == 'nbh' ? 'selected' : ''; ?>>NBH (New Beverly Hills)</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label for="room_number" class="required-field">Room Number</label>
                                        <input type="text" class="form-control room-input" id="room_number" name="room_number" 
                                            placeholder="Example: H101 for SBH or A11-11-11 for NBH"
                                            value="<?php echo htmlspecialchars($userData['room_number'] ?? ''); ?>"
                                            required>
                                    </div>
                                </div>

                                <!-- Non-Dormitory Options -->
                                <div class="dormitory-options" id="nonDormitoryOptions">
                                    <h5 class="mb-4">Non-Dormitory Information</h5>
                                    <div class="form-group mb-3">
                                        <label for="place_name" class="required-field">Place Name</label>
                                        <input type="text" class="form-control" id="place_name" name="place_name" 
                                            value="<?php echo htmlspecialchars($userData['place_name'] ?? ''); ?>"
                                            required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label for="room_number_non" class="required-field">Room Number</label>
                                        <input type="text" class="form-control" id="room_number_non" name="room_number_non" 
                                            value="<?php echo htmlspecialchars($userData['room_number'] ?? ''); ?>"
                                            required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label for="full_address" class="required-field">Full Address</label>
                                        <textarea class="form-control" id="full_address" name="full_address" rows="3" required><?php echo htmlspecialchars($userData['full_address'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="section-divider">
                                    <span>Bank Account Information</span>
                                </div>
                                
                                <!-- Bank Account Information -->
                                <div class="form-group mb-3">
                                    <label for="bank_account_name">Bank Account Name</label>
                                    <input type="text" class="form-control" id="bank_account_name" name="bank_account_name" required>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label for="bank_account_number">Bank Account Number</label>
                                    <input type="text" class="form-control" id="bank_account_number" name="bank_account_number" required>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label for="bank_name">Bank Name</label>
                                    <input type="text" class="form-control" id="bank_name" name="bank_name" required>
                                </div>
                                
                                <div class="section-divider">
                                    <span>Digital Payment Options (Optional)</span>
                                </div>
                                
                                <!-- Digital Payment Options -->
                                <div class="form-group mb-4">
                                    <label>Select Payment Methods</label>
                                    <div class="digital-payment-options">
                                        <div class="payment-option">
                                            <input type="checkbox" name="digital_payments[]" value="qris" class="payment-checkbox" id="qris-checkbox">
                                            <label for="qris-checkbox">QRIS</label>
                                        </div>
                                        
                                        <div class="payment-option">
                                            <input type="checkbox" name="digital_payments[]" value="dana" class="payment-checkbox" id="dana-checkbox">
                                            <label for="dana-checkbox">DANA</label>
                                        </div>
                                        
                                        <div class="payment-option">
                                            <input type="checkbox" name="digital_payments[]" value="ovo" class="payment-checkbox" id="ovo-checkbox">
                                            <label for="ovo-checkbox">OVO</label>
                                        </div>
                                        
                                        <div class="payment-option">
                                            <input type="checkbox" name="digital_payments[]" value="gopay" class="payment-checkbox" id="gopay-checkbox">
                                            <label for="gopay-checkbox">GoPay</label>
                                        </div>
                                    </div>
                                    
                                    <!-- QRIS Details -->
                                    <div class="payment-details" id="qris-details">
                                        <h5 class="mb-3">QRIS Details</h5>
                                        <div class="form-group">
                                            <label for="qris_merchant_id">Merchant ID</label>
                                            <input type="text" class="form-control" id="qris_merchant_id" name="qris_merchant_id">
                                        </div>
                                        <div class="form-group">
                                            <label for="qris_merchant_name">Merchant Name</label>
                                            <input type="text" class="form-control" id="qris_merchant_name" name="qris_merchant_name">
                                        </div>
                                        <div class="form-group">
                                            <label>QRIS QR Code</label>
                                            <div class="payment-upload-container" id="qris-upload">
                                                <div class="payment-upload-content">
                                                    <i class="fa fa-qrcode"></i>
                                                    <p>Upload QRIS QR Code</p>
                                                </div>
                                                <input type="file" name="qris_qr" accept="image/*">
                                                <img class="payment-preview" id="qris-preview" src="#" alt="QRIS QR Code">
                                                <button type="button" class="delete-preview" id="delete-qris">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- DANA Details -->
                                    <div class="payment-details" id="dana-details">
                                        <h5 class="mb-3">DANA Details</h5>
                                        <div class="form-group">
                                            <label for="dana_number">DANA Number</label>
                                            <input type="text" class="form-control" id="dana_number" name="dana_number">
                                        </div>
                                        <div class="form-group">
                                            <label for="dana_name">DANA Account Name</label>
                                            <input type="text" class="form-control" id="dana_name" name="dana_name">
                                        </div>
                                        <div class="form-group">
                                            <label>DANA QR Code</label>
                                            <div class="payment-upload-container" id="dana-upload">
                                                <div class="payment-upload-content">
                                                    <i class="fa fa-qrcode"></i>
                                                    <p>Upload DANA QR Code</p>
                                                </div>
                                                <input type="file" name="dana_qr" accept="image/*">
                                                <img class="payment-preview" id="dana-preview" src="#" alt="DANA QR Code">
                                                <button type="button" class="delete-preview" id="delete-dana">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- OVO Details -->
                                    <div class="payment-details" id="ovo-details">
                                        <h5 class="mb-3">OVO Details</h5>
                                        <div class="form-group">
                                            <label for="ovo_number">OVO Number</label>
                                            <input type="text" class="form-control" id="ovo_number" name="ovo_number">
                                        </div>
                                        <div class="form-group">
                                            <label for="ovo_name">OVO Account Name</label>
                                            <input type="text" class="form-control" id="ovo_name" name="ovo_name">
                                        </div>
                                        <div class="form-group">
                                            <label>OVO QR Code</label>
                                            <div class="payment-upload-container" id="ovo-upload">
                                                <div class="payment-upload-content">
                                                    <i class="fa fa-qrcode"></i>
                                                    <p>Upload OVO QR Code</p>
                                                </div>
                                                <input type="file" name="ovo_qr" accept="image/*">
                                                <img class="payment-preview" id="ovo-preview" src="#" alt="OVO QR Code">
                                                <button type="button" class="delete-preview" id="delete-ovo">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- GoPay Details -->
                                    <div class="payment-details" id="gopay-details">
                                        <h5 class="mb-3">GoPay Details</h5>
                                        <div class="form-group">
                                            <label for="gopay_number">GoPay Number</label>
                                            <input type="text" class="form-control" id="gopay_number" name="gopay_number">
                                        </div>
                                        <div class="form-group">
                                            <label for="gopay_name">GoPay Account Name</label>
                                            <input type="text" class="form-control" id="gopay_name" name="gopay_name">
                                        </div>
                                        <div class="form-group">
                                            <label>GoPay QR Code</label>
                                            <div class="payment-upload-container" id="gopay-upload">
                                                <div class="payment-upload-content">
                                                    <i class="fa fa-qrcode"></i>
                                                    <p>Upload GoPay QR Code</p>
                                                </div>
                                                <input type="file" name="gopay_qr" accept="image/*">
                                                <img class="payment-preview" id="gopay-preview" src="#" alt="GoPay QR Code">
                                                <button type="button" class="delete-preview" id="delete-gopay">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary">Submit Verification</button>
                                    <a href="verify.php" class="btn btn-outline-secondary">Back</a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/jquery-3.3.1.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script>
    $(document).ready(function() {
        // Toggle dormitory options
        function toggleDormitoryOptions() {
            if ($('#dormitory_yes').is(':checked')) {
                $('#dormitoryOptions').addClass('show');
                $('#nonDormitoryOptions').removeClass('show');
                $('#dormitory_type, #room_number').prop('required', true);
                $('#place_name, #room_number_non, #full_address').prop('required', false);
                
                // Set placeholder based on selected dormitory type
                var dormType = $('#dormitory_type').val();
                if (dormType) {
                    var placeholder = dormType === 'sbh' ? 'Example: H101' : 'Example: A11-11-11';
                    $('#room_number').attr('placeholder', placeholder);
                }
            } else {
                $('#dormitoryOptions').removeClass('show');
                $('#nonDormitoryOptions').addClass('show');
                $('#dormitory_type, #room_number').prop('required', false);
                $('#place_name, #room_number_non, #full_address').prop('required', true);
            }
        }

        // Initial toggle and setup
        function initializeForm() {
            // Set initial dormitory type based on existing data
            var dormType = '<?php echo isset($userData['dormitory_type']) ? $userData['dormitory_type'] : ''; ?>';
            if (dormType) {
                $('#dormitory_type').val(dormType);
            }
            
            // Set initial radio button based on existing data
            var isDormitory = '<?php echo isset($userData['is_dormitory']) ? $userData['is_dormitory'] : ''; ?>';
            if (isDormitory === '1') {
                $('#dormitory_yes').prop('checked', true);
            } else {
                $('#dormitory_no').prop('checked', true);
            }
            
            toggleDormitoryOptions();
        }

        // Initialize form
        initializeForm();

        // Toggle on radio change
        $('input[name="is_dormitory"]').change(function() {
            toggleDormitoryOptions();
        });

        // Format room number based on dormitory type
        $('#dormitory_type').change(function() {
            var placeholder = $(this).val() === 'sbh' ? 'Example: H101' : 'Example: A11-11-11';
            $('#room_number').attr('placeholder', placeholder);
            
            // Clear and reset room number if dormitory type changes
            $('#room_number').val('');
        });

        // Format room number input
        $('#room_number').on('input', function() {
            var dormType = $('#dormitory_type').val();
            var value = $(this).val().toUpperCase();
            
            if (dormType === 'sbh') {
                // Format for SBH: H101
                value = value.replace(/[^A-Z0-9]/g, '');
                if (value.length > 1) {
                    value = value.charAt(0) + value.slice(1).replace(/[^0-9]/g, '');
                }
                if (value.length > 4) {
                    value = value.substring(0, 4);
                }
            } else if (dormType === 'nbh') {
                // Format for NBH: A11-11-11
                value = value.replace(/[^A-Z0-9-]/g, '');
                if (value.length > 1) {
                    value = value.charAt(0) + value.slice(1).replace(/[^0-9-]/g, '');
                }
                if (value.length > 8) {
                    value = value.substring(0, 8);
                }
                // Add dashes automatically
                if (value.length > 2 && value.charAt(2) !== '-') {
                    value = value.substring(0, 2) + '-' + value.substring(2);
                }
                if (value.length > 5 && value.charAt(5) !== '-') {
                    value = value.substring(0, 5) + '-' + value.substring(5);
                }
            }
            
            $(this).val(value);
        });

        // Toggle payment details based on checkbox
        $('.payment-checkbox').change(function() {
            const paymentType = $(this).val();
            const detailsDiv = $(`#${paymentType}-details`);
            
            if ($(this).is(':checked')) {
                detailsDiv.addClass('show');
            } else {
                detailsDiv.removeClass('show');
            }
        });
        
        // Handle payment QR code upload and preview
        function handlePaymentUpload(input, previewId, containerId) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $(previewId).attr('src', e.target.result).addClass('show');
                    $(containerId).find('.payment-upload-content').hide();
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Delete preview and reset upload
        function resetPaymentUpload(previewId, containerId) {
            $(previewId).attr('src', '#').removeClass('show');
            $(containerId).find('.payment-upload-content').show();
            $(containerId).find('input[type="file"]').val('');
        }
        
        // QRIS upload and delete
        $("input[name='qris_qr']").change(function() {
            handlePaymentUpload(this, "#qris-preview", "#qris-upload");
        });
        
        $("#delete-qris").click(function() {
            resetPaymentUpload("#qris-preview", "#qris-upload");
        });
        
        // DANA upload and delete
        $("input[name='dana_qr']").change(function() {
            handlePaymentUpload(this, "#dana-preview", "#dana-upload");
        });
        
        $("#delete-dana").click(function() {
            resetPaymentUpload("#dana-preview", "#dana-upload");
        });
        
        // OVO upload and delete
        $("input[name='ovo_qr']").change(function() {
            handlePaymentUpload(this, "#ovo-preview", "#ovo-upload");
        });
        
        $("#delete-ovo").click(function() {
            resetPaymentUpload("#ovo-preview", "#ovo-upload");
        });
        
        // GoPay upload and delete
        $("input[name='gopay_qr']").change(function() {
            handlePaymentUpload(this, "#gopay-preview", "#gopay-upload");
        });
        
        $("#delete-gopay").click(function() {
            resetPaymentUpload("#gopay-preview", "#gopay-upload");
        });
        
        // Validate phone number format
        $('#phone').on('input', function() {
            var phone = $(this).val().replace(/\D/g, '');
            if (phone.length > 13) {
                phone = phone.substring(0, 13);
            }
            $(this).val(phone);
        });
        
        // Form validation
        $('form').on('submit', function(e) {
            var isValid = true;
            var errorMessages = [];
            
            // Validate required fields
            $('.required-field').each(function() {
                var fieldId = $(this).attr('for');
                var field = $('#' + fieldId);
                if (!field.val()) {
                    errorMessages.push(fieldId.replace('_', ' ') + ' is required');
                    isValid = false;
                }
            });
            
            // Validate phone number
            var phone = $('#phone').val();
            if (phone && (phone.length < 10 || phone.length > 13)) {
                errorMessages.push('Phone number must be between 10-13 digits');
                isValid = false;
            }
            
            // Validate bank account name matches full name
            var bankAccountName = $('#bank_account_name').val();
            var fullName = $('#full_name').val();
            if (bankAccountName.toLowerCase() !== fullName.toLowerCase()) {
                errorMessages.push('Bank account name must match your full name');
                isValid = false;
            }
            
            // Validate dormitory room number format
            if ($('#dormitory_yes').is(':checked')) {
                var dormType = $('#dormitory_type').val();
                var roomNumber = $('#room_number').val();
                
                if (dormType === 'sbh') {
                    if (!/^[A-Z][0-9]{3}$/.test(roomNumber)) {
                        errorMessages.push('SBH room number must be in format H101');
                        isValid = false;
                    }
                } else if (dormType === 'nbh') {
                    if (!/^[A-Z][0-9]{2}-[0-9]{2}-[0-9]{2}$/.test(roomNumber)) {
                        errorMessages.push('NBH room number must be in format A11-11-11');
                        isValid = false;
                    }
                }
            }
            
            // Validate payment details if checkbox is checked
            $('.payment-checkbox:checked').each(function() {
                const paymentType = $(this).val();
                const numberInput = $(`#${paymentType}_number`);
                const nameInput = $(`#${paymentType}_name`);
                const qrInput = $(`input[name='${paymentType}_qr']`);
                
                if (numberInput.length && !numberInput.val()) {
                    errorMessages.push(`${paymentType.toUpperCase()} number is required`);
                    isValid = false;
                }
                
                if (nameInput.length && !nameInput.val()) {
                    errorMessages.push(`${paymentType.toUpperCase()} account name is required`);
                    isValid = false;
                }
                
                if (qrInput.length && !qrInput.val()) {
                    errorMessages.push(`${paymentType.toUpperCase()} QR code is required`);
                    isValid = false;
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert(errorMessages.join('\n'));
            }
        });
    });
    </script>
</body>
</html> 