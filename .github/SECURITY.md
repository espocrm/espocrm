# Security Policy

## Reporting a vulnerability

If you believe you have discovered a vulnerability in EspoCRM, please contact us via [this](https://www.espocrm.com/contacts/) or [this](https://www.espocrm.com/support/) forms.
Or create a private vulnerability report on GitHub.

What reports we do not accept:

- Executing PHP code by an extension, during extension installation or upgrade process.
- Exposing contacts through the target list, campaign, or mass email features,
provided that the user already has access to these features.
- Field-level ACL bypasses in features that require the field value (e.g. a forbidden Name field is still visible in the Activities panel).
- Field-level ACL bypass in full-text search.
- Certain destructive or confidentiality-impacting capabilities available to regular users through documented privileged access scopes (e.g. Import).
- SSRF in IMAP/SMTP with TOCTOU.

Submitting multiple unverified reports without a proper proof of concept may be considered
abuse of the reporting process.

### Appreciated

We appreciate it if you prefer sending reports on working days rather than on weekends or holidays.
Unless it is really critical.

We appreciate it if the score is not deliberately inflated.

### No precedent

Previously published advisories or CVEs do not necessarily establish precedents for handling similar reports in the future.
The fact that a particular issue was previously published as a vulnerability does not mean that a similar issue
will necessarily be addressed or published in the future.
