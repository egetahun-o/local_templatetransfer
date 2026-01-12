<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings for local_templatetransfer plugin.
 *
 * @package    local_templatetransfer
 * @copyright  2025
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Template Transfer';
$string['privacy:metadata'] = 'The Template Transfer plugin does not store any personal data.';

// General settings
$string['generalsettings'] = 'General Settings';
$string['generalsettings_desc'] = 'Configure how the plugin identifies template courses.';

$string['template_method'] = 'Template identification method';
$string['template_method_desc'] = 'Choose how to identify which template course to use:<br>
<strong>Both (Recommended):</strong> Try custom field first, then fall back to idnumber pattern<br>
<strong>Custom field \'template\' only:</strong> Use course custom field (requires creating custom field and using customfield_template in CSV)<br>
<strong>idnumber pattern only:</strong> Use idnumber with format "COURSEID|TEMPLATE:shortname"';

$string['template_method_both'] = 'Both (try custom field first, then idnumber)';
$string['template_method_customfield'] = 'Custom field \'template\' only (customfield_template in CSV)';
$string['template_method_idnumber'] = 'idnumber pattern only (COURSEID|TEMPLATE:shortname)';


// Settings headings
$string['metadatasettings'] = 'Metadata Transfer Settings';
$string['metadatasettings_desc'] = 'Select which course metadata fields to copy from template courses to new courses.';
$string['contentsettings'] = 'Content Settings';
$string['appearancesettings'] = 'Appearance Settings';
$string['datesettings'] = 'Date Settings';
$string['filesettings'] = 'File and Upload Settings';
$string['completionsettings'] = 'Completion Settings';
$string['groupsettings'] = 'Group Settings';
$string['othersettings'] = 'Other Settings';
$string['filetransfersettings'] = 'File Transfer Settings';

// Individual setting strings
$string['copy_format'] = 'Copy course format';
$string['copy_format_desc'] = 'Transfer the course format (Topics, Weekly, Grid, etc.) from template';
$string['copy_numsections'] = 'Copy number of sections';
$string['copy_numsections_desc'] = 'Transfer the number of sections from template';
$string['copy_hiddensections'] = 'Copy hidden sections setting';
$string['copy_hiddensections_desc'] = 'Transfer how hidden sections are displayed';
$string['copy_coursedisplay'] = 'Copy course display';
$string['copy_coursedisplay_desc'] = 'Transfer course display setting (all sections on one page vs. one section per page)';

$string['copy_summary'] = 'Copy course summary';
$string['copy_summary_desc'] = 'Transfer the course description/summary text from template';
$string['copy_summaryformat'] = 'Copy summary format';
$string['copy_summaryformat_desc'] = 'Transfer the summary format (HTML, Markdown, etc.)';

$string['copy_lang'] = 'Copy language';
$string['copy_lang_desc'] = 'Transfer the course language setting';
$string['copy_theme'] = 'Copy theme';
$string['copy_theme_desc'] = 'Transfer the course theme';
$string['copy_showgrades'] = 'Copy show grades setting';
$string['copy_showgrades_desc'] = 'Transfer whether gradebook is shown to students';
$string['copy_showreports'] = 'Copy show reports setting';
$string['copy_showreports_desc'] = 'Transfer whether activity reports are shown';
$string['copy_showactivitydates'] = 'Copy show activity dates';
$string['copy_showactivitydates_desc'] = 'Transfer activity dates display setting';
$string['copy_showcompletionconditions'] = 'Copy show completion conditions';
$string['copy_showcompletionconditions_desc'] = 'Transfer completion conditions display setting';

$string['copy_startdate'] = 'Copy start date';
$string['copy_startdate_desc'] = 'Transfer the course start date from template (usually you want this UNCHECKED)';
$string['copy_enddate'] = 'Copy end date';
$string['copy_enddate_desc'] = 'Transfer the course end date from template (usually you want this UNCHECKED)';
$string['copy_relativedatesmode'] = 'Copy relative dates mode';
$string['copy_relativedatesmode_desc'] = 'Transfer relative dates mode setting';

