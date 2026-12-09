# Cultmetrics Theme

A WordPress block theme (full site editing) built for the block editor as it
is meant to be used: design tokens in `theme.json`, templates and template
parts as HTML, patterns as PHP, no page builder.

This repository is the **distribution** of the theme: a ready-to-install parent
theme plus a child theme boilerplate. The build tooling lives in a private
repository; releases are published here.

Based on [WDS BT](https://github.com/WebDevStudios/wds-bt) by WebDevStudios,
GPL licensed. Thank you.

## Contents

| Folder | What it is |
|---|---|
| `cultmetrics-theme/` | The parent theme, built and installable as is |
| `cultmetrics-child/` | Child theme boilerplate: copy, rename, make it yours |

Requires WordPress 6.4+ and PHP 8.2+.

## Install

1. Download the two zips from the latest
   [release](https://github.com/cultmetrics/cultmetrics-theme/releases) or clone this repository.
2. Upload or copy both folders to `wp-content/themes/`.
3. Activate **Cultmetrics Child** (Appearance, Themes). The parent stays
   installed but inactive.

Do all site-specific work in the child theme. Updating the parent is then a
matter of replacing the `cultmetrics-theme/` folder.

## Why parent + child

- The parent carries the layout system, block styles, patterns, performance
  tweaks and editor configuration. It is the same for every site.
- The child carries what makes a site that site: palette, fonts, templates for
  custom post types, header and footer variants.
- Content and functionality live in plugins, not in the theme. The theme is
  presentation only.

## What the parent gives you

- `theme.json` v3 with a 7-color palette (`bloom`, `nocturne`, `sandstone`,
  `mist`, `obsidian`, `black`, `white`), fluid spacing and type scales, three
  font slots (`body`, `headline`, `mono`) and a dark style variation.
- Templates: index, page, single, archive, search, 404, plus page templates
  Blank, No Title and No Title (No Nav).
- Template parts: header, header without navigation, footer, post meta,
  comments.
- Patterns: headers, footers, post hero, primary category, a set of card
  layouts.
- Per-block stylesheets loaded only when the block is on the page.
- Polylang aware template parts: `parts/footer-en.html` is picked
  automatically for English when it exists.
- Speculative loading controls under Appearance, Theme Settings, and a
  Navigation Menus shortcut under Appearance.
- WooCommerce support declared.

## Child theme in two minutes

See [`cultmetrics-child/README.md`](cultmetrics-child/README.md) for the
folder-by-folder guide, including how to add fonts via `theme.json`.

## Versioning

The parent theme version is in `cultmetrics-theme/style.css`. Changes are
listed in [CHANGELOG.md](CHANGELOG.md).

## License

GPL-3.0. See [LICENSE.md](LICENSE.md).
