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
      .navbar {
        display: flex;
        justify-content: center; /* Centers the navigation horizontally */
        align-items: center; /* Aligns items vertically */
        width: 100%; /* Ensures full-width */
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

  // Load data
  $categories = getCategories();
  $userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;
  $userProducts = $userId ? getUserProducts($userId) : [];
  $userOrders = $userId ? getUserOrders($userId, 5) : [];
  $topProducts = getTopSellingProducts($userId);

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
              <h2>Contact Us</h2>
              <div class="breadcrumb__option">
                <a href="./index.php">Home</a>
                <span>Contact Us</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Contact Section Begin -->
    <section class="contact spad">
      <div class="container">
        <div class="row">
          <div class="col-lg-3 col-md-3 col-sm-6 text-center">
            <div class="contact__widget">
              <span class="icon_phone"></span>
              <h4>Phone</h4>
              <p>+62 888-777-2111</p>
            </div>
          </div>
          <div class="col-lg-3 col-md-3 col-sm-6 text-center">
            <div class="contact__widget">
              <span class="icon_pin_alt"></span>
              <h4>Address</h4>
              <p>
                Cikarang Utara, Kabupaten <br />
                Bekasi, Jawa Barat
              </p>
            </div>
          </div>
          <div class="col-lg-3 col-md-3 col-sm-6 text-center">
            <div class="contact__widget">
              <span class="icon_clock_alt"></span>
              <h4>Open time</h4>
              <p>10:00 am to 21:00 pm</p>
            </div>
          </div>
          <div class="col-lg-3 col-md-3 col-sm-6 text-center">
            <div class="contact__widget">
              <span class="icon_mail_alt"></span>
              <h4>Email</h4>
              <p>lapakkita@gmail.com</p>
            </div>
          </div>
        </div>
      </div>
    </section>
    <!-- Contact Section End -->

    <!-- Map Begin -->
    <div class="map">
      <iframe
        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3965.85558578203!2d107.17075949999999!3d-6.2827078!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6985646ea5a3bf%3A0x4c351314eea2ea98!2sPresident%20University%20Student%20Housing!5e0!3m2!1sen!2sid!4v1740816811324!5m2!1sen!2sid"
        width="600"
        height="450"
        style="border: 0"
        allowfullscreen=""
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
      >
      </iframe>

      <div class="map-inside">
        <i class="icon_pin"></i>
        <div class="inside-widget">
          <h4>
            President University <br />
            Student Housing
          </h4>
          <ul>
            <li>Phone: +62 888-777-2111</li>
            <li>
              Add: Cikarang Utara, <br />
              Kabupaten Bekasi, Jawa Barat
            </li>
          </ul>
        </div>
      </div>
    </div>
    <!-- Map End -->

    <!-- Contact Form Begin -->
    <div class="contact-form spad">
      <div class="container">
        <div class="row">
          <div class="col-lg-12">
            <div class="contact__form__title">
              <h2>Leave Message</h2>
            </div>
          </div>
        </div>
        <form action="#">
          <div class="row">
            <div class="col-lg-6 col-md-6">
              <input type="text" placeholder="Your name" />
            </div>
            <div class="col-lg-6 col-md-6">
              <input type="text" placeholder="Your Email" />
            </div>
            <div class="col-lg-12 text-center">
              <textarea placeholder="Your message"></textarea>
              <button type="submit" class="site-btn">SEND MESSAGE</button>
            </div>
          </div>
        </form>
      </div>
    </div>
    <!-- Contact Form End -->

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
