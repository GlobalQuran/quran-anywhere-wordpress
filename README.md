<p align="center"><img src="wordpress-org/banner-1544x500.png" alt="Global Quran WordPress plugin: the Quran on your site, the full reader and verse cards, with audio" width="880"></p>

# Global Quran for WordPress

**Put the Quran on your WordPress site in a couple of minutes.** Add the full reader, or a beautiful card for a single verse, with recitation, translations and the Mushaf font in tajweed colours.

<p align="center">
  <a href="https://wordpress.org/plugins/globalquran/"><b>Install from WordPress.org</b></a> ·
  <a href="https://docs.globalquran.com">Get a free API key</a> ·
  <a href="https://globalquran.com">See the reader</a>
</p>

## Screenshots

<table>
<tr>
<td width="50%" align="center"><img src="wordpress-org/screenshot-1.png" alt="A verse card in the Mushaf font with tajweed colours, Day look with the golden frame"><br><sub><b>Verse card</b> · Mushaf font, tajweed colours, Listen button</sub></td>
<td width="50%" align="center"><img src="wordpress-org/screenshot-2.png" alt="The full Quran reader on a page"><br><sub><b>The full reader</b> · read, translate, listen</sub></td>
</tr>
<tr>
<td align="center"><img src="wordpress-org/screenshot-3.png" alt="Verse card settings with a live preview"><br><sub><b>Verse card settings</b> · with a live preview</sub></td>
<td align="center"><img src="wordpress-org/screenshot-4.png" alt="Reader settings"><br><sub><b>Reader settings</b></sub></td>
</tr>
</table>

## What you get

- 📖 **The full reader**: the whole Quran, 100+ translations in 40+ languages, many reciters, Day and Night themes.
- 🃏 **Verse cards**: one ayah, a range, or a short surah, in posts, pages, sidebars and footers. They can match your theme or use the Global Quran look.
- 🔊 **Listen** buttons that play the recitation.
- 🧱 Works as a **block**, a **shortcode** or a **widget**.
- 🆓 Free, with no ads.

## Get started

1. **Install:** in your WordPress admin go to *Plugins › Add New*, search **Global Quran** and click *Install* then *Activate*.
2. **Add your key:** create a free API key at [docs.globalquran.com](https://docs.globalquran.com) (limit it to your domain), then paste it under **Global Quran** in the admin menu.
3. **Add the Quran to a page:** use the *Global Quran Reader* or *Global Quran Verse* block, or a shortcode:

```text
[globalquran]                                  the full reader
[globalquran surah="36" theme="night"]         open at Ya-Sin, night theme
[globalquran_verse ref="2:255"]                one verse card
[globalquran_verse ref="112:1-4"]              a range of verses
```

> Updating from the old plugin? It uses the same folder, so it updates in place. Your `{GlobalQuran}` tags keep working once you add a key.

## Questions

**Do I need an API key?** Yes. It's free and takes a minute. Until you add one, nothing shows on your site; visitors never see an error.

**Will it slow down my site?** No. Verse cards are plain HTML cached for 30 days, and nothing loads on pages that don't use the plugin.

**Something not working?** [Open an issue](../../issues) or write to us through [globalquran.com](https://globalquran.com).

---

## For developers

```text
globalquran/      the plugin itself (this is what gets installed)
wordpress-org/    directory banner, icons and screenshots
design/           the approved design mockups
```

```bash
make lint    # check the PHP and JavaScript
make zip     # build dist/globalquran-<version>.zip, ready to upload to any site
make svn     # lay out trunk/assets/tags for the wordpress.org SVN (see wordpress-org/SUBMISSION.md)
```

- Needs WordPress 6.0+ and PHP 7.4+. Tested on WordPress 7.1.
- The reader is the Global Quran embed in an iframe. Verse cards are real HTML built on the server from the [Global Quran API](https://docs.globalquran.com) and cached in transients (`gq_txt_*`, 30 days).
- The API key travels in the reader iframe's address, so site owners should restrict it to their domain. Verse cards use it only on the server.
- The block attribute for a card's look is `look`, not `style`, because WordPress reserves `style` for blocks.

## Part of Quran Anywhere

The Global Quran reader on every screen: [web](https://github.com/GlobalQuran/quran-anywhere) · [phones, tablets and computers](https://github.com/GlobalQuran/quran-anywhere-app) · [Apple TV](https://github.com/GlobalQuran/quran-anywhere-apple-tv) · [Android TV](https://github.com/GlobalQuran/quran-anywhere-android-tv) · [LG TV](https://github.com/GlobalQuran/quran-anywhere-lg-tv) · [Apple Watch and Wear OS](https://github.com/GlobalQuran/quran-anywhere-watch) · [Apple Vision Pro](https://github.com/GlobalQuran/quran-anywhere-vision-pro) · [Meta Quest](https://github.com/GlobalQuran/quran-anywhere-quest-vr) · **WordPress**

## License

The plugin is licensed under [GPLv2 or later](LICENSE), like WordPress itself. The names "Global Quran" and "Quran Anywhere" and their logos are not covered by the license.

The Quran text, translations, recitations and Mushaf fonts (from [Quran.com](https://quran.com)) come from their own sources and keep their own terms.
