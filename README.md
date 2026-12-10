<div align="center">
  <a href="https://vera-tag.com">
    <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="250">
  </a>

  <h1>AI content disclosures, seamlessly connected to ExpressionEngine.</h1>

  <p>
    The official <strong>vera[tag] ExpressionEngine add-on</strong> by <strong>Kladero GmbH</strong>.<br>
    Synchronize disclosure data from vera[tag], manage your integration in the Control Panel,
    and deliver language-aware AI content disclosures to website visitors.
  </p>

  <p>
    <a href="https://vera-tag.com"><strong>Explore vera[tag]</strong></a>
    &nbsp;·&nbsp;
    <a href="#getting-started"><strong>Get started</strong></a>
    &nbsp;·&nbsp;
    <a href="#build-from-source"><strong>Build from source</strong></a>
    &nbsp;·&nbsp;
    <a href="#how-it-works"><strong>How it works</strong></a>
  </p>

  <p>
    <img alt="Release 1.0.0" src="https://img.shields.io/badge/release-1.0.0-0066FF?style=flat-square">
    <img alt="ExpressionEngine 7.5.28" src="https://img.shields.io/badge/ExpressionEngine-7.5.28-0066FF?style=flat-square">
    <img alt="PHP 8.3" src="https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="License GPL version 2 or later" src="https://img.shields.io/badge/license-GPLv2%2B-002255?style=flat-square">
    <img alt="Source available" src="https://img.shields.io/badge/source-available-10B981?style=flat-square">
  </p>
</div>

![vera[tag] ExpressionEngine add-on — product overview](docs/images/veratag-expressionengine-banner.png)

> **Disclosure data belongs in one place.** Manage your AI content disclosures in the vera[tag] platform; let the ExpressionEngine add-on take care of synchronization and delivery on your website.

---

## At a glance

| Capability | Description |
| :-- | :-- |
| **Centralized disclosure management** | Connect an ExpressionEngine site to its corresponding vera[tag] channel. |
| **Automatic synchronization** | Periodically fetch current disclosure data from the platform with a console command and a system cron job. |
| **Optional push updates** | Receive authenticated changes from vera[tag] without waiting for the next scheduled pull. |
| **Language-aware delivery** | Use the site's language or visitors' preferred languages, according to the configured mode and available disclosure translations. |
| **Content visibility** | Review synchronized content, disclosure-related issues and render-script status in the Control Panel. |
| **Integrated administration** | Manage connection settings, verification, synchronization and disclosure status from a **vera[tag]** entry in the Control Panel menu. |

### Explore the admin experience

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/expressionengine-general.png" alt="vera[tag] General page showing the channel and connection overview" width="100%"><br>
      <strong>01 — General</strong><br>
      <sub>Connection overview, channel information, and synchronization status.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/expressionengine-content.png" alt="vera[tag] Content page with synchronized content and disclosure information" width="100%"><br>
      <strong>02 — Content</strong><br>
      <sub>Content overview, disclosure status, and render-script information.</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/expressionengine-synchronization.png" alt="vera[tag] Synchronization page showing pull and push activity" width="100%"><br>
      <strong>03 — Synchronization</strong><br>
      <sub>Latest pull and push activity, with status and diagnostics.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/expressionengine-settings.png" alt="vera[tag] Settings page with integration configuration" width="100%"><br>
      <strong>04 — Settings</strong><br>
      <sub>API connection, domain verification, optional push, language preferences, and add-on setup status.</sub>
    </td>
  </tr>
</table>

---

## Getting started

### Requirements

| For an ExpressionEngine installation | Requirement |
| :-- | :-- |
| **ExpressionEngine** | **7.5.28** (the add-on declares exactly this release) |
| **PHP** | **8.3** with the `curl`, `json` and `openssl` extensions |
| **Database** | InnoDB tables |
| **Server** | A working HTTPS site, a Super Admin account, and shell access for one-time setup |
| **vera[tag]** | A vera[tag] account, an ExpressionEngine-enabled channel, and an API key |
| **Channel verification** | Follow the domain-verification instructions in the vera[tag] platform |

