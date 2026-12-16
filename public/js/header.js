/**
 * ZeroOneBit — Header JavaScript
 * Scroll effects, back-to-top
 */
(function() {
    'use strict';

    var header, progressBar, backToTop, lastScroll = 0;

    function init() {
        header = document.querySelector('.header-navigation');
        progressBar = document.getElementById('scrollProgressBar');
        backToTop = document.getElementById('backToTop');

        if (header) {
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        }

        if (backToTop) {
            backToTop.addEventListener('click', function() {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

    }

    function onScroll() {
        var st = window.scrollY || window.pageYOffset;

        if (header) {
            header.classList.toggle('is-scrolled', st > 20);
            header.classList.toggle('is-hidden', st > 400 && st > lastScroll);
        }

        if (progressBar) {
            var docH = document.documentElement.scrollHeight - window.innerHeight;
            progressBar.style.width = docH > 0 ? (st / docH * 100) + '%' : '0%';
        }

        if (backToTop) {
            backToTop.hidden = st < 400;
            backToTop.classList.toggle('is-visible', st > 400);
        }

        lastScroll = st;
    }

    // Init
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
