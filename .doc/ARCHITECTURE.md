# DinkyNews – Technical Architecture

Primary technical reference for developers and AI agents working on this codebase.

**Version**: 0.1.4
**Last Updated**: December 2026

---

## What this is

A Joomla **site module** (`mod_dinkynews`) that lists the newest `com_content`
articles of one or more categories as a list or as cards: lead image, title,
optional teaser, optional read-more link, and a link to the full listing.

It replaces *Latest News Enhanced* on the empulsiv site, where two module instances
used roughly 20 of that module's 223 parameters and the template spent about 85 CSS
lines undoing its generated styles. The background is in [WORKPLAN.md](WORKPLAN.md).

The module has no database tables, no JavaScript, no AJAX, no library and no system
plugin. Its only write is the thumbnail cache under `media/cache/mod_dinkynews/`.

---

## File Structure

```
mod_dinkynews.xml                 manifest + all parameters
services/provider.php             DI: dispatcher factory + helper factory
src/Dispatcher/Dispatcher.php     layout data: items + resolved link/heading values
src/Helper/DinkyNewsHelper.php    article query, subcategory expansion, item shaping
src/Helper/ThumbnailHelper.php    lead-image lookup + scaled thumbnail
src/Helper/TextHelper.php         HTML -> plain teaser (no Joomla classes)
tmpl/default.php                  "list" layout  (sets $variant, includes _items)
tmpl/cards.php                    "cards" layout (sets $variant, includes _items)
tmpl/_items.php                   shared markup of both layouts
media/css/dinkynews.css           structural base styles, optional
media/images/logo.svg, mark.svg   brand assets, copied from .design/ (masters)
language/{en-GB,de-DE}/           mod_dinkynews.ini + .sys.ini

VERSION  set-version.php          single source of truth for the version
build-package.php  build.xml      release build -> .releases/
tests/Unit/                       PHPUnit tests for TextHelper (not in the package)
.docker/                          local test stack, see .docker/README.md
.doc/                             this file + WORKPLAN.md
```

Namespace: `TheLoom\Module\DinkyNews` (`<namespace path="src">`), classes under
`…\Site\Dispatcher` and `…\Site\Helper`.

---

## Request flow

1. `Dispatcher::getLayoutData()` asks the helper factory for `DinkyNewsHelper` and
   calls `getArticles()`.
2. `DinkyNewsHelper` boots `com_content`, creates the site `ArticlesModel` with
   `ignore_request`, and sets: published, access (honouring `show_noauth`), language
   filter, category ids, `a.publish_up DESC`, limit.
3. Each row is reduced to a small `stdClass`: `id`, `title`, `link`, `featured`,
   `image` (`src`, `alt`, `width`, `height` or `null`), `intro`.
4. The dispatcher adds `moreUrl`, `moreText`, `readmoreText`, `headingTag`.
5. The chosen layout sets `$variant` and includes `_items.php`.

---

## Decisions

**Core model instead of own SQL.** Publishing window, access levels, language and
category state all come from `ArticlesModel`, so the module follows core behaviour
across Joomla versions.

**Subcategories are expanded by the module.** `ArticlesModel` resolves
`filter.subcategories` only when `filter.category_id` is a single numeric id. With a
list of ids the flag is silently ignored. `withSubcategories()` therefore expands
the configured categories through the nested set (`lft BETWEEN p.lft AND p.rgt`) and
passes the full id list. If nothing is left of a selection because its categories were
deleted, the module shows nothing: `ArticlesModel` would treat the empty list as "all".
Only a selection that is empty from the start means all categories.

**Article slug is built by the module.** `ArticlesModel` rows carry no `slug`; the
route is built from `id:alias`.

**Image source order:** intro image → full article image → first `<img>` in intro
text + full text (`candidates()`). The text is read with `DOMDocument`. `src` wins;
`data-src` counts only if `src` is empty or a `data:` placeholder. A local file that does not exist is
skipped in favour of the next source; remote images count as usable. Without `access-view` (possible
with `show_noauth`), only the intro image and the intro text are searched; the link still
leads to the article. On empulsiv no article uses the image fields; the first inline
image is the normal case there.

**Thumbnails.**
- Scaled into a `image_width` × `image_height` box with `Image::SCALE_INSIDE`, never
  cropped. Images already inside the box are linked in the original, because
  `Image::resize()` would scale them up.
- File name = `md5(version | source path | source mtime | box)`. `THUMBNAIL_VERSION` goes up
  when the thumbnails themselves change. A replaced source image or a
  changed box size yields a new file without any invalidation logic, and instances
  with the same box share files. Stale files are not removed yet.
