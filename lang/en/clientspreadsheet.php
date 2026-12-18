<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * English strings for the Client spreadsheet activity module.
 *
 * @package    mod_clientspreadsheet
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additionalvalueerrors'] = 'Additional rows have missing required values.';
$string['additionalrequesteditems'] = '{$a} more requested user(s)';
$string['activeusers'] = 'Active users';
$string['activeusersintro'] = 'Users in your cohort who are currently active.';
$string['activetablabel'] = 'Active ({$a})';
$string['adduser'] = '+ Add User';
$string['addusers'] = 'Add Users';
$string['addusersbutton'] = '+ Add Users';
$string['additionrequest'] = 'User addition';
$string['allroles'] = 'All roles';
$string['allusers'] = 'All Users';
$string['backtoactivity'] = 'Return to activity';
$string['bulkimportcsv'] = 'Bulk Import CSV';
$string['bulkimportcsvtab'] = 'Bulk Import (CSV)';
$string['bulkimporthelp'] = 'Upload a .csv or .xlsx file with email, first name, and last name columns. The optional role column accepts member/staff or admin/director; a blank role means staff.';
$string['client'] = 'Client';
$string['clientspreadsheet:addinstance'] = 'Add a Client spreadsheet activity';
$string['clientspreadsheet:manage'] = 'Manage Client spreadsheet submissions';
$string['clientspreadsheet:submit'] = 'Submit a Client spreadsheet';
$string['clientspreadsheet:view'] = 'View Client spreadsheet';
$string['clientspreadsheetname'] = 'Activity name';
$string['cleanupcompletedtask'] = 'Clean up completed Client spreadsheet submissions';
$string['cleanupcompletedtaskremoved'] = 'Removed {$a} completed Client spreadsheet request(s).';
$string['complete'] = 'Completed';
$string['completedretentiondays'] = 'Completed retention days';
$string['completedretentiondays_help'] = 'Completed submissions stay visible on the admin submissions page for this many days before Moodle cron removes the submission record and stored spreadsheet file.';
$string['completedretentiondayserror'] = 'Enter a number from 1 to 365.';
$string['confirmcompleteheading'] = 'Complete submission';
$string['confirmcompleteadditionmessage'] = 'Mark the user addition "{$a->filename}" as completed? It will stay in the submissions list for {$a->days} day(s), then Moodle cron will remove the stored spreadsheet.';
$string['confirmcompletemessage'] = 'Mark "{$a->filename}" as completed? It will stay in the submissions list for {$a->days} day(s), then Moodle cron will remove the stored spreadsheet.';
$string['confirmcompleteremovalmessage'] = 'Mark the user deletion for {$a->name} as completed? It will stay in the submissions list for {$a->days} day(s), then Moodle cron will remove it.';
$string['confirmremovalheading'] = 'Confirm user removal request';
$string['confirmremovalmessage'] = 'Remove {$a->name} ({$a->email}) from active portal access? With automation enabled, the account will be suspended and training history retained. Any required phishing removal is queued for staff.';
$string['coursemodulename'] = 'Client spreadsheet';
$string['currentuser'] = 'You';
$string['downloadcsvtemplate'] = 'Download CSV Template';
$string['downloadexample'] = 'Download example spreadsheet';
$string['duplicateheaders'] = 'Duplicate column headers found: {$a}.';
$string['emptyspreadsheet'] = 'The spreadsheet is empty.';
$string['examplespreadsheet'] = 'Example spreadsheet';
$string['examplevalue'] = 'Example value';
$string['filename'] = 'File';
$string['filereaderror'] = 'The spreadsheet could not be read: {$a}';
$string['invalidxml'] = 'The XLSX file contains invalid XML.';
$string['invalidemail'] = 'Enter a valid email address.';
$string['invalidrequesttype'] = 'Invalid request type.';
$string['invalidrole'] = 'Choose a valid role.';
$string['manualadditionfilename'] = 'Single user request';
$string['manualadditionvalidationmessage'] = 'Single user request for {$a}.';
$string['manualentry'] = 'Manual Entry';
$string['missingfile'] = 'File missing';
$string['missingfirstname'] = 'Enter a first name.';
$string['missingheaderrow'] = 'The spreadsheet must have a header row.';
$string['missinglastname'] = 'Enter a last name.';
$string['missingrequiredcolumns'] = 'Missing required columns: {$a}.';
$string['modulename'] = 'Client spreadsheet';
$string['modulename_help'] = 'Collect validated CSV or XLSX spreadsheets from clients. Each upload is stored for staff review and download.';
$string['modulenameplural'] = 'Client spreadsheets';
$string['nodatarows'] = 'The spreadsheet must include at least one data row below the headers.';
$string['noadditionrequests'] = 'No user addition requests have been submitted yet.';
$string['nocohortusers'] = 'No active cohort users are available for this activity.';
$string['nofileuploaded'] = 'No spreadsheet was uploaded.';
$string['noinstances'] = 'No Client spreadsheet activities were found in this course.';
$string['noactionneeded'] = 'No action needed';
$string['nopermissiontosubmit'] = 'You can view this activity, but you do not have permission to submit spreadsheets.';
$string['nopendingrequests'] = 'No pending requests for your cohort.';
$string['noremovalrequests'] = 'No user deletion requests have been submitted yet.';
$string['nosubmissions'] = 'No spreadsheets have been submitted yet.';
$string['nousersmatchfilters'] = 'No users or requests match those filters.';
$string['notificationbodyactivity'] = 'Activity: {$a->activity}';
$string['notificationbodycourse'] = 'Course: {$a->course}';
$string['notificationbodyfile'] = 'File: {$a->filename}';
$string['notificationbodyintro'] = 'A user addition request was submitted.';
$string['notificationbodyrequest'] = 'Request: {$a->requestsummary}';
$string['notificationbodysubmitter'] = 'Submitted by: {$a->submittedby} ({$a->submittedbyemail})';
$string['notificationbodytext'] = 'A user addition request was submitted.

