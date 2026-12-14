# Architecture: قالب Fold

<!-- autodev:begin (managed by AutoDev; edit rules and decisions in AutoDev, not here) -->
## Architecture decisions (AutoDev)

### D-002: Use Git as the Version Control System

The plan relies on Git commands (log, checkout, reset, push) to identify, backup, and revert commits, making Git the core VCS for this project. This choice enables precise state restoration and history tracking.

### D-001: Adopt Force Push After Hard Reset for Main Branch Rollback

Resetting the main branch to an older commit requires a force push to overwrite the remote branch state. This decision ensures the repository reflects the desired historical state while acknowledging the destructive nature of the operation.

Full text and history: `docs/decisions.md`.
<!-- autodev:end -->
