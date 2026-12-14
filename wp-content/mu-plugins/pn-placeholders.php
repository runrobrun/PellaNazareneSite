<?php
/**
 * Plugin Name: Pella Nazarene Placeholders
 * Description: A post or page that still has a placeholder (text containing "REPLACE-WITH-" in its text, title or excerpt) cannot be published or scheduled. Must-use plugin (always on).
 * Version:     0.1.0
 */

defined( 'ABSPATH' ) || exit;

/*
 * Pages drafted before every detail is known mark each gap with "REPLACE-WITH-", for example a sign-up link
 * (first used for Lamppost Running: FE-9, docs/running.md). This keeps such a page from going live with a dead link: the editor refuses to
 * publish it and says why. It only ever stops something going live; it never changes or unpublishes content.
 */
const PN_PLACEHOLDER_MARK = 'REPLACE-WITH-';

/**
 * Whether a post in this status would show a placeholder to the public. The title and the excerpt count too: the
 * excerpt is the page's search and sharing description (pn-seo.php).
 *
 * @param string   $status The status being saved (publish, future, draft, ...).
 * @param string[] $fields The content, title and excerpt being saved.
 */
function pn_placeholder_goes_live( string $status, array $fields ): bool {
	if ( ! in_array( $status, array( 'publish', 'future' ), true ) ) {
		return false;
	}
	foreach ( $fields as $field ) {
		if ( str_contains( (string) $field, PN_PLACEHOLDER_MARK ) ) {
			return true;
		}
	}
	return false;
}

// The block editor saves through the REST API: refuse there, so the editor shows the message and the page stays as it was.
foreach ( array( 'post', 'page' ) as $pn_placeholder_type ) {
	add_filter(
		"rest_pre_insert_{$pn_placeholder_type}",
		static function ( $prepared ) {
			// A REST update sends only what changed; anything left out keeps its saved value.
			$current = empty( $prepared->ID ) ? null : get_post( (int) $prepared->ID );
			$saved   = static fn( string $key ) => (string) ( $prepared->$key ?? ( $current ? $current->$key : '' ) );
			$status  = (string) ( $prepared->post_status ?? ( $current ? $current->post_status : 'draft' ) );
			if ( pn_placeholder_goes_live( $status, array( $saved( 'post_content' ), $saved( 'post_title' ), $saved( 'post_excerpt' ) ) ) ) {
				return new WP_Error(
					'pn_placeholder',
					__( 'This still has a placeholder (a link or text containing "REPLACE-WITH-", in the text, title or excerpt), so it was not published. Replace it with the real link or text, then publish again.', 'pella-nazarene' ),
					array( 'status' => 400 )
				);
			}
			return $prepared;
		}
	);
}
unset( $pn_placeholder_type );

// Every other way in (Quick Edit, WP-CLI, scripts): a draft with a placeholder stays a draft. A page that is already
// live is left alone here, so nothing is ever taken down by this.
add_filter(
	'wp_insert_post_data',
	static function ( $data, $postarr ) {
		if ( ! in_array( $data['post_type'], array( 'post', 'page' ), true ) ) {
			return $data;
		}
		$was    = empty( $postarr['ID'] ) ? '' : (string) get_post_status( (int) $postarr['ID'] );
		$fields = array_map( 'wp_unslash', array( (string) $data['post_content'], (string) $data['post_title'], (string) $data['post_excerpt'] ) );
		if ( 'publish' !== $was && pn_placeholder_goes_live( (string) $data['post_status'], $fields ) ) {
			$data['post_status'] = 'draft';
		}
		return $data;
	},
	10,
	2
);
