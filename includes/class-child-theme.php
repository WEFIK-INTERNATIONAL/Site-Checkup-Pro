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
				'status'      => 'done',
				'is_child'    => true,
				'theme_name'  => $theme->get( 'Name' ),
				'parent_name' => $theme->parent()->get( 'Name' ),
				'message'     => sprintf(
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
			'status'      => 'attention',
			'is_child'    => false,
			'theme_name'  => $theme->get( 'Name' ),
			'parent_slug' => $parent_slug,
			'child_slug'  => $child_slug,
			'message'     => sprintf(
				/* translators: 1: theme name, 2: child folder name, 3: parent theme folder (Template value) */
				__( 'Active theme "%1$s" is not a child theme, so edits to it are lost on update. Create a folder named %2$s in wp-content/themes, add a style.css with "Template: %3$s", enqueue the parent stylesheet in functions.php, then activate it under Appearance > Themes.', 'genioussonu-site-checkup' ),
				$theme->get( 'Name' ),
				$child_slug,
				$parent_slug
			),
			'steps'       => array(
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
				__( '4. Go to Appearance > Themes and activate your new child theme.', 'genioussonu-site-checkup' ),
			),
			'docs_url'    => self::DOCS_URL,
		);
	}
}
