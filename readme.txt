=== Clients Ici — EAA & RGAA Accessibility Toolkit ===
Contributors: yossefhs
Tags: accessibility, eaa, wcag, rgaa, woocommerce
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Code-level EAA, WCAG 2.1 AA & RGAA accessibility fixes, 100% local DOM & Media Library audit, and bilingual Accessibility Statement.

== Description ==

With the European Accessibility Act (Directive (EU) 2019/882) and national laws such as France's RGAA taking effect, WordPress and WooCommerce sites need genuine structural fixes and a compliant Accessibility Statement — not bloated floating JavaScript overlays.

**Clients Ici — EAA & RGAA Accessibility Toolkit** runs **100% locally inside your WordPress server**. It drops zero cookies and sends zero requests to external SaaS servers.

### Key Features
* **Keyboard Skip Link:** Injects a clean, focus-visible "Skip to main content" link at the start of `<body>` (`wp_body_open`).
* **Visible Keyboard Focus (`:focus-visible`):** Ensures links, buttons, and form fields display a crisp high-contrast focus outline.
* **New-Tab Screen-Reader Notice:** Automatically adds accessible context to `target="_blank"` links lacking labels.
* **Reduced Motion Protection:** Respects visitors' `prefers-reduced-motion` OS preference.
* **WooCommerce Icon Fallbacks:** Adds fallback `aria-label` attributes to empty icon-only cart, search, and mobile menu toggles.
* **100% Local Audit (`Tools -> EAA Accessibility`):** Uses PHP `DOMDocument` locally to verify `<html lang>`, `<title>`, landmarks, H1–H6 hierarchy, missing `alt` attributes, unlabeled form controls, empty links/buttons, and mobile zoom locks — plus a Media Library report listing images missing `alt` text.
* **Bilingual Accessibility Statement Shortcode:** `[ci_eaa_statement]` (also supports `[declaration_accessibilite_rgaa]`) outputs an EN or FR (with Défenseur des droits escalation) legal statement and creates a draft page in 1 click.

== Installation ==

1. Upload the `clientsici-rgaa-eaa` folder to `/wp-content/plugins/` or upload `clientsici-rgaa-eaa.zip` via **Plugins -> Add New -> Upload Plugin**.
2. Activate the plugin.
3. Open **Tools -> EAA Accessibility** to run your local audit and review Media Library images missing alt text.
4. Configure theme fixes and create your Accessibility Statement page under **Code Fixes & Statement**.

== Frequently Asked Questions ==

= Does this plugin inject a floating accessibility overlay toolbar? =
No. Automated overlay toolbars do not resolve underlying HTML accessibility issues and do not guarantee EAA or RGAA compliance. This plugin applies real, lightweight code fixes and helps you audit and publish your legal statement.

= Does this plugin send any data to external servers? =
No. In version 2.0.0, all DOM auditing and Media Library checks happen 100% locally on your own WordPress server.

= What shortcodes are supported? =
Use `[ci_eaa_statement]` (or `[declaration_accessibilite_rgaa]`) with optional attributes: `lang="auto|en|fr"`, `entreprise="..."`, `email="..."`, `telephone="..."`, `conformite="partial|full|non"`.

== Changelog ==

= 2.0.0 =
* Replaced external scanner request with 100% local PHP `DOMDocument` auditor (`CI_EAA_Scanner`).
* Added Media Library missing-alt attachment detector with direct edit links.
* Added modular frontend code fixes via properly enqueued CSS/JS (`skip link`, `:focus-visible`, `target="_blank"`, `prefers-reduced-motion`, icon button ARIA fallbacks).
* Added bilingual `[ci_eaa_statement]` shortcode and 1-click draft page creator.
* Added clean `uninstall.php` and WordPress Settings API sanitization.

= 1.0.0 =
* Initial release with skip link and French RGAA statement shortcode.
