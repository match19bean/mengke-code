(function ($) {
    "use strict";

    // Dropdown on mouse hover
    $(document).ready(function () {
        function toggleNavbarMethod() {
            if ($(window).width() > 992) {
                $('.navbar .dropdown').on('mouseover', function () {
                    $('.dropdown-toggle', this).trigger('click');
                }).on('mouseout', function () {
                    $('.dropdown-toggle', this).trigger('click').blur();
                });
            } else {
                $('.navbar .dropdown').off('mouseover').off('mouseout');
            }
        }

        toggleNavbarMethod();
        $(window).resize(toggleNavbarMethod);
    });

    // Back to top button
    $(window).scroll(function () {
        if ($(this).scrollTop() > 100) {
            $('.back-to-top').fadeIn('slow');
        } else {
            $('.back-to-top').fadeOut('slow');
        }
    });
    $('.back-to-top').click(function () {
        window.scrollTo(0, 0);
        return false;
    });

    // Team carousel
    $(".team-carousel, .related-carousel").owlCarousel({
        autoplay: true,
        smartSpeed: 5000,
        margin: 45,
        dots: false,
        loop: false,
        nav: true,
        lazyLoad: false,
        navText: [
            '<i class="bi bi-arrow-left"></i>',
            '<i class="bi bi-arrow-right"></i>'
        ],
        responsive: {
            0: {
                items: 1
            },
            992: {
                items: 2
            }
        }
    });

    $(".banner-carousel").owlCarousel({
        autoplay: true,
        smartSpeed: 5000,
        items: 1,
        dots: true,
        loop: false,
        lazyLoad: false,
    });

})(jQuery);


$("img.lazy").lazyload({
    effect: "fadeIn"
});

// $(document).ready(function() {
//
//     // -----------
//     // Debugger that shows view port width. Helps when making responsive designs.
//     // -----------
//
//     function showViewPortWidth(display) {
//         if (display) {
//             var width = jQuery(window).width();
//             jQuery('body').prepend('<div id="viewportsize" style="z-index:9999;position:fixed;top:40px;left:5px;color:#fff;background:#000;padding:10px">Width: ' + width + '</div>');
//             jQuery(window).resize(function () {
//                 width = jQuery(window).width();
//                 jQuery('#viewportsize').html('Width: ' + width);
//             });
//         }
//     }
//
//     showViewPortWidth(true);
//
// });