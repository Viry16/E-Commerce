<?php
session_start();
require_once '../includes/database.php';

$error = '';
$success = '';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate email domain
    if (!preg_match('/@(student\.president\.ac\.id|president\.ac\.id)$/', $email)) {
        $error = 'Only @student.president.ac.id or @president.ac.id emails are allowed';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            $conn = getDBConnection();
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
            if ($stmt->execute([$email, $hashedPassword])) {
                $success = 'Registration successful! Please login.';
            } else {
                $error = 'An error occurred during registration.';
            }
        } catch (Exception $e) {
            $error = 'Email already exists or database error';
            error_log('Error in register.php: ' . $e->getMessage());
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
    <title>Register - Lapak Kita</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    
    <style>
        * {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            display: flex;
            width: 900px;
            max-width: 100%;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .left-panel {
            width: 40%;
            background-color: #e8f7f0;
            padding: 40px 25px;
            display: flex;  
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            border-right: 1px solid #ccc;
        }

        .left-panel img {
            width: 100px;
            margin-bottom: 20px;
        }

        .left-panel h1 {
            font-size: 22px;
            margin-bottom: 10px;
            color: #333;
        }

        .left-panel p {
            font-size: 14px;
            color: #555;
        }

        .right-panel {
            width: 60%;
            padding: 40px 30px;
        }

        h2 {
            font-weight: bold;
            font-size: 22px;
            color: #333;
            margin-bottom: 5px;
        }

        .subheading {
            font-size: 14px;
            color: #666;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #444;
        }

        input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            transition: 0.2s;
        }

        input:focus {
            border-color: #0088ff;
            outline: none;
        }

        .hint {
            font-size: 11px;
            color: #888;
            margin-top: 4px;
        }

        .btn {
            width: 100%;
            padding: 12px;
            background-color: #0088ff;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 10px;
        }

        .btn:hover {
            background-color: #0073e6;
        }

        .switch-form {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
        }

        .switch-form a {
            color: #0088ff;
            text-decoration: none;
            font-weight: 600;
        }

        .terms {
            font-size: 12px;
            color: #777;
            text-align: center;
            margin-top: 15px;
        }

        .terms a {
            color: #0088ff;
            text-decoration: none;
        }

        .error-alert {
            background-color: #fef0f0;
            color: #d32f2f;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #d32f2f;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success-alert {
            background-color: #e8f5e9;
            color: #388e3c;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #4caf50;
            margin-bottom: 20px;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                width: 90%;
            }

            .left-panel,
            .right-panel {
                width: 100%;
                padding: 30px;
            }

            .left-panel {
                border-right: none;
                border-bottom: 1px solid #ccc;
            }
        }
    </style>
</head>

<body>
    <main class="container" role="main">
        <section class="left-panel" aria-label="Intro panel">
            <img src="../img/logo.png" alt="Lapak Kita Logo">
            <h1>Lapak Kita</h1>
            <p>Join the marketplace built for our campus community. Buy & sell with trust.</p>
        </section>

        <section class="right-panel" aria-label="Signup Form">
            <div class="form-container active">
                <h2>Create Account</h2>
                <p class="subheading">Join the Lapak Kita community</p>

                <?php if ($error): ?>
                    <div class="error-alert">
                        <i class="fa fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="success-alert">
                        <i class="fa fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <form action="register.php" method="POST">
                    <div class="form-group">
                        <label for="signupEmail">Email</label>
                        <input type="email" id="signupEmail" name="email" placeholder="your.email@student.president.ac.id" required>
                        <div class="hint">Use @student.president.ac.id or @president.ac.id</div>
                    </div>

                    <div class="form-group">
                        <label for="signupPassword">Password</label>
                        <input type="password" id="signupPassword" name="password" placeholder="Create a password" required>
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword">Confirm Password</label>
                        <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm your password" required>
                    </div>

                    <button type="submit" class="btn">Create Account</button>

                    <div class="terms">
                        By signing up, you agree to our
                        <a href="#">Terms and Conditions</a> & <a href="#">Privacy Policy</a>
                    </div>

                    <div class="switch-form">
                        Already have an account?
                        <a href="login.php">Login here</a>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <!-- Js Plugins -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
</body>
</html>
