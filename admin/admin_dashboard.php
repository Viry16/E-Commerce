<?php
session_start();

// 1. Load database configuration
require_once __DIR__ . '/../includes/database.php';

// 2. Check admin session
if (empty($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// 3. Initialize stats array
$stats = [
    'users' => 0,
    'products' => 0,
    'orders' => 0,
    'revenue' => 0
];

$recent_orders = [];

try {
    // 4. Get database connection (PDO)
    $conn = getDBConnection();
    
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    // 5. Get admin info
    $admin_id = $_SESSION['admin_id'];
    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        session_destroy();
        header("Location: login.php");
        exit();
    }

    // 6. Get statistics (using PDO)
    // Count users
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users");
    if ($stmt) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['users'] = $row['total'] ?? 0;
    }

    // Count products
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
    if ($stmt) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['products'] = $row['total'] ?? 0;
    }

    // Count orders
    $stmt = $conn->query("SELECT COUNT(*) as total FROM orders");
    if ($stmt) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['orders'] = $row['total'] ?? 0;
    }

    // Calculate revenue
    $stmt = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE order_status = 'completed'");
    if ($stmt) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['revenue'] = $row['total'] ?? 0;
    }

        

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
    

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Lapak Kita</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Admin Dashboard Styles */
        body {
            font-family: "Cairo", sans-serif;
            background-color: #f8f9fc;
        }
        
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        .admin-sidebar {
            width: 280px;
            background-color: #3a8eb2;
            color: white;
            padding-top: 20px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .admin-sidebar .logo {
            text-align: center;
            padding: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .admin-sidebar .logo h3 {
            color: white;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .admin-sidebar .logo p {
            color: rgba(255,255,255,0.8);
            font-size: 14px;
            margin-bottom: 0;
        }
        
        .admin-sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 25px;
            margin: 5px 15px;
            border-radius: 4px;
            transition: all 0.3s;
            font-size: 15px;
            display: flex;
            align-items: center;
        }
        
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.15);
            transform: translateX(5px);
        }
        
        .admin-sidebar .nav-link i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
            font-size: 18px;
        }
        
        .admin-content {
            flex: 1;
            padding: 30px;
            background-color: #f8f9fc;
        }
        
        .admin-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: white;
            padding: 20px 30px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .admin-topbar h1 {
            font-size: 24px;
            font-weight: 700;
            color: #1c1c1c;
            margin-bottom: 0;
        }
        
        .admin-user {
            display: flex;
            align-items: center;
        }
        
        .admin-user img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
            border: 2px solid #3a8eb2;
        }
        
        .admin-user div {
            line-height: 1.4;
        }
        
        .admin-user small {
            color: #6f6f6f;
            font-size: 13px;
        }
        
        /* Stat Cards */
        .stat-card {
            background-color: white;
            border-radius: 5px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-top: 4px solid;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-card.users {
            border-top-color: #3a8eb2;
        }
        
        .stat-card.products {
            border-top-color: #4CAF50;
        }
        
        .stat-card.orders {
            border-top-color: #FFC107;
        }
        
        .stat-card.revenue {
            border-top-color: #F44336;
        }
        
        .stat-card .stat-title {
            text-transform: uppercase;
            font-size: 13px;
            font-weight: 600;
            color: #6f6f6f;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }
        
        .stat-card .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #1c1c1c;
            margin-bottom: 15px;
        }
        
        .stat-card i {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 60px;
            opacity: 0.1;
            color: inherit;
            transition: all 0.3s;
        }
        
        .stat-card:hover i {
            opacity: 0.2;
            transform: scale(1.1);
        }
        
        /* Cards */
        .card {
            border: none;
            border-radius: 5px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid #ebebeb;
            padding: 20px 25px;
        }
        
        .card-header h5 {
            font-weight: 700;
            margin-bottom: 0;
            color: #1c1c1c;
        }
        
        .card-body {
            padding: 0;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            background-color: #f9f9f9;
            border-bottom: 1px solid #ebebeb;
            padding: 15px 20px;
            font-weight: 700;
            color: #1c1c1c;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
        }
        
        .table tbody td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #ebebeb;
        }
        
        .badge {
            padding: 6px 10px;
            font-weight: 600;
            font-size: 12px;
            border-radius: 4px;
        }
        
        .bg-success {
            background-color: #4CAF50 !important;
        }
        
        .bg-warning {
            background-color: #FFC107 !important;
        }
        
        .bg-danger {
            background-color: #F44336 !important;
        }
        
        .bg-info {
            background-color: #2196F3 !important;
        }
        
        .btn {
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 4px;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
        }
        
        .btn-primary {
            background-color: #3a8eb2;
            border-color: #3a8eb2;
        }
        
        .btn-primary:hover {
            background-color: #2d7a9a;
            border-color: #2d7a9a;
        }
        
        .card-footer {
            background-color: white;
            border-top: 1px solid #ebebeb;
            padding: 15px 25px;
        }
        
        /* Responsive */
        @media (max-width: 991px) {
            .admin-sidebar {
                width: 80px;
                overflow: hidden;
            }
            
            .admin-sidebar .logo h3,
            .admin-sidebar .logo p,
            .admin-sidebar .nav-link span {
                display: none;
            }
            
            .admin-sidebar .nav-link {
                justify-content: center;
                padding: 15px;
                margin: 5px;
            }
            
            .admin-sidebar .nav-link i {
                margin-right: 0;
                font-size: 20px;
            }
        }
        
        @media (max-width: 767px) {
            .admin-wrapper {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                height: auto;
            }
            
            .admin-sidebar .nav {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .admin-sidebar .nav-item {
                width: auto;
            }
            
            .admin-sidebar .nav-link {
                margin: 5px;
                padding: 10px 15px;
            }
            
            .admin-topbar {
                flex-direction: column;
                align-items: flex-start;
                padding: 15px;
            }
            
            .admin-user {
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="logo">
                <h3>Lapak Kita</h3>
                <p>Admin Panel</p>
            </div>
            
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="admin_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_products.php">
                        <i class="fas fa-box"></i> Products
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_categories.php">
                        <i class="fas fa-list"></i> Categories
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_orders.php">
                        <i class="fas fa-shopping-cart"></i> Orders
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_settings.php">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <!-- Top Bar -->
            <div class="admin-topbar">
                <h1 class="h3">Dashboard</h1>
                <div class="admin-user">
                    <img src="img/avatar-placeholder.png" alt="Admin">
                    <div>
                        <div><?php echo htmlspecialchars($admin['name']); ?></div>
                        <small><?php echo ucfirst($admin['role']); ?></small>
                    </div>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card users">
                        <div class="stat-title">Users</div>
                        <div class="stat-value"><?php echo number_format($stats['users']); ?></div>
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card products">
                        <div class="stat-title">Products</div>
                        <div class="stat-value"><?php echo number_format($stats['products']); ?></div>
                        <i class="fas fa-box"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card orders">
                        <div class="stat-title">Orders</div>
                        <div class="stat-value"><?php echo number_format($stats['orders']); ?></div>
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card revenue">
                        <div class="stat-title">Revenue</div>
                        <div class="stat-value">Rp<?php echo number_format($stats['revenue']); ?></div>
                        <i class="fas fa-money-bill-alt"></i>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Recent Orders</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_orders)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No orders found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['user_name']); ?></td>
                                            <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                            <td>Rp<?php echo number_format($order['total_amount']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo ($order['status'] == 'completed') ? 'success' : 
                                                        (($order['status'] == 'pending') ? 'warning' : 
                                                        (($order['status'] == 'processing') ? 'info' : 'danger')); 
                                                ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="admin_order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white">
                    <a href="admin_orders.php" class="btn btn-sm btn-primary">View All Orders</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
</body>
</html> 