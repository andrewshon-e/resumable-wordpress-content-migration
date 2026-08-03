# Application form draft

Link to the runner itself so the reviewer lands on a specific code sample; the repository README provides the surrounding architecture and run instructions.

## CODE SAMPLE URL #1

```text
https://github.com/andrewshon-e/resumable-wordpress-content-migration/blob/main/src/MigrationRunner.php
```

## Description

I built this PHP 8.2 sample around a problem I have seen make content migrations risky: a long-running import should be safe to preview, interrupt, and run again without duplicating content or skipping the record that failed. The migration reads JSONL as a stream, validates each record, and uses a stable fingerprint to decide whether to create, update, or skip a WordPress post. Successful writes advance an atomic checkpoint; database failures stop the run before that checkpoint moves, while malformed source records are reported without blocking the rest of the file.

I am proud of the separation between the migration policy and the WordPress adapter. The runner is small, framework-independent, and covered by tests for idempotency, dry runs, invalid data, write failures, and resume behavior. The WordPress boundary handles author lookup, post-type validation, sanitization, prepared SQL, and WP-CLI output. I also documented the choices I would revisit for a parallel production import, including a uniquely indexed mapping table and source-file integrity checks. This sample represents how I approach client work: make failure behavior explicit, keep code readable, and leave the next developer enough context to operate and extend it safely.
