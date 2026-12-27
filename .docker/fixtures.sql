-- DinkyNews test fixtures. Idempotent: safe to run repeatedly.
-- Loaded by setup.sh after Joomla install + module discovery.
SET @now = NOW();
SET NAMES utf8mb4;

-- Categories: Blog (101) > Reportage (102), Rezension (103).
-- Appended at the end of the nested set; the root node grows by six only when
-- the rows are actually new.
SET @fresh = (SELECT COUNT(*) = 0 FROM jos_categories WHERE id = 101);
SET @r     = (SELECT rgt FROM jos_categories WHERE id = 1);

INSERT IGNORE INTO jos_categories
(id, asset_id, parent_id, lft, rgt, level, path, extension, title, alias, note, description, published, access, params, metadesc, metakey, metadata, created_user_id, created_time, modified_user_id, modified_time, hits, language, version)
VALUES
(101, 0, 1,   @r,     @r + 3, 1, 'blog',           'com_content', 'Blog',      'blog',      '', '', 1, 1, '{}', '', '', '{}', 0, @now, 0, @now, 0, '*', 1),
(102, 0, 101, @r + 1, @r + 2, 2, 'blog/reportage', 'com_content', 'Reportage', 'reportage', '', '', 1, 1, '{}', '', '', '{}', 0, @now, 0, @now, 0, '*', 1),
(103, 0, 1,   @r + 4, @r + 5, 1, 'rezension',      'com_content', 'Rezension', 'rezension', '', '', 1, 1, '{}', '', '', '{}', 0, @now, 0, @now, 0, '*', 1);

UPDATE jos_categories SET rgt = rgt + 6 WHERE id = 1 AND @fresh;

-- Articles, one per scenario. publish_up is staggered so the order is fixed:
-- newest first = highest id first within each module.
INSERT IGNORE INTO jos_content
(id, asset_id, title, alias, introtext, `fulltext`, state, catid, created, created_by, created_by_alias, modified, modified_by, publish_up, images, urls, attribs, version, ordering, metakey, metadesc, access, hits, metadata, featured, language, note)
VALUES
-- Blog list (module 201: categories 101 + subcategories) ---------------------
(1, 0, 'FX Intro Image', 'fx-intro-image',
 '<p>Dieser Beitrag hat ein Einleitungsbild im Bilder-Reiter. Es ist 1600 mal 1000 Pixel gross und muss auf 500 mal 313 verkleinert werden.</p>',
 '<p>Voller Text.</p>', 1, 101, @now, 0, '', @now, 0, '2026-01-01 10:00:00',
 '{"image_intro":"images/fx-intro.jpg#joomlaImage://local-images/fx-intro.jpg?width=1600&height=1000","image_intro_alt":"Intro alt","image_fulltext":"","image_fulltext_alt":""}',
 '{}', '{}', 1, 1, '', '', 1, 0, '{}', 0, '*', ''),

(2, 0, 'FX Inline Image & "Quotes"', 'fx-inline-image',
 '<p>Lorem&nbsp;ipsum dolor sit amet, <strong>consetetur</strong> sadipscing elitr.</p><p><img src="images/fx-inline.jpg" alt="inline alt"></p>{gallery folder="x"}<p>Sed diam nonumy eirmod tempor invidunt ut labore et dolore magna aliquyam erat, sed diam voluptua. At vero eos et accusam et justo duo dolores et ea rebum. Stet clita kasd gubergren, no sea takimata sanctus est Lorem ipsum dolor sit amet. Dieser Satz liegt jenseits der dreihundert Zeichen und darf im Anreisser nicht mehr auftauchen.</p>',
 '', 1, 102, @now, 0, '', @now, 0, '2026-01-02 10:00:00',
 '{"image_intro":"","image_fulltext":""}',
 '{}', '{}', 1, 2, '', '', 1, 0, '{}', 1, '*', ''),

(3, 0, 'FX No Image', 'fx-no-image',
 '<p>Dieser Beitrag hat kein Bild. Die Karte muss ohne Bildbereich auskommen.</p>',
 '', 1, 101, @now, 0, '', @now, 0, '2026-01-03 10:00:00',
 '{}', '{}', '{}', 1, 3, '', '', 1, 0, '{}', 0, '*', ''),