Submitted by: {$a->submittedby} ({$a->submittedbyemail})
Request: {$a->requestsummary}
Submitted: {$a->submittedtime}

Review request:
{$a->url}';
$string['notificationbodytime'] = 'Submitted: {$a->submittedtime}';
$string['notificationemail'] = 'Notification admin email';
$string['notificationemail_help'] = 'Optional. Enter the email address for one active Moodle site admin user. That admin receives an email whenever a valid spreadsheet is submitted.';
$string['notificationemailinvalid'] = 'Enter a valid email address.';
$string['notificationemailnotadmin'] = 'Enter the email address of an active Moodle site admin user.';
$string['notificationsettings'] = 'Notifications and retention';
$string['notificationsubject'] = 'New user addition request';
$string['pendingrequests'] = 'Pending requests';
$string['pendingtablabel'] = 'Pending ({$a})';
$string['pluginadministration'] = 'Client spreadsheet administration';
$string['pluginname'] = 'Client spreadsheet';
$string['privacy:metadata:clientspreadsheet'] = 'Configuration for a Client spreadsheet activity.';
$string['privacy:metadata:clientspreadsheet:completedretentiondays'] = 'The number of days completed submissions remain visible before cleanup.';
$string['privacy:metadata:clientspreadsheet:notificationemail'] = 'The site admin email address notified when a spreadsheet is submitted.';
$string['privacy:metadata:clientspreadsheet_removal'] = 'Information about user-removal requests submitted through a Client spreadsheet activity.';
$string['privacy:metadata:clientspreadsheet_removal:clientspreadsheetid'] = 'The activity instance where the removal request was submitted.';
$string['privacy:metadata:clientspreadsheet_removal:cohortid'] = 'The cohort connected to the removal request.';
$string['privacy:metadata:clientspreadsheet_removal:reviewerid'] = 'The user who reviewed the removal request.';
$string['privacy:metadata:clientspreadsheet_removal:status'] = 'The review status of the removal request.';
$string['privacy:metadata:clientspreadsheet_removal:targetuserid'] = 'The user requested for removal.';
$string['privacy:metadata:clientspreadsheet_removal:timecreated'] = 'The time the removal request was submitted.';
$string['privacy:metadata:clientspreadsheet_removal:timereviewed'] = 'The time the removal request was reviewed.';
$string['privacy:metadata:clientspreadsheet_removal:userid'] = 'The user who submitted the removal request.';
$string['privacy:metadata:clientspreadsheet_submission'] = 'Information about spreadsheets submitted through a Client spreadsheet activity.';
$string['privacy:metadata:clientspreadsheet_submission:clientspreadsheetid'] = 'The activity instance where the spreadsheet was submitted.';
$string['privacy:metadata:clientspreadsheet_submission:cohortid'] = 'The cohort connected to the spreadsheet submission.';
$string['privacy:metadata:clientspreadsheet_submission:filename'] = 'The uploaded spreadsheet filename.';
$string['privacy:metadata:clientspreadsheet_submission:filesize'] = 'The uploaded spreadsheet file size.';
$string['privacy:metadata:clientspreadsheet_submission:mimetype'] = 'The uploaded spreadsheet MIME type.';
$string['privacy:metadata:clientspreadsheet_submission:requesteditems'] = 'A readable summary of the users requested in the spreadsheet.';
$string['privacy:metadata:clientspreadsheet_submission:reviewerid'] = 'The user who reviewed the submission.';
$string['privacy:metadata:clientspreadsheet_submission:status'] = 'The review status of the submission.';
$string['privacy:metadata:clientspreadsheet_submission:timecreated'] = 'The time the spreadsheet was submitted.';
$string['privacy:metadata:clientspreadsheet_submission:timereviewed'] = 'The time the spreadsheet was reviewed.';
$string['privacy:metadata:clientspreadsheet_submission:userid'] = 'The user who submitted the spreadsheet.';
$string['privacy:metadata:clientspreadsheet_submission:validationmessage'] = 'The validation summary saved with the submission.';
$string['privacy:metadata:core_files'] = 'The Client spreadsheet activity stores submitted spreadsheet files using Moodle files.';
$string['requiredcolumns'] = 'Required columns';
$string['requiredcolumns_help'] = 'Enter the column headers that must exist in uploaded spreadsheets. Use one column per line or separate columns with commas. Header matching ignores case, spaces, and punctuation.';
$string['requiredcolumnserror'] = 'Enter at least one required column.';
$string['requiredvalueempty'] = 'Row {$a->row} is missing a value for "{$a->column}".';
$string['returntocourse'] = 'Return to course';
$string['reviewedby'] = 'Reviewed by';
$string['removeafter'] = 'Remove after';
$string['removalnotallowed'] = 'This user cannot be requested for removal from your cohort.';
$string['removalnotificationbodyintro'] = 'A user deletion request was submitted.';
$string['removalnotificationbodyrequester'] = 'Requested by: {$a->requestedby} ({$a->requestedbyemail})';
$string['removalnotificationbodytarget'] = 'User to remove: {$a->targetuser} ({$a->targetemail})';
$string['removalnotificationbodytext'] = 'A user deletion request was submitted.

