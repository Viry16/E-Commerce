<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Lapak Kita</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui.min.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">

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
      
      /* Making Responsive */
      @media (max-width: 1080px) {
        header {
          padding: 18px 60px;
        }
        .home-text {
          padding: 0 100px;
        }
        .container img {
          padding: 100px;
        }
      }
  
      @media (max-width: 991px) {
        header {
          padding: 18px 4%px;
        }
        section {
          padding: 50px 4%;
        }
        .home-text {
          font-size: 2rem;
        }
      } 
      
    </style>

</head>

<body>
    <?php 
    // Include database connection
    require_once 'includes/database.php';
    
    // Get categories, featured products, latest products, etc.
    $categories = getCategories();
    $featuredProducts = getFeaturedProducts(8);
    $latestProducts = getLatestProducts(6);
    $topRatedProducts = getTopRatedProducts(6);
    
    include 'includes/header.php'; 
    ?>

    <!-- Hero Section Begin -->
    <section class="hero hero-normal">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="hero__item set-bg" data-setbg="img/hero/banner.jpg">
                        <div class="hero__text">
                            <span>SHOP EASILY</span>
                            <h2>Your Needs, <br />Our Priority.</h2>
                            <p>Free Pickup and Delivery Available</p>
                            <a href="#" class="primary-btn">SHOP NOW</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section Begin -->
    <section class="categories">
        <div class="container">
            <div class="row">
                <div class="categories__slider owl-carousel">
                    <?php foreach ($categories as $category): ?>
                    <div class="col-lg-3">
                        <div class="categories__item set-bg" data-setbg="<?php echo htmlspecialchars($category['image']); ?>">
                            <h5><a href="shop-grid.php?category=<?php echo htmlspecialchars($category['slug']); ?>"><?php echo htmlspecialchars($category['name']); ?></a></h5>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <!-- Categories Section End -->
    
    <!-- Featured Section Begin -->
    <section class="featured spad">
        <div class="container">
            <div class="row">
            <div class="col-lg-12">
                <div class="section-title">
                <h2>Featured Product</h2>
                </div>
                <div class="featured__controls">
                <ul>
                    <li class="active" data-filter="*">All</li>
                    <?php foreach ($categories as $category): ?>
                    <li data-filter=".<?php echo strtolower(htmlspecialchars($category['slug'])); ?>"><?php echo htmlspecialchars($category['name']); ?></li>
                    <?php endforeach; ?>
                </ul>
                </div>
            </div>
            </div>
            <div class="row featured__filter">
                <?php if (!empty($featuredProducts)): ?>
                    <?php foreach ($featuredProducts as $product): 
                        // Get category class name (lowercase)
                        $categoryClass = strtolower($product['category_slug'] ?? '');
                    ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mix <?php echo htmlspecialchars($categoryClass); ?>">
                    <div class="featured__item">
                        <div class="featured__item__pic set-bg" data-setbg="<?php echo htmlspecialchars($product['image']); ?>">
                            <ul class="featured__item__pic__hover">
                                <li><a href="#"><i class="fa fa-heart"></i></a></li>
                                <li><a href="#"><i class="fa fa-retweet"></i></a></li>
                                <li><a href="#"><i class="fa fa-shopping-cart"></i></a></li>
                            </ul>
                        </div>
                        <div class="featured__item__text">
                            <h6><a href="shop-details.php?product=<?php echo htmlspecialchars($product['slug']); ?>"><?php echo htmlspecialchars($product['name']); ?></a></h6>
                            <h5><?php echo formatPrice($product['price']); ?></h5>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Fallback to static content if no database data -->
                <div class="col-lg-3 col-md-4 col-sm-6 mix services">
                    <div class="featured__item">
                        <div class="featured__item__pic set-bg" data-setbg="img/featured/website_services.jpg">
                            <ul class="featured__item__pic__hover">
                                <li><a href="#"><i class="fa fa-heart"></i></a></li>
                                <li><a href="#"><i class="fa fa-retweet"></i></a></li>
                                <li><a href="#"><i class="fa fa-shopping-cart"></i></a></li>
                            </ul>
                        </div>
                        <div class="featured__item__text">
                            <h6><a href="#">Website Services</a></h6>
                            <h5>Rp50.000</h5>
                        </div>
                    </div>
                </div>
                <!-- Add more static products here as fallback -->
            <?php endif; ?>
            </div>
        </div>
    </section>
    <!-- Featured Section End -->

    <!-- Latest Product Section Begin -->
    <section class="latest-product spad">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 col-md-6">
                        <div class="latest-product__text">
                            <h4>Latest Products</h4>
                            <div class="latest-product__slider owl-carousel">
                                <?php if (!empty($latestProducts)): 
                                    // Split products into batches of 3 for slider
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
                                else: 
                                    // Fallback static content
                                ?>
                                <div class="latest-prdouct__slider__item">
                                    <a href="#" class="latest-product__item">
                                        <div class="latest-product__item__pic">
                                            <img src="img/product/roti bakar.jpg" alt="">
                                        </div>
                                        <div class="latest-product__item__text">
                                            <h6>Roti bakar😋</h6>
                                            <span>RP 10.000</span>
                                        </div>
                                    </a>
                                    <a href="#" class="latest-product__item">
                                        <div class="latest-product__item__pic">
                                            <img src="img/product/kue balok.jpg" alt="">
                                        </div>
                                        <div class="latest-product__item__text">
                                            <h6>kue balok🤩</h6>
                                            <span>RP 26.000</span>
                                        </div>
                                    </a>
                                    <a href="#" class="latest-product__item">
                                        <div class="latest-product__item__pic">
                                            <img src="img/product/matcha.jpg" alt="">
                                        </div>
                                        <div class="latest-product__item__text">
                                            <h6>Matcha</h6>
                                            <span>RP 13.000</span>
                                        </div>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="latest-product__text">
                            <h4>Top Rated Products</h4>
                            <div class="latest-product__slider owl-carousel">
                                <?php if (!empty($topRatedProducts)): 
                                    // Split products into batches of 3 for slider
                                    $topRatedBatches = array_chunk($topRatedProducts, 3);
                                    foreach ($topRatedBatches as $batch):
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
                                else: 
                                    // Fallback static content
                                ?>
                                <div class="latest-prdouct__slider__item">
                                    <a href="#" class="latest-product__item">
                                        <div class="latest-product__item__pic">
                                            <img src="img/latest-product/pizza.jpg" alt="">
                                        </div>
                                        <div class="latest-product__item__text">
                                            <h6>Pepperoni pizza (small)😎</h6>
                                            <span>RP 43.000</span>
                                        </div>
                                    </a>
                                    <!-- More static items here -->
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="latest-product__text">
                            <h4>Review Products</h4>
                            <div class="latest-product__slider owl-carousel">
                                <?php 
                                // Get products with reviews
                                $reviewProducts = getTopRatedProducts(6);
                                if (!empty($reviewProducts)): 
                                    // Split products into batches of 3 for slider
                                    $reviewBatches = array_chunk($reviewProducts, 3);
                                    foreach ($reviewBatches as $batch):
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
                                else:
                                    // Fallback static content 
                                ?>
                                <div class="latest-prdouct__slider__item">
                                    <a href="#" class="latest-product__item">
                                        <div class="latest-product__item__pic">
                                            <img src="img/latest-product/lp-1.jpg" alt="">
                                        </div>
                                        <div class="latest-product__item__text">
                                            <h6>Crab Pool Security</h6>
                                            <span>$30.00</span>
                                        </div>
                                    </a>
                                    <a href="#" class="latest-product__item">
                                        <div class="latest-product__item__pic">
                                            <img src="img/latest-product/lp-2.jpg" alt="">
                                        </div>
                                        <div class="latest-product__item__text">
                                            <h6>Crab Pool Security</h6>
                                            <span>$30.00</span>
                                        </div>
                                    </a>
                                    <a href="#" class="latest-product__item">
                                        <div class="latest-product__item__pic">
                                            <img src="img/latest-product/lp-3.jpg" alt="">
                                        </div>
                                        <div class="latest-product__item__text">
                                            <h6>Crab Pool Security</h6>
                                            <span>$30.00</span>
                                        </div>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
          </div>
    </section>
    <!-- Latest Product Section End -->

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
</body>

</html>