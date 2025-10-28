jQuery(document).ready(function($){
    $('#prp-send-test').on('click', function(e){
        e.preventDefault();
        var email = $('#prp_test_email').val();
        var $btn = $(this);
        var $result = $('#prp-test-result');

        $result.text('');
        if (!email) {
            $result.text('Enter a valid email address to test.');
            return;
        }

        $btn.prop('disabled', true);
        $result.text('Sending…');

        $.post(prpSmtpAjax.ajax_url, {
            action: 'prp_smtp_test',
            test_email: email,
            security: prpSmtpAjax.nonce
        }, function(resp){
            if (resp && resp.success) {
                $result.text('Test email sent — check the inbox (and spam).');
            } else {
                var msg = (resp && resp.data) ? resp.data : 'Test failed. See server logs.';
                $result.text('Error: ' + msg);
            }
            $btn.prop('disabled', false);
        }).fail(function(){
            $result.text('Request failed. Check console for errors.');
            $btn.prop('disabled', false);
        });
    });
});
