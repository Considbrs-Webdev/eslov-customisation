# Upstream shims (temporary fixes)

Workarounds in **eslov-customisation** that exist because upstream Municipio, Modularity, or another package is missing a fix. They are not permanent site policy.

Same tracking as Piteå's `pitea-customisation/docs/upstream-shims.md`.

When you add a shim:

1. Pick a stable **`id`** (kebab-case, e.g. `municipio-custom-css-cap-null`).
2. Add **`@upstream-shim id=…`** on the class or method (see [Comment format](#comment-format)).
3. Add a row to the [registry](#registry) below.
4. Run `./scripts/list-upstream-shims.sh` and confirm the id appears in code and in this file.

When upstream ships the fix:

1. Follow **Verify removal** for that id.
2. Delete the shim code and its `App.php` registration if the whole class goes away.
3. Remove the registry row and any `@upstream-shim` tags.
4. Re-run `./scripts/list-upstream-shims.sh`.

---

## Comment format

Use a **class or method docblock**. These tags are for humans and `./scripts/list-upstream-shims.sh`.

```php
/**
 * Short summary of what this shim does.
 *
 * @upstream-shim id=municipio-custom-css-cap-null
 * @upstream-repo municipio (library/Customizer/CustomCssCapabilities.php)
 * @upstream-broken What the upstream code does wrong, and the call that hits it.
 * @upstream-fix-needed What upstream should change.
 * @remove-when Version or grep check that means this class can be deleted.
 * @verify-removal How to confirm the site still works after deletion.
 */
```

Add **`@upstream-fixed-in`** (`municipio@7.71.0` or a commit) once a release actually contains the fix.

---

## Registry

Status: **`open`** = still needed · **`watch`** = upstream fix exists; confirm the deployed version · **`pr-open`** = waiting on merge

Checked 2026-12-04 against the installed packages (Municipio 7.67.21, styleguide 3.36.14, modularity-recommend 4.2.6, modularity-frontend-form 0.84.18). None of the rows below can be deleted on this install. Site features that are not upstream bugs are listed in [customisation-lifespan.md](customisation-lifespan.md).

| id | Status | Location | Upstream | What is broken | Fix needed in core | Remove when | Verify removal |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `municipio-custom-css-cap-null` | open | `source/php/Customisations/CustomCssCapability.php` | Municipio `CustomCssCapabilities::allowCustomCssEditing()` | Argument 2 is type-hinted `string`. `wp-admin/menu-header.php` calls `current_user_can()` on each submenu capability. A null capability reaches `map_meta_cap` and the TypeError blanks wp-admin after the menu. Introduced in `e6e1476bb6` (2026-08-31). Installed 7.67.21 still type-hints `string`. | Accept null (`mixed` or `?string`) and return the original capabilities unless the value is `edit_css`. | Deployed theme method no longer type-hints `$capability` as `string`. Grep `library/Customizer/CustomCssCapabilities.php`. Delete this class and its `App.php` line. | Main site `plugins.php` renders its body. PHP log has no `CustomCssCapabilities` TypeError. |
| `municipio-jobposting-null-ethics-policy` | open | `source/php/Customisations/JobPostingEthicsPolicyShim.php` | Municipio `SingularJobPosting::setEthicsPolicy()` | Passes null to `wpautop` when the job has no ethics policy. `WpService` rejects null and the singular dies. Fixed upstream in 7.76.23 ([Municipio#2363](https://github.com/helsingborg-stad/Municipio/pull/2363)). Installed 7.67.21 still calls `wpautop` on the null value. | Skip `wpautop` when ethicsPolicy is empty. | Municipio 7.76.23 or newer is installed. | Open a `lediga-jobb` single whose schema has no ethicsPolicy. The page renders. |
| `municipio-one-page-lead-empty-paragraphs` | open | `source/php/Customisations/FilteredContentEmptyParagraphs.php` | Municipio `PostObjectWithFilteredContent::getFilteredContent()` | `removeEmptyPTag` runs before `the_excerpt`. `wpautop` then wraps leftover block comments, and empty `<p></p>` remain around `<p class="lead">`. Still the case in 7.92.18, and in installed 7.67.21. | Strip paragraphs that contain only whitespace or HTML comments after `the_excerpt`. | That strip exists after `the_excerpt` in the deployed theme. | `/omsorg-stod/aldre/` has no empty `<p></p>` before or after `p.lead`. |
| `frontend-form-date-min-max` | open | `source/php/Customisations/EventFormNoPastDates.php` | modularity-frontend-form [#163](https://github.com/helsingborg-stad/modularity-frontend-form/issues/163), api-event-manager [#161](https://github.com/helsingborg-stad/api-event-manager/issues/161) | `DatePickerFieldMapper` passes `minDate` at top level, which the component-library `Field` ignores, so no `min` renders. `FieldValidationWithAcf` never checks `min_date`/`max_date`. Event occasion dates have no `min_date`. Past dates are accepted. Installed 0.84.18 still does this. | Render `min`/`max` as `Y-m-d` and validate the range server side (form). Set `min_date` on `date`/`untilDate` (api-event-manager). | Both issues released and deployed. Grep the three files named in the class docblock. Delete the class, its `App.php` line and the sv_SE string. | Event form step 4 inputs have `min` = today. Past dates rejected in the browser and by the REST endpoint. |
| `modularity-recommend-rekai-fields-hidden` | pr-open | `source/php/Customisations/RecommendRekAiFields.php` | modularity-recommend [#30](https://github.com/helsingborg-stad/modularity-recommend/pull/30) | The RekAI group wrapper class is `hidden`, so the editor never draws filter-from-current-page, URL level, include pages, exclude pages, or advanced options. The module still sends the saved values to Rek.ai. Installed 4.2.6 still sets `wrapper.class` to `hidden` on `field_628c958c693a9`. | Set that wrapper class to an empty string in the PHP and JSON field definitions. | [#30](https://github.com/helsingborg-stad/modularity-recommend/pull/30) is in the installed `helsingborg-stad/modularity-recommend`. Grep `source/php/AcfFields/php/recommended.php` for `field_628c958c693a9` and confirm the wrapper class is empty. Delete this class and its `App.php` line. | Open a Recommend module. Filter from current page, URL level, and include pages are visible. |
| `municipio-hero-slider-alt-marker` | open | `source/sass/components/hero-slider-alt-marker.scss` | Municipio `assets/source/sass/a11y.scss` | Logged-in missing-alt marker sets `position: relative` on a zero-height cover wrapper, so the hero photo's `height: 100%` resolves to 0. Fixed upstream in 7.70.2. Installed 7.67.21 still has the relative rule. | The marker must not become the containing block of a cover image. | `helsingborg-stad/municipio` in composer.lock is >= 7.70.2. Delete this file and its `@use` in `site-overrides.scss`. Theme `style.css` Version 1.0 is not the package version. | Logged in, Medborgarhuset front page hero photos keep their height. The [!] marker stays on the photo. |

---

## Maintenance

```bash
cd wp-content/plugins/eslov-customisation
./scripts/list-upstream-shims.sh
```

When upgrading Municipio, grep this file for **`watch`** and **`pr-open`** rows and run **Verify removal** before deleting shims.

## Removed

- 2026-12-04, Municipio 7.67.21: removed the preloaded `AcfModuleMigrationHandler`. The theme copy already casts migrator results to `(bool)`, so `update_field()` returning an int meta id no longer throws. Local check: a rolled-back `migrateModuleFields()` returned `true` from the theme class, and `wp eslov migrate modularity-upgrade --dry-run --network` still skipped all eight active sites already at version 8. Archived sites still on version 5 are outside that command.
- 2026-12-04, styleguide 3.36.14: removed `source/sass/components/accordion.scss`. Upstream `details.c-accordion__item summary:focus-visible` sets `outline-offset: -2px`. On the gymnasienämndens kallelser page the blue ring stayed visible inside `contain: paint` and `.c-card__paint-container` after the override was rebuilt out of `site-overrides`.
- 2026-11-16, deployment 6.3.4 (Municipio 7.67.21): removed `MunicipioTermCacheFix` and the preloaded copy `source/php/Shim/Municipio/Helper/Term/Term.php`. The class had no `@upstream-shim` id. Upstream `Municipio\Helper\Term\Term` keeps icons and colours in separate static caches, `$termIconCache` and `$termColorCache`. That split has been in Municipio since 7.54.15.