$string['copy_maxbytes'] = 'Copy maximum upload size';
$string['copy_maxbytes_desc'] = 'Transfer the maximum file upload size setting';

$string['copy_enablecompletion'] = 'Copy enable completion';
$string['copy_enablecompletion_desc'] = 'Transfer completion tracking enabled/disabled setting';
$string['copy_completionnotify'] = 'Copy completion notify';
$string['copy_completionnotify_desc'] = 'Transfer completion notification setting';

$string['copy_groupmode'] = 'Copy group mode';
$string['copy_groupmode_desc'] = 'Transfer group mode (no groups, separate groups, visible groups)';
$string['copy_groupmodeforce'] = 'Copy force group mode';
$string['copy_groupmodeforce_desc'] = 'Transfer whether group mode is forced in all activities';

$string['copy_visible'] = 'Copy visibility';
$string['copy_visible_desc'] = 'Transfer course visibility (hidden/shown) from template';
$string['copy_downloadcontent'] = 'Copy download content setting';
$string['copy_downloadcontent_desc'] = 'Transfer course content download setting';

$string['copy_courseimages'] = 'Copy course images';
$string['copy_courseimages_desc'] = 'Transfer course overview images from template';
$string['copy_summaryfiles'] = 'Copy summary embedded files';
$string['copy_summaryfiles_desc'] = 'Transfer files embedded in course summary';

// Error messages
$string['templatenotfound'] = 'Template course not found: {$a}';
$string['transfersuccess'] = 'Successfully transferred template content from {$a->template} to {$a->course}';
$string['transferfailed'] = 'Failed to transfer template content: {$a}';

// Capability strings
$string['templatetransfer:usetemplates'] = 'Use template transfer when creating courses';

$string['uploadcourses'] = 'Upload courses';
$string['uploadcoursesintro'] = 'Upload courses from a CSV file into this category.';

// Enrolment method
$string['enrolmentsettings'] = 'Enrolment Settings';
$string['copy_enrolments'] = 'Copy enrolment methods';
$string['copy_enrolments_desc'] = 'Transfer enrolment methods (self enrol, manual enrol, etc.) from template courses. Note: Only enrolment methods are copied, not enrolled users.';

// Activity restriction settings
$string['activityrestrictionssettings'] = 'Activity Date Restrictions';
$string['activityrestrictionssettings_desc'] = 'Configure automatic date restrictions for activities. Each rule specifies whether to use course start or end date as the base.';

$string['enable_activity_restrictions'] = 'Enable activity date restrictions';
$string['enable_activity_restrictions_desc'] = 'Automatically apply date restrictions to activities based on course start/end dates.';

$string['activity_restriction_rules'] = 'Activity restriction rules';
$string['activity_restriction_rules_desc'] = 'Define restriction rules (one per line). <strong>Format: ActivityIdNumber|Offset|Type|BaseDate</strong><br>
<br>
<strong>Parameters:</strong><br>
• <strong>ActivityIdNumber:</strong> ID number from activity\'s "Common module settings"<br>
• <strong>Offset:</strong> Time relative to base date (e.g., "-1 day", "+2 weeks", "-1 month")<br>
• <strong>Type:</strong> "from" (available from date) or "until" (available until date)<br>
• <strong>BaseDate:</strong> "start" or "end" (which course date to use). <em>Default is "end".</em><br>
<br>
<strong>Examples:</strong><br>
<code>page-welcome|+0 days|from|start</code> - Welcome page available from course start<br>
<code>quiz-week4|+4 weeks|from|start</code> - Quiz available 4 weeks after start<br>
<code>final-exam|-1 day|from|end</code> - Final exam available 1 day before end<br>
<code>survey-end|-1 week|from|end</code> - Survey available 1 week before end<br>
<code>assignment-1|+2 weeks|until|start</code> - Assignment closes 2 weeks after start<br>';

$string['restriction_base_date'] = 'Base date for restrictions';
$string['restriction_base_date_desc'] = 'Which course date to use as the base for calculating restriction dates.';
$string['courseenddate'] = 'Course end date';
$string['coursestartdate'] = 'Course start date';



