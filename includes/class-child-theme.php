<?php
/**
 * Child Theme Guidance
 *
 * Provides step-by-step guidance to set up a proper child theme according to
 * WordPress standards without generating executable files on the filesystem.
 *
 * @package GeniousSonu_Site_Checkup
 * @author  SK Sahinur Islam <https://www.genioussonu.me/>
 * @link    https://github.com/GeniousSonu/
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Child_Theme
 */
class GENISICH_Child_Theme {

	/**
	 * WordPress child theme developer documentation URL.
	 *
	 * @var string
	 */
	const DOCS_URL = 'https://developer.wordpress.org/themes/advanced-topics/child-themes/';

	/**
	 * Check if the active theme is a child theme.
	 *
	 * @return array
	 */
	public static function get_status() {
		$theme = wp_get_theme();

		if ( $theme->parent() ) {
			return array(
				'status'       => 'done',
				'is_child'     => true,
				'theme_name'   => $theme->get( 'Name' ),
				'parent_name'  => $theme->parent()->get( 'Name' ),
				'message'      => sprintf(
					/* translators: 1: theme name, 2: parent theme name */
					__( 'Child theme is active: "%1$s" (Parent: %2$s).', 'genioussonu-site-checkup' ),
					$theme->get( 'Name' ),
					$theme->parent()->get( 'Name' )
				),
			);
		}

		$parent_slug = $theme->get_stylesheet();
		$child_slug  = $parent_slug . '-child';

		return array(
			'status'       => 'attention',
			'is_child'     => false,
			'theme_name'   => $theme->get( 'Name' ),
			'parent_slug'  => $parent_slug,
			'child_slug'   => $child_slug,
			'message'      => sprintf(
				/* translators: 1: theme name, 2: child folder name, 3: docs URL */
				__( 'Active theme "%1$s" is not a child theme. To preserve modifications during updates: 1) Create folder %2$s in your themes directory, 2) Add style.css with "Template: %1$s", 3) Enqueue styles in functions.php, 4) Activate in Appearance &rarr; Themes. See the <a href="%3$s" target="_blank" rel="noopener noreferrer">WordPress Child Themes Handbook</a>.', 'genioussonu-site-checkup' ),
				esc_html( $theme->get( 'Name' ) ),
				esc_html( $child_slug ),
				esc_url( self::DOCS_URL )
			),
			'steps'        => array(
				sprintf(
					/* translators: %s: child theme directory name */
					__( '1. Create a directory named "%s" inside your themes directory.', 'genioussonu-site-checkup' ),
					$child_slug
				),
				sprintf(
					/* translators: 1: theme name, 2: parent slug */
					__( '2. Create style.css with Theme Name: "%1$s Child" and Template: "%2$s".', 'genioussonu-site-checkup' ),
					$theme->get( 'Name' ),
					$parent_slug
				),
				__( '3. Create functions.php to enqueue the parent stylesheet via wp_enqueue_scripts.', 'genioussonu-site-checkup' ),
				__( '4. Go to Appearance &rarr; Themes and activate your new child theme.', 'genioussonu-site-checkup' ),
			),
			'docs_url'     => self::DOCS_URL,
		);
	}

	/**
	 * Provide guided instructions for creating a child theme.
	 *
	 * Note: Following WordPress.org guidelines prohibiting PHP file generation,
	 * this task provides step-by-step guidance rather than writing files.
	 *
	 * @return array
	 */
	public static function scaffold() {
		return array(
			'success'  => true,
			'guided'   => true,
			'docs_url' => self::DOCS_URL,
			'message'  => sprintf(
				/* translators: %s: docs URL */
				__( 'Child theme creation is guided. Follow the WordPress Child Themes documentation at %s.', 'genioussonu-site-checkup' ),
				self::DOCS_URL
			),
		);
	}

	/**
	 * Undo / reset guidance.
	 *
	 * @return array
	 */
	public static function undo() {
		return array(
			'success' => true,
			'message' => __( 'Child theme guidance status reset.', 'genioussonu-site-checkup' ),
		);
	}
}
