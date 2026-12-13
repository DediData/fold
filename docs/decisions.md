# Decisions: قالب Fold

<!-- Managed by AutoDev. Decisions are edited in AutoDev (project page, Decisions) and reach this file through a pull request. Edits made here directly are read back into AutoDev on the next repository sync. -->

## D-003: How to Display SEO Audit Results

Status: active

The plan assumes an admin-facing way to present audit findings. We must decide whether to show the list in a dedicated admin page, as dashboard widgets, or via debug logs. A simple, non‑intrusive approach is a separate admin page under Settings → SEO Audit, using the Settings API for persistence and permissions. This keeps the audit isolated from core theme code and allows future customization.

## D-002: Sitemap Caching Strategy

Status: active

Generating sitemap.xml on every request can be costly. The project should cache the sitemap XML in a transient (e.g., 'dedi_sitemap_cache') and refresh it on post or page save via wp_insert_post and wp_update_post hooks. The cache expiry can be set to 12 hours or invalidated immediately after content changes to balance freshness and performance.

## D-001: Structured Data Output Method

Status: active

Structured data for blog posts will be embedded inline in the page head as a <script type="application/ld+json"> tag. This aligns with schema.org and Google best practices and avoids extra HTTP requests. The content must be JSON‑encoded with wp_json_encode, wrapped in an escaped PHP string, and output only for single‑post templates.
