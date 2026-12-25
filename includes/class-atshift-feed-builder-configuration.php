<?php
/**
 * Shared mapping options and configuration validation.
 *
 * @package AtshiftFeedBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Atshift_Feed_Builder_Configuration {
	private $adapters;

	public function __construct( $adapters ) {
		$this->adapters = $adapters;
	}

	public function is_manual_adapter( $adapter_id ) {
		return isset( $this->adapters[ $adapter_id ] ) && $this->adapters[ $adapter_id ] instanceof Atshift_Feed_Builder_Manual_Source_Adapter;
	}

	public function get_standard_source_options( $field ) {
		$labels = array(
			'site:name'               => __( 'Site name', 'atshift-feed-builder' ),
			'site:post_type_and_name' => __( 'Post type name + site name', 'atshift-feed-builder' ),
			'site:description'        => __( 'Site tagline', 'atshift-feed-builder' ),
			'site:url'                => __( 'Site URL', 'atshift-feed-builder' ),
			'site:language'           => __( 'Site language', 'atshift-feed-builder' ),
			'site:icon'               => __( 'Site icon URL', 'atshift-feed-builder' ),
			'post:title'              => __( 'Post title', 'atshift-feed-builder' ),
			'post:url'                => __( 'Post permalink', 'atshift-feed-builder' ),
			'post:stable_id'          => __( 'Stable post ID', 'atshift-feed-builder' ),
			'post:excerpt'            => __( 'Post excerpt (generated from content if empty)', 'atshift-feed-builder' ),
			'post:content_html'       => __( 'Post content (HTML)', 'atshift-feed-builder' ),
			'post:published'          => __( 'Published date', 'atshift-feed-builder' ),
			'post:modified'           => __( 'Modified date', 'atshift-feed-builder' ),
			'post:featured_image'     => __( 'Featured image URL', 'atshift-feed-builder' ),
			'post:terms'              => __( 'All public taxonomy terms', 'atshift-feed-builder' ),
			'post:categories'         => __( 'Categories only', 'atshift-feed-builder' ),
			'post:tags'               => __( 'Tags only', 'atshift-feed-builder' ),
			'post:custom_terms'       => __( 'Public custom taxonomy terms only', 'atshift-feed-builder' ),
			'author:name'             => __( 'Display name', 'atshift-feed-builder' ),
			'author:url'              => __( 'Author archive URL', 'atshift-feed-builder' ),
			'author:avatar'           => __( 'Avatar URL', 'atshift-feed-builder' ),
		);
		$options = array();

		foreach ( $field['sources'] as $source ) {
			if ( isset( $labels[ $source ] ) ) {
				$options[ $source ] = $labels[ $source ];
			}
		}

		return $options;
	}

	public function get_adapter_field_options( $adapter, $field, $include_sensitive = true ) {
		$options = array();
		try {
			$definitions = (array) $adapter->get_fields();
		} catch ( Throwable $error ) {
			$definitions = array();
		}

		foreach ( $definitions as $definition ) {
			if ( ! is_array( $definition ) || empty( $definition['id'] ) || empty( $definition['label'] ) || empty( $definition['type'] ) || ! is_scalar( $definition['label'] ) || ! is_scalar( $definition['type'] ) ) {
				continue;
			}

			$field_id = sanitize_key( $definition['id'] );
			if ( '' === $field_id || $field_id !== (string) $definition['id'] ) {
				continue;
			}

			if ( ( ! $include_sensitive && ! empty( $definition['sensitive'] ) ) || ! $this->is_compatible_adapter_type( $definition['type'], $field['type'] ) ) {
				continue;
			}

			$label = $definition['label'];
			if ( ! empty( $definition['sensitive'] ) ) {
				$label .= ' - ' . __( 'may contain personal information', 'atshift-feed-builder' );
			}
			$options[ $adapter->get_id() . ':' . $field_id ] = $label;
		}

		return $options;
	}

	public function get_adapter_label( $adapter ) {
		try {
			$label = (string) $adapter->get_label();
			return '' !== $label ? $label : $adapter->get_id();
		} catch ( Throwable $error ) {
			return $adapter->get_id();
		}
	}

	public function is_adapter_available( $adapter ) {
		try {
			return (bool) $adapter->is_available();
		} catch ( Throwable $error ) {
			return false;
		}
	}

	private function is_compatible_adapter_type( $source_type, $target_type ) {
		$compatible = array(
			'string'   => array( 'string', 'number', 'boolean', 'url' ),
			'url'      => array( 'string', 'url', 'image' ),
			'html'     => array( 'string', 'html' ),
			'datetime' => array( 'string', 'number' ),
			'list'     => array( 'string', 'list' ),
		);

		return isset( $compatible[ $target_type ] ) && in_array( $source_type, $compatible[ $target_type ], true );
	}

	public function sanitize_settings( $raw, $post_types_override = null ) {
		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'] );
		$requested_types = is_array( $post_types_override ) ? $post_types_override : (array) ( $raw['post_types'] ?? array() );
		$post_types   = array_values( array_intersect( array_map( 'sanitize_key', $requested_types ), $public_types ) );
		$post_types   = empty( $post_types ) ? array( 'post' ) : $post_types;

		$requested_authors = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $raw['authors'] ?? array() ) ) ) ) );
		$authors           = empty( $requested_authors ) ? array() : array_map(
			'intval',
			get_users( array( 'include' => $requested_authors, 'fields' => 'ID' ) )
		);

		$taxonomy_terms     = array();
		$object_taxonomies  = get_object_taxonomies( $post_types, 'names' );
		$public_taxonomies  = get_taxonomies( array( 'public' => true ), 'names' );
		$allowed_taxonomies = array_intersect( $object_taxonomies, $public_taxonomies );
		foreach ( (array) ( $raw['taxonomy_terms'] ?? array() ) as $taxonomy => $term_ids ) {
			$taxonomy = sanitize_key( $taxonomy );
			if ( ! in_array( $taxonomy, $allowed_taxonomies, true ) ) {
				continue;
			}
			$valid_terms = array();
			foreach ( array_unique( array_map( 'absint', (array) $term_ids ) ) as $term_id ) {
				if ( $term_id && term_exists( $term_id, $taxonomy ) ) {
					$valid_terms[] = $term_id;
				}
			}
			if ( ! empty( $valid_terms ) ) {
				$taxonomy_terms[ $taxonomy ] = $valid_terms;
			}
		}

		$meta_filters     = array();
		$allowed_compares = array( '=', '!=', 'LIKE', 'EXISTS', 'NOT EXISTS' );
		foreach ( array_slice( (array) ( $raw['meta_filters'] ?? array() ), 0, 5 ) as $filter ) {
			if ( ! is_array( $filter ) ) {
				continue;
			}
			$key     = sanitize_key( $filter['key'] ?? '' );
			$compare = strtoupper( sanitize_text_field( $filter['compare'] ?? '=' ) );
			if ( ! Atshift_Feed_Builder_Post_Meta_Adapter::is_allowed_key( $key ) || ! in_array( $compare, $allowed_compares, true ) ) {
				continue;
			}
			$meta_filters[] = array(
				'key'     => $key,
				'compare' => $compare,
				'value'   => in_array( $compare, array( 'EXISTS', 'NOT EXISTS' ), true ) ? '' : sanitize_text_field( $filter['value'] ?? '' ),
			);
		}

		return array(
			'post_types'     => $post_types,
			'authors'        => $authors,
			'taxonomy_terms' => $taxonomy_terms,
			'meta_filters'   => $meta_filters,
			'item_limit'     => max( 1, min( 100, absint( $raw['item_limit'] ?? 20 ) ) ),
			'order_by'       => 'modified' === ( $raw['order_by'] ?? '' ) ? 'modified' : 'published',
			'cache_ttl'      => max( 60, min( DAY_IN_SECONDS, absint( $raw['cache_ttl'] ?? 900 ) ) ),
		);
	}

	public function sanitize_mappings( $format, $raw, $current ) {
		$schema   = Atshift_Feed_Builder_Schema::get_fields( $format );
		$defaults = Atshift_Feed_Builder_Schema::get_default_mappings( $format );
		$mappings = array();
		foreach ( $defaults as $key => $default ) {
			$field  = $schema[ $key ];
			$source = sanitize_text_field( $raw[ $key ]['source'] ?? $default['source'] );
			$fixed  = sanitize_textarea_field( $raw[ $key ]['fixed'] ?? '' );

			if ( ! $this->is_allowed_source( $source, $field, $current[ $key ]['source'] ?? '' ) ) {
				$source = $default['source'];
			}
			if ( ! empty( $field['required'] ) && 'none' === $source ) {
				$source = $default['source'];
			}

			$mappings[ $key ] = array( 'source' => $source, 'fixed' => $fixed );

			if ( ! empty( $field['allow_fallback'] ) ) {
				$fallback_source = sanitize_text_field( $raw[ $key ]['fallback_source'] ?? $default['fallback_source'] );
				$fallback_fixed  = sanitize_textarea_field( $raw[ $key ]['fallback_fixed'] ?? '' );
				if ( ! $this->is_allowed_source( $fallback_source, $field, $current[ $key ]['fallback_source'] ?? '' ) ) {
					$fallback_source = $default['fallback_source'];
				}
				$mappings[ $key ]['fallback_source'] = $fallback_source;
				$mappings[ $key ]['fallback_fixed']  = $fallback_fixed;
			}
		}

		return $mappings;
	}

	public function is_allowed_source( $source, $field, $current_source ) {
		if ( isset( $this->get_standard_source_options( $field )[ $source ] ) || in_array( $source, array( 'fixed', 'none' ), true ) ) {
			return true;
		}
		if ( $source === $current_source && (bool) preg_match( '/^[a-z0-9_-]+:[a-z0-9_-]+$/', $source ) ) {
			return true;
		}

		$parts = explode( ':', $source, 2 );
		if ( 2 !== count( $parts ) || ! in_array( $parts[0], $field['adapters'], true ) || ! isset( $this->adapters[ $parts[0] ] ) ) {
			return false;
		}

		if ( $this->is_manual_adapter( $parts[0] ) ) {
			if ( ! $this->is_adapter_available( $this->adapters[ $parts[0] ] ) ) {
				return false;
			}
			try {
				return (bool) $this->adapters[ $parts[0] ]->is_allowed_key( $parts[1] );
			} catch ( Throwable $error ) {
				return false;
			}
		}

		if ( isset( $this->get_adapter_field_options( $this->adapters[ $parts[0] ], $field )[ $source ] ) ) {
			return true;
		}

		return false;
	}
}
