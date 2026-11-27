=== ForgeHub Local Google Fonts & Bloat Remover ===
Contributors: wpforgehub
Tags: local google fonts, gdpr, pagespeed, performance, bloat remover
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Remove frontend bloat with one-click toggles and host Google Fonts locally as WOFF2 for GDPR compliance and faster PageSpeed scores.

== Description ==

**ForgeHub Local Google Fonts & Bloat Remover** gives you granular, one-click control over unnecessary frontend scripts, head tags, and HTTP headers—without breaking your theme or adding heavy dashboard clutter.

Keep your site lean and fast with native hooks that strip unused emoji scripts, oEmbed discovery, RSD/WLWManifest links, shortlinks, generator meta tags, and frontend Dashicons for logged-out visitors.

### Key Features (Free Version)
* **Disable Emoji Scripts & Styles**: Removes frontend/admin emoji scripts, inline CSS, TinyMCE emoji plugin, and the `s.w.org` DNS prefetch hint.
* **Disable oEmbed Discovery & Embed Script**: Strips oEmbed discovery tags, REST routes, and the frontend embed script when you do not embed external posts.
* **Remove RSD & WLWManifest Head Links**: Eliminates legacy XML-RPC EditURI and Windows Live Writer discovery tags from `<head>`.
* **Remove Shortlink Tag & HTTP Header**: Cleans redundant `rel="shortlink"` HTML tags and HTTP `Link:` headers.
* **Disable Frontend Dashicons for Visitors**: Dequeues the ~35 KB Dashicons icon font for logged-out visitors while preserving it for logged-in users and the admin bar.
* **Remove Generator Meta Tag & XML-RPC Pingback Header**: Optional security-minded cleanup toggles for `<meta name="generator">` and `X-Pingback`.
* **One-Click Recommended Preset & Zero-Nag UI**: Apply safe defaults in one click with a WCAG 2.1 AA compliant settings screen and zero external requests.

### Pro Features (Separate Commercial Plugin)
Need automatic local Google Fonts hosting for GDPR compliance and faster Core Web Vitals? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/local-fonts-speed/) and is not bundled in this free plugin:
* **Automatic Local Google Fonts Hosting (WOFF2)**: Intercepts enqueued `fonts.googleapis.com` stylesheets on the frontend, downloads `.woff2` font files to `/wp-content/uploads/wpfh-fonts/`, and serves local `@font-face` CSS.
* **Zero External Requests to Google (GDPR)**: Automatically strips `fonts.googleapis.com` and `fonts.gstatic.com` preconnect and DNS-prefetch resource hints.
* **Configurable `font-display` Control**: Enforce `swap`, `optional`, `fallback`, `auto`, or `block` across all localized `@font-face` rules to eliminate invisible text (FOIT) and reduce CLS.
* **Local Font Cache Inspector & Pre-Cache Tool**: View cached font families, WOFF2 file counts, and disk usage; pre-cache any Google Fonts CSS URL or clear the local cache in one click.

== Installation ==

1. Upload the `forgehub-local-fonts-speed` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Navigate to **Settings > Local Fonts & Speed** to enable your preferred bloat removal toggles.

== Frequently Asked Questions ==

= Will disabling Dashicons break my admin bar? =
No. Frontend Dashicons are only dequeued for logged-out visitors (`! is_user_logged_in()`). Logged-in editors and administrators keep full Dashicons support.

= Does this plugin connect to any external service? =
No. The free edition runs 100% locally with zero outbound HTTP requests. The Pro edition fetches Google Fonts files once from `fonts.googleapis.com` / `fonts.gstatic.com` on your server and caches them locally in `/wp-content/uploads/wpfh-fonts/`.

= Can I revert any optimization if my theme needs it? =
Yes. Every optimization is an individual toggle in **Settings > Local Fonts & Speed**. Unchecking a toggle restores default behavior immediately without editing theme files or `.htaccess`.

= How do I clear cached local fonts in the Pro edition? =
Open **Settings > Local Fonts & Speed** and click **Clear Local Font Cache**. All cached `.woff2` and `.css` files in `/wp-content/uploads/wpfh-fonts/` are removed cleanly and regenerated on demand.

== Screenshots ==

1. ForgeHub Local Google Fonts & Bloat Remover settings dashboard showing granular bloat removal toggles, one-click recommended preset, and Pro local WOFF2 font cache controls.

== Changelog ==

= 1.0.0 =
* Initial stable release with toggle-based Emoji, oEmbed, RSD, WLWManifest, Shortlink, Frontend Dashicons, Generator, and XML-RPC Pingback removal, plus Pro Local Google Fonts WOFF2 hosting, `font-display` strategy control, Google resource hint stripping, and local font cache manager.
