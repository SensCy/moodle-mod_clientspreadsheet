# Version 0.5.0 validation

Passed: **21 integration tests, 66 assertions** on Moodle 4.5.14+, PHP 8.3.36, MariaDB 10.11.16, Windows.

The suite used an isolated test database with email delivery disabled. It exercised account/profile creation, cohort membership, standard password-email preferences, company authorization, duplicate rollback, complete-profile selection and ties, both score-account domains, director phishing eligibility, cross-company batch aggregation, batch rollover and retention, suspension, manual resolution, queued-request recovery, and upgrade preservation/schema parity.

Run from a configured Moodle PHPUnit installation:

```sh
php vendor/bin/phpunit -c phpunit.xml mod/clientspreadsheet/tests/automation_test.php
```

PHP syntax checks and static plugin-language-string checks also passed.

Before enabling on the live site:

- Select the actual custom profile fields and exact Director/Staff/Phishing values in the plugin's admin settings. Lock the employee-status field against client edits.
- Verify the centered table, forms, dialogs, and Upload History on the site's Moodle 5.2 theme. The markup follows [Moodle's Bootstrap 5 migration guidance](https://moodledev.io/docs/5.2/guides/bs5migration); this runtime test installation was Moodle 4.5.
- Verify welcome/password and staff notification delivery through the site's mail configuration and cron.
- Align the XLSX export with the phishing provider's sample spreadsheet. The sample has not yet been supplied; current columns are First name, Last name, Email, Company, Employee status.

Automation starts disabled. Existing requests are never automatically replayed during upgrade. Removed accounts are suspended and their training history retained.
