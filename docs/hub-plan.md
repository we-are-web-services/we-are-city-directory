# The WAWS Hub — Setup Plan

**Status:** plan drafted 2026-09-29, nothing set up yet. Replaces the options explored in
[`parked-live-site-access.md`](parked-live-site-access.md), which stays as the background notes.

## What the hub is

One place to run We Are Web Services with Claude: **cloud sessions in the WAWS environment**, opened
from any device (laptop, desktop, phone), where Claude and the owner work together on:

- **The City Directory product** (plugin and theme code) and, later, the **network of city sites**
  running it.
- **Client WordPress sites** the owner hosts, designs and manages.
- **In the Loop**, the client portal.
- **WHMCS** (clients, billing) and the **Liquid Web / WHM server**.
- **Files** in Google Drive, for websites and other projects.

**Where things live:**

| What | Where | Kept? |
|---|---|---|
| Code, notes, plans, the site list, the change log | Private GitHub repos | Permanently, with full history |
| Passwords, Application Passwords, API keys | WAWS environment settings | Permanently; **never** in a repo or the chat |
| Files: logos, photos, client documents | Google Drive | Permanently |
| A session's working computer | Created fresh for each session | Thrown away when the session ends |

**Two exceptions that use the owner's own computer:**
- **SSH, SFTP or WP-CLI on a server:** a **Local session** in the Claude desktop app. Cloud sessions
  can't reach port 22.
- **A dashboard behind a CAPTCHA or two-factor login, or anything better done in the owner's own
  logged-in browser:** **Claude in Chrome**.

