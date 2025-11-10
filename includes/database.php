<?php
/**
 * Database connection and utility functions
 */

// Database connection details
define('DB_HOST', 'localhost');
define('DB_NAME', 'lapakkita');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Get database connection
 *
 * @return PDO Database connection
 */
function getDBConnection() {
    static $db = null;
    
    if ($db === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $db = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error but don't expose details to users
            error_log("Database connection error: " . $e->getMessage());
            throw new Exception("Database connection failed. Please try again later.");
        }
    }
    
    return $db;
}

/**
 * Get user by ID
 *
 * @param int $userId User ID
 * @return array|false User data or false if not found
 */
function getUserById($userId) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting user by ID: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user by email
 *
 * @param string $email User email
 * @return array|false User data or false if not found
 */
function getUserByEmail($email) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting user by email: " . $e->getMessage());
        return false;
    }
}

/**
 * Create a new user
 *
 * @param array $userData User data (email, password required)
 * @return int|false New user ID or false on failure
 */
function createUser($userData) {
    try {
        $db = getDBConnection();
        
        // Check if email already exists
        $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$userData['email']]);
        if ($checkStmt->fetch()) {
            // Email already in use
            return false;
        }
        
        // Hash password
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
        
        // Extract username from email (before @)
        $emailParts = explode('@', $userData['email']);
        $username = $emailParts[0];
        
        // Prepare insert statement
        $stmt = $db->prepare("
            INSERT INTO users (
                username, 
                email, 
                password, 
                display_name,
                student_id,
                residence,
                room_number,
                phone,
                profile_status,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
        ");
        
        $stmt->execute([
            $userData['username'] ?? $username,
            $userData['email'],
            $hashedPassword,
            $userData['display_name'] ?? $username,
            $userData['student_id'] ?? null,
            $userData['residence'] ?? null,
            $userData['room_number'] ?? null,
            $userData['phone'] ?? null
        ]);
        
        return $db->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error creating user: " . $e->getMessage());
        return false;
    }
}

/**
 * Update user data
 *
 * @param int $userId User ID
 * @param array $userData User data to update
 * @return bool Success or failure
 */
function updateUser($userId, $userData) {
    try {
        $db = getDBConnection();
        
        // Build SQL for update
        $sql = "UPDATE users SET ";
        $params = [];
        $allowedFields = [
            'username', 'display_name', 'student_id', 'residence', 
            'room_number', 'phone', 'profile_status', 'profile_images'
        ];
        
        foreach ($userData as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $sql .= "$field = ?, ";
                $params[] = $value;
            }
        }
        
        // Add updated_at timestamp
        $sql .= "last_login = NOW() ";
        
        // Add WHERE clause
        $sql .= "WHERE id = ?";
        $params[] = $userId;
        
        // Execute update
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Error updating user: " . $e->getMessage());
        return false;
    }
}

/**
 * Change user password
 *
 * @param int $userId User ID
 * @param string $newPassword New password
 * @return bool Success or failure
 */
function updateUserPassword($userId, $newPassword) {
    try {
        $db = getDBConnection();
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hashedPassword, $userId]);
    } catch (PDOException $e) {
        error_log("Error updating password: " . $e->getMessage());
        return false;
    }
}

/**
 * Update user profile image
 *
 * @param int $userId User ID
 * @param string $imagePath Path to the image
 * @return bool Success or failure
 */
function updateUserProfileImage($userId, $imagePath) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("UPDATE users SET profile_images = ? WHERE id = ?");
        return $stmt->execute([$imagePath, $userId]);
    } catch (PDOException $e) {
        error_log("Error updating profile image: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user addresses
 *
 * @param int $userId User ID
 * @return array Array of user addresses
 */
function getUserAddresses($userId) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT * FROM user_addresses WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting user addresses: " . $e->getMessage());
        return [];
    }
}

/**
 * Get user orders
 *
 * @param int $userId User ID
 * @param int $limit Number of orders to return (0 for all)
 * @return array Array of user orders
 */
function getUserOrders($userId, $limit = 0) {
    try {
        $db = getDBConnection();
        $sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT ?";
            $stmt = $db->prepare($sql);
            $stmt->execute([$userId, $limit]);
        } else {
            $stmt = $db->prepare($sql);
            $stmt->execute([$userId]);
        }
        
        $orders = $stmt->fetchAll();
        
        // Get order items for each order
        foreach ($orders as &$order) {
            $itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $itemStmt->execute([$order['id']]);
            $order['items'] = $itemStmt->fetchAll();
        }
        
        return $orders;
    } catch (PDOException $e) {
        error_log("Error getting user orders: " . $e->getMessage());
        return [];
    }
}

/**
 * Delete user account
 *
 * @param int $userId User ID
 * @return bool Success or failure
 */
