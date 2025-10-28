jQuery(document).ready(function($){
    var $overlay = $('#prp-popup');
    var $content = $overlay.find('.prp-popup-content');

    // Removed hard reload logic to prevent page refresh on popup close

    // Open: trigger with element that has ID #open-prp-form (Elementor button)
    $(document).on('click', '#open-prp-form', function(e){
        e.preventDefault();
        $overlay.fadeIn(180, function(){
            // accessibility: focus first visible focusable control inside popup
            $overlay.attr('aria-hidden', 'false');
            setTimeout(function(){
                $overlay.find('input, textarea, button, a').filter(':visible:first').focus();
            }, 200);
        });
        $('body').addClass('prp-popup-open'); // body class used to lock scroll
    });

    // Close when clicking the close button
    $overlay.on('click', '.prp-popup-close', function(e){
        e.preventDefault();
        $overlay.fadeOut(180, function(){
            $('body').removeClass('prp-popup-open');
            $overlay.attr('aria-hidden', 'true');
            // No hard reload; keep the page state intact
        });
    });

    // Close when clicking outside the content (on overlay background)
    $overlay.on('click', function(e){
        if ( $(e.target).is('.prp-popup-overlay') ) {
            $overlay.fadeOut(180, function(){
                $('body').removeClass('prp-popup-open');
                $overlay.attr('aria-hidden', 'true');
                // No hard reload; keep the page state intact
            });
        }
    });

    // Close on ESC - but only when overlay is visible
    $(document).on('keydown', function(e){
        if ( e.key === 'Escape' || e.key === 'Esc' ) {
            if ( $overlay.is(':visible') ) {
                $overlay.fadeOut(180, function(){
                    $('body').removeClass('prp-popup-open');
                    $overlay.attr('aria-hidden', 'true');
                    // No hard reload; keep the page state intact
                });
            }
        }
    });
});
