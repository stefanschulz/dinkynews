# DinkyNews — Arbeitsplan

Stand: 2026-12-27

## Ausgangslage

Auf empulsiv zeigt *Latest News Enhanced* (LNE 7.4.0 + SYW-Library 2.7.1) zwei Module
auf der Startseite: „em:Blick – Rezensionen“ (Showcase-Slider, 8 Beiträge, Bild + Titel)
und „em:Blog – Infos und Berichte“ (linke Spalte, 4 Beiträge, Bild + Titel + Anreißer
300 Zeichen + Weiterlesen).

- Genutzt werden rund 20 von 223 Parametern.
- Installiert sind dafür ca. 26.000 Zeilen PHP und ein System-Plugin, das bei jedem
  Request läuft.
- Die Startseite lädt vier zusätzliche Stylesheets, darunter 30 KB Icon-Font ohne
  ein einziges Icon.
- Das Template hat keine PHP-Overrides, aber rund 85 CSS-Zeilen gegen LNE-Markup,
  ein großer Teil davon `!important`-Resets.

Ziel: ein kleines Modul, das genau diese beiden Darstellungen liefert und dessen
Markup das Template direkt gestalten kann.

## Festlegungen

| Aspekt | Wert |
|---|---|
| Element | `mod_dinkynews`, Client `site` |
| Namespace | `TheLoom\Module\DinkyNews` |
| Sprach-Präfix | `MOD_DINKYNEWS_*` |
| Lizenz | GPLv3-or-later |
| Ziel | Joomla 5.1+ / 6.x, PHP 8.2+, `method="upgrade"` |
| Update-Server | `https://www.the-loom.de/extensions/dinkynews/update.xml` |
| Repo-Layout | Modul-Dateien im Repo-Root, Tooling daneben, `.doc/` und `.docker/` |
| Version | `VERSION` ist maßgeblich, `set-version.php` stempelt das Manifest |

## Erledigt (0.1.0)

- Manifest mit 13 eigenen Parametern, Sprachdateien de-DE und en-GB.
- Abfrage über das Core-`ArticlesModel`, Unterkategorien über das Nested Set.
- Bildermittlung und Thumbnails ohne Zuschnitt, WebP mit JPEG-Fallback.
- Anreißer als reiner Text mit Wortgrenzen-Schnitt.
- Layouts `default` (Liste) und `cards` (Karten) mit gemeinsamem `_items.php`.
- Build nach `.releases/` (`build-package.php`, Phing-Wrapper).
- Docker-Teststack mit Fixtures für alle Bildfälle.

## Offen

### Modul

- [x] Unit-Tests für `TextHelper` (reines PHP), dazu `phpunit` in `composer.json`
      und `.docker/test.sh` wie bei DinkyTags.
- [x] `composer install` und `phpcs` einmal laufen lassen, Befunde bereinigen.
- [ ] Aufräumen veralteter Thumbnails in `media/cache/mod_dinkynews/`.
- [x] Lauf unter Joomla 5.x (5.1.4 mit PHP 8.2, Frontend; Backend dort ungeprüft).
- [ ] Optional: Sortierung und Featured-Filter als Parameter, `srcset` für
      hochauflösende Displays.

### Umstellung empulsiv

- [ ] Template-CSS: die LNE-Selektoren (`.lnee`, `.latestnews-items`, `.newshead`,
      `.innernews`, `.posttext` …) in `template.css` und `custom.css` auf
      `.dinkynews__*` umschreiben; die `!important`-Resets entfallen.
- [ ] `js/template.js`: Slider-Selektor `#empulsiv-showcase .latestnews-items`
      auf `#empulsiv-showcase .dinkynews__items` ändern.
- [ ] Module #201 und #216 durch DinkyNews-Instanzen ersetzen. In der
      empulsiv-Testinstanz liegen dafür #227 und #228 deaktiviert bereit.
- [ ] `load_css` für beide Instanzen prüfen; vermutlich aus, weil das Template
      alles gestaltet.
- [ ] LNE, SYW-Library und das SYW-System-Plugin deinstallieren,
      `images/thumbnails/lne/` und `media/cache/mod_latestnewsenhanced/` löschen.
- [ ] README des Templates: Zeile zu `mod_latestnewsenhanced` in der Tabelle der
      Kopplungspunkte ersetzen.
