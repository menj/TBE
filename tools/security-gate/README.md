# Security Gate

Security Gate 0.1.0 by LESIS (lesis-lat/security-gate), MIT licence (`LICENSE.md`), copied unchanged from the owner's upload on 19 December 2026. `.github/workflows/security-gate.yml` runs it on every pull request and push to `main`. It fails when the repository has any open Dependabot, code scanning or secret scanning alert. The limit is 0 at every severity.

Run it locally with `perl security-gate.pl -t TOKEN -r menj/TBE -c 0 -h 0 -m 0 -l 0 --code-alerts` after `cpanm --installdeps .`.
