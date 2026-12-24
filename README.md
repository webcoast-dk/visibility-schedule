# Visibility Schedule

TYPO3 extension to hide or show records during any number of fixed periods, e.g. to take a menu page offline on 25, 26 and 31 December. It extends the start and end time of TYPO3, which only allow a single period.

No cron job or scheduler task is needed: like the start and end time, the schedule is checked when records are loaded.

- [Requirements and installation](#requirements-and-installation)
- [Enable tables](#enable-tables)
- [For editors](#for-editors)
- [Where the schedule applies](#where-the-schedule-applies)
- [For developers](#for-developers)
- [Tests](#tests)

## Requirements and installation

TYPO3 13.4 or 14.3 and PHP 8.2 or newer, in Composer mode.

The extension is not published yet. Until then, add it as a [path repository](https://getcomposer.org/doc/05-repositories.md#path):

```json
{
    "repositories": [
        {"type": "path", "url": "packages/*"}
    ]
}
```

```bash
composer require webcoast/visibility-schedule:@dev
```

## Enable tables

No table is enabled by default. Enable the tables you need in `Configuration/TCA/Overrides/<table>.php` of your site package:

```php
\WEBcoast\VisibilitySchedule\VisibilitySchedule::enable('tt_content');
```

This works for `pages`, `tt_content` and tables of other extensions. The fields are only added to enabled tables. They are placed in their own palette, directly after the palette with the start and end time, or at the end of the "Access" tab, if there is no such palette.

Update the database and flush the caches afterwards:

```bash
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
```

Editors, who are not administrators, need these permissions in their user group:

- the fields "Behaviour" and "Periods" of each enabled table (allowed exclude fields)
- the table "Period" (`tx_visibilityschedule_period`), for listing and modifying

## For editors

### Create a schedule

Open the "Access" tab of a record, choose the behaviour and add one or more periods:

| Behaviour | Effect |
|---|---|
| Hide during these periods (default) | The record is hidden during the periods and visible the rest of the time. |
| Show only during these periods | The record is visible during the periods and hidden the rest of the time, also after the last period. |

- A record without periods is not affected, regardless of the behaviour.
- "From" is included, "To" is not. The period ends exactly at the given time.
- Leave "From" or "To" empty for a period without start or end.
- Periods are fixed dates. They are not repeated every year.
- Translations always use the schedule of the default language.

To hide a page on 25, 26 and 31 December, choose "Hide during these periods" and add two periods:

| From | To |
|---|---|
| 2026-12-25 00:00 | 2026-12-27 00:00 |
| 2026-12-31 00:00 | 2027-01-01 00:00 |

The schedule can only hide records. A record, which is hidden by another setting, e.g. the "hidden" field or the start and end time, stays hidden.

Subpages of a hidden page can still be opened, unless "Extend to Subpages" is enabled for the page.

### Warnings

After saving, a yellow message above the form points out periods, which

- overlap,
- have no effect, because they do not end after they start,
- have no dates and are therefore always active.

The record is saved in any case.

### Icons and page module

Records with a schedule use the same icon overlays as records with a start or end time:

| Overlay | Meaning |
|---|---|
| Red clock | Currently hidden by the schedule |
| White clock | Currently visible, but the schedule will hide the record later |

The tooltip of the icon explains the state, e.g. "Hidden by the visibility schedule until 2026-12-27 00:00". If the record is also hidden for another reason, the overlay of that reason is shown.

In the page module, the footer of content elements shows the same information. Currently hidden elements are half-opaque and follow the option "Show hidden content elements".

### Preview

If you are logged in to the backend and have access to a page, you can open it in the frontend, even if it is hidden by its schedule. A message on the page tells you, that visitors can not see it.

Only the page itself is previewed. It is still missing in menus, and content elements hidden by their own schedule are not shown.

Use the admin panel (extension `typo3/cms-adminpanel`) to check other dates or to ignore the schedule:

| Option in the admin panel | Effect |
|---|---|
| Simulate time | Shows the website as it will be at this time, including all schedules. |
| Ignore start and end time | Also ignores the schedule. Hidden pages appear in menus and hidden content is shown. |
| Show hidden pages, Show hidden records | No effect on the schedule. These options only refer to the "hidden" field. |

## Where the schedule applies

In the frontend, the schedule is respected by

- the query builder, including joined tables and aliases,
- `CONTENT`, `RECORDS` and menus,
- Extbase queries,
- direct access to pages.

Cached pages expire, when the next period of any record starts or ends. Other caches, e.g. those of extensions or a reverse proxy, are not adjusted.

The schedule is **not** applied to

- raw SQL queries and queries, which remove all restrictions,
- queries in the backend, so editors still find all records,
- query builder queries on the command line, unless this is enabled (see below),
- workspace previews. The icons in a workspace show the state of the live version.

## For developers

### Command line

Commands also get records, which are currently hidden by their schedule. To apply the schedule to query builder queries on the command line, enable `applyOnCli` in the extension configuration:

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['visibility_schedule']['applyOnCli'] = '1';
```

### Ignore the schedule in a query

Query builder:

```php
use WEBcoast\VisibilitySchedule\Database\Query\Restriction\VisibilityScheduleRestriction;

$queryBuilder->getRestrictions()->removeByType(VisibilityScheduleRestriction::class);
```

Extbase:

```php
$query->getQuerySettings()
    ->setIgnoreEnableFields(true)
    ->setEnableFieldsToBeIgnored(['visibility_schedule']);
```

### Preview message

Use TypoScript to replace or remove the message on previewed pages:

```typoscript
# Your own message
config.message_preview = <div class="my-preview">Preview</div>

# No message
config.disablePreviewNotification = 1
```

## Tests

```bash
composer install
composer test:unit
composer test:functional   # uses SQLite
```

## License

GPL-2.0-or-later, the same license as TYPO3. See [LICENSE.md](LICENSE.md).
