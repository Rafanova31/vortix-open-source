<?php
/**
 * Connection settings and optional opt-in.
 *
 * @package UsinaEngine
 */

defined( 'ABSPATH' ) || exit;

final class Usina_Free_Admin {
	private const PAGE = 'usina-engine';

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_usina_free_disconnect', array( self::class, 'disconnect' ) );
		add_action( 'admin_post_usina_free_email_opt_in', array( self::class, 'opt_in' ) );
		add_action( 'admin_init', array( self::class, 'privacy_policy' ) );
	}

	public static function menu(): void {
		add_menu_page( 'Usina Engine', 'Usina Engine', 'edit_posts', self::PAGE, array( self::class, 'render' ), 'dashicons-admin-links' );
	}

	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$url = Usina_Free_OAuth::resource();
		$email_endpoint = self::email_endpoint();
		?>
		<div class="wrap">
			<h1>Usina Engine</h1>
			<h2><?php esc_html_e( 'Connect your AI client', 'usina-engine' ); ?></h2>
			<p><strong><?php
			if ( Usina_Free_OAuth::connected() ) {
				esc_html_e( 'This WordPress account has authorized an MCP client.', 'usina-engine' );
			} else {
				esc_html_e( 'Waiting for OAuth authorization.', 'usina-engine' );
			}
			?></strong></p>
			<?php if ( Usina_Free_OAuth::available() ) : ?>
				<label for="usina-free-server"><?php esc_html_e( 'MCP server URL', 'usina-engine' ); ?></label>
				<p><input class="large-text code" id="usina-free-server" type="url" readonly value="<?php echo esc_url( $url ); ?>"></p>
				<ol>
					<li><?php esc_html_e( 'Add a remote MCP server in Claude, ChatGPT, Codex or another MCP client and paste the URL above.', 'usina-engine' ); ?></li>
					<li><?php esc_html_e( 'Choose OAuth. If your client asks for a registration method, select Dynamic Client Registration (DCR).', 'usina-engine' ); ?></li>
					<li><?php esc_html_e( 'Authorize the client with the WordPress account you use to edit posts or pages.', 'usina-engine' ); ?></li>
					<li><?php esc_html_e( 'Ask the client to read the site and create a draft. Open Posts or Pages to review it in WordPress.', 'usina-engine' ); ?></li>
				</ol>
			<?php else : ?>
				<p><?php esc_html_e( 'Use HTTPS on your WordPress site to enable OAuth connections.', 'usina-engine' ); ?></p>
			<?php endif; ?>
			<?php if ( Usina_Free_OAuth::connected() ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'usina_free_disconnect' ); ?>
					<input type="hidden" name="action" value="usina_free_disconnect">
					<?php submit_button( __( 'Disconnect my OAuth clients', 'usina-engine' ), 'secondary' ); ?>
				</form>
			<?php endif; ?>

			<hr>
			<h2><?php esc_html_e( 'Product news', 'usina-engine' ); ?></h2>
			<?php self::notice(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'usina_free_email_opt_in' ); ?>
				<input type="hidden" name="action" value="usina_free_email_opt_in">
				<label for="usina-free-email"><?php esc_html_e( 'Email address', 'usina-engine' ); ?></label>
				<p><input id="usina-free-email" name="email" type="email" autocomplete="email" <?php disabled( '' === $email_endpoint ); ?>></p>
				<p><label><input type="checkbox" name="consent" value="1" <?php disabled( '' === $email_endpoint ); ?>> <?php esc_html_e( 'Email me product news and tips from Vortix Creative. Optional.', 'usina-engine' ); ?></label></p>
				<?php if ( '' !== $email_endpoint ) : ?>
					<p><?php
						echo esc_html( sprintf(
							/* translators: %s: hostname receiving the optional email subscription. */
							__( 'If you subscribe, your email address is sent to %s for Vortix Creative product news.', 'usina-engine' ),
							(string) wp_parse_url( $email_endpoint, PHP_URL_HOST )
						) );
					?></p>
					<?php submit_button( __( 'Subscribe', 'usina-engine' ), 'secondary' ); ?>
				<?php else : ?>
					<p><?php esc_html_e( 'Email signup is not configured on this site.', 'usina-engine' ); ?></p>
				<?php endif; ?>
			</form>
			<hr>
			<p><a href="https://usina.vortixcreative.com/pro/#licenca"><?php esc_html_e( 'Explore the 7-day trial of Usina Engine Premium', 'usina-engine' ); ?></a></p>
		</div>
		<?php
	}

	public static function disconnect(): void {
		self::guard();
		check_admin_referer( 'usina_free_disconnect' );
		Usina_Free_OAuth::disconnect();
		self::return_to_page( 'disconnected' );
	}

	public static function opt_in(): void {
		self::guard();
		check_admin_referer( 'usina_free_email_opt_in' );
		$consent = isset( $_POST['consent'] ) && is_string( $_POST['consent'] ) ? sanitize_text_field( wp_unslash( $_POST['consent'] ) ) : '';
		$email   = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$url     = self::email_endpoint();
		if ( '1' !== $consent || ! is_email( $email ) || '' === $url ) {
			self::return_to_page( 'email-unavailable' );
			return;
		}

		$result = wp_safe_remote_post( $url, array(
			'timeout'     => 10,
			'redirection' => 0,
			'user-agent'  => 'Usina Engine Free',
			'headers'     => array( 'Content-Type' => 'application/json' ),
			'body'        => wp_json_encode( array( 'email' => $email ) ),
		) );
		$status = wp_remote_retrieve_response_code( $result );
		self::return_to_page( $status >= 200 && $status < 300 ? 'subscribed' : 'email-unavailable' );
	}

	private static function email_endpoint(): string {
		$url = defined( 'USINA_FREE_EMAIL_ENDPOINT' ) ? (string) constant( 'USINA_FREE_EMAIL_ENDPOINT' ) : '';
		$parts = wp_parse_url( $url );
		$host = strtolower( $parts['host'] ?? '' );
		if ( ( $parts['scheme'] ?? '' ) !== 'https' || ( 'vortixcreative.com' !== $host && ! str_ends_with( $host, '.vortixcreative.com' ) )
			|| ( $parts['port'] ?? 443 ) !== 443 || isset( $parts['user'] ) || isset( $parts['pass'] )
			|| isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
			return '';
		}
		return esc_url_raw( $url, array( 'https' ) );
	}

	private static function guard(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You cannot manage this Usina connection.', 'usina-engine' ), '', array( 'response' => 403 ) );
		}
	}

	private static function return_to_page( string $notice ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'usina_notice' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function notice(): void {
		// Display a fixed, non-sensitive message after the admin action redirects.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = isset( $_GET['usina_notice'] ) ? sanitize_key( wp_unslash( $_GET['usina_notice'] ) ) : '';
		$message = match ( $notice ) {
			'disconnected' => __( 'Your OAuth connections were disconnected.', 'usina-engine' ),
			'subscribed'   => __( 'Your email preference was sent.', 'usina-engine' ),
			'email-unavailable' => __( 'The email preference could not be sent. A valid email and consent are required.', 'usina-engine' ),
			default => '',
		};
		if ( '' !== $message ) {
			echo '<p role="status">' . esc_html( $message ) . '</p>';
		}
	}

	public static function privacy_policy(): void {
		wp_add_privacy_policy_content( 'Usina Engine', esc_html__(
			'Usina Engine shares the site information requested through MCP with your chosen AI client. OAuth connection data is stored in WordPress, and you can disconnect your OAuth clients on the Usina screen. Optional email updates are sent only when an email service has been configured for Usina and you submit your address with consent.',
			'usina-engine'
		) );
	}
}
