<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CI_EAA_Frontend {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
		add_action( 'wp_body_open', [ __CLASS__, 'render_skip_link' ], 1 );
	}

	public static function enqueue_assets(): void {
		$s = ci_eaa_get_settings();
		wp_enqueue_style(
			'ci-eaa-frontend',
			CI_EAA_PLUGIN_URL . 'assets/css/frontend.css',
			[],
			CI_EAA_VERSION
		);

		$classes = [];
		if ( ! empty( $s['enable_focus_visible'] ) ) {
			$classes[] = 'ci-eaa-focus-on';
		}
		if ( ! empty( $s['enable_reduced_motion'] ) ) {
			$classes[] = 'ci-eaa-reduced-motion';
		}
		if ( $classes ) {
			add_filter(
				'body_class',
				static function ( $body_classes ) use ( $classes ) {
					return array_merge( $body_classes, $classes );
				}
			);
		}

		if ( ! empty( $s['enable_blank_warning'] ) || ! empty( $s['enable_wc_aria_fix'] ) ) {
			wp_enqueue_script(
				'ci-eaa-frontend',
				CI_EAA_PLUGIN_URL . 'assets/js/frontend.js',
				[],
				CI_EAA_VERSION,
				true
			);
			$is_fr = ( 0 === strpos( strtolower( get_locale() ), 'fr' ) );
			wp_localize_script(
				'ci-eaa-frontend',
				'ciEaaConfig',
				[
					'blankWarning' => ! empty( $s['enable_blank_warning'] ),
					'wcAriaFix'    => ! empty( $s['enable_wc_aria_fix'] ),
					'newTabNotice' => $is_fr ? '(ouvre un nouvel onglet)' : '(opens in a new tab)',
					'cartLabel'    => $is_fr ? 'Voir le panier' : 'View cart',
					'searchLabel'  => $is_fr ? 'Rechercher' : 'Search',
					'menuLabel'    => $is_fr ? 'Ouvrir le menu' : 'Toggle menu',
				]
			);
		}
	}

	public static function render_skip_link(): void {
		$s = ci_eaa_get_settings();
		if ( empty( $s['enable_skip_link'] ) ) {
			return;
		}
		$is_fr = ( 0 === strpos( strtolower( get_locale() ), 'fr' ) );
		$label = $is_fr ? 'Aller au contenu principal' : 'Skip to main content';
		echo '<a class="ci-eaa-skip-link" href="' . esc_attr( $s['skip_target'] ) . '">' . esc_html( $label ) . '</a>' . "\n";
	}
}
