# Testreport: DinkyNews 0.1.0 auf Joomla 6.2.0 (Stable)

**Datum**: 14.10.2026 · **Ergebnis**: ✅ kompatibel – ein Deprecation-Aufruf im Modul gefunden und in **0.1.1** behoben, ein kosmetischer Befund im Anreißer

## Testumgebung

| Komponente | Version / Quelle |
|---|---|
| Joomla | **6.2.0 Stable** (`cli/joomla.php --version`) |
| Instanz | 6.2-Teststack von Cuter Weblinks: `P:\dev\cuterweblinks\.docker\joomla62` (Container `cuterweblinks62_dev_web` / `_db`), <http://localhost:8094/> |
| PHP / Webserver | 8.4 / Apache (Basis `joomla:6.1-php8.4-apache`, Joomla-Sourcen getauscht); GD mit WebP |
| Datenbank | MariaDB 11.4, Tabellenpräfix `joom_` |
| DinkyNews | **0.1.0** aus `.releases/mod_dinkynews-0.1.0.zip`, per CLI installiert |
| Testdaten | `.docker/fixtures.sql` mit `jos_` → `joom_` (3 Kategorien, 9 Beiträge, Instanzen 201 „Blog“ und 202 „Rezensionen“); Testbilder wie in `.docker/setup.sh` per GD erzeugt |

Während der Tests waren `error_reporting=maximum`, `debug=true` und `log_deprecated` aktiv. Alle drei
sind danach wieder zurückgesetzt. Die Inhalte von Cuter Weblinks und DinkyGallery in der Instanz
blieben unberührt.

## Ergebnisse

| # | Prüfung | Ergebnis |
|---|---|---|
| 1 | Installation per CLI (`extension:install`), Dateien unter `modules/` und `media/mod_dinkynews/{css,images}` | ✅ |
| 2 | Erneute Installation über die bestehende (`method="upgrade"`), Instanzen bleiben erhalten | ✅ |
| 3 | Frontend: beide Instanzen rendern, HTTP 200, keine PHP-Warnings, Stylesheet über den WebAssetManager geladen | ✅ |
| 4 | Reihenfolge und Auswahl wie im Fixture-Soll (Liste 4, 3, 2, 1; Karten 7, 6, 5), unveröffentlichter Beitrag und fremde Kategorie fehlen | ✅ |
| 5 | Bildfälle: Intro-Bild mit `#joomlaImage`-Fragment 500×313, Inline-Bild 500×321, ohne Bild, Remote-URL unverändert ohne Maße, kleines Bild im Original, Quadrat 500×500, Hochformat 286×500 – alle Thumbnails als WebP | ✅ |
| 6 | Anreißer: Shortcode entfernt, Entities dekodiert, an der Wortgrenze gekürzt (296 von 300 Zeichen); `intro_length=0` liefert den ganzen Text | ✅ (siehe Befund 2) |
| 7 | Zugriff: Beitrag mit Zugriffsebene „Registered“ ist für Gäste ausgeblendet | ✅ |
| 8 | Veröffentlichungszeitraum: abgelaufenes `publish_down` und künftiges `publish_up` ausgeblendet | ✅ |
| 9 | Unveröffentlichte Unterkategorie blendet ihre Beiträge aus | ✅ |
| 10 | `include_subcategories=0` → nur direkte Beiträge; leere Kategorieauswahl → alle Kategorien, neueste zuerst | ✅ |
| 11 | `count`, `heading_level` (h5), leeres `readmore_text`, leerer `more_link`, `moduleclass_sfx`, `show_image=0`, `show_intro=0`, `load_css=0` (kein Stylesheet) | ✅ |
| 12 | Modul-Cache (global an, Modul-Cache an): zweiter Aufruf aus dem Cache, Markup und Stylesheet vorhanden | ✅ |
| 13 | Thumbnail-Erneuerung: neue Änderungszeit des Quellbilds erzeugt eine neue Datei | ✅ (alte Datei bleibt, bekannt) |
| 14 | Template-Override `templates/cassiopeia/html/mod_dinkynews/_items.php` wird für beide Layouts verwendet | ✅ |
| 15 | Backend: Modultyp-Auswahl zeigt DinkyNews mit Beschreibung; Formular vollständig, keine rohen Sprachschlüssel, Layout-Auswahl „Cards“ / „List“ ohne `_items` | ✅ |
| 16 | Backend: Speichern über das Formular (Browser), Parameter korrekt typisiert gespeichert (`catid` als Integer-Array) | ✅ |
| 17 | Deinstallation per CLI: Erweiterung, Modulinstanzen, `modules/mod_dinkynews` und `media/mod_dinkynews` entfernt, Frontend weiter HTTP 200; `media/cache/mod_dinkynews` bleibt bestehen | ✅ |
| 18 | Neuinstallation nach Deinstallation | ✅ |
| 19 | Deprecations: keine mehr aus dem Modulcode selbst (nach Fix aus Befund 1) | ✅ |
| 20 | Update 0.1.0 → 0.1.1 per CLI: Version im Manifest-Cache 0.1.1, Instanzen und Parameter erhalten, Fix aktiv, Frontend unverändert | ✅ |

