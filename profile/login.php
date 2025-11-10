<?php
session_start();
require_once '../includes/database.php';

$error = '';
// $temporaryAdminAccess = true; // SET THIS TO false IN PRODUCTION!

// // Temporary admin access bypass
// if ($temporaryAdminAccess) {
//     $_SESSION['admin_id'] = 1; // Default admin ID
//     $_SESSION['user'] = [
//         'id' => 1,
//         'email' => 'admin@lapakkita.com',
//         'displayName' => 'Temporary Admin',
//         'is_admin' => true
//     ];
//     $_SESSION['user_id'] = 1;
//     $_SESSION['email'] = 'admin@lapakkita.com';
//     $_SESSION['is_admin'] = true;
    
//     header('Location: ../admin/admin_dashboard.php');
//     exit;
// }

// if (isset($_SESSION['user_id'])) {
//     if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
//         header('Location: ../admin/admin_dashboard.php');
//     } else {
//         header('Location: ../index.php');
//     }
//     exit;
// }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    try {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("
            SELECT id, email, password, display_name, 'user' as user_type 
            FROM users 
            WHERE email = ? AND profile_status = 'active'
            UNION
            SELECT id, email, password, name as display_name, 'admin' as user_type
            FROM admins
            WHERE email = ? AND status = 'active'
        ");
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch();
        
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $displayName = !empty($user['display_name']) ? $user['display_name'] : $user['email'];
                
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'displayName' => $displayName,
                    'is_admin' => ($user['user_type'] === 'admin')
                ];
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                
                if ($user['user_type'] === 'admin') {
                    $_SESSION['admin_id'] = $user['id'];
                }

                if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
                    header('Location: ' . $_GET['redirect']);
                } else {
                    if ($user['user_type'] === 'admin') {
                        header('Location: ../admin/admin_dashboard.php');
                    } else {
                        header('Location: ../index.php');
                    }
                }
                exit;
            } else {
                $error = 'Invalid password';
            }
        } else {
            $error = 'Account not found or inactive';
        }
    } catch (Exception $e) {
        $error = 'Login failed. Please try again.';
        error_log('Error in login.php: ' . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Login - Lapak Kita</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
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
            max-width: 95%;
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
            margin-bottom: 10px;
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

        <section class="right-panel" aria-label="Login Form">
            <div class="form-container active">
                <h2>Welcome Back</h2>
                <p class="subheading">Sign in to continue to Lapak Kita</p>

                <?php if ($error): ?>
                    <div class="error-alert">
                        <i class="fa fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="form-group">
                        <label for="loginEmail">Email</label>
                        <input type="email" id="loginEmail" name="email" placeholder="your.email@president.ac.id" required>
                    </div>

                    <div class="form-group">
                        <label for="loginPassword">Password</label>
                        <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
                    </div>

                    <button type="submit" class="btn">Log In</button>

                    <div class="switch-form">
                        Don't have an account?
                        <a href="register.php">Create one</a>
                    </div>

                    <div class="switch-form" style="margin-top:10px;">
                        <a href="#">Forgot Password?</a>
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