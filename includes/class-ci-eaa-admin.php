<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CI_EAA_Admin {

	public static function init(): void {
		add_action( 'admin_menu', [ __CLASS__, 'register_menu' ] );
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
	}

	public static function register_menu(): void {
		add_management_page(
			__( 'EAA & RGAA Accessibility Toolkit', 'clients-ici-eaa-rgaa-accessibility-toolkit' ),
			__( 'EAA Accessibility', 'clients-ici-eaa-rgaa-accessibility-toolkit' ),
			'manage_options',
			'clientsici-rgaa-eaa',
			[ __CLASS__, 'render_page' ]
		);
	}

	public static function register_settings(): void {
		register_setting(
			'ci_eaa_options_group',
			'ci_eaa_settings',
			[
				'type'              => 'array',
				'sanitize_callback' => 'ci_eaa_sanitize_settings',
				'default'           => ci_eaa_default_settings(),
			]
		);
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'audit';
		if ( ! in_array( $tab, [ 'audit', 'fixes', 'pro' ], true ) ) {
			$tab = 'audit';
		}

		$scan_result     = get_transient( 'ci_eaa_last_audit' );
		$draft_notice    = '';
		$settings        = ci_eaa_get_settings();
		$scan_target_url = home_url( '/' );

		if ( isset( $_POST['ci_run_scan'] ) && check_admin_referer( 'ci_eaa_scan_nonce' ) ) {
			$raw_u           = isset( $_POST['ci_scan_url'] ) ? wp_unslash( $_POST['ci_scan_url'] ) : home_url( '/' );
			$scan_target_url = esc_url_raw( (string) $raw_u );
			$scan_result     = CI_EAA_Scanner::scan_local_url( $scan_target_url );
			set_transient( 'ci_eaa_last_audit', $scan_result, HOUR_IN_SECONDS );
			$tab = 'audit';
		}

		if ( isset( $_POST['ci_create_statement_page'] ) && check_admin_referer( 'ci_eaa_draft_nonce' ) ) {
			if ( current_user_can( 'publish_pages' ) ) {
				$page_id = wp_insert_post(
					[
						'post_title'   => __( 'Accessibility Statement', 'clients-ici-eaa-rgaa-accessibility-toolkit' ),
						'post_content' => '[ci_eaa_statement]',
						'post_status'  => 'draft',
						'post_type'    => 'page',
					]
				);
				if ( ! is_wp_error( $page_id ) && $page_id > 0 ) {
					$edit_link    = get_edit_post_link( $page_id, 'raw' );
					$draft_notice = sprintf(
						'<div class="notice notice-success"><p>%s <a href="%s">%s</a></p></div>',
						esc_html__( 'Draft Accessibility page created with [ci_eaa_statement].', 'clients-ici-eaa-rgaa-accessibility-toolkit' ),
						esc_url( (string) $edit_link ),
						esc_html__( 'Edit page', 'clients-ici-eaa-rgaa-accessibility-toolkit' )
					);
				}
			}
			$tab = 'fixes';
		}

		$media_missing = CI_EAA_Scanner::get_media_missing_alt( 20 );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Clients Ici — EAA & RGAA Accessibility Toolkit', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?> <span style="font-size:13px;font-weight:400;color:#64748b;">v<?php echo esc_html( CI_EAA_VERSION ); ?></span></h1>
			<p><?php esc_html_e( 'Real code-level fixes & 100% local DOM auditing — zero third-party overlay scripts, zero cookies, zero external data transmission.', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></p>

			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=clientsici-rgaa-eaa&tab=audit' ) ); ?>" class="nav-tab <?php echo 'audit' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Local Audit', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=clientsici-rgaa-eaa&tab=fixes' ) ); ?>" class="nav-tab <?php echo 'fixes' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Code Fixes & Statement', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=clientsici-rgaa-eaa&tab=pro' ) ); ?>" class="nav-tab <?php echo 'pro' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Full Audit & Services', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></a>
			</h2>

			<?php if ( 'audit' === $tab ) : ?>
				<div class="card" style="max-width:860px;padding:18px;margin-top:16px;">
					<h2><?php esc_html_e( '100% Local PHP Page Audit (EAA / WCAG 2.1 AA / RGAA)', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></h2>
					<form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px;">
						<?php wp_nonce_field( 'ci_eaa_scan_nonce' ); ?>
						<input type="url" name="ci_scan_url" value="<?php echo esc_attr( $scan_target_url ); ?>" class="regular-text" required>
						<button type="submit" name="ci_run_scan" value="1" class="button button-primary"><?php esc_html_e( 'Run Local Audit Now', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></button>
					</form>

					<?php if ( is_array( $scan_result ) ) : ?>
						<?php if ( empty( $scan_result['ok'] ) ) : ?>
							<div class="notice notice-error inline"><p><?php echo esc_html( (string) ( $scan_result['error'] ?? 'Audit error.' ) ); ?></p></div>
						<?php else : ?>
							<p><strong><?php esc_html_e( 'Automated Local Score:', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></strong> <span style="font-size:20px;font-weight:800;"><?php echo intval( $scan_result['score'] ); ?> / 100</span> (<?php echo esc_html( (string) $scan_result['url'] ); ?>)</p>
							<table class="widefat striped">
								<thead><tr><th><?php esc_html_e( 'Status', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th><th><?php esc_html_e( 'Reference', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th><th><?php esc_html_e( 'Finding', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th></tr></thead>
								<tbody>
									<?php foreach ( (array) ( $scan_result['checks'] ?? [] ) as $chk ) : ?>
										<tr>
											<td><strong><?php echo esc_html( strtoupper( (string) $chk['status'] ) ); ?></strong></td>
											<td><?php echo esc_html( (string) $chk['code'] ); ?></td>
											<td><?php echo esc_html( (string) $chk['msg'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					<?php endif; ?>
				</div>

				<div class="card" style="max-width:860px;padding:18px;margin-top:16px;">
					<h2><?php esc_html_e( 'Media Library Images Missing Alt Text', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?> (<?php echo intval( $media_missing['found_missing'] ); ?>)</h2>
					<?php if ( empty( $media_missing['items'] ) ) : ?>
						<p><?php esc_html_e( 'Great! No images in your Media Library are missing alternative text.', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></p>
					<?php else : ?>
						<ul>
							<?php foreach ( $media_missing['items'] as $att ) : ?>
								<li>
									<strong>#<?php echo intval( $att['id'] ); ?></strong> — <?php echo esc_html( (string) $att['title'] ); ?>
									<?php if ( ! empty( $att['edit_url'] ) ) : ?>
										— <a href="<?php echo esc_url( (string) $att['edit_url'] ); ?>"><?php esc_html_e( 'Add alt text', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></a>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

			<?php elseif ( 'fixes' === $tab ) : ?>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built above.
				echo $draft_notice;
				?>
				<form method="post" action="options.php" class="card" style="max-width:860px;padding:18px;margin-top:16px;">
					<?php settings_fields( 'ci_eaa_options_group' ); ?>
					<h2><?php esc_html_e( 'Code-Level Theme Fixes', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Skip to Content Link', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th>
							<td>
								<label><input type="checkbox" name="ci_eaa_settings[enable_skip_link]" value="1" <?php checked( 1, (int) $settings['enable_skip_link'] ); ?>> <?php esc_html_e( 'Inject accessible keyboard skip link at start of <body>', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label><br>
								<label><?php esc_html_e( 'Target selector ID:', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?> <input type="text" name="ci_eaa_settings[skip_target]" value="<?php echo esc_attr( (string) $settings['skip_target'] ); ?>" class="small-text"></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Visible Keyboard Focus', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th>
							<td><label><input type="checkbox" name="ci_eaa_settings[enable_focus_visible]" value="1" <?php checked( 1, (int) $settings['enable_focus_visible'] ); ?>> <?php esc_html_e( 'Enforce high-contrast :focus-visible outline for keyboard users', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'New-Tab Link Notices', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th>
							<td><label><input type="checkbox" name="ci_eaa_settings[enable_blank_warning]" value="1" <?php checked( 1, (int) $settings['enable_blank_warning'] ); ?>> <?php esc_html_e( 'Append screen-reader notice on target="_blank" links', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Reduced Motion', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th>
							<td><label><input type="checkbox" name="ci_eaa_settings[enable_reduced_motion]" value="1" <?php checked( 1, (int) $settings['enable_reduced_motion'] ); ?>> <?php esc_html_e( 'Honor prefers-reduced-motion: reduce safely across theme animations', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Icon Button Fallback', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></th>
							<td><label><input type="checkbox" name="ci_eaa_settings[enable_wc_aria_fix]" value="1" <?php checked( 1, (int) $settings['enable_wc_aria_fix'] ); ?>> <?php esc_html_e( 'Add fallback aria-label to unlabeled WooCommerce cart/search/menu icons', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label></td>
						</tr>
					</table>

					<hr>
					<h2><?php esc_html_e( 'Accessibility Statement Shortcode Defaults', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="ci_org"><?php esc_html_e( 'Organization Name', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label></th>
							<td><input id="ci_org" type="text" name="ci_eaa_settings[statement_org]" value="<?php echo esc_attr( (string) $settings['statement_org'] ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th scope="row"><label for="ci_mail"><?php esc_html_e( 'Accessibility Contact Email', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label></th>
							<td><input id="ci_mail" type="email" name="ci_eaa_settings[statement_email]" value="<?php echo esc_attr( (string) $settings['statement_email'] ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th scope="row"><label for="ci_lvl"><?php esc_html_e( 'Compliance Level', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></label></th>
							<td>
								<select id="ci_lvl" name="ci_eaa_settings[statement_level]">
									<option value="partial" <?php selected( 'partial', $settings['statement_level'] ); ?>><?php esc_html_e( 'Partially compliant', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></option>
									<option value="full" <?php selected( 'full', $settings['statement_level'] ); ?>><?php esc_html_e( 'Fully compliant', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></option>
									<option value="non" <?php selected( 'non', $settings['statement_level'] ); ?>><?php esc_html_e( 'Non-compliant', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></option>
								</select>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Save Settings', 'clients-ici-eaa-rgaa-accessibility-toolkit' ) ); ?>
				</form>

				<div class="card" style="max-width:860px;padding:18px;margin-top:16px;">
					<h3><?php esc_html_e( 'Publish Legal Statement Page', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></h3>
					<p><?php esc_html_e( 'Shortcode:', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?> <code>[ci_eaa_statement]</code> <?php esc_html_e( '(or', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?> <code>[declaration_accessibilite_rgaa]</code>).</p>
					<form method="post">
						<?php wp_nonce_field( 'ci_eaa_draft_nonce' ); ?>
						<button type="submit" name="ci_create_statement_page" value="1" class="button"><?php esc_html_e( 'Create Draft Accessibility Page (1 click)', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></button>
					</form>
				</div>

			<?php else : ?>
				<div class="card" style="max-width:860px;padding:18px;margin-top:16px;">
					<h2><?php esc_html_e( 'Need Theme Code Remediation, Multi-Page Audit or Shopify Setup?', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></h2>
					<p><?php esc_html_e( 'This free WordPress plugin handles local checks, skip links, focus outlines, and your legal statement. For full WooCommerce / custom theme fixes or live browser inspection on checkout pages:', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></p>
					<ul>
						<li><a href="https://clientsici.fr/plugin-rgaa-ecommerce/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Done-for-you EAA / RGAA Theme Compliance & Multi-Page Audit (199 €) — Clients Ici', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></a></li>
						<li><a href="https://clientsici.fr/extension-accessibilite/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Live Browser Extension for Staging & Authenticated Checkout Audits — Clients Ici', 'clients-ici-eaa-rgaa-accessibility-toolkit' ); ?></a></li>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
