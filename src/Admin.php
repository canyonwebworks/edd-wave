<?php

namespace CanyonWebworks\EDDWave;

defined( 'ABSPATH' ) || exit;

class Admin {

	private ?array $settings;

	private const WAVE_ICON = 'data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0idXRmLTgiPz4KPCEtLSBHZW5lcmF0b3I6IEFkb2JlIElsbHVzdHJhdG9yIDI3LjIuMCwgU1ZHIEV4cG9ydCBQbHVnLUluIC4gU1ZHIFZlcnNpb246IDYuMDAgQnVpbGQgMCkgIC0tPgo8c3ZnIHZlcnNpb249IjEuMSIgaWQ9IkxheWVyXzEiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIgeG1sbnM6eGxpbms9Imh0dHA6Ly93d3cudzMub3JnLzE5OTkveGxpbmsiIHg9IjBweCIgeT0iMHB4IgoJIHZpZXdCb3g9IjAgMCA0MiA0MiIgc3R5bGU9ImVuYWJsZS1iYWNrZ3JvdW5kOm5ldyAwIDAgNDIgNDI7IiB4bWw6c3BhY2U9InByZXNlcnZlIj4KPHN0eWxlIHR5cGU9InRleHQvY3NzIj4KCS5zdDB7ZmlsbC1ydWxlOmV2ZW5vZGQ7Y2xpcC1ydWxlOmV2ZW5vZGQ7ZmlsbDojMDg0Rjk5O30KCS5zdDF7ZmlsbC1ydWxlOmV2ZW5vZGQ7Y2xpcC1ydWxlOmV2ZW5vZGQ7ZmlsbDojNUVCN0ZGO30KCS5zdDJ7ZmlsbC1ydWxlOmV2ZW5vZGQ7Y2xpcC1ydWxlOmV2ZW5vZGQ7ZmlsbDojMTQ3OUZCO30KPC9zdHlsZT4KPHBhdGggY2xhc3M9InN0MCIgZD0iTTQsMzFjMi40LDAuOCw0LjktMC41LDUuNy0yLjdsMi43LTguN2MwLjctMi4yLTAuNi00LjctMy01LjVMOS4yLDE0Yy0yLjQtMC44LTQuOSwwLjUtNS43LDIuN2wtMi43LDguNwoJYy0wLjcsMi4yLDAuNiw0LjcsMyw1LjVMNCwzMXoiLz4KPHBhdGggY2xhc3M9InN0MSIgZD0iTTMyLjUsNi4xQzMzLDQuOSwzNCwzLjksMzUuMSwzLjRjMC4xLDAsMC4xLTAuMSwwLjItMC4xYzAsMCwwLjEsMCwwLjEsMGMwLjktMC40LDEuOS0wLjQsMi45LTAuMWwwLjIsMC4xCgljMi40LDAuOCwzLjcsMy41LDIuOCw2YzAsMC02LjUsMjIuMS02LjUsMjIuMWMtMS43LDUuMS03LjEsNy43LTExLjgsNi40YzAsMC0xLjMtMC40LTEuOC0wLjdDMjUuOCwzNi4xLDMxLjYsOC4zLDMyLjUsNi4xeiIvPgo8cGF0aCBjbGFzcz0ic3QyIiBkPSJNNC44LDMzLjljMSwwLjMsMiwwLjMsMywwLjFjMC4yLDAsMC4zLTAuMSwwLjUtMC4xYzEuOS0wLjYsMy42LTIuMiw0LjMtNC4zbDUuMS0xNi44YzAuOC0yLjYsMy41LTQsNS44LTMuMwoJbDAuMiwwLjFjMi40LDAuOCwzLjcsMy41LDIuOCw2YzAsMC00LjgsMTUuOS01LjUsMTcuM2MtNC45LDktMTQuMiw0LjYtMTYuOSwwLjhjMC4yLDAuMSwwLjMsMC4xLDAuNSwwLjJMNC44LDMzLjl6Ii8+Cjwvc3ZnPgo=';

