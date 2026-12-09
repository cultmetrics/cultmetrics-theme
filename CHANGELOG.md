# Changelog

All notable changes to the distributed theme are listed here.

## 0.1.1 - 2026-12-09

### Fixed
- Parent fonts disappeared when a child theme with its own `theme.json` was
  active. The child merge now keeps presets keyed by origin, so the parent's
  fonts and palette survive and the child only adds or overrides by slug.

### Changed
- Buttons block default gap reduced from spacing preset 30 to 10.
- Tested up to WordPress 7.2.

## 0.1.0 - 2026-12-09

### Added
- First public distribution: built parent theme and child theme boilerplate.
