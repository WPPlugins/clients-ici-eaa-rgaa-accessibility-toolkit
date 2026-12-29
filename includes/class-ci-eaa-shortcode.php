<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CI_EAA_Shortcode {

	public static function init(): void {
		add_shortcode( 'ci_eaa_statement', [ __CLASS__, 'render' ] );
		add_shortcode( 'declaration_accessibilite_rgaa', [ __CLASS__, 'render' ] );
	}

	public static function render( $atts ): string {
		$s    = ci_eaa_get_settings();
		$is_fr = ( 0 === strpos( strtolower( get_locale() ), 'fr' ) );

		$a = shortcode_atts(
			[
				'lang'       => 'auto',
				'entreprise' => $s['statement_org'] ?: get_bloginfo( 'name' ),
				'url'        => home_url( '/' ),
				'email'      => $s['statement_email'] ?: get_option( 'admin_email' ),
				'telephone'  => '',
				'conformite' => $s['statement_level'] ?: 'partial',
				'date'       => gmdate( 'Y-m-d' ),
			],
			$atts,
			'ci_eaa_statement'
		);

		$lang_opt = strtolower( trim( (string) $a['lang'] ) );
		$use_fr   = ( 'fr' === $lang_opt ) || ( 'auto' === $lang_opt && $is_fr );

		$org   = esc_html( (string) $a['entreprise'] );
		$url   = esc_url( (string) $a['url'] );
		$mail  = sanitize_email( (string) $a['email'] );
		$phone = esc_html( (string) $a['telephone'] );
		$dt    = esc_html( (string) $a['date'] );
		$raw_lvl = strtolower( trim( (string) $a['conformite'] ) );

		if ( false !== strpos( $raw_lvl, 'total' ) || 'full' === $raw_lvl ) {
			$lvl_text = $use_fr ? 'totalement conforme' : 'fully compliant';
		} elseif ( false !== strpos( $raw_lvl, 'non' ) ) {
			$lvl_text = $use_fr ? 'non conforme' : 'non-compliant';
		} else {
			$lvl_text = $use_fr ? 'partiellement conforme' : 'partially compliant';
		}

		if ( $use_fr ) {
			$html  = '<section class="ci-declaration-rgaa" aria-label="Déclaration d’accessibilité">';
			$html .= '<h2>Déclaration d’accessibilité</h2>';
			$html .= '<p><strong>' . $org . '</strong> s’engage à rendre son site internet accessible conformément aux exigences de l’Acte Européen d’Accessibilité (Directive UE 2019/882) et au Référentiel Général d’Amélioration de l’Accessibilité (RGAA).</p>';
			$html .= '<p>Cette déclaration d’accessibilité s’applique à <strong>' . $url . '</strong> (mise à jour le ' . $dt . ').</p>';
			$html .= '<h3>État de conformité</h3>';
			$html .= '<p>Ce site est <strong>' . esc_html( $lvl_text ) . '</strong> avec les normes EN 301 549 / WCAG 2.1 niveau AA.</p>';
			$html .= '<h3>Retour d’information et contact</h3>';
			$html .= '<p>Si vous rencontrez un défaut d’accessibilité vous empêchant d’accéder à un contenu ou à une fonctionnalité, écrivez-nous à : <a href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a>';
			if ( '' !== $phone ) {
				$html .= ' ou par téléphone au ' . $phone;
			}
			$html .= '.</p>';
			$html .= '<h3>Voie de recours</h3>';
			$html .= '<p>En l’absence de réponse satisfaisante, vous pouvez saisir le <a href="https://formulaire.defenseurdesdroits.fr/" target="_blank" rel="noopener noreferrer">Défenseur des droits</a> ou contacter son délégué dans votre région.</p>';
			$html .= '</section>';
			return $html;
		}

		$html  = '<section class="ci-declaration-rgaa" aria-label="Accessibility Statement">';
		$html .= '<h2>Accessibility Statement</h2>';
		$html .= '<p><strong>' . $org . '</strong> is committed to ensuring digital accessibility in accordance with the European Accessibility Act (Directive (EU) 2019/882) and WCAG 2.1 Level AA.</p>';
		$html .= '<p>This statement applies to <strong>' . $url . '</strong> (last updated ' . $dt . ').</p>';
		$html .= '<h3>Compliance Status</h3>';
		$html .= '<p>This website is <strong>' . esc_html( $lvl_text ) . '</strong> with EN 301 549 and WCAG 2.1 AA.</p>';
		$html .= '<h3>Feedback &amp; Contact</h3>';
		$html .= '<p>If you encounter any accessibility barrier, please contact us at <a href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a>';
		if ( '' !== $phone ) {
			$html .= ' or by phone at ' . $phone;
		}
		$html .= '.</p>';
		$html .= '<h3>Enforcement Procedure</h3>';
		$html .= '<p>If you do not receive a satisfactory response, you may contact the relevant national EAA market surveillance or equality authority.</p>';
		$html .= '</section>';
		return $html;
	}
}
