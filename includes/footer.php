    <!-- Footer Section Begin -->
    <footer class="footer spad">
            <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                <div class="footer__about">
                    <div class="footer__about__logo">
                    <a href="./index.php"><img src="img/logo.png" alt="" /></a>
                    </div>
                    <ul>
                    <li>Cikarang Utara, Jawa Barat</li>
                    <li>Phone: +62 888-777-2111</li>
                    <li>Email: lapakkita@gmail.com</li>
                    </ul>
                </div>
                </div>
                <div class="col-lg-4 col-md-6 col-sm-6 offset-lg-1">
                <div class="footer__widget">
                    <h6>Useful Links</h6>
                    <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Secure Shopping</a></li>
                    <li><a href="#">Delivery infomation</a></li>
                    <li><a href="#">Terms & Conditions</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    </ul>
                    <ul>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="#">Testimonials</a></li>
                    <li><a href="#">Settings</a></li>
                    </ul>
                </div>
                </div>
                <div class="col-lg-4 col-md-12">
                <div class="footer__widget">
                    <h6>Join Our Newsletter Now</h6>
                    <p>
                    Get E-mail updates about our latest shop and special offers.
                    </p>
                    <form action="#">
                    <input type="text" placeholder="Enter your mail" />
                    <button type="submit" class="site-btn">Subscribe</button>
                    </form>
                </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                <div class="footer__copyright">
                    <div class="footer__copyright__text">
                    <p>
    
                        Copyright &copy;
                        <script>
                        document.write(new Date().getFullYear());
                        </script>
                        All rights reserved | Project Group 5 Empowerment
                        
                    </p>
                    </div>
                    <div class="footer__copyright__payment">
                    <img src="img/qris.png" alt="" />
                    </div>
                </div>
                </div>
            </div>
            </div>
    </footer>
    <!-- Footer Section End -->
    
    <!-- Js Plugins -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script defer src="js/main.js"></script>

    <!-- Custom dropdown script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const profileDropdown = document.getElementById('profileDropdown');
        const profileDropdownMenu = document.getElementById('profileDropdownMenu');
        
        if (profileDropdown && profileDropdownMenu) {
            // Toggle dropdown on click
            profileDropdown.addEventListener('click', function(e) {
                e.preventDefault();
                profileDropdownMenu.classList.toggle('show');
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!profileDropdown.contains(e.target) && !profileDropdownMenu.contains(e.target)) {
                    profileDropdownMenu.classList.remove('show');
                }
            });
        }
    });
    </script>
  </body>
</html> 