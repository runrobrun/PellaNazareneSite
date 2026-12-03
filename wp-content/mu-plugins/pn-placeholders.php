<?php
/**
 * Plugin Name: Pella Nazarene Placeholders
 * Description: A post or page that still has a placeholder (text containing "REPLACE-WITH-") cannot be published or scheduled. Must-use plugin (always on).
 * Version:     0.1.0
 */

defined( 'ABSPATH' ) || exit;

/*
 * Pages drafted before every detail is known mark each gap with "REPLACE-WITH-", for example the Lamppost Running
 * sign-up link (FE-9, docs/running.md). This keeps such a page from going live with a dead link: the editor refuses to
 * publish it and says why. It only ever stops something going live; it never changes or unpublishes content.
 */
const PN_PLACEHOLDER_MARK = 'REPLACE-WITH-';

/**
 * Whether a post in this status with this content would show a placeholder to the public.
 *
 * @param string $status  The status being saved (publish, future, draft, ...).
 * @param string $content The post content being saved.
 */
function pn_placeholder_goes_live( string $status, string $content ): bool {
	return in_array( $status, array( 'publish', 'future' ), true ) && str_contains( $content, PN_PLACEHOLDER_MARK );
}

// The block editor saves through the REST API: refuse there, so the editor shows the message and the page stays as it was.
foreach ( array( 'post', 'page' ) as $pn_placeholder_type ) {
	add_filter(
		"rest_pre_insert_{$pn_placeholder_type}",
		static function ( $prepared ) {
			$current = empty( $prepared->ID ) ? null : get_post( (int) $prepared->ID );
			$status  = (string) ( $prepared->post_status ?? ( $current ? $current->post_status : 'draft' ) );
			$content = (string) ( $prepared->post_content ?? ( $current ? $current->post_content : '' ) );
			if ( pn_placeholder_goes_live( $status, $content ) ) {
				return new WP_Error(
					'pn_placeholder',
					__( 'This still has a placeholder (a link or text containing "REPLACE-WITH-"), so it was not published. Replace it with the real link or text, then publish again.', 'pella-nazarene' ),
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
		$was = empty( $postarr['ID'] ) ? '' : (string) get_post_status( (int) $postarr['ID'] );
		if ( 'publish' !== $was && pn_placeholder_goes_live( (string) $data['post_status'], wp_unslash( (string) $data['post_content'] ) ) ) {
			$data['post_status'] = 'draft';
		}
		return $data;
	},
	10,
	2
);
