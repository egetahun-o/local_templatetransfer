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
 * Settings for local_templatetransfer plugin.
 *
 * @package    local_templatetransfer
 * @copyright  2025
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_templatetransfer', get_string('pluginname', 'local_templatetransfer'));

    // Add heading for general settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/generalheading',
        get_string('generalsettings', 'local_templatetransfer'),
        get_string('generalsettings_desc', 'local_templatetransfer')
    ));

    // Template identification method.
    $options = [
        'both' => get_string('template_method_both', 'local_templatetransfer'),
        'customfield' => get_string('template_method_customfield', 'local_templatetransfer'),
        'idnumber' => get_string('template_method_idnumber', 'local_templatetransfer'),
    ];

    $settings->add(new admin_setting_configselect(
        'local_templatetransfer/template_method',
        get_string('template_method', 'local_templatetransfer'),
        get_string('template_method_desc', 'local_templatetransfer'),
        'both',
        $options
    ));

        // Activity restriction settings
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/activityrestrictionsheading',
        get_string('activityrestrictionssettings', 'local_templatetransfer'),
        get_string('activityrestrictionssettings_desc', 'local_templatetransfer')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/enable_activity_restrictions',
        get_string('enable_activity_restrictions', 'local_templatetransfer'),
        get_string('enable_activity_restrictions_desc', 'local_templatetransfer'),
        0  // Default: disabled
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_templatetransfer/activity_restriction_rules',
        get_string('activity_restriction_rules', 'local_templatetransfer'),
        get_string('activity_restriction_rules_desc', 'local_templatetransfer'),
        '',  // Default: empty
        PARAM_TEXT,
        60,  // Columns
        10   // Rows
    ));

    // Add heading for metadata transfer settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/metadataheading',
        get_string('metadatasettings', 'local_templatetransfer'),
        get_string('metadatasettings_desc', 'local_templatetransfer')
    ));

    // Basic course structure settings.
    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_format',
        get_string('copy_format', 'local_templatetransfer'),
        get_string('copy_format_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_numsections',
        get_string('copy_numsections', 'local_templatetransfer'),
        get_string('copy_numsections_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_hiddensections',
        get_string('copy_hiddensections', 'local_templatetransfer'),
        get_string('copy_hiddensections_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_coursedisplay',
        get_string('copy_coursedisplay', 'local_templatetransfer'),
        get_string('copy_coursedisplay_desc', 'local_templatetransfer'),
        1
    ));

    // Enrolment methods transfer
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/enrolmentheading',
        get_string('enrolmentsettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_enrolments',
        get_string('copy_enrolments', 'local_templatetransfer'),
        get_string('copy_enrolments_desc', 'local_templatetransfer'),
        1  // Default: enabled
    ));

    // Content settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/contentheading',
        get_string('contentsettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_summary',
        get_string('copy_summary', 'local_templatetransfer'),
        get_string('copy_summary_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_summaryformat',
        get_string('copy_summaryformat', 'local_templatetransfer'),
        get_string('copy_summaryformat_desc', 'local_templatetransfer'),
        1
    ));

    // Appearance settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/appearanceheading',
        get_string('appearancesettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_lang',
        get_string('copy_lang', 'local_templatetransfer'),
        get_string('copy_lang_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_theme',
        get_string('copy_theme', 'local_templatetransfer'),
        get_string('copy_theme_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_showgrades',
        get_string('copy_showgrades', 'local_templatetransfer'),
        get_string('copy_showgrades_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_showreports',
        get_string('copy_showreports', 'local_templatetransfer'),
        get_string('copy_showreports_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_showactivitydates',
        get_string('copy_showactivitydates', 'local_templatetransfer'),
        get_string('copy_showactivitydates_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_showcompletionconditions',
        get_string('copy_showcompletionconditions', 'local_templatetransfer'),
        get_string('copy_showcompletionconditions_desc', 'local_templatetransfer'),
        1
    ));

    // Date settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/dateheading',
        get_string('datesettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_startdate',
        get_string('copy_startdate', 'local_templatetransfer'),
        get_string('copy_startdate_desc', 'local_templatetransfer'),
        0  // Default: DON'T copy dates.
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_enddate',
        get_string('copy_enddate', 'local_templatetransfer'),
        get_string('copy_enddate_desc', 'local_templatetransfer'),
        0  // Default: DON'T copy dates.
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_relativedatesmode',
        get_string('copy_relativedatesmode', 'local_templatetransfer'),
        get_string('copy_relativedatesmode_desc', 'local_templatetransfer'),
        1
    ));

    // File and upload settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/fileheading',
        get_string('filesettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_maxbytes',
        get_string('copy_maxbytes', 'local_templatetransfer'),
        get_string('copy_maxbytes_desc', 'local_templatetransfer'),
        1
    ));

    // Completion settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/completionheading',
        get_string('completionsettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_enablecompletion',
        get_string('copy_enablecompletion', 'local_templatetransfer'),
        get_string('copy_enablecompletion_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_completionnotify',
        get_string('copy_completionnotify', 'local_templatetransfer'),
        get_string('copy_completionnotify_desc', 'local_templatetransfer'),
        1
    ));

    // Group settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/groupheading',
        get_string('groupsettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_groupmode',
        get_string('copy_groupmode', 'local_templatetransfer'),
        get_string('copy_groupmode_desc', 'local_templatetransfer'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_groupmodeforce',
        get_string('copy_groupmodeforce', 'local_templatetransfer'),
        get_string('copy_groupmodeforce_desc', 'local_templatetransfer'),
        0
    ));

    // Other settings.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/otherheading',
        get_string('othersettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_visible',
        get_string('copy_visible', 'local_templatetransfer'),
        get_string('copy_visible_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_downloadcontent',
        get_string('copy_downloadcontent', 'local_templatetransfer'),
        get_string('copy_downloadcontent_desc', 'local_templatetransfer'),
        1
    ));

    // File transfer options.
    $settings->add(new admin_setting_heading(
        'local_templatetransfer/filetransferheading',
        get_string('filetransfersettings', 'local_templatetransfer'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_courseimages',
        get_string('copy_courseimages', 'local_templatetransfer'),
        get_string('copy_courseimages_desc', 'local_templatetransfer'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_templatetransfer/copy_summaryfiles',
        get_string('copy_summaryfiles', 'local_templatetransfer'),
        get_string('copy_summaryfiles_desc', 'local_templatetransfer'),
        1
    ));

    $ADMIN->add('localplugins', $settings);
}
