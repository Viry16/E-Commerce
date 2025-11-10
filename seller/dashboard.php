<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start the session if not already started
session_start();

// Include database functions
require_once '../includes/database.php';

// Check if user is logged in
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: ../profile/login.php');
    exit;
}

// Check if user has verified their data
$user = $_SESSION['user'];
if (!isset($user['is_verified']) || $user['is_verified'] != 1) {
    header('Location: ../profile/verify.php');
    exit;
}

// Get user info from session
$userId = $user['id'];
$displayText = $user['displayName'] ?? $user['email'] ?? 'Profile';
if (filter_var($displayText, FILTER_VALIDATE_EMAIL)) {
    // If displayName is an email, extract username part (before @)
    $displayText = explode('@', $displayText)[0];
}

// Load necessary data
$categories = getCategories();
$userProducts = getUserProducts($userId);
$userOrders = getUserOrders($userId, 5);
$topProducts = getTopSellingProducts($userId);
$analytics = getSellerAnalytics($userId, 30); // Get 30-day analytics data


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

  <!-- Dashboard CSS -->
  <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
  
  

  <!-- My Dashboard Section Begin -->
  <section class="Dashboard spad">
      <div class="container">
      <?php if(!$userLoggedIn): ?>
        <!-- Not logged in message -->
        <div class="row">
          <div class="col-lg-12 text-center">
            <div class="alert alert-warning">
              <p>You need to <a href="profile/login.php">login</a> to access your seller dashboard.</p>
            </div>
          </div>
        </div>
      <?php else: ?>
        <?php
        // Process product form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
            $productData = [
                'name' => $_POST['name'] ?? '',
                'description' => $_POST['description'] ?? '',
                'price' => $_POST['price'] ?? 0,
                'category_id' => $_POST['category_id'] ?? 0,
                'stock' => $_POST['stock'] ?? 1,
                'featured' => isset($_POST['featured']) ? 1 : 0,
                'status' => 'active'
            ];
            
            // Validate required fields
            $errors = [];
            if (empty($productData['name'])) $errors[] = 'Product name is required';
            elseif (strlen($productData['name']) > 100) $errors[] = 'Product name cannot exceed 100 characters';
            
            if (empty($productData['description'])) $errors[] = 'Product description is required';
            
            if (empty($productData['price']) || $productData['price'] < 100) $errors[] = 'Valid price is required (min 100)';
            if (empty($productData['category_id'])) $errors[] = 'Category selection is required';
            
            // Process main product image
            $productData['image'] = 'img/product/default.jpg'; // Default image
            
            $debugInfo = []; // For storing debugging information
            $uploadSuccess = false;
            
            // Debug form data
            $debugInfo[] = "Form Data: " . print_r($_POST, true);
            $debugInfo[] = "Extracted Product Data: " . print_r($productData, true);
            
            // Validate that category_id is actually a number
            if (!is_numeric($productData['category_id'])) {
                $errors[] = "Category ID is not numeric: " . var_export($productData['category_id'], true);
                $debugInfo[] = "Category ID is invalid: " . var_export($productData['category_id'], true);
            }
            
            // Create the directory if it doesn't exist
            if (!is_dir('img/product/')) {
                $dirCreated = mkdir('img/product/', 0755, true);
                $debugInfo[] = "Creating directory img/product/: " . ($dirCreated ? "Success" : "Failed");
            } else {
                $debugInfo[] = "Directory img/product/ already exists";
            }
            
            if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
                $imgCounter = 0;
                $additionalImages = [];
                
                foreach ($_FILES['images']['name'] as $key => $name) {
                    if (!empty($name)) {
                        $file = [
                            'name' => $_FILES['images']['name'][$key],
                            'type' => $_FILES['images']['type'][$key],
                            'tmp_name' => $_FILES['images']['tmp_name'][$key],
                            'error' => $_FILES['images']['error'][$key],
                            'size' => $_FILES['images']['size'][$key],
                        ];
                        
                        // Check for file upload errors with clear messages
                        if ($file['error'] !== UPLOAD_ERR_OK) {
                            switch ($file['error']) {
                                case UPLOAD_ERR_INI_SIZE:
                                    $errors[] = 'The uploaded file exceeds the upload_max_filesize directive in php.ini';
                                    break;
                                case UPLOAD_ERR_FORM_SIZE:
                                    $errors[] = 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form';
                                    break;
                                case UPLOAD_ERR_PARTIAL:
                                    $errors[] = 'The uploaded file was only partially uploaded';
                                    break;
                                case UPLOAD_ERR_NO_FILE:
                                    $errors[] = 'No file was uploaded';
                                    break;
                                case UPLOAD_ERR_NO_TMP_DIR:
                                    $errors[] = 'Missing a temporary folder';
                                    break;
                                case UPLOAD_ERR_CANT_WRITE:
                                    $errors[] = 'Failed to write file to disk';
                                    break;
                                case UPLOAD_ERR_EXTENSION:
                                    $errors[] = 'File upload stopped by extension';
                                    break;
                                default:
                                    $errors[] = 'Unknown upload error';
                                    break;
                            }
                            $debugInfo[] = "File upload error: " . $file['error'] . " for " . $file['name'];
                            continue;
                        }
                        
                        // Validate file type
                        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg'];
                        if (!in_array($file['type'], $allowedTypes)) {
                            $errors[] = 'Invalid file type: ' . $file['name'] . '. Only JPEG, PNG, GIF, and WEBP are allowed.';
                            $debugInfo[] = "Invalid file type: {$file['type']} for {$file['name']}";
                            continue;
                        }
                        
                        // Validate file size
                        if ($file['size'] > 5000000) { // 5MB
                            $errors[] = 'File ' . $file['name'] . ' is too large. Maximum size: 5MB';
                            $debugInfo[] = "File too large: {$file['size']} bytes for {$file['name']}";
                            continue;
                        }
                        
                        // Custom function to upload product image
                        function uploadProductImageLocally($file, $directory = 'img/product/') {
                            try {
                                // Create directory if it doesn't exist
                                if (!is_dir($directory)) {
                                    mkdir($directory, 0755, true);
                                }
                                
                                // Generate unique filename
                                $filename = uniqid('product_') . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                                $filepath = $directory . $filename;
                                
                                // Move file to destination
                                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                                    return $filepath;
                                }
                                
                                return false;
                            } catch (Exception $e) {
                                error_log("Error uploading product image: " . $e->getMessage());
                                return false;
                            }
                        }
                        
                        // Use the local function if the database one is not available
                        if (function_exists('uploadProductImage')) {
                            $imgPath = uploadProductImage($file);
                        } else {
                            $imgPath = uploadProductImageLocally($file);
                        }
                        
                        if ($imgPath) {
                            $uploadSuccess = true;
                            $debugInfo[] = "Successfully uploaded file: {$file['name']} to {$imgPath}";
                            
                            if ($imgCounter === 0) {
                                // First image becomes the main product image
                                $productData['image'] = $imgPath;
                            } else {
                                // Additional images
                                $additionalImages[] = $imgPath;
                            }
                            $imgCounter++;
                        } else {
                            $errors[] = 'Failed to upload image: ' . $file['name'];
                            $debugInfo[] = "Failed to upload file: {$file['name']}";
                        }
                    }
                }
                
                if ($imgCounter > 0) {
                    $productData['additional_images'] = $additionalImages;
                } elseif (!empty($_FILES['images']['name'][0])) {
                    $errors[] = 'Could not upload any of the product images';
                }
            } else {
                $debugInfo[] = "No images were submitted";
            }
            
            // If no errors, add product to database
            if (empty($errors)) {
                // Debug: Output what we're trying to add to the database
                $debugInfo[] = "Product Data to be inserted: " . print_r($productData, true);
                $debugInfo[] = "User ID: " . $userId;
                
                try {
                    // Manual direct database insertion for debugging
                    require_once '../includes/database.php';
                    $db = getDBConnection();
                    
                    // Generate slug if it doesn't exist
                    if (empty($productData['slug'])) {
                        $productData['slug'] = createSlug($productData['name']);
                    }
                    
                    $sql = "INSERT INTO products (
                        name, 
                        slug, 
                        description, 
                        price, 
                        image, 
                        category_id, 
                        user_id, 
                        stock,
                        featured,
                        status,
                        created_at,
                        updated_at
                    ) VALUES (
                        :name,
                        :slug,
                        :description,
                        :price,
                        :image,
                        :category_id,
                        :user_id,
                        :stock,
                        :featured,
                        :status,
                        NOW(),
                        NOW()
                    )";
                    
                    $stmt = $db->prepare($sql);
                    $stmt->bindParam(':name', $productData['name']);
                    $stmt->bindParam(':slug', $productData['slug']);
                    $stmt->bindParam(':description', $productData['description']);
                    $stmt->bindParam(':price', $productData['price']);
                    $stmt->bindParam(':image', $productData['image']);
                    $stmt->bindParam(':category_id', $productData['category_id']);
                    $stmt->bindParam(':user_id', $userId);
                    $stmt->bindParam(':stock', $productData['stock']);
                    $stmt->bindParam(':featured', $productData['featured']);
                    $stmt->bindParam(':status', $productData['status']);
                    
                    $result = $stmt->execute();
                    $debugInfo[] = "Direct SQL execution result: " . ($result ? "Success" : "Failed");
                    
                    if ($result) {
                        $productId = $db->lastInsertId();
                        $debugInfo[] = "Inserted product ID: " . $productId;
                        
                        // Show success message and redirect with better styling
                        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                <strong>Success!</strong> Your product has been added successfully!
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>';
                        echo '<script>setTimeout(function() { window.location = "dashboard.php"; }, 2000);</script>';
                    } else {
                        $errors[] = 'Failed to add product to database using direct SQL.';
                        $debugInfo[] = "Direct SQL insertion failed.";
                        
                        // Also try the regular function as fallback
                        if (function_exists('addProduct')) {
                            $productId = addProduct($productData, $userId);
                            $debugInfo[] = "addProduct function called as fallback, result: " . ($productId ? "ID: $productId" : "Failed");
                            
                            if ($productId) {
                                echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <strong>Success!</strong> Product added through fallback method!
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>';
                                echo '<script>setTimeout(function() { window.location = "dashboard.php"; }, 2000);</script>';
                            }
                        }
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Database error: ' . $e->getMessage();
                    $debugInfo[] = "PDO Exception: " . $e->getMessage();
                } catch (Exception $e) {
                    $errors[] = 'Database error occurred: ' . $e->getMessage();
                    $debugInfo[] = "Exception: " . $e->getMessage();
                }
            }
            
            // Display errors if any with better styling
            if (!empty($errors)) {
                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> Please fix the following issues:
                        <ul class="mb-0 mt-2">';
                foreach ($errors as $error) {
                    echo '<li>' . htmlspecialchars($error) . '</li>';
                }
                echo '</ul>
                      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                      </button>
                    </div>';
                
                // Display debug information (for troubleshooting)
                echo '<div class="alert alert-info alert-dismissible fade show" role="alert">
                        <strong>Debug Information:</strong>
                        <ul class="mb-0 mt-2">';
                foreach ($debugInfo as $info) {
                    echo '<li>' . htmlspecialchars($info) . '</li>';
                }
                echo '</ul>
                      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                      </button>
                    </div>';
            }
        }
        
        // Process delete product request
        if (isset($_GET['delete_product']) && !empty($_GET['delete_product'])) {
            $productId = (int)$_GET['delete_product'];
            
            if (deleteProduct($productId, $userId)) {
                echo '<div class="alert alert-success">Product deleted successfully!</div>';
                echo '<script>setTimeout(function() { window.location = "dashboard.php"; }, 1500);</script>';
            } else {
                echo '<div class="alert alert-danger">Failed to delete product. Please try again.</div>';
            }
        }
        
        // Initialize variables to avoid undefined variable errors
        $topProducts = $topProducts ?? [];
        $userProducts = $userProducts ?? [];
        $userOrders = $userOrders ?? [];
        $categories = $categories ?? [];
        ?>
        <div class="row">
          <!-- Left Sidebar -->
          <div class="col-lg-3">
            <div class="dashboard-sidebar">
              <ul class="nav flex-column dashboard-nav">
                <li class="nav-item">
                  <a class="nav-link active" href="#" data-section="dashboard-overview">
                    <i class="fa fa-home"></i> Dashboard
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="#" data-section="add-product-section">
                    <i class="fa fa-plus-circle"></i> Add Product
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="#" data-section="my-products-section">
                    <i class="fa fa-list"></i> My Products
                  </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="#" data-section="orders-section">
                    <i class="fa fa-shopping-cart"></i> Orders
                  </a>
                </li>
              </ul>
              
              <!-- Seller Profile Summary -->
              <div class="seller-profile">
                <div class="text-center mb-3">
                  <?php if(isset($_SESSION['user']['avatar']) && !empty($_SESSION['user']['avatar'])): ?>
                    <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Profile" class="seller-avatar">
                  <?php else: ?>
                    <div class="seller-avatar-placeholder">
                      <i class="fa fa-user"></i>
                    </div>
                  <?php endif; ?>
                  <h5 class="mt-2"><?php echo htmlspecialchars($displayText); ?></h5>
                  <p class="text-muted small">Seller</p>
                </div>
                
                <div class="seller-stats">
                  <div class="stat-item">
                    <span class="value"><?php echo count($userProducts) ?: 0; ?></span>
                    <span class="label">Products</span>
                  </div>
                  <div class="stat-item">
                    <span class="value"><?php echo isset($userOrders) ? count($userOrders) : 0; ?></span>
                    <span class="label">Orders</span>
                  </div>
                  <div class="stat-item">
                    <span class="value">
                      <?php 
                        $totalSales = 0;
                        if (!empty($topProducts)) {
                          foreach ($topProducts as $product) {
                            $totalSales += $product['sold_count'];
                          }
                        }
                        echo $totalSales;
                      ?>
                    </span>
                    <span class="label">Sales</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Main Content Area -->
          <div class="col-lg-9">
            <!-- Dashboard Overview Section -->
            <div class="dashboard-section active" id="dashboard-overview">
              <h4 class="section-title">Dashboard</h4>
              
              <!-- Analytics Stats -->
      <div class="row">
          <!-- Total Sales Card -->
          <div class="col-lg-3 col-md-6">
              <div class="dashboard__stats">
                  <h4>Total Sales</h4>
                    <h2><?php echo $analytics['total_sales']['value'] > 0 ? formatPrice($analytics['total_sales']['value']) : 'Rp0'; ?></h2>
                  <p class="<?php echo $analytics['total_sales']['trend'] === 'up' ? 'text-success' : 'text-danger'; ?>">
                    <i class="fa fa-arrow-<?php echo $analytics['total_sales']['trend']; ?>"></i> 
                    <?php echo abs($analytics['total_sales']['change']); ?>% vs last month
                  </p>
              </div>
          </div>
          <!-- Revenue Card -->
          <div class="col-lg-3 col-md-6">
              <div class="dashboard__stats">
                  <h4>Revenue</h4>
                    <h2><?php echo formatPrice($analytics['revenue']['value']); ?></h2>
                  <p class="<?php echo $analytics['revenue']['trend'] === 'up' ? 'text-success' : 'text-danger'; ?>">
                    <i class="fa fa-arrow-<?php echo $analytics['revenue']['trend']; ?>"></i> 
                    <?php echo abs($analytics['revenue']['change']); ?>% vs last month
                  </p>
              </div>
          </div>
          <!-- Orders Card -->
          <div class="col-lg-3 col-md-6">
              <div class="dashboard__stats">
                  <h4>Total Orders</h4>
                  <h2><?php echo $analytics['orders']['value']; ?></h2>
                  <p class="<?php echo $analytics['orders']['trend'] === 'up' ? 'text-success' : 'text-danger'; ?>">
                    <i class="fa fa-arrow-<?php echo $analytics['orders']['trend']; ?>"></i> 
                    <?php echo abs($analytics['orders']['change']); ?>% vs last month
                  </p>
              </div>
          </div>
          <!-- Customers Card -->
          <div class="col-lg-3 col-md-6">
              <div class="dashboard__stats">
                  <h4>New Customers</h4>
                  <h2><?php echo $analytics['customers']['value']; ?></h2>
                  <p class="<?php echo $analytics['customers']['trend'] === 'up' ? 'text-success' : 'text-danger'; ?>">
                    <i class="fa fa-arrow-<?php echo $analytics['customers']['trend']; ?>"></i> 
                    <?php echo abs($analytics['customers']['change']); ?>% vs last month
                  </p>
              </div>
          </div>
      </div>

              <!-- Sales Performance Chart -->
              <div class="row mt-4">
                <div class="col-12">
                  <div class="dashboard__chart">
                    <h4>Sales Performance</h4>
                    <div id="salesChartContainer">
                      <div class="chart-loading d-none">
                        <div class="spinner-border text-primary" role="status">
                          <span class="visually-hidden">Loading...</span>
                        </div>
                      </div>
                    <canvas id="salesChart" height="250"></canvas>
                    </div>
                  </div>
                </div>
          </div>
      </div>

            <!-- Add Product Section -->
            <div class="dashboard-section" id="add-product-section">
              <h4 class="section-title">Add New Product</h4>
              
              <div class="dashboard__add-product">
                <!-- Tabs for Product Form -->
                <ul class="nav nav-tabs" id="productTabs" role="tablist">
                  <li class="nav-item">
                    <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" role="tab">Produt Information</a>
                  </li>
                  <li class="nav-item">
                    <a class="nav-link" id="sales-tab" data-toggle="tab" href="#sales" role="tab">Sales Information</a>
                  </li>
                  <li class="nav-item">
                    <a class="nav-link" id="shipping-tab" data-toggle="tab" href="#shipping" role="tab">Shipping</a>
                  </li>
                </ul>
                
                <!-- Product Form with Tabs Content -->
                <form id="addProductForm" action="dashboard.php" method="post" enctype="multipart/form-data">
                  <input type="hidden" name="add_product" value="1">
                  <div class="tab-content" id="productTabsContent">
                    <!-- Informasi Produk Tab -->
                    <div class="tab-pane fade show active" id="info" role="tabpanel">
                      <div class="row mt-4">
                        <div class="col-md-8">
                          <!-- Photo Upload Section -->
                          <div class="form-group">
                            <label class="font-weight-bold">Product Images <span class="text-danger">*</span></label>
                            <div class="row mb-2">
                                <div class="col-12">
                                    <small class="text-muted">Add up to 9 product images.</small>
                                </div>
                            </div>
                            <div class="row" id="imageUploadContainer">
                                <div class="col-4 mb-3">
                                    <div class="border p-2 text-center product-image-upload" onclick="triggerFileInput(0)">
                                        <div id="preview0" class="preview-container">
                                            <i class="fa fa-plus"></i>
                                            <div>Add Image (0/9)</div>
                                        </div>
                                        <input type="file" class="product-image-input d-none" id="productImage0" name="images[]" accept="image/*" onchange="previewImage(this, 0)">
                                    </div>
                                </div>
                                <?php for($i = 1; $i < 9; $i++): ?>
                                <div class="col-4 mb-3" style="display: none;">
                                    <div class="border p-2 text-center product-image-upload" onclick="triggerFileInput(<?php echo $i; ?>)">
                                        <div id="preview<?php echo $i; ?>" class="preview-container">
                                            <i class="fa fa-plus"></i>
                                        </div>
                                        <input type="file" class="product-image-input d-none" id="productImage<?php echo $i; ?>" name="images[]" accept="image/*" onchange="previewImage(this, <?php echo $i; ?>)">
                                    </div>
                                </div>
                                <?php endfor; ?>
                            </div>
                          </div>

                          <!-- Product Name -->
                        <div class="form-group">
                                <label for="productName" class="font-weight-bold">Product Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="productName" name="name" placeholder="Enter product name (25-100 characters)" required minlength="25" maxlength="100">
                                <small class="text-muted">Create a name with 25-100 characters</small>
                                <div id="nameCounter" class="text-right">0/100</div>
                        </div>
                              
                              <!-- Category Selection -->
                        <div class="form-group">
                                <label for="category" class="font-weight-bold">Category <span class="text-danger">*</span></label>
                                <select class="form-control" id="category" name="category_id" required>
                                  <option value="">Select Category</option>
                                  <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                  <?php endforeach; ?>
                                </select>
                        </div>
                              
                              <!-- Description -->
                        <div class="form-group">
                                <label for="description" class="font-weight-bold">Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" rows="5" placeholder="Enter product description (min 100 characters)" minlength="100" required></textarea>
                                <small class="text-muted">Create a description with min. 100 characters or add 1 photo</small>
                                <div id="descCounter" class="text-right">0/3000</div>
                        </div>
                              
                              <!-- Brand Information -->
                              <div class="form-group">
                                <label for="brand" class="font-weight-bold">Brand Information</label>
                                <input type="text" class="form-control" id="brand" name="brand" placeholder="Enter brand name">
                              </div>
                            </div>
                            
                            <!-- Preview Section -->
                            <div class="col-md-4">
                              <div class="card">
                                <div class="card-header bg-light">
                                  Preview
                                </div>
                                <div class="card-body">
                                  <h5 class="mb-2">Rincian Produk</h5>
                                  <div id="previewImage" class="mb-3 text-center position-relative">
                                    <div class="preview-image-container" style="width: 200px; height: 200px; background-color: #f8f9fa; border: 1px dashed #ccc; margin: 0 auto; border-radius: 8px; position: relative; overflow: hidden;">
                                      <div class="preview-image-wrapper" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; transition: opacity 0.3s ease-in-out;">
                                        <i class="fa fa-image" style="font-size: 48px; color: #ccc;"></i>
                                    </div>
                                  </div>
                                    <div class="preview-image-nav" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; display: none; pointer-events: none;">
                                      <button class="btn btn-sm btn-light preview-prev" style="position: absolute; left: 0; top: 50%; transform: translateY(-50%); border-radius: 50%; width: 30px; height: 30px; padding: 0; display: flex; align-items: center; justify-content: center; pointer-events: auto; opacity: 0.8; transition: opacity 0.2s ease-in-out;">
                                        <i class="fa fa-chevron-left"></i>
                                      </button>
                                      <button class="btn btn-sm btn-light preview-next" style="position: absolute; right: 0; top: 50%; transform: translateY(-50%); border-radius: 50%; width: 30px; height: 30px; padding: 0; display: flex; align-items: center; justify-content: center; pointer-events: auto; opacity: 0.8; transition: opacity 0.2s ease-in-out;">
                                        <i class="fa fa-chevron-right"></i>
                                      </button>
                                    </div>
                                    <div class="preview-image-dots mt-2" style="display: none;">
                                      <!-- Dots will be added dynamically -->
                                    </div>
                                  </div>
                                  <h6 id="previewName" class="font-weight-bold mb-2">Nama Produk</h6>
                                  <div id="previewPrice" class="text-danger mb-3 h5">Rp0</div>
                                  <div id="previewDescription" class="small text-muted mb-3" style="max-height: 100px; overflow-y: auto; line-height: 1.5;">Deskripsi produk akan muncul di sini</div>
                                  <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="d-flex align-items-center">
                                      <div class="seller-avatar mr-2" style="width: 32px; height: 32px; border-radius: 50%; background-color: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                        <?php if(isset($_SESSION['user']['avatar']) && !empty($_SESSION['user']['avatar'])): ?>
                                          <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Profile" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                          <i class="fa fa-user text-muted"></i>
                                        <?php endif; ?>
                                      </div>
                                      <span id="previewSeller" class="small font-weight-bold"><?php echo htmlspecialchars($displayText); ?></span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger">Kunjungi</button>
                                  </div>
                                  <div class="mt-3 mb-2 d-flex justify-content-between">
                                    <button type="button" class="btn btn-sm btn-outline-secondary"><i class="fa fa-comments"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary"><i class="fa fa-shopping-cart"></i></button>
                                    <button type="button" class="btn btn-danger btn-sm">Beli Sekarang</button>
                                  </div>
                                  <div class="small text-muted text-center">
                                    Hanya untuk referensi saja, tampilan di aplikasi mungkin akan sedikit berbeda.
                              </div>
                            </div>
                          </div>
                        </div>
                        
                            <div class="form-group">
                              <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="featured" name="featured" value="1">
                                <label class="form-check-label" for="featured">
                                  Featured Product
                                </label>
                          </div>
                        </div>
                          </div>
                        </div>
                        
                        <!-- Informasi Penjualan Tab -->
                        <div class="tab-pane fade" id="sales" role="tabpanel">
                          <div class="p-4 text-center" id="sales-placeholder">
                            <p>Tersedia setelah memilih kategori produk</p>
                          </div>
                          <div id="sales-content" style="display: none;">
                            <div class="row">
                              <div class="col-md-8">
                      <!-- Price, Stock and Button Section -->
                      <div class="form-group">
                        <label for="price" class="font-weight-bold">Harga <span class="text-danger">*</span></label>
                        <div class="input-group">
                          <div class="input-group-prepend">
                            <span class="input-group-text">Rp</span>
                          </div>
                          <input type="number" class="form-control" id="price" name="price" placeholder="Enter product price" required min="100">
                        </div>
                      </div>
                      
                      <div class="form-group">
                        <label for="stock" class="font-weight-bold">Stok <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="stock" name="stock" value="1" min="1" required>
                                </div>
                              </div>
                              <div class="col-md-4">
                                <!-- Product Preview will be loaded from Product Information tab -->
                                <div id="sales-preview-container"></div>
                              </div>
                            </div>
                          </div>
                      </div>
                      
                        <!-- Pengiriman Tab -->
                        <div class="tab-pane fade" id="shipping" role="tabpanel">
                          <div class="p-4 text-center" id="shipping-placeholder">
                            <p>Tersedia setelah memilih kategori produk</p>
                          </div>
                          <div id="shipping-content" style="display: none;">
                            <div class="row">
                              <div class="col-md-8">
                                <!-- Shipping Notes -->
                      <div class="form-group">
                                  <label for="shipping_notes" class="font-weight-bold">Catatan Pengiriman</label>
                                  <textarea class="form-control" id="shipping_notes" name="shipping_notes" rows="3" placeholder="Contoh: Pengiriman setiap hari Senin-Jumat, estimasi 1-3 hari kerja"></textarea>
                                  <small class="text-muted">Berikan informasi penting tentang pengiriman produk Anda</small>
                                </div>

                                <!-- Pre-order Options -->
                                <div class="form-group">
                                  <label class="font-weight-bold">Pre-order</label>
                                  <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="is_preorder" id="preorder_no" value="0" checked>
                                    <label class="form-check-label" for="preorder_no">
                                      Tidak
                                    </label>
                                  </div>
                                  <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="is_preorder" id="preorder_yes" value="1">
                                    <label class="form-check-label" for="preorder_yes">
                                      Ya
                          </label>
                        </div>
                      </div>

                                <!-- Pre-order Details (Hidden by default) -->
                                <div id="preorder-details" style="display: none;">
                                  <div class="form-group">
                                    <label for="preorder_days" class="font-weight-bold">Lama Pre-order (Hari)</label>
                                    <input type="number" class="form-control" id="preorder_days" name="preorder_days" min="1" placeholder="Masukkan jumlah hari">
                                    <small class="text-muted">Contoh: 7 hari</small>
                                  </div>
                                  <div class="form-group">
                                    <label for="preorder_hours" class="font-weight-bold">Jam Pre-order</label>
                                    <div class="row">
                                      <div class="col-md-6">
                                        <label>Dari</label>
                                        <input type="time" class="form-control" id="preorder_start_time" name="preorder_start_time">
                                      </div>
                                      <div class="col-md-6">
                                        <label>Sampai</label>
                                        <input type="time" class="form-control" id="preorder_end_time" name="preorder_end_time">
                                      </div>
                                    </div>
                                    <small class="text-muted">Contoh: 09:00 - 17:00</small>
                                  </div>
                                </div>
                              </div>
                              <div class="col-md-4">
                                <!-- Product Preview will be loaded from Product Information tab -->
                                <div id="shipping-preview-container"></div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                      
                      <!-- Button Section -->   
                      
                      
                      <div class="mt-3 mb-3 d-flex justify-content-end">
                        <button type="submit" class="btn btn-danger">Simpan & Tampilkan</button>
                      </div>
                    </form>
                  </div>
                </div>

                <!-- My Products Section -->
                <div class="dashboard-section" id="my-products-section">
                  <h4 class="section-title">My Products</h4>
                  
                  <!-- Top Selling Products -->
                  <div class="row mb-4">
                    <div class="col-12">
                      <div class="card">
                        <div class="card-header bg-light">
                          <h5 class="mb-0">Top Selling Products</h5>
                        </div>
                        <div class="card-body">
                          <div class="row">
                            <?php if (!empty($topProducts)): ?>
                              <?php foreach($topProducts as $product): ?>
                                <div class="col-md-4 mb-3">
                                  <div class="top-product-card d-flex align-items-center">
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-thumbnail">
                                    <div class="product-details">
                                      <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                      <div class="d-flex justify-content-between">
                                        <span class="sold-count"><?php echo $product['sold_count']; ?> sales</span>
                                        <span class="price"><?php echo formatPrice($product['price']); ?></span>
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              <?php endforeach; ?>
                            <?php else: ?>
                              <div class="col-12">
                                <p class="text-center">No product sales data available</p>
                              </div>
                            <?php endif; ?>
                          </div>
                        </div>
                </div>
            </div>
          </div>

                  <!-- All Products -->
                  <div class="product-management">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <h5>All Products</h5>
                      <a href="#" class="btn btn-primary btn-sm" id="quickAddProduct">+ Add Product</a>
                    </div>
                    
                    <div class="row">
                      <?php if (!empty($userProducts)): ?>
                        <?php foreach ($userProducts as $product): ?>
                          <div class="col-md-4 product-card mb-4">
                            <div class="card h-100">
                              <img src="<?php echo htmlspecialchars($product['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>">
                              <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted"><?php echo formatPrice($product['price']); ?></h6>
                                <p class="card-text"><?php echo htmlspecialchars(substr($product['description'], 0, 50)); ?>...</p>
                                <div class="card-footer bg-transparent p-0 mt-3">
                                  <div class="btn-group w-100">
                                    <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fa fa-edit"></i> Edit</a>
                                    <a href="shop-details.php?product=<?php echo $product['slug']; ?>" class="btn btn-sm btn-outline-info"><i class="fa fa-eye"></i> View</a>
                                    <a href="dashboard.php?delete_product=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-danger delete-product" data-id="<?php echo $product['id']; ?>" onclick="return confirm('Are you sure you want to delete this product?')"><i class="fa fa-trash"></i></a>
                                  </div>
                                </div>
                              </div>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <div class="col-12">
                          <div class="alert alert-info">
                            <p class="mb-0">You don't have any products yet. Use the "Add Product" section to add your first product.</p>
                          </div>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <!-- Orders Section -->
                <div class="dashboard-section" id="orders-section">
                  <h4 class="section-title">Order Management</h4>
                  
                  <!-- Filter and Search -->
                  <div class="row mb-3">
                    <div class="col-md-8">
                      <div class="btn-group order-filter">
                        <button type="button" class="btn btn-sm btn-outline-secondary active">All</button>
                        <button type="button" class="btn btn-sm btn-outline-warning">Pending</button>
                        <button type="button" class="btn btn-sm btn-outline-info">Processing</button>
                        <button type="button" class="btn btn-sm btn-outline-primary">Shipped</button>
                        <button type="button" class="btn btn-sm btn-outline-success">Delivered</button>
                        <button type="button" class="btn btn-sm btn-outline-danger">Cancelled</button>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="input-group">
                        <input type="text" class="form-control form-control-sm" placeholder="Search orders">
                        <div class="input-group-append">
                          <button class="btn btn-sm btn-outline-secondary" type="button"><i class="fa fa-search"></i></button>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Orders Table -->
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead class="thead-light">
                              <tr>
                                  <th>Order ID</th>
                          <th>Date</th>
                                  <th>Customer</th>
                          <th>Items</th>
                                  <th>Amount</th>
                                  <th>Status</th>
                          <th>Actions</th>
                              </tr>
                          </thead>
                          <tbody>
                        <?php if (!empty($userOrders)): ?>
                          <?php foreach($userOrders as $order): ?>
                            <tr>
                              <td>#<?php echo $order['order_number']; ?></td>
                              <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                              <td>
                                <?php 
                                  // In a real application, you would fetch customer info here
                                  echo "Customer #" . $order['user_id'];
                                ?>
                              </td>
                              <td><?php echo $order['total_quantity']; ?> (<?php echo $order['item_count']; ?> items)</td>
                              <td><?php echo formatPrice($order['total_amount']); ?></td>
                              <td>
                                <?php 
                                  $statusClass = '';
                                  switch($order['order_status']) {
                                    case 'pending': $statusClass = 'badge-warning'; break;
                                    case 'processing': $statusClass = 'badge-info'; break;
                                    case 'shipped': $statusClass = 'badge-primary'; break;
                                    case 'delivered': $statusClass = 'badge-success'; break;
                                    case 'cancelled': $statusClass = 'badge-danger'; break;
                                  }
                                ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($order['order_status']); ?></span>
                              </td>
                              <td>
                                <div class="btn-group">
                                  <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-info"><i class="fa fa-eye"></i></a>
                                  <button type="button" class="btn btn-sm btn-outline-primary update-status" data-id="<?php echo $order['id']; ?>"><i class="fa fa-refresh"></i></button>
                                </div>
                              </td>
                              </tr>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <tr>
                            <td colspan="7" class="text-center">No orders found</td>
                              </tr>
                        <?php endif; ?>
                          </tbody>
                      </table>
                  </div>
              </div>
                              </div>
                              </div>
      <?php endif; ?>
      </div>
  </section>
  <!-- My Dashboard Section End -->



  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="js/product-upload.js"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    // Sidebar navigation
    const sidebarLinks = document.querySelectorAll('.dashboard-nav .nav-link');
    const dashboardSections = document.querySelectorAll('.dashboard-section');
    
    sidebarLinks.forEach(link => {
      link.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Remove active class from all links
        sidebarLinks.forEach(l => l.classList.remove('active'));
        
        // Add active class to current link
        this.classList.add('active');
        
        // Hide all sections
        dashboardSections.forEach(section => section.classList.remove('active'));
        
        // Show the target section
        const targetId = this.getAttribute('data-section');
        document.getElementById(targetId).classList.add('active');

        // If loading dashboard overview, refresh the analytics data
        if (targetId === 'dashboard-overview') {
          refreshAnalyticsData();
        }
      });
    });
    
    // Quick add product button
    const quickAddBtn = document.getElementById('quickAddProduct');
    if (quickAddBtn) {
      quickAddBtn.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Remove active class from all links
        sidebarLinks.forEach(l => l.classList.remove('active'));
        
        // Add active class to add product link
        document.querySelector('[data-section="add-product-section"]').classList.add('active');
        
        // Hide all sections
        dashboardSections.forEach(section => section.classList.remove('active'));
        
        // Show the add product section
        document.getElementById('add-product-section').classList.add('active');
      });
    }
    
    // Sales Chart initialization
    let salesChart;
    initializeSalesChart();
    
    // Auto-refresh analytics data every 5 minutes
    setInterval(refreshAnalyticsData, 300000); // 5 minutes in milliseconds
    
    // Function to initialize the sales chart
    function initializeSalesChart() {
    const ctx = document.getElementById('salesChart');
    if (ctx) {
        // Use the initial PHP data
        const monthlyData = <?php 
          // Prepare data for the last 12 months (even if some months have no sales)
          $monthlySalesData = [];
          $monthLabels = [];
          
          // Create array of the last 12 months
          for ($i = 11; $i >= 0; $i--) {
            $monthKey = date('Y-m', strtotime("-$i months"));
            $monthLabels[] = date('M', strtotime("-$i months"));
            $monthlySalesData[$monthKey] = 0;
          }
          
          // Fill in actual values from database
          if (!empty($analytics['monthly_sales'])) {
            foreach ($analytics['monthly_sales'] as $record) {
              if (isset($monthlySalesData[$record['month']])) {
                $monthlySalesData[$record['month']] = (float)$record['revenue'];
              }
            }
          }
          
          // Just need the values in the correct order
          echo json_encode(array_values($monthlySalesData));
        ?>;
        
        const monthLabels = <?php echo json_encode($monthLabels); ?>;
        
        salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: monthLabels,
          datasets: [{
            label: 'Sales (Rp)',
              data: monthlyData,
            borderColor: '#0088ff',
            backgroundColor: 'rgba(0, 136, 255, 0.1)',
            tension: 0.4,
            fill: true
          }]
        },
        options: {
          responsive: true,
            maintainAspectRatio: false,
          plugins: {
            legend: {
                display: false
              },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    return 'Rp' + context.raw.toLocaleString('id-ID');
                  }
                }
            }
          },
          scales: {
              x: {
                grid: {
                  display: false
                }
              },
            y: {
              beginAtZero: true,
              ticks: {
                callback: function(value) {
                    if (value >= 1000000) {
                      return 'Rp' + (value / 1000000).toFixed(1) + 'M';
                    } else if (value >= 1000) {
                      return 'Rp' + (value / 1000).toFixed(1) + 'K';
                    }
                    return 'Rp' + value;
                }
              }
            }
          }
        }
      });
    }
    }
    
    // Function to refresh analytics data
    function refreshAnalyticsData() {
      // Show loading indicators
      document.querySelectorAll('.dashboard__stats').forEach(stat => {
        stat.classList.add('loading');
      });
    
      const chartContainer = document.getElementById('salesChartContainer');
      if (chartContainer) {
        chartContainer.querySelector('.chart-loading').classList.remove('d-none');
      }
      
      // Make an AJAX request to get fresh data
      fetch('../includes/ajax-handler.php?action=get_seller_analytics')
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            // Update stats cards
            updateStatsCard('Total Sales', data.analytics.total_sales);
            updateStatsCard('Revenue', data.analytics.revenue);
            updateStatsCard('Total Orders', data.analytics.orders);
            updateStatsCard('New Customers', data.analytics.customers);

            // Update chart if it exists
            if (salesChart && data.analytics.monthly_sales) {
              // Convert the monthly_sales data into the format needed by the chart
              const monthlySalesData = Array(12).fill(0);
              const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
              
              // Process the monthly sales data
              const currentYear = new Date().getFullYear();
              const lastYear = currentYear - 1;
              
              data.analytics.monthly_sales.forEach(record => {
                const [year, month] = record.month.split('-');
                const monthIndex = parseInt(month) - 1; // Convert to 0-based index
                
                // Only include data from the last 12 months
                if ((year == currentYear) || (year == lastYear && monthIndex >= new Date().getMonth())) {
                  // Calculate the position in our array
                  const position = (monthIndex + 12 - new Date().getMonth()) % 12;
                  monthlySalesData[position] = parseFloat(record.revenue);
                }
              });
              
              // Update the chart data
              salesChart.data.datasets[0].data = monthlySalesData;
              salesChart.update();
            }
          }
          
          // Hide loading indicators regardless of success
          document.querySelectorAll('.dashboard__stats').forEach(stat => {
            stat.classList.remove('loading');
          });
    
          if (chartContainer) {
            chartContainer.querySelector('.chart-loading').classList.add('d-none');
          }
        })
        .catch(error => {
          console.error('Error refreshing analytics data:', error);
    
          // Hide loading indicators on error
          document.querySelectorAll('.dashboard__stats').forEach(stat => {
            stat.classList.remove('loading');
          });
          
          if (chartContainer) {
            chartContainer.querySelector('.chart-loading').classList.add('d-none');
          }
        });
  }

    // Helper function to update stats cards
    function updateStatsCard(title, data) {
      const statCard = Array.from(document.querySelectorAll('.dashboard__stats'))
        .find(card => card.querySelector('h4').textContent === title);
      
      if (statCard) {
        // Update the value
        const valueElement = statCard.querySelector('h2');
        if (title === 'Total Sales' || title === 'Revenue') {
          valueElement.textContent = formatPrice(data.value);
        } else {
          valueElement.textContent = data.value;
        }
        
        // Update the trend
        const trendElement = statCard.querySelector('p');
        trendElement.className = data.trend === 'up' ? 'text-success' : 'text-danger';
        
        const arrowIcon = trendElement.querySelector('i');
        arrowIcon.className = `fa fa-arrow-${data.trend}`;
        
        // Update the percentage text
        const percentText = trendElement.childNodes[2];
        percentText.nodeValue = ` ${Math.abs(data.change)}% vs last month`;
      }
    }
    
    // Helper function to format price
    function formatPrice(price) {
      return 'Rp' + parseFloat(price).toLocaleString('id-ID');
    }

    const categorySelect = document.getElementById('category');
    const salesPlaceholder = document.getElementById('sales-placeholder');
    const salesContent = document.getElementById('sales-content');
    
    categorySelect.addEventListener('change', function() {
      if (this.value) {
        salesPlaceholder.style.display = 'none';
        salesContent.style.display = 'block';
      } else {
        salesPlaceholder.style.display = 'block';
        salesContent.style.display = 'none';
      }
    });

    // Elements for preview updates
    const previewName = document.getElementById('previewName');
    const previewPrice = document.getElementById('previewPrice');
    const previewImage = document.getElementById('previewImage');
    const previewSeller = document.getElementById('previewSeller');
    const previewDescription = document.getElementById('previewDescription');
    
    // Form input elements
    const productName = document.getElementById('productName');
    const price = document.getElementById('price');
    const stock = document.getElementById('stock');
    const description = document.getElementById('description');
    const brand = document.getElementById('brand');
    
    // Product data table rows
    const productRows = document.querySelectorAll('.product-card');
    
    // Update preview when category is selected
    categorySelect.addEventListener('change', function() {
      if (this.value) {
        salesPlaceholder.style.display = 'none';
        salesContent.style.display = 'block';
      } else {
        salesPlaceholder.style.display = 'block';
        salesContent.style.display = 'none';
      }
    });
    
    // Real-time preview updates
    productName.addEventListener('input', function() {
      previewName.textContent = this.value || 'Nama Produk';
      
      // Update name character counter
      const nameCounter = document.getElementById('nameCounter');
      if (nameCounter) {
        const currentLength = this.value.length;
        nameCounter.textContent = `${currentLength}/100`;
        
        // Add visual feedback for character limit
        if (currentLength > 100) {
          nameCounter.classList.add('text-danger');
        } else {
          nameCounter.classList.remove('text-danger');
        }
      }
    });
    
    price.addEventListener('input', function() {
      const priceValue = this.value ? 'Rp' + parseFloat(this.value).toLocaleString('id-ID') : 'Rp0';
      previewPrice.textContent = priceValue;
    });
    
    description.addEventListener('input', function() {
      previewDescription.textContent = this.value || 'Deskripsi produk akan muncul di sini';
      
      // Update description character counter
      const descCounter = document.getElementById('descCounter');
      if (descCounter) {
        const currentLength = this.value.length;
        descCounter.textContent = `${currentLength}/3000`;
        
        // Add visual feedback for character limit
        if (currentLength > 3000) {
          descCounter.classList.add('text-danger');
        } else {
          descCounter.classList.remove('text-danger');
        }
      }
    });
    
    // Handle multiple image preview
    let currentImageIndex = 0;
    let uploadedImages = [];
    
    const previewImageWrapper = document.querySelector('.preview-image-wrapper');
    const previewImageNav = document.querySelector('.preview-image-nav');
    const previewImageDots = document.querySelector('.preview-image-dots');
    const previewPrevBtn = document.querySelector('.preview-prev');
    const previewNextBtn = document.querySelector('.preview-next');
    
    // Handle image preview
    const imageInputs = document.querySelectorAll('.product-image-input');
    imageInputs.forEach(input => {
      input.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
          const reader = new FileReader();
          reader.onload = function(e) {
            if (uploadedImages.length === 0) {
              // First image
              previewImageWrapper.innerHTML = `<img src="${e.target.result}" alt="Product Preview" style="max-width: 100%; max-height: 100%; object-fit: cover;">`;
              uploadedImages.push(e.target.result);
              updateImageNavigation();
            } else {
              // Additional images
              uploadedImages.push(e.target.result);
              updateImageNavigation();
            }
          }
          reader.readAsDataURL(this.files[0]);
        }
      });
    });
    
    function updateImageNavigation() {
      if (uploadedImages.length > 1) {
        previewImageNav.style.display = 'block';
        previewImageDots.style.display = 'flex';
        previewImageDots.style.justifyContent = 'center';
        previewImageDots.style.gap = '5px';
        
        // Update dots
        previewImageDots.innerHTML = '';
        uploadedImages.forEach((_, index) => {
          const dot = document.createElement('span');
          dot.style.width = '8px';
          dot.style.height = '8px';
          dot.style.borderRadius = '50%';
          dot.style.backgroundColor = index === currentImageIndex ? '#dd2222' : '#ccc';
          dot.style.cursor = 'pointer';
          dot.addEventListener('click', () => showImage(index));
          previewImageDots.appendChild(dot);
        });
      } else {
        previewImageNav.style.display = 'none';
        previewImageDots.style.display = 'none';
      }
    }
    
    function showImage(index) {
      if (index >= 0 && index < uploadedImages.length) {
        currentImageIndex = index;
        
        // Update all preview containers
        const previewContainers = [
          document.querySelector('#info .preview-image-wrapper'),
          document.querySelector('#sales-preview-container .preview-image-wrapper'),
          document.querySelector('#shipping-preview-container .preview-image-wrapper')
        ];
        
        previewContainers.forEach(container => {
          if (container) {
            // Fade out current image
            container.style.opacity = '0';
            
            setTimeout(() => {
              container.innerHTML = `<img src="${uploadedImages[index]}" alt="Product Preview" style="max-width: 100%; max-height: 100%; object-fit: cover;">`;
              // Fade in new image
              container.style.opacity = '1';
            }, 300);
          }
        });
        
        // Update image navigation dots
        const dotContainers = [
          document.querySelector('#info .preview-image-dots'),
          document.querySelector('#sales-preview-container .preview-image-dots'),
          document.querySelector('#shipping-preview-container .preview-image-dots')
        ];
        
        dotContainers.forEach(container => {
          if (container) {
            container.innerHTML = '';
            uploadedImages.forEach((_, i) => {
              const dot = document.createElement('span');
              dot.style.width = '8px';
              dot.style.height = '8px';
              dot.style.borderRadius = '50%';
              dot.style.backgroundColor = i === currentImageIndex ? '#dd2222' : '#ccc';
              dot.style.cursor = 'pointer';
              dot.addEventListener('click', () => showImage(i));
              container.appendChild(dot);
            });
          }
        });
      }
    }
    
    // Add hover effects to product cards
    productRows.forEach(row => {
      row.addEventListener('mouseenter', function() {
        const productData = {
          name: this.querySelector('.card-title').textContent,
          price: this.querySelector('.card-subtitle').textContent,
          description: this.querySelector('.card-text').textContent,
          image: this.querySelector('.card-img-top').src
        };
        
        // Update preview with hovered product data
        previewName.textContent = productData.name;
        previewPrice.textContent = productData.price;
        previewDescription.textContent = productData.description;
        previewImageWrapper.innerHTML = `<img src="${productData.image}" alt="${productData.name}" style="max-width: 100%; max-height: 100%; object-fit: cover;">`;
        
        // Reset image navigation for hovered product
        uploadedImages = [productData.image];
        currentImageIndex = 0;
        updateImageNavigation();
      });
      
      row.addEventListener('mouseleave', function() {
        // Restore original preview data
        previewName.textContent = productName.value || 'Nama Produk';
        previewPrice.textContent = price.value ? 'Rp' + parseFloat(price.value).toLocaleString('id-ID') : 'Rp0';
        previewDescription.textContent = description.value || 'Deskripsi produk akan muncul di sini';
        
        // Restore original images
        if (uploadedImages.length > 0) {
          showImage(0);
        } else {
          previewImageWrapper.innerHTML = '<i class="fa fa-image" style="font-size: 48px; color: #ccc;"></i>';
          previewImageNav.style.display = 'none';
          previewImageDots.style.display = 'none';
        }
      });
    });
    
    // Add click handler to product cards to fill form
    productRows.forEach(row => {
      row.addEventListener('click', function() {
        const productData = {
          name: this.querySelector('.card-title').textContent,
          price: this.querySelector('.card-subtitle').textContent.replace('Rp', '').replace(/\./g, ''),
          description: this.querySelector('.card-text').textContent.replace('...', ''),
          image: this.querySelector('.card-img-top').src
        };
        
        // Fill form with product data
        productName.value = productData.name;
        price.value = productData.price;
        description.value = productData.description;
        
        // Update preview
        previewName.textContent = productData.name;
        previewPrice.textContent = 'Rp' + parseFloat(productData.price).toLocaleString('id-ID');
        previewDescription.textContent = productData.description;
        previewImageWrapper.innerHTML = `<img src="${productData.image}" alt="${productData.name}" style="max-width: 100%; max-height: 100%; object-fit: cover;">`;
        
        // Reset image navigation for clicked product
        uploadedImages = [productData.image];
        currentImageIndex = 0;
        updateImageNavigation();
      });
    });

    // Add hover effects to navigation buttons
    previewPrevBtn.addEventListener('mouseenter', () => {
      previewPrevBtn.style.opacity = '1';
    });
    
    previewPrevBtn.addEventListener('mouseleave', () => {
      previewPrevBtn.style.opacity = '0.8';
    });
    
    previewNextBtn.addEventListener('mouseenter', () => {
      previewNextBtn.style.opacity = '1';
    });
    
    previewNextBtn.addEventListener('mouseleave', () => {
      previewNextBtn.style.opacity = '0.8';
    });

    // Handle shipping tab visibility
    const shippingPlaceholder = document.getElementById('shipping-placeholder');
    const shippingContent = document.getElementById('shipping-content');
    
    categorySelect.addEventListener('change', function() {
      if (this.value) {
        shippingPlaceholder.style.display = 'none';
        shippingContent.style.display = 'block';
      } else {
        shippingPlaceholder.style.display = 'block';
        shippingContent.style.display = 'none';
      }
    });
    
    // Handle pre-order options
    const preorderNo = document.getElementById('preorder_no');
    const preorderYes = document.getElementById('preorder_yes');
    const preorderDetails = document.getElementById('preorder-details');
    
    preorderNo.addEventListener('change', function() {
      if (this.checked) {
        preorderDetails.style.display = 'none';
      }
    });
    
    preorderYes.addEventListener('change', function() {
      if (this.checked) {
        preorderDetails.style.display = 'block';
      }
    });

    // Function to update preview containers
    function updatePreviewContainers() {
      const productInfoPreview = document.querySelector('#info .card');
      const salesPreviewContainer = document.getElementById('sales-preview-container');
      const shippingPreviewContainer = document.getElementById('shipping-preview-container');
      
      if (productInfoPreview) {
        if (salesPreviewContainer) {
          salesPreviewContainer.innerHTML = productInfoPreview.outerHTML;
          
          // Add event listeners for arrow navigation in sales preview
          const salesPreviewPrev = salesPreviewContainer.querySelector('.preview-prev');
          const salesPreviewNext = salesPreviewContainer.querySelector('.preview-next');
          
          if (salesPreviewPrev && salesPreviewNext) {
            salesPreviewPrev.addEventListener('click', () => {
              const newIndex = (currentImageIndex - 1 + uploadedImages.length) % uploadedImages.length;
              showImage(newIndex);
            });
            
            salesPreviewNext.addEventListener('click', () => {
              const newIndex = (currentImageIndex + 1) % uploadedImages.length;
              showImage(newIndex);
            });
          }
        }
        
        if (shippingPreviewContainer) {
          shippingPreviewContainer.innerHTML = productInfoPreview.outerHTML;
          
          // Add event listeners for arrow navigation in shipping preview
          const shippingPreviewPrev = shippingPreviewContainer.querySelector('.preview-prev');
          const shippingPreviewNext = shippingPreviewContainer.querySelector('.preview-next');
          
          if (shippingPreviewPrev && shippingPreviewNext) {
            shippingPreviewPrev.addEventListener('click', () => {
              const newIndex = (currentImageIndex - 1 + uploadedImages.length) % uploadedImages.length;
              showImage(newIndex);
            });
            
            shippingPreviewNext.addEventListener('click', () => {
              const newIndex = (currentImageIndex + 1) % uploadedImages.length;
              showImage(newIndex);
            });
          }
        }
      }
    }

    // Real-time price update in Sales Information tab
    const priceInput = document.getElementById('price');
    if (priceInput) {
      priceInput.addEventListener('input', function() {
        const priceValue = this.value ? 'Rp' + parseFloat(this.value).toLocaleString('id-ID') : 'Rp0';
        
        // Update price in all preview containers
        document.querySelectorAll('#previewPrice').forEach(previewPrice => {
          previewPrice.textContent = priceValue;
        });
      });
    }

    // Update previews when tab changes
    document.querySelectorAll('a[data-toggle="tab"]').forEach(tab => {
      tab.addEventListener('shown.bs.tab', function (e) {
        updatePreviewContainers();
      });
    });

    // Update previews when form inputs change
    document.querySelectorAll('#info input, #info textarea, #info select').forEach(input => {
      input.addEventListener('change', function() {
        updatePreviewContainers();
      });
    });

    // Initial update of preview containers
    document.addEventListener('DOMContentLoaded', function() {
      updatePreviewContainers();
    });
  });
  </script>

</body>
</html>
