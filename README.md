# Netcom Custom

A WordPress plugin that registers a **Projects** custom post type with secure meta fields, a front-end **AJAX** "Load Active Projects" feature, and a custom **REST API** endpoint.

## Requirements
- WordPress 6.0+
- PHP 7.4+

## Setup
1. Clone into your plugins directory:
   ```bash
   cd wp-content/plugins
   git clone <your-repo-url> netcom-custom
   ```
2. Activate **Netcom Custom** in *Plugins* (this flushes rewrite rules).
3. Go to **Projects → Add New**, fill in *Client Name*, *Project Status* and *Budget*, then publish a few projects (mix of Active / Completed).
4. Display the button using either:
   - Shortcode in any page/post: `[netcom_active_projects]`
   - Theme template (see `front-page.php.example`): `<?php echo do_shortcode( '[netcom_active_projects]' ); ?>`

   Assets automatically load on the front page and on any singular page containing the shortcode.

