<?php

namespace SkinnyContactForm\Mail;

use GuzzleHttp\Client;
use SendinBlue\Client\Api\TransactionalEmailsApi;
use SendinBlue\Client\Configuration;
use SendinBlue\Client\Model\SendSmtpEmail;

class BrevoMailer
{
    /**
     * Sends a visitor's message through Brevo.
     *
     * It goes out from the site's own address, which Brevo has verified. The
     * visitor's address is only where replies go: mail that claims to come from
     * someone else's domain gets rejected or lands in spam.
     */
    public function send( string $to, string $visitor_email, string $visitor_name, string $subject, string $html, string $text ): bool
    {
        $options = (array) get_option( 'skinny_cf_options', [] );
        $api_key = (string) ( $options['brevo_api_key'] ?? '' );
        $sender  = (string) ( $options['sender_email'] ?? '' );

        if ( $api_key === '' || ! is_email( $sender ) ) {
            error_log( 'Skinny contact form: the Brevo API key or the sender address is missing in the settings.' );

            return false;
        }

        try {
            $config = ( new Configuration() )->setApiKey( 'api-key', $api_key );
            $api    = new TransactionalEmailsApi( new Client( [ 'timeout' => 15 ] ), $config );

            $api->sendTransacEmail( new SendSmtpEmail( [
                'subject'     => $subject,
                'sender'      => [ 'name' => ( $options['sender_name'] ?? '' ) ?: get_bloginfo( 'name' ), 'email' => $sender ],
                'replyTo'     => [ 'name' => $visitor_name, 'email' => $visitor_email ],
                'to'          => [ [ 'email' => $to, 'name' => get_bloginfo( 'name' ) ] ],
                'htmlContent' => $html,
                'textContent' => $text,
            ] ) );

            return true;
        } catch ( \Throwable $error ) {
            // For the log only: Brevo's own wording means nothing to a visitor.
            error_log( 'Skinny contact form: Brevo refused the message: ' . $error->getMessage() );

            return false;
        }
    }
}
