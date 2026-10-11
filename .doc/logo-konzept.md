# DinkyNews – Logo und Marke

Stand: 2026-10-11
Status: Entschieden (Variante v2 A), eingebunden

## Das Ergebnis

| Datei | Zweck |
|---|---|
| [`.design/logo.svg`](../.design/logo.svg) | Vollversion: Graphit-Quadrat mit Zeitungsseite (Titelbalken, Bild mit zwei Zeilen, eine Zeile über die volle Breite) |
| [`.design/mark.svg`](../.design/mark.svg) | Marke: nur die Seite mit ihren Aussparungen, einfarbig `currentColor`, für kleine Kontexte |

Die Master liegen in `.design/` und sind nach `media/images/` kopiert: Änderungen immer in `.design/`
machen und von dort übernehmen. `logo.svg` steht im 1080er-Raster mit 5 % Rand um die Graphitfläche
wie bei den Geschwister-Extensions; das Piktogramm sitzt wie bei DinkyCal im 100er-Raster, das auf
1075 Pixel skaliert ist. Die Marke hat keine Fläche, und jede Aussparung ist mindestens 8 von 100
Einheiten hoch, damit sie bei 16 Pixel nicht zuläuft.

## Wo es eingebunden ist

- **Erweiterungs-Icon** (`<icon>` im Manifest): `media/mod_dinkynews/images/logo.svg`.
- **Paket:** `media/images/` wird mit installiert, `logo.svg` und `mark.svg` liegen danach unter
  `media/mod_dinkynews/images/`.
- **README:** Logo im Kopf.

Ein Modul hat keine eigene Backend-Ansicht; einen Werkzeugleisten-Titel mit Marke wie bei
`com_dinkycal` gibt es deshalb nicht.

## Entwürfe

Alle Entwürfe liegen als SVG in [`logo/entwuerfe/`](logo/entwuerfe/) und folgen dem Stil der
übrigen Dinky-Erweiterungen: Graphit `#1b232c` als Fläche, Amber `#e0a13d` als einzige
Akzentfarbe, abgerundetes Quadrat, runde Linienenden, ein einziges Piktogramm ohne Schriftzug.

| Entwurf | Motiv | Stand |
|---|---|---|
| [1 Zeitung](logo/entwuerfe/concept-1-zeitung.svg) | Zeitungsseite mit Titelbalken, Bild, fünf Textzeilen und Falz | am verständlichsten, aber zu kleinteilig |
| [2 Neueste zuerst](logo/entwuerfe/concept-2-neueste-zuerst.svg) | volle Karte oben, zwei reduzierte Zeilen darunter | zurückgestellt: liest sich eher als allgemeine Liste |
| [3 Megafon](logo/entwuerfe/concept-3-megafon.svg) | Megafon mit zwei Schallwellen | zurückgestellt: steht eher für Ankündigungen als für Beitragslisten |
| [v2 A Zeitung, reduziert](logo/entwuerfe/concept-v2-a-zeitung-reduziert.svg) | eine Seite ohne Falz: Titelbalken, Bild mit zwei Zeilen, eine Zeile über die volle Breite | **gewählt** |

## Vergleich mit anderen Joomla-Erweiterungen zur Beitragsanzeige (Entwurf v2 A)

