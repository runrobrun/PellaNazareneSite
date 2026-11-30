<?php
namespace PN_Sermons;

defined( 'ABSPATH' ) || exit;

/**
 * Sermon post type plus series, speaker, and scripture taxonomies.
 */
class Post_Types {

	const POST_TYPE = 'pn_sermon';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register(): void {
		// The taxonomies come before the post type: their addresses sit under /sermons/ too, and WordPress tries rewrite rules in
		// the order things are registered. The other way round, the post type's attachment rule (sermons/x/y) matches
		// /sermons/speaker/x/ first, and every speaker, series, and scripture page is a 404.
		$taxonomies = array(
			'pn_series'    => array( __( 'Series', 'pn-sermons' ), __( 'Series', 'pn-sermons' ), 'sermons/series', true ),
			'pn_speaker'   => array( __( 'Speakers', 'pn-sermons' ), __( 'Speaker', 'pn-sermons' ), 'sermons/speaker', false ),
			'pn_scripture' => array( __( 'Scripture', 'pn-sermons' ), __( 'Book', 'pn-sermons' ), 'sermons/scripture', false ),
		);

		foreach ( $taxonomies as $slug => [ $plural, $singular, $rewrite, $hierarchical ] ) {
			register_taxonomy(
				$slug,
				self::POST_TYPE,
				array(
					'labels'            => array(
						'name'          => $plural,
						'singular_name' => $singular,
					),
					'hierarchical'      => $hierarchical,
					'public'            => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array(
						'slug'       => $rewrite,
						'with_front' => false,
					),
				)
			);
		}

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'        => array(
					'name'          => __( 'Sermons', 'pn-sermons' ),
					'singular_name' => __( 'Sermon', 'pn-sermons' ),
					'add_new_item'  => __( 'Add New Sermon', 'pn-sermons' ),
					'edit_item'     => __( 'Edit Sermon', 'pn-sermons' ),
					'all_items'     => __( 'All Sermons', 'pn-sermons' ),
				),
				'public'        => true,
				'has_archive'   => 'sermons',
				'rewrite'       => array(
					'slug'       => 'sermons',
					'with_front' => false,
				),
				'menu_icon'     => 'dashicons-microphone',
				'menu_position' => 5,
				'show_in_rest'  => true,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
				'template'      => array(
					array( 'core/paragraph', array( 'placeholder' => __( 'Optional: a short summary of the message.', 'pn-sermons' ) ) ),
				),
			)
		);

		$meta = array(
			'pn_youtube_id'     => 'YouTube video ID',
			'pn_scripture_ref'  => 'Main passage, e.g. "Acts 1–3"',
			'pn_companion_post' => 'ID of the companion blog post, if drafted',
		);
		// Details the importer records for the reviewer and for old links; not shown on the public site or in the REST API.
		$private = array(
			'pn_youtube_title'       => 'The title the video has on YouTube',
			'pn_youtube_description' => 'The video description on YouTube, as imported',
			'pn_legacy_slug'         => 'The sermon\'s address on the old website (used for redirects)',
			'pn_import_note'         => 'What the importer was unsure about; check before publishing',
			'pn_import_source'       => 'Where the sermon came from: api or rss',
		);
		foreach ( $private as $key => $description ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => false,
					'description'   => $description,
					'auth_callback' => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
		foreach ( $meta as $key => $description ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				array(
					'type'          => 'pn_companion_post' === $key ? 'integer' : 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'description'   => $description,
					'auth_callback' => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
}
