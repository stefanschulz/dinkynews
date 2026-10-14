# Changelog

## [Unreleased]

## [0.1.1] - 2026-10-14

- Subcategory query uses `createQuery()` instead of the deprecated `getQuery(true)` (found while testing on Joomla 6.2.0, see `.doc/REPORT-joomla-6.2.0.md`).

## [0.1.0] - unreleased

- Initial skeleton: article query, lead-image thumbnails, teaser text, `default` (list) and `cards` layouts.
- Release build to `.releases/` (`build-package.php`, Phing wrapper, `VERSION` + `set-version.php`).
- Logo and mark (`.design/`, shipped in `media/images/`), extension icon in the manifest.
- Local Docker test stack with fixtures (`.docker/`), documentation in `.doc/`.
