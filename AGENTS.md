# Agents: قالب Fold

<!-- autodev:begin (managed by AutoDev; edit rules and decisions in AutoDev, not here) -->
## Rules and decisions for agents (AutoDev)

The source of truth is this repository: rules in `docs/rules.md`, decisions in `docs/decisions.md`, the architecture in `docs/architecture.md`. AutoDev keeps this section and those files in sync through pull requests; never push to the default branch directly.

### Rules

1. در برنامه نویسی قالب ها و افزونه های وردپرس حتما از WordPress coding standard استفاده شود.

### Active decisions

- D-003 How to Display SEO Audit Results: The plan assumes an admin-facing way to present audit findings.
- D-002 Sitemap Caching Strategy: Generating sitemap.xml on every request can be costly.
- D-001 Structured Data Output Method: Structured data for blog posts will be embedded inline in the page head as a <script type="application/ld+json"> tag.
<!-- autodev:end -->