Requested by: {$a->requestedby} ({$a->requestedbyemail})
User to remove: {$a->targetuser} ({$a->targetemail})
Submitted: {$a->submittedtime}

Review request:
{$a->url}';
$string['removalnotificationsubject'] = 'New user deletion request';
$string['removalpending'] = 'Removal pending';
$string['removalrequest'] = 'User deletion';
$string['removalrequestedheading'] = 'Removal request submitted';
$string['removalrequestedmessage'] = 'Your removal request has been submitted. Please allow us 48 hours to process it.';
$string['requestedby'] = 'Requested by';
$string['requestedusers'] = 'Requested users';
$string['requestedroleformat'] = 'Role: {$a}';
$string['request'] = 'Request';
$string['requestuseradditions'] = 'Request user additions';
$string['requestsummaryfilecount'] = '{$a->filename} ({$a->count} users)';
$string['requestsummaryusercount'] = '{$a} users';
$string['reviewrequest'] = 'Review request';
$string['role'] = 'Role';
$string['roleadmin'] = 'Admin';
$string['rolemember'] = 'Staff';
$string['filterbyrole'] = 'Filter by role';
$string['searchusers'] = 'Search users';
$string['searchusersplaceholder'] = 'Search by name or email';
$string['showingusers'] = 'Showing {$a->start} to {$a->end} of {$a->total} users';
$string['singleuserrequestfailed'] = 'The user request needs changes before it can be submitted.';
$string['singleusersubmittedmessage'] = 'Your user request has been submitted. Please allow us 48 hours to process it.';
$string['spreadsheetfile'] = 'Spreadsheet file';
$string['spreadsheetfile_help'] = 'Upload one .xlsx or .csv file. The first row must contain the required column headers shown in the example.';
$string['status'] = 'Status';
$string['status_active'] = 'Active';
$string['status_completed'] = 'Completed';
$string['status_pending'] = 'Pending';
$string['status_submitted'] = 'Submitted';
$string['submitted'] = 'Submitted';
$string['submittedheading'] = 'Spreadsheet submitted';
$string['submittedmessage'] = 'Your spreadsheet has been submitted. Please allow us 48 hours to process it.';
$string['submissions'] = 'Submissions';
$string['submissioncompleted'] = 'Submission marked completed.';
$string['submitanother'] = 'Submit another spreadsheet';
$string['submitrequest'] = 'Submit request';
$string['submitspreadsheet'] = 'Submit spreadsheet';
$string['templatesettings'] = 'Spreadsheet template';
$string['unknownuser'] = 'Unknown user';
$string['unsupportedfiletype'] = 'Upload a .xlsx or .csv spreadsheet.';
$string['uploadspreadsheet'] = 'Upload spreadsheet';
$string['usermanagement'] = 'Add and remove users';
$string['userorrequest'] = 'User / Request';
$string['useradditions'] = 'User additions';
$string['userstatusviews'] = 'User status views';
$string['userremovals'] = 'User deletions';
$string['usertoremove'] = 'User to remove';
$string['validationfailed'] = 'The spreadsheet needs changes before it can be submitted.';
$string['validationpassedmessage'] = 'Validated {$a} data row(s).';
$string['viewsubmissions'] = 'View submissions';
$string['viewuploadhistory'] = 'View Upload History';
$string['worksheetmissing'] = 'The first worksheet could not be found in the XLSX file.';
$string['xlsxopenfailed'] = 'The XLSX file could not be opened.';
$string['ziparchivemissing'] = 'This server needs the PHP Zip extension to validate XLSX files.';

