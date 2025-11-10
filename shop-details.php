<!DOCTYPE html>
<html lang="zxx">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Lapak Kita</title>

    <!-- Google Font -->
    <link
      href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap"
      rel="stylesheet"
    />

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css" />
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css" />
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css" />
    <link rel="stylesheet" href="css/nice-select.css" type="text/css" />
    <link rel="stylesheet" href="css/jquery-ui.min.css" type="text/css" />
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css" />
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css" />
    <link rel="stylesheet" href="css/style.css" type="text/css" />

    <style>
      .hero__search__phone {
      display: flex;
      align-items: center;  /* Align vertically */
      justify-content: center; /* Align horizontally */
      }

      .footer__copyright__payment img {
            width: 100px;  
            height: auto;  
      }
    </style>
  </head>

  <?php
// Include common functions
require_once 'includes/database.php';

// Check if product slug is provided
$productSlug = isset($_GET['product']) ? $_GET['product'] : null;

if (!$productSlug) {
    // Redirect to home if no product slug provided
    header('Location: index.php');
    exit;
}

// Get product details
$product = getProduct($productSlug, 'slug');

if (!$product) {
    // Product not found, redirect to home
    header('Location: index.php');
    exit;
}

// Load other data
$categories = getCategories();
$userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;
$userProducts = $userId ? getUserProducts($userId) : [];
$userOrders = $userId ? getUserOrders($userId, 5) : [];
$topProducts = getTopSellingProducts($userId);

// Get product images
$productImages = $product['images'] ?? [];
$mainImage = $product['image'];

// Set additional images for the carousel 
$additionalImages = [];
foreach ($productImages as $img) {
    $additionalImages[] = $img['image_path'];
}

// Check if user is logged in (will be used in the dashboard)
$userLoggedIn = isset($_SESSION['user']) && !empty($_SESSION['user']);

// Extract username part from email if displayName is an email
$displayText = '';
if ($userLoggedIn) {
    $displayText = $_SESSION['user']['displayName'] ?? $_SESSION['user']['email'] ?? 'Profile';
    if (filter_var($displayText, FILTER_VALIDATE_EMAIL)) {
        // If displayName is an email, extract username part (before @)
        $displayText = explode('@', $displayText)[0];
    }
}

