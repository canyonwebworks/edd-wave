<?php

namespace CanyonWebworks\EDDWave;

use Exception;
use WP_Error;

/**
 * Handles Wave Apps OAuth 2.0 Authorization Code Flow
 */
class OAuth {

	private string $client_id;

	private ?string $redirect_uri;

	public function __construct() {

		$this->client_id        = eddwave()->settings['client_id'] ?? '';
		$this->redirect_uri     = admin_url( 'admin-post.php?action=edd_wave_oauth_callback' );

	}

	/**
	 * Get the OAuth Authorization URL
	 * Redirect users here to start the connection process
	 *
	 * @return string
	 */
	public function get_authorization_url() {

		if ( empty( $this->client_id ) || ! function_exists( 'wp_generate_password' ) ) {
			edd_debug_log( __( 'EDD Wave OAuth: Cannot proceed without a Client ID.', 'edd-wave' ) );
			return '';
		}

		// Generate a secure random state string (CSRF protection)
		$state = wp_generate_password( 32, false );
		set_transient( 'edd_wave_oauth_state', $state, HOUR_IN_SECONDS );

		$scope = apply_filters( 'edd_wave_api_scope', 'business:read transaction:write' );

		$params = [
			'client_id'      => $this->client_id,
			'response_type'  => 'code',
			'scope'          => $scope,
			'redirect_uri'   => urlencode( $this->redirect_uri ),
			'state'          => $state,
			'approval_prompt'=> 'auto', // Use 'force' if you want to force re-prompt every time
		];

		return add_query_arg( $params, 'https://api.waveapps.com/oauth2/authorize/' );

	}

	/**
	 * Handle the OAuth callback from Wave
	 * Call this via admin-post action
	 *
	 * @param string $code
	 * @param string $state
	 *
	 * @return bool
	 */
	public function handle_callback( string $code, string $state ): bool {

		if ( empty( $code ) || empty( $state ) ) {
			return false;
		}

		// Verify CSRF state parameter
		$stored_state = get_transient( 'edd_wave_oauth_state' );
		if ( $state !== $stored_state ) {
			edd_debug_log( 'EDD Wave OAuth: State mismatch. Possible CSRF attack.' );
			return false;
		}

		// Clear the transient after use
		delete_transient( 'edd_wave_oauth_state' );

		// Exchange auth code for tokens
		try {
			$token_data = $this->exchange_code_for_token( $code );

			if ( is_wp_error( $token_data ) ) {
				edd_debug_log( 'EDD Wave OAuth: Token exchange failed: ' . $token_data->get_error_message() );
				return false;
			}

			// Store tokens in plugin settings
			$this->save_tokens( $token_data );
			return true;

		} catch ( Exception $e ) {
			edd_debug_log( 'EDD Wave OAuth Exception: ' . $e->getMessage() );
			return false;
		}

	}