## Befunde

1. **`getQuery(true)` ist veraltet** *(behoben in 0.1.1)*
   `DinkyNewsHelper::withSubcategories()` rief `$db->getQuery(true)` auf. Unter 6.2 meldet das
   Deprecation-Log je Modulinstanz: „Since joomla/database 2.2.0: The parameter $new is deprecated and
   will be removed in 5.0, use DatabaseDriver::createQuery() instead“. Umgestellt auf
   `$db->createQuery()`; die Methode existiert auch in Joomla 6.1 (geprüft) und laut Meldung seit
   joomla/database 2.2. Danach erscheint die Meldung nicht mehr.

2. **Anreißer: Punkt vor dem Auslassungszeichen** *(kosmetisch, nicht 6.2-spezifisch)*
   Endet der gekürzte Text auf einen Satz, entsteht `… sit amet.…`. `TextHelper::excerpt()` entfernt
   vor dem `…` nur Leerzeichen, Komma, Semikolon, Doppelpunkt und Striche. Vorschlag: auch `.`, `!`
   und `?` entfernen, oder in diesem Fall kein `…` anhängen.

## Deprecations aus dem Core

Gemessen als Differenz des Deprecation-Logs für einen Seitenaufruf mit und ohne die beiden
DinkyNews-Instanzen, gegengeprüft mit zwei Instanzen des Core-Moduls „Articles - Latest“
(`mod_articles_latest`) in gleicher Konfiguration:

| Meldung (gekürzt) | DinkyNews (2 Instanzen) | Core-Modul (2 Instanzen) |
|---|---|---|
| `State::get`: „Instead of an empty value, the default value will be returned in 7.0“ | 15 | 13 |
| `Factory::getLanguage()` deprecated | 6 | 2 |
| `Factory::getUser()` deprecated | 3 | 3 |
| „A cache controller is needed in MVCFactory“ | 2 | 2 |
| „Database is not available in constructor in 7.0“ | 2 | 2 |
| „User must be set in CurrentUserTrait“ | 2 | 2 |
| `Factory::getDbo()` deprecated | 2 | 2 |
| Modul-Events `getAttributes` / `getContent` | 2 / 1 | 2 / 1 |
| `HTMLHelper` Service-Registry | 1 / 1 | 0 |
| `User::getInstance()` deprecated | 0 | 2 |

Alle entstehen in Core-Klassen: beim Erzeugen des `ArticlesModel` über die MVCFactory von
`com_content`, beim Lesen seines Zustands und in den Modul-Render-Events. Das Core-Modul nutzt dasselbe
Muster und erzeugt dieselben Meldungen. Die vier zusätzlichen `getLanguage()`-Aufrufe kommen aus
`Text::sprintf()` für das `aria-label` der vier Weiterlesen-Links.

Für Joomla 7 im Blick behalten: Die `State::get`-Meldung kündigt an, dass leere Zustandswerte (etwa
`filter.language = false` ohne Sprachfilter) künftig durch den Standardwert ersetzt werden. Das
betrifft Core-Module genauso.

## Nicht abgedeckt

- Angemeldete Benutzer mit höherer Zugriffsebene (nur Gast geprüft).
- Mehrsprachigkeit mit aktivem Sprachfilter-Plugin (`filter.language` blieb `false`).
- JPEG-Zweig der Thumbnails (der Container kann WebP; der JPEG-Zweig lief zuvor auf der
  empulsiv-Testinstanz unter 6.1).
- Joomla 5.x.

## Fazit

DinkyNews 0.1.0 läuft unter Joomla 6.2.0 Stable ohne Fehler. Die `targetplatform`-Regex in
`build-package.php` (`(5\.[1-9]|6\.[0-9]+)`) schließt 6.2 bereits ein. Der einzige Befund mit
Handlungsbedarf, der veraltete `getQuery(true)`-Aufruf, ist in 0.1.1 behoben
(`.releases/mod_dinkynews-0.1.1.zip`). Das Update 0.1.0 → 0.1.1 wurde auf derselben Instanz geprüft
(Prüfung 20).

---

*Instanz-Handhabung*: siehe `P:\dev\cuterweblinks\.docker\joomla62\README.md`.
