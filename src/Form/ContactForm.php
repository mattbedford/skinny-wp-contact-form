<?php

namespace SkinnyContactForm\Form;

use SkinnyContactForm\Mail\BrevoMailer;

class ContactForm
{
    private const FORMS_OPTION = 'skinny_cf_forms';
    private const MAX_NAME = 100;
    private const MAX_MESSAGE = 5000;

    private BrevoMailer $mailer;
    private SpamGuard $guard;

    public function __construct()
    {
        $this->mailer = new BrevoMailer();
        $this->guard = new SpamGuard();

        add_shortcode( 'skinny_contact_form', [ $this, 'render_form' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );

        foreach ( [ 'wp_ajax_', 'wp_ajax_nopriv_' ] as $prefix ) {
            add_action( $prefix . 'skinny_cf_challenge', [ $this, 'send_challenge' ] );
            add_action( $prefix . 'skinny_cf_submit', [ $this, 'handle_submission' ] );
        }
    }

    public function register_assets(): void
    {
        wp_register_script( 'skinny-cf-script', SKINNY_CF_URL . 'assets/contact-form.js', [], SKINNY_CF_VERSION, true );
        wp_localize_script( 'skinny-cf-script', 'skinnyCF', [ 'ajax_url' => admin_url( 'admin-ajax.php' ) ] );
        wp_register_style( 'skinny-cf-style', SKINNY_CF_URL . 'assets/contact-form.css', [], SKINNY_CF_VERSION );

        // In the head when the page is known to have a form; render_form() covers the rest.
        if ( is_singular() && has_shortcode( (string) get_post()->post_content, 'skinny_contact_form' ) ) {
            wp_enqueue_style( 'skinny-cf-style' );
        }
    }

    /** @param array<string, string>|string $atts */
    public function render_form( $atts ): string
    {
        $atts = shortcode_atts( [
            'to'      => get_option( 'admin_email' ),
            'subject' => 'Nuovo messaggio dal sito',
        ], $atts );

        wp_enqueue_style( 'skinny-cf-style' );
        wp_enqueue_script( 'skinny-cf-script' );

        $id = wp_unique_id( 'skinny-cf-' );

        ob_start();
        ?>
        <div class="skinny-contact-form-wrapper">
            <form class="skinny-contact-form" method="post" data-form="<?php echo esc_attr( $this->register_form( $atts['to'], $atts['subject'] ) ); ?>">
                <div class="skinny-cf-field">
                    <label for="<?php echo esc_attr( $id ); ?>-name">Nome *</label>
                    <input type="text" id="<?php echo esc_attr( $id ); ?>-name" name="name" autocomplete="name" maxlength="<?php echo esc_attr( (string) self::MAX_NAME ); ?>" required />
                </div>

                <div class="skinny-cf-field">
                    <label for="<?php echo esc_attr( $id ); ?>-email">Email *</label>
                    <input type="email" id="<?php echo esc_attr( $id ); ?>-email" name="email" autocomplete="email" required />
                </div>

                <div class="skinny-cf-field">
                    <label for="<?php echo esc_attr( $id ); ?>-message">Messaggio *</label>
                    <textarea id="<?php echo esc_attr( $id ); ?>-message" name="message" rows="6" maxlength="<?php echo esc_attr( (string) self::MAX_MESSAGE ); ?>" required></textarea>
                </div>

                <div class="skinny-cf-extra" aria-hidden="true">
                    <label for="<?php echo esc_attr( $id ); ?>-extra">Lascia vuoto questo campo</label>
                    <input type="text" id="<?php echo esc_attr( $id ); ?>-extra" name="extra" tabindex="-1" autocomplete="off" />
                </div>

                <div class="skinny-cf-field">
                    <button type="submit" class="skinny-cf-submit">Invia messaggio</button>
                </div>

                <div class="skinny-cf-message" role="status"></div>
                <noscript><p>Per usare questo modulo serve JavaScript. Puoi anche scriverci via email.</p></noscript>
            </form>
        </div>
        <?php
        return (string) ob_get_clean();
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

    public function send_challenge(): void
    {
        nocache_headers();
        wp_send_json_success( $this->guard->new_challenge() );
    }

    public function handle_submission(): void
    {
        // No nonce: the signed challenge does that job, and also works on cached pages.
        $fields = wp_unslash( $_POST );
        $text   = static fn ( string $name ): string => is_string( $fields[ $name ] ?? null ) ? $fields[ $name ] : '';

        $name    = sanitize_text_field( $text( 'name' ) );
        $email   = sanitize_email( $text( 'email' ) );
        $message = sanitize_textarea_field( $text( 'message' ) );
        $form    = get_option( self::FORMS_OPTION, [] )[ sanitize_key( $text( 'form' ) ) ] ?? null;

        if ( $form === null ) {
            $this->fail( 'Modulo non valido. Ricarica la pagina e riprova.' );
        }

        if ( $name === '' || $text( 'email' ) === '' || $message === '' ) {
            $this->fail( 'Compila tutti i campi obbligatori.' );
        }

        if ( ! is_email( $email ) ) {
            $this->fail( 'Inserisci un indirizzo email valido.' );
        }

        if ( mb_strlen( $name ) > self::MAX_NAME || mb_strlen( $message ) > self::MAX_MESSAGE ) {
            $this->fail( 'Il messaggio è troppo lungo.' );
        }

        $refusal = $this->guard->refuse( $fields );

        if ( $refusal !== null ) {
            $this->fail( $refusal );
        }

        $sent = $this->mailer->send(
            sanitize_email( $form['to'] ),
            $email,
            $name,
            sanitize_text_field( $form['subject'] ),
            sprintf(
                '<p><strong>Nome:</strong> %s<br><strong>Email:</strong> %s</p><p>%s</p>',
                esc_html( $name ),
                esc_html( $email ),
                nl2br( esc_html( $message ) )
            ),
            "Nome: {$name}\nEmail: {$email}\n\n{$message}"
        );

        if ( ! $sent ) {
            $this->fail( 'Non siamo riusciti a inviare il messaggio. Riprova più tardi, oppure scrivici via email.' );
        }

        $this->guard->count_message();
        wp_send_json_success( [ 'message' => 'Grazie! Il tuo messaggio è stato inviato.' ] );
    }

    /** Sends the error to the browser and stops. */
    private function fail( string $message ): void
    {
        wp_send_json_error( [ 'message' => $message ] );
    }
}
