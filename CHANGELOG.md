# Changelog

All notable changes to `lettermint-php` will be documented in this file.

## 3.4.0 - 2026-12-02

### What's Changed

* chore(deps): bump actions/create-github-app-token from 3.3.0 to 3.4.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/60
* chore(deps): bump stefanzweifel/changelog-updater-action from 1.12.0 to 1.13.3 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/59
* ci: add a ci job that sums up the pull request checks by @bjarn in https://github.com/lettermint/lettermint-php/pull/61
* ci: turn off Composer's install blocking in CI by @bjarn in https://github.com/lettermint/lettermint-php/pull/62
* feat: update team API tokens by @bjarn in https://github.com/lettermint/lettermint-php/pull/63
* feat: upgrade and rotate the DKIM key of a domain by @bjarn in https://github.com/lettermint/lettermint-php/pull/64
* feat: manage the custom tracking domain of a project by @bjarn in https://github.com/lettermint/lettermint-php/pull/65
* feat: support inbound malware quarantine, unmatched action and complaint rate by @bjarn in https://github.com/lettermint/lettermint-php/pull/67
* feat: manage the inbound rules of a route by @bjarn in https://github.com/lettermint/lettermint-php/pull/68

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/3.3.0...3.4.0

## 3.3.0 - 2026-10-30

### What's Changed

* feat: add the inbound.rejected webhook event by @bjarn in https://github.com/lettermint/lettermint-php/pull/55
* feat: manage project API tokens by @bjarn in https://github.com/lettermint/lettermint-php/pull/56
* feat: manage team API tokens by @bjarn in https://github.com/lettermint/lettermint-php/pull/57

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/3.2.0...3.3.0

## 3.2.0 - 2026-10-23

### What's Changed

* feat: add messages resend by @bjarn in https://github.com/lettermint/lettermint-php/pull/46
* feat: add per-email idempotency keys to batch send by @bjarn in https://github.com/lettermint/lettermint-php/pull/47
* chore(deps): bump actions/create-github-app-token from 3.2.0 to 3.3.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/50
* feat: add webhook delivery retry by @bjarn in https://github.com/lettermint/lettermint-php/pull/49
* feat: add team invites by @bjarn in https://github.com/lettermint/lettermint-php/pull/51
* feat: add team role management by @bjarn in https://github.com/lettermint/lettermint-php/pull/52
* feat: add team member removal and a project filter for the member list by @bjarn in https://github.com/lettermint/lettermint-php/pull/53

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/3.1.0...3.2.0

## 3.1.0 - 2026-10-11

### What's Changed

* docs: add the 2.8.0 and 3.0.0 changelog entries by @bjarn in https://github.com/lettermint/lettermint-php/pull/45
* feat: add analyticsPages, retryAfter on server errors and the latest API types by @bjarn in https://github.com/lettermint/lettermint-php/pull/44

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/3.0.0...3.1.0

## 3.0.0 - 2026-10-04

### What's Changed

* feat(webhooks): support Basic Auth credentials and read flags by @bjarn in https://github.com/lettermint/lettermint-php/pull/42
* feat!: Lettermint PHP SDK 3.0 by @bjarn in https://github.com/lettermint/lettermint-php/pull/43

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.8.0...3.0.0

## 2.8.0 - 2026-10-01

### What's Changed

* Use the SDK release bot for changelog updates by @bjarn in https://github.com/lettermint/lettermint-php/pull/36
* chore(deps): bump actions/create-github-app-token from 2.2.2 to 3.2.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/37
* Read the release bot identity from GitHub by @bjarn in https://github.com/lettermint/lettermint-php/pull/38
* feat(api): add sandbox delivery contracts by @bjarn in https://github.com/lettermint/lettermint-php/pull/39
* feat(api): add analytics and project report forwarding by @bjarn in https://github.com/lettermint/lettermint-php/pull/40
* fix(types): hydrate nested API resources and inbound route domains by @bjarn in https://github.com/lettermint/lettermint-php/pull/41

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.7.0...2.8.0

## 2.7.0 - 2026-09-14

### What's Changed

* feat: add typed message tags by @bjarn in https://github.com/lettermint/lettermint-php/pull/32
* chore: add all team as code owners by @bjarn in https://github.com/lettermint/lettermint-php/pull/33
* Allow Guzzle 8.x alongside 7.x by @jeffreyvanhees in https://github.com/lettermint/lettermint-php/pull/35

### New Contributors

* @jeffreyvanhees made their first contribution in https://github.com/lettermint/lettermint-php/pull/35

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.6.0...2.7.0

## 2.6.0 - 2026-09-05

### What's Changed

* feat(api): support quarantined inbound message processing by @bjarn in https://github.com/lettermint/lettermint-php/pull/31

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.5.0...2.6.0

## 2.5.0 - 2026-08-27

### What's Changed

* feat(api): support scheduled message delivery by @bjarn in https://github.com/lettermint/lettermint-php/pull/30

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/v2.4.0...2.5.0

