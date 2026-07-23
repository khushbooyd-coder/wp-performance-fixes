# WP Performance Fixes

Reusable WordPress plugin bundling common page-speed fixes: render-blocking
JS deferral, image lazy-loading, LCP image priority, preconnect trimming,
and static-asset cache headers.

## Install
1. Copy this folder to `wp-content/plugins/` (or zip and upload via
   wp-admin → Plugins → Add New → Upload).
2. Activate under **Plugins**.
3. Configure the site-specific values below — out of the box this plugin
   is mostly inert until configured.

## Configuration (per site)

### Defer render-blocking JS
In `wp-performance-fixes.php`, add script handles to `$defer_handles`.
Find handles via Query Monitor (free plugin) → Scripts tab, or by
matching `<script id="HANDLE-js" src="...">` in page source.

### LCP hero image
In `preload_lcp_image()`, set `$lcp_image_url` for the relevant
template condition (`is_front_page()`, `is_page()`, etc.), or wire it
to pull dynamically from the featured image / a custom field.

If the hero is a page-builder row background image rather than an
`<img>` tag, also disable any builder-level "lazy load" toggle on that
row.

### Preconnects
Add the 2–3 origins actually worth preconnecting to (fonts, analytics,
etc.) to `$keep_domains`. Until this is set, the filter leaves
preconnects untouched.

### Cache headers
Prefer applying `cache-headers.htaccess-snippet.txt` at the server
level; the PHP fallback in the plugin covers hosts where `.htaccess`
isn't editable.

## Not covered — needs per-site diagnosis
- **Forced reflow / layout thrashing**: profile with Chrome DevTools →
  Performance tab to find the exact offending script; no generic fix
  applies.
- **Image compression / format conversion**: use a dedicated tool
  (ShortPixel, Imagify, etc.) rather than custom code for bulk
  WebP/AVIF conversion.

## Testing
Re-run PageSpeed Insights after each configuration change individually
rather than all at once, so score changes can be attributed correctly.
