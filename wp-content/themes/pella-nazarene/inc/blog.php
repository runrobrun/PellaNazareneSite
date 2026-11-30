<?php
/**
 * The blog page (templates/home.html): the newest post as a large card, the rest as a grid of cards, each with
 * its author's photo.
 *
 * Both parts are Post Template blocks in one Query block, so the page has one list of posts and ordinary page
 * addresses (/blog/page/2/). The code below gives each part its share of that list.
 *
 * @package pella-nazarene
 */

defined( 'ABSPATH' ) || exit;

/** Whether a block has a class in its "Additional CSS class(es)" setting. */
function pn_block_has_class( array $block, string $class_name ): bool {
	return in_array( $class_name, explode( ' ', (string) ( $block['attrs']['className'] ?? '' ) ), true );
}

// The heading is the Blog page's own title, so staff rename the blog by renaming that page.
add_action(
	'init',
	function () {
		register_block_bindings_source(
			'pella-nazarene/posts-page-title',
			array(
				'label'              => __( 'Blog page title', 'pella-nazarene' ),
				'get_value_callback' => function () {
					$id = (int) get_option( 'page_for_posts' );
					return $id ? get_the_title( $id ) : null; // null keeps the words in the template.
				},
			)
		);
	}
);

// "Newest post" means the newest, so a pinned ("sticky") post does not jump the line here, as on the home page.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_home() ) {
			$query->set( 'ignore_sticky_posts', true );
		}
	}
);

/**
 * Keep only part of the page's list of posts while one Post Template is drawn, then put the whole list back.
 *
 * @param array|null $posts The posts to show, or null to put the whole list back.
 */
function pn_blog_show_posts( ?array $posts ): void {
	static $all = null;
	global $wp_query;
	if ( null === $posts && null === $all ) {
		return;
	}
	$all                  = $all ?? $wp_query->posts;
	$wp_query->posts      = $posts ?? $all;
	$wp_query->post_count = count( $wp_query->posts );
	$wp_query->rewind_posts();
	if ( null === $posts ) {
		$all = null;
	}
}

// Page 1: the first post is the large card, the others are the grid. Later pages: everything is in the grid.
add_filter(
	'pre_render_block',
	function ( $pre, $block ) {
		if ( null !== $pre || 'core/post-template' !== $block['blockName'] || ! is_home() ) {
			return $pre;
		}
		$large = is_paged() ? 0 : 1;
		if ( pn_block_has_class( $block, 'pn-blog-latest' ) ) {
			pn_blog_show_posts( array_slice( (array) $GLOBALS['wp_query']->posts, 0, $large ) );
		} elseif ( pn_block_has_class( $block, 'pn-blog-grid' ) ) {
			pn_blog_show_posts( array_slice( (array) $GLOBALS['wp_query']->posts, $large ) );
		}
		return $pre;
	},
	10,
	2
);
add_filter(
	'render_block_core/post-template',
	function ( $html, $block ) {
		if ( pn_block_has_class( $block, 'pn-blog-latest' ) || pn_block_has_class( $block, 'pn-blog-grid' ) ) {
			pn_blog_show_posts( null );
		}
		return $html;
	},
	10,
	2
);

// The large card overlaps the navy header, which needs room for it only when there is one.
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_home() && ! is_paged() && have_posts() ) {
			$classes[] = 'pn-blog-front';
		}
		return $classes;
	}
);

// A post without a picture gets a navy tile with the church symbol (drawn in style.css).
add_filter(
	'render_block_core/post-featured-image',
	function ( $html, $block ) {
		if ( '' !== trim( (string) $html ) || ! ( pn_block_has_class( $block, 'pn-blog-grid__image' ) || pn_block_has_class( $block, 'pn-blog-feature__image' ) ) ) {
			return $html;
		}
		return '<div class="' . esc_attr( $block['attrs']['className'] ) . ' pn-blog-tile"></div>';
	},
	10,
	2
);

/**
 * A post author's small photo, or '' for none: the photo of the speaker with the author's name, or else the staff
 * photo with that name. Looked up once per author per page.
 *
 * @param int $user_id The author.
 */
function pn_author_photo( int $user_id ): string {
	static $photos = array();
	if ( ! isset( $photos[ $user_id ] ) ) {
		$slug = sanitize_title( (string) get_the_author_meta( 'display_name', $user_id ) );
		$term = '' !== $slug && taxonomy_exists( 'pn_speaker' ) && class_exists( 'PN_Sermons\Speakers' ) ? get_term_by( 'slug', $slug, 'pn_speaker' ) : false;
		$id   = $term ? PN_Sermons\Speakers::photo_id( $term ) : ( '' !== $slug ? pn_photo_id( 'staff-' . $slug ) : 0 );

		$photos[ $user_id ] = $id ? wp_get_attachment_image(
			$id,
			'thumbnail',
			false,
			array(
				'class'    => 'pn-byline__photo',
				'alt'      => '', // The author's name is right beside the picture.
				'sizes'    => '44px',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		) : '';
	}
	return $photos[ $user_id ];
}

add_filter(
	'render_block_core/post-author-name',
	function ( $html, $block, $instance ) {
		if ( ! pn_block_has_class( $block, 'pn-byline__name' ) ) {
			return $html;
		}
		return pn_author_photo( (int) get_post_field( 'post_author', (int) ( $instance->context['postId'] ?? 0 ) ) ) . $html;
	},
	10,
	3
);