// Include header
include 'includes/header.php';
?>
  <body>
    
    <!-- Breadcrumb Section Begin -->
    <section class="breadcrumb-section set-bg" data-setbg="img/breadcrumb.jpg">
      <div class="container">
        <div class="row">
          <div class="col-lg-12 text-center">
            <div class="breadcrumb__text">
              <h2><?php echo htmlspecialchars($product['name']); ?></h2>
              <div class="breadcrumb__option">
                <a href="./index.php">Home</a>
                <a href="shop-grid.php?category=<?php echo htmlspecialchars($product['category_id']); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a>
                <span><?php echo htmlspecialchars($product['name']); ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Product Details Section Begin -->
    <section class="product-details spad">
      <div class="container">
        <div class="row">
          <div class="col-lg-6 col-md-6">
            <div class="product__details__pic">
              <div class="product__details__pic__item">
                <img
                  class="product__details__pic__item--large"
                  src="<?php echo htmlspecialchars($mainImage); ?>"
                  alt="<?php echo htmlspecialchars($product['name']); ?>"
                />
              </div>
              <?php if (!empty($additionalImages)): ?>
              <div class="product__details__pic__slider owl-carousel">
                <?php foreach ($additionalImages as $image): ?>
                <img
                  data-imgbigurl="<?php echo htmlspecialchars($image); ?>"
                  src="<?php echo htmlspecialchars($image); ?>"
                  alt="<?php echo htmlspecialchars($product['name']); ?>"
                />
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-lg-6 col-md-6">
            <div class="product__details__text">
              <h3><?php echo htmlspecialchars($product['name']); ?></h3>
              <div class="product__details__rating">
                <?php
                // Display rating stars
                $rating = $product['rating'] ?? 0;
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $rating) {
                        echo '<i class="fa fa-star"></i>';
                    } elseif ($i - 0.5 <= $rating) {
                        echo '<i class="fa fa-star-half-o"></i>';
                    } else {
                        echo '<i class="fa fa-star-o"></i>';
                    }
                }
                ?>
                <span>(<?php echo $product['rating_count'] ?? 0; ?> reviews)</span>
              </div>
              <div class="product__details__price"><?php echo formatPrice($product['price']); ?></div>
              <p>
                <?php echo htmlspecialchars($product['description']); ?>
              </p>
              <div class="product__details__quantity">
                <div class="quantity">
                  <div class="pro-qty">
                    <input type="text" value="1" id="product-quantity" />
                  </div>
                </div>
              </div>
              <a href="#" class="primary-btn" onclick="addToCart(<?php echo $product['id']; ?>)">ADD TO CART</a>
              <a href="#" class="heart-icon" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                <span class="icon_heart_alt"></span>
              </a>
              <ul>
                <li><b>Availability</b> <span><?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?></span></li>
                <li>
                  <b>Shipping</b>
                  <span>01 day shipping. <samp>Free pickup today</samp></span>
                </li>
                <li><b>Weight</b> <span>0.5 kg</span></li>
                <li><b>Seller</b> <span><?php echo htmlspecialchars($product['seller_display_name'] ?? $product['seller_name']); ?></span></li>
              </ul>
            </div>
          </div>
          <div class="col-lg-12">
            <div class="product__details__tab">
              <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item">
                  <a
                    class="nav-link active"
                    data-toggle="tab"
                    href="#tabs-1"
                    role="tab"
                    aria-selected="true"
                    >Description</a
                  >
                </li>
                <li class="nav-item">
                  <a
                    class="nav-link"
                    data-toggle="tab"
                    href="#tabs-2"
                    role="tab"
                    aria-selected="false"
                    >Information</a
                  >
                </li>
                <li class="nav-item">
                  <a
                    class="nav-link"
                    data-toggle="tab"
                    href="#tabs-3"
                    role="tab"
                    aria-selected="false"
                    >Reviews <span>(<?php echo count($product['reviews'] ?? []); ?>)</span></a
                  >
                </li>
              </ul>
              <div class="tab-content">
                <div class="tab-pane active" id="tabs-1" role="tabpanel">
                  <div class="product__details__tab__desc">
                    <h6>Product Description</h6>
                    <p>
                      <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </p>
                  </div>
                </div>
                <div class="tab-pane" id="tabs-2" role="tabpanel">
                  <div class="product__details__tab__desc">
                    <h6>Product Information</h6>
                    <p>
                      <strong>Condition:</strong> <?php echo ucfirst($product['condition'] ?? 'New'); ?><br>
                      <strong>Category:</strong> <?php echo htmlspecialchars($product['category_name']); ?><br>
                      <strong>Stock:</strong> <?php echo $product['stock']; ?> items<br>
                      <strong>Delivery Option:</strong> <?php echo ucfirst($product['delivery_option'] ?? 'Both'); ?><br>
                      <?php if (!empty($product['delivery_fee']) && $product['delivery_fee'] > 0): ?>
                      <strong>Delivery Fee:</strong> <?php echo formatPrice($product['delivery_fee']); ?><br>
                      <?php endif; ?>
                      <strong>Added:</strong> <?php echo date('d M Y', strtotime($product['created_at'])); ?>
                    </p>
                  </div>
                </div>
                <div class="tab-pane" id="tabs-3" role="tabpanel">
                  <div class="product__details__tab__desc">
                    <h6>Product Reviews</h6>
                    <?php if (!empty($product['reviews'])): ?>
                      <?php foreach ($product['reviews'] as $review): ?>
                      <div class="review-item mb-4">
                        <div class="review-header d-flex justify-content-between">
                          <h6><?php echo htmlspecialchars($review['display_name'] ?? $review['username']); ?></h6>
                          <div class="review-rating">
                            <?php 
                            // Display rating stars
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $review['rating']) {
                                    echo '<i class="fa fa-star text-warning"></i>';
                                } else {
                                    echo '<i class="fa fa-star-o text-muted"></i>';
                                }
                            }
                            ?>
                          </div>
                        </div>
                        <p class="review-date text-muted small"><?php echo date('d M Y', strtotime($review['created_at'])); ?></p>
                        <p class="review-text"><?php echo htmlspecialchars($review['review']); ?></p>
                      </div>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <p>No reviews yet. Be the first to review this product!</p>
                    <?php endif; ?>
                    
                    <?php if ($userLoggedIn): ?>
                    <div class="write-review mt-4">
                      <h6>Write a Review</h6>
                      <form action="add-review.php" method="post">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <div class="form-group">
                          <label>Rating</label>
                          <select name="rating" class="form-control" required>
                            <option value="">Select Rating</option>
                            <option value="5">5 Stars - Excellent</option>
                            <option value="4">4 Stars - Very Good</option>
                            <option value="3">3 Stars - Good</option>
                            <option value="2">2 Stars - Fair</option>
                            <option value="1">1 Star - Poor</option>
                          </select>
                        </div>
                        <div class="form-group">
                          <label>Your Review</label>
                          <textarea name="review" class="form-control" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="site-btn">Submit Review</button>
                      </form>
                    </div>
                    <?php else: ?>
                    <p class="mt-4">Please <a href="login.php">login</a> to write a review.</p>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Product Details Section End -->

    <!-- Related Product Section Begin -->
    <section class="related-product">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="section-title related__product__title">
              <h2>Related Products</h2>
            </div>
          </div>
        </div>
        <div class="row">
          <?php if (!empty($product['related_products'])): ?>
            <?php foreach ($product['related_products'] as $relatedProduct): ?>
            <div class="col-lg-3 col-md-4 col-sm-6">
              <div class="product__item">
                <div
                  class="product__item__pic set-bg"
                  data-setbg="<?php echo htmlspecialchars($relatedProduct['image']); ?>"
                >
                  <ul class="product__item__pic__hover">
                    <li>
                      <a href="#" onclick="addToWishlist(<?php echo $relatedProduct['id']; ?>)"><i class="fa fa-heart"></i></a>
                    </li>
                    <li>
                      <a href="#"><i class="fa fa-retweet"></i></a>
                    </li>
                    <li>
                      <a href="#" onclick="addToCart(<?php echo $relatedProduct['id']; ?>)"><i class="fa fa-shopping-cart"></i></a>
                    </li>
                  </ul>
                </div>
                <div class="product__item__text">
                  <h6><a href="shop-details.php?product=<?php echo htmlspecialchars($relatedProduct['slug']); ?>"><?php echo htmlspecialchars($relatedProduct['name']); ?></a></h6>
                  <h5><?php echo formatPrice($relatedProduct['price']); ?></h5>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="col-12">
              <p class="text-center">No related products found</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
    <!-- Related Product Section End -->

    <!-- Footer Section Begin -->
    <?php include 'includes/footer.php'; ?>
    <!-- Footer Section End -->

    <!-- Js Plugins -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    
    <script>
    // Function to add product to cart
    function addToCart(productId) {
      const quantity = document.getElementById('product-quantity').value;
      
      // AJAX call to add to cart
      $.ajax({
        url: 'ajax/add-to-cart.php',
        type: 'POST',
        data: {
          product_id: productId,
          quantity: quantity
        },
        success: function(response) {
          const result = JSON.parse(response);
          if (result.success) {
            alert('Product added to cart successfully!');
            // Optionally update cart count in header
          } else {
            alert(result.message || 'Failed to add product to cart');
          }
        },
        error: function() {
          alert('Error occurred. Please try again.');
        }
      });
      
      return false; // Prevent default link behavior
    }
    
    // Function to add product to wishlist
    function addToWishlist(productId) {
      // AJAX call to add to wishlist
      $.ajax({
        url: 'ajax/add-to-wishlist.php',
        type: 'POST',
        data: {
          product_id: productId
        },
        success: function(response) {
          const result = JSON.parse(response);
          if (result.success) {
            alert('Product added to wishlist successfully!');
          } else {
            alert(result.message || 'Failed to add product to wishlist');
          }
        },
        error: function() {
          alert('Error occurred. Please try again.');
        }
      });
      
      return false; // Prevent default link behavior
    }
    </script>
  </body>
</html>
