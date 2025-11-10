<?php
session_start();
require_once 'includes/database.php';

// Check if user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    // Redirect to login page
    header('Location: login.php?redirect=seller.php');
    exit;
}

// Initialize response variables
$response = [
    'success' => false,
    'message' => '',
    'error' => '',
    'redirect' => ''
];

// Function to generate a slug from product name
function generateSlug($text) {
    // Replace non letter or digits by -
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    // Transliterate
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    // Remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);
    // Trim
    $text = trim($text, '-');
    // Remove duplicate -
    $text = preg_replace('~-+~', '-', $text);
    // Lowercase
    $text = strtolower($text);

    if (empty($text)) {
        return 'product-' . time();
    }

    return $text;
}

// Function to save uploaded images
function saveImages($files, $productId) {
    $uploadedImages = [];
    $targetDir = "img/products/";
    
    // Create directory if it doesn't exist
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    // Loop through each uploaded file
    foreach ($files['images']['name'] as $key => $name) {
        // Skip empty uploads
        if (empty($name)) continue;
        
        $tmpName = $files['images']['tmp_name'][$key];
        $fileType = $files['images']['type'][$key];
        $fileSize = $files['images']['size'][$key];
        $error = $files['images']['error'][$key];
        
        // Check for errors
        if ($error !== UPLOAD_ERR_OK) {
            continue;
        }
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($fileType, $allowedTypes)) {
            continue;
        }
        
        // Generate unique filename
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $newFilename = $productId . '_' . uniqid() . '.' . $extension;
        $targetPath = $targetDir . $newFilename;
        
        // Move uploaded file
        if (move_uploaded_file($tmpName, $targetPath)) {
            $uploadedImages[] = $targetPath;
        }
    }
    
    return $uploadedImages;
}

// Function to add product to database
function addProduct($data, $images) {
    try {
        $conn = getDBConnection();
        
        // Main product image (first image)
        $mainImage = !empty($images) ? $images[0] : 'img/products/default-product.jpg';
        
        // Convert images array to JSON
        $imagesJson = json_encode($images);
        
        // Prepare SQL statement
        $sql = "INSERT INTO products (
                    name, slug, description, price, stock, brand, category_id, user_id, 
                    image, gallery_images, featured, status, created_at, updated_at
                ) VALUES (
                    :name, :slug, :description, :price, :stock, :brand, :category_id, :user_id,
                    :image, :gallery_images, :featured, :status, NOW(), NOW()
                )";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':slug', $data['slug']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':price', $data['price']);
        $stmt->bindParam(':stock', $data['stock']);
        $stmt->bindParam(':brand', $data['brand']);
        $stmt->bindParam(':category_id', $data['category_id']);
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':image', $mainImage);
        $stmt->bindParam(':gallery_images', $imagesJson);
        $stmt->bindParam(':featured', $data['featured']);
        $stmt->bindParam(':status', $data['status']);
        
        $result = $stmt->execute();
        
        if ($result) {
            return [
                'success' => true,
                'product_id' => $conn->lastInsertId()
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Database error while adding product'
            ];
        }
    } catch (PDOException $e) {
        error_log('Error adding product: ' . $e->getMessage());
        return [
            'success' => false,
            'error' => 'Database error: ' . $e->getMessage()
        ];
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
    $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $brand = isset($_POST['brand']) ? trim($_POST['brand']) : '';
    $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $featured = isset($_POST['featured']) ? 1 : 0;
    $userId = $_SESSION['user']['id'];
    
    // Validate required fields
    if (empty($name) || strlen($name) < 25 || strlen($name) > 100) {
        $response['error'] = 'Product name must be between 25-100 characters';
    } elseif (empty($description) || strlen($description) < 100) {
        $response['error'] = 'Product description must be at least 100 characters';
    } elseif ($price <= 0) {
        $response['error'] = 'Price must be greater than 0';
    } elseif ($stock <= 0) {
        $response['error'] = 'Stock must be greater than 0';
    } elseif ($categoryId <= 0) {
        $response['error'] = 'Please select a category';
    } else {
        // Generate slug
        $slug = generateSlug($name);
        
        // Prepare product data
        $productData = [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'price' => $price,
            'stock' => $stock,
            'brand' => $brand,
            'category_id' => $categoryId,
            'user_id' => $userId,
            'featured' => $featured,
            'status' => 'active' // Default status
        ];
        
        // Check if files were uploaded
        $uploadedImages = [];
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            // Create temporary product ID for image naming
            $tempProductId = 'temp_' . time();
            $uploadedImages = saveImages($_FILES, $tempProductId);
            
            if (empty($uploadedImages)) {
                $response['error'] = 'Failed to upload product images';
            }
        }
        
        // Add product to database if no errors
        if (empty($response['error'])) {
            $result = addProduct($productData, $uploadedImages);
            
            if ($result['success']) {
                $response['success'] = true;
                $response['message'] = 'Product added successfully';
                $response['redirect'] = 'seller.php';
            } else {
                $response['error'] = $result['error'];
            }
        }
    }
    
    // Return JSON response for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
    
    // For regular form submissions, redirect with message
    if ($response['success']) {
        $_SESSION['flash_message'] = [
            'type' => 'success',
            'message' => $response['message']
        ];
        header('Location: ' . ($response['redirect'] ?: 'seller.php'));
        exit;
    } else {
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => $response['error']
        ];
        $_SESSION['form_data'] = $_POST; // Save form data for repopulation
        header('Location: seller.php');
        exit;
    }
} else {
    // Redirect to seller page if not a POST request
    header('Location: seller.php');
    exit;
} 