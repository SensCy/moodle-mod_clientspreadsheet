# Add and remove users for Moodle

`mod_clientspreadsheet` lets company directors manage portal users through a manual form or CSV/XLSX upload. Version 0.5.1 adds template-aligned phishing exports to the account automation and separate phishing work batches.

## Setup

1. Install this repository's files into `mod/clientspreadsheet` and run Moodle's upgrade from Site administration → Notifications. Back up the site/database before upgrading.
2. Under Site administration → Plugins → Activity modules → Client spreadsheet, select the custom fields for employee status, company, and director phishing enrollment. Company can alternatively use Moodle's Institution field. If you have a separate company-email custom field, select it too.
3. Set the exact Director, Staff, and Phishing option values. The employee-status field must be locked against client profile edits. Each company director must belong to exactly one company cohort; mixed-company or ambiguous cohorts require review.
4. Enable automatic account management after checking those mappings. Automation starts disabled. Historical requests stay manual and will never create/suspend accounts automatically.
5. Keep the existing activity notification email. Moodle cron must run regularly for new-account emails, interrupted queued requests, and retention cleanup. Validate SMTP/password-email delivery on staging.
6. Existing course/activity titles matching “Request Adding a New User” are renamed to “Add and remove users” during upgrade. Other custom titles can be changed in course/activity settings.

## Account additions

Enter first name, last name, and email. Admin maps to the configured Director employee status; Member/Staff maps to Staff. Bulk files accept an optional `role` column (`member`, `staff`, `admin`, or `director`); blank defaults to Staff.

The plugin selects the most common **complete** profile among active users of the matching employee status in the requester's company and cohort. It copies all stored custom profile values (including optional fields and multicheckbox selections) and standard optional profile fields: institution, department, city, country, timezone, language, phones, address, URL, and description. Company-email identity is replaced with the new email through the selected mapping. Names, main email, and username use the new user's identity; passwords, sessions, user IDs, personal name variants, and Moodle role assignments are never copied. Client Admin does not grant Moodle site administrator privileges.

Accounts ending in `@senscyscore.com` or `@sentiscore.com`, suspended/deleted accounts, guests, and Moodle site admins are excluded from templates. A tie between different template profiles, no matching template, required/unique fields that cannot be copied, or embedded profile files sends the request to staff review. Hidden password-type profile fields are not cloned.

New accounts join the company cohort using Moodle's cohort API. Their creation event is emitted after custom fields and cohort membership are saved, allowing existing enrollment observers to process the profile. Existing attribute/cohort enrollment rules still determine course access. Moodle's standard password-generation cron task sends individual account emails and requires a password change at first login.

Duplicate emails/usernames are rejected across the site. Each bulk request (maximum 500 users) is atomic: either all users, memberships, and phishing rows are saved, or none are. Reprocessing a successful request has no effect. Staff can retry failed requests from Upload History after resolving the issue.

If a request must be handled or declined manually, finish any Moodle/phishing work separately and select **Mark handled outside automation**. That archives the exception without creating users or phishing rows and prevents later replay.

## Account removals

Confirmed removals suspend the Moodle account, end its sessions, and retain its cohort membership and training history. They do not permanently erase accounts or their training records. Self-removal, score accounts, site admins, the last director, cross-company targets, and users with multiple cohorts are protected. Restoration can be performed through Moodle's user administration.

Phishing removal is queued when the company director enables phishing or the removed user's own enrollment field still contains Phishing, covering accounts added before a director disabled that option.

## Phishing work and Upload History

If an active company director's configured enrollment field contains the complete Phishing option, every new account/removal also adds an immutable identity snapshot to the corresponding phishing batch. This plugin does not call a phishing provider API.

Upload History is site-admin-only and stacks:

1. User additions (10 requests per page).
2. User deletions (10 requests per page).
3. Phishing additions (current batch first, then completed batches).
4. Phishing deletions (current batch first, then completed batches).

Phishing batches combine all companies and activities. Download the running XLSX, apply its changes in the phishing tool, then mark the batch complete. Its contents are frozen; later requests go into a new batch. If new rows arrived since the admin page loaded, completion is rejected until the updated batch is reviewed/downloaded. Completed batches and their snapshots are purged after 30 days; pending batches are retained. Moodle request history uses the activity's existing completed-request retention setting.

Both XLSX downloads use the supplied New User CSV template's exact column order: `username`, `Email`, `firstname`, `lastname`, `profile_field_employee_status`, `profile_field_company`, `profile_field_training_group`, `profile_field_companysector`, `profile_field_enrollment`, `cohort1`. Status, company and enrollment use the configured profile-field selectors; training group and company sector use the `training_group` and `companysector` shortnames. Enrollment selections are separated by `|`. Cohort uses its ID number, falling back to its name when no ID number exists. Each row records the actual added or removed user's values, not the director's identity. Director enrollment determines inclusion for the whole company cohort; existing users are not retroactively queued.

All cells are written as Excel strings, avoiding formula interpretation. Snapshots made before 0.5.1 retain their recorded identity/status/company values; newly introduced columns remain blank because those historical values were not captured. No live profile lookup changes archived downloads.

## Layout and compatibility

The user console is centered with responsive table overflow. Form selects, accessibility labels, and modal controls support Bootstrap 4/5 theme conventions. The database and account APIs are Moodle APIs shared with newer versions. Automated integration validation is performed against the available Moodle 4.5 test installation; visual verification on the target Moodle 5.2 theme is still required.

## Tests

Install this module in a Moodle PHPUnit environment, initialize it using `php admin/tool/phpunit/cli/init.php --disable-composer`, then run:

```sh
vendor/bin/phpunit mod/clientspreadsheet/tests/automation_test.php
```

Coverage includes profile copying, cohort assignment, password-email queueing, director vs site-admin privileges, duplicate rollback, history protection, excluded score domains, company boundaries, modal template choice and ties, phishing eligibility, batch rollover/retention, stale completion, and suspension.
