<?php
/**
 * Public MCP OAuth endpoints with explicit consent and PKCE S256.
 *
 * @package UsinaEngine
 */

defined( 'ABSPATH' ) || exit;

final class Usina_Free_OAuth {
	private const NS = 'usina-free/v1';
	private const SCOPE = 'mcp';
	private const CONNECTION_META = 'usina_free_oauth_generation';
	private const ISSUED_META = 'usina_free_oauth_last_connected';

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		add_action( 'template_redirect', array( self::class, 'discovery' ), 0 );
		add_action( 'template_redirect', array( self::class, 'authorize' ), 0 );
	}

	public static function available(): bool {
		return 'https' === wp_parse_url( rest_url(), PHP_URL_SCHEME )
			|| 'local' === wp_get_environment_type();
	}

	public static function resource(): string {
		return rest_url( 'mcp/usina-oauth' );
	}

	public static function discovery_url(): string {
		return home_url( '/.well-known/oauth-protected-resource' );
	}

	public static function routes(): void {
		if ( ! self::available() ) {
			return;
		}
		register_rest_route( self::NS, '/register', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( self::class, 'register_client' ),
			'permission_callback' => '__return_true',
		) );
		register_rest_route( self::NS, '/token', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( self::class, 'token' ),
			'permission_callback' => '__return_true',
		) );
	}

	public static function discovery(): void {
		if ( ! self::available() ) {
			return;
		}
		$request_asset = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( ! str_contains( $request_asset, '/.well-known/' ) ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( ! in_array( $method, array( 'get', 'head' ), true ) ) {
			return;
		}

		$path = wp_parse_url( $request_asset, PHP_URL_PATH );
		$home_path = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$resource_path = wp_parse_url( self::resource(), PHP_URL_PATH );
		$issuer = rtrim( home_url(), '/' );
		$resource_paths = array_unique( array(
			$home_path . '/.well-known/oauth-protected-resource',
			'/.well-known/oauth-protected-resource' . $resource_path,
		) );
		$server_paths = array_unique( array(
			$home_path . '/.well-known/oauth-authorization-server',
			$home_path . '/.well-known/openid-configuration',
			'/.well-known/oauth-authorization-server' . $home_path,
			'/.well-known/openid-configuration' . $home_path,
		) );
		if ( in_array( $path, $resource_paths, true ) ) {
			$document = array(
				'resource' => self::resource(),
				'authorization_servers' => array( $issuer ),
				'bearer_methods_supported' => array( 'header' ),
				'scopes_supported' => array( self::SCOPE ),
			);
		} elseif ( in_array( $path, $server_paths, true ) ) {
			$document = array(
				'issuer' => $issuer,
				'authorization_endpoint' => home_url( '/usina-free-authorize/' ),
				'token_endpoint' => rest_url( self::NS . '/token' ),
				'registration_endpoint' => rest_url( self::NS . '/register' ),
				'token_endpoint_auth_methods_supported' => array( 'none' ),
				'grant_types_supported' => array( 'authorization_code', 'refresh_token' ),
				'response_types_supported' => array( 'code' ),
				'code_challenge_methods_supported' => array( 'S256' ),
				'scopes_supported' => array( self::SCOPE ),
			);
		} else {
			return;
		}
		nocache_headers();
		if ( 'head' === $method ) {
			status_header( 200 );
			header( 'Content-Type: application/json; charset=UTF-8' );
			exit;
		}
		wp_send_json( $document, 200 );
	}

	public static function register_client( WP_REST_Request $request ): WP_REST_Response {
		$input = $request->get_json_params();
		$redirects = $input['redirect_uris'] ?? null;
		if ( ! is_array( $redirects ) || ! $redirects || count( $redirects ) > 5 ) {
			return self::error( 'invalid_redirect_uri' );
		}
		foreach ( $redirects as $url ) {
			if ( ! is_string( $url ) || ! self::valid_redirect( $url ) ) {
				return self::error( 'invalid_redirect_uri' );
			}
		}
		$redirects = array_values( array_unique( $redirects ) );
		$name  = is_string( $input['client_name'] ?? null ) ? substr( sanitize_text_field( $input['client_name'] ), 0, 120 ) : '';
		// Public clients prove possession of their verifier at exchange. A locally signed client
		// identifier keeps registration stateless, including when third parties retry discovery.
		$client = self::seal( array( 'redirects' => $redirects, 'name' => $name ), 'client' );
		return self::reply( array(
			'client_id' => $client,
			'client_name' => $name,
			'redirect_uris' => $redirects,
			'token_endpoint_auth_method' => 'none',
			'grant_types' => array( 'authorization_code', 'refresh_token' ),
			'response_types' => array( 'code' ),
		), 201 );
	}

	private static function valid_redirect( string $url ): bool {
		if ( strlen( $url ) > 1024 || preg_match( '~[\x00-\x20\x7F\\\\]~', $url ) ) {
			return false;
		}
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || empty( $parsed['host'] ) || isset( $parsed['user'] ) || isset( $parsed['pass'] ) || isset( $parsed['fragment'] ) ) {
			return false;
		}
		$host = trim( strtolower( $parsed['host'] ), '[]' );
		if ( 'http' === ( $parsed['scheme'] ?? '' ) ) {
			return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true );
		}
		if ( 'https' !== ( $parsed['scheme'] ?? '' ) || false === strpos( $host, '.' ) || str_ends_with( $host, '.local' ) ) {
			return false;
		}
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return false !== filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		}
		return filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) !== false;
	}

	public static function authorize(): void {
		if ( ! self::available() ) {
			return;
		}
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$target = (string) wp_parse_url( home_url( '/usina-free-authorize/' ), PHP_URL_PATH );
		if ( untrailingslashit( (string) wp_parse_url( $request_uri, PHP_URL_PATH ) ) !== untrailingslashit( $target ) ) {
			return;
		}

		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Frame-Options: DENY' );
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( 'post' === $method ) {
			self::confirm();
			return;
		}

		$query = self::authorization_query();
		$client = self::open( $query['client_id'], 'client' );
		if ( 'get' !== $method || null === $client
			|| ! in_array( $query['redirect_uri'], $client['redirects'], true )
			|| 'code' !== $query['response_type'] || 'S256' !== $query['code_challenge_method']
			|| preg_match( '/\A[A-Za-z0-9_-]{43}\z/D', $query['code_challenge'] ) !== 1
			|| ! in_array( $query['scope'], array( '', self::SCOPE ), true )
			|| ! in_array( $query['resource'], array( '', self::resource() ), true ) ) {
			wp_die( esc_html__( 'The authorization request is invalid.', 'usina-engine' ), 'Usina Engine', array( 'response' => 400 ) );
		}

		if ( ! is_user_logged_in() ) {
			$back = add_query_arg( array_map( 'rawurlencode', $query ), home_url( '/usina-free-authorize/' ) );
			wp_safe_redirect( wp_login_url( $back ) );
			exit;
		}
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Sign in with a WordPress account that can edit posts or pages.', 'usina-engine' ), 'Usina Engine', array( 'response' => 403 ) );
		}

		$consent = self::seal( $query + array( 'user' => get_current_user_id(), 'until' => time() + 300 ), 'consent' );
		ob_start();
		?>
		<main style="max-width:42rem;margin:2rem auto;padding:1rem">
			<h1><?php esc_html_e( 'Connect to Usina Engine', 'usina-engine' ); ?></h1>
			<p><?php echo esc_html( sprintf( /* translators: %s: OAuth client name. */ __( '%s is requesting access to read site information and work with drafts using your WordPress permissions.', 'usina-engine' ), $client['name'] ?: __( 'An MCP client', 'usina-engine' ) ) ); ?></p>
			<p><?php echo esc_html( sprintf( /* translators: %s: client callback host. */ __( 'The browser will return to %s after this step.', 'usina-engine' ), (string) wp_parse_url( $query['redirect_uri'], PHP_URL_HOST ) ) ); ?></p>
			<form method="post" action="<?php echo esc_url( home_url( '/usina-free-authorize/' ) ); ?>">
				<?php wp_nonce_field( 'usina_free_oauth_consent', '_wpnonce', false ); ?>
				<input type="hidden" name="usina_consent" value="<?php echo esc_attr( $consent ); ?>">
				<button type="submit" name="usina_decision" value="allow"><?php esc_html_e( 'Authorize', 'usina-engine' ); ?></button>
				<button type="submit" name="usina_decision" value="deny"><?php esc_html_e( 'Cancel', 'usina-engine' ); ?></button>
			</form>
		</main>
		<?php
		$markup = (string) ob_get_clean();
		wp_die(
			wp_kses( $markup, array(
				'main'   => array( 'style' => true ),
				'h1'     => array(),
				'p'      => array(),
				'form'   => array( 'method' => true, 'action' => true ),
				'input'  => array( 'type' => true, 'name' => true, 'value' => true, 'id' => true ),
				'button' => array( 'type' => true, 'name' => true, 'value' => true ),
			) ),
			esc_html__( 'Connect to Usina Engine', 'usina-engine' ),
			array( 'response' => 200 )
		);
	}

	private static function authorization_query(): array {
		$query = array();
		foreach ( array( 'response_type', 'client_id', 'redirect_uri', 'code_challenge', 'code_challenge_method', 'scope', 'state', 'resource' ) as $key ) {
			// OAuth browser redirects are cross-site GET requests. The authorization write requires a WordPress nonce.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- GET OAuth values are validated below and must retain their exact bytes.
			$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';
			$query[ $key ] = strlen( $value ) <= 10000 && ! preg_match( '/[\x00-\x1F\x7F]/', $value ) ? $value : '';
		}
		return $query;
	}

	private static function confirm(): void {
		check_admin_referer( 'usina_free_oauth_consent' );
		$raw = isset( $_POST['usina_consent'] ) ? sanitize_text_field( wp_unslash( $_POST['usina_consent'] ) ) : '';
		$approval = self::open( $raw, 'consent' );
		if ( ! $approval || ! is_user_logged_in() || get_current_user_id() !== $approval['user']
			|| time() >= $approval['until'] || ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) ) {
			wp_die( esc_html__( 'The authorization expired. Start again from your AI client.', 'usina-engine' ), 'Usina Engine', array( 'response' => 403 ) );
		}

		$decision = isset( $_POST['usina_decision'] ) ? sanitize_key( wp_unslash( $_POST['usina_decision'] ) ) : '';
		$parameters = array();
		if ( 'allow' === $decision ) {
			$code = self::random();
			$approval['generation'] = self::generation( get_current_user_id() );
			if ( ! set_transient( self::key( 'code', $code ), $approval, 120 ) ) {
				wp_die( esc_html__( 'Could not save the authorization.', 'usina-engine' ), 'Usina Engine', array( 'response' => 500 ) );
			}
			$parameters['code'] = $code;
		} else {
			$parameters['error'] = 'access_denied';
		}
		if ( '' !== $approval['state'] ) {
			$parameters['state'] = $approval['state'];
		}
		// The callback is the exact registered HTTPS or native loopback address from the signed approval.
		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		wp_redirect( add_query_arg( array_map( 'rawurlencode', $parameters ), $approval['redirect_uri'] ) );
		exit;
	}

	public static function token( WP_REST_Request $request ): WP_REST_Response {
		$client = self::param( $request, 'client_id' );
		$flow = self::param( $request, 'grant_type' );
		$resource = self::param( $request, 'resource' );
		if ( ! self::open( $client, 'client' ) ) {
			return self::error( 'invalid_client', 401 );
		}
		if ( ! in_array( $resource, array( '', self::resource() ), true ) ) {
			return self::error( 'invalid_target' );
		}
		if ( 'authorization_code' === $flow ) {
			$key = self::key( 'code', self::param( $request, 'code' ) );
			$record = get_transient( $key );
			$verifier = self::param( $request, 'code_verifier' );
			if ( ! is_array( $record ) || $record['redirect_uri'] !== self::param( $request, 'redirect_uri' )
				|| preg_match( '/\A[A-Za-z0-9._~-]{43,128}\z/D', $verifier ) !== 1
				|| ! hash_equals( $record['code_challenge'], self::encode( hash( 'sha256', $verifier, true ) ) ) ) {
				return self::error( 'invalid_grant' );
			}
		} elseif ( 'refresh_token' === $flow ) {
			$key = self::key( 'refresh', self::param( $request, 'refresh_token' ) );
			$record = get_transient( $key );
			if ( ! in_array( self::param( $request, 'scope' ), array( '', self::SCOPE ), true ) ) {
				return self::error( 'invalid_scope' );
			}
		} else {
			return self::error( 'unsupported_grant_type' );
		}
		if ( ! is_array( $record ) || ! hash_equals( $record['client_id'], $client ) || ! self::current_grant( $record ) || ! delete_transient( $key ) ) {
			return self::error( 'invalid_grant' );
		}
		$access = self::random();
		$refresh = self::random();
		$grant = array_intersect_key( $record, array_flip( array( 'client_id', 'user', 'generation' ) ) );
		$grant['resource'] = self::resource();
		if ( ! set_transient( self::key( 'access', $access ), $grant, HOUR_IN_SECONDS )
			|| ! set_transient( self::key( 'refresh', $refresh ), $grant, 30 * DAY_IN_SECONDS ) ) {
			delete_transient( self::key( 'access', $access ) );
			return self::error( 'server_error', 500 );
		}
		update_user_meta( $record['user'], self::ISSUED_META, time() );
		return self::reply( array(
			'access_token' => $access, 'refresh_token' => $refresh, 'token_type' => 'Bearer',
			'expires_in' => HOUR_IN_SECONDS, 'scope' => self::SCOPE,
		) );
	}

	public static function authenticated_user( WP_REST_Request $request ): int {
		$header = (string) $request->get_header( 'authorization' );
		if ( ! self::available() || preg_match( '/\ABearer ([A-Za-z0-9_-]{43})\z/iD', $header, $matches ) !== 1 ) {
			return 0;
		}
		$grant = get_transient( self::key( 'access', $matches[1] ) );
		return is_array( $grant ) && $grant['resource'] === self::resource() && self::current_grant( $grant ) ? $grant['user'] : 0;
	}

	private static function current_grant( array $grant ): bool {
		$id = (int) ( $grant['user'] ?? 0 );
		return $id > 0 && hash_equals( self::generation( $id ), (string) $grant['generation'] )
			&& ( user_can( $id, 'edit_posts' ) || user_can( $id, 'edit_pages' ) );
	}

	private static function generation( int $id ): string {
		return (string) get_user_meta( $id, self::CONNECTION_META . '_' . get_current_blog_id(), true );
	}

	public static function disconnect(): void {
		$id = get_current_user_id();
		update_user_meta( $id, self::CONNECTION_META . '_' . get_current_blog_id(), self::random() );
		delete_user_meta( $id, self::ISSUED_META );
	}

	public static function connected(): bool {
		return (bool) get_user_meta( get_current_user_id(), self::ISSUED_META, true );
	}

	private static function param( WP_REST_Request $request, string $key ): string {
		$params = $request->get_body_params();
		$json   = $request->get_json_params();
		$value  = $params[ $key ] ?? $json[ $key ] ?? '';
		return is_string( $value ) && strlen( $value ) <= 10000 ? $value : '';
	}

	private static function reply( array $data, int $status = 200 ): WP_REST_Response {
		$response = new WP_REST_Response( $data, $status );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	private static function error( string $error, int $status = 400 ): WP_REST_Response {
		return self::reply( array( 'error' => $error ), $status );
	}

	private static function encode( string $bytes ): string {
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
	}

	private static function random(): string {
		return self::encode( random_bytes( 32 ) );
	}

	private static function key( string $purpose, string $token ): string {
		return 'usina_free_' . $purpose . '_' . hash( 'sha256', $token );
	}

	private static function seal( array $data, string $purpose ): string {
		$packed = self::encode( (string) wp_json_encode( $data ) );
		return $packed . '.' . self::signature( $packed, $purpose );
	}

	private static function signature( string $packed, string $purpose ): string {
		return self::encode( hash_hmac( 'sha256', self::resource() . ':' . $purpose . ':' . $packed, wp_salt( 'auth' ), true ) );
	}

	private static function open( string $sealed, string $purpose ): ?array {
		if ( strlen( $sealed ) > 15500 || ! str_contains( $sealed, '.' ) ) {
			return null;
		}
		[$packed, $signature] = explode( '.', $sealed, 2 );
		if ( ! hash_equals( self::signature( $packed, $purpose ), $signature ) ) {
			return null;
		}
		$raw = base64_decode( strtr( $packed, '-_', '+/' ), true );
		$data = false !== $raw ? json_decode( $raw, true ) : null;
		return is_array( $data ) ? $data : null;
	}
}
