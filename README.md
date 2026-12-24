# Visibility Schedule

TYPO3 extension to hide or show records during any number of fixed date ranges, without a cron job.

> **Work in progress:** backend icons, support for previews and the complete documentation are still missing.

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

## Tests

```bash
composer install
composer test:unit
composer test:functional   # uses SQLite
```
