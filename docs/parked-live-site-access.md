# Parked: Claude working directly on live WordPress sites

**Status:** discussion parked on 2026-09-28, nothing set up yet. **Superseded by the setup plan in
`docs/hub-plan.md` in the `waws-hub` repo (2026-09-29)**; this note stays as the background. The owner may want to explore
more before deciding. Come back here when that conversation picks up again.

## What was established

**Claude Code cloud sessions (claude.ai/code) can reach public websites over HTTPS.** Checked on
2026-09-28: wearewebservices.com and example.com both loaded from the session. Two ways to work on
a site from there:

- **WordPress REST API with an Application Password.** Created in the site's wp-admin under
  **Users → Profile → Application Passwords**. Covers:
  - posts, pages and listings
  - settings
  - installing, updating, activating and deactivating plugins and themes
  - checking which plugin and theme versions a site runs
- **wp-admin in a headless browser (Playwright).** Covers screens the API doesn't reach, such as
  this plugin's own settings pages and Divi's builder.

**Permissions come from the WordPress user the Application Password belongs to.** An Administrator
can change everything; an Editor can change content only. A dedicated user per site keeps access
separate, and revoking that password cuts Claude off at once.

**Working rule agreed for live sites:** Claude describes exactly what it will change, waits for
the owner's go-ahead, then checks the result and reports back.

**Credentials never go in the chat.** They go in the cloud environment's settings (environment
menu in the session title bar → **Edit**). A new session picks them up.
- Use the **API credentials** section if it's offered (Pro and Max plans). The proxy then adds the
  login to requests for that site, and the password never enters the session.
- Otherwise use environment variables, for example `WP_SITE_URL`, `WP_USER` and
  `WP_APP_PASSWORD`, with one set per site (for example with the city in the name).

The environment's network access must let the site's domain through: **Full**, or **Custom** with
the domain listed. It currently reaches outside sites, so it's already open enough.

## What doesn't work from a cloud session

**SSH, SFTP and WP-CLI.** All outbound traffic from Anthropic-hosted cloud sessions goes through a
web (HTTP/HTTPS) proxy, whatever the network access level, so port 22 is blocked. Checked on
2026-09-28.

## The working split (agreed 2026-09-29)

- **Cloud sessions** (claude.ai/code, like the plugin and theme development sessions): the default
  for everything, from any device with nothing to keep running at home. That includes live sites,
  through the REST API and wp-admin in a headless browser.
- **A Local session in the Claude desktop app**, only for a job that needs SSH, SFTP or WP-CLI on
  a live server. It runs on the owner's own computer, so it uses that computer's network and SSH
  keys, with Claude Code's normal permission prompts.

Considered and not needed:
- **Remote Control** only lets a Local session be steered from another device (a phone, say). It
  adds nothing for SSH that a Local session doesn't already have.
- **A self-hosted environment** runs cloud sessions on a server the owner operates. It's for
  companies, in public beta, and offered only on Team and Enterprise plans.

## Open questions and first tasks

- **First candidate:** the Divi client's site.
  - Confirm it was offered and installed plugin 0.52.0.
  - Try the Phase 57 Listing Field module in a real Divi. See the "Known gaps" entry in README.md.
- Which sites should Claude have access to, and with which role on each?
- Anything else the owner wants to explore: routine maintenance, content updates, update checks
  across every city site, and so on.

Docs: https://code.claude.com/docs/en/claude-code-on-the-web and
https://code.claude.com/docs/en/cloud-environments
