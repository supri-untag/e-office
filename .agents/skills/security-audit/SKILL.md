---
name: security-audit
description: Perform an evidence-based application security audit, especially for Laravel/PHP and JavaScript, when the user requests a security review, vulnerability audit or hardening. Do not launch a broad audit during ordinary UI or feature work.
---

# Security audit

Scope the review to the requested application, change or surface. An audit request authorizes inspection and local verification, not production exploitation or unrelated remediation. Follow existing user authorization when fixes are explicitly requested.

## Establish evidence

Read project rules, installed package versions, routes, middleware and existing tests. Prefer project documentation tools; otherwise inspect installed framework code or version-matched official documentation. Do not guess framework defaults. Do not print .env contents, credentials, tokens, private documents or personal data into reports.

Map public, authenticated, participant and administrative endpoints and follow sensitive actions from route through request validation, policy, controller, storage and response. Verify authentication separately from authorization.

## Review relevant surfaces

- Object access: ownership and conference/tenant scoping on read, update, download, export and deletion. UUIDs are identifiers, not access control. Review reviewer assignments and administrative role restrictions.
- Account flows: registration, login, reset tokens, verification, session regeneration, CSRF protection, rate limits and privilege escalation through editable roles or mass assignment.
- Payments and submissions: trusted server-side amount/currency, state transitions, locked records, repeated requests, transactions and audit trails. Check that participant-controlled fields cannot mark payments verified or submissions accepted.
- Files: MIME/size validation, path traversal, private storage, authorized downloads, generated PDFs, and executable or active content. Test with harmless local fixtures, not real sensitive files.
- Output and requests: raw Blade output, HTML injection, SQL interpolation, shell commands, untrusted redirects, remote URL fetching/SSRF and unsafe deserialization. Trace attacker-controlled input to the sink before claiming a vulnerability.
- Configuration: debug exposure, cookie settings, CORS, proxy trust, exception output and logs. Distinguish confirmed production configuration from local development settings.
- Dependencies: use composer audit and npm audit when relevant and network access is available. Do not automatically upgrade packages. Distinguish advisories, installed vulnerable versions and demonstrated application exposure.

Use isolated test databases, factories and mocked external integrations. Never run migration resets against the application's database or send real mail during audit tests. Live scanning, credential rotation, destructive tests and external writes require explicit scope and authorization. If evidence is unavailable, report the gap rather than assuming safety or vulnerability.

## Findings and fixes

For each confirmed finding, give severity, confidence, file and line, attacker prerequisites, affected behavior, a minimal safe reproduction, impact and a focused remediation. Separate confirmed issues from hypotheses and hardening suggestions. Rank severity by plausible impact and exploitability, not alarming vocabulary.

When authorized to fix, make the smallest coherent change and add regression tests at the security boundary, including cross-user access and relevant failure cases. Run affected tests and required formatters. Do not claim that passing tests prove the entire application secure.

Finish with prioritized findings (or no confirmed findings), scope reviewed, verification performed and material coverage gaps. Create a report file only when requested. Do not claim to have completed an audit merely by installing this skill.
