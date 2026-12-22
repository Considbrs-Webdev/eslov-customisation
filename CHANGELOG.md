# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.7.3] - 2026-12-22

### Fixed

- Built-in field icons, such as the arrow in select fields, load again. The Content Security Policy blocked them.

## [1.7.2] - 2026-12-21

### Fixed

- The header menu button stays inside the striped site border on smaller screens. The header row was as wide as the viewport, so it ignored the padding that draws the border.

## [1.7.1] - 2026-12-18

### Fixed

- Browsers that kept a public page from before the 11 December deploy now pick up the new hashed CSS within two minutes, while nginx keeps caching the HTML.
- Accordion, table and card styles load again for browsers that cached the old component CSS. The stable component and utility stylesheet URLs get `eslov_css=20261218` until 18 January 2027.

## [1.7.0] - 2026-12-10

### Added

- The design tool can set the base font size to 20px (Extra stor), above the previous maximum of 18px.

## [1.6.2] - 2026-12-10

### Fixed

- Videos inside a manual-input accordion stay within the accordion and keep their aspect ratio. WordPress was printing the file's pixel width, which stretched the row and clipped the text.

## [1.6.1] - 2026-12-07

### Fixed

- Search hit cards are styled on every sub-site. The hit markup lives in a template element, so the card and group styles were skipped unless some other card was already on the page.

## [1.6.0] - 2026-12-07

### Added

- Rek.ai search tips show in the Typesense search slot. The area stays hidden until Rek.ai returns predictions.
- Approved Rek.ai questions show in the quick search dropdown, and inside the search suggestion box under a short list of page links.
- Navigation modules in the buttons format can show Rek.ai recommendations as extra buttons. Editorial links stay in place. Recommendations can be limited to a section, chosen branches, or the whole site.

### Changed

- Rek.ai search suggestions replace the previous list instead of being appended, and the list is styled as a tinted card.
- Search suggestions line up with the result list: page links are labelled Sidor, questions sit below a divider, and both groups use the same inset and spacing as the hits.
- Search suggestions stay shorter on a phone, and they stay still when the field loses focus instead of flashing.

### Fixed

- Hero slider photos stay visible for logged-in editors. The missing-alt marker was collapsing the image to zero height.
- File lists show the size of files stored off the local disk, instead of 0 B.
- The Recommend module shows its Rek.ai source fields again until Municipio ships the upstream fix.

### Removed

- Word and PowerPoint are no longer offered in the media library upload list.
- Modularity upgrade no longer preloads a copy of `AcfModuleMigrationHandler`. The theme already casts migrator results to bool.
- Accordion focus ring override. The styleguide draws an inset outline on the item summary, and that ring stays visible.

## [1.5.0] - 2026-11-26

### Added

- Administrators can choose who is e-mailed when a revision is submitted, with a checkbox on each user's profile. Until someone is selected, Revisionary keeps notifying all administrators and editors.

## [1.4.1] - 2026-11-26

### Fixed

- Hero search field has side margins on mobile instead of touching the screen edges.
- SMTP: use plain, unauthenticated SMTP (no STARTTLS) when `SMTP_USERNAME` is empty, so local catchers like MailPit work.

## [1.4.0] - 2026-11-25

### Added

- Questions and answers module shows Rek.ai questions that are already approved in the dashboard.

### Fixed

- One-page leads no longer get an empty paragraph above and below the ingress. `wpautop` was wrapping the block comments around an already marked `<p class="lead">`, and those wrappers survived as blank paragraphs.
- A job page loads when the posting has no ethics policy. The theme sent an empty value through `wpautop` and the page stopped.

## [1.3.2] - 2026-11-24

### Added

- Page navigation descriptions can be edited again in Gutenberg and Classic.

### Changed

- Removed the Municipio term cache shim; upstream keeps icon and colour term caches separate as of Municipio 7.54.15.

## [1.3.1] - 2026-11-13

### Fixed

- Job lists and table modules show cell styling again. The table override now matches the current component classes.

## [1.3.0] - 2026-11-05

### Added

- Event place cards show the extra location details, such as a room or other note, under the address.

### Fixed

- Related events on an event page render again after the theme started passing them as a finished block.
- Passed events no longer appear in search. An event whose latest start date has passed is left out of the search index, and one that was already indexed is removed within about an hour. The event stays published.

## [1.2.1] - 2026-10-28

### Fixed

- The next event date shown in search hits now uses the site's configured date format instead of a fixed format.

## [1.2.0] - 2026-10-28

### Added

- Search hits for events now show the event's next upcoming date and time, written like on the event page (`2026-10-30 11:11 - 11:22`), instead of the post date. The value is set when the event is indexed.

### Fixed

- Component view overrides from this plugin are now picked up reliably, because they are registered later than other view paths.

## [1.1.4] - 2026-10-26

### Fixed

- The public event form no longer accepts dates in the past. The date inputs now have a minimum of today, and past dates are also rejected on the server. Editors in the admin can still edit past events.

## [1.1.3] - 2026-10-21

### Fixed

- The WordPress admin no longer stops after the menu when a submenu has no capability.

## [1.1.2] - 2026-10-21

### Fixed

- Grid pages include the document head after the layout sections are defined, together with component assets, so styles and scripts for that template load with the page.

## [1.1.0] - 2026-10-04

### Changed

- Search now lives at `/sok/` (old `/?s=` links redirect with a temporary 302), so search results can be cached. Flush permalinks after deploying.
- The search page is cached by nginx for 20 minutes (`X-Accel-Expires`) instead of the default 12 hours.
- Canonical, Open Graph and JSON-LD URLs for search point at `/sok/` instead of `/search/`.

## [1.0.3] - 2026-09-30

### Fixed

- Tree navigation is more compact on mobile, with a small image beside the heading and tighter spacing. All child links remain visible.

## [1.0.2] - 2026-09-30

### Fixed

- Mediaflow requests are no longer blocked by CSP; shared rules for Mediaflow and Font Awesome apply to all sites where the plugin is active.

## [1.0.1] - 2026-09-29

### Changed

- Images are sharper thanks to earlier container query breakpoints.
- Downstream event review is disabled because events are now reviewed at the source.
- The Composer package is now named `considbrs-webdev/eslov-customisation` (previously `municipio-se/eslov-customisation`) following the repository ownership change. Update the name in `composer.local.json` if installing via Composer.

## [1.0.0] - 2026-09-29

### Added

- Initial production release for the standardized Municipio deployment.
- One-time WP-CLI migrations for legacy content, modules, options, fonts, design tokens, and section text.
- Runtime shims for site behaviour that stays after migration, including navigation, posts filtering, section layout, Matomo consent, SMTP, and subsite import review.
