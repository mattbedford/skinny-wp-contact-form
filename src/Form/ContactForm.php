<?php

namespace SkinnyContactForm\Form;

use SkinnyContactForm\Mail\BrevoMailer;

class ContactForm {

    private const FORMS_OPTION = 'skinny_cf_forms';

    private $mailer;

    public function __construct() {
        $this->mailer = new BrevoMailer();

        add_shortcode( 'skinny_contact_form', [ $this, 'render_form' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        add_action( 'wp_ajax_skinny_cf_submit', [ $this, 'handle_submission' ] );
        add_action( 'wp_ajax_nopriv_skinny_cf_submit', [ $this, 'handle_submission' ] );
    }

    public function enqueue_scripts() {
        $options = get_option( 'skinny_cf_options' );
        $recaptcha_enabled = isset( $options['recaptcha_enabled'] ) && $options['recaptcha_enabled'];

        if ( $recaptcha_enabled && ! empty( $options['recaptcha_site_key'] ) ) {
            wp_enqueue_script(
                'google-recaptcha',
                'https://www.google.com/recaptcha/api.js',
                [],
                null,
                true
            );
        }

        wp_enqueue_script(
            'skinny-cf-script',
            SKINNY_CF_URL . 'assets/contact-form.js',
            [ 'jquery' ],
            SKINNY_CF_VERSION,
            true
        );

        wp_localize_script( 'skinny-cf-script', 'skinnyCF', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'skinny_cf_nonce' )
        ]);

        wp_enqueue_style(
            'skinny-cf-style',
            SKINNY_CF_URL . 'assets/contact-form.css',
            [],
            SKINNY_CF_VERSION
        );
    }

    public function render_form( $atts ) {
        $atts = shortcode_atts([
            'to' => get_option( 'admin_email' ),
            'subject' => 'New Contact Form Submission'
        ], $atts );

        $options = get_option( 'skinny_cf_options' );
        $recaptcha_enabled = isset( $options['recaptcha_enabled'] ) && $options['recaptcha_enabled'];
        $recaptcha_site_key = isset( $options['recaptcha_site_key'] ) ? $options['recaptcha_site_key'] : '';

        ob_start();
        ?>
        <div class="skinny-contact-form-wrapper">
            <form class="skinny-contact-form" data-form="<?php echo esc_attr( $this->register_form( $atts['to'], $atts['subject'] ) ); ?>">

                <div class="skinny-cf-field">
                    <label for="skinny-cf-name">Nome *</label>
                    <input type="text" id="skinny-cf-name" name="name" required />
                </div>

                <div class="skinny-cf-field">
                    <label for="skinny-cf-email">Email *</label>
                    <input type="email" id="skinny-cf-email" name="email" required />
                </div>

                <div class="skinny-cf-field">
                    <label for="skinny-cf-message">Messaggio *</label>
                    <textarea id="skinny-cf-message" name="message" rows="6" required></textarea>
                </div>

                <?php if ( $recaptcha_enabled && $recaptcha_site_key ) : ?>
                    <div class="skinny-cf-field">
                        <div class="g-recaptcha" data-sitekey="<?php echo esc_attr( $recaptcha_site_key ); ?>"></div>
                    </div>
                <?php endif; ?>

                <div class="skinny-cf-field">
                    <button type="submit" class="skinny-cf-submit">Invia Messaggio</button>
                </div>

                <div class="skinny-cf-message" style="display: none;"></div>

            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Remembers who a form sends to, and returns the key the form is known by.
     *
     * The browser only ever sees and sends back the key. It must never choose the
     * recipient itself, or anyone could use the form to send email to anyone.
     */
    private function register_form( string $to, string $subject ): string
    {
        $key   = substr( wp_hash( $to . '|' . $subject ), 0, 20 );
        $forms = (array) get_option( self::FORMS_OPTION, [] );

        if ( ! isset( $forms[ $key ] ) ) {
            $forms[ $key ] = [ 'to' => $to, 'subject' => $subject ];
            update_option( self::FORMS_OPTION, $forms, false );
        }

        return $key;
    }

    public function handle_submission() {
        // Verify nonce
        if ( ! check_ajax_referer( 'skinny_cf_nonce', 'nonce', false ) ) {
            wp_send_json_error( [ 'message' => 'Verifica di sicurezza fallita.' ] );
        }

        // Get form data
        $name = sanitize_text_field( $_POST['name'] ?? '' );
        $email = sanitize_email( $_POST['email'] ?? '' );
        $message = sanitize_textarea_field( $_POST['message'] ?? '' );

        // The recipient comes from the form's own settings, never from the request
        $key = sanitize_key( $_POST['form'] ?? '' );
        $forms = (array) get_option( self::FORMS_OPTION, [] );

        if ( ! isset( $forms[ $key ] ) ) {
            wp_send_json_error( [ 'message' => 'Modulo non valido. Ricarica la pagina e riprova.' ] );
        }

        $to = sanitize_email( $forms[ $key ]['to'] );
        $subject = sanitize_text_field( $forms[ $key ]['subject'] );

        // Validate required fields
        if ( empty( $name ) || empty( $email ) || empty( $message ) ) {
            wp_send_json_error( [ 'message' => 'Si prega di compilare tutti i campi obbligatori.' ] );
        }

        if ( ! is_email( $email ) ) {
            wp_send_json_error( [ 'message' => 'Si prega di inserire un indirizzo email valido.' ] );
        }

        // Verify reCAPTCHA if enabled
        $options = get_option( 'skinny_cf_options' );
        $recaptcha_enabled = isset( $options['recaptcha_enabled'] ) && $options['recaptcha_enabled'];

        if ( $recaptcha_enabled ) {
            $recaptcha_response = $_POST['recaptcha_response'] ?? '';
            $recaptcha_secret = $options['recaptcha_secret_key'] ?? '';

            if ( empty( $recaptcha_response ) ) {
                wp_send_json_error( [ 'message' => 'Si prega di completare il reCAPTCHA.' ] );
            }

            $verify = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', [
                'body' => [
                    'secret' => $recaptcha_secret,
                    'response' => $recaptcha_response
                ]
            ]);

            if ( is_wp_error( $verify ) ) {
                wp_send_json_error( [ 'message' => 'Verifica reCAPTCHA fallita.' ] );
            }

            $verify_body = json_decode( wp_remote_retrieve_body( $verify ) );

            if ( ! $verify_body->success ) {
                wp_send_json_error( [ 'message' => 'Verifica reCAPTCHA fallita.' ] );
            }
        }

        // Build email content
        $html_content = "
            <h2>New Contact Form Submission</h2>
            <p><strong>Name:</strong> {$name}</p>
            <p><strong>Email:</strong> {$email}</p>
            <p><strong>Message:</strong></p>
            <p>" . nl2br( esc_html( $message ) ) . "</p>
        ";

        $text_content = "New Contact Form Submission\n\n";
        $text_content .= "Name: {$name}\n";
        $text_content .= "Email: {$email}\n";
        $text_content .= "Message:\n{$message}";

        // Send email
        $result = $this->mailer->send(
            $to,
            get_bloginfo( 'name' ),
            $email,
            $name,
            $subject,
            $html_content,
            $text_content
        );

        if ( $result['success'] ) {
            wp_send_json_success( [ 'message' => 'Grazie! Il tuo messaggio è stato inviato.' ] );
        } else {
            wp_send_json_error( [ 'message' => $result['message'] ] );
        }
    }
}
