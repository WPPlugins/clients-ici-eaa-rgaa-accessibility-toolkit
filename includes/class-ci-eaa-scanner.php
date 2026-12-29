<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CI_EAA_Scanner {

	/**
	 * Audits a local URL on the current WordPress site using DOMDocument (zero external APIs).
	 */
	public static function scan_local_url( string $target_url = '' ): array {
		$home      = home_url( '/' );
		$home_host = wp_parse_url( $home, PHP_URL_HOST );
		$url       = $target_url ? esc_url_raw( $target_url ) : $home;
		$req_host  = wp_parse_url( $url, PHP_URL_HOST );

		if ( ! $url || ( $req_host && $home_host && strtolower( $req_host ) !== strtolower( $home_host ) ) ) {
			return [
				'ok'    => false,
				'error' => __( 'For privacy and security, the local auditor only scans URLs belonging to this website.', 'clients-ici-eaa-rgaa-accessibility-toolkit' ),
			];
		}

		$response = wp_remote_get(
			$url,
			[
				'timeout'   => 15,
				'sslverify' => false,
				'headers'   => [ 'Accept' => 'text/html' ],
			]
		);

		if ( is_wp_error( $response ) ) {
			return [
				'ok'    => false,
				'error' => $response->get_error_message(),
			];
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( $code >= 400 || '' === trim( $body ) ) {
			return [
				'ok'    => false,
				'error' => sprintf( 'HTTP %d returned while reading %s', $code, $url ),
			];
		}

		if ( ! class_exists( 'DOMDocument' ) ) {
			return [
				'ok'    => false,
				'error' => 'PHP DOMDocument extension is required on the server.',
			];
		}

		$prev = libxml_use_internal_errors( true );
		$dom  = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $body );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$xpath = new DOMXPath( $dom );
		$score = 100;
		$checks = [];

		// 1. html[lang]
		$html_nodes = $xpath->query( '//html' );
		$html_lang  = '';
		if ( $html_nodes && $html_nodes->length > 0 ) {
			$html_lang = trim( (string) $html_nodes->item( 0 )->getAttribute( 'lang' ) );
		}
		if ( '' === $html_lang ) {
			$score -= 10;
			$checks[] = [ 'status' => 'fail', 'code' => 'WCAG 3.1.1 / RGAA 8.3', 'msg' => 'Missing lang attribute on <html>.' ];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 3.1.1 / RGAA 8.3', 'msg' => sprintf( 'HTML lang attribute present (%s).', $html_lang ) ];
		}

		// 2. title
		$title_nodes = $xpath->query( '//head/title' );
		$page_title  = ( $title_nodes && $title_nodes->length > 0 ) ? trim( (string) $title_nodes->item( 0 )->textContent ) : '';
		if ( '' === $page_title ) {
			$score -= 8;
			$checks[] = [ 'status' => 'fail', 'code' => 'WCAG 2.4.2 / RGAA 8.5', 'msg' => 'Missing or empty <title> element.' ];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 2.4.2 / RGAA 8.5', 'msg' => sprintf( 'Page <title> detected ("%s").', mb_substr( $page_title, 0, 55 ) ) ];
		}

		// 3. Skip link & main landmark
		$main_nodes = $xpath->query( '//main | //*[@role="main"]' );
		$has_main   = ( $main_nodes && $main_nodes->length > 0 );
		$skip_links = $xpath->query( '//body//a[starts-with(@href, "#")]' );
		$has_skip   = false;
		if ( $skip_links ) {
			$limit = min( 6, $skip_links->length );
			for ( $i = 0; $i < $limit; $i++ ) {
				$a   = $skip_links->item( $i );
				$txt = strtolower( trim( $a->textContent . ' ' . $a->getAttribute( 'class' ) ) );
				if ( preg_match( '/skip|aller au contenu|contenu principal|main content|avoid/', $txt ) ) {
					$has_skip = true;
					break;
				}
			}
		}
		if ( ! $has_skip || ! $has_main ) {
			$pen = ( ! $has_skip && ! $has_main ) ? 8 : 4;
			$score -= $pen;
			$checks[] = [
				'status' => 'warn',
				'code'   => 'WCAG 2.4.1 / RGAA 12.7',
				'msg'    => trim( ( ! $has_skip ? 'Skip link missing. ' : '' ) . ( ! $has_main ? '<main> landmark missing.' : '' ) ),
			];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 2.4.1 / RGAA 12.7', 'msg' => 'Skip link and <main> landmark found.' ];
		}

		// 4. Headings H1..H6
		$headings = $xpath->query( '//h1 | //h2 | //h3 | //h4 | //h5 | //h6' );
		$h1_count = 0;
		$skips    = 0;
		$prev_lvl = 0;
		if ( $headings ) {
			foreach ( $headings as $h ) {
				$lvl = (int) substr( strtolower( $h->nodeName ), 1 );
				if ( 1 === $lvl ) {
					$h1_count++;
				}
				if ( $prev_lvl > 0 && ( $lvl - $prev_lvl ) > 1 ) {
					$skips++;
				}
				$prev_lvl = $lvl;
			}
		}
		if ( 1 !== $h1_count || $skips > 0 ) {
			$score -= ( 0 === $h1_count ) ? 8 : 5;
			$checks[] = [
				'status' => ( 0 === $h1_count ) ? 'fail' : 'warn',
				'code'   => 'WCAG 1.3.1 / RGAA 9.1',
				'msg'    => sprintf( 'Heading structure issue: %d <h1> tag(s), %d skipped heading level(s).', $h1_count, $skips ),
			];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 1.3.1 / RGAA 9.1', 'msg' => 'Valid heading hierarchy (single H1, no skipped levels).' ];
		}

		// 5. Images missing alt
		$imgs        = $xpath->query( '//img' );
		$img_total   = $imgs ? $imgs->length : 0;
		$img_no_alt  = 0;
		if ( $imgs ) {
			foreach ( $imgs as $im ) {
				$role = strtolower( (string) $im->getAttribute( 'role' ) );
				if ( 'true' === $im->getAttribute( 'aria-hidden' ) || 'presentation' === $role || 'none' === $role ) {
					continue;
				}
				if ( ! $im->hasAttribute( 'alt' ) ) {
					$img_no_alt++;
				}
			}
		}
		if ( $img_no_alt > 0 ) {
			$score -= min( 18, 6 + $img_no_alt * 2 );
			$checks[] = [ 'status' => 'fail', 'code' => 'WCAG 1.1.1 / RGAA 1.1', 'msg' => sprintf( '%d of %d image(s) missing the alt attribute.', $img_no_alt, $img_total ) ];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 1.1.1 / RGAA 1.1', 'msg' => sprintf( 'All %d image(s) include an alt attribute.', $img_total ) ];
		}

		// 6. Form controls without label
		$label_for = [];
		$labels    = $xpath->query( '//label[@for]' );
		if ( $labels ) {
			foreach ( $labels as $lb ) {
				$f = trim( (string) $lb->getAttribute( 'for' ) );
				if ( '' !== $f && '' !== trim( $lb->textContent ) ) {
					$label_for[ $f ] = true;
				}
			}
		}
		$controls   = $xpath->query( '//input | //select | //textarea' );
		$bad_inputs = 0;
		if ( $controls ) {
			foreach ( $controls as $ctrl ) {
				$type = strtolower( (string) $ctrl->getAttribute( 'type' ) );
				if ( 'input' === strtolower( $ctrl->nodeName ) && in_array( $type, [ 'hidden', 'submit', 'reset', 'button', 'image' ], true ) ) {
					continue;
				}
				$id  = trim( (string) $ctrl->getAttribute( 'id' ) );
				$ok  = '' !== trim( (string) $ctrl->getAttribute( 'aria-label' ) )
					|| '' !== trim( (string) $ctrl->getAttribute( 'aria-labelledby' ) )
					|| '' !== trim( (string) $ctrl->getAttribute( 'title' ) )
					|| ( '' !== $id && isset( $label_for[ $id ] ) )
					|| self::has_ancestor_tag( $ctrl, 'label' );
				if ( ! $ok ) {
					$bad_inputs++;
				}
			}
		}
		if ( $bad_inputs > 0 ) {
			$score -= min( 14, 5 + $bad_inputs * 3 );
			$checks[] = [ 'status' => 'fail', 'code' => 'WCAG 3.3.2 / RGAA 11.1', 'msg' => sprintf( '%d form field(s) missing an accessible <label> or aria-label.', $bad_inputs ) ];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 3.3.2 / RGAA 11.1', 'msg' => 'All detected form fields have accessible labels.' ];
		}

		// 7. Empty links / buttons
		$interactive = $xpath->query( '//a[@href] | //button' );
		$empty_ctrl  = 0;
		if ( $interactive ) {
			foreach ( $interactive as $el ) {
				if ( 'true' === $el->getAttribute( 'aria-hidden' ) ) {
					continue;
				}
				$txt = trim( preg_replace( '/\s+/', ' ', (string) $el->textContent ) );
				if ( '' !== $txt ) {
					continue;
				}
				if ( '' !== trim( (string) $el->getAttribute( 'aria-label' ) )
					|| '' !== trim( (string) $el->getAttribute( 'aria-labelledby' ) )
					|| '' !== trim( (string) $el->getAttribute( 'title' ) ) ) {
					continue;
				}
				$has_alt_img = false;
				$child_imgs  = $el->getElementsByTagName( 'img' );
				foreach ( $child_imgs as $ci ) {
					if ( '' !== trim( (string) $ci->getAttribute( 'alt' ) ) ) {
						$has_alt_img = true;
						break;
					}
				}
				if ( ! $has_alt_img ) {
					$empty_ctrl++;
				}
			}
		}
		if ( $empty_ctrl > 0 ) {
			$score -= min( 15, 5 + $empty_ctrl * 2 );
			$checks[] = [ 'status' => 'fail', 'code' => 'WCAG 4.1.2 / RGAA 7.1', 'msg' => sprintf( '%d empty button(s) or link(s) without accessible text.', $empty_ctrl ) ];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 4.1.2 / RGAA 7.1', 'msg' => 'All links and buttons have accessible names.' ];
		}

		// 8. Viewport zoom lock
		$vp_nodes    = $xpath->query( '//meta[translate(@name,"VIEWPORT","viewport")="viewport"]' );
		$zoom_locked = false;
		if ( $vp_nodes && $vp_nodes->length > 0 ) {
			$vp = strtolower( (string) $vp_nodes->item( 0 )->getAttribute( 'content' ) );
			if ( preg_match( '/user-scalable\s*=\s*(no|0)/', $vp ) || preg_match( '/maximum-scale\s*=\s*1(\.0+)?(?:\D|$)/', $vp ) ) {
				$zoom_locked = true;
			}
		}
		if ( $zoom_locked ) {
			$score -= 8;
			$checks[] = [ 'status' => 'fail', 'code' => 'WCAG 1.4.4 / RGAA 10.4', 'msg' => 'Pinch-to-zoom is blocked in <meta name="viewport">.' ];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'WCAG 1.4.4 / RGAA 10.4', 'msg' => 'Mobile zoom is allowed in viewport meta.' ];
		}

		// 9. EAA / RGAA statement link
		$all_links = $xpath->query( '//a' );
		$has_stmt  = false;
		if ( $all_links ) {
			foreach ( $all_links as $lnk ) {
				$hay = strtolower( $lnk->textContent . ' ' . $lnk->getAttribute( 'href' ) );
				if ( preg_match( '/accessibilit|rgaa|a11y|wcag|barrierefreiheit/', $hay ) ) {
					$has_stmt = true;
					break;
				}
			}
		}
		if ( ! $has_stmt ) {
			$score -= 8;
			$checks[] = [ 'status' => 'warn', 'code' => 'EU EAA / RGAA', 'msg' => 'No Accessibility Statement link found on the audited page.' ];
		} else {
			$checks[] = [ 'status' => 'pass', 'code' => 'EU EAA / RGAA', 'msg' => 'Accessibility Statement link detected.' ];
		}

		$score = max( 0, min( 100, $score ) );

		return [
			'ok'                 => true,
			'url'                => $url,
			'score'              => $score,
			'checks'             => $checks,
			'img_total'          => $img_total,
			'img_missing_alt'    => $img_no_alt,
			'empty_controls'     => $empty_ctrl,
			'unlabeled_inputs'   => $bad_inputs,
			'statement_detected' => $has_stmt,
		];
	}

	/**
	 * Queries up to 25 Media Library images missing alt text.
	 */
	public static function get_media_missing_alt( int $limit = 25 ): array {
		$q = new WP_Query(
			[
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => $limit,
				'meta_query'     => [
					'relation' => 'OR',
					[
						'key'     => '_wp_attachment_image_alt',
						'compare' => 'NOT EXISTS',
					],
					[
						'key'     => '_wp_attachment_image_alt',
						'value'   => '',
						'compare' => '=',
					],
				],
			]
		);

		$rows = [];
		if ( $q->have_posts() ) {
			foreach ( $q->posts as $att ) {
				$rows[] = [
					'id'       => $att->ID,
					'title'    => $att->post_title ?: basename( (string) get_attached_file( $att->ID ) ),
					'edit_url' => get_edit_post_link( $att->ID, 'raw' ),
				];
			}
		}
		wp_reset_postdata();

		return [
			'found_missing' => (int) $q->found_posts,
			'items'         => $rows,
		];
	}

	private static function has_ancestor_tag( DOMNode $node, string $tag ): bool {
		$cur = $node->parentNode;
		while ( $cur ) {
			if ( strtolower( (string) $cur->nodeName ) === $tag ) {
				return true;
			}
			$cur = $cur->parentNode;
		}
		return false;
	}
}
