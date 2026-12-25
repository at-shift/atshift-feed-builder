<?php
/**
 * Feed configuration abilities exposed through the WordPress MCP Adapter.
 *
 * @package AtshiftFeedBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Atshift_Feed_Builder_MCP {
	const OPTION = 'atshift_feed_builder_mcp_access';

	private $adapters;
	private $configuration;

	public function __construct( $adapters ) {
		$this->adapters      = $adapters;
		$this->configuration = new Atshift_Feed_Builder_Configuration( $adapters );

		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
	}

	public static function access_mode() {
		$mode = get_option( self::OPTION, 'off' );
		return in_array( $mode, array( 'read', 'drafts' ), true ) ? $mode : 'off';
	}

	public function register_category() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			'atshift-feed-builder',
			array(
				'label'       => 'atshift Feed Builder',
				'description' => 'Configure and preview RSS and JSON feeds.',
			)
		);
	}

	public function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$format = array( 'type' => 'string', 'enum' => array( 'rss', 'json' ) );
		$id     = array( 'type' => 'integer', 'minimum' => 1 );
		$page   = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 1000 );
		$config = $this->candidate_schema( $format );
		$mode   = self::access_mode();

		$abilities = array(
			'get-feed-schema' => array(
				'Get feed schema', 'Get output fields, mapping sources, post types, taxonomies, and standard RSS destinations.',
				'get_feed_schema', array( 'format' => $format ), array( 'format' ),
			),
			'list-feeds'      => array(
				'List feeds', 'List draft and published feed configurations, 20 per page.',
				'list_feeds', array( 'page' => $page ), array(),
			),
			'get-feed'        => array(
				'Get feed', 'Read a saved feed configuration. Pass it to preview-feed or save-draft as configuration.',
				'get_feed', array( 'feed_id' => $id ), array( 'feed_id' ),
			),
			'search-filters'  => array(
				'Search feed filters', 'Find public taxonomy terms or authors of published content, 20 per page. Use their IDs in feed settings.',
				'search_filters',
				array(
					'kind'     => array( 'type' => 'string', 'enum' => array( 'authors', 'terms' ) ),
					'taxonomy' => array( 'type' => 'string', 'maxLength' => 32 ),
					'search'   => array( 'type' => 'string', 'maxLength' => 100 ),
					'page'     => $page,
				),
				array( 'kind' ),
			),
			'preview-feed'    => array(
				'Preview feed', 'Validate a proposed configuration and render up to one matching public item. For a taxonomy destination, supply a term_id to preview that term feed.',
				'preview_feed', array( 'configuration' => $config, 'term_id' => $id ), array( 'configuration' ),
			),
			'save-draft'      => array(
				'Save new feed draft', 'Create a new unpublished feed configuration. Returns the WordPress edit URL for review and publishing.',
				'save_draft', array( 'configuration' => $config ), array( 'configuration' ),
			),
		);

		foreach ( $abilities as $slug => $definition ) {
			list( $label, $description, $method, $properties, $required ) = $definition;
			$readonly = 'save-draft' !== $slug;
			wp_register_ability(
				'atshift-feed-builder/' . $slug,
				array(
					'label'               => $label,
					'description'         => $description,
					'category'            => 'atshift-feed-builder',
					'input_schema'        => $this->object_schema( $properties, $required ),
					'output_schema'       => array( 'type' => 'object', 'additionalProperties' => true ),
					'permission_callback' => static function () use ( $readonly ) {
						$mode = self::access_mode();
						return is_user_logged_in() && current_user_can( 'manage_atshift_feeds' )
							&& ( $readonly ? 'off' !== $mode : 'drafts' === $mode );
					},
					'execute_callback'    => array( $this, $method ),
					'meta'                => array(
						'public'       => false,
						'show_in_rest' => false,
						'mcp'          => array( 'type' => 'tool', 'public' => $readonly ? 'off' !== $mode : 'drafts' === $mode ),
						'annotations'  => array( 'readonly' => $readonly, 'destructive' => false, 'idempotent' => $readonly ),
					),
				)
			);
		}
	}

	private function object_schema( $properties, $required = array() ) {
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	private function candidate_schema( $format ) {
		$ids    = array( 'type' => 'array', 'maxItems' => 100, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) );
		$source = array( 'type' => 'string', 'maxLength' => 255 );
		$text   = array( 'type' => 'string', 'maxLength' => 10000 );

		return $this->object_schema(
			array(
				'format'           => $format,
				'title'            => array( 'type' => 'string', 'maxLength' => 200 ),
				'slug'             => array( 'type' => 'string', 'maxLength' => 200 ),
				'publication_mode' => array( 'type' => 'string', 'enum' => array( 'custom', 'standard' ) ),
				'standard_target'  => array( 'type' => 'string', 'maxLength' => 64 ),
				'settings'         => $this->object_schema(
					array(
						'post_types'     => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 50, 'items' => array( 'type' => 'string', 'maxLength' => 20 ) ),
						'authors'        => $ids,
						'taxonomy_terms' => array( 'type' => 'object', 'maxProperties' => 50, 'additionalProperties' => $ids ),
						'meta_filters'   => array(
							'type'     => 'array',
							'maxItems' => 5,
							'items'    => $this->object_schema(
								array(
									'key'     => $source,
									'compare' => array( 'type' => 'string', 'enum' => array( '=', '!=', 'LIKE', 'EXISTS', 'NOT EXISTS' ) ),
									'value'   => $text,
								),
								array( 'key', 'compare' )
							),
						),
						'item_limit'     => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100 ),
						'order_by'       => array( 'type' => 'string', 'enum' => array( 'published', 'modified' ) ),
						'cache_ttl'      => array( 'type' => 'integer', 'minimum' => 60, 'maximum' => DAY_IN_SECONDS ),
					)
				),
				'mappings'         => array(
					'type'                 => 'object',
					'maxProperties'        => 40,
					'additionalProperties' => $this->object_schema(
						array(
							'source'          => $source,
							'fixed'           => $text,
							'fallback_source' => $source,
							'fallback_fixed'  => $text,
						),
						array( 'source' )
					),
				),
			),
			array( 'format' )
		);
	}

	private function public_post_types() {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		return $types;
	}

	public function get_feed_schema( $input ) {
		$format = $input['format'];
		$fields = Atshift_Feed_Builder_Schema::get_fields( $format );
		foreach ( $fields as &$field ) {
			if ( $field['automatic'] ) {
				continue;
			}
			$field['source_options']   = $this->source_options( $field );
			$field['manual_adapters'] = array();
			foreach ( $field['adapters'] as $id ) {
				if ( $this->configuration->is_manual_adapter( $id ) && $this->configuration->is_adapter_available( $this->adapters[ $id ] ) ) {
					$field['manual_adapters'][ $id ] = $this->configuration->get_adapter_label( $this->adapters[ $id ] );
				}
			}
			unset( $field['sources'], $field['adapters'] );
		}
		unset( $field );

		$types      = wp_list_pluck( $this->public_post_types(), 'label' );
		$taxonomies = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $id => $taxonomy ) {
			$attached = array_values( array_intersect( $taxonomy->object_type, array_keys( $types ) ) );
			if ( $attached ) {
				$taxonomies[ $id ] = array( 'label' => $taxonomy->label, 'post_types' => $attached );
			}
		}

		return array(
			'format'           => $format,
			'fields'           => $fields,
			'post_types'       => $types,
			'taxonomies'       => $taxonomies,
			'standard_targets' => 'rss' === $format ? Atshift_Feed_Builder_Plugin::get_standard_targets() : array(),
		);
	}

	private function source_options( $field ) {
		$options = $this->configuration->get_standard_source_options( $field );
		$options['fixed'] = __( 'Fixed value', 'atshift-feed-builder' );
		if ( ! $field['required'] || $field['allow_fallback'] ) {
			$options['none'] = __( 'Do not output', 'atshift-feed-builder' );
		}

		foreach ( $field['adapters'] as $id ) {
			if ( ! isset( $this->adapters[ $id ] ) || $this->configuration->is_manual_adapter( $id ) || ! $this->configuration->is_adapter_available( $this->adapters[ $id ] ) ) {
				continue;
			}
			$options += $this->configuration->get_adapter_field_options( $this->adapters[ $id ], $field, false );
		}
		return $options;
	}

	public function list_feeds( $input ) {
		$page  = (int) ( $input['page'] ?? 1 );
		$feeds = get_posts(
			array(
				'post_type'      => Atshift_Feed_Builder_Plugin::POST_TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 21,
				'offset'         => ( $page - 1 ) * 20,
				'orderby'        => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
				'no_found_rows'  => true,
			)
		);
		return array( 'feeds' => array_map( array( $this, 'feed_summary' ), array_slice( $feeds, 0, 20 ) ), 'has_more' => count( $feeds ) > 20 );
	}

	private function feed_summary( $feed ) {
		return array(
			'feed_id'  => $feed->ID,
			'title'    => $feed->post_title,
			'status'   => $feed->post_status,
			'format'   => Atshift_Feed_Builder_Plugin::get_feed_format( $feed->ID ),
			'edit_url' => get_edit_post_link( $feed->ID, 'raw' ),
		);
	}

	public function get_feed( $input ) {
		$feed = get_post( (int) $input['feed_id'] );
		if ( ! $feed || Atshift_Feed_Builder_Plugin::POST_TYPE !== $feed->post_type || ! in_array( $feed->post_status, array( 'publish', 'draft' ), true ) ) {
			return new WP_Error( 'atfb_feed_not_found', 'No draft or published feed was found with that ID.' );
		}

		$mode = Atshift_Feed_Builder_Plugin::get_publication_mode( $feed->ID );
		$data = $this->feed_summary( $feed );
		$data['publication_mode'] = $mode;
		$data['discovery'] = 'custom' === $mode && '1' === get_post_meta( $feed->ID, '_atfb_discovery', true );
		$settings = Atshift_Feed_Builder_Plugin::get_feed_settings( $feed->ID );
		unset( $settings['formats'] );
		$data['configuration'] = array(
			'format'           => $data['format'],
			'title'            => $data['title'],
			'slug'             => $feed->post_name,
			'publication_mode' => $mode,
			'settings'         => $settings,
			'mappings'         => Atshift_Feed_Builder_Plugin::get_mappings( $feed->ID, $data['format'] ),
		);
		if ( 'custom' !== $mode ) {
			$data['configuration']['standard_target'] = Atshift_Feed_Builder_Plugin::get_standard_target( $feed->ID );
		}
		return $data;
	}

	public function search_filters( $input ) {
		$offset = ( (int) ( $input['page'] ?? 1 ) - 1 ) * 20;
		$search = sanitize_text_field( $input['search'] ?? '' );
		if ( 'authors' === $input['kind'] ) {
			$args = array(
				'fields'              => array( 'ID', 'display_name' ),
				'has_published_posts' => array_keys( $this->public_post_types() ),
				'number'              => 21,
				'offset'              => $offset,
				'orderby'             => array( 'display_name' => 'ASC', 'ID' => 'ASC' ),
				'count_total'         => false,
			);
			if ( '' !== $search ) {
				$args['search']         = '*' . $search . '*';
				$args['search_columns'] = array( 'display_name' );
			}
			$matches = get_users( $args );
			$items   = array_map(
				static function ( $user ) {
					return array( 'id' => (int) $user->ID, 'label' => $user->display_name );
				},
				$matches
			);
		} else {
			$taxonomy = get_taxonomy( $input['taxonomy'] ?? '' );
			if ( ! $taxonomy || ! $taxonomy->public || ! array_intersect( $taxonomy->object_type, array_keys( $this->public_post_types() ) ) ) {
				return new WP_Error( 'atfb_invalid_taxonomy', 'Choose a public taxonomy from get-feed-schema.' );
			}
			$matches = get_terms(
				array(
					'taxonomy'               => $taxonomy->name,
					'hide_empty'             => false,
					'search'                 => $search,
					'number'                 => 21,
					'offset'                 => $offset,
					'update_term_meta_cache' => false,
				)
			);
			if ( is_wp_error( $matches ) ) {
				return $matches;
			}
			$items = array_map(
				static function ( $term ) {
					return array( 'id' => $term->term_id, 'label' => $term->name, 'parent' => $term->parent );
				},
				$matches
			);
		}
		return array( 'items' => array_slice( $items, 0, 20 ), 'has_more' => count( $items ) > 20 );
	}

	private function prepare_configuration( $raw ) {
		$format   = $raw['format'];
		$mode     = $raw['publication_mode'] ?? 'custom';
		$target   = $raw['standard_target'] ?? 'posts';
		$targets  = Atshift_Feed_Builder_Plugin::get_standard_targets();
		if ( 'standard' === $mode && ( 'rss' !== $format || ! isset( $targets[ $target ] ) ) ) {
			return new WP_Error( 'atfb_invalid_destination', 'Choose a standard RSS destination from get-feed-schema.' );
		}
		if ( 'custom' === $mode && isset( $raw['standard_target'] ) ) {
			return new WP_Error( 'atfb_invalid_destination', 'standard_target requires publication_mode standard.' );
		}

		$settings_raw = $raw['settings'] ?? array();
		$settings     = $this->configuration->sanitize_settings( $settings_raw, 'standard' === $mode ? $targets[ $target ]['post_types'] : null );
		foreach ( array( 'post_types', 'authors' ) as $key ) {
			if ( isset( $settings_raw[ $key ] ) && array_diff( $settings_raw[ $key ], $settings[ $key ] ) ) {
				return new WP_Error( 'atfb_invalid_filters', sprintf( 'One or more %s are unavailable for this feed.', $key ) );
			}
		}
		foreach ( $settings_raw['taxonomy_terms'] ?? array() as $taxonomy => $ids ) {
			if ( array_diff( $ids, $settings['taxonomy_terms'][ $taxonomy ] ?? array() ) ) {
				return new WP_Error( 'atfb_invalid_filters', 'A term does not belong to a public taxonomy of the selected post types.' );
			}
		}
		foreach ( $settings_raw['meta_filters'] ?? array() as $filter ) {
			if ( ! Atshift_Feed_Builder_Post_Meta_Adapter::is_allowed_key( $filter['key'] ) ) {
				return new WP_Error( 'atfb_invalid_filters', 'A custom field filter key is unavailable.' );
			}
		}

		$fields   = Atshift_Feed_Builder_Schema::get_fields( $format );
		$mappings = $raw['mappings'] ?? array();
		foreach ( $mappings as $key => $mapping ) {
			$field = $fields[ $key ] ?? null;
			if ( ! $field || $field['automatic'] || ( ! $field['allow_fallback'] && ( isset( $mapping['fallback_source'] ) || isset( $mapping['fallback_fixed'] ) ) ) ) {
				return new WP_Error( 'atfb_invalid_mapping', sprintf( 'Mapping or fallback is unavailable for %s.', $key ) );
			}
			$options = $this->source_options( $field );
			foreach ( array( 'source', 'fallback_source' ) as $slot ) {
				if ( ! isset( $mapping[ $slot ] ) ) {
					continue;
				}
				$source  = $mapping[ $slot ];
				$adapter = explode( ':', $source, 2 )[0];
				$allowed = isset( $options[ $source ] )
					|| ( $this->configuration->is_manual_adapter( $adapter ) && $this->configuration->is_allowed_source( $source, $field, '' ) );
				if ( ! $allowed || ( 'source' === $slot && $field['required'] && 'none' === $source ) ) {
					return new WP_Error( 'atfb_invalid_mapping', sprintf( 'The %s mapping for %s is invalid, unavailable, or marked sensitive.', $slot, $key ) );
				}
			}
		}

		$title = sanitize_text_field( $raw['title'] ?? '' );
		$slug  = sanitize_title( $raw['slug'] ?? $title );
		if ( isset( $raw['slug'] ) && '' !== $raw['slug'] && '' === $slug ) {
			return new WP_Error( 'atfb_invalid_slug', 'Provide a slug that WordPress can use in a feed URL.' );
		}

		return array(
			'format'           => $format,
			'title'            => $title,
			'slug'             => $slug,
			'publication_mode' => $mode,
			'standard_target'  => $target,
			'settings'         => $settings,
			'mappings'         => $this->configuration->sanitize_mappings( $format, $mappings, array() ),
		);
	}

	public function preview_feed( $input ) {
		$config = $this->prepare_configuration( $input['configuration'] );
		if ( is_wp_error( $config ) ) {
			return $config;
		}

		$context = array();
		$target  = $config['standard_target'];
		if ( 'standard' === $config['publication_mode'] && 0 === strpos( $target, 'taxonomy:' ) ) {
			$taxonomy = substr( $target, strlen( 'taxonomy:' ) );
			$term     = get_term( (int) ( $input['term_id'] ?? 0 ), $taxonomy );
			if ( ! $term instanceof WP_Term ) {
				return new WP_Error( 'atfb_invalid_term', 'Choose a term_id for the standard taxonomy feed preview.' );
			}
			$context = array( 'taxonomy' => $taxonomy, 'term_id' => $term->term_id );
		} elseif ( isset( $input['term_id'] ) ) {
			return new WP_Error( 'atfb_invalid_term', 'term_id applies to a standard taxonomy feed preview.' );
		}
		if ( 'standard' === $config['publication_mode'] ) {
			$url = Atshift_Feed_Builder_Plugin::get_standard_target_url( $target, $term ?? null );
			if ( is_string( $url ) && '' !== $url ) {
				$context['feed_url'] = $url;
			}
		}
		$feed                      = new WP_Post( (object) array( 'ID' => 0, 'post_name' => $config['slug'] ?: 'preview', 'post_modified_gmt' => gmdate( 'Y-m-d H:i:s' ) ) );
		$settings                  = $config['settings'];
		$settings['item_limit']     = 1;
		$renderer                  = new Atshift_Feed_Builder_Renderer( $this->adapters );
		$user_id                   = get_current_user_id();

		// Content filters and adapters should see the same user as in a public feed request.
		wp_set_current_user( 0 );
		try {
			$result = $renderer->generate( $feed, $config['format'], $settings, $config['mappings'], true, $context );
		} finally {
			wp_set_current_user( $user_id );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'format'     => $config['format'],
			'item_count' => $result['item_count'],
			'preview'    => $result['preview'],
			'body'       => $result['body'],
		);
	}

	public function save_draft( $input ) {
		$config = $this->prepare_configuration( $input['configuration'] );
		if ( is_wp_error( $config ) ) {
			return $config;
		}
		if ( '' === $config['title'] ) {
			return new WP_Error( 'atfb_missing_title', 'Provide a title for the new feed draft.' );
		}

		$meta = array(
			'_atfb_format'           => $config['format'],
			'_atfb_settings'         => $config['settings'],
			'_atfb_mappings'         => $config['mappings'],
			'_atfb_publication_mode' => $config['publication_mode'],
			'_atfb_discovery'        => '0',
		);
		if ( 'standard' === $config['publication_mode'] ) {
			$meta['_atfb_standard_target'] = $config['standard_target'];
		}
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => Atshift_Feed_Builder_Plugin::POST_TYPE,
					'post_status' => 'draft',
					'post_title'  => $config['title'],
					'post_name'   => $config['slug'],
					'meta_input'  => $meta,
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return new WP_Error( 'atfb_draft_save_failed', 'The feed draft could not be created.' );
		}
		$feed = get_post( $post_id );
		foreach ( $meta as $key => $value ) {
			if ( $value !== get_post_meta( $post_id, $key, true ) ) {
				wp_delete_post( $post_id, true );
				return new WP_Error( 'atfb_draft_save_failed', 'The feed configuration could not be saved.' );
			}
		}
		return $this->feed_summary( $feed );
	}
}
