<?php

namespace SkinnyContactForm\Mail;

use SendinBlue\Client\Configuration;
use SendinBlue\Client\Api\TransactionalEmailsApi;
use SendinBlue\Client\Model\SendSmtpEmail;
use GuzzleHttp\Client;

class BrevoMailer {

    private $api_key;
    private $api_instance;

    public function __construct() {
        $options = get_option( 'skinny_cf_options' );
        $this->api_key = isset( $options['brevo_api_key'] ) ? $options['brevo_api_key'] : '';

        if ( $this->api_key ) {
            $this->init_api();
        }
    }

    private function init_api() {
        $config = Configuration::getDefaultConfiguration()->setApiKey( 'api-key', $this->api_key );
        $this->api_instance = new TransactionalEmailsApi( new Client(), $config );
    }

    /**
     * Send email via Brevo
     *
     * @param string $to_email Recipient email
     * @param string $to_name Recipient name
     * @param string $from_email Sender email
     * @param string $from_name Sender name
     * @param string $subject Email subject
     * @param string $html_content HTML content
     * @param string $text_content Plain text content
     * @return array Success status and message
     */
    public function send( $to_email, $to_name, $from_email, $from_name, $subject, $html_content, $text_content = '' ) {

        if ( empty( $this->api_key ) ) {
            return [
                'success' => false,
                'message' => 'Brevo API key not configured.'
            ];
        }

        try {
            $send_smtp_email = new SendSmtpEmail([
                'subject' => $subject,
                'sender' => [ 'name' => $from_name, 'email' => $from_email ],
                'to' => [[ 'email' => $to_email, 'name' => $to_name ]],
                'htmlContent' => $html_content,
                'textContent' => $text_content ?: strip_tags( $html_content )
            ]);

            $result = $this->api_instance->sendTransacEmail( $send_smtp_email );

            return [
                'success' => true,
                'message' => 'Email sent successfully.',
                'message_id' => $result->getMessageId()
            ];

        } catch ( \Exception $e ) {
            return [
                'success' => false,
                'message' => 'Error sending email: ' . $e->getMessage()
            ];
        }
    }
}