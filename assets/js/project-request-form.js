jQuery(document).ready(function($){
    // Initialize each form on the page
    $('.project-request-form').each(function(){
        const $form = $(this);
        const $fields = $form.find('.prp-form-fields');
        const $initialLoader = $form.find('.prp-loader');
        const $submitSpinner = $form.find('.prp-submit-spinner');
        const $msgBox = $form.find('.prp-message-container');
        const $submitBtn = $form.find('button[type="submit"]');

        // Show initial loader for 1 second, then reveal fields
        $fields.hide();
        $initialLoader.show();
        setTimeout(function(){
            $initialLoader.fadeOut(200, function(){ $fields.fadeIn(250); });
        }, 1000);

        // Submit handler
        $form.on('submit', function(e){
            e.preventDefault();

            $msgBox.empty();

            // Build FormData
            var formData = new FormData(this);
            if ( ! formData.has('action') ) {
                formData.append('action', 'prp_submit');
            }

            // UI: disable submit and add submitting class
            $submitBtn.prop('disabled', true);
            $form.addClass('submitting');

            // Hide fields and show the 2s submit spinner
            $fields.hide();
            $submitSpinner.show();

            // 2-second spinner promise
            var spinnerPromise = new Promise(function(resolve){
                setTimeout(resolve, 2000);
            });

            // AJAX promise
            var ajaxPromise = new Promise(function(resolve){
                $.ajax({
                    url: prpForm.ajax_url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response){
                        // normalize response
                        resolve({ success: !!(response && response.success), data: response && response.data ? response.data : {} });
                    },
                    error: function(){
                        resolve({ success: false, data: { message: 'Server error. Try again later.' } });
                    }
                });
            });

            // Wait for both spinner and ajax to complete
            Promise.all([ spinnerPromise, ajaxPromise ]).then(function(results){
                var ajaxResult = results[1]; // second resolved value
                $submitSpinner.hide();
                $form.removeClass('submitting');

                if ( ajaxResult && ajaxResult.success ) {
                    var successMessage = ajaxResult.data.message || 'Your project request has been submitted successfully!';
                    $msgBox.html('<div class="prp-message prp-success">' + successMessage + '</div>');
                    // Keep fields hidden (as requested), keep popup open so user can close manually
                } else {
                    var err = (ajaxResult && ajaxResult.data && ajaxResult.data.message) ? ajaxResult.data.message : 'There was an error. Please try again.';
                    $msgBox.html('<div class="prp-message prp-error">' + err + '</div>');
                    // Show fields again for correction
                    $fields.slideDown(200);
                    $submitBtn.prop('disabled', false);
                }
            });
        });
    });
});
