<?php
/**
 * Settings screen: WooCommerce > Fakturownia.
 *
 * @package Dowilo\Fakturownia
 */

namespace Dowilo\Fakturownia\Settings;

use Dowilo\Fakturownia\Documents\Placeholders;

defined( 'ABSPATH' ) || exit;

/**
 * Five small forms (connection, invoices, taxes, checkout, advanced) behind a side menu.
 */
class Page {

	const SLUG  = 'dowilo-fakturownia';
	const GROUP = 'dowilo_fakturownia_settings_group';

	/**
	 * Help text of the field being printed.
	 *
	 * @var string
	 */
	private $help_text = '';

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 60 );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		// options.php asks for manage_options by default. The screen itself is for shop managers too.
		add_filter( 'option_page_capability_' . self::GROUP, array( $this, 'save_capability' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add the page below the WooCommerce menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Fakturownia', 'dowilo-integration-for-fakturownia' ),
			__( 'Fakturownia', 'dowilo-integration-for-fakturownia' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Capability needed to save the settings (the same as to open the screen).
	 *
	 * @return string
	 */
	public function save_capability() {
		return 'manage_woocommerce';
	}

	/**
	 * Register the settings option.
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting(
			self::GROUP,
			Options::NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( new Sanitizer(), 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Load the stylesheet and script on this page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, self::SLUG ) ) {
			return;
		}

		wp_enqueue_style( 'dowilo-fakturownia-admin', DOWILO_FAKTUROWNIA_URL . 'assets/css/admin.css', array(), DOWILO_FAKTUROWNIA_VERSION );
		wp_enqueue_script( 'dowilo-fakturownia-settings', DOWILO_FAKTUROWNIA_URL . 'assets/js/settings.js', array(), DOWILO_FAKTUROWNIA_VERSION, true );
		wp_localize_script(
			'dowilo-fakturownia-settings',
			'dowiloFakturowniaSettings',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dowilo_fakturownia_test_connection' ),
				'i18n'    => array(
					'testing' => __( 'Testing…', 'dowilo-integration-for-fakturownia' ),
					'failed'  => __( 'The test could not be completed.', 'dowilo-integration-for-fakturownia' ),
				),
			)
		);
	}

	/**
	 * Screens in the side menu.
	 *
	 * @return array<string,string>
	 */
	private function menu() {
		$menu = array(
			'connection' => __( 'Connection', 'dowilo-integration-for-fakturownia' ),
			'invoices'   => __( 'Invoices', 'dowilo-integration-for-fakturownia' ),
			'taxes'      => __( 'Taxes', 'dowilo-integration-for-fakturownia' ),
			'checkout'   => __( 'Checkout', 'dowilo-integration-for-fakturownia' ),
		);

		foreach ( ProPreview::sections() as $key => $section ) {
			$menu[ $key ] = $section['title'];
		}

		$menu['advanced'] = __( 'Advanced', 'dowilo-integration-for-fakturownia' );

		/**
		 * Screens in the side menu. Add-ons add theirs and print them on "dowilo_fakturownia_render_section_{key}".
		 *
		 * @param array<string,string> $menu Key => label.
		 */
		return (array) apply_filters( 'dowilo_fakturownia_settings_menu', $menu );
	}

	/**
	 * Whether an add-on prints this screen.
	 *
	 * @param string $key Section key.
	 * @return bool
	 */
	private function has_addon_screen( $key ) {
		return (bool) has_action( 'dowilo_fakturownia_render_section_' . $key );
	}

	/**
	 * Print the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$menu = $this->menu();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which screen is shown.
		$active = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'connection';
		$active = isset( $menu[ $active ] ) ? $active : 'connection';
		$addon  = $this->has_addon_screen( $active );
		$teaser = ! $addon && isset( ProPreview::sections()[ $active ] );

		$configured = '' !== (string) Options::get( 'api_token' ) && '' !== (string) Options::get( 'subdomain' );
		?>
		<div class="wrap dwl-wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Fakturownia', 'dowilo-integration-for-fakturownia' ); ?></h1>

			<header class="dwl-header">
				<img class="dwl-header__mark" src="<?php echo esc_url( DOWILO_FAKTUROWNIA_URL . 'assets/img/mark.svg' ); ?>" alt="" width="36" height="36" />
				<div class="dwl-header__copy">
					<p class="dwl-header__title"><?php esc_html_e( 'Fakturownia for WooCommerce', 'dowilo-integration-for-fakturownia' ); ?></p>
					<p class="dwl-header__text"><?php esc_html_e( 'Issue invoices in Fakturownia straight from your orders.', 'dowilo-integration-for-fakturownia' ); ?></p>
				</div>
				<a class="dwl-header__docs" href="<?php echo esc_url( 'https://dowilo.pl/dokumentacja/fakturownia-woocommerce-pro/' ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="dashicons dashicons-book-alt" aria-hidden="true"></span>
					<?php esc_html_e( 'Documentation', 'dowilo-integration-for-fakturownia' ); ?>
				</a>
				<span class="dwl-pill <?php echo $configured ? 'dwl-pill--ok' : 'dwl-pill--idle'; ?>">
					<?php echo $configured ? esc_html__( 'Account details saved', 'dowilo-integration-for-fakturownia' ) : esc_html__( 'Not connected yet', 'dowilo-integration-for-fakturownia' ); ?>
				</span>
			</header>

			<?php settings_errors(); ?>
			<?php $this->render_store_warnings(); ?>

			<div class="dwl-layout">
				<nav class="dwl-nav" aria-label="<?php esc_attr_e( 'Fakturownia settings', 'dowilo-integration-for-fakturownia' ); ?>">
					<?php foreach ( $menu as $key => $label ) : ?>
						<a class="dwl-nav__item<?php echo $key === $active ? ' is-active' : ''; ?>" href="
						<?php
						echo esc_url(
							add_query_arg(
								array(
									'page'    => self::SLUG,
									'section' => $key,
								),
								admin_url( 'admin.php' )
							)
						);
						?>
												"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>>
							<?php echo esc_html( $label ); ?>
							<?php if ( isset( ProPreview::sections()[ $key ] ) && ! $this->has_addon_screen( $key ) ) : ?>
								<span class="dwl-badge"><?php esc_html_e( 'Pro', 'dowilo-integration-for-fakturownia' ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</nav>

				<main class="dwl-card">
					<?php if ( $addon ) : ?>
						<?php do_action( 'dowilo_fakturownia_render_section_' . $active ); ?>
					<?php elseif ( $teaser ) : ?>
						<?php ProPreview::render( $active ); ?>
					<?php else : ?>
					<form method="post" action="options.php">
						<?php settings_fields( self::GROUP ); ?>
						<input type="hidden" name="<?php echo esc_attr( Options::NAME ); ?>[_section]" value="<?php echo esc_attr( $active ); ?>" />
						<?php
						switch ( $active ) {
							case 'invoices':
								$this->render_invoices();
								break;
							case 'taxes':
								$this->render_taxes();
								break;
							case 'checkout':
								$this->render_checkout();
								break;
							case 'advanced':
								$this->render_advanced();
								break;
							default:
								$this->render_connection();
						}
						?>
						<p class="dwl-actions"><?php submit_button( __( 'Save changes', 'dowilo-integration-for-fakturownia' ), 'primary', 'submit', false ); ?></p>
					</form>
					<?php endif; ?>
				</main>
			</div>
		</div>
		<?php
	}

	/**
	 * Warn about WooCommerce settings that make invoice totals drift.
	 *
	 * @return void
	 */
	private function render_store_warnings() {
		if ( ! wc_tax_enabled() ) {
			return;
		}

		if ( 'yes' === get_option( 'woocommerce_prices_include_tax', 'no' ) ) {
			$this->notice(
				sprintf(
					/* translators: %s: link to the WooCommerce tax settings */
					__( 'Your prices are entered with tax included. Invoice totals are most accurate when prices are entered without tax. You can change this in %s.', 'dowilo-integration-for-fakturownia' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=tax' ) ) . '">' . esc_html__( 'WooCommerce → Settings → Tax', 'dowilo-integration-for-fakturownia' ) . '</a>'
				)
			);
		}

		$decimals = (int) get_option( 'woocommerce_price_num_decimals', 2 );
		if ( 2 !== $decimals ) {
			$this->notice(
				sprintf(
					/* translators: 1: number of decimal places, 2: link to the WooCommerce settings */
					__( 'Prices are shown with %1$d decimal places. Invoices need 2 decimal places to match your orders. You can change this in %2$s.', 'dowilo-integration-for-fakturownia' ),
					$decimals,
					'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings' ) ) . '">' . esc_html__( 'WooCommerce → Settings → General', 'dowilo-integration-for-fakturownia' ) . '</a>'
				)
			);
		}
	}

	/**
	 * Print a warning box. The message may contain links that are already escaped.
	 *
	 * @param string $html_message Message (already escaped).
	 * @return void
	 */
	private function notice( $html_message ) {
		echo '<div class="dwl-notice">' . wp_kses( $html_message, array( 'a' => array( 'href' => array() ) ) ) . '</div>';
	}

	/**
	 * Field name for the settings form.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private function name( $key ) {
		return Options::NAME . '[' . $key . ']';
	}

	/**
	 * Open a field block.
	 *
	 * @param string $label   Label text.
	 * @param string $control_id ID of the control the label belongs to.
	 * @param string $help    Help text (plain).
	 * @return void
	 */
	private function field_start( $label, $control_id, $help = '' ) {
		echo '<div class="dwl-field"><div class="dwl-field__label"><label for="' . esc_attr( $control_id ) . '">' . esc_html( $label ) . '</label></div><div class="dwl-field__control">';
		$this->help_text = $help;
	}

	/**
	 * Close a field block and print its help text.
	 *
	 * @return void
	 */
	private function field_end() {
		if ( '' !== $this->help_text ) {
			echo '<p class="dwl-help">' . esc_html( $this->help_text ) . '</p>';
		}
		$this->help_text = '';
		echo '</div></div>';
	}

	/**
	 * Print a text-like input.
	 *
	 * @param string              $key         Setting key.
	 * @param string              $label       Label.
	 * @param string              $help        Help text.
	 * @param array<string,mixed> $attrs      Extra attributes.
	 * @return void
	 */
	private function text_field( $key, $label, $help = '', array $attrs = array() ) {
		$id    = 'dwl-' . $key;
		$attrs = array_merge(
			array(
				'type'  => 'text',
				'value' => (string) Options::get( $key ),
				'class' => 'regular-text',
			),
			$attrs
		);

		$this->field_start( $label, $id, $help );
		echo '<input id="' . esc_attr( $id ) . '" name="' . esc_attr( $this->name( $key ) ) . '"';
		foreach ( $attrs as $attr => $value ) {
			echo ' ' . esc_attr( $attr ) . '="' . esc_attr( (string) $value ) . '"';
		}
		echo ' />';
		$this->field_end();
	}

	/**
	 * Print a yes/no checkbox.
	 *
	 * @param string $key   Setting key.
	 * @param string $title Label in the left column.
	 * @param string $label Label next to the box.
	 * @param string $help  Help text.
	 * @return void
	 */
	private function checkbox_field( $key, $title, $label, $help = '' ) {
		$id = 'dwl-' . $key;

		$this->field_start( $title, $id, $help );
		echo '<label class="dwl-check"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $this->name( $key ) ) . '" value="yes"' . checked( Options::is_on( $key ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		$this->field_end();
	}

	/**
	 * Print a select box.
	 *
	 * @param string               $key     Setting key.
	 * @param string               $label   Label.
	 * @param array<string,string> $options Value => label.
	 * @param string               $help    Help text.
	 * @return void
	 */
	private function select_field( $key, $label, array $options, $help = '' ) {
		$id      = 'dwl-' . $key;
		$current = (string) Options::get( $key );

		$this->field_start( $label, $id, $help );
		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $this->name( $key ) ) . '">';
		foreach ( $options as $value => $text ) {
			echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( $current, (string) $value, false ) . '>' . esc_html( $text ) . '</option>';
		}
		echo '</select>';
		$this->field_end();
	}

	/**
	 * Heading of a screen.
	 *
	 * @param string $title Title.
	 * @param string $lead  Introduction.
	 * @return void
	 */
	private function heading( $title, $lead ) {
		echo '<h2 class="dwl-card__title">' . esc_html( $title ) . '</h2><p class="dwl-lead">' . esc_html( $lead ) . '</p>';
	}

	/**
	 * Connection screen.
	 *
	 * @return void
	 */
	private function render_connection() {
		$this->heading(
			__( 'Connect your Fakturownia account', 'dowilo-integration-for-fakturownia' ),
			__( 'Invoices are created in the Fakturownia account that belongs to the API token you enter here.', 'dowilo-integration-for-fakturownia' )
		);

		$has_token = '' !== (string) Options::get( 'api_token' );

		$this->text_field(
			'api_token',
			__( 'API token', 'dowilo-integration-for-fakturownia' ),
			__( 'You can find it in Fakturownia under Settings → Account settings → Integration → API authorization code.', 'dowilo-integration-for-fakturownia' ),
			array(
				// A text field that is drawn as dots: browsers and password managers then leave it (and its neighbours) alone.
				'type'           => 'text',
				'value'          => '',
				'class'          => 'regular-text dwl-secret',
				'autocomplete'   => 'off',
				'spellcheck'     => 'false',
				'data-lpignore'  => 'true',
				'data-1p-ignore' => 'true',
				'placeholder'    => $has_token ? __( 'Token saved. Leave empty to keep it.', 'dowilo-integration-for-fakturownia' ) : '',
			)
		);

		if ( $has_token ) {
			echo '<div class="dwl-field"><div class="dwl-field__label"></div><div class="dwl-field__control"><label class="dwl-check"><input type="checkbox" name="' . esc_attr( $this->name( 'clear_api_token' ) ) . '" value="1" /> ' . esc_html__( 'Remove the saved token', 'dowilo-integration-for-fakturownia' ) . '</label></div></div>';
		}

		$this->text_field(
			'subdomain',
			__( 'Subdomain', 'dowilo-integration-for-fakturownia' ),
			__( 'The part of your account address before .fakturownia.pl. For https://example.fakturownia.pl/ enter: example', 'dowilo-integration-for-fakturownia' ),
			array(
				'placeholder'    => 'example',
				'autocomplete'   => 'off',
				'autocapitalize' => 'none',
				'spellcheck'     => 'false',
				'data-lpignore'  => 'true',
				'data-1p-ignore' => 'true',
			)
		);

		$this->text_field(
			'department_id',
			__( 'Company ID', 'dowilo-integration-for-fakturownia' ),
			__( 'Optional. Needed only when your Fakturownia account contains several companies. The ID is visible in the address while you edit the company in Fakturownia.', 'dowilo-integration-for-fakturownia' ),
			array(
				'class'          => 'regular-text',
				'inputmode'      => 'numeric',
				'pattern'        => '[0-9]*',
				'autocomplete'   => 'off',
				'data-lpignore'  => 'true',
				'data-1p-ignore' => 'true',
			)
		);

		echo '<div class="dwl-field"><div class="dwl-field__label"></div><div class="dwl-field__control">';
		echo '<button type="button" class="button" id="dwl-test-connection">' . esc_html__( 'Test connection', 'dowilo-integration-for-fakturownia' ) . '</button> ';
		echo '<span id="dwl-test-result" class="dwl-test-result" role="status"></span>';
		echo '<p class="dwl-help">' . esc_html__( 'The test uses the values currently typed in the fields. Nothing is created in Fakturownia.', 'dowilo-integration-for-fakturownia' ) . '</p>';
		echo '</div></div>';
	}

	/**
	 * Invoices screen.
	 *
	 * @return void
	 */
	private function render_invoices() {
		$this->heading(
			__( 'Invoice defaults', 'dowilo-integration-for-fakturownia' ),
			__( 'These values are used for every new invoice. Dates, the paid amount and the note can still be changed for each order.', 'dowilo-integration-for-fakturownia' )
		);

		$this->text_field(
			'payment_deadline_days',
			__( 'Payment deadline', 'dowilo-integration-for-fakturownia' ),
			__( 'Number of days after the issue date.', 'dowilo-integration-for-fakturownia' ),
			array(
				'type'  => 'number',
				'min'   => '0',
				'max'   => '365',
				'class' => 'small-text',
			)
		);

		$this->text_field(
			'invoice_issue_place',
			__( 'Place of issue', 'dowilo-integration-for-fakturownia' ),
			__( 'Printed on the invoice, for example the city of your company.', 'dowilo-integration-for-fakturownia' )
		);

		$this->select_field(
			'invoice_language_mode',
			__( 'Invoice language', 'dowilo-integration-for-fakturownia' ),
			array(
				'customer_country' => __( 'Match the customer’s country', 'dowilo-integration-for-fakturownia' ),
				'select'           => __( 'Always use the language below', 'dowilo-integration-for-fakturownia' ),
			)
		);

		$languages = array(
			'pl'    => __( 'Polish', 'dowilo-integration-for-fakturownia' ),
			'en'    => __( 'English', 'dowilo-integration-for-fakturownia' ),
			'en-GB' => __( 'English (UK)', 'dowilo-integration-for-fakturownia' ),
			'ar'    => __( 'Arabic', 'dowilo-integration-for-fakturownia' ),
			'cn'    => __( 'Chinese', 'dowilo-integration-for-fakturownia' ),
			'cz'    => __( 'Czech', 'dowilo-integration-for-fakturownia' ),
			'de'    => __( 'German', 'dowilo-integration-for-fakturownia' ),
			'es'    => __( 'Spanish', 'dowilo-integration-for-fakturownia' ),
			'et'    => __( 'Estonian', 'dowilo-integration-for-fakturownia' ),
			'fa'    => __( 'Persian', 'dowilo-integration-for-fakturownia' ),
			'fr'    => __( 'French', 'dowilo-integration-for-fakturownia' ),
			'hu'    => __( 'Hungarian', 'dowilo-integration-for-fakturownia' ),
			'hr'    => __( 'Croatian', 'dowilo-integration-for-fakturownia' ),
			'it'    => __( 'Italian', 'dowilo-integration-for-fakturownia' ),
			'nl'    => __( 'Dutch', 'dowilo-integration-for-fakturownia' ),
			'ru'    => __( 'Russian', 'dowilo-integration-for-fakturownia' ),
			'sk'    => __( 'Slovak', 'dowilo-integration-for-fakturownia' ),
			'sl'    => __( 'Slovenian', 'dowilo-integration-for-fakturownia' ),
			'tr'    => __( 'Turkish', 'dowilo-integration-for-fakturownia' ),
		);
		$this->select_field( 'invoice_language_selected', __( 'Fixed language', 'dowilo-integration-for-fakturownia' ), $languages );

		$tags = array();
		foreach ( Placeholders::describe() as $tag => $description ) {
			$tags[] = '<code>' . esc_html( $tag ) . '</code> ' . esc_html( $description );
		}

		$this->field_start( __( 'Default note', 'dowilo-integration-for-fakturownia' ), 'dwl-invoice_notes' );
		echo '<textarea id="dwl-invoice_notes" name="' . esc_attr( $this->name( 'invoice_notes' ) ) . '" rows="4" class="large-text">' . esc_textarea( (string) Options::get( 'invoice_notes' ) ) . '</textarea>';
		echo '<p class="dwl-help">' . esc_html__( 'Printed in the description of the invoice. These tags are replaced with order data:', 'dowilo-integration-for-fakturownia' ) . '</p>';
		echo '<p class="dwl-tags">' . wp_kses( implode( ' · ', $tags ), array( 'code' => array() ) ) . '</p>';
		$this->field_end();
	}

	/**
	 * Taxes screen.
	 *
	 * @return void
	 */
	private function render_taxes() {
		$this->heading(
			__( 'VAT rates', 'dowilo-integration-for-fakturownia' ),
			__( 'Standard rates (23%, 8%, 5%) are taken from the tax WooCommerce charged. Use the lists below for the other cases.', 'dowilo-integration-for-fakturownia' )
		);

		if ( ! wc_tax_enabled() ) {
			$this->notice(
				sprintf(
					/* translators: %s: link to the WooCommerce tax settings */
					__( 'Taxes are switched off in WooCommerce, so every invoice line is issued as VAT-exempt (zw). To invoice with VAT rates, enable taxes in %s.', 'dowilo-integration-for-fakturownia' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=general' ) ) . '">' . esc_html__( 'WooCommerce → Settings → General', 'dowilo-integration-for-fakturownia' ) . '</a>'
				)
			);
		}

		$classes = array( '_none_' => __( '— None —', 'dowilo-integration-for-fakturownia' ) );
		foreach ( wc_get_product_tax_class_options() as $slug => $name ) {
			if ( '' !== (string) $slug ) {
				$classes[ $slug ] = $name;
			}
		}

		$this->select_field( 'tax_class_zero', __( 'Tax class issued as 0%', 'dowilo-integration-for-fakturownia' ), $classes, __( 'For example books or exported goods.', 'dowilo-integration-for-fakturownia' ) );
		$this->select_field( 'tax_class_zw', __( 'Tax class issued as exempt (zw)', 'dowilo-integration-for-fakturownia' ), $classes, __( 'Goods and services exempt from VAT.', 'dowilo-integration-for-fakturownia' ) );
		$this->select_field( 'tax_class_np', __( 'Tax class issued as not subject to VAT (np)', 'dowilo-integration-for-fakturownia' ), $classes, __( 'For example services provided outside the EU.', 'dowilo-integration-for-fakturownia' ) );

		$this->text_field(
			'vat_exemption_basis',
			__( 'Legal basis of the exemption', 'dowilo-integration-for-fakturownia' ),
			__( 'Printed on invoices that contain an exempt (zw) line, for example “Art. 43 ust. 1 pkt 29 ustawy o VAT”.', 'dowilo-integration-for-fakturownia' ),
			array( 'class' => 'large-text' )
		);
	}

	/**
	 * Checkout screen.
	 *
	 * @return void
	 */
	private function render_checkout() {
		$this->heading(
			__( 'Tax ID at checkout', 'dowilo-integration-for-fakturownia' ),
			__( 'Customers can enter their NIP (tax ID) when they order. If another plugin already adds a tax ID field, that field is used instead.', 'dowilo-integration-for-fakturownia' )
		);

		$this->select_field(
			'nip_display_mode',
			__( 'Tax ID field', 'dowilo-integration-for-fakturownia' ),
			array(
				'always'   => __( 'Always visible', 'dowilo-integration-for-fakturownia' ),
				'checkbox' => __( 'Visible after the customer ticks “I want an invoice”', 'dowilo-integration-for-fakturownia' ),
			),
			__( 'The tick box works in the classic checkout. The block checkout always shows the field.', 'dowilo-integration-for-fakturownia' )
		);

		$this->text_field(
			'invoice_checkbox_label',
			__( 'Tick box text', 'dowilo-integration-for-fakturownia' ),
			__( 'Leave empty to use “I want an invoice”.', 'dowilo-integration-for-fakturownia' ),
			array( 'placeholder' => __( 'I want an invoice', 'dowilo-integration-for-fakturownia' ) )
		);

		$this->checkbox_field( 'nip_required', __( 'Required', 'dowilo-integration-for-fakturownia' ), __( 'The customer must enter a tax ID', 'dowilo-integration-for-fakturownia' ) );
		$this->checkbox_field(
			'validate_nip_format',
			__( 'Format check', 'dowilo-integration-for-fakturownia' ),
			__( 'Check that the tax ID looks valid', 'dowilo-integration-for-fakturownia' ),
			__( 'A Polish NIP must have 10 digits. Numbers with a foreign country prefix, for example DE123456789, are accepted.', 'dowilo-integration-for-fakturownia' )
		);
	}

	/**
	 * Advanced screen.
	 *
	 * @return void
	 */
	private function render_advanced() {
		$this->heading(
			__( 'Advanced', 'dowilo-integration-for-fakturownia' ),
			__( 'Troubleshooting and clean-up options.', 'dowilo-integration-for-fakturownia' )
		);

		$this->checkbox_field(
			'enable_debug_logging',
			__( 'Detailed log', 'dowilo-integration-for-fakturownia' ),
			__( 'Write every request to the log', 'dowilo-integration-for-fakturownia' ),
			__( 'Entries appear under WooCommerce → Status → Logs, source “dowilo-fakturownia”. They contain order and customer data, so switch this off when you are done.', 'dowilo-integration-for-fakturownia' )
		);

		$this->checkbox_field(
			'remove_order_references',
			__( 'When the plugin is deleted', 'dowilo-integration-for-fakturownia' ),
			__( 'Also remove invoice links from orders', 'dowilo-integration-for-fakturownia' ),
			__( 'Settings are always removed. Invoices already issued stay in Fakturownia. If this is ticked, the invoice number saved on each order is deleted too.', 'dowilo-integration-for-fakturownia' )
		);
	}
}
