# Agents: قالب Fold

<!-- autodev:begin (managed by AutoDev; edit rules and decisions in AutoDev, not here) -->
## Rules and decisions for agents (AutoDev)

The source of truth is this repository: rules in `docs/rules.md`, decisions in `docs/decisions.md`, the architecture in `docs/architecture.md`. AutoDev keeps this section and those files in sync through pull requests; never push to the default branch directly.

### Rules

1. در برنامه نویسی قالب ها و افزونه های وردپرس حتما از WordPress coding standard استفاده شود.

### Active decisions

- D-002 Use Git as the Version Control System: The plan relies on Git commands (log, checkout, reset, push) to identify, backup, and revert commits, making Git the core VCS for this project.
- D-001 Adopt Force Push After Hard Reset for Main Branch Rollback: Resetting the main branch to an older commit requires a force push to overwrite the remote branch state.
<!-- autodev:end -->
