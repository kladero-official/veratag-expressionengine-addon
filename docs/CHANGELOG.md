# Changelog

All notable changes to the vera[tag] ExpressionEngine add-on are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-06

Initial release of the vera[tag] add-on for ExpressionEngine.

### Added

- A **vera[tag]** entry in the Control Panel menu for Super Admins, with General, Content, Synchronization and Settings pages.
- Domain verification through a verification file served from `.well-known/`.
- Pull synchronization when the API key is saved, on request, and every 45 minutes through the `veratag:tick` console command.
- Optional authenticated push synchronization at the fixed receiving address `/veratag/v1/push-api/receive`.
- Language-aware disclosures on published pages, following either the site language or the visitor's preferred language, with a configured fallback.
- Render scripts checked against recorded digests and served from your own site.
- An **Add-on setup** checklist for the scheduler heartbeat and the verification and renderer folders, with a **Recheck setup** action that creates the missing folders.
- Removal of the connection, which deletes the locally stored disclosures, credentials, settings and render scripts.
- Encrypted storage of the API key and the push credential with ExpressionEngine's installation encryption key.

It requires ExpressionEngine 7.5.28 and PHP 8.3.
