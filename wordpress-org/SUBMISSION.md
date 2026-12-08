# Releasing on wordpress.org

## Where it stands (7 Dec 2026)

- **Re-listed.** https://wordpress.org/plugins/globalquran/ serves 3.0.0. The team wrote that it may follow up if the reporter of the CSRF has more.
- Decided: **reopen the old plugin, slug `globalquran`**, with the rewrite as version **3.0.0** (the old readme said stable tag 2.0). Reasons:
  existing installs can update, and the review of the new submission (`global-quran`) answered on 30 Nov that a new submission cannot use `globalquran`.
- The old plugin was closed on 28 Jan 2025 for a CSRF vulnerability: `gq_admin.php` saved whatever was posted with no nonce and no capability check
  (its menu was open to any user level 1 and up) and printed the saved values unescaped.
- The closure notice asks for: fix it, review security and coding standards, run **Plugin Check**, raise the version, update "Tested up to",
  **commit to SVN**, then **reply to the closure email** to ask for a re-review.
- **Committed to SVN 6 Dec: revision 3846948** (trunk, assets, tags/3.0.0).
- Replies sent 6 Dec (00:20 in the "Review in Progress" thread, 00:21 on the closure notice thread).
- The SVN password comes from the `ibasit` profile (Account & Security, SVN credentials) and only the owner types it.
- Checked 6 Dec on WordPress 7.1.5, PHP 7.4: Plugin Check on 3.0.0, all categories, reports no errors, but its five runtime performance checks
  answer HTTP 400 on the SQLite test site and so do not run (by hand: nothing loads on pages without a card or reader; styles 214 KB of the 300 KB limit,
  script 1.4 KB, deferred). Updating the old 2.0 plugin to the 3.0.0 zip through the WordPress upgrader keeps it active; `{GlobalQuran}` pages show
  the reader once a key is saved.
- `svn` runs through Docker (local image `gq-svn`: alpine + subversion + rsync; Homebrew refused until the Command Line Tools are updated).
  The working copy is `dist/svn-globalquran`. For a later change: stage it there (see below), then the owner commits with:
  `docker run --rm -it -v "$PWD/dist/svn-globalquran:/wc" -w /wc gq-svn svn commit -m "<version>: <what changed>" --username ibasit --no-auth-cache`
- 8 Dec: the temporary review API key is removed (private database repository).
- Still open: the `global-quran` submission shows "waiting on action from our plugins team" on the Add your plugin page and blocks a new
  submission until they close it (the 6 Dec reply asked). The ownership TXT record can be removed if wanted.

## Commit to SVN

```
make zip && make svn
svn co https://plugins.svn.wordpress.org/globalquran svn-globalquran
rsync -a --delete --exclude .svn dist/svn/trunk/  svn-globalquran/trunk/
mkdir -p svn-globalquran/assets svn-globalquran/tags/3.0.0
rsync -a dist/svn/assets/      svn-globalquran/assets/
rsync -a dist/svn/tags/3.0.0/  svn-globalquran/tags/3.0.0/
cd svn-globalquran
svn add --force .
svn status | awk '/^!/ {print $2}' | xargs -n1 svn rm      # the old gq_admin.php and screenshot-1.jpg
svn status                                                 # read it before committing
svn ci -m "3.0.0: security fix (CSRF) and rewrite" --username ibasit
```

The listing images are ready and `make svn` puts them in `assets/`: icons, `banner-772x250.png`, `banner-1544x500.png` and five screenshots
(described under `== Screenshots ==` in readme.txt). The banner is rebuilt from `wordpress-org/src/banner.html` with headless Chrome.

## History

- 29 Nov 2026: 2.0.0 submitted as a new plugin (slug `global-quran`) from `ibasit`; ownership TXT record `wordpressorg-ibasit-verification` live
  on globalquran.com; the 25 Nov review points (no iframe in wp-admin, no printed `<style>`, longer prefixes) are fixed in this repo.
