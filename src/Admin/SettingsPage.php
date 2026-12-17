<?php

namespace SkinnyContactForm\Admin;

class SettingsPage {

    private $option_group = 'skinny_cf_settings';
    private $option_name = 'skinny_cf_options';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
    }

    public function add_settings_page() {
        add_options_page(
            'Skinny Contact Form Settings',
            'Skinny Contact Form',
            'manage_options',
            'skinny-contact-form',
            [ $this, 'render_settings_page' ]
        );
    }

    public function register_settings() {
        register_setting( $this->option_group, $this->option_name );

        add_settings_section(
            'skinny_cf_brevo_section',
            'Brevo SMTP Settings',
            [ $this, 'render_brevo_section' ],
            'skinny-contact-form'
        );

        add_settings_field(
            'brevo_api_key',
            'Brevo API Key',
            [ $this, 'render_api_key_field' ],
            'skinny-contact-form',
            'skinny_cf_brevo_section'
        );
		
		add_settings_field(
			'mailchimp_api_secret',
			'Mailchimp API key',
			[ $this, 'render_mailchimp_field' ],
			'skinny-contact-form',
			'skinny_cf_brevo_section',
		
		);

        add_settings_field(
            'sender_email',
            'Sender address',
            [ $this, 'render_sender_email_field' ],
            'skinny-contact-form',
            'skinny_cf_brevo_section'
        );

        add_settings_field(
            'sender_name',
            'Sender name',
            [ $this, 'render_sender_name_field' ],
            'skinny-contact-form',
            'skinny_cf_brevo_section'
        );
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>Skinny Contact Form Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( $this->option_group );
                do_settings_sections( 'skinny-contact-form' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

	
	public function render_mailchimp_field() {
		//added post-go-live
		$options = get_option( $this->option_name );
        $api_key = isset( $options['mailchimp_api_secret'] ) ? $options['mailchimp_api_secret'] : '';
        ?>
        <input type="text"
               name="<?php echo $this->option_name; ?>[mailchimp_api_secret]"
               value="<?php echo esc_attr( $api_key ); ?>"
               class="regular-text" />
        <p class="description">API key for mailchimp</p>
        <?php
	}
	
    public function render_brevo_section() {
        echo '<p>Enter your Brevo API key to enable email sending.</p>';
    }

    public function render_api_key_field() {
        $options = get_option( $this->option_name );
        $api_key = isset( $options['brevo_api_key'] ) ? $options['brevo_api_key'] : '';
        ?>
        <input type="text"
               name="<?php echo $this->option_name; ?>[brevo_api_key]"
               value="<?php echo esc_attr( $api_key ); ?>"
               class="regular-text" />
        <p class="description">Get your API key from <a href="https://app.brevo.com/settings/keys/api" target="_blank">Brevo Dashboard</a></p>
        <?php
    }

    public function render_sender_email_field() {
        $options = get_option( $this->option_name );
        ?>
        <input type="email"
               name="<?php echo $this->option_name; ?>[sender_email]"
               value="<?php echo esc_attr( $options['sender_email'] ?? '' ); ?>"
               class="regular-text" />
        <p class="description">Messages are sent from this address, so it must be a verified sender in Brevo. Replies go to the visitor.</p>
        <?php
    }

    public function render_sender_name_field() {
        $options = get_option( $this->option_name );
        ?>
        <input type="text"
               name="<?php echo $this->option_name; ?>[sender_name]"
               value="<?php echo esc_attr( $options['sender_name'] ?? '' ); ?>"
               class="regular-text" />
        <?php
    }
}