	/**
	 * Constructor
	 */
	public function __construct() {

		$this->settings = (array) get_option( 'edd_wave', [] );

		// Enqueue JavaScript that runs the admin settings mapped tables
		add_action( 'admin_enqueue_scripts',                        [ $this, 'admin_enqueue_scripts' ] );

		// Add link to EDD Wave settings from WP plugins page
		add_filter( 'plugin_action_links_edd-wave/edd-wave.php',    [ $this, 'add_settings_link' ] );

		add_filter( 'edd_settings_page_title',                      [ $this, 'edd_settings_page_title' ], 11, 3 );

		// Add link to EDD Wave settings from the WP menu
		add_action( 'admin_menu',                                   [ $this, 'admin_menu' ] );

		// Save settings. Admin-side post including action value "edd_wave_settings" fires this hook
		add_action( 'admin_post_edd_wave_settings',                 [ $this, 'save_settings' ] );

	}

	/**
	 * Enqueue admin-end EDD Wave JS & CSS
	 *
	 * @param string $hook
	 */
	public function admin_enqueue_scripts( $hook ): void {

		if ( 'toplevel_page_edd-wave' !== $hook && 'download_page_edd-wave' !== $hook ) {
			return;
		}

		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_enqueue_script( 'edd-wave', plugins_url( 'assets/js/admin' . $suffix . '.js', EDD_WAVE_PLUGIN_FILE ), ['jquery'], EDD_WAVE_VERSION, true );
		wp_enqueue_style( 'edd-wave', plugins_url( 'assets/css/admin' . $suffix . '.css', EDD_WAVE_PLUGIN_FILE ), [], EDD_WAVE_VERSION, 'screen' );

	}

	/**
	 * Add settings link to WP plugin listing
	 *
	 * @param array $links
	 *
	 * @return array
	 */
	public function add_settings_link( array $links ): array {

		$action_links = [
			'settings' => '<a href="' . admin_url( 'admin.php?page=edd-wave' ) . '" aria-label="' . esc_attr__( 'View EDD Wave settings', 'edd-wave' ) . '">' . esc_html__( 'Settings', 'edd-wave' ) . '</a>',
		];
		return array_merge( $action_links, $links );

	}

	/**
	 * Filter the EDD Settings Page title, otherwise it's fugly
	 *
	 * @param string $page_title
	 * @param string $current_page
	 * @param bool $is_single_view
	 *
	 * @return string
	 */
	public function edd_settings_page_title( string $page_title, string $current_page, bool $is_single_view ) {

		if ( 'edd-wave' === $current_page ) {
			return 'Wave Apps Integration for EDD, by Canyon Webworks, LLC';
		}
		return $page_title;

	}

	/**
	 * Add settings to the WP Admin menu (under EDD "Download" Settings)
	 * - or -
	 * Add settings to the WP Admin menu (under Settings)
	 *
	 * @return void
	 */
	public function admin_menu(): void {

        if ( isset( $this->settings['main_menu_icon'] ) && 'on' === $this->settings['main_menu_icon'] ) {
			// Being cute but also stealing the Wave Apps icon
			add_menu_page( 'EDD Wave', 'EDD Wave', 'edit_posts', 'edd-wave', [ $this, 'options_page' ], self::WAVE_ICON, '151' );

		} else {
			add_submenu_page(
				'edit.php?post_type=download',
				'EDD + Wave',
				'Wave',
				'manage_shop_settings',
				'edd-wave',
				[ $this, 'options_page' ],
				10
			);
		}
	}

