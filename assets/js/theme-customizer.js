/**
 * Theme Customizer live preview (minified).
 *
 * @package Fold
 */
(function($){wp.customize('blogname',function(value){value.bind(function(newVal){$('.site-title a').html(newVal)})});wp.customize('blogdescription',function(value){value.bind(function(newVal){$('.site-description').html(newVal)})});wp.customize('header_textcolor',function(value){value.bind(function(newVal){$('#HeaderCarousel .carousel-caption h1').css('color',newVal);$('#HeaderCarousel .carousel-caption h4').css('color',newVal);$('#HeaderCarousel .carousel-caption h4 a').css('color',newVal);$('#HeaderCarousel .carousel-caption h5').css('color',newVal);$('#HeaderCarousel .carousel-caption p').css('color',newVal);$('#top-menu.in-top #menu-main-menu>li>a').css('color',newVal);$('#top-menu.in-top #second-header-bar>li>a').css('color',newVal);$('#top-menu.in-top .navbar-toggler-icon').css('background-color',newVal);$('#top-menu.in-top .navbar-nav > li::after').css('border-color',newVal);$('#top-menu.in-top .navbar-nav > a::after').css('border-color',newVal)})});wp.customize('background_color',function(value){value.bind(function(newVal){$('body').css('background-color',newVal)})})})(jQuery);