(4, 0, 'FX Remote Image', 'fx-remote-image',
 '<p>Das Bild liegt auf einem fremden Server und wird unveraendert verlinkt, nie geladen.</p>',
 '', 1, 102, @now, 0, '', @now, 0, '2026-01-04 10:00:00',
 '{"image_intro":"","image_fulltext":"https://example.com/remote.png","image_fulltext_alt":"Remote alt"}',
 '{}', '{}', 1, 4, '', '', 1, 0, '{}', 0, '*', ''),

-- Review cards (module 202: category 103) ------------------------------------
(5, 0, 'FX Small Image', 'fx-small-image',
 '<p><img src="/images/fx-small.png" alt=""> 300 mal 300: passt in den Rahmen, das Original wird verlinkt.</p>',
 '', 1, 103, @now, 0, '', @now, 0, '2026-01-05 10:00:00',
 '{}', '{}', '{}', 1, 5, '', '', 1, 0, '{}', 0, '*', ''),

(6, 0, 'FX Square Cover', 'fx-square-cover',
 '<p><img src="images/fx-cover.jpg" alt="Cover"> 1200 mal 1200 wird zu 500 mal 500.</p>',
 '', 1, 103, @now, 0, '', @now, 0, '2026-01-06 10:00:00',
 '{}', '{}', '{}', 1, 6, '', '', 1, 0, '{}', 0, '*', ''),

(7, 0, 'FX Tall Image', 'fx-tall-image',
 '<p>Hochformat 800 mal 1400 wird zu 286 mal 500.</p>',
 '<p><img src="images/fx-tall.jpg" alt="Tall"></p>', 1, 103, @now, 0, '', @now, 0, '2026-01-07 10:00:00',
 '{}', '{}', '{}', 1, 7, '', '', 1, 0, '{}', 0, '*', ''),

-- Must never show up ----------------------------------------------------------
(8, 0, 'FX Unpublished', 'fx-unpublished',
 '<p>Nicht veroeffentlicht.</p>', '', 0, 101, @now, 0, '', @now, 0, '2026-01-08 10:00:00',
 '{}', '{}', '{}', 1, 8, '', '', 1, 0, '{}', 0, '*', ''),

(9, 0, 'FX Other Category', 'fx-other-category',
 '<p>Liegt in Uncategorised und gehoert in keines der beiden Module.</p>', '', 1, 2, @now, 0, '', @now, 0, '2026-01-09 10:00:00',
 '{}', '{}', '{}', 1, 9, '', '', 1, 0, '{}', 0, '*', '');

-- Two module instances on every page of the default template (Cassiopeia):
-- the list with teaser + read more in the sidebar, the cards above the content.
INSERT IGNORE INTO jos_modules
(id, asset_id, title, note, content, ordering, position, published, module, access, showtitle, params, client_id, language)
VALUES
(201, 0, 'Blog', 'DinkyNews fixture: list', '', 1, 'sidebar-right', 1, 'mod_dinkynews', 1, 1,
 '{"catid":[101],"include_subcategories":1,"count":4,"heading_level":3,"show_image":1,"image_width":500,"image_height":500,"show_intro":1,"intro_length":300,"readmore_text":"Weiterlesen","more_link":101,"more_text":"Alle Berichte im Blog","layout":"_:default","load_css":1,"moduleclass_sfx":"","cache":0,"cache_time":900,"cachemode":"static","module_tag":"div","bootstrap_size":"0","header_tag":"h2","header_class":"","style":"0"}',
 0, '*'),
(202, 0, 'Rezensionen', 'DinkyNews fixture: cards', '', 1, 'top-a', 1, 'mod_dinkynews', 1, 1,
 '{"catid":[103],"include_subcategories":1,"count":8,"heading_level":3,"show_image":1,"image_width":500,"image_height":500,"show_intro":0,"intro_length":300,"readmore_text":"","more_link":101,"more_text":"Alle Rezensionen","layout":"_:cards","load_css":1,"moduleclass_sfx":"","cache":0,"cache_time":900,"cachemode":"static","module_tag":"div","bootstrap_size":"0","header_tag":"h2","header_class":"","style":"0"}',
 0, '*');

INSERT IGNORE INTO jos_modules_menu (moduleid, menuid) VALUES (201, 0), (202, 0);

-- Edge cases, kept apart from the table above: own category (104), own articles
-- (from 11 on) and own module instance (203).
SET @fresh = (SELECT COUNT(*) = 0 FROM jos_categories WHERE id = 104);
SET @r     = (SELECT rgt FROM jos_categories WHERE id = 1);