	/**
	 * Output a WordPress settings page
	 *
	 * @return void
	 */
	public function options_page(): void { ?>

		<div class="wrap">
			<!-- EDD already injects a <h1> on the page so we don't want to do it again -->

			<div class="white-bx-rnd">
				<p><?php /* translators: 1: Opening link tag. 2: Closing link tag */
					echo sprintf( esc_html__( 'Don\'t know where to start? %1$1sStart with a Wave account and API Application%2$2s', 'edd-wave' ), '<a href="https://developer.waveapps.com/hc/en-us/articles/360020948171-Create-a-Wave-Account-and-Test-Businesses" target="_blank" rel="noopener">', '</a>' ); ?>.</p>

				<p><em>Please</em> make a <a href="https://paypal.me/canyonwebworks" target="_blank" rel="noopener">$1-5 donation to Canyon Webworks</a> to support EDD Wave plugin maintenance & growth. <?php esc_html_e( 'Thank you for supporting Indy WP development and woman-owned small business.', 'edd-wave' ); ?></p>
			</div>

			<form id="edd-wave-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
				<input type="hidden" class="regular-text ltr" name="edd_wave_settings_nonce" value="<?php echo esc_attr( wp_create_nonce( 'edd-wave-settings' ) ); ?>"/>
				<input type="hidden" name="action" value="edd_wave_settings">

				<fieldset>
					<h2>Authentication</h2>
					<div style="column-gap:2em;display:flex;flex-wrap:wrap;justify-content:space-between;">
						<div class="white-bx-rnd" style="flex: 1 1 0">
							<?php $client_id = $this->settings['client_id'] ?? ''; ?>
							<p>
								<label for="client_id"><strong>Wave Client ID</strong></label><br />
								<input id="client_id" type="text" class="regular-text ltr" name="client_id" value="<?php echo esc_attr( $client_id ) ?? ''; ?>">
							</p>

							<?php $client_secret = $this->settings['client_secret'] ?? ''; ?>
							<p>
								<label for="client_secret"><strong>Wave Client Secret</strong></label><br />
								<input id="client_secret" type="text" class="regular-text ltr" name="client_secret" value="<?php echo esc_attr( $client_secret ) ?? ''; ?>">
							</p>

							<a href="<?php echo esc_url( admin_url('admin-post.php?action=edd_wave_oauth_connect&nonce=' . wp_create_nonce( 'edd_wave_connect' ) ) ); ?>" class="button button-primary">
								<?php esc_html_e( 'Connect to Wave Apps', 'edd-wave' ); ?>
							</a>
							<p class="description">
								<?php esc_html_e('Click to authorize this site with your Wave account.', 'edd-wave'); ?>
							</p>
						</div>

						<div id="full-access-token">

							<?php if ( isset( $this->settings['api_key'] ) ) {
								$this->settings['full_access_token'] = $this->settings['api_key'];
								unset( $this->settings['api_key'] );
								update_option( 'edd_wave', $this->settings, false );
							}

							$full_access_token = $this->settings['full_access_token'] ?? ''; ?>
							<p>
								<label for="full_access_token"><strong>Wave Full Access Token</strong></label><br />
								<input id="full_access_token" type="text" class="regular-text ltr" name="full_access_token" value="<?php echo esc_attr( $full_access_token ) ?? ''; ?>">
								<br><p><?php esc_html_e( 'It is not secure and therefore inadvisable to use a full access token except in a development environment.', 'edd-wave' ); ?></p>
								<p><?php esc_html_e( 'There are provisions built into EDD Wave for storing your full access token in an environment variable (`EDD_WAVE_FULL_ACCESS_TOKEN`), or passing it thru a filter (`edd_wave_full_access_token`), so PLEASE do that instead of entering/saving it here.', 'edd-wave' ); ?></p>
								<p>&#8592; <?php esc_html_e( 'Please use a Wave Client ID + Client Secret instead.', 'edd-wave' ); ?>
							</p>

						</div>
					</div>
					<?php if ( empty( $full_access_token ) && empty( $client_id ) && empty( $client_secret ) ) { ?>
						<p><?php esc_html_e( 'Your Wave Client ID + Wave Client Secret and Wave Full Access Token are empty. We\'ll just assume you\'ve defined your full access token in a safer manner than saving it here.', 'edd-wave' ); ?></p>
						<?php
						submit_button( null, '', 'edd-wave-submit' );
					} ?>
				</fieldset>

				<?php if ( empty( $full_access_token ) && empty( $client_id ) && empty( $client_secret ) ) { ?>

				<?php }

				$this->output_housekeeping_settings();
				$this->output_business_account_select();
				$this->output_income_account_selects();
				$this->output_product_mapping_table();
				$this->output_expenses_settings_table();
				$this->output_tax_settings_table();

				submit_button( null, '', 'edd-wave-submit' ); ?>

			</form>
		</div>

	<?php }

