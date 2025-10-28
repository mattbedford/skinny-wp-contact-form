jQuery(document).ready(function($) {

    $('.skinny-contact-form').on('submit', function(e) {
        e.preventDefault();

        var $form = $(this);
        var $button = $form.find('.skinny-cf-submit');
        var $message = $form.find('.skinny-cf-message');

        // Disable submit button
        $button.prop('disabled', true).text('Invio in corso...');
        $message.hide();

        // Gather form data
        var formData = {
            action: 'skinny_cf_submit',
            nonce: skinnyCF.nonce,
            name: $form.find('[name="name"]').val(),
            email: $form.find('[name="email"]').val(),
            message: $form.find('[name="message"]').val(),
            to: $form.data('to'),
            subject: $form.data('subject')
        };

        // Add reCAPTCHA response if present
        if (typeof grecaptcha !== 'undefined') {
            formData.recaptcha_response = grecaptcha.getResponse();
        }

        // Submit via AJAX
        $.ajax({
            url: skinnyCF.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $message
                        .removeClass('error')
                        .addClass('success')
                        .html(response.data.message)
                        .fadeIn();

                    // Reset form
                    $form[0].reset();

                    // Reset reCAPTCHA if present
                    if (typeof grecaptcha !== 'undefined') {
                        grecaptcha.reset();
                    }
                } else {
                    $message
                        .removeClass('success')
                        .addClass('error')
                        .html(response.data.message)
                        .fadeIn();
                }

                // Re-enable button
                $button.prop('disabled', false).text('Invia Messaggio');
            },
            error: function() {
                $message
                    .removeClass('success')
                    .addClass('error')
                    .html('Si è verificato un errore. Riprova.')
                    .fadeIn();

                $button.prop('disabled', false).text('Invia Messaggio');
            }
        });
    });

});