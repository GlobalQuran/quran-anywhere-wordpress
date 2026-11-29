# Getting 2.0.0 onto wordpress.org

## Where it stands (29 Nov 2026)

- Submitted as a new plugin (slug `global-quran`) from the account `ibasit`. The review of 25 Nov asked for: proof that `ibasit` controls globalquran.com
  (or a different name), no iframe inside wp-admin, no printed `<style>` tag, and prefixes of 4+ characters. The three code points are fixed in this repo.
- Ownership: a TXT record `wordpressorg-ibasit-verification` on globalquran.com (`microservices/terraform/settings-dns.tf`, key `wporg-verify`).
  Check it is live with `dig +short TXT globalquran.com` before replying.
- **Done 29 Nov:** TXT record live, new zip (2.0.0) uploaded as `ibasit` and confirmed by email, reply sent in the review thread from i@basit.me.
  The reply asks whether to continue with `global-quran` or reopen the old `globalquran`. Now waiting for the reviewer; do not send status requests.
- For any further round: upload at https://wordpress.org/plugins/developers/add/, then **reply in the same email thread**.
- The review key for the team is in migration `000033_wordpress_review_key` (traefik repo); remove it after approval.
- The old plugin's code is still at https://plugins.svn.wordpress.org/globalquran/ (its readme says version 2.0, so a release on that slug needs a higher number, e.g. 3.0.0).

## Older notes: the closed `globalquran` plugin

**Status (23 Nov 2026):** the old `globalquran` plugin (contributor `ibasit`) was **closed by the plugins team on 28 January 2025, reason: Security Issue**
(its settings page had no nonce, no capability check and unescaped output). Closed plugins cannot be updated until the team reopens them, so 2.0.0 does
not reach existing installs until that happens. Only the owner of the wordpress.org account `ibasit` can do the steps below.

2.0.0 was rewritten around exactly those problems: every admin action checks a capability and a nonce, all input is sanitised and all output escaped,
and the official **Plugin Check** tool reports no errors and no warnings (run it again before each release: install the plugin "Plugin Check", then Tools > Plugin Check).

## Steps

1. Find the closure email from `plugins@wordpress.org` (sent to the account email of `ibasit`, around 28 Jan 2025). Reply to it (keep the subject), say the plugin was rewritten, and attach
   `dist/global-quran-2.0.0.zip` (`make zip`). Draft below. The team reviews the zip and, when it is fine, reopens the plugin and asks for it to go into SVN.
   (If there is no email: write to plugins@wordpress.org from the `ibasit` address, quoting the slug `global-quran`.)
2. When they say to commit it: `make svn`, then
   ```
   svn co https://plugins.svn.wordpress.org/global-quran svn-global-quran
   rsync -a --delete dist/svn/trunk/  svn-global-quran/trunk/
   rsync -a --delete dist/svn/assets/ svn-global-quran/assets/
   rsync -a dist/svn/tags/2.0.0/      svn-global-quran/tags/2.0.0/   # (create the folder first)
   cd svn-global-quran && svn add --force . && svn ci -m "2.0.0: rewrite (API key required, verse cards, block, widget)"
   ```
   The old files (`gq_admin.php`, `screenshot-1.jpg`) disappear with `--delete`.
3. The listing images are ready and `make svn` puts them in `assets/`: icons, `banner-772x250.png`, `banner-1544x500.png` and five screenshots (described under `== Screenshots ==` in readme.txt). The banner is rebuilt from `wordpress-org/src/banner.html` with headless Chrome.

## Draft reply

> Subject: Re: [WordPress.org Plugins] Plugin closed: Global Quran (global-quran)
>
> Hello,
>
> The plugin was closed for a security issue in its old settings page. I have rewritten it from scratch as version 2.0.0 (zip attached).
> Every admin action now checks `manage_options` and a nonce, all input is sanitised and all output is escaped, the only things stored are one settings
> option and cached API answers (transients), and Plugin Check (the official plugin) reports no errors or warnings. The plugin talks to our own API (api.globalquran.com,
> documented in the readme under "External services") and shows our reader in a frame on the public pages that use it. Please review it and reopen the plugin
> so existing installs can update.
>
> Thank you,
> Basit (ibasit)