	/**
	 * @return void
	 */
	private function output_housekeeping_settings() { ?>

		<h2>Housekeeping</h2>
		<fieldset>
			<p>
				<strong>Leave No Trace</strong> 🐬<br>
				<input id="lnt" type="checkbox" name="lnt" value="on" <?php checked( ( $this->settings['lnt'] ?? '' ), 'on' ); ?>> <label for="lnt">Check this and all EDD Wave settings will be destroyed when the plugin is deactivated.</label>
			</p>
			<p>
				<strong>Icon in Main Menu</strong> <i class="wave-icon" style="background-image: url( <?php echo esc_attr( self::WAVE_ICON ); ?> ) !important;" aria-hidden="true"></i><br>
				<input id="main_menu_icon" type="checkbox" name="main_menu_icon" value="on" <?php checked( ( $this->settings['main_menu_icon'] ?? '' ), 'on' ); ?>> <label for="main_menu_icon"><?php esc_html_e( 'Make the EDD Wave icon more visible by moving it to the main WP menu.', 'edd-wave' ); ?></label>
			</p>
			<p>
				<strong>Thank You</strong> 🤲🏼<br>
				<input id="attribution" type="checkbox" <?php checked( ( $this->settings['main_menu_icon'] ?? '' ), 'on' );?>> <label for="attribution"><?php /* translators: 1: Opening link tag. 2: Closing link tag */ echo sprintf( esc_html__( 'I %1$1sdonated a couple dollars to the software developer%2$3s whose work makes my life easier.', 'edd-wave' ), '<a href="https://paypal.me/canyonwebworks" target="_blank" rel="noopener">', '</a>' ); ?></label>
			</p>
		</fieldset>

	<?php }
	private function output_business_account_select() { ?>

		<h2>Business Account</h2>

		<?php // Get list of businesses from Wave Apps API
		$businesses = eddwave()->get_wave_businesses();
		if ( ! $businesses || isset( $businesses['errors'] ) ) { ?>
			<div>
				<?php esc_html_e( 'Error fetching businesses for this token: ', 'edd-wave' ); ?>
				<strong><?php echo esc_html( $businesses['errors'][0]['message'] ); ?> </strong>
				<br><?php esc_html_e( 'Verify your token is correct, valid for this domain, and try re-loading the page', 'edd-wave' );
				submit_button( null, '', 'edd-wave-submit' ); ?>
			</div>
			<?php return;
		} ?>

		<div style="column-gap:2em;display:flex;flex-wrap:wrap;justify-content:flex-start;">
			<div class="white-bx-rnd">
				<p>
					<select name="business_id" id="business_id">
						<?php
						$business_id = $this->settings['business_id'] ?? '';
						echo '<option value="">&mdash; Select &mdash;</option>';
						foreach ( $businesses['data']['businesses']['edges'] as $edge ) {
							$id   = $edge['node']['id'];
							$name = $edge['node']['name'];
							printf( '<option value="%1$s" %2$s>%3$s</option>',
								esc_attr( $id ),
								selected( $id, $business_id, false ),
								esc_html( $name )
							);
						}
						?>
					</select>
					<br>
					<label for="business_id"><strong>Wave Business ID</strong></label>
				</p>
			</div>
		</div>

	<?php }

	protected function output_income_account_selects() { ?>

		<h2>Income Accounts</h2>

		<?php $wave_asset_accounts = eddwave()->get_wave_accounts( 'ASSET' );
		if ( ! $wave_asset_accounts
			 || isset( $wave_asset_accounts['errors'] )
			 || ! is_array( $wave_asset_accounts['data']['business']['accounts']['edges'] )
		) { ?>
			<p>
				<?php if ( isset( $wave_asset_accounts['errors'] ) ) {
					esc_html_e( 'Error fetching Wave income accounts: ', 'edd-wave' ); ?>
					<strong><?php echo esc_html( $wave_asset_accounts['errors'][0]['message'] ); ?> </strong>
					<br><?php esc_html_e( 'Verify you have selected the correct Wave business account above and try re-loading the page.', 'edd-wave' ); ?>
					<?php submit_button( null, '', 'edd-wave-submit' );
				} else {
					esc_html_e( 'You must be connected to Wave API to retrieve accounts.', 'edd-wave' );
				} ?>
			</p>
			<?php
			return;
		} ?>

		<div style="column-gap:2em;display:flex;flex-wrap:wrap;justify-content:flex-start;">

		<?php $paypal_anchor_account_id = $this->settings['paypal_anchor_account_id'] ?? '';
		if ( ! empty( $paypal_anchor_account_id ) ) { ?>
			<div>
				<h2>PayPal Account</h2>
				<div class="white-bx-rnd">
					<p>
						<label for="paypal_anchor_account_id">PayPal Anchor Account ID</label><br />

						<select name="paypal_anchor_account_id" id="paypal_anchor_account_id">
							<?php
							echo '<option value="">&mdash; Select &mdash;</option>';
							foreach ( $wave_asset_accounts['data']['business']['accounts']['edges'] as $edge ) {
								if ( $edge['node']['isArchived'] ) {
									continue;
								}
								$id   = $edge['node']['id'];
								$name = $edge['node']['name'];
								printf(
										'<option value="%1$s" %2$s>%3$s</option>',
										esc_attr( $id ),
										selected( $id, $paypal_anchor_account_id, false ),
										esc_html( $name )
								);
							} ?>
						</select>
					</p>
				</div>
			</div>
		<?php }

		// STRIPE
		$stripe_anchor_account_id = $this->settings['stripe_anchor_account_id'] ?? '';
		if ( ! empty( $stripe_anchor_account_id ) ) { ?>
			<div>
				<h2>Stripe Account</h2>
				<div class="white-bx-rnd">
					<p>
						<label for="stripe_anchor_account_id">Stripe Anchor Account ID</label><br />

						<select name="stripe_anchor_account_id" id="stripe_anchor_account_id">
							<?php
							echo '<option value="">&mdash; Select &mdash;</option>';
							foreach ( $wave_asset_accounts['data']['business']['accounts']['edges'] as $edge ) {
								$id = $edge['node']['id'];
								$name = $edge['node']['name'];
								printf(
										'<option value="%1$s" %2$s>%3$s</option>',
										esc_attr( $id ),
										selected( $id, $stripe_anchor_account_id, false ),
										esc_html( $name )
								);
							}
							?>
						</select>
					</p>
				</div>
			</div>
		<?php } ?>
		</div>

	<?php
	}

