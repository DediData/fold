# Decisions: قالب Fold

<!-- Managed by AutoDev. Decisions are edited in AutoDev (project page, Decisions) and reach this file through a pull request. Edits made here directly are read back into AutoDev on the next repository sync. -->

## D-002: Use Git as the Version Control System

Status: active

The plan relies on Git commands (log, checkout, reset, push) to identify, backup, and revert commits, making Git the core VCS for this project. This choice enables precise state restoration and history tracking.

## D-001: Adopt Force Push After Hard Reset for Main Branch Rollback

Status: active

Resetting the main branch to an older commit requires a force push to overwrite the remote branch state. This decision ensures the repository reflects the desired historical state while acknowledging the destructive nature of the operation.