	/**
	 * Exchange authorization code for access token
	 *
	 * @param string $code
	 * @return array|WP_Error
	 */
	private function exchange_code_for_token( $code ) {

		$body = http_build_query( [
			'client_id'     => $this->client_id,
			'client_secret' => $this->get_client_secret(),
			'code'          => $code,
			'grant_type'    => 'authorization_code',
			'redirect_uri'  => $this->redirect_uri,
		] );

		$response = wp_remote_post( 'https://api.waveapps.com/oauth2/token/', [
			'headers' => [
				'Content-Type' => 'application/x-www-form-urlencoded',
			],
			'body'    => $body,
			'timeout' => 30,
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === $code && isset( $body['access_token'] ) ) {
			return $body;
		}

		$error_msg = $body['message'] ?? 'Unknown error';
		return new WP_Error( 'wave_oauth_failed', $error_msg );

	}

	/**
	 * Save fresh token info to plugin DB options
	 *
	 * @param array $data Response from OAuth endpoint
	 */
	private function save_tokens( array $data ): void {

		$settings = eddwave()->settings;
		$settings['access_token']     = $data['access_token'];
		$settings['refresh_token']    = $data['refresh_token'] ?? '';
		$settings['token_expires_at'] = time() + (int) ( $data['expires_in'] ?? 3600 );
		$settings['business_id']      = $data['businessId'] ?? '';
		$settings['user_id']          = $data['userId'] ?? '';

		update_option( 'edd_wave', $settings );

	}

	/**
	 * Refresh expired access token
	 *
	 * @return bool True if refresh successful, false otherwise
	 */
	public function refresh_token() {

		$refresh_token = eddwave()->settings['refresh_token'];
		if ( empty( $refresh_token ) || ! is_string( $refresh_token ) ) {
			return false;
		}

		$body = http_build_query( [
			'client_id'     => $this->client_id,
			'client_secret' => $this->get_client_secret(),
			'grant_type'    => 'refresh_token',
			'refresh_token' => $refresh_token,
			'redirect_uri'  => $this->redirect_uri,
		] );

		$response = wp_remote_post( 'https://api.waveapps.com/oauth2/token/', [
			'headers' => [
				'Content-Type' => 'application/x-www-form-urlencoded',
			],
			'body'    => $body,
			'timeout' => 30,
		] );

		if ( is_wp_error( $response ) ) {
			edd_debug_log( 'EDD Wave Oauth - Token Refresh Error: ' . $response->get_error_message() );
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 403 === $code ) {
			// Per docs: 403 means subscription is no longer active
			edd_debug_log( __( 'EDD Wave OAuth - 403 Forbidden - Business subscription may be inactive.', 'edd-wave' ) );
			return false;
		}

		if ( 200 === $code && isset( $body['access_token'] ) ) {
			$this->save_tokens( (array) $body );
			return true;
		}

		edd_debug_log( 'EDD Wave Oauth - Token Refresh Failed: ' . print_r( $body, true ) );
		return false;
	}

	/**
	 * Check if current token is valid or needs refreshing
	 *
	 * @return bool
	 */
	public function has_valid_token(): bool {

		if ( empty( eddwave()->settings['access_token'] ) ) {
			return false;
		}

		// If stored expiry time hasn't passed yet, assume valid
		if ( time() < ( eddwave()->settings['token_expires_at'] ?? 0 ) ) {
			return true;
		}

		// Try to refresh before saying it's invalid
		return $this->refresh_token();
	}


	/**
	 * Get the client secret
	 * This method has provisions for
	 *   1) the filtration of the secret,
	 *   2) storage in the runtime environment, and
	 *   3) WPDB storage as fallback
	 *
	 * @return string
	 */
	private function get_client_secret(): string {

		// Allow runtime injection (AWS Secrets Manager, Vault, custom code)
		$filtered = apply_filters( 'edd_wave_keys', '' );
		if ( is_string( $filtered ) && '' !== $filtered ) {
			return $filtered;
		}

		$env_name = 'EDD_WAVE_CLIENT_SECRET';

		// Check server environment variables (covers .env via phpdotenv & host-level env vars)
		$env_val = self::get_env( $env_name );
		if ( '' !== $env_val ) {
			return $env_val;
		}

		// Check wp-config.php constants
		if ( defined( $env_name ) && is_string( constant( $env_name ) ) ) {
			return constant( $env_name );
		}

		// Fallback to database option
		return (string) eddwave()->settings['client_secret'] ?? '';

	}

	/**
	 * Return variable value if it is stored in the runtime environment
	 *
	 * @param string $variable
	 *
	 * @return string
	 */
	public static function get_env( string $variable ): string {

		// $_ENV is populated if variables_order includes 'E'; getenv() covers process-level vars
		if ( isset( $_ENV[ $variable ] ) && is_string( $_ENV[ $variable ] ) && '' !== $_ENV[ $variable ] ) {
			return $_ENV[ $variable ];
		}

		$value = getenv( $variable );
		return is_string( $value ) ? $value : '';

	}

}