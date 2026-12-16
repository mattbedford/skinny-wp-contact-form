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

        add_settings_section(
            'skinny_cf_recaptcha_section',
            'reCAPTCHA Settings (Optional)',
            [ $this, 'render_recaptcha_section' ],
            'skinny-contact-form'
        );

        add_settings_field(
            'recaptcha_enabled',
            'Enable reCAPTCHA',
            [ $this, 'render_recaptcha_enabled_field' ],
            'skinny-contact-form',
            'skinny_cf_recaptcha_section'
        );

        add_settings_field(
            'recaptcha_site_key',
            'reCAPTCHA Site Key',
            [ $this, 'render_recaptcha_site_key_field' ],
            'skinny-contact-form',
            'skinny_cf_recaptcha_section'
        );

        add_settings_field(
            'recaptcha_secret_key',
            'reCAPTCHA Secret Key',
            [ $this, 'render_recaptcha_secret_key_field' ],
            'skinny-contact-form',
            'skinny_cf_recaptcha_section'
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

    public function render_recaptcha_section() {
        echo '<p>Optional: Add Google reCAPTCHA v2 protection to your contact form.</p>';
    }

    public function render_recaptcha_enabled_field() {
        $options = get_option( $this->option_name );
        $enabled = isset( $options['recaptcha_enabled'] ) ? $options['recaptcha_enabled'] : false;
        ?>
        <label>
            <input type="checkbox"
                   name="<?php echo $this->option_name; ?>[recaptcha_enabled]"
                   value="1"
                <?php checked( $enabled, 1 ); ?> />
            Enable reCAPTCHA protection
        </label>
        <?php
    }

    public function render_recaptcha_site_key_field() {
        $options = get_option( $this->option_name );
        $site_key = isset( $options['recaptcha_site_key'] ) ? $options['recaptcha_site_key'] : '';
        ?>
        <input type="text"
               name="<?php echo $this->option_name; ?>[recaptcha_site_key]"
               value="<?php echo esc_attr( $site_key ); ?>"
               class="regular-text" />
        <?php
    }

    public function render_recaptcha_secret_key_field() {
        $options = get_option( $this->option_name );
        $secret_key = isset( $options['recaptcha_secret_key'] ) ? $options['recaptcha_secret_key'] : '';
        ?>
        <input type="text"
               name="<?php echo $this->option_name; ?>[recaptcha_secret_key]"
               value="<?php echo esc_attr( $secret_key ); ?>"
               class="regular-text" />
        <p class="description">Get your keys from <a href="https://www.google.com/recaptcha/admin" target="_blank">Google reCAPTCHA</a></p>
        <?php
    }
}