Am 2026-10-11 in der Joomla! Extensions Directory verglichen, Kategorie
[News Display › Articles Display](https://extensions.joomla.org/category/news-display/articles-display/),
Listenseiten 1 und 2 von 10 (36 Einträge, Standardsortierung). Grundlage sind die Kartenbilder der
Listenansicht per Screenshot; die Bilder wurden nur angesehen, nicht heruntergeladen. Herstellerseiten
wurden nicht geprüft. Aufgeführt sind die Einträge mit vergleichbarer Funktion oder vergleichbarem Motiv.

Der Entwurf v2 A ist eine flache, zweifarbige Zeitungsseite in Amber auf Graphit: Titelbalken,
ein Bildblock mit zwei Zeilen daneben, eine Zeile darunter.

| Extension | Was die JED-Karte als Bild zeigt | Nähe zu v2 A |
|---|---|---|
| [jQuery News Ticker](https://extensions.joomla.org/extension/jquery-news-ticker/) (Infyways) | Flaches Zeitungsblatt auf dunklem Schiefergrau: helle Seite, Kopf mit dem Wort „NEWS“, Textzeilen links, roter Bildblock rechts, rote Ecke | **Hoch** – gleiches Motiv, gleiche Bausteine und ebenfalls dunkler Grund; Unterschiede: Schriftzug „NEWS“, drei Farben, Rot statt Amber, Banner statt Quadrat |
| [Vertical Animated Ticker](https://extensions.joomla.org/extension/vertical-animated-ticker/) (Infyways) | Flache Zeitung **mit Falz** auf Orange: cremefarbene Seite, roter Titelbalken, gelbe Bildblöcke, dunkle Kontur | **Hoch im Motiv**, vor allem zu Entwurf 1; v2 A hat keinen Falz mehr. Ausführung anders: Kontur, vier Farben, oranger Grund |
| [Digi Showcase](https://extensions.joomla.org/extension/digi-showcase/) (Digigreg) | Dunkelblaue Linienzeichnung auf Hellblau: Browserfenster, darin ein Bildblock mit Zeilen daneben; Wortmarke | **Mittel** – gleiche Innenaufteilung (Bild plus Zeilen), aber Fensterrahmen, Linie statt Fläche, Blau |
| [2J News Slider](https://extensions.joomla.org/extension/2j-news-slider/) (2JoomlaNet) | Oranges Banner; weiße Karte mit Bildblock links und Zeilen rechts, darunter Pfeile; viel Text | **Mittel** – Karte mit Bild und Zeilen, dazu **ähnlicher Farbton** (Orange gegen Amber), aber Querformat und Slider-Pfeile |
| [2J SliderTabs](https://extensions.joomla.org/extension/2j-slidertabs/) (2JoomlaNet) | Wie 2J News Slider, in Pink, mit Reitern über der Karte | **Gering bis mittel** – gleiche Karte, anderes Thema (Reiter) |
| [Ruxin Related Articles](https://extensions.joomla.org/extension/ruxin-related-articles/) (RuxinCode) | Violettes Liniensymbol im Kreis: Karte mit Bildblock und Zeilen, weiß-violettes Banner | **Mittel** – gleiche Bausteine, aber Kreis, Linie, Violett |
| [JUX Mashup](https://extensions.joomla.org/extension/jux-mashup/) / [JUX Content Slider](https://extensions.joomla.org/extension/jux-content-slider/) / JUX Metro Contents (JoomlaUX) | Blaues Banner mit weißem Liniensymbol im Kreis (Seite mit Blöcken, Slider-Rahmen, Kachelraster) und gesperrter Wortmarke | **Gering bis mittel** – Mashup zeigt eine hochformatige Seite mit Blöcken; Linie, Kreis und Blau |
| [Ideal Related Articles](https://extensions.joomla.org/extension/ideal-related-articles/) (Ideal Extensions) | Zwei gestapelte blaue Dokumente mit Zeilen, große Wortmarke „RELATED ARTICLES“ | **Gering bis mittel** – Dokument mit Zeilen, aber Stapel, kein Bild, Blau, Schrift dominiert |
| [Latest News+ Date](https://extensions.joomla.org/extension/latest-news-date/) (TemplatePlazza) | Grünes Banner mit Wortmarke „LATESTNEWS+“, fotografierte gefaltete Zeitung mit blauem Plus-Kreis | **Gering** – Zeitung als Motiv, aber fotorealistisch und als Illustration |
| [Latest News Enhanced](https://extensions.joomla.org/extension/latest-news-enhanced/) / Pro (Olivier Buisard) | Rote Wortmarke in schmaler Versalschrift, rotes Quadrat „LNE“, darum verstreute schwarze Mini-Piktogramme (Ordner, Monitor, Kalender, Puzzleteil) | **Keine** – Wortmarke und Symbolwolke, kein einzelnes Piktogramm |
| [RAXO Content Spotlight](https://extensions.joomla.org/extension/raxo-content-spotlight/) / RAXO Related Articles | Blaues Banner mit 3D-Produktkoffer und Werbetext | Keine |
| [Mini FrontPage](https://extensions.joomla.org/extension/mini-frontpage/) (TemplatePlazza) | Collage aus Seiten-Screenshots mit Wortmarke „mini frontpage“ | Keine |
| [Ruxin News](https://extensions.joomla.org/extension/ruxin-news/) (RuxinCode) | Foto-Collage mit violettem Textfeld | Keine |
| [Shack Article Layouts](https://extensions.joomla.org/extension/shack-article-layouts/) (Joomlashack) | Grün-gelbes Kachelraster mit Zahnrad und Wortmarke | Gering – Raster statt Seite |

Die Links folgen dem JED-Muster `/extension/<alias>/` und sind aus den Namen abgeleitet, nicht einzeln geprüft.

### Einordnung

- **Das Zeitungsmotiv ist in der Kategorie besetzt.** Zwei der 36 gesichteten Einträge zeigen eine
  flache Zeitung, beide vom selben Hersteller (Infyways) und beide für **Ticker**-Module, nicht für
  Beitragslisten mit Bild.
- **Die größte Nähe besteht zu jQuery News Ticker:** Zeitungsblatt, Bildblock, Zeilen, dunkler Grund.
  v2 A unterscheidet sich durch den fehlenden Schriftzug, die Beschränkung auf zwei Farben, Amber
  statt Rot und das Quadrat. Verwechslungsgefahr im JED-Raster besteht kaum, weil dort Banner im
  Querformat stehen und der Name darunter steht; das Motiv allein trägt aber keine Eigenständigkeit.
- **„Bild plus Zeilen“ ist das Standardvokabular der Kategorie** (Digi Showcase, 2J, Ruxin, JUX).
  Fast alle setzen es als Linienzeichnung mit Wortmarke auf einem farbigen Banner um. Die gefüllte
  Fläche ohne Schrift im Quadrat kommt in den gesichteten Einträgen nicht vor.
- **Farbe:** Dunkler Grund ist selten (nur jQuery News Ticker), Orange kommt zweimal vor (2J News
  Slider, Vertical Animated Ticker). Die Kombination Graphit mit Amber hat keiner.
- **Abgrenzung entsteht über die Dinky-Familie**, nicht über das Motiv: Wer DinkyTags, DinkyGallery
  oder DinkyCal kennt, ordnet das Logo sofort zu.

Wer mehr Abstand zum Zeitungsmotiv will, hätte mit Entwurf 2 („Neueste zuerst“) die eigenständigere
Form; sie wurde wegen der schwächeren Verständlichkeit zurückgestellt.