function deleteUser($userId) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$userId]);
    } catch (PDOException $e) {
        error_log("Error deleting user: " . $e->getMessage());
        return false;
    }
}

/**
 * Update user status
 *
 * @param int $userId User ID
 * @param string $status New status (active, inactive, pending)
 * @return bool Success or failure
 */
function updateUserStatus($userId, $status) {
    // Validate status
    if (!in_array($status, ['active', 'inactive', 'pending'])) {
        return false;
    }
    
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("UPDATE users SET profile_status = ? WHERE id = ?");
        return $stmt->execute([$status, $userId]);
    } catch (PDOException $e) {
        error_log("Error updating user status: " . $e->getMessage());
        return false;
    }
}

/**
 * Get admin stats
 * 
 * @return array Statistics about users
 */
function getAdminStats() {
    try {
        $db = getDBConnection();
        $stmt = $db->query("SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN profile_status = 'active' THEN 1 ELSE 0 END) as active_users,
            SUM(CASE WHEN profile_status = 'inactive' THEN 1 ELSE 0 END) as inactive_users,
            SUM(CASE WHEN profile_status = 'pending' THEN 1 ELSE 0 END) as pending_users,
            COUNT(DISTINCT DATE(created_at)) as registration_days
        FROM users");
        
        $stats = $stmt->fetch();
        
        // Calculate daily registration average
        $stats['avg_daily_registrations'] = $stats['registration_days'] > 0 
            ? round($stats['total_users'] / $stats['registration_days'], 1) 
            : 0;
            
        return $stats;
    } catch (PDOException $e) {
        error_log("Error getting admin stats: " . $e->getMessage());
        return [
            'total_users' => 0,
            'active_users' => 0,
            'inactive_users' => 0,
            'pending_users' => 0,
            'avg_daily_registrations' => 0
        ];
    }
}

/**
 * Get categories
 *
 * @return array List of active categories
 */
function getCategories() {
    try {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM categories WHERE status = 'active' ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Error fetching categories: ' . $e->getMessage());
        return [];
    }
}

/**
 * Format price to Rupiah
 *
 * @param float $price The price to format
 * @return string Formatted price
 */
function formatPrice($price) {
    return 'Rp' . number_format($price, 0, ',', '.');
}

/**
 * Get featured products
 * 
 * @param int $limit Number of products to return
 * @return array Array of featured products
 */
function getFeaturedProducts($limit = 8) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.featured = 1 AND p.status = 'active'
            ORDER BY p.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting featured products: " . $e->getMessage());
        return [];
    }
}

/**
 * Get products by category
 *
 * @param int $categoryId Category ID
 * @return array List of products in the category
 */
function getProductsByCategory($categoryId) {
    try {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM products WHERE category_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 12");
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Error fetching products by category: ' . $e->getMessage());
        return [];
    }
}

/**
 * Get latest products
 * 
 * @param int $limit Number of products to return
 * @return array Array of latest products
 */
function getLatestProducts($limit = 8) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'active'
            ORDER BY p.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting latest products: " . $e->getMessage());
        return [];
    }
}

/**
 * Get top rated products
 * 
 * @param int $limit Number of products to return
 * @return array Array of top rated products
 */
function getTopRatedProducts($limit = 8) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'active' AND p.rating > 0
            ORDER BY p.rating DESC, p.rating_count DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting top rated products: " . $e->getMessage());
        return [];
    }
}

/**
 * Get user products
 *
 * @param int $userId User ID
 * @return array List of products owned by the user
 */
function getUserProducts($userId) {
    try {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Error fetching user products: ' . $e->getMessage());
        return [];
    }
}

/**
 * Get top selling products
 *
 * @param int|null $userId If provided, get top selling products for this user
 * @return array List of top selling products
 */
