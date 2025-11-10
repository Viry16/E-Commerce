<!DOCTYPE html>
<html lang="zxx">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Lapak Kita - Shop</title>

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

    // Get categories
    $categories = getCategories();
    
    // Get filter parameters
    $categorySlug = isset($_GET['category']) ? $_GET['category'] : null;
    $categoryId = null;
    $categoryName = 'All Products';
    
    // Search term
    $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Price range
    $minPrice = isset($_GET['min_price']) ? (int)$_GET['min_price'] : null;
    $maxPrice = isset($_GET['max_price']) ? (int)$_GET['max_price'] : null;
    
    // Pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $itemsPerPage = 12;
    
    // Find category ID if slug is provided
    if ($categorySlug) {
        foreach ($categories as $category) {
            if ($category['slug'] === $categorySlug) {
                $categoryId = $category['id'];
                $categoryName = $category['name'];
                break;
            }
        }
    }
    
    // Build filters array
    $filters = [];
    if ($categoryId) {
        $filters['category_id'] = $categoryId;
    }
    if (!empty($searchTerm)) {
        $filters['search'] = $searchTerm;
    }
    if ($minPrice) {
        $filters['min_price'] = $minPrice;
    }
    if ($maxPrice) {
        $filters['max_price'] = $maxPrice;
    }
    
    // Get products based on filters
    $productsData = getAllProducts($page, $itemsPerPage, $filters);
    $products = $productsData['products'];
    $pagination = $productsData['pagination'];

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
              <h2><?php echo htmlspecialchars($categoryName); ?></h2>
              <div class="breadcrumb__option">
                <a href="./index.php">Home</a>
                <span><?php echo htmlspecialchars($categoryName); ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Product Section Begin -->
    <section class="product spad">
      <div class="container">
        <div class="row">
          <div class="col-lg-3 col-md-5">
            <div class="sidebar">
              <div class="sidebar__item">
                <h4>Categories</h4>
                <ul>
                  <li><a href="shop-grid.php">All Categories</a></li>
                  <?php foreach ($categories as $category): ?>
                  <li><a href="shop-grid.php?category=<?php echo htmlspecialchars($category['slug']); ?>"
                    <?php echo $categoryId == $category['id'] ? 'class="active"' : ''; ?>>
                    <?php echo htmlspecialchars($category['name']); ?>
                  </a></li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <div class="sidebar__item">
                <h4>Price</h4>
                <div class="price-range-wrap">
                  <div
                    class="price-range ui-slider ui-corner-all ui-slider-horizontal ui-widget ui-widget-content"
                    data-min="0"
                    data-max="1000000"
                  >
                    <div
                      class="ui-slider-range ui-corner-all ui-widget-header"
                    ></div>
                    <span
                      tabindex="0"
                      class="ui-slider-handle ui-corner-all ui-state-default"
                    ></span>
                    <span
                      tabindex="0"
                      class="ui-slider-handle ui-corner-all ui-state-default"
                    ></span>
                  </div>
                  <div class="range-slider">
                    <div class="price-input">
                      <form id="price-filter-form" action="shop-grid.php" method="get">
                        <?php if($categorySlug): ?>
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($categorySlug); ?>">
                        <?php endif; ?>
                        <?php if($searchTerm): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchTerm); ?>">
                        <?php endif; ?>
                        <input type="text" id="minamount" name="min_price" value="<?php echo $minPrice ? formatPrice($minPrice, false) : 'Rp0'; ?>">
                        <input type="text" id="maxamount" name="max_price" value="<?php echo $maxPrice ? formatPrice($maxPrice, false) : 'Rp1.000.000'; ?>">
                        <button type="submit" class="btn btn-sm btn-primary mt-2">Filter</button>
                      </form>
                    </div>
                  </div>
                </div>
              </div>
              
              
              <div class="sidebar__item">
                <div class="latest-product__text">
                  <h4>Latest Products</h4>
                  <div class="latest-product__slider owl-carousel">
                    <?php 
                    $latestProducts = getLatestProducts(6);
                    if (!empty($latestProducts)):
                        $latestBatches = array_chunk($latestProducts, 3);
                        foreach ($latestBatches as $batch):
                    ?>
                    <div class="latest-prdouct__slider__item">
                      <?php foreach ($batch as $product): ?>
                      <a href="shop-details.php?product=<?php echo htmlspecialchars($product['slug']); ?>" class="latest-product__item">
                        <div class="latest-product__item__pic">
                          <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        </div>
                        <div class="latest-product__item__text">
                          <h6><?php echo htmlspecialchars($product['name']); ?></h6>
                          <span><?php echo formatPrice($product['price']); ?></span>
                        </div>
                      </a>
                      <?php endforeach; ?>
                    </div>
                    <?php 
                        endforeach;
                    endif;
                    ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-9 col-md-7">
            <div class="filter__item">
              <div class="row">
                <div class="col-lg-4 col-md-5">
                  <div class="filter__sort">
                    <span>Sort By</span>
                    <select>
                      <option value="0">Default</option>
                      <option value="1">Price: Low to High</option>
                      <option value="2">Price: High to Low</option>
                      <option value="3">Name: A-Z</option>
                      <option value="4">Name: Z-A</option>
                    </select>
                  </div>
                </div>
                <div class="col-lg-4 col-md-4">
                  <div class="filter__found">
                    <h6><span><?php echo $pagination['totalItems']; ?></span> Products found</h6>
                  </div>
                </div>
                <div class="col-lg-4 col-md-3">
                  <div class="filter__option">
                    <span class="icon_grid-2x2"></span>
                    <span class="icon_ul"></span>
                  </div>
                </div>
              </div>
            </div>
            <div class="row">
              <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): ?>
                <div class="col-lg-4 col-md-6 col-sm-6">
                  <div class="product__item">
                    <div
                      class="product__item__pic set-bg"
                      data-setbg="<?php echo htmlspecialchars($product['image']); ?>"
                    >
                      <ul class="product__item__pic__hover">
                        <li>
                          <a href="#" onclick="addToWishlist(<?php echo $product['id']; ?>); return false;"><i class="fa fa-heart"></i></a>
                        </li>
                        <li>
                          <a href="#"><i class="fa fa-retweet"></i></a>
                        </li>
                        <li>
                          <a href="#" onclick="addToCart(<?php echo $product['id']; ?>); return false;"><i class="fa fa-shopping-cart"></i></a>
                        </li>
                      </ul>
                    </div>
                    <div class="product__item__text">
                      <h6><a href="shop-details.php?product=<?php echo htmlspecialchars($product['slug']); ?>"><?php echo htmlspecialchars($product['name']); ?></a></h6>
                      <h5><?php echo formatPrice($product['price']); ?></h5>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="col-12">
                  <div class="alert alert-info">
                    <p class="mb-0">No products found. Try different search criteria.</p>
                  </div>
                </div>
              <?php endif; ?>
            </div>
            <div class="product__pagination">
              <?php if ($pagination['totalPages'] > 1): ?>
                <?php if ($pagination['currentPage'] > 1): ?>
                  <a href="shop-grid.php?<?php echo http_build_query(array_merge($_GET, ['page' => $pagination['currentPage'] - 1])); ?>"><i class="fa fa-long-arrow-left"></i></a>
                <?php endif; ?>
                
                <?php
                $startPage = max(1, $pagination['currentPage'] - 2);
                $endPage = min($pagination['totalPages'], $pagination['currentPage'] + 2);
                
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                  <a href="shop-grid.php?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" <?php echo $i == $pagination['currentPage'] ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
                <?php endfor; ?>
                
                <?php if ($pagination['currentPage'] < $pagination['totalPages']): ?>
                  <a href="shop-grid.php?<?php echo http_build_query(array_merge($_GET, ['page' => $pagination['currentPage'] + 1])); ?>"><i class="fa fa-long-arrow-right"></i></a>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Product Section End -->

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
      // AJAX call to add to cart
      $.ajax({
        url: 'ajax/add-to-cart.php',
        type: 'POST',
        data: {
          product_id: productId,
          quantity: 1
        },
        success: function(response) {
          const result = JSON.parse(response);
          if (result.success) {
            alert('Product added to cart successfully!');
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
