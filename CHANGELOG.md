# Changelog

Each `## [version]` section becomes the release notes on GitHub.

## [2.21.0-beta.3] - 2026-12-14

### Changed
- Product & Service Grids and Team Grids already on a site no longer change
  when the plugin updates. Only newly added grids start with 2 columns on
  tablets and 1 on phones. Replaces the beta.2 behavior.
- The carousel height fix now applies only to the images that have the bug.
  Any other height, including one from custom CSS on the item, wins.

## [2.21.0-beta.2] - 2026-12-14

### Changed
- **Check existing sites:** Product & Service Grid and Team Grid now default to
  2 columns on tablets and 1 on phones instead of keeping the desktop
  columns. Any grid without its own tablet or phone Columns setting changes
  when the site updates. Grids with their own settings, and grids set to 1
  column on desktop, stay as they are.

### Fixed
- Photo Carousel and Logo Carousel could become thousands of pixels tall when
  no Height, Max Width or Per View was set, because of how WordPress sizes
  lazy-loaded images. Those carousels now default to 320px for photos (240px
  on phones) and 80px for logos (60px on phones). Carousels with any of those
  settings, and logos that are SVGs or small files, don't change.
- MCP: bb-media/get-widgets now lists tablet and phone defaults.

## [2.21.0-beta.1] - 2026-12-14

### Added
- MCP tools for every widget in this plugin, so Claude and other AI tools can
  build pages with them: list the widgets and their settings, read one, add
  one to a page, change or move it, and remove it. They appear on the same
  connection as Elementor's own MCP tools, which can't edit these widgets.
  Needs Elementor 4.4 or newer with its MCP switched on; other sites don't
  change. Changes to a published page are saved as a draft until someone
  publishes them.

## [2.20.0] - 2026-11-30

### Added
- Product & Service Grid: button settings under Style > Link. Padding, border,
  border radius, and background and shadow for normal and hover, plus hover
  border color, transition speed and hover animation. All start empty, so
  existing links don't change.

## [2.19.1] - 2026-10-27

### Removed
- Keeping Elementor link options open in the editor. It moved to BB Media
  Core 2.0.9, which every site runs. Update Core first.

## [2.19.0] - 2026-10-27

### Added
- Stats Grid: Style > Layout > Number Position (Left, Top or Right, set per
  device), with Number Width and Number Spacing for the side layouts.
  Desktop starts empty (Top) and phones default to Top, so existing grids
  don't change.

## [2.18.1] - 2026-10-27

