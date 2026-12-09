# Cultmetrics Child (boilerplate)

A minimal child theme for the Cultmetrics block theme. Copy it, rename it, and
put everything site-specific here. The parent theme stays untouched and can be
updated independently.

## Quick start

1. Copy this folder next to `cultmetrics-theme/` in `wp-content/themes/` and
   rename it (for example `acme-child`).
2. In `style.css` change `Theme Name` and `Text Domain`. Keep
   `Template: cultmetrics-theme` as is.
3. Replace `screenshot.png` (1200x900).
4. Activate the child theme in Appearance, Themes. Both themes must be installed.

## What goes where

| Need | Put it in |
|---|---|
| Colors, spacing, font sizes, block defaults | `theme.json` (the parent's tokens are the starting point; slugs `bloom`, `nocturne`, `sandstone`, `mist`, `obsidian`, `black`, `white`) |
| Own fonts | `assets/fonts/` + a `fontFace` entry in `theme.json` (see below) |
| Page or post type templates | `templates/` (for example `single-case_study.html`) |
| Header or footer variants | `parts/` (for example `header.html` overrides the parent's part) |
| Reusable layouts | `patterns/*.php` with a `Categories: cultmetrics-child` header |
| Small CSS fixes | `style.css` (enqueued after the parent stylesheet) |
| PHP glue | `functions.php` (keep it short; features belong in plugins) |

## Fonts example

```json
"settings": {
	"typography": {
		"fontFamilies": [
			{
				"fontFamily": "Inter, sans-serif",
				"name": "Inter",
				"slug": "body",
				"fontFace": [
					{ "fontFamily": "Inter", "fontStyle": "normal", "fontWeight": "400 700", "src": [ "file:./assets/fonts/inter.woff2" ] }
				]
			}
		]
	}
}
```

Reusing the parent's slugs (`body`, `headline`, `mono`) swaps the font
everywhere the parent references it.

Palette and font lists in the child are additive: the parent's entries stay
available, a child entry with the same slug overrides the parent's, and new
slugs are added. Plain WordPress would replace the whole list.

## Multilingual template parts

With Polylang active, the parent swaps a template part for a language-specific
one when it exists: `parts/footer.html` is used for the default language and
`parts/footer-en.html` for English, with no extra configuration.

## Dark style

The parent ships a `styles/dark.json` style variation. Add your own variations
to `styles/` in the child.