function getTopSellingProducts($userId = null) {
    try {
        $conn = getDBConnection();
        
        if ($userId) {
            $sql = "SELECT p.*, COUNT(oi.product_id) AS sale_count, SUM(oi.quantity) AS total_sold 
                    FROM products p 
                    JOIN order_items oi ON p.id = oi.product_id
                    JOIN orders o ON oi.order_id = o.id
                    WHERE p.user_id = ? AND o.status IN ('completed', 'delivered')
                    GROUP BY p.id
                    ORDER BY total_sold DESC, sale_count DESC
                    LIMIT 10";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$userId]);
        } else {
            $sql = "SELECT p.*, COUNT(oi.product_id) AS sale_count, SUM(oi.quantity) AS total_sold 
                    FROM products p 
                    JOIN order_items oi ON p.id = oi.product_id
                    JOIN orders o ON oi.order_id = o.id
                    WHERE o.status IN ('completed', 'delivered')
                    GROUP BY p.id
                    ORDER BY total_sold DESC, sale_count DESC
                    LIMIT 10";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Error fetching top selling products: ' . $e->getMessage());
        return [];
    }
}

/**
 * Add product to database
 *
 * @param array $productData Product data
 * @param int $userId User ID of the product owner
 * @return int|false New product ID or false on failure
 */
function addProduct($productData, $userId) {
    try {
        error_log("Starting addProduct function with user ID: " . $userId);
        error_log("Product data: " . print_r($productData, true));
        
        $db = getDBConnection();
        
        // Create slug from product name
        $slug = createSlug($productData['name']);
        error_log("Generated slug: " . $slug);
        
        // Check if slug already exists
        $checkStmt = $db->prepare("SELECT id FROM products WHERE slug = ?");
        $checkStmt->execute([$slug]);
        if ($checkStmt->fetch()) {
            // Append random string to make slug unique
            $slug = $slug . '-' . substr(md5(rand()), 0, 5);
            error_log("Slug already exists, generated new slug: " . $slug);
        }
        
        // Insert product
        $sql = "
            INSERT INTO products (
                name, 
                slug, 
                description, 
                price, 
                discount_price,
                image, 
                category_id, 
                user_id, 
                stock,
                featured,
                status,
                condition,
                delivery_option,
                delivery_fee,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        error_log("SQL Query for insert: " . $sql);
        
        $stmt = $db->prepare($sql);
        
        $params = [
            $productData['name'],
            $slug,
            $productData['description'],
            $productData['price'],
            $productData['discount_price'] ?? null,
            $productData['image'],
            $productData['category_id'],
            $userId,
            $productData['stock'] ?? 1,
            $productData['featured'] ?? 0,
            $productData['status'] ?? 'active',
            $productData['condition'] ?? 'new',
            $productData['delivery_option'] ?? 'both',
            $productData['delivery_fee'] ?? 0.00
        ];
        error_log("SQL Parameters: " . print_r($params, true));
        
        $result = $stmt->execute($params);
        error_log("SQL Execution result: " . ($result ? "Success" : "Failed"));
        
        if ($result) {
            $productId = $db->lastInsertId();
            error_log("New product ID: " . $productId);
            
            // Save additional product images if provided
            if (!empty($productData['additional_images']) && is_array($productData['additional_images'])) {
                error_log("Adding " . count($productData['additional_images']) . " additional images");
                
                foreach ($productData['additional_images'] as $index => $imagePath) {
                    $isPrimary = ($index === 0) ? 1 : 0;
                    $imageStmt = $db->prepare("
                        INSERT INTO product_images (product_id, image_path, is_primary) 
                        VALUES (?, ?, ?)
                    ");
                    $imageResult = $imageStmt->execute([$productId, $imagePath, $isPrimary]);
                    error_log("Added image " . ($index + 1) . ": " . $imagePath . " - " . ($imageResult ? "Success" : "Failed"));
                }
            } else {
                error_log("No additional images to add");
            }
            
            return $productId;
        } else {
            error_log("Product insertion failed");
            return false;
        }
    } catch (PDOException $e) {
        error_log("Error adding product: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return false;
    } catch (Exception $e) {
        error_log("Unexpected error adding product: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return false;
    }
}

/**
 * Update product information
 *
 * @param int $productId Product ID
 * @param array $productData Updated product data
 * @param int $userId User ID of the product owner (for validation)
 * @return bool Success or failure
 */
function updateProduct($productId, $productData, $userId) {
    try {
        $db = getDBConnection();
        
        // First check if the product exists and belongs to the user
        $checkStmt = $db->prepare("SELECT id FROM products WHERE id = ? AND user_id = ?");
        $checkStmt->execute([$productId, $userId]);
        if (!$checkStmt->fetch()) {
            return false; // Product doesn't exist or doesn't belong to user
        }
        
        // Build SQL for update
        $sql = "UPDATE products SET ";
        $params = [];
        $allowedFields = [
            'name', 'description', 'price', 'discount_price', 'image', 
            'category_id', 'stock', 'featured', 'status', 'condition',
            'delivery_option', 'delivery_fee'
        ];
        
        foreach ($productData as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $sql .= "$field = ?, ";
                $params[] = $value;
            }
        }
        
        // Update slug if name is changing
        if (isset($productData['name'])) {
            $newSlug = createSlug($productData['name']);
            $sql .= "slug = ?, ";
            $params[] = $newSlug;
        }
        
        // Add updated_at timestamp
        $sql .= "updated_at = NOW() ";
        
        // Add WHERE clause
        $sql .= "WHERE id = ? AND user_id = ?";
        $params[] = $productId;
        $params[] = $userId;
        
        // Execute update
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Error updating product: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete a product
 *
 * @param int $productId Product ID
 * @param int $userId User ID of the product owner (for validation)
 * @return bool Success or failure
 */
function deleteProduct($productId, $userId) {
    try {
        $db = getDBConnection();
        
        // Check if the product exists and belongs to the user
        $checkStmt = $db->prepare("SELECT id FROM products WHERE id = ? AND user_id = ?");
        $checkStmt->execute([$productId, $userId]);
        if (!$checkStmt->fetch()) {
            return false; // Product doesn't exist or doesn't belong to user
        }
        
        // Delete the product
        $stmt = $db->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
        return $stmt->execute([$productId, $userId]);
    } catch (PDOException $e) {
        error_log("Error deleting product: " . $e->getMessage());
        return false;
    }
}

/**
 * Get product details by ID or slug
 *
 * @param int|string $identifier Product ID or slug
 * @param string $type Type of identifier ('id' or 'slug')
 * @return array|false Product data or false if not found
 */
function getProduct($identifier, $type = 'id') {
    try {
        $db = getDBConnection();
        
        // Determine query based on identifier type
        if ($type === 'id') {
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name, u.username as seller_name, u.display_name as seller_display_name
                FROM products p
                JOIN categories c ON p.category_id = c.id
                JOIN users u ON p.user_id = u.id
                WHERE p.id = ?
            ");
        } else {
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name, u.username as seller_name, u.display_name as seller_display_name
                FROM products p
                JOIN categories c ON p.category_id = c.id
                JOIN users u ON p.user_id = u.id
                WHERE p.slug = ?
            ");
        }
        
        $stmt->execute([$identifier]);
        $product = $stmt->fetch();
        
        if ($product) {
            // Get product images
            $imagesStmt = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC");
            $imagesStmt->execute([$product['id']]);
            $product['images'] = $imagesStmt->fetchAll();
            
            // Get product reviews
            $reviewsStmt = $db->prepare("
                SELECT pr.*, u.username, u.display_name
                FROM product_reviews pr
                JOIN users u ON pr.user_id = u.id
                WHERE pr.product_id = ? AND pr.status = 'approved'
                ORDER BY pr.created_at DESC
            ");
            $reviewsStmt->execute([$product['id']]);
            $product['reviews'] = $reviewsStmt->fetchAll();
            
            // Calculate average rating
            $ratingSum = 0;
            $ratingCount = count($product['reviews']);
            foreach ($product['reviews'] as $review) {
                $ratingSum += $review['rating'];
            }
            $product['avg_rating'] = $ratingCount > 0 ? $ratingSum / $ratingCount : 0;
            
            // Get related products (same category)
            $relatedStmt = $db->prepare("
                SELECT id, name, slug, price, image 
                FROM products 
                WHERE category_id = ? AND id != ? AND status = 'active'
                LIMIT 4
            ");
            $relatedStmt->execute([$product['category_id'], $product['id']]);
            $product['related_products'] = $relatedStmt->fetchAll();
        }
        
        return $product;
    } catch (PDOException $e) {
        error_log("Error getting product: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all products with pagination
 *
 * @param int $page Current page number
 * @param int $itemsPerPage Items per page
 * @param array $filters Optional filters (category, price range, etc.)
 * @return array Products and pagination data
 */
function getAllProducts($page = 1, $itemsPerPage = 12, $filters = []) {
    try {
        $db = getDBConnection();
        
        // Build WHERE clause based on filters
        $whereClause = "WHERE p.status = 'active' ";
        $params = [];
        
        if (!empty($filters['category_id'])) {
            $whereClause .= "AND p.category_id = ? ";
            $params[] = $filters['category_id'];
        }
        
        if (!empty($filters['search'])) {
            $whereClause .= "AND (p.name LIKE ? OR p.description LIKE ?) ";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($filters['min_price'])) {
            $whereClause .= "AND p.price >= ? ";
            $params[] = $filters['min_price'];
        }
        
        if (!empty($filters['max_price'])) {
            $whereClause .= "AND p.price <= ? ";
            $params[] = $filters['max_price'];
        }
        
        // Count total products matching filters
        $countSql = "SELECT COUNT(*) FROM products p $whereClause";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $totalItems = $countStmt->fetchColumn();
        
        // Calculate pagination values
        $totalPages = ceil($totalItems / $itemsPerPage);
        $page = max(1, min($page, $totalPages)); // Ensure page is between 1 and totalPages
        $offset = ($page - 1) * $itemsPerPage;
        
        // Get products for the current page
        $sql = "
            SELECT p.*, c.name as category_name, u.username as seller_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            JOIN users u ON p.user_id = u.id
            $whereClause
            ORDER BY p.created_at DESC
            LIMIT $itemsPerPage OFFSET $offset
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();
        
        // Return products and pagination data
        return [
            'products' => $products,
            'pagination' => [
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'itemsPerPage' => $itemsPerPage,
                'totalItems' => $totalItems
            ]
        ];
    } catch (PDOException $e) {
        error_log("Error getting all products: " . $e->getMessage());
        return [
            'products' => [],
            'pagination' => [
                'currentPage' => 1,
                'totalPages' => 0,
                'itemsPerPage' => $itemsPerPage,
                'totalItems' => 0
            ]
        ];
    }
}

/**
 * Create a slug from a string
 *
 * @param string $text Text to convert to slug
 * @return string Slug
 */
function createSlug($text) {
    // Remove any character that isn't alphanumeric, whitespace, dash, or underscore
    $text = preg_replace('~[^\pL\d\s\-_]~u', '', $text);
    
    // Replace whitespace with dash
    $text = preg_replace('~[\s]+~', '-', $text);
    
    // Lowercase and trim
    $text = strtolower(trim($text, '-'));
    
    return $text;
}

/**
 * Upload product image to server
 *
 * @param array $file File data from $_FILES
 * @param string $directory Directory to store the image
 * @return string|false Image path or false on failure
 */
function uploadProductImage($file, $directory = 'img/product/') {
    try {
        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (!in_array($file['type'], $allowedTypes)) {
            return false; // Invalid file type
        }
        
        if ($file['size'] > 5000000) { // 5MB limit
            return false; // File too large
        }
        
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

/**
 * Add product review
 *
 * @param int $productId Product ID
 * @param int $userId User ID
 * @param int $rating Rating (1-5)
 * @param string $review Review text
 * @return bool Success or failure
 */
function addProductReview($productId, $userId, $rating, $review) {
    try {
        $db = getDBConnection();
        
        // Check if user already reviewed this product
        $checkStmt = $db->prepare("SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ?");
        $checkStmt->execute([$productId, $userId]);
        
        if ($checkStmt->fetch()) {
            // Update existing review
            $stmt = $db->prepare("
                UPDATE product_reviews 
                SET rating = ?, review = ?, status = 'pending', updated_at = NOW()
                WHERE product_id = ? AND user_id = ?
            ");
            $result = $stmt->execute([$rating, $review, $productId, $userId]);
        } else {
            // Insert new review
            $stmt = $db->prepare("
                INSERT INTO product_reviews (product_id, user_id, rating, review, status, created_at)
                VALUES (?, ?, ?, ?, 'pending', NOW())
            ");
            $result = $stmt->execute([$productId, $userId, $rating, $review]);
        }
        
        if ($result) {
            // Update product rating
            updateProductRating($productId);
        }
        
        return $result;
    } catch (PDOException $e) {
        error_log("Error adding product review: " . $e->getMessage());
        return false;
    }
}

/**
 * Update product rating based on reviews
 *
 * @param int $productId Product ID
 * @return bool Success or failure
 */
function updateProductRating($productId) {
    try {
        $db = getDBConnection();
        
        // Get average rating
        $ratingStmt = $db->prepare("
            SELECT AVG(rating) as avg_rating, COUNT(*) as count
            FROM product_reviews 
            WHERE product_id = ? AND status = 'approved'
        ");
        $ratingStmt->execute([$productId]);
        $ratingData = $ratingStmt->fetch();
        
        // Update product rating
        $updateStmt = $db->prepare("
            UPDATE products 
            SET rating = ?, rating_count = ?
            WHERE id = ?
        ");
        return $updateStmt->execute([
            $ratingData['avg_rating'] ?: 0, 
            $ratingData['count'], 
            $productId
        ]);
    } catch (PDOException $e) {
        error_log("Error updating product rating: " . $e->getMessage());
        return false;
    }
}

/**
 * Get seller dashboard analytics
 *
 * @param int $userId Seller user ID
 * @param int $daysRange Number of days to include in the analysis (default 30)
 * @return array Analytics data
 */
function getSellerAnalytics($userId, $daysRange = 30) {
    try {
        $db = getDBConnection();
        
        // Current date and date X days ago for comparison
        $currentDate = date('Y-m-d');
        $pastDate = date('Y-m-d', strtotime("-$daysRange days"));
        $olderPastDate = date('Y-m-d', strtotime("-" . ($daysRange * 2) . " days"));
        
        // Get total sales (quantity) for current period
        $salesStmt = $db->prepare("
            SELECT SUM(oi.quantity) as total_quantity
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            JOIN orders o ON oi.order_id = o.id
            WHERE p.user_id = ? 
            AND o.created_at BETWEEN ? AND ?
        ");
        $salesStmt->execute([$userId, $pastDate, $currentDate]);
        $currentSales = $salesStmt->fetch()['total_quantity'] ?: 0;
        
        // Get total sales for previous period (for comparison)
        $salesStmt->execute([$userId, $olderPastDate, $pastDate]);
        $previousSales = $salesStmt->fetch()['total_quantity'] ?: 0;
        
        // Calculate sales change percentage
        $salesChange = $previousSales > 0 ? (($currentSales - $previousSales) / $previousSales) * 100 : 0;
        
        // Get total revenue for current period
        $revenueStmt = $db->prepare("
            SELECT SUM(oi.price * oi.quantity) as total_revenue
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            JOIN orders o ON oi.order_id = o.id
            WHERE p.user_id = ? 
            AND o.created_at BETWEEN ? AND ?
        ");
        $revenueStmt->execute([$userId, $pastDate, $currentDate]);
        $currentRevenue = $revenueStmt->fetch()['total_revenue'] ?: 0;
        
        // Get total revenue for previous period
        $revenueStmt->execute([$userId, $olderPastDate, $pastDate]);
        $previousRevenue = $revenueStmt->fetch()['total_revenue'] ?: 0;
        
        // Calculate revenue change percentage
        $revenueChange = $previousRevenue > 0 ? (($currentRevenue - $previousRevenue) / $previousRevenue) * 100 : 0;
        
        // Get order count for current period
        $ordersStmt = $db->prepare("
            SELECT COUNT(DISTINCT o.id) as order_count
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products p ON oi.product_id = p.id
            WHERE p.user_id = ? 
            AND o.created_at BETWEEN ? AND ?
        ");
        $ordersStmt->execute([$userId, $pastDate, $currentDate]);
        $currentOrders = $ordersStmt->fetch()['order_count'] ?: 0;
        
        // Get order count for previous period
        $ordersStmt->execute([$userId, $olderPastDate, $pastDate]);
        $previousOrders = $ordersStmt->fetch()['order_count'] ?: 0;
        
        // Calculate orders change percentage
        $ordersChange = $previousOrders > 0 ? (($currentOrders - $previousOrders) / $previousOrders) * 100 : 0;
        
        // Get unique customer count for current period
        $customersStmt = $db->prepare("
            SELECT COUNT(DISTINCT o.user_id) as customer_count
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products p ON oi.product_id = p.id
            WHERE p.user_id = ? 
            AND o.created_at BETWEEN ? AND ?
        ");
        $customersStmt->execute([$userId, $pastDate, $currentDate]);
        $currentCustomers = $customersStmt->fetch()['customer_count'] ?: 0;
        
        // Get unique customer count for previous period
        $customersStmt->execute([$userId, $olderPastDate, $pastDate]);
        $previousCustomers = $customersStmt->fetch()['customer_count'] ?: 0;
        
        // Calculate customers change percentage
        $customersChange = $previousCustomers > 0 ? (($currentCustomers - $previousCustomers) / $previousCustomers) * 100 : 0;
        
        // Get monthly sales data for chart (last 12 months)
        $monthlySalesStmt = $db->prepare("
            SELECT 
                DATE_FORMAT(o.created_at, '%Y-%m') as month,
                SUM(oi.price * oi.quantity) as revenue
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            JOIN orders o ON oi.order_id = o.id
            WHERE p.user_id = ? 
            AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
            ORDER BY month ASC
        ");
        $monthlySalesStmt->execute([$userId]);
        $monthlySales = $monthlySalesStmt->fetchAll();
        
        // Format the data for return
        return [
            'total_sales' => [
                'value' => $currentSales,
                'change' => round($salesChange, 1),
                'trend' => $salesChange >= 0 ? 'up' : 'down'
            ],
            'revenue' => [
                'value' => $currentRevenue,
                'change' => round($revenueChange, 1),
                'trend' => $revenueChange >= 0 ? 'up' : 'down'
            ],
            'orders' => [
                'value' => $currentOrders,
                'change' => round($ordersChange, 1),
                'trend' => $ordersChange >= 0 ? 'up' : 'down'
            ],
            'customers' => [
                'value' => $currentCustomers,
                'change' => round($customersChange, 1),
                'trend' => $customersChange >= 0 ? 'up' : 'down'
            ],
            'monthly_sales' => $monthlySales
        ];
    } catch (PDOException $e) {
        error_log("Error getting seller analytics: " . $e->getMessage());
        return [
            'total_sales' => ['value' => 0, 'change' => 0, 'trend' => 'up'],
            'revenue' => ['value' => 0, 'change' => 0, 'trend' => 'up'],
            'orders' => ['value' => 0, 'change' => 0, 'trend' => 'up'],
            'customers' => ['value' => 0, 'change' => 0, 'trend' => 'up'],
            'monthly_sales' => []
        ];
    }
}

/**
 * Get seller verification data
 *
 * @param int $userId User ID
 * @return array|false Verification data or false if not found
 */
function getSellerVerification($userId) {
    try {
        $db = getDBConnection();
        $sql = "SELECT 
            sv.*,
            u.display_name,
            u.phone,
            u.email,
            u.is_verified
        FROM seller_verification sv
        JOIN users u ON sv.user_id = u.id
        WHERE sv.user_id = :user_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Decode JSON fields
            $result['digital_payments'] = json_decode($result['digital_payments'], true);
        }
        
        return $result;
    } catch (PDOException $e) {
        error_log("Error getting seller verification: " . $e->getMessage());
        return false;
    }
}

/**
 * Update user verification status
 *
 * @param int $userId User ID
 * @param array $verificationData Verification data
 * @return bool Success or failure
 */
function updateUserVerification($userId, $verificationData) {
    try {
        $db = getDBConnection();
        $db->beginTransaction();

        // Update user verification status
        $sql = "UPDATE users SET is_verified = 0 WHERE id = :user_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        // Insert or update verification data
        $sql = "INSERT INTO seller_verification (
            user_id, is_dormitory, dormitory_type, room_number, place_name, full_address,
            bank_account_name, bank_account_number, bank_name, digital_payments,
            qris_qr_path, dana_qr_path, ovo_qr_path, gopay_qr_path,
            status, created_at
        ) VALUES (
            :user_id, :is_dormitory, :dormitory_type, :room_number, :place_name, :full_address,
            :bank_account_name, :bank_account_number, :bank_name, :digital_payments,
            :qris_qr_path, :dana_qr_path, :ovo_qr_path, :gopay_qr_path,
            'pending', NOW()
        ) ON DUPLICATE KEY UPDATE
            is_dormitory = VALUES(is_dormitory),
            dormitory_type = VALUES(dormitory_type),
            room_number = VALUES(room_number),
            place_name = VALUES(place_name),
            full_address = VALUES(full_address),
            bank_account_name = VALUES(bank_account_name),
            bank_account_number = VALUES(bank_account_number),
            bank_name = VALUES(bank_name),
            digital_payments = VALUES(digital_payments),
            qris_qr_path = VALUES(qris_qr_path),
            dana_qr_path = VALUES(dana_qr_path),
            ovo_qr_path = VALUES(ovo_qr_path),
            gopay_qr_path = VALUES(gopay_qr_path),
            status = 'pending',
            updated_at = NOW()";

        $stmt = $db->prepare($sql);
        
        // Debug logging
        error_log("Verification Data: " . print_r($verificationData, true));
        
        // Bind parameters
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':is_dormitory', $verificationData['is_dormitory'], PDO::PARAM_INT);
        $stmt->bindParam(':dormitory_type', $verificationData['dormitory_type']);
        $stmt->bindParam(':room_number', $verificationData['room_number']);
        $stmt->bindParam(':place_name', $verificationData['place_name']);
        $stmt->bindParam(':full_address', $verificationData['full_address']);
        $stmt->bindParam(':bank_account_name', $verificationData['bank_account_name']);
        $stmt->bindParam(':bank_account_number', $verificationData['bank_account_number']);
        $stmt->bindParam(':bank_name', $verificationData['bank_name']);
        
        // Handle digital payments JSON
        $digitalPayments = isset($verificationData['digital_payments']) ? 
            json_encode($verificationData['digital_payments']) : null;
        $stmt->bindParam(':digital_payments', $digitalPayments);
        
        // Handle QR code paths
        $stmt->bindParam(':qris_qr_path', $verificationData['qris_qr_path']);
        $stmt->bindParam(':dana_qr_path', $verificationData['dana_qr_path']);
        $stmt->bindParam(':ovo_qr_path', $verificationData['ovo_qr_path']);
        $stmt->bindParam(':gopay_qr_path', $verificationData['gopay_qr_path']);

        $result = $stmt->execute();
        
        if (!$result) {
            error_log("SQL Error: " . print_r($stmt->errorInfo(), true));
            $db->rollBack();
            return false;
        }
        
        $db->commit();
        error_log("Successfully updated verification data for user ID: " . $userId);
        return true;
    } catch (PDOException $e) {
        error_log("Error updating user verification: " . $e->getMessage());
        if (isset($db)) {
            $db->rollBack();
        }
        return false;
    }
}

/**
 * Update QR code path for a specific payment method
 *
 * @param int $userId User ID
 * @param string $paymentType Payment type (qris, dana, ovo, gopay)
 * @param string $qrPath QR code file path
 * @return bool Success or failure
 */
function updatePaymentQRCode($userId, $paymentType, $qrPath) {
    try {
        $db = getDBConnection();
        $column = $paymentType . '_qr_path';
        
        $sql = "UPDATE seller_verification 
                SET $column = :qr_path 
                WHERE user_id = :user_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':qr_path', $qrPath);
        $stmt->bindParam(':user_id', $userId);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updating payment QR code: " . $e->getMessage());
        return false;
    }
}

/**
 * Approve seller verification
 *
 * @param int $userId User ID
 * @param int $adminId Admin ID who approved
 * @return bool Success or failure
 */
function approveSellerVerification($userId, $adminId) {
    try {
        $db = getDBConnection();
        
        // Start transaction
        $db->beginTransaction();
        
        // Update user verification status
        $sql = "UPDATE users SET 
                is_verified = 1,
                verification_status = 'approved',
                verification_date = NOW(),
                updated_at = NOW()
                WHERE id = :user_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        // Update verification record
        $sql = "UPDATE seller_verification SET 
                verified_at = NOW(),
                verified_by = :admin_id,
                rejection_reason = NULL
                WHERE user_id = :user_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':admin_id', $adminId);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        // Commit transaction
        $db->commit();
        
        return true;
    } catch (PDOException $e) {
        if (isset($db)) {
            $db->rollBack();
        }
        error_log("Error approving seller verification: " . $e->getMessage());
        return false;
    }
}

/**
 * Reject seller verification
 *
 * @param int $userId User ID
 * @param int $adminId Admin ID who rejected
 * @param string $reason Rejection reason
 * @return bool Success or failure
 */
function rejectSellerVerification($userId, $adminId, $reason) {
    try {
        $db = getDBConnection();
        
        // Start transaction
        $db->beginTransaction();
        
        // Update user verification status
        $sql = "UPDATE users SET 
                is_verified = 0,
                verification_status = 'rejected',
                verification_date = NOW(),
                updated_at = NOW()
                WHERE id = :user_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        // Update verification record
        $sql = "UPDATE seller_verification SET 
                verified_at = NOW(),
                verified_by = :admin_id,
                rejection_reason = :reason
                WHERE user_id = :user_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':admin_id', $adminId);
        $stmt->bindParam(':reason', $reason);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        // Commit transaction
        $db->commit();
        
        return true;
    } catch (PDOException $e) {
        if (isset($db)) {
            $db->rollBack();
        }
        error_log("Error rejecting seller verification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user profile data
 *
 * @param int $userId User ID
 * @return array|false User profile data or false if not found
 */
function getUserProfile($userId) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("
            SELECT 
                u.id,
                u.username,
                u.email,
                u.display_name,
                u.phone,
                u.address,
                u.profile_status,
                u.is_verified,
                u.verification_status,
                u.verification_reason,
                u.verification_date,
                u.created_at,
                u.updated_at
            FROM users u
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting user profile: " . $e->getMessage());
        return false;
    }
}

function updateUserProfile($userId, $profileData) {
    try {
        $db = getDBConnection();
        
        // Build SQL for update
        $sql = "UPDATE users SET ";
        $params = [];
        $allowedFields = [
            'full_name', 'phone', 'email', 'is_dormitory', 
            'dormitory_type', 'room_number', 'place_name', 
            'full_address'
        ];
        
        $updates = [];
        foreach ($profileData as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $updates[] = "$field = ?";
                $params[] = $value;
            }
        }
        
        // Add updated_at timestamp
        $updates[] = "updated_at = NOW()";
        
        // Combine all updates
        $sql .= implode(", ", $updates);
        
        // Add WHERE clause
        $sql .= " WHERE id = ?";
        $params[] = $userId;
        
        // Debug logging
        error_log("SQL Query: " . $sql);
        error_log("Parameters: " . print_r($params, true));
        
        // Execute update
        $stmt = $db->prepare($sql);
        $result = $stmt->execute($params);
        
        if (!$result) {
            $errorInfo = $stmt->errorInfo();
            error_log("SQL Error: " . print_r($errorInfo, true));
            error_log("Profile Data: " . print_r($profileData, true));
            return false;
        }
        
        // Check if any rows were affected
        $rowCount = $stmt->rowCount();
        error_log("Rows affected: " . $rowCount);
        
        return $rowCount > 0;
    } catch (PDOException $e) {
        error_log("Error updating user profile: " . $e->getMessage());
        error_log("Profile Data: " . print_r($profileData, true));
        return false;
    }
}

function createSellerVerificationTable() {
    try {
        $db = getDBConnection();
        
        $sql = "CREATE TABLE IF NOT EXISTS seller_verification (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            is_dormitory TINYINT(1) NOT NULL DEFAULT 0,
            dormitory_type VARCHAR(50) DEFAULT NULL,
            room_number VARCHAR(50) DEFAULT NULL,
            place_name VARCHAR(255) DEFAULT NULL,
            full_address TEXT NOT NULL,
            bank_account_name VARCHAR(255) NOT NULL,
            bank_account_number VARCHAR(50) NOT NULL,
            bank_name VARCHAR(100) NOT NULL,
            digital_payments JSON DEFAULT NULL,
            qris_qr_path VARCHAR(255) DEFAULT NULL,
            dana_qr_path VARCHAR(255) DEFAULT NULL,
            ovo_qr_path VARCHAR(255) DEFAULT NULL,
            gopay_qr_path VARCHAR(255) DEFAULT NULL,
            status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            rejection_reason TEXT DEFAULT NULL,
            verified_by INT DEFAULT NULL,
            verified_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user (user_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $db->exec($sql);
        error_log("Successfully created/verified seller_verification table");
        return true;
    } catch (PDOException $e) {
        error_log("Error creating seller_verification table: " . $e->getMessage());
        return false;
    }
} 