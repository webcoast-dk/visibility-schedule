# Visibility Schedule

TYPO3 extension to hide or show records during any number of fixed date ranges, without a cron job.

> **Work in progress:** the backend form and the data model exist, but the schedule does not affect the frontend yet.

## Enable a table

No table is enabled by default. Enable the tables you need in `Configuration/TCA/Overrides/<table>.php` of your site package:

```php
\WEBcoast\VisibilitySchedule\VisibilitySchedule::enable('tt_content');
```

Flush the caches and update the database schema afterwards. Editors need access to the fields and to the table `tx_visibilityschedule_period`.

## Tests

```bash
composer install
composer test:unit
composer test:functional   # uses SQLite
```