- Written to a temporary file in the same folder and renamed when complete. A failed write
  leaves no target file, and an empty one is made anew.
- The EXIF orientation of JPEGs is applied (rotation and mirroring), because GD ignores it and
  drops it on saving. Originals linked directly get the width and height browsers show.
- Before loading, the memory GD needs is estimated from the pixel count (`hasMemoryFor()`).
  If `memory_limit` does not allow it, the original is linked. Running out of memory cannot
  be caught in PHP.
- WebP when GD supports it, otherwise JPEG for JPEG sources and PNG for all others, which may
  be transparent.
- Stored in `media/cache/mod_dinkynews/`, outside the extension's own media folder,
  so an update or reinstall never wipes it.
- Only files that resolve inside `JPATH_ROOT` are read. Remote URLs are linked
  unchanged and never fetched; they get no `width`/`height`. An absolute URL is local if host,
  port and base path match; the scheme does not matter.

**Teaser is plain text.** Tags are stripped, entities decoded, whitespace collapsed,
`<script>`/`<style>` blocks and `{shortcode …}` plugin tags removed (content plugins are
not run for a teaser). Known media pairs (`TextHelper::MEDIA_SHORTCODES`, e.g.
`{youtube}id{/youtube}`) go with their content; other pairs keep their text. The result is cut
at the last space within the limit, freed from trailing punctuation and suffixed with
`…`. The layout escapes it, substituting broken characters instead of dropping the text.

**Two layouts, one markup.** `default` and `cards` differ only in the modifier class
(`dinkynews--list` / `dinkynews--cards`). `_items.php` starts with an underscore, so
Joomla's layout chooser hides it, and it is still overridable as
`html/mod_dinkynews/_items.php`.

**The image link is decorative.** It carries `tabindex="-1"`, `aria-hidden="true"`
and an empty `alt`, because the title link directly after it has the same target.
Screen readers and keyboard users get one link per article.

**The read-more link is named after its visible text** plus the article title
(`aria-label="<readmore_text>: <title>"`), as WCAG 2.5.3 asks for.

**CSS is optional and low-specificity.** Single-class selectors, no colours, no
fonts, no `!important`. A template can restyle it with plain selectors or switch it
off per instance (`load_css`).

**"More" link is a menu item.** Stored as an Itemid and routed, so it survives alias
changes; the text is a separate parameter. `Dispatcher::menuItemUrl()` loads the item: URL
items use their own address, aliases are resolved, and items without a target (deleted,
unpublished, separator, heading) give no link.

---

## Parameters

| Name | Default | Purpose |
|---|---|---|
| `catid` | empty = all | categories (multiple) |
| `include_subcategories` | 1 | add all descendants |
| `count` | 4 | number of articles |
| `heading_level` | 3 | `h2`–`h5` for titles |
| `show_image` | 1 | lead image on/off |
| `image_width`, `image_height` | 500 | thumbnail box |
| `show_intro` | 0 | teaser on/off |
| `intro_length` | 300 | teaser length, 0 = whole intro |
| `readmore_text` | empty | per-article link text; empty = no link |
| `more_link`, `more_text` | none | menu item + text below the list |
| `layout` | `default` | `default` (list) or `cards` |
| `load_css` | 1 | load `dinkynews.css` |

Ordering is fixed to newest first.

---

## Verified on

- Joomla 6.1.3 / PHP 8.4: `.docker/` stack with all fixtures, plus the package as a fresh
  install and as an update over 0.1.2 (state after 0.1.2, December 2026).
- Joomla 5.1.4 / PHP 8.2: the package with all fixtures, frontend only (same state).
- Joomla 5.4.12 / PHP 8.3: version 0.1.4 from the GitHub release with all fixtures, backend
  form, multilingual site, live update from 0.1.2 (on 5.4.10) and fresh install.
- Joomla 6.2.2 / PHP 8.4, multilingual with language filter (German, English): version 0.1.3
  plus the language fix of 0.1.4.
- Joomla 6.2.2 / PHP 8.4: version 0.1.3 from the GitHub release with all fixtures, as a
  backend update over 0.1.2 through the live update server and as a fresh install.
- Joomla 6.2.0 / PHP 8.4: version 0.1.0, see [REPORT-joomla-6.2.0.md](REPORT-joomla-6.2.0.md).
- Joomla 6.1 on the empulsiv test instance: version 0.1.0, server without WebP, real content.
