# When this code can be removed

Checked locally on 2026-12-04 against the installed packages:

| Package | Version |
| --- | --- |
| helsingborg-stad/municipio | 7.67.21 |
| styleguide bundled in that theme | 3.36.14 |
| helsingborg-stad/modularity-recommend | 4.2.6 |
| helsingborg-stad/modularity-frontend-form | 0.84.18 |
| helsingborg-stad/api-event-manager-integration | 3.1.12 |

Temporary upstream bugs are also tracked in [upstream-shims.md](upstream-shims.md). This file includes those, plus site behaviour that is not an upstream bug.

Two pieces were deleted after this check, because the installed packages already do the job and the local site still behaved the same without them:

- The preloaded `AcfModuleMigrationHandler`. The theme class casts `update_field()` to bool. A rolled-back call returned `true` from the theme file. `wp eslov migrate modularity-upgrade --dry-run --network` still skipped the eight active sites, all already at Modularity database version 8.
- `source/sass/components/accordion.scss`. Styleguide sets `outline-offset: -2px` on the accordion summary. After a rebuild, the blue focus ring was still visible on the gymnasienämndens kallelser page, including inside `.c-card__paint-container`.

Nothing else in the lists below is removable on this install.

## Remove on a package upgrade

| Code | Remove when | Still needed because |
| --- | --- | --- |
| `CustomCssCapability` | `allowCustomCssEditing()` no longer type-hints `$capability` as `string` | Installed method still requires `string`. A null submenu capability blanks wp-admin. |
| `JobPostingEthicsPolicyShim` | Municipio is 7.76.23 or newer | Installed `setEthicsPolicy()` still passes null to `wpautop`. |
| `FilteredContentEmptyParagraphs` | `getFilteredContent()` strips empty paragraphs after `the_excerpt` | It still strips them only before `the_excerpt`. Not fixed as of Municipio 7.92.18 either. |
| `hero-slider-alt-marker.scss` | Municipio is 7.70.2 or newer | `a11y.scss` still sets `position: relative` on the missing-alt wrapper, which collapses logged-in hero photos. |
| `EventFormNoPastDates` | modularity-frontend-form#163 and api-event-manager#161 are both deployed | Date min/max is still ignored, and occasion fields still have no `min_date`. |
| `RecommendRekAiFields` | modularity-recommend includes [PR 30](https://github.com/helsingborg-stad/modularity-recommend/pull/30) and `field_628c958c693a9` has an empty wrapper class | Installed 4.2.6 still sets that class to `hidden`. |
| `ManualInputLinkNormalize` | Modularity turns ACF link arrays into URL strings before the manual-input views, or the components accept the array | Views still pass `$input['link']` to `href`. An array still fatals in `parse_url()`. |
| `event-cards.scss` | Event index cards render `c-card__paint-container`, or the Gutenberg event integration replaces the `mod-event` index | React cards still skip the paint container, so inset padding never applies. |
| `FilesListFileLinks` | `FilesList::formatBytes()` accepts an integer, and the theme file partial renders the title as a link rather than an `h2` | `formatBytes()` still returns `0 B` unless the size is a float. The title override is also how Eslöv wants the list to read. |
| `NestedModularityShortcodes` | Municipio stops stripping `[modularity]` from text modules and from the manual-input WYSIWYG, or those shortcodes are migrated into real placements | Both strip hooks are still in place. |

## Eslöv behaviour, until Municipio has the same feature

These replace LTS `municipio-extended`. They are not waiting on a known release.

| Code | Remove when |
| --- | --- |
| `ChildPageLinksBelowTitle`, `TaxonomyTaglist`, `SingularTaxonomyCustomizer`, `TermRedirectToField` | Core singular templates place child links and taxonomy chips the same way, including the term colour bar and `redirect_to`. |
| `ModPostsTaxonomyFiltering` and `ModPostsFilteringFields` | Editors can store the same multi-row AND / NOT IN taxonomy filter on `mod-posts` without the Eslöv repeater. Treat as permanent until then. |
| `ModPostsHideTermIcons` and `PostObjectWithoutIcon` | Municipio can hide term icons, and `BackwardsCompatiblePostObject` no longer prefers `legacyPost->commentCount` over the view data. |
| `posts-slider-segments.scss` | Styleguide stops setting `--c-segment--min-height-card: 560px` on every segment inside `.c-slider`. It still sets that on `.c-slider .c-segment--card`. |
| `SectionModuleWysiwyg` | Split, featured, and card Text fields are WYSIWYG with the full toolbar. Upstream still ships textarea for split/card. Treat as permanent editor policy until then. |
| `SectionModuleGap` | Core has an equivalent of LTS "Remove spacing below" that reads the imported meta key. |
| `TopSidebarLayout` and `views/partials/sidebar.blade.php` | Core gives `top-sidebar` the secondary band, vertical padding, and module-title spacing. |
| `mod-navigation` (module, fields, views) | A core module covers children, menu, and manual sources with the same layouts. New static grids can already use `mod-quick-links`. |
| `Questions` module | Rek.ai questions are shown by a core module. |
| `Search`, `SearchRekaiTips`, `QuickSearchRekaiQuestions`, `SearchEventNextDate`, `ExcludePastEventsFromSearch` | Core search has `/sok/`, Rek.ai tips, the next event date on a hit, and drops passed events from the index. |
| `CustomerFeedback` and `CustomerFeedbackSettings` | Core can hide the feedback form on the front page, selected posts, and archives. |
| `HideInternalCategoriesFromPublicForm` | The public form can omit terms marked hidden. |
| `ExcludeUploadMimeTypes` | The disallowed mime types are rejected by core or by a deployment setting. |
| `RemoveAccessibilityPrintItem` | The accessibility menu has a setting for the print item. |
| `RevisionNotificationRecipients` | Revisionary can limit "revision submitted" mail to selected users. |
| `ImageContainerQueries` | Core image sizes already aim at about 1.5x density. |
| `TableLayout` and `TimelineActiveStep` | The local table and dated-timeline behaviour exist upstream. |
| `SectionStartPageLink`, `PageSectionStartField`, `PageNavigationDescriptionField` | Core page settings cover the section-start link and the navigation description. |

## Site policy that stays

| Code | Why it stays |
| --- | --- |
| `Config` | Plugin bootstrap and ongoing preferences. |
| `ContentSecurityPolicy` | Mediaflow and Font Awesome hosts for this municipality. |
| `Smtp` | Outbound mail. Credentials stay in env constants. |
| `MatomoTracking` and `MatomoTrackingFields` | This site's analytics snippet and consent. |
| `BrandedBorder` | Polka border on plus.eslov.se. Legacy theme mods already hold the settings. |
| `BrandPaletteOverride` and `BrandPaletteFields` | Page-tree palettes. |
| `ModularityColumnWidth` | Imported layouts have an empty `columnWidth`. Display still needs `o-grid-12@md`. |
| `slider-arrows.scss` and `SiteScripts` slider state | Arrows sit on the slider edge, and end arrows disable. Styleguide has no inset token and no disable logic for these buttons. |
| `search-forms.scss`, `header-buttons.scss`, `article-taglist.scss`, `legacy-color-aliases.scss`, `one-page-template.scss`, `drawer-nav.scss`, `pagination.scss`, `segment-padding.scss` | Visual choices for this site. Tokens and one-time migrations already ran. The CSS is what keeps the look. |
| `Templates` | Plugin Blade overrides (`sidebar`, search forms, grid, taglist, child buttons, timeline, table). Remove a single view only when the matching class above goes. |
| Frozen `Cli/Migrate` and `Migration` | Record of the cutover. Do not add commands, and do not delete the suite to tidy the plugin. |

`ExternalContent` review classes are not registered in `App.php`. They stay in the repo unused.
