# Visibility Schedule

TYPO3 extension to hide or show records during any number of fixed date ranges, without a cron job.

> **Work in progress:** the complete documentation is still missing.

## Enable a table

No table is enabled by default. Enable the tables you need in `Configuration/TCA/Overrides/<table>.php` of your site package:

```php
\WEBcoast\VisibilitySchedule\VisibilitySchedule::enable('tt_content');
```

Flush the caches and update the database schema afterwards. Editors need access to the fields and to the table `tx_visibilityschedule_period`.

## Where the schedule applies

In the frontend, the schedule is respected by

- the query builder, including joined tables and aliases,
- `CONTENT`, `RECORDS`, menus and Extbase queries,
- direct access to pages, and their subpages, if "Extend to Subpages" is enabled.

Cached pages expire, when the next period of any record starts or ends.

The schedule can only hide records. It never shows records, which are hidden by other settings.

It is not applied to

- raw SQL queries and queries, which remove all restrictions,
- query builder queries in the backend, so editors still find all records,
- query builder queries on the command line, unless `applyOnCli` is enabled in the extension configuration,
- Extbase queries in the backend, which respect the enable fields,
- workspace previews.

To ignore the schedule in a single query, remove `VisibilityScheduleRestriction` from the restrictions, or add `visibility_schedule` to the ignored enable fields in Extbase.

## Icons in the backend

Record icons in the page tree, lists and the page module use the same overlays as for the start and end time:

| Overlay | Meaning |
|---|---|
| Red clock (`overlay-endtime`) | Currently hidden by the schedule |
| White clock (`overlay-scheduled`) | Currently visible, but the schedule will hide the record later |

The tooltip of the icon explains the state, e.g. "Hidden by the visibility schedule until 2026-12-27 00:00".

In the page module, the state is also shown in the footer of content elements, and currently hidden elements are displayed in the same way as elements outside their start and end time. This includes the option "Show hidden content elements".

Other reasons, why a record is not visible, e.g. the "hidden" field, take precedence. In workspaces, the icons show the state of the live version.

## Preview

Backend users with access to a page can always open it in the frontend, even if it is hidden by its schedule at the current or simulated time. A message on the page explains, that visitors can not see it. Set `config.message_preview` to use your own message, or `config.disablePreviewNotification = 1` to remove it.

Only the requested page is shown. Menus and content respect the schedule at the simulated time, and other restrictions, e.g. start and end time, still apply.

## Tests

```bash
composer install
composer test:unit
composer test:functional   # uses SQLite
```
