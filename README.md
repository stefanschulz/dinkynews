# DinkyNews

<img src=".design/logo.svg" alt="DinkyNews logo" width="120">

`mod_dinkynews` — a small, dependency-free Joomla **site module** that shows the
newest articles of one or more categories as a **list** or as **cards**: lead image,
title, optional teaser, optional read-more link and a link to the full listing.

No library, no system plugin, no generated per-instance CSS. The markup is flat and
meant to be styled by the template.

- **Target:** Joomla 5.1+ and 6.x, PHP 8.2+, site client only.
- **License:** GNU General Public License v3 or later — see [LICENSE](LICENSE).
- **Architecture:** [.doc/ARCHITECTURE.md](.doc/ARCHITECTURE.md).
- **Work plan:** [.doc/WORKPLAN.md](.doc/WORKPLAN.md).
- **Local test stack:** [.docker/README.md](.docker/README.md).

## Install

Install the package zip (`mod_dinkynews-<x.y.z>.zip`) through **System → Install →
Extensions**, then create a module of type **DinkyNews**, pick the categories and a
layout, and assign it to a position.

## Markup

```html
<div class="dinkynews dinkynews--list|--cards">
  <ul class="dinkynews__items">
    <li class="dinkynews__item [is-featured]">
      <a class="dinkynews__media" href="…" tabindex="-1" aria-hidden="true"><img …></a>
      <div class="dinkynews__body">
        <h3 class="dinkynews__title"><a href="…">…</a></h3>
        <p class="dinkynews__intro">…</p>
        <p class="dinkynews__readmore"><a href="…">…</a></p>
      </div>
    </li>
  </ul>
  <p class="dinkynews__more"><a href="…">…</a></p>
</div>
```

`media/css/dinkynews.css` holds a few structural rules only and can be switched off
per module instance.

## Build

```bash
phing            # .releases/mod_dinkynews-<version>.zip + hashes + update.xml
phing dist       # version guard + lint + package
```

`phing` only wraps `php build-package.php`, which also runs on its own.

### Versioning

The repo-root **`VERSION`** file is authoritative. Joomla still needs a literal
`<version>` in `mod_dinkynews.xml`, so bump with:

```bash
composer set-version 0.2.0   # writes VERSION + stamps mod_dinkynews.xml
composer set-version         # print the current version
php set-version.php --check  # fails if the manifest drifted
```

## Development

```bash
.docker/setup.sh             # http://dinkynews.localhost/, builds the stack from zero
.docker/teardown.sh          # removes it again, volumes included
```

The stack is currently torn down; `setup.sh` recreates it completely. Linting
and unit tests need `composer install` once (`composer lint` runs phpcs, `composer test`
runs PHPUnit, `.docker/test.sh` runs it on the container's PHP).

The working tree is symlinked into the container, so edits are live. Details and
the fixture matrix are in [.docker/README.md](.docker/README.md).
