<?php
/**
 * Streamable HTTP transport for the five Usina Free tools.
 *
 * @package UsinaEngine
 */

defined( 'ABSPATH' ) || exit;

final class Usina_Free_MCP {
	private const ROUTES = array( '/mcp/usina-oauth', '/mcp/usina' );
	private const VERSIONS = array( '2025-11-25', '2025-06-18', '2025-03-26' );

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( self::class, 'challenge' ), 10, 3 );
		add_filter( 'rest_pre_serve_request', array( self::class, 'empty_response' ), 10, 3 );
	}

	public static function routes(): void {
		foreach ( array( '/usina', '/usina-oauth' ) as $path ) {
			if ( '/usina-oauth' === $path && ! Usina_Free_OAuth::available() ) {
				continue;
			}
			register_rest_route( 'mcp', $path, array(
				'methods'             => 'GET,POST,DELETE',
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => array( self::class, 'permission' ),
			) );
		}
	}

	private static function origin( string $url ): string {
		$parts = wp_parse_url( $url );
		$scheme = is_array( $parts ) ? strtolower( $parts['scheme'] ?? '' ) : '';
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || empty( $parts['host'] ) ) {
			return '';
		}
		$port = (int) ( $parts['port'] ?? ( 'https' === $scheme ? 443 : 80 ) );
		return $scheme . '://' . strtolower( $parts['host'] ) . ':' . $port;
	}

	public static function permission( WP_REST_Request $request ): bool|WP_Error {
		$origin = (string) $request->get_header( 'origin' );
		if ( '' !== $origin && ! in_array( self::origin( $origin ), array( self::origin( home_url() ), self::origin( rest_url() ) ), true ) ) {
			return new WP_Error( 'usina_origin', __( 'This browser origin is not allowed.', 'usina-engine' ), array( 'status' => 403 ) );
		}
		if ( '/mcp/usina-oauth' === $request->get_route() ) {
			$allowed = Usina_Free_OAuth::authenticated_user( $request ) > 0;
		} else {
			// This route lets WordPress validate Application Passwords using its own REST authentication.
			$allowed = get_current_user_id() > 0 && current_user_can( 'read' );
		}
		return $allowed ? true : new WP_Error( 'usina_auth_required', __( 'MCP authentication is required.', 'usina-engine' ), array( 'status' => 401 ) );
	}

	public static function challenge( $response, WP_REST_Server $server, WP_REST_Request $request ) {
		if ( ! in_array( $request->get_route(), self::ROUTES, true ) ) {
			return $response;
		}
		$response->header( 'Cache-Control', 'no-store' );
		if ( 401 === $response->get_status() && '/mcp/usina-oauth' === $request->get_route() ) {
			$response->header( 'WWW-Authenticate', 'Bearer resource_metadata="' . esc_url_raw( Usina_Free_OAuth::discovery_url() ) . '", scope="mcp"' );
		}
		return $response;
	}

	public static function empty_response( bool $served, WP_HTTP_Response $response, WP_REST_Request $request ): bool {
		return $served || ( 202 === $response->get_status() && in_array( $request->get_route(), self::ROUTES, true ) );
	}

	public static function handle( WP_REST_Request $request ): WP_REST_Response {
		if ( 'POST' !== $request->get_method() ) {
			return new WP_REST_Response( null, 405, array( 'Allow' => 'POST' ) );
		}
		if ( strlen( $request->get_body() ) > 350000 ) {
			return self::failure( null, -32600, 'Request body is too large.', 413 );
		}
		$body = $request->get_json_params();
		if ( ! is_array( $body ) || ( $body['jsonrpc'] ?? null ) !== '2.0' || ! is_string( $body['method'] ?? null ) ) {
			return self::failure( null, -32600, 'Invalid Request', 400 );
		}
		if ( ! array_key_exists( 'id', $body ) ) {
			return new WP_REST_Response( null, 202 );
		}
		if ( ! is_int( $body['id'] ) && ! is_string( $body['id'] ) ) {
			return self::failure( null, -32600, 'Invalid Request', 400 );
		}
		$id = $body['id'];
		$params = $body['params'] ?? array();
		if ( ! is_array( $params ) ) {
			return self::failure( $id, -32602, 'Invalid params' );
		}
		$previous = get_current_user_id();
		$user = '/mcp/usina-oauth' === $request->get_route() ? Usina_Free_OAuth::authenticated_user( $request ) : $previous;
		if ( $user <= 0 ) {
			return self::failure( $id, -32000, 'Authentication required', 401 );
		}
		wp_set_current_user( $user );
		try {
			return match ( $body['method'] ) {
				'initialize' => self::success( $id, array(
					'protocolVersion' => in_array( $params['protocolVersion'] ?? '', self::VERSIONS, true )
						? $params['protocolVersion'] : self::VERSIONS[0],
					'capabilities'    => array( 'tools' => (object) array() ),
					'serverInfo'      => array( 'name' => 'usina-engine', 'title' => 'Usina Engine', 'version' => '1.0.0' ),
					'instructions'    => 'Read the WordPress site and prepare drafts for human review. Only the listed tools are available.',
				) ),
				'ping' => self::success( $id, (object) array() ),
				'tools/list' => self::success( $id, array( 'tools' => self::list_tools() ) ),
				'tools/call' => self::call_tool( $id, $params ),
				default => self::failure( $id, -32601, 'Method not found' ),
			};
		} finally {
			wp_set_current_user( $previous );
		}
	}

	private static function list_tools(): array {
		$list = array();
		foreach ( Usina_Free_Content::available() as $name => $definition ) {
			$list[] = array( 'name' => $name ) + $definition;
		}
		return $list;
	}

	private static function call_tool( int|string $id, array $params ): WP_REST_Response {
		$name = $params['name'] ?? '';
		$inputs = $params['arguments'] ?? array();
		if ( ! is_string( $name ) || ! is_array( $inputs ) || ! isset( Usina_Free_Content::available()[ $name ] ) ) {
			return self::failure( $id, -32602, 'Unknown tool or invalid arguments' );
		}
		$result = Usina_Free_Content::execute( $name, $inputs );
		if ( is_wp_error( $result ) ) {
			return self::success( $id, array(
				'isError' => true,
				'content' => array( array( 'type' => 'text', 'text' => $result->get_error_message() ) ),
			) );
		}
		return self::success( $id, array(
			'content' => array( array( 'type' => 'text', 'text' => (string) wp_json_encode( $result ) ) ),
			'structuredContent' => $result,
		) );
	}

	private static function success( int|string $id, object|array $result ): WP_REST_Response {
		return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ), 200 );
	}

	private static function failure( int|string|null $id, int $code, string $message, int $status = 200 ): WP_REST_Response {
		return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $message ) ), $status );
	}
}