### Added
- Product & Service Grid: Paragraph Spacing under Style > Content >
  Description, the space between paragraphs and lists. It starts empty (the
  theme's spacing), so existing grids don't change.

## [2.18.0] - 2026-10-27

### Added
- Product & Service Grid: Layout > Image Position (Left, Top or Right, set
  per device), with Style > Image > Image Width and Image Spacing. Desktop
  starts empty (Top) and phones default to Top, so existing grids don't change.

## [2.17.1] - 2026-10-27

### Added
- Stats Grid: Column Gap and Row Gap under Style > Layout. Both start empty
  (no gap, as before), so existing grids don't change.

## [2.17.0] - 2026-10-27

### Added
- Stats Grid: a Label HTML Tag setting (H1 to H6, div, p or span). It
  defaults to div, as before, so existing grids don't change.

## [2.16.0] - 2026-10-27

### Added
- Stats Grid: an optional Description for each stat, shown under its label,
  with its own Color, Typography, Space Above and Max Width settings. Stats
  without one look the same as before.

## [2.15.0] - 2026-10-27

### Added
- Project Mosaic: Text Position can put the category and title below the
  image, as a white bordered card (the category in the site's accent
  color). New Tile settings for border and padding, and Image settings to
  show the whole image (good for drawings), plus its background, border and
  radius. Existing mosaics look the same.

## [2.14.0] - 2026-10-27

### Added
- Project Mosaic widget: a photo grid where each project can be Normal,
  Wide (2 columns), Tall (2 rows) or Large (2 × 2), with its category and
  title over a dark fade at the bottom of the photo. Settings for columns,
  row height, gap, the fade, text styles and an optional lightbox. Phones
  show every tile the same size by default.

## [2.13.7] - 2026-10-27

### Changed
- Product & Service Grid: card descriptions use a small editor with bold,
  italic, bulleted and numbered lists, and links. Existing descriptions carry
  over as they are. Pasted text comes in plain, and other formatting is
  stripped when the page is shown. Description Color, Typography and Spacing
  work as before, so existing grids look the same.
- Product & Service Grid: Padding and Margin for the whole card under
  Style > Card. Both start empty, so existing grids don't change.

## [2.13.6] - 2026-10-27

### Added
- Section Intro and Hover Reveal List: a Dot Width setting under the eyebrow
  dot. Set it wider than Dot Size to turn the dot into a dash (Dot Size
  becomes its thickness). It starts empty, so existing dots don't change.

## [2.13.5] - 2026-10-26

### Removed
- The featured image thumbnail column on the Pages list. BB Media Core 2.0.8
  adds it now, so update Core to 2.0.8 before (or with) this version.

## [2.13.4] - 2026-10-26

### Removed
- Loading Font Awesome 7 on every page. BB Media Core 2.0.7 loads it now, so
  update Core to 2.0.7 before (or with) this version.

## [2.13.3] - 2026-10-22

### Fixed
- The Updates screen said "Compatibility with WordPress 7.1.3: Not tested".
  "Tested up to: 7.1" covers every 7.1.x release, but WordPress compared it
  with the full version. On any 7.1.x site the update now reports that
  version as tested; a new branch (7.2) still needs the header raised.

## [2.13.2] - 2026-10-21

### Changed
- Stats Grid looks finished out of the box, using the site's own font:
  4 columns (1 on phones), thin dividers between stats (vertical, or
  horizontal on phones), bold 56px numbers (44 tablet, 40 phone) and small
  uppercase labels. All are normal Elementor settings you can change.

### Fixed
- Stats Grid shrank to a single narrow column inside row containers. It now
  takes the full width unless Advanced > Width says otherwise.

## [2.13.1] - 2026-10-21

### Changed
- Stats Grid: the custom divider settings are replaced by Elementor's
  standard Border and Border Radius controls on each stat (Style > Stat).

## [2.13.0] - 2026-10-21

### Added
- New Stats Grid widget: a repeater of stats, each with an optional prefix,
  a number, an optional suffix (e.g. `+` or `%`) and a label. Columns per
  device, alignment, box background, border and padding, and separate styling for the number, prefix/suffix
  and label.

## [2.12.3] - 2026-10-21

### Added
- Section Intro: highlight chosen heading words. Enter word numbers in
  Content > Highlight Words (e.g. `2,3,4` or `2-4`) and pick Style > Heading >
  Highlight/Accent Color. Both start empty, so existing headings don't change.

## [2.12.2] - 2026-10-21

### Added
- Section Intro: Style > Eyebrow now has Border, Border Radius and Padding.
  The eyebrow text shrinks to fit its words, so the border wraps the text
  rather than the full width.

## [2.12.1] - 2026-10-20

### Added
- Product & Service Grid: Style > Content now has Border and Border Radius
  options, like Style > Card.

## [2.12.0] - 2026-10-20

### Added
- Updates from GitHub: sites are offered new versions on Dashboard > Updates
  like any other plugin, and the Plugins page shows "Enable auto-updates".
- Test channel: sites with `define( 'BBEA_UPDATE_CHANNEL', 'beta' );` in
  wp-config.php are also offered pre-release versions.
- Plugin header: Requires at least 6.5, Tested up to 7.1, Requires PHP 7.0,
  and an Update URI so WordPress.org never offers a different plugin with the
  same folder name.

## [2.11.0]

Last version before this repository.