## v2.4.0 - 2026-08-19

### What's Changed

* feat(api): support message tags and disposable email suppression by @bjarn in https://github.com/lettermint/lettermint-php/pull/29

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.3.0...v2.4.0

## 2.3.0 - 2026-08-13

### What's Changed

* feat(api): add team RBAC, TLS email settings, and batch idempotency by @bjarn in https://github.com/lettermint/lettermint-php/pull/28

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.2.0...2.3.0

## 2.2.0 - 2026-07-07

### What's Changed

* chore(deps): bump actions/checkout from 6 to 7 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/26
* feat: add route settings, webhook auto-reply events, and blocked file types by @bjarn in https://github.com/lettermint/lettermint-php/pull/27

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.1.0...2.2.0

## 2.1.0 - 2026-06-13

### What's Changed

* Delete .github/workflows/dependabot-auto-merge.yml by @bjarn in https://github.com/lettermint/lettermint-php/pull/24
* Make HTTP client timeout configurable by @heikokrebs in https://github.com/lettermint/lettermint-php/pull/25

### New Contributors

* @heikokrebs made their first contribution in https://github.com/lettermint/lettermint-php/pull/25

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/2.0.0...2.1.0

## 2.0.0 - 2026-05-10

### What's Changed

* chore: add Discord badge to README by @bjarn in https://github.com/lettermint/lettermint-php/pull/15
* chore(deps): bump dependabot/fetch-metadata from 2.4.0 to 2.5.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/16
* chore(deps): bump ramsey/composer-install from 3 to 4 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/17
* chore(deps): bump dependabot/fetch-metadata from 2.5.0 to 3.0.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/19
* feat: add PHPStan type annotations to improve type safety by @bjarn in https://github.com/lettermint/lettermint-php/pull/20
* chore(deps): bump dependabot/fetch-metadata from 3.0.0 to 3.1.0 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/21
* chore: update company name in LICENSE by @bjarn in https://github.com/lettermint/lettermint-php/pull/23
* feat: add Team API endpoints by @bjarn in https://github.com/lettermint/lettermint-php/pull/22

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.5.1...2.0.0

## 1.5.1 - 2025-12-23

### What's Changed

* feat: add custom User-Agent header to HttpClient by @bjarn in https://github.com/lettermint/lettermint-php/pull/14

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.5.0...1.5.1

## 1.5.0 - 2025-11-27

### What's Changed

* feat: add webhook signature verification support by @bjarn in https://github.com/lettermint/lettermint-php/pull/13

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.4.1...1.5.0

## 1.4.1 - 2025-11-24

### What's Changed

* chore(deps): bump stefanzweifel/git-auto-commit-action from 6 to 7 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/10
* chore(deps): bump actions/checkout from 3 to 6 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/11
* feat(send): clear payload and idempotency key after sending by @Bjornftw in https://github.com/lettermint/lettermint-php/pull/12

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.4.0...1.4.1

## 1.4.0 - 2025-10-07

### What's Changed

* feat: add inline attachment support to EmailEndpoint by @bjarn in https://github.com/lettermint/lettermint-php/pull/8
* chore(deps): bump actions/checkout from 4 to 5 by @dependabot[bot] in https://github.com/lettermint/lettermint-php/pull/7

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.3.0...1.4.0

## v1.3.0 - 2025-08-24

### What's Changed

* Add tag support to EmailEndpoint by @bjarn in https://github.com/lettermint/lettermint-php/pull/6

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.2.0...1.3.0

## v1.2.0 - 2025-08-23

### What's Changed

* Add metadata support for emails by @bjarn in https://github.com/lettermint/lettermint-php/pull/5

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.1.1...1.2.0

## 1.1.1 - 2025-06-28

This release fixes the invalid tag of 1.1.0 - which doesn't contain the changes it should've. Sorry!

### What's Changed

* feat: add idempotency support to EmailEndpoint by @bjarn in https://github.com/lettermint/lettermint-php/pull/4
* chore(deps): bump stefanzweifel/git-auto-commit-action from 5 to 6 by @dependabot in https://github.com/lettermint/lettermint-php/pull/3

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.1.0...1.1.1

## 1.1.0 - 2025-06-28

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/1.0.0...1.1.0

## 1.0.0 - 2025-06-14

### What's Changed

* chore(deps): bump dependabot/fetch-metadata from 2.3.0 to 2.4.0 by @dependabot in https://github.com/lettermint/lettermint-php/pull/1
* feat: add route method to EmailEndpoint by @bjarn in https://github.com/lettermint/lettermint-php/pull/2

### New Contributors

* @dependabot made their first contribution in https://github.com/lettermint/lettermint-php/pull/1
* @bjarn made their first contribution in https://github.com/lettermint/lettermint-php/pull/2

**Full Changelog**: https://github.com/lettermint/lettermint-php/compare/0.1.1...1.0.0
