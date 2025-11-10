<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Get success message from session
$success_message = $_SESSION['success_message'] ?? "Your verification request has been submitted successfully! Our team will review your information and get back to you soon.";
$redirect_url = $_SESSION['redirect_url'] ?? "../index.php";

// Clear the session variables
unset($_SESSION['success_message']);
unset($_SESSION['redirect_url']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Submitted - LapakKita</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f5f5 0%, #e8f4ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .verification-letter {
            background: white;
            max-width: 600px;
            width: 100%;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        
        .letter-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }
        
        .letter-header::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 2px;
            background: linear-gradient(90deg, transparent, #0088ff, transparent);
        }
        
        .letter-content {
            font-size: 1.1rem;
            line-height: 1.6;
            color: #333;
            margin-bottom: 30px;
        }
        
        .letter-footer {
            text-align: center;
            color: #666;
            font-style: italic;
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 30px auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .redirect-message {
            text-align: center;
            color: #666;
            margin-top: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="verification-letter">
        <div class="letter-header">
            <h2>Verification Submitted</h2>
        </div>
        
        <div class="letter-content">
            <p>Dear <?php echo htmlspecialchars($_SESSION['user']['display_name'] ?? 'User'); ?>,</p>
            
            <p><?php echo htmlspecialchars($success_message); ?></p>
            
            <p>We appreciate your patience while we review your information. You will receive a notification once the verification process is complete.</p>
            
            <p>Best regards,<br>The LapakKita Team</p>
        </div>
        
        <div class="loading-spinner"></div>
        
        <div class="redirect-message">
            Redirecting you to the dashboard...
        </div>
    </div>

    <script>
        // Redirect after 20 seconds
        setTimeout(function() {
            window.location.href = '<?php echo htmlspecialchars($redirect_url); ?>';
        }, 15000);
    </script>
</body>
</html> 