	/**
	 * Display income mapped settings table
	 * 
	 * @return void
	 */
	protected function output_product_mapping_table() { ?>

		<h2>Product Mapping</h2>
		<?php $wave_accounts = eddwave()->get_wave_accounts( 'INCOME' );
		 if ( ! isset( $wave_accounts['data']['business']['accounts']['edges'] ) || ! is_array( $wave_accounts['data']['business']['accounts']['edges'] ) ) {
			esc_html_e( 'You must be connected to Wave API to retrieve products.', 'edd-wave' );
			return;
		} ?>

		<div class="white-bx-rnd d-inline-block">
			<p>
				<?php esc_html_e( 'Match your products to your Chart of Account income items below.', 'edd-wave' ); ?>
			</p>
			<table>
				<thead>
					<tr>
						<th><?php esc_html_e( 'Local EDD Product', 'edd-wave' ); ?></th>
						<th>&nbsp;</th>
						<th><?php esc_html_e( 'Wave Income Account', 'edd-wave' ); ?></th>
					</tr>
				</thead>

				<tbody>

				<?php

				// Create HTML <option>s containing Wave business income account ID -> names
				$default_account = '';

				foreach ( $wave_accounts['data']['business']['accounts']['edges'] as $edge ) {
					// Determine ID of "Uncategorized Income" account
					if ( 'uncategorized income' === strtolower( $edge['node']['name'] ) ) {
						$default_account = $edge['node']['id'];
					}
				}

				// Now let's get all the EDD products
				$args = [
					'post_type'         => 'download',
					'post_status'       => 'publish',
					'order'             => 'ASC',
					'orderby'           => 'title',
					'numberposts'       => -1,
					'no_found_rows'     => true, // don't include pagination (faster)
				];
				$edd_downloads = get_posts( $args );

				foreach ( $edd_downloads as $index => $download ) {

					$wave_income_account = get_post_meta( $download->ID, '_wave_income_account', true );
					if ( empty( $wave_income_account ) ) {
						$wave_income_account = $default_account;
					}

					echo '<tr id="edd-wave-row-' . esc_attr( $index ) . '">';
					echo '<td class="edd-wave-local-value">' . esc_html( $download->post_title );
					echo '<input type="hidden" name="edd_wave_income[' . esc_attr( $download->ID ) . '][' . "parent" . ']" value="' . esc_attr( $wave_income_account ) . '">';
					echo '</td>';
					echo '<td><span class="dashicons dashicons-arrow-right-alt"></span></td>';
					?>

					<td class="edd-wave-remote-value">
						<select
							name="edd_wave_income_select-<?php echo esc_attr( $index ); ?>"
							class="edd-wave-select"
							data-selected="<?php echo esc_attr( $wave_income_account ); ?>"
						>
							<?php foreach ( $wave_accounts['data']['business']['accounts']['edges'] as $edge ) { ?>
								<option value="<?php echo esc_attr( $edge['node']['id'] ); ?>"
									<?php selected( $edge['node']['id'], $wave_income_account ); ?>
								>
									<?php echo esc_html( $edge['node']['name'] ); ?>
								</option>
							<?php } ?>
						</select>
					</td>
				<?php
					echo '</tr>';

					// Add more rows if EDD product also has variable pricing
					if ( edd_has_variable_prices( $download->ID ) ) {

						$_post_meta_variable_income_account = get_post_meta( $download->ID, '_wave_variable_income_account', true ) ?? '';
						$prices = edd_get_variable_prices( $download->ID );
						foreach ( $prices as $key => $price ) {

							$_key = $_post_meta_variable_income_account[$key] ?? '';
							if ( empty( $_key ) ) {
								$_key = $default_account;
							}

							echo '<tr id="edd-wave-row-' . esc_attr( $index ) . '-' . esc_attr( $key ) . '">';
							echo '<td class="edd-wave-local-value">' . esc_html( $download->post_title ) . ' - ' . esc_html( $price["name"] );
							echo '<input type="hidden" name="edd_wave_income[' . esc_attr( $download->ID ) . '][' . esc_attr( $key ) . ']" value="' . esc_attr( $_key ). '">';
							echo '</td>';
							echo '<td><span class="dashicons dashicons-arrow-right-alt"></span></td>';
							echo '<td class="edd-wave-remote-value"><select name="edd_wave_income_select-' . esc_attr( $key ) . '" class="edd-wave-select" data-selected="' . esc_attr( $_key ) . '">';
							foreach ( $wave_accounts['data']['business']['accounts']['edges'] as $edge ) { ?>
								<option value="<?php echo esc_attr( $edge['node']['id'] ); ?>"
                                    <?php selected( $edge['node']['id'], $wave_income_account ); ?>
								>
									<?php echo esc_html( $edge['node']['name'] ); ?>
								</option>
							<?php }
							echo '</select></td>';
							echo '</tr>';

						}
					}
				}
				?>
				</tbody>
			</table>
		</div>

		<?php
	}

