<?php
/**
 * The complete tool and capability boundary for Usina Free.
 *
 * @package UsinaEngine
 */

defined( 'ABSPATH' ) || exit;

final class Usina_Free_Content {
	private const TYPES = array( 'post', 'page' );

	public static function tools(): array {
		$type = array( 'type' => 'string', 'enum' => self::TYPES );
		$id = array( 'type' => 'integer', 'minimum' => 1 );
		$title = array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 300 );
		$body = array( 'type' => 'string', 'maxLength' => 80000 );

		return array(
			'usina_site_info' => self::tool( 'Read public site settings and names and versions of the active theme and installed plugins.', array(), array(), true ),
			'usina_list_content' => self::tool(
				'List public posts and pages or drafts you can edit.',
				array(
					'type'   => $type,
					'status' => array( 'type' => 'string', 'enum' => array( 'publish', 'draft' ) ),
					'page'   => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 10000 ),
				),
				array(),
				true
			),
			'usina_read_content' => self::tool( 'Read a public post or page, or a draft you can edit.', array( 'id' => $id ), array( 'id' ), true ),
			'usina_create_draft' => self::tool(
				'Create a WordPress post or page for human review. It stays in draft.',
				array( 'type' => $type, 'title' => $title, 'content' => $body ),
				array( 'type', 'title', 'content' )
			),
			'usina_edit_draft' => self::tool(
				'Edit the title or content of an editable draft. It stays in draft.',
				array( 'id' => $id, 'title' => $title, 'content' => $body ),
				array( 'id' )
			),
		);
	}

	private static function tool( string $description, array $fields, array $required, bool $read_only = false ): array {
		return array(
			'description' => $description,
			'inputSchema' => array(
				'type'                 => 'object',
				'properties'           => (object) $fields,
				'required'             => $required,
				'additionalProperties' => false,
			),
			'annotations' => array( 'readOnlyHint' => $read_only, 'destructiveHint' => false, 'openWorldHint' => false ),
		);
	}

	public static function available(): array {
		$tools = self::tools();
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
			unset( $tools['usina_create_draft'], $tools['usina_edit_draft'] );
		}
		return $tools;
	}

	public static function execute( string $name, array $args ): array|WP_Error {
		$schema = self::available()[ $name ]['inputSchema'] ?? null;
		if ( null === $schema || ! current_user_can( 'read' ) ) {
			return self::denied();
		}
		$schema['properties'] = (array) $schema['properties'];
		if ( is_wp_error( rest_validate_value_from_schema( $args, $schema, 'arguments' ) ) ) {
			return new WP_Error( 'usina_bad_arguments', __( 'Use only the inputs listed for this tool.', 'usina-engine' ) );
		}

		return match ( $name ) {
			'usina_site_info'     => self::site_info(),
			'usina_list_content'  => self::listing( $args ),
			'usina_read_content'  => self::read( (int) $args['id'] ),
			'usina_create_draft'  => self::create_draft( $args ),
			'usina_edit_draft'    => self::edit_draft( $args ),
			default              => self::denied(),
		};
	}

	private static function denied(): WP_Error {
		return new WP_Error( 'usina_forbidden', __( 'This action is outside the permissions of the connection.', 'usina-engine' ) );
	}

	private static function site_info(): array {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$theme   = wp_get_theme();
		$plugins = array();
		foreach ( get_plugins() as $file => $plugin ) {
			$plugins[] = array(
				'name'    => self::plain( $plugin['Name'], 200 ),
				'version' => self::plain( $plugin['Version'], 60 ),
				'active'  => is_plugin_active( $file ),
			);
		}
		return array(
			'name'        => self::plain( get_bloginfo( 'name' ), 200 ),
			'description' => self::plain( get_bloginfo( 'description' ), 400 ),
			'url'         => home_url( '/' ),
			'language'    => get_bloginfo( 'language' ),
			'theme'       => array(
				'name'    => self::plain( $theme->get( 'Name' ), 200 ),
				'version' => self::plain( $theme->get( 'Version' ), 60 ),
			),
			'plugins'     => $plugins,
		);
	}

	private static function listing( array $args ): array|WP_Error {
		$type = $args['type'] ?? 'post';
		$status = $args['status'] ?? 'publish';
		if ( 'draft' === $status && ! self::can_create( $type ) ) {
			return self::denied();
		}
		$query_args = array(
			'post_type'      => $type,
			'post_status'    => $status,
			'has_password'   => false,
			'posts_per_page' => 20,
			'paged'          => (int) ( $args['page'] ?? 1 ),
			'orderby'        => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
			'no_found_rows'  => true,
		);
		$object = get_post_type_object( $type );
		if ( 'draft' === $status && ! current_user_can( $object->cap->edit_others_posts ) ) {
			$query_args['author'] = get_current_user_id();
		}
		$query = new WP_Query( $query_args );
		$items = array();
		foreach ( $query->posts as $item ) {
			if ( self::can_read( $item ) ) {
				$items[] = self::summary( $item );
			}
		}
		return array( 'items' => $items, 'page' => $query_args['paged'] );
	}

	private static function can_read( ?WP_Post $post ): bool {
		return $post && in_array( $post->post_type, self::TYPES, true ) && '' === $post->post_password
			&& ( ( 'publish' === $post->post_status && is_post_publicly_viewable( $post ) )
				|| ( 'draft' === $post->post_status && current_user_can( 'edit_post', $post->ID ) ) );
	}

	private static function read( int $id ): array|WP_Error {
		$post = get_post( $id );
		if ( ! self::can_read( $post ) ) {
			return self::denied();
		}
		return self::summary( $post ) + array( 'content' => self::plain( $post->post_content, 16000 ) );
	}

	private static function summary( WP_Post $post ): array {
		return array(
			'id'     => $post->ID,
			'type'   => $post->post_type,
			'status' => $post->post_status,
			'title'  => self::plain( $post->post_title, 300 ),
			'url'    => 'publish' === $post->post_status ? get_permalink( $post ) : null,
		);
	}

	private static function plain( string $value, int $limit ): string {
		$text = wp_strip_all_tags( strip_shortcodes( $value ) );
		$text = preg_replace( '/\b(?:password|passwd|secret|(?:api[_ -]?key|access[_ -]?token|refresh[_ -]?token))\s*[:=]\s*(?:"[^"]*"|\x27[^\x27]*\x27|[^\s,;]+)/iu', '[redacted]', $text ) ?? '';
		$text = preg_replace( '/\bBearer\s+[A-Za-z0-9._~+\/=-]+|\b(?:sk_(?:live|test)_[A-Za-z0-9]+|sk-[A-Za-z0-9_-]{12,}|eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+)/i', '[redacted]', $text ) ?? '';
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $limit, 'UTF-8' );
		}
		return wp_check_invalid_utf8( substr( $text, 0, $limit ), true );
	}

	private static function can_create( string $type ): bool {
		$object = get_post_type_object( $type );
		return in_array( $type, self::TYPES, true ) && $object && current_user_can( $object->cap->create_posts );
	}

	private static function draft_content( string $text ): string {
		// Store inert text and approved post HTML. Shortcodes and block comments must not become executable content.
		$text = preg_replace( '/<!--.*?(?:-->|$)/s', '', $text ) ?? '';
		$text = wp_kses_post( $text );
		return strtr( $text, array( '[' => '&#91;', ']' => '&#93;' ) );
	}

	private static function create_draft( array $args ): array|WP_Error {
		if ( ! self::can_create( $args['type'] ) || '' === sanitize_text_field( $args['title'] ) ) {
			return self::denied();
		}
		$post = array(
			'post_type'    => $args['type'],
			'post_status'  => 'draft',
			'post_author'  => get_current_user_id(),
			'post_title'   => sanitize_text_field( $args['title'] ),
			'post_content' => self::draft_content( $args['content'] ),
		);
		return self::save( $post );
	}

	private static function edit_draft( array $args ): array|WP_Error {
		$id   = (int) $args['id'];
		$post = get_post( $id );
		if ( ! $post || 'draft' !== $post->post_status || ! self::can_read( $post ) ) {
			return self::denied();
		}
		if ( ! isset( $args['title'] ) && ! isset( $args['content'] ) ) {
			return new WP_Error( 'usina_no_changes', __( 'Provide a title or content to edit.', 'usina-engine' ) );
		}

		$lock = 'usina_free_draft_lock_' . $id;
		if ( ! add_option( $lock, time(), '', false ) ) {
			if ( (int) get_option( $lock ) > time() - 120 || ! delete_option( $lock ) || ! add_option( $lock, time(), '', false ) ) {
				return new WP_Error( 'usina_busy', __( 'A draft update is already in progress. Try again.', 'usina-engine' ) );
			}
		}
		try {
			clean_post_cache( $id );
			$post = get_post( $id );
			require_once ABSPATH . 'wp-admin/includes/post.php';
			if ( ! $post || 'draft' !== $post->post_status || ! self::can_read( $post ) || wp_check_post_lock( $id ) ) {
				return self::denied();
			}
			$changes = array( 'ID' => $id, 'post_status' => 'draft' );
			if ( isset( $args['title'] ) ) {
				$changes['post_title'] = sanitize_text_field( $args['title'] );
			}
			if ( isset( $args['content'] ) ) {
				$changes['post_content'] = self::draft_content( $args['content'] );
			}
			return self::save( $changes );
		} finally {
			delete_option( $lock );
		}
	}

	private static function save( array $post ): array|WP_Error {
		$update = isset( $post['ID'] );
		$guard = static function ( bool $empty, array $data ) use ( $post, $update ): bool {
			if ( ! $update || (int) ( $data['ID'] ?? 0 ) !== $post['ID'] ) {
				return $empty;
			}
			clean_post_cache( $post['ID'] );
			return $empty || 'draft' !== get_post_status( $post['ID'] ) || ! current_user_can( 'edit_post', $post['ID'] );
		};
		$force_draft = static function ( array $data, array $original ) use ( $post, $update ): array {
			if ( ( $update && (int) ( $original['ID'] ?? 0 ) === $post['ID'] )
				|| ( ! $update && empty( $original['ID'] ) && ( $original['post_type'] ?? '' ) === $post['post_type'] ) ) {
				$data['post_status'] = 'draft';
			}
			return $data;
		};
		add_filter( 'wp_insert_post_empty_content', $guard, PHP_INT_MAX, 2 );
		add_filter( 'wp_insert_post_data', $force_draft, PHP_INT_MAX, 2 );
		try {
			$id = $update ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
		} finally {
			remove_filter( 'wp_insert_post_empty_content', $guard, PHP_INT_MAX );
			remove_filter( 'wp_insert_post_data', $force_draft, PHP_INT_MAX );
		}
		if ( is_wp_error( $id ) || ! $id || 'draft' !== get_post_status( $id ) ) {
			return new WP_Error( 'usina_draft_failed', __( 'The draft could not be saved safely. Check its status in WordPress.', 'usina-engine' ) );
		}
		return array( 'id' => $id, 'status' => 'draft', 'review_url' => get_edit_post_link( $id, 'raw' ) );
	}
}
