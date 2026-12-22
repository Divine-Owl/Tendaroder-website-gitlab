# IntegrityOS Decisions Log

## 2026-12-22 — System Integrity Hardening (`fix/system-integrity-hardening`)
- **Decision:** Made `trustProxies` opt-in via `TRUSTED_PROXIES` env var instead of hardcoded `at: '*'`.
  - **Rationale:** Prevents `X-Forwarded-For` and `X-Forwarded-Host` spoofing on direct cPanel shared hosting while keeping ngrok local dev working via `TRUSTED_PROXIES=*` in local `.env`.
- **Decision:** Hardened `deploy/install.php` to enforce `!$installed` on POST, require `INSTALL_TOKEN` if `APP_KEY` is already set, and never render `DB_PASSWORD` into HTML.
  - **Rationale:** Closes unauthenticated credential disclosure and re-install takeover if self-deletion fails on shared hosting.
- **Decision:** Removed committed `.zip` archives, DB dumps, and debug captures from `HEAD` via PR rather than rewriting history directly.
  - **Rationale:** Safe non-destructive git hygiene; historical blob purge (`git filter-repo`) and credential rotation remain explicit owner follow-ups.