	/**
	 * Display expenses mapped settings table
	 *
	 * @return void
	 */
	protected function output_expenses_settings_table() { ?>

		<h2>Expense Mapping</h2>

		<?php $expense_accounts = eddwave()->get_wave_accounts( 'EXPENSE' );
		if ( ! isset( $expense_accounts['data']['business']['accounts']['edges'] )
			 || ! is_array( $expense_accounts['data']['business']['accounts']['edges'] )
		) {
			esc_html_e( 'You must be connected to Wave API to retrieve expenses.', 'edd-wave' );
			return;
		} ?>

		<div class="white-bx-rnd d-inline-block">

			<p><?php esc_html_e( 'Match your fees, etc. to your Chart of Account expense items below.', 'edd-wave' ); ?></p>
			<table>
				<thead>
				<tr>
					<th><?php esc_html_e( 'Local Expenses', 'edd-wave' ); ?></th>
					<th>&nbsp;</th>
					<th><?php esc_html_e( 'Wave Expense Account', 'edd-wave' ); ?></th>
				</tr>
				</thead>
				<tbody>

				<?php

				$expense_discounts = $this->settings['expense_discounts'] ?? '';
				ob_start();

				// Create HTML <option>s containing Wave business expense account ID -> names
				foreach ( $expense_accounts['data']['business']['accounts']['edges'] as $edge ) {
					if ( $edge['node']['isArchived'] ) {
						continue;
					}
					$id   = $edge['node']['id'];
					$name = $edge['node']['name'];
					printf(
                        '<option value="%1$s">%2$s</option>',
						esc_attr( $id ),
						esc_html( $name )
					);
				}
				$expense_account_options = ob_get_clean();
				?>

				<tr id="edd-wave-row">
					<td class="edd-wave-local-value"><?php esc_html_e( 'Discounts', 'edd-wave' ); ?><input type="hidden" name="expense_discounts" value="<?php echo esc_attr( $expense_discounts ); ?>"></td>
					<td><span class="dashicons dashicons-arrow-right-alt"></span></td>
					<?php
					echo '<td class="edd-wave-remote-value">';
					echo '<select name="expense_discounts_select" class="edd-wave-select" data-selected="' . esc_attr( $expense_discounts ) . '">';
					echo '<option value="">&mdash; Select &mdash;</option>';
					echo wp_kses( $expense_account_options, [ 'option' => [ 'value' => true ] ] );
					echo '</select>';
					echo '</td>';
					?>
				</tr>

				<?php if ( is_plugin_active( 'edd-stripe/edd-stripe.php' ) ) {

					$stripe_fees_account_id = $this->settings['stripe_fees_account_id'] ?? '';
					$stripe_refund_account_id = $this->settings['stripe_refund_account_id'] ?? '';
					?>

					<tr id="edd-wave-row">
						<td class="edd-wave-local-value"><?php esc_html_e( 'Stripe Merchant Account Fees', 'edd-wave' ); ?><input type="hidden" name="stripe_fees_account_id" value="<?php echo esc_attr( $stripe_fees_account_id ); ?>"></td>
						<td><span class="dashicons dashicons-arrow-right-alt"></span></td>
						<?php
						echo '<td class="edd-wave-remote-value">';
						echo '<select name="stripe_fees_select" class="edd-wave-select" data-selected="' . esc_attr( $stripe_fees_account_id ) . '">';
						echo wp_kses( $expense_account_options, [ 'option' => [ 'value' => true ] ] );
						echo '</select>';
						echo '</td>';
						?>
					</tr>

					<tr id="edd-wave-row">
						<td class="edd-wave-local-value">Refunds<input type="hidden" name="stripe_refund_account_id" value="<?php echo esc_attr( $stripe_refund_account_id ); ?>"></td>
						<td><span class="dashicons dashicons-arrow-right-alt"></span></td>
						<?php
						echo '<td class="edd-wave-remote-value">';
						echo '<select name="stripe_refund_select" class="edd-wave-select" data-selected="' . esc_attr( $stripe_refund_account_id  ) . '">';
						echo wp_kses( $expense_account_options, [ 'option' => [ 'value' => true ] ] );
						echo '</select>';
						echo '</td>';
						?>
					</tr>

				<?php } ?>

				<?php if ( is_plugin_active( 'edd-paypal-commerce-pro/edd-paypal-commerce-pro.php' ) ) {
					$paypal_fees_account_id = $this->settings['paypal_fees_account_id'] ?? '';
					?>

					<tr id="edd-wave-row">
						<td class="edd-wave-local-value"><?php esc_html_e( 'PayPal Merchant Account Fees', 'edd-wave' ); ?><input type="hidden" name="paypal_fees_account_id" value="<?php echo esc_attr( $paypal_fees_account_id ); ?>"></td>
						<td><span class="dashicons dashicons-arrow-right-alt"></span></td>
						<?php
						echo '<td class="edd-wave-remote-value">';
						echo '<select name="paypal_fees_select" class="edd-wave-select" data-selected="' . esc_attr( $paypal_fees_account_id ) . '">';
						echo wp_kses( $expense_account_options, [ 'option' => [ 'value' => true ] ] );
						echo '</select>';
						echo '</td>';
						?>
					</tr>

				<?php } ?>

				</tbody>
			</table>
		</div>
		<?php

	}