> **Note:** Neither Node.js nor Composer is required on an ExpressionEngine server. Node.js is needed only if you want to build the add-on ZIP from this source repository.

### 1. Install the add-on

Download the release ZIP from the [GitHub releases page](https://github.com/kladero-official/veratag-expressionengine-addon/releases) and extract it in the **public document root** of your site, next to `system/` and `themes/`. The ZIP contains exactly two folders and keeps them in the right places:

```text
system/user/addons/veratag/        # the add-on
themes/user/veratag/assets/        # its compiled admin interface and brand assets
```

Then open **Add-Ons** in the Control Panel, find **vera[tag]**, and select **Install**. Alternatively, from the command line:

```sh
php system/ee/eecli.php addons:install --addon veratag
```

**Cloned or downloaded this GitHub source instead?** Create your own release ZIP as described in [build from source](#build-from-source), and install that.

### 2. Prepare the server (one-time)

The add-on cannot change web-server, file-permission or cron configuration itself. Some steps are automatic and some need an administrator with server access:

| Step | Automatic? | What to do |
| :-- | :-- | :-- |
| Database tables | On install | Created when you install the add-on in the Add-on Manager. |
| Encryption key | Automatic | ExpressionEngine's own installation `encryption_key` protects the stored credentials. Keep it, back it up, and do not change it while credentials are saved. |
| Verification folder | Created on demand | `.well-known/` in the document root must be writable by the web account. **Recheck setup** creates it. |
| Renderer folder | Created on demand | `themes/user/veratag/cache/<site-id>/` must be writable by the web account. **Recheck setup** creates it. |
| System cron | **Manual, once** | Run `veratag:tick` every minute under the web account. Without it, the scheduled pull never runs. |
| `Authorization` header for push | **Manual** | Only needed for push. See [step 4](#4-choose-your-synchronization-setup). |
| Static file rules | **Manual** | Serve verification files and renderer scripts as described below. |
| Page caching | **Manual** | Disable ExpressionEngine template caching and full-page caches on templates that carry disclosures. |

Use your real document root, site ID and web account. The example below uses `/srv/ee/public`, site 1, `www-data` and PHP 8.3:

```sh
cd /srv/ee/public
sudo install -d -o www-data -g www-data -m 0755 .well-known themes/user/veratag/cache/1
sudo -u www-data /usr/bin/php8.3 system/ee/eecli.php veratag:tick
sudo -u www-data crontab -e
```

Add the cron job to the web account's crontab:

```cron
* * * * * cd /srv/ee/public && /usr/bin/php8.3 system/ee/eecli.php veratag:tick
```

The tick runs every minute, but it only starts work when 45 minutes have elapsed since the last pull.

**Static files.** Serve the owned verification files under `/.well-known/` as plain text, and the renderer scripts in `themes/user/veratag/cache/` as JavaScript. Send `X-Content-Type-Options: nosniff`, disable directory listing, and do not execute files in either folder as PHP. Leave unrelated files in `.well-known/` untouched.

The push address, `/veratag/v1/push-api/receive`, is answered by the add-on itself, so it needs no rewrite rule beyond the usual rule that sends unknown paths to `index.php`. Do not redirect it.

The **Add-on setup** section in **Settings** lists what is still open and updates when you select **Recheck setup**. It checks the scheduler heartbeat and the two folders from inside the application. Routing, header forwarding, static file rules and page caching can only be checked from outside, so verify those yourself.

### 3. Connect your vera[tag] channel

1. Open **vera[tag]** in the Control Panel menu. It is shown to Super Admins only.
2. Follow the connection instructions in the [vera[tag] platform](https://vera-tag.com) to obtain the API key for your channel.
3. Complete domain verification: under **Settings**, configure the verification token as instructed by the platform. The add-on serves it at `/.well-known/veratag-verify-<token>.txt`.
4. Save the API key under **Settings**. Saving a changed key starts the first pull synchronization.
5. Check **General** or **Synchronization** to confirm that the first pull succeeded.

### 4. Choose your synchronization setup

**Pull synchronization is the standard connection mechanism.** It runs when you save the API key, when you start it manually in the Control Panel, and every 45 minutes through the cron job from step 2.

For more immediate updates, you can **optionally configure push synchronization** under **Settings**. The add-on generates the push credential and registers your receiving address with the platform. The address, `/veratag/v1/push-api/receive`, must use HTTPS and be reachable from the platform. Push does not need the cron job, and the scheduled pull then acts as a regular catch-up.

<details>
<summary><strong>Push returns 401 Unauthorized? The <code>Authorization</code> header must reach PHP</strong></summary>

The platform authenticates each push with `Authorization: Bearer <secret>`. Some CGI/FastCGI setups do not pass that header on to PHP, so the receiver sees no credential and rejects the request.

For nginx with PHP-FPM, in the PHP location:

```nginx
fastcgi_param HTTP_AUTHORIZATION $http_authorization;
```

For Apache with CGI/FastCGI:

```apache
CGIPassAuth On
```

Make sure that reverse proxies, firewalls and CDNs in front of your site pass the header on unchanged, then check that a push succeeds.

</details>

### 5. Configure disclosure language

After the first successful synchronization, **Settings** offers the visitor disclosure language:

- **Site-preferred:** Use the language of the current site.
- **Visitor-preferred:** Follow the languages of the visitor's browser.

In both cases the configured fallback language is used when no suitable translation is available.

### 6. Review the result

Use the **Content** page to review synchronized content and disclosure state, then open a matching published page. The add-on adds the disclosure data registered for the page's address, and the vera[tag] render script draws the disclosures for visitors.

![Example of a vera[tag] disclosure displayed on an ExpressionEngine site](docs/images/expressionengine-frontend.png)

If nothing appears, check on the **Content** page that the page URL matches, including `https` and the host name, and that the render script was fetched successfully.

---

## How it works

The add-on connects your website to the matching vera[tag] channel. Disclosure information is managed in the vera[tag] platform, synchronized into your database, and used to render the relevant disclosures for website visitors.

```mermaid
flowchart TD
    A["vera[tag] platform<br/>Channel & disclosure configuration"]
    B["Scheduled pull<br/>ExpressionEngine → vera[tag]"]
    C["Optional authenticated push<br/>vera[tag] → ExpressionEngine"]
    D["ExpressionEngine add-on<br/>Local disclosure storage"]
    E["Page request<br/>Match content & language"]
    F["Frontend renderer<br/>Visitor-facing disclosures"]

    A --> B
    A --> C
    B --> D
    C --> D
    D --> E
    E --> F

    classDef platform fill:#002255,color:#fff,stroke:#002255;
    classDef process fill:#F0F6FF,color:#002255,stroke:#99C2FF;
    classDef output fill:#0066FF,color:#fff,stroke:#0066FF;
    class A platform;
    class B,C,D,E process;
    class F output;
```

**Behind the scenes:**

1. **Connect** — A Super Admin configures domain verification and saves the channel API key.
2. **Synchronize** — A cron-driven console command fetches disclosure data when it is due; an optional authenticated push endpoint accepts platform-originated changes.
3. **Store** — The add-on keeps disclosure and synchronization records in your database, scoped to the site, and the render scripts in its own cache folder.
4. **Resolve** — When a template is parsed for a published page, the add-on selects the disclosure data for the page address and determines the language according to the configured mode.
5. **Render** — It adds the disclosure data and the render script to the page; the script is served from your own site.

The add-on does not change your channels, fields or templates. **Removing the connection** under **Settings** deletes the locally stored disclosures, credentials, settings and render scripts. Remote disclosure content is not deleted. Remove the cron entry as well when you uninstall the add-on.

For further implementation detail, inspect [`src/php/Synchronization/`](src/php/Synchronization/), [`src/php/Serving/`](src/php/Serving/) and [`src/php/Persistence/`](src/php/Persistence/).

---

## Built for transparency

This repository contains the **readable PHP implementation**, the **React/TypeScript admin UI source**, the **public release builder**, and a **version-locked npm dependency graph**.

| What you can inspect | Where |
| :-- | :-- |
| Add-on registration and installation | [`addon.setup.php`](addon.setup.php) · [`upd.veratag.php`](upd.veratag.php) · [`database/`](database/) |
| Public receiving action and console command | [`Actions/`](Actions/) · [`Commands/`](Commands/) |
| Control Panel routes and admin API | [`ControlPanel/`](ControlPanel/) · [`src/php/Admin/`](src/php/Admin/) |
| Synchronization, scheduling and push services | [`src/php/Synchronization/`](src/php/Synchronization/) |
| Page output and language selection | [`Extensions/`](Extensions/) · [`src/php/Serving/`](src/php/Serving/) |
| Persistence and database schema | [`src/php/Persistence/`](src/php/Persistence/) |
| Communication with vera[tag] and host services | [`src/php/Backend/`](src/php/Backend/) · [`src/php/Host/`](src/php/Host/) |
| React admin UI and styles | [`src/ui/admin/`](src/ui/admin/) |
| Public, standalone ZIP builder | [`scripts/build-zip-release.mjs`](scripts/build-zip-release.mjs) |
| Third-party dependencies and licenses | [`package-lock.json`](package-lock.json) · [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) |

### Security and service boundaries

- The add-on communicates with the vera[tag] backend over **HTTPS**, only with the fixed service addresses built into the release.
- The API key and the push credential are **encrypted at rest** with ExpressionEngine's installation encryption key, which is not stored in this repository or in the add-on's tables.
- Control Panel requests require a signed-in **Super Admin** and a session-bound request token. The push receiver uses a separate bearer credential and an explicit enable switch.
- The add-on can serve a **publicly reachable verification file** so the platform can verify continued site control. It exposes only the configured token.
- Render scripts are downloaded by the add-on, checked against recorded content digests, and served from your own site.
- An active connection requires the external vera[tag] service. It is **not** a standalone disclosure-management platform.

> **Handling credentials:** Never put real API keys, push secrets, verification tokens, or personal information in screenshots, GitHub issues, pull requests, or example configuration files.

Before deploying, also review the applicable vera[tag] service terms and privacy documentation provided by Kladero GmbH.

---

## Build from source

Want to verify the public source or create your own installable ZIP? The repository includes everything needed for the **public release build**.

### Prerequisites

- **Node.js 22.13 or newer within version 22, or Node.js 24 or newer**, with npm
- An internet connection for the initial npm dependency installation

The ZIP build needs no PHP and no Composer, and the installed add-on does not need Node.js.

### Build commands

```bash
# Install the exact dependencies from package-lock.json
npm ci

# Optional: lint the React/TypeScript admin UI
npm run lint:ui

# Compile the admin UI and create the installable ZIP
npm run zip:release
```

**Output**

```text
dist/
└── veratag-expressionengine-addon-<version>.zip
```

<details>
<summary><strong>What's inside the generated ZIP?</strong></summary>

```text
system/user/addons/veratag/
├── addon.setup.php
├── upd.veratag.php, mod.veratag.php, ext.veratag.php, mcp.veratag.php
├── composer.json
├── icon.svg
├── Actions/, Commands/, ControlPanel/, Extensions/
├── database/, language/
├── src/php/
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
themes/user/veratag/assets/
├── admin/                     # Compiled admin UI
└── icons/, logos/, poppins/, flags/
```

</details>

<details>
<summary><strong>How reproducible is the release build?</strong></summary>

- `npm ci` installs dependency versions locked in `package-lock.json`.
- The Node.js ZIP writer sorts entries, normalizes text line endings, and uses fixed ZIP timestamps, so identical packaged inputs yield identical ZIP bytes.
- Vite output can still vary with the Node/npm version, operating system, or toolchain environment. Match the original build environment when comparing release hashes.
- The checked-in compiled admin assets are reference outputs; `npm run zip:release` rebuilds them from the included source.

</details>

### Repository map

```text
.
├── Actions/                     # Public push receiver
├── Commands/                    # veratag:tick console command
├── ControlPanel/                # Control Panel routes and API
├── Extensions/                  # Menu entry, push routing, page output
├── database/                    # Database schema
├── language/                    # Language file
├── assets/                      # Static assets + compiled admin UI
├── src/
│   ├── php/                     # Add-on services and domain model
│   └── ui/admin/                # React + TypeScript + Vite
├── scripts/
│   ├── build-zip-release.mjs    # Standalone public release builder
│   ├── package-add-on.mjs       # Deterministic ZIP writer
│   └── runtime-entries.mjs      # Files shipped in the add-on ZIP
├── docs/                        # Changelog and images
├── addon.setup.php, *.veratag.php, icon.svg
├── composer.json                # Package metadata
├── package.json                 # Build scripts and add-on version
├── package-lock.json            # Locked npm dependency graph
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
```

---

## FAQ

<details>
<summary><strong>Is a vera[tag] account required?</strong></summary>

Yes. The add-on connects an ExpressionEngine site to a channel on the external vera[tag] platform. You need the relevant channel and API key to synchronize disclosures.

</details>

<details>
<summary><strong>Do I need to enable push synchronization?</strong></summary>

No. Pull synchronization runs independently. Push synchronization is an optional mechanism for receiving platform changes more directly.

</details>

<details>
<summary><strong>Do disclosures update automatically?</strong></summary>

Yes, once the one-time setup is done. The cron job runs `veratag:tick` every minute and pulls the disclosures every 45 minutes. Without that cron job, no scheduled pull happens. Push updates arrive without the cron job, once push is enabled and configured.

</details>

<details>
<summary><strong>Why is the language setting unavailable?</strong></summary>

It becomes available after the first successful channel synchronization.

</details>

<details>
<summary><strong>Why are some disclosures not shown?</strong></summary>

A disclosure appears only when it is mapped to the current page address, has a usable configuration and render script, and its texts are complete in the fallback language. Pages served from a full-page cache never reach the add-on. The **Content** page shows the state of each item.

</details>

<details>
<summary><strong>Does my ExpressionEngine server need npm, Node.js or Composer?</strong></summary>

No. Node.js and npm are used only to build the release ZIP from source. The ZIP is installed by extracting it.

</details>

<details>
<summary><strong>What happens if my add-on version is no longer supported?</strong></summary>

The admin UI includes a compatibility check against the vera[tag] backend. When the backend reports an unsupported version, the add-on shows an update-required screen instead of the normal pages.

</details>

---

## Contributing and reporting issues

Source transparency is an important part of vera[tag]. You can inspect the implementation, reproduce the release build, and use this repository to discuss code-level issues or potential improvements. Please [open an issue](https://github.com/kladero-official/veratag-expressionengine-addon/issues) for bug reports. See [`docs/CHANGELOG.md`](docs/CHANGELOG.md) for release notes.

For a useful report, include your ExpressionEngine, PHP and add-on versions, the affected Control Panel page or feature, and steps to reproduce the problem. **Redact all credentials and personal data.**

**Security issues:** Please report suspected vulnerabilities privately to Kladero GmbH through the [official company website](https://kladero.com), rather than publicly disclosing exploit details in an issue.

## Licensing and trademarks

The ExpressionEngine add-on is published under the **GNU General Public License, version 2 or later**. See [`LICENSE`](LICENSE) for the complete license text. ExpressionEngine itself is a separate product with its own license.

Additional details:

- [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) lists relevant third-party components and their licenses.
- [`TRADEMARKS.md`](TRADEMARKS.md) explains the trademark and branding status of **vera[tag]** and **Kladero**.
- The add-on is an integration with the separately operated vera[tag] service. Publishing the add-on source does not mean that the service itself is part of this repository.

---

<div align="center">
  <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="155">
  <p><strong>Content transparency, connected.</strong></p>
  <p>
    Developed and maintained by <a href="https://kladero.com"><strong>Kladero GmbH</strong></a>.<br>
    <a href="https://vera-tag.com">vera-tag.com</a>
  </p>
</div>
