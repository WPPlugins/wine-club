<?php
/**
 * The Club Connection screen template, shared with Club Connection Pro 7.0.
 *
 * Every screen is built from the same parts, in the same order: a header
 * with the logo, the screen title and one status pill; a sentence or two
 * of intro; then cards. Styles live in admin/css/club-admin.css, scoped
 * under .cc-screen, and match Pro so a store that upgrades lands in the
 * same layout.
 *
 * @package Wine_Club_Connection
 * @since   2.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws the shared admin screen template.
 */
class Wine_Club_Connection_UI {

	/**
	 * Opens a screen. Close it with footer().
	 *
	 * @param string     $title Screen title.
	 * @param array|null $pill  array( text, tone ) or null.
	 */
	public static function header( $title, $pill = null ) {
		echo '<div class="wrap cc-screen">';
		echo '<header class="cc-head"><div class="cc-head__brand">';
		echo '<img class="cc-logo" src="' . esc_url( plugin_dir_url( __FILE__ ) . 'images/wineclubconnection.png' ) . '" width="2000" height="700" alt="' . esc_attr__( 'Wine Club Connection', 'wine-club' ) . '">';
		echo '<h1 class="cc-title">' . esc_html( $title ) . '</h1>';
		echo '</div>';
		if ( is_array( $pill ) && ! empty( $pill[0] ) ) {
			self::pill( $pill[0], isset( $pill[1] ) ? $pill[1] : 'done' );
		}
		echo '</header>';
		// WordPress moves admin notices to just after this marker.
		echo '<hr class="wp-header-end">';
	}

	/**
	 * Closes a screen opened with header().
	 */
	public static function footer() {
		echo '</div>';
	}

	/**
	 * The five states. Always an icon plus a word, never color alone.
	 *
	 * @return array tone => array( word, svg path )
	 */
	public static function tones() {
		return array(
			'done'     => array( __( 'Done', 'wine-club' ), 'M5 12l5 5L19 7' ),
			'needs'    => array( __( 'Needs you', 'wine-club' ), 'M12 7v6M12 17h.01' ),
			'waiting'  => array( __( 'In progress', 'wine-club' ), 'M12 4a8 8 0 1 0 0 16a8 8 0 1 0 0-16M12 8v4l3 2' ),
			'problem'  => array( __( 'Problem', 'wine-club' ), 'M7 7l10 10M17 7L7 17' ),
			'optional' => array( __( 'Optional', 'wine-club' ), 'M7 12h10' ),
		);
	}

	/**
	 * The round status icon.
	 *
	 * @param string $tone One of tones().
	 * @return string HTML.
	 */
	public static function icon( $tone ) {
		$tones = self::tones();
		$tone  = isset( $tones[ $tone ] ) ? $tone : 'optional';
		return '<span class="cc-dot cc-tone-' . esc_attr( $tone ) . '"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( $tones[ $tone ][1] ) . '"></path></svg></span>';
	}

	/**
	 * A status pill for the header.
	 *
	 * @param string $text Pill text.
	 * @param string $tone One of tones().
	 */
	public static function pill( $text, $tone = 'done' ) {
		echo '<span class="cc-pill cc-tone-' . esc_attr( $tone ) . '"><span class="cc-pill__mark" aria-hidden="true"></span>' . esc_html( $text ) . '</span>';
	}

	/**
	 * One checklist row.
	 *
	 * @param array $step tone, title, status, optional help (allows <strong>, <a>), actions (pre-escaped), label.
	 */
	public static function step( $step ) {
		$tones = self::tones();
		$tone  = isset( $tones[ $step['tone'] ] ) ? $step['tone'] : 'optional';
		$word  = ! empty( $step['label'] ) ? $step['label'] : $tones[ $tone ][0];
		echo '<li class="cc-step">';
		echo self::icon( $tone ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		echo '<div class="cc-step__body">';
		echo '<div class="cc-step__top"><h3 class="cc-step__title">' . esc_html( $step['title'] ) . '</h3>';
		echo '<span class="cc-step__label cc-text-' . esc_attr( $tone ) . '">' . esc_html( $word ) . '</span></div>';
		echo '<p class="cc-step__status">' . esc_html( $step['status'] ) . '</p>';
		if ( ! empty( $step['help'] ) ) {
			echo '<p class="cc-help">' . wp_kses( $step['help'], self::inline_html() ) . '</p>';
		}
		echo '</div>';
		if ( ! empty( $step['actions'] ) ) {
			echo '<div class="cc-step__actions">' . $step['actions'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- callers pass links built with esc_url().
		}
		echo '</li>';
	}

	/**
	 * A notice inside the screen.
	 *
	 * @param string $tone  done | info | needs | problem.
	 * @param string $title Bold first line.
	 * @param string $text  Optional second line. Allows <strong>, <a>.
	 */
	public static function notice( $tone, $title, $text = '' ) {
		echo '<div class="cc-notice cc-notice--' . esc_attr( $tone ) . '" role="' . ( 'problem' === $tone ? 'alert' : 'status' ) . '">';
		echo '<strong>' . esc_html( $title ) . '</strong>';
		if ( '' !== $text ) {
			echo '<span>' . wp_kses( $text, self::inline_html() ) . '</span>';
		}
		echo '</div>';
	}

	/**
	 * Tags allowed in help lines.
	 *
	 * @return array
	 */
	public static function inline_html() {
		return array(
			'strong' => array(),
			'em'     => array(),
			'a'      => array(
				'href'   => array(),
				'target' => array(),
				'rel'    => array(),
			),
		);
	}
}