	protected function output_tax_settings_table() { ?>

		<h2>Tax Mapping</h2>
		<?php
		$liability_accounts = eddwave()->get_wave_accounts( 'LIABILITY' );
		if ( ! isset( $liability_accounts['data']['business']['accounts']['edges'] )
			 || ! is_array( $liability_accounts['data']['business']['accounts']['edges'] )
		) {
			esc_html_e( 'You must be connected to Wave API to retrieve liability accounts.', 'edd-wave' );
			return;
		} ?>

		<div class="white-bx-rnd d-inline-block">
			<p><?php /* translators: 1: Opening link tag. 2: Closing link tag. 3: Opening link tag */ echo sprintf( esc_html__( 'Need better tax mapping? %1$1sHire Canyon Webworks to build it%2$2s, or submit a well-formed %3$3spull request%2$2s.', 'edd-wave' ), '<a href="https://canyonwebworks.com" target="_blank" rel="noopener">', '</a>', '<a href="https://github.com/canyonwebworks/edd-wave/" target="_blank" rel="noopener">' ); ?></p>
			<?php
			$default_account = '';
				// Create HTML <option>s containing Wave liability accounts
				$option_html_output = '<option value="">&mdash; Select &mdash;</option>';
				foreach ( $liability_accounts['data']['business']['accounts']['edges'] as $edge ) {
					if ( $edge['node']['isArchived'] ) {
						continue;
					}
					if ( 'accounts payable' === strtolower( $edge['node']['name'] ) ) { // not an ideal default, but better than blank
						$default_account = $edge['node']['id'];
					}
					$option_html_output .= '<option value="' . esc_attr( $edge['node']['id'] ). '">' . esc_html( $edge['node']['name'] ) . '</option>';
				}
				$liability_account_id = $this->settings['tax_liability'] ?? $default_account; ?>
				<select name="liability_select" class="edd-wave-select" data-selected="<?php echo esc_attr( $liability_account_id ); ?>">
					<?php // echo $option_html_output;
					echo wp_kses( $option_html_output, [ 'option' => [ 'value' => true ] ] ); ?>

				</select>
			</div>
		<?php 
	}

