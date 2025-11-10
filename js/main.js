/*  ---------------------------------------------------
    Template Name: Ogani
    Description:  Ogani eCommerce  HTML Template
    Author: 
    Author URI: https://.com
    Version: 1.0
    Created: 
---------------------------------------------------------  */

"use strict";

(function ($) {
  // Initialize when document is ready
  $(document).ready(function() {
    // Initialize all components
    initPreloader();
    initMixItUp();
    initBackgroundSet();
    initHumbergerMenu();
    initNavigation();
    initCategorySlider();
    initLatestProductSlider();
    initProductDiscountSlider();
    initProductDetailsSlider();
    initPriceRangeSlider();
    initNiceSelect();
    initSingleProduct();
    initQuantityChange();
    initLoginSignup();
  });

  function initPreloader() {
    $(window).on('load', function() {
      if ($("#preloder").length) {
        $("#preloder").delay(100).fadeOut(100, function() {
          $(this).remove();
        });
      }
    });
  }

  function initMixItUp() {
    if ($(".featured__filter").length > 0) {
      var containerEl = document.querySelector(".featured__filter");
      // Check if MixItUp is already initialized
      if (containerEl && !containerEl.classList.contains('mixitup-upgraded')) {
        try {
          var mixer = mixitup(containerEl);
        } catch (e) {
          console.warn('MixItUp initialization error:', e);
        }
      }
    }
  }

  function initBackgroundSet() {
    $(".set-bg").each(function () {
      var bg = $(this).data("setbg");
      $(this).css("background-image", "url(" + bg + ")");
    });
  }

  function initHumbergerMenu() {
    $(".humberger__open").on("click", function () {
      $(".humberger__menu__wrapper").addClass("show__humberger__menu__wrapper");
      $(".humberger__menu__overlay").addClass("active");
      $("body").addClass("over_hid");
    });

    $(".humberger__menu__overlay").on("click", function () {
      $(".humberger__menu__wrapper").removeClass("show__humberger__menu__wrapper");
      $(".humberger__menu__overlay").removeClass("active");
      $("body").removeClass("over_hid");
    });
  }

  function initNavigation() {
    // Mobile menu
    $(".mobile-menu").slicknav({
      prependTo: '#mobile-menu-wrap',
      allowParentLinks: true
    });

    // Dashboard navigation
    $('.dashboard-nav .nav-link').on('click', function(e) {
      e.preventDefault();
      const target = $(this).data('section');
      $('.dashboard-nav .nav-link').removeClass('active');
      $(this).addClass('active');
      $('.dashboard-section').removeClass('active');
      $(`#${target}`).addClass('active');
    });
  }

  function initCategorySlider() {
    if ($(".categories__slider").length) {
      $(".categories__slider").owlCarousel({
        loop: true,
        margin: 0,
        items: 4,
        dots: false,
        nav: true,
        navText: [
          "<span class='fa fa-angle-left'><span/>",
          "<span class='fa fa-angle-right'><span/>",
        ],
        animateOut: "fadeOut",
        animateIn: "fadeIn",
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true,
        responsive: {
          0: { items: 1 },
          480: { items: 2 },
          768: { items: 3 },
          992: { items: 4 }
        }
      });

      $(".hero__categories__all").on("click", function () {
        $(".hero__categories ul").slideToggle(400);
      });
    }
  }

  function initLatestProductSlider() {
    if ($(".latest-product__slider").length) {
      $(".latest-product__slider").owlCarousel({
        loop: true,
        margin: 0,
        items: 1,
        dots: false,
        nav: true,
        navText: [
          "<span class='fa fa-angle-left'><span/>",
          "<span class='fa fa-angle-right'><span/>",
        ],
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true
      });
    }
  }

  function initProductDiscountSlider() {
    if ($(".product__discount__slider").length) {
      $(".product__discount__slider").owlCarousel({
        loop: true,
        margin: 0,
        items: 3,
        dots: true,
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true,
        responsive: {
          320: { items: 1 },
          480: { items: 2 },
          768: { items: 2 },
          992: { items: 3 }
        }
      });
    }
  }

  function initProductDetailsSlider() {
    if ($(".product__details__pic__slider").length) {
      $(".product__details__pic__slider").owlCarousel({
        loop: true,
        margin: 20,
        items: 4,
        dots: true,
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true
      });

      $(".product__details__pic__slider img").on("click", function () {
        var imgurl = $(this).data("imgbigurl");
        var bigImg = $(".product__details__pic__item--large").attr("src");
        if (imgurl != bigImg) {
          $(".product__details__pic__item--large").attr({ src: imgurl });
        }
      });
    }
  }

  function initPriceRangeSlider() {
    var rangeSlider = $(".price-range"),
      minamount = $("#minamount"),
      maxamount = $("#maxamount"),
      minPrice = rangeSlider.data("min"),
      maxPrice = rangeSlider.data("max");

    if (rangeSlider.length) {
      rangeSlider.slider({
        range: true,
        min: minPrice,
        max: maxPrice,
        values: [minPrice, maxPrice],
        slide: function (event, ui) {
          minamount.val("$" + ui.values[0]);
          maxamount.val("$" + ui.values[1]);
        }
      });
      minamount.val("$" + rangeSlider.slider("values", 0));
      maxamount.val("$" + rangeSlider.slider("values", 1));
    }
  }

  function initNiceSelect() {
    if ($("select").length) {
      $("select").niceSelect();
    }
  }

  function initSingleProduct() {
    if ($(".product__details__pic__slider img").length) {
      $(".product__details__pic__slider img").on("click", function () {
        var imgurl = $(this).data("imgbigurl");
        var bigImg = $(".product__details__pic__item--large").attr("src");
        if (imgurl != bigImg) {
          $(".product__details__pic__item--large").attr({ src: imgurl });
        }
      });
    }
  }

  function initQuantityChange() {
    var proQty = $(".pro-qty");
    if (proQty.length) {
      proQty.prepend('<span class="dec qtybtn">-</span>');
      proQty.append('<span class="inc qtybtn">+</span>');
      proQty.on("click", ".qtybtn", function () {
        var $button = $(this);
        var oldValue = $button.parent().find("input").val();
        if ($button.hasClass("inc")) {
          var newVal = parseFloat(oldValue) + 1;
        } else {
          if (oldValue > 0) {
            var newVal = parseFloat(oldValue) - 1;
          } else {
            newVal = 0;
          }
        }
        $button.parent().find("input").val(newVal);
      });
    }
  }

  function initLoginSignup() {
    const loginForm = document.getElementById("loginForm");
    const signupForm = document.getElementById("signupForm");
    const switchToSignup = document.getElementById("switchToSignup");
    const switchToLogin = document.getElementById("switchToLogin");
    const signupEmail = document.getElementById("signupEmail");
  
    if (switchToSignup && loginForm && signupForm) {
      switchToSignup.addEventListener("click", function (e) {
        e.preventDefault();
        loginForm.classList.remove("active");
        signupForm.classList.add("active");
      });
    }
  
    if (switchToLogin && loginForm && signupForm) {
      switchToLogin.addEventListener("click", function (e) {
        e.preventDefault();
        signupForm.classList.remove("active");
        loginForm.classList.add("active");
      });
    }
  
    if (signupEmail) {
      signupEmail.addEventListener("blur", function () {
        const email = this.value;
        if (email && !email.endsWith("@student.president.ac.id") && !email.endsWith("@president.ac.id")) {
          this.setCustomValidity("Email must end with @student.president.ac.id or @president.ac.id");
          this.reportValidity();
        } else {
          this.setCustomValidity("");
        }
      });
    }
  }
})(jQuery);

// Global functions
function goBack() {
  window.location.href = "index.php";
}
