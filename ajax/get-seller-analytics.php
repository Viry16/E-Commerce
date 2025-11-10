<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database functions
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Set headers for JSON response
header('Content-Type: application/json');

// Check if user is logged in and is a seller
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'error' => 'Unauthorized access',
        'status' => 401
    ]);
    exit;
}

// Get seller ID from session
$seller_id = $_SESSION['user_id'];

// Get seller analytics data
$analytics = getSellerAnalytics($seller_id);

// Format the response data with trend information
$lastMonth = date('Y-m', strtotime('-1 month'));
$twoMonthsAgo = date('Y-m', strtotime('-2 months'));

// Calculate trends for metrics
$responsData = [
    'total_sales' => [
        'value' => $analytics['total_sales'],
        'change' => 0,
        'trend' => 'same'
    ],
    'revenue' => [
        'value' => $analytics['revenue'],
        'change' => 0,
        'trend' => 'same'
    ],
    'orders' => [
        'value' => $analytics['orders'],
        'change' => 0,
        'trend' => 'same'
    ],
    'customers' => [
        'value' => $analytics['customers'],
        'change' => 0,
        'trend' => 'same'
    ],
    'monthly_sales' => $analytics['monthly_sales']
];

// Get last month and two months ago data for trend calculation
$lastMonthData = null;
$twoMonthsAgoData = null;

if (!empty($analytics['monthly_sales'])) {
    foreach ($analytics['monthly_sales'] as $record) {
        if ($record['month'] === $lastMonth) {
            $lastMonthData = $record;
        } elseif ($record['month'] === $twoMonthsAgo) {
            $twoMonthsAgoData = $record;
        }
    }
}

// Calculate trends
if ($lastMonthData && $twoMonthsAgoData) {
    // Calculate sales change percentage
    $lastMonthSales = (int)$lastMonthData['sales'];
    $twoMonthsAgoSales = (int)$twoMonthsAgoData['sales'];
    
    if ($twoMonthsAgoSales > 0) {
        $salesChange = round((($lastMonthSales - $twoMonthsAgoSales) / $twoMonthsAgoSales) * 100);
        $responsData['total_sales']['change'] = $salesChange;
        $responsData['total_sales']['trend'] = $salesChange >= 0 ? 'up' : 'down';
    }
    
    // Calculate revenue change percentage
    $lastMonthRevenue = (float)$lastMonthData['revenue'];
    $twoMonthsAgoRevenue = (float)$twoMonthsAgoData['revenue'];
    
    if ($twoMonthsAgoRevenue > 0) {
        $revenueChange = round((($lastMonthRevenue - $twoMonthsAgoRevenue) / $twoMonthsAgoRevenue) * 100);
        $responsData['revenue']['change'] = $revenueChange;
        $responsData['revenue']['trend'] = $revenueChange >= 0 ? 'up' : 'down';
    }
    
    // Calculate orders change percentage
    $lastMonthOrders = (int)$lastMonthData['orders'];
    $twoMonthsAgoOrders = (int)$twoMonthsAgoData['orders'];
    
    if ($twoMonthsAgoOrders > 0) {
        $ordersChange = round((($lastMonthOrders - $twoMonthsAgoOrders) / $twoMonthsAgoOrders) * 100);
        $responsData['orders']['change'] = $ordersChange;
        $responsData['orders']['trend'] = $ordersChange >= 0 ? 'up' : 'down';
    }
    
    // Calculate customers change percentage
    $lastMonthCustomers = (int)$lastMonthData['customers'];
    $twoMonthsAgoCustomers = (int)$twoMonthsAgoData['customers'];
    
    if ($twoMonthsAgoCustomers > 0) {
        $customersChange = round((($lastMonthCustomers - $twoMonthsAgoCustomers) / $twoMonthsAgoCustomers) * 100);
        $responsData['customers']['change'] = $customersChange;
        $responsData['customers']['trend'] = $customersChange >= 0 ? 'up' : 'down';
    }
}

// Return JSON response
echo json_encode($responsData);
exit; 