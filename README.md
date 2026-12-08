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

## Features implemented
- `project` custom post type (title, editor, excerpt, featured image, REST enabled).
- Native meta fields (no ACF dependency): **Client Name** (text), **Project Status** (Active/Completed), **Budget** (number), registered with `register_post_meta()` + sanitize callbacks and shown in the admin list table.
- Secure data handling: nonce, autosave/revision guard, `edit_post` capability check, `sanitize_text_field`, status whitelist, numeric/non-negative budget validation, output escaping.
- AJAX (`wp_ajax` + `wp_ajax_nopriv`) with nonce verification.
- Custom REST endpoint with validated query args.
- Shared repository class with transient caching, invalidated automatically when a project changes.
- Safe DOM rendering on the front end (`textContent`, no `innerHTML`).
- Translation ready (`netcom-custom` text domain).

## REST endpoint
```
GET /wp-json/netcom-custom/v1/projects
GET /wp-json/netcom-custom/v1/projects?status=active
GET /wp-json/netcom-custom/v1/projects?status=completed&per_page=10
```
Example response:
```json
{
  "success": true,
  "count": 1,
  "projects": [
    {
      "id": 12,
      "title": "Website Redesign",
      "client_name": "Acme Corp",
      "status": "active",
      "status_label": "Active",
      "budget": 5000,
      "link": "http://example.local/projects/website-redesign/"
    }
  ]
}
```
Test in the browser or Postman. If you get a 404, go to *Settings → Permalinks* and click **Save**.

## AJAX flow
1. The shortcode renders the button and enqueues `assets/js/load-active-projects.js`.
2. `wp_localize_script` passes `ajaxUrl`, the action name, a nonce and translated strings to the script as `NetcomProjects`.
3. Clicking **Load Active Projects** sends `POST admin-ajax.php` with `action=nc_load_active_projects` and the `nonce`.
4. `NC_Ajax::handle()` verifies the nonce, asks `NC_Repository` for published projects where `project_status = active`, and replies with `wp_send_json_success()`.
5. The script receives `{ success, data: { count, projects } }` and renders the cards.

## Structure
```
netcom-custom/
├── netcom-custom.php
├── uninstall.php
├── includes/
│   ├── class-nc-post-type.php
│   ├── class-nc-meta-boxes.php
│   ├── class-nc-repository.php
│   ├── class-nc-ajax.php
│   ├── class-nc-rest-api.php
│   └── class-nc-frontend.php
├── assets/
│   ├── js/load-active-projects.js
│   └── css/projects.css
├── languages/
├── front-page.php.example
└── README.md
```

## Hooks
- `nc_ajax_projects_limit` (filter) – max projects returned by AJAX (default 50).
- `nc_load_projects_assets` (filter) – force/disable asset loading.

## Notes
- The AJAX/REST data is public (published projects only). The nonce protects against CSRF; on fully page-cached sites a cached nonce can expire, in which case the REST endpoint is the cache-friendly alternative.