INSERT IGNORE INTO jos_categories
(id, asset_id, parent_id, lft, rgt, level, path, extension, title, alias, note, description, published, access, params, metadesc, metakey, metadata, created_user_id, created_time, modified_user_id, modified_time, hits, language, version)
VALUES
(104, 0, 1, @r, @r + 1, 1, 'edge-cases', 'com_content', 'Edge Cases', 'edge-cases', '', '', 1, 1, '{}', '', '', '{}', 0, @now, 0, @now, 0, '*', 1);

UPDATE jos_categories SET rgt = rgt + 2 WHERE id = 1 AND @fresh;

INSERT IGNORE INTO jos_content
(id, asset_id, title, alias, introtext, `fulltext`, state, catid, created, created_by, created_by_alias, modified, modified_by, publish_up, images, urls, attribs, version, ordering, metakey, metadesc, access, hits, metadata, featured, language, note)
VALUES
(11, 0, 'EC Multibyte Cut', 'ec-multibyte-cut',
 '<p>Alles bestanden 🎓 und noch mehr Text dahinter</p>',
 '', 1, 104, @now, 0, '', @now, 0, '2025-01-11 10:00:00',
 '{}', '{}', '{}', 1, 11, '', '', 1, 0, '{}', 0, '*', ''),

(12, 0, 'EC Media Shortcode', 'ec-media-shortcode',
 '<p>Text {youtube}dQw4w9{/youtube} Ende</p>',
 '', 1, 104, @now, 0, '', @now, 0, '2025-01-12 10:00:00',
 '{}', '{}', '{}', 1, 12, '', '', 1, 0, '{}', 0, '*', ''),

(13, 0, 'EC Style And Script', 'ec-style-and-script',
 '<style>.x{color:red}</style><script>var a=1;</script><p>Inhalt</p>',
 '', 1, 104, @now, 0, '', @now, 0, '2025-01-13 10:00:00',
 '{}', '{}', '{}', 1, 13, '', '', 1, 0, '{}', 0, '*', ''),

(14, 0, 'EC Block Elements', 'ec-block-elements',
 '<table><tr><td>Eins</td><td>Zwei</td></tr></table><blockquote>Drei</blockquote>Vier<p>Fuenf</p>',
 '', 1, 104, @now, 0, '', @now, 0, '2025-01-14 10:00:00',
 '{}', '{}', '{}', 1, 14, '', '', 1, 0, '{}', 0, '*', ''),

(15, 0, 'EC Huge Image', 'ec-huge-image',
 '<p>Testbild</p>', '', 1, 104, @now, 0, '', @now, 0, '2025-01-15 10:00:00',
 '{"image_intro":"images/ec-huge.jpg","image_intro_alt":""}', '{}', '{}', 1, 15, '', '', 1, 0, '{}', 0, '*', ''),

(16, 0, 'EC 24 Megapixels', 'ec-24-megapixels',
 '<p>Testbild</p>', '', 1, 104, @now, 0, '', @now, 0, '2025-01-16 10:00:00',
 '{"image_intro":"images/ec-24mp.jpg","image_intro_alt":""}', '{}', '{}', 1, 16, '', '', 1, 0, '{}', 0, '*', ''),

(17, 0, 'EC EXIF Rotated', 'ec-exif-rotated',
 '<p>Testbild</p>', '', 1, 104, @now, 0, '', @now, 0, '2025-01-17 10:00:00',
 '{"image_intro":"images/ec-exif6.jpg","image_intro_alt":""}', '{}', '{}', 1, 17, '', '', 1, 0, '{}', 0, '*', ''),

(18, 0, 'EC EXIF Rotated Small', 'ec-exif-rotated-small',
 '<p>Testbild</p>', '', 1, 104, @now, 0, '', @now, 0, '2025-01-18 10:00:00',
 '{"image_intro":"images/ec-exif6-small.jpg","image_intro_alt":""}', '{}', '{}', 1, 18, '', '', 1, 0, '{}', 0, '*', ''),

(19, 0, 'EC Transparent PNG', 'ec-transparent-png',
 '<p>Testbild</p>', '', 1, 104, @now, 0, '', @now, 0, '2025-01-19 10:00:00',
 '{"image_intro":"images/ec-transparent.png","image_intro_alt":""}', '{}', '{}', 1, 19, '', '', 1, 0, '{}', 0, '*', ''),

