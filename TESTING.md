# Validation

## Version 0.5.1 template validation

Passed: **23 integration tests, 71 assertions** on the isolated Moodle 4.5.14+ environment. Added coverage checks the ten-column snapshots for additions and removals, configured field mappings, director-based inclusion when staff enrollment omits Phishing, immutable recorded values, and legacy snapshots with uncaptured fields left blank.

The supplied CSV's ten headers were compared exactly, including capitalization and order. The localhost Moodle 4.5.15+ plugin upgrade succeeded. A generated XLSX was reopened with Moodle's bundled spreadsheet library and all ten headers and fictional account values matched, including configured profile mappings, training group, company sector, pipe-separated enrollment, and cohort ID number. Outgoing email remained disabled.

## Version 0.5.0 regression baseline

Passed: **21 integration tests, 66 assertions** on Moodle 4.5.14+, PHP 8.3.36, MariaDB 10.11.16, Windows.

The suite used an isolated test database with email delivery disabled. It exercised account/profile creation, cohort membership, standard password-email preferences, company authorization, duplicate rollback, complete-profile selection and ties, both score-account domains, director phishing eligibility, cross-company batch aggregation, batch rollover and retention, suspension, manual resolution, queued-request recovery, and upgrade preservation/schema parity.

Run from a configured Moodle PHPUnit installation:

```sh
php vendor/bin/phpunit -c phpunit.xml mod/clientspreadsheet/tests/automation_test.php
```

PHP syntax checks and static plugin-language-string checks also passed.

## Local browser acceptance testing

Passed in Chrome against the local Moodle 4.5.15+ installation, using a separate fictional company, cohort, course, and users. Outgoing email remained disabled throughout.

- Director-facing console displayed centered with the Add and remove users heading; score accounts were excluded and admin history controls were absent.
- Manual submission and CSV upload created Staff and Director accounts. Database checks confirmed the most common company profile, optional department value, custom fields, cohort membership, and standard password-email preferences. No site administrator access was granted.
- Removal suspended the fictional account without deleting its history.
- Admin history displayed stacked user additions, user deletions, phishing additions, and phishing deletions.
- Both phishing XLSX files downloaded successfully. Their contents matched three additions and one removal, with the expected five columns.
- Completing both batches displayed their 30-day archive deadlines. A subsequent browser submission created a new one-row additions batch while the completed three-row batch remained unchanged.

This browser run does not verify the Moodle 5.2 theme, actual email delivery, elapsed retention cleanup, or the phishing provider's import format.

Before enabling on the live site:

- Select the actual custom profile fields and exact Director/Staff/Phishing values in the plugin's admin settings. Lock the employee-status field against client edits.
- Verify the centered table, forms, dialogs, and Upload History on the site's Moodle 5.2 theme. The markup follows [Moodle's Bootstrap 5 migration guidance](https://moodledev.io/docs/5.2/guides/bs5migration); this runtime test installation was Moodle 4.5.
- Verify welcome/password and staff notification delivery through the site's mail configuration and cron.
- Confirm the provider accepts the template-aligned XLSX export in its import interface. Version 0.5.1 uses the supplied CSV's ten headers and pipe-separated enrollment selections.

Automation starts disabled. Existing requests are never automatically replayed during upgrade. Removed accounts are suspended and their training history retained.