**Ground rules** (these go in the operations repo's CLAUDE.md, so every session follows them):
1. On anything live (a website, WHMCS, the server), Claude says exactly what it will change and
   waits for the owner's go-ahead.
2. Every change is checked afterwards and recorded in the change log.
3. Every credential gets the least access that does the job, and can be revoked on its own.
4. Credentials are referred to by name in repos. Their values are never written down there.

---

## Step by step

Each step lists **what you do** and **what Claude does**. Steps 1–4 are the foundation; after
that, the order is flexible.

### Step 1 — Secure the passwords spreadsheet

**Why:** Google Drive is connected to Claude, and the Drive file list shows a spreadsheet called
"Business Logins and Passwords". Anything with Drive access could read it.

**You:**
1. Choose a password manager (1Password and Bitwarden both handle business use well).
2. Move the logins from the spreadsheet into it.
3. Delete the spreadsheet from Drive, and empty it from Drive's trash.

**Claude:** nothing. Claude hasn't opened that file and won't.

### Step 2 — Create the operations repo

**Why:** it's the hub's memory for everything live: the map of what's where, the rules, the change
log and reusable scripts. It holds notes, not website copies.

**You:**
1. On GitHub, signed in as `we-are-web-services`, create a **private** repo named `operations`.
   Tick "Add a README" so it isn't empty.
2. Give the Claude GitHub App access to it: github.com → Settings → Applications → **Installed GitHub
   Apps** → Claude → Configure → add `operations` under Repository access.
3. Start a WAWS session on the `operations` repo and tell Claude "set up the operations repo from
   the hub plan".

**Claude:** creates the starting files:
- `CLAUDE.md`: the ground rules above, and how sessions should work.
- `MAP.md`: every site, server, repo and service, and the names of the credentials each one uses.
- `CHANGELOG.md`: newest first, one entry per job (date, where, what, why, how it was checked).
- `sites/`: one short file per website (who the client is, what's on it, anything to be careful of).
- `runbooks/`: step-by-step notes for recurring jobs.
- `scripts/`: small tools, such as checking versions across every city site.

It also moves this plan and the parked note into `operations`, leaving a pointer here.

### Step 3 — Check the WAWS environment settings

**You:** open the environment menu in the session title bar → **Edit** on WAWS, and check:
1. **Network access** is **Full**, or **Custom** with your sites' domains listed. Sessions already
   reach outside websites, so it's probably fine already.
2. Whether there's an **API credentials** section. It's there on Pro and Max plans. Tell Claude
   whether you see it, because it decides where some keys go (Steps 4 and 6).

**Claude:** adds a startup script to the repos so every new session is ready at once:
- A WordPress test site with the plugin and theme active, in `we-are-city-directory`.
- The browser set up to load outside websites, which needs one trust setting in this environment.

### Step 4 — Connect the first WordPress site: the Divi client's site

**Why:** start with one site, prove it works, then repeat. This one also closes the last Phase 57
gap: trying the Listing Field module in a real Divi.

**You:**
1. In that site's wp-admin, create a **dedicated user** for Claude, for example `claude-wws`, with
   the **Administrator** role (needed for plugins; use **Editor** on sites where only content work
   is wanted).
2. Log in as that user → **Users → Profile → Application Passwords** → name it "Claude" → **Add
   New** → copy the password shown.
3. In WAWS settings, add environment variables, using the site's short name:
   - `WP_DIVICLIENT_URL` = the site's address
   - `WP_DIVICLIENT_USER` = `claude-wws`
   - `WP_DIVICLIENT_APP_PASSWORD` = the password you copied

   If WAWS has an API credentials section, the Application Password can go there instead, tied to
   the site's domain, so it never enters a session.
4. Install an **activity log plugin** (Simple History or WP Activity Log). It records every
   dashboard change by anyone, Claude included: a second record besides Claude's change log.
5. Start a **new** session (settings only reach new sessions) and ask Claude to check the
   connection.

**Claude:**
1. Reads something harmless first (site name, WordPress, plugin and theme versions) to prove the
   connection, and reports back.
2. Confirms the site has plugin 0.52.0.
3. Adds the site to `MAP.md` and `sites/`, and logs the connection in `CHANGELOG.md`.
4. With your go-ahead, tries the Divi Listing Field module on a listing page template and records
   the result in the directory README's Known gaps.

**For wp-admin screens the API can't reach:** a cloud session needs the user's real password
(Application Passwords don't work on the login screen) and can be stopped by two-factor or CAPTCHA
protection. On sites like that, use Claude in Chrome (Step 9) instead.

### Step 5 — Connect Google Drive properly (service account)

**Why:** the Drive connection that's already there can read files and create new ones, but can't
edit existing files. Google's own APIs can edit Docs, Sheets and Slides in place and replace a
file while keeping its link. A service account can see only the folders you share with it.

**You:**
1. Tidy Drive into clear folders, for example:
   - `Client Work / <client name> / …`
   - `City Directory / <city> / logo, photos, content`
2. In Google Cloud Console (console.cloud.google.com), signed in with the business Google account:
   1. Create a project named "WAWS Claude".
   2. Under **APIs & Services → Library**, enable **Google Drive API**, **Google Docs API**,
      **Google Sheets API** (and **Google Slides API** if wanted).
   3. Under **IAM & Admin → Service Accounts**, create one named `claude-wws`. It needs no roles.
   4. Open it → **Keys → Add key → Create new key → JSON**. A small file downloads.
3. In Drive, share each folder Claude should work in with the service account's email address
   (shown on its page, ending in `iam.gserviceaccount.com`), as an **Editor**.
4. In WAWS settings, add `GOOGLE_SERVICE_ACCOUNT_JSON` = the entire contents of that JSON file.
   Then delete the downloaded file from your computer, or keep it in the password manager.

**Claude:** tests reading and editing in a shared folder, adds the folder layout to `MAP.md`, and
writes a runbook for Drive jobs.

### Step 6 — Connect WHMCS

**You:**
1. In WHMCS: **Configuration → System Settings → API Roles** → create a role named
   `Claude read-only` that allows only reading (clients, invoices, products, tickets). Write access
   can be added later, one action at a time, when a job needs it.
2. **API Credentials** → generate a credential for an admin user, with that role. Note the
   **identifier** and **secret**.
3. **IP restriction:** WHMCS may only accept API calls from listed IP addresses. Cloud sessions
   don't use one fixed address, so either add an **API access key** to WHMCS's `configuration.php`
   (`$api_access_key = '...';`), which lets calls through without a listed IP, or ask Claude to help
   check which applies.
4. In WAWS settings, add `WHMCS_URL`, `WHMCS_API_IDENTIFIER`, `WHMCS_API_SECRET`, and
   `WHMCS_API_ACCESS_KEY` if you used one. These go in environment variables, not the API
   credentials section, because WHMCS sends them inside each request rather than as a login header.

**Claude:** tests a read-only call (for example, counting active clients), documents what the role
allows in `MAP.md`, and writes runbooks such as "overdue invoices" or "a client's services".

### Step 7 — Connect the WHM server (Liquid Web)

**You:**
1. In WHM: **Development → Manage API Tokens** → generate a token named `claude-wws`, ticking
   **only** the privileges needed (start with account listing and server status; add more
   later).
2. Check whether the server's firewall allows HTTPS connections to port **2087** from outside. If
   it only allows your own IP addresses, the WHM API won't be reachable from cloud sessions, and
   WHM jobs go through a Local session instead (Step 9).
3. In WAWS settings, add `WHM_HOST` (the server's address) and `WHM_API_TOKEN`. If WAWS has API
   credentials, the token can go there instead, tied to the server's address, sent as the header
   `Authorization: whm <WHM username>:<token>`.

**Claude:** tests one read-only call (for example, listing accounts), and reports whether port 2087
got through this environment's proxy. That hasn't been tested yet. If the proxy blocks that port,
WHM work moves to Local sessions, and Claude records that in `MAP.md`.

### Step 8 — In the Loop

**You:** tell Claude what In the Loop is:
- **Custom code** (yours or a developer's), and where it lives now.
- **Built on WHMCS** (a theme or add-on).
- **Something else.**

**Claude:** if it's code, sets it up as its own private repo with a CLAUDE.md, like the City
Directory. If it's part of WHMCS, it's covered by Step 6.

### Step 9 — Set up your computer for the two exceptions

**You**, on your main computer:
1. Install the **Claude desktop app** if it isn't installed. In its Code tab, **Local** sessions run
   on your computer.
2. Make sure your SSH access to the server works from that computer as usual.
3. Install the **Claude in Chrome** extension from the Chrome Web Store (Chrome or Edge), and sign
   in with the same Claude account.
4. In the extension's settings, allow it only on the sites you want Claude to act on.

**Claude:** writes a runbook for each:
- **Local session jobs** (SSH, SFTP, WP-CLI): open a Local session on a local copy of the
  `operations` repo, so its change log gets updated the same way.
- **Claude in Chrome jobs:** when to use it, and how to record what was done in the change log.

### Step 10 — Add sites as you go

For each **client site** or **city site**:
1. **You:** a dedicated user, an Application Password, and the environment variables in WAWS
   (Step 4), plus the activity log plugin.
2. **Claude:** adds it to `MAP.md` and `sites/`, tests the connection read-only, and logs it.

**Later decisions for the city network**, when there are several city sites:
- **MainWP** or similar, on your own server, to update and monitor every site from one dashboard.
  Claude can then work through that instead of one site at a time.
- A standard **launch checklist** for a new city, kept in `runbooks/`.

### Step 11 — Claude Code Projects, when available

It isn't on your account yet (only claude.ai chat Projects show). Join the waitlist at
claude.com/form/projects. When it arrives, set up something like:
- a **City Directory** project (the product repos and the city sites)
- a **Hosting & Clients** project (`operations`, In the Loop, WHMCS, WHM, client sites)

Their instructions can point at the repos' CLAUDE.md files, so nothing needs rewriting.

---

## Open decisions for the owner

- [ ] Which password manager.
- [ ] Which sites to connect first after the Divi client, and with which role on each.
- [ ] What In the Loop is (Step 8).
- [ ] Whether WAWS shows an API credentials section (Step 3).
- [ ] Whether the WHM firewall allows port 2087 from outside (Step 7).
- [ ] Later: MainWP or similar for the city network.

## Progress

| Step | Status |
|---|---|
| 1. Secure the passwords spreadsheet | Not started |
| 2. Operations repo | Not started |
| 3. WAWS settings and startup script | Not started |
| 4. First WordPress site | Not started |
| 5. Google Drive service account | Not started |
| 6. WHMCS | Not started |
| 7. WHM | Not started |
| 8. In the Loop | Not started |
| 9. Your computer (Local sessions, Claude in Chrome) | Not started |
| 10. Add sites as you go | Ongoing |
| 11. Claude Code Projects | Waiting for access |