(20, 0, 'EC Lazy And Src', 'ec-lazy-and-src',
 '<img data-src="images/fx-tall.jpg" src="images/fx-small.png">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-01 10:00:00',
 '{}', '{}', '{}', 1, 20, '', '', 1, 0, '{}', 0, '*', ''),

(21, 0, 'EC Src Unquoted', 'ec-src-unquoted',
 '<img src=images/fx-small.png>', '', 1, 104, @now, 0, '', @now, 0, '2025-02-02 10:00:00',
 '{}', '{}', '{}', 1, 21, '', '', 1, 0, '{}', 0, '*', ''),

(22, 0, 'EC Greater Than In Alt', 'ec-greater-than-in-alt',
 '<img alt="a > b" src="images/fx-small.png">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-03 10:00:00',
 '{}', '{}', '{}', 1, 22, '', '', 1, 0, '{}', 0, '*', ''),

(23, 0, 'EC First Img Without Src', 'ec-first-img-without-src',
 '<img alt="x"><img src="images/fx-small.png">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-04 10:00:00',
 '{}', '{}', '{}', 1, 23, '', '', 1, 0, '{}', 0, '*', ''),

(24, 0, 'EC Img In Comment', 'ec-img-in-comment',
 '<!-- <img src="images/fx-tall.jpg"> --><img src="images/fx-small.png">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-05 10:00:00',
 '{}', '{}', '{}', 1, 24, '', '', 1, 0, '{}', 0, '*', ''),

(25, 0, 'EC Lazy With Data Uri', 'ec-lazy-with-data-uri',
 '<img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" data-src="images/fx-tall.jpg">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-06 10:00:00',
 '{}', '{}', '{}', 1, 25, '', '', 1, 0, '{}', 0, '*', ''),

(26, 0, 'EC Lazy With Empty Src', 'ec-lazy-with-empty-src',
 '<img src="" data-src="images/fx-tall.jpg">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-07 10:00:00',
 '{}', '{}', '{}', 1, 26, '', '', 1, 0, '{}', 0, '*', ''),

(27, 0, 'EC Own Host Https', 'ec-own-host-https',
 '<img src="https://dinkynews.localhost/images/fx-tall.jpg">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-08 10:00:00',
 '{}', '{}', '{}', 1, 27, '', '', 1, 0, '{}', 0, '*', ''),

(28, 0, 'EC Own Host No Scheme', 'ec-own-host-no-scheme',
 '<img src="//dinkynews.localhost/images/fx-tall.jpg">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-09 10:00:00',
 '{}', '{}', '{}', 1, 28, '', '', 1, 0, '{}', 0, '*', ''),

(29, 0, 'EC Missing File', 'ec-missing-file',
 '<p>Kein weiteres Bild</p>', '', 1, 104, @now, 0, '', @now, 0, '2025-02-10 10:00:00',
 '{"image_intro":"images/gibtsnicht.jpg","image_intro_alt":""}', '{}', '{}', 1, 29, '', '', 1, 0, '{}', 0, '*', ''),

(30, 0, 'EC Missing File Then Next', 'ec-missing-file-then-next',
 '<img src="images/auch-nicht.png"><img src="images/fx-small.png">', '', 1, 104, @now, 0, '', @now, 0, '2025-02-11 10:00:00',
 '{"image_intro":"images/gibtsnicht.jpg","image_intro_alt":""}', '{}', '{}', 1, 30, '', '', 1, 0, '{}', 0, '*', '');

INSERT IGNORE INTO jos_modules
(id, asset_id, title, note, content, ordering, position, published, module, access, showtitle, params, client_id, language)
VALUES
(203, 0, 'Edge Cases', 'DinkyNews fixture: edge cases', '', 1, 'main-bottom', 1, 'mod_dinkynews', 1, 1,
 '{"catid":[104],"include_subcategories":1,"count":50,"heading_level":3,"show_image":1,"image_width":500,"image_height":500,"show_intro":1,"intro_length":18,"readmore_text":"","more_link":"","more_text":"","layout":"_:default","load_css":1,"moduleclass_sfx":"","cache":0,"cache_time":900,"cachemode":"static","module_tag":"div","bootstrap_size":"0","header_tag":"h2","header_class":"","style":"0"}',
 0, '*');

INSERT IGNORE INTO jos_modules_menu (moduleid, menuid) VALUES (203, 0);
