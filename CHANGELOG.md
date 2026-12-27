# Changelog

## [Unreleased]

## [0.1.4] - 2026-12-27

On multilingual sites, the link to all articles now leads to the right page even if its menu item belongs to another language. Until now, visitors could end up on an error page.

### Fixed

- On multilingual sites, the link to all articles works if its menu item belongs to another language, instead of ending in an error 404.

## [0.1.3] - 2026-12-27

Phone photos now appear upright, very large images no longer break the page, and teasers are free of stray code. The link to all articles also works with external URLs and menu aliases.

### Changed

- The help text for the image size now says that the cards layout displays small images enlarged.
- The license text is installed along with the module.

### Fixed

- Images too large for the server's memory limit are linked as they are instead of breaking the whole page with an error 500.
- Photos taken in portrait mode are upright in thumbnails, and small ones get the right width and height. Existing thumbnails are created anew.
- An aborted write no longer leaves a broken thumbnail behind, and empty thumbnail files are replaced.
- Transparent images no longer get a black background on servers without WebP support.
- The first image in the article text is now found reliably, whatever the notation of the tag, and images in comments are skipped.
- Images from the protected part of an article are no longer shown to visitors who may not read it.
- Images of the own site get a thumbnail even if their address uses the other protocol (http or https).
- If an image file is missing, the next image of the article is used, or none, instead of a broken one.
- The link to all articles works with external URLs and menu aliases, and is left out if the menu item leads nowhere (deleted, unpublished, separator, heading).
- "Read more" links are announced with the text that is visible, so voice control finds them.
- A module class without a leading space no longer breaks the layout.
- Long words and cards no longer stick out of narrow columns.
- A module whose selected categories were all deleted now stays empty instead of showing the articles of every category.
- Teasers no longer vanish when the cut falls behind certain characters such as emojis, and no period is left before the ellipsis.
- Teasers no longer contain script and style code or the ids and paths inside media shortcodes such as `{youtube}…{/youtube}`.
- Words from table cells, quotes and other block elements no longer run together in teasers.

## [0.1.2] - 2026-11-07

- Add GitHub Actions CI checks and automated GitHub releases.

## [0.1.1] - 2026-10-14

- Subcategory query uses `createQuery()` instead of the deprecated `getQuery(true)` (found while testing on Joomla 6.2.0, see `.doc/REPORT-joomla-6.2.0.md`).

## [0.1.0] - 2026-10-10

- Initial skeleton: article query, lead-image thumbnails, teaser text, `default` (list) and `cards` layouts.
- Release build to `.releases/` (`build-package.php`, Phing wrapper, `VERSION` + `set-version.php`).
- Logo and mark (`.design/`, shipped in `media/images/`), extension icon in the manifest.
- Local Docker test stack with fixtures (`.docker/`), documentation in `.doc/`.