	/**
	 * Save EDD Wave admin settings
	 *
	 */
	public function save_settings(): void {

		// Quick nonce check
		if ( ! wp_verify_nonce( $_POST['edd_wave_settings_nonce'], 'edd-wave-settings' ) ) {
			wp_die( 'EDD + Wave: bad nonce' );
		}

		// One more check, then save settings
		if ( isset( $_POST['edd-wave-submit'] ) ) {

			// Get existing settings
			$settings = get_option( 'edd_wave', [] );

			if ( isset( $_POST['lnt'] ) ) {
				$settings['lnt'] = 'on';
			} else {
				unset( $settings['lnt'] );
			}
			if ( isset( $_POST['main_menu_icon'] ) ) {
				$settings['main_menu_icon'] = 'on';
			} else {
				unset( $settings['main_menu_icon'] );
			}
			if ( isset( $_POST['attribution'] ) ) {
				$settings['attribution'] = 'on';
			} else {
				unset( $settings['attribution'] );
			}
			if ( isset( $_POST['business_id'] ) ) {
				$settings['business_id'] = sanitize_text_field( $_POST['business_id'] );
			}
			if ( isset( $_POST['client_id'] ) ) {
				$settings['client_id'] = sanitize_text_field( $_POST['client_id'] );
			}
			if ( isset( $_POST['client_secret'] ) ) {
				$settings['client_secret'] = sanitize_text_field( $_POST['client_secret'] );
			}
			if ( isset( $_POST['full_access_token'] ) ) {
				$settings['full_access_token'] = sanitize_text_field( $_POST['full_access_token'] );
			}
			if ( isset( $_POST['paypal_anchor_account_id'] ) ) {
				$settings['paypal_anchor_account_id'] = sanitize_text_field( $_POST['paypal_anchor_account_id'] );
			}
			if ( isset( $_POST['paypal_fees_account_id'] ) ) {
				$settings['paypal_fees_account_id'] = sanitize_text_field( $_POST['paypal_fees_account_id'] );
			}
			if ( isset( $_POST['stripe_anchor_account_id'] ) ) {
				$settings['stripe_anchor_account_id'] = sanitize_text_field( $_POST['stripe_anchor_account_id'] );
			}
			if ( isset( $_POST['stripe_fees_account_id'] ) ) {
				$settings['stripe_fees_account_id'] = sanitize_text_field( $_POST['stripe_fees_account_id'] );
			}
			if ( isset( $_POST['stripe_refund_account_id'] ) ) {
				$settings['stripe_refund_account_id'] = sanitize_text_field( $_POST['stripe_refund_account_id'] );
			}
			if ( isset( $_POST['expense_discounts'] ) ) {
				$settings['expense_discounts'] = sanitize_text_field( $_POST['expense_discounts'] );
			}
			if ( isset( $_POST['liability_select'] ) ) {
				$settings['tax_liability'] = sanitize_text_field( $_POST['liability_select'] );
			}

			if ( isset( $_POST['edd_wave_income'] ) ) {

				$variable_accounts = [];

				foreach( $_POST['edd_wave_income'] as $index => $income_account_array ) { // $index is the EDD parent download ID

					foreach( $income_account_array as $key => $income_account ) { // $key 0 is the parent, any other $keys are variable prices

						$account = sanitize_text_field( $income_account );

						if ( $key === 'parent' ) {
							update_post_meta( $index, '_wave_income_account', $account );
						} else {
							if ( ! empty( $account ) ) {
								$variable_accounts[$key] = $account;
							} else {
								if ( isset( $variable_accounts[$key] ) ) {
									unset( $variable_accounts[ $key ] );
								}
							}
						}
					}

					if ( ! empty( $variable_accounts ) ) {
						// EDD variable priced product
						update_post_meta( $index, '_wave_variable_income_account', $variable_accounts );
						unset( $variable_accounts );
					}

				}

			}
			update_option( 'edd_wave', $settings, false );

		}
		wp_safe_redirect( admin_url( 'admin.php?page=edd-wave' ) );
		exit;

	}

}