$string['automationenabled'] = 'Automatically manage Moodle accounts';
$string['automationenabled_desc'] = 'Configure the fields below before enabling. Only company directors can submit automated requests. New requests create accounts or suspend removals immediately. Historical requests remain manual. Moodle cron sends new-account emails. Client Admin means Director profile access; it never grants Moodle administrator privileges.';
$string['statusfield'] = 'Employee status profile field';
$string['statusfield_desc'] = 'Select the custom profile field containing Director or Staff. This field must be locked so clients cannot promote themselves by editing their profiles.';
$string['companyfield'] = 'Company profile field';
$string['companyfield_desc'] = 'Select the company name field. All non-score members of the selected cohort must belong to this company.';
$string['phishingfield'] = 'Director phishing enrollment field';
$string['phishingfield_desc'] = 'Select the director custom field containing the Phishing enrollment option. Matching uses complete options, separated by newlines, commas, semicolons or pipes.';
$string['emailfield'] = 'Company email custom profile field (optional)';
$string['emailfield_desc'] = 'If a separate custom field stores company email, select it here. It receives the new person’s email instead of the template person’s email. The main account email and username always use the new email.';
$string['directorvalue'] = 'Director status value';
$string['staffvalue'] = 'Staff status value';
$string['phishingvalue'] = 'Phishing enrollment option';
$string['automationnotconfigured'] = 'Automatic account management needs its profile fields configured by a site administrator.';
$string['directorrequired'] = 'Only a company director can submit user-management requests when automation is enabled.';
$string['ambiguouscohort'] = 'The requester must belong to exactly one company cohort. Staff must review this request.';
$string['ambiguouscompany'] = 'The company is missing or this cohort contains multiple companies. Staff must review this request.';
$string['notemplate'] = 'No eligible Director or Staff profile exists in this company and cohort for the requested role.';
$string['tiedtemplates'] = 'Two different profiles are equally common for this company and role. Staff must resolve the template tie.';
$string['duplicateaccount'] = 'An account already uses an email or username in this request. No accounts in this request were created.';
$string['invalidprovisioningrows'] = 'Supply first name, last name and a valid unique email for 1–500 users. Optional role values are member, staff, admin or director.';
$string['uniquetemplatefield'] = 'A required, unique or file-based profile field cannot be copied safely. Staff must review this request.';
$string['lastdirector'] = 'The last active company director cannot be removed.';
$string['automationunexpected'] = 'Automatic processing could not finish. No partial account changes were saved. Ask a site administrator to review the request and retry.';
$string['automationbusy'] = 'Another request was being processed. Staff can retry this saved request from Upload History.';
$string['processqueuedtask'] = 'Process queued user-management requests';
$string['removalautomated'] = 'The account has been removed from active portal access. Training history is retained. Any required phishing removal has been queued for staff.';
$string['removalreview'] = 'Your request was saved for staff review. The account is still active until staff resolve the request.';
$string['automation_done'] = 'Moodle processed';
$string['automation_review'] = 'Needs staff review';
$string['automation_manual'] = 'Resolved outside automation';
$string['resolvemanually'] = 'Mark handled outside automation';
$string['automation_queued'] = 'Awaiting processing';
$string['retryautomation'] = 'Retry Moodle processing';
$string['automationdisabled'] = 'Account automation is disabled. Configure and enable it under Site administration → Plugins → Activity modules → Client spreadsheet.';
$string['historyhelp'] = 'New automated requests create Moodle accounts or suspend removed accounts while preserving training history. Needs-review requests have not been applied. Phishing work is completed separately below. Existing manual requests still need staff processing.';
$string['phishing_addition'] = 'Phishing additions';
$string['phishing_removal'] = 'Phishing deletions';
$string['phishingbatchhelp'] = 'Running Excel batches combine companies across all user-management activities. Download the current batch and apply it in the phishing tool, then mark it complete. Later requests start a new batch. Completed batches remain available for 30 days.';
$string['batch'] = 'Batch';
$string['batch_open'] = 'Current batch';
$string['batch_completed'] = 'Completed';
$string['completebatch'] = 'Mark phishing batch complete';
$string['downloadxlsx'] = 'Download Excel';
$string['batchchanged'] = 'New users arrived in this batch. Download the updated spreadsheet before marking it complete.';
$string['nophishingwork'] = 'No phishing requests yet. New eligible requests will appear here.';
$string['automatedrequestreceived'] = 'Your request was saved. Eligible accounts are processed automatically; requests needing staff review remain under Pending. Phishing updates are processed separately.';
$string['privacy:metadata:automation'] = 'Processing outcome and safe review messages for automated Moodle account requests.';
$string['privacy:metadata:phishing'] = 'User identity and company snapshots retained for manual phishing-tool updates and 30 days after batch completion.';
$string['privacy:metadata:phishing:snapshot'] = 'First name, last name, email, company and employee status at request time.';
$string['privacy:metadata:phishing:requestedby'] = 'The director who requested the change.';
$string['privacy:metadata:phishing:targetuserid'] = 'The Moodle user added or removed.';
