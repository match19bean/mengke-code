$("img.lazy").lazyload({
    effect: "fadeIn"
});

$(document).ready(function () {
    $('.owl-carousel').owlCarousel({
        items: 1,
        lazyLoad: true,
        loop: true,
        margin: 10,
        responsiveClass:true,
        autoplay:true,
        autoplayTimeout:5000,
        autoplayHoverPause:true,
        autoHeight:true,
        dots:true,
        // responsive:{
        //     0:{
        //         items:1,
        //         nav:true
        //     },
        //     1000:{
        //         items:3,
        //         dot:true,
        //         loop:true
        //     }
        // }
    });
});