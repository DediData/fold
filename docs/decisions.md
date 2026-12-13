# Decisions: قالب Fold

<!-- Managed by AutoDev. Decisions are edited in AutoDev (project page, Decisions) and reach this file through a pull request. Edits made here directly are read back into AutoDev on the next repository sync. -->

## D-001: Structured Data Output Method

Status: active

Structured data for blog posts will be embedded inline in the page head as a <script type="application/ld+json"> tag. This aligns with schema.org and Google best practices and avoids extra HTTP requests. The content must be JSON‑encoded with wp_json_encode, wrapped in an escaped PHP string, and output only for single‑post templates.
