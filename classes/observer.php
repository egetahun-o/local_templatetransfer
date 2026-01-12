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
 * Event observer for local_templatetransfer plugin.
 *
 * @package    local_templatetransfer
 * @copyright  2025
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_templatetransfer;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Event observer class.
 */
class observer
{

    /**
     * Unified observer for both course_created and course_updated events.
     *
     * @param \core\event\base $event
     */
    public static function course_event(\core\event\base $event)
    {
        global $DB, $CFG, $USER;

        try {
            $courseid = $event->objectid;
            $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

            // Check if plugin should run for this user (now checking category-level permissions).
            if (!self::can_use_template_transfer($courseid)) {
                return; // Silently skip.
            }

            // For course_created events with custom field method, we need to defer execution.
            // because custom fields are saved AFTER the course_created event fires.
            if ($event->eventname === '\core\event\course_created') {
                $method = get_config('local_templatetransfer', 'template_method');
                if ($method === 'customfield' || $method === 'both') {
                    // Register a shutdown function to run after custom fields are saved.
                    register_shutdown_function(['\local_templatetransfer\observer', 'deferred_transfer'], $courseid);
                    return; // Exit early, will be handled in shutdown.
                }
            }

            // Process immediately for course_updated or when using idnumber method only.
            self::process_template_transfer($courseid, $course, $event);
        } catch (\Exception $e) {
            debugging('Template Transfer Plugin Error: ' . $e->getMessage());
        }
    }


    /**
     * Check if current user can use template transfer.
     * Checks the plugin's custom capability at appropriate context level.
     *
     * @param int $courseid The course being created/updated
     * @return bool
     */
    private static function can_use_template_transfer($courseid = 0)
    {
        global $USER, $DB;

        // Always allow for site admin.
        if (is_siteadmin($USER)) {
            return true;
        }

        // Check the plugin's capability at different context levels.
        if ($courseid > 0) {
            $course = $DB->get_record('course', ['id' => $courseid], 'category', IGNORE_MISSING);

            if ($course && $course->category > 0) {
                // Check at category level (most common use case).
                $categorycontext = \context_coursecat::instance($course->category);

                if (has_capability('local/templatetransfer:usetemplates', $categorycontext)) {
                    return true;
                }
            }
        }

        // Fallback: check at system level.
        $systemcontext = \context_system::instance();

        return has_capability('local/templatetransfer:usetemplates', $systemcontext);
    }


    /**
     * Deferred transfer for course_created events using custom fields.
     * This runs after custom fields have been saved.
     *
     * @param int $courseid
     */
    public static function deferred_transfer($courseid)
    {
        global $DB;

        try {
            // Re-check permissions in deferred context.
            if (!self::can_use_template_transfer($courseid)) {
                return; // Silently skip.
            }

            $course = $DB->get_record('course', ['id' => $courseid]);
            if ($course) {
                $fakevent = new \stdClass();
                $fakevent->objectid = $courseid;
                $fakevent->eventname = '\core\event\course_created';

                self::process_template_transfer($courseid, $course, $fakevent);
            }
        } catch (\Exception $e) {
            debugging('Template Transfer Plugin Deferred Error: ' . $e->getMessage());
        }
    }


    /**
     * Process the template transfer.
     *
     * @param int $courseid
     * @param object $course
     * @param object $event
     */
    private static function process_template_transfer($courseid, $course, $event)
    {
        global $DB;

        // Check if this is from CSV upload and get template reference.
        $templateshortname = self::get_template_from_upload($event, $course);

        if (!empty($templateshortname)) {
            $templatecourse = $DB->get_record('course', ['shortname' => $templateshortname]);

            if (!$templatecourse) {
                // Try by idnumber.
                $templatecourse = $DB->get_record('course', ['idnumber' => $templateshortname]);
            }

            if ($templatecourse) {
                // TRANSFER: On create, prepare and transfer course metadata, content etc
                if ($event->eventname === '\core\event\course_created') {
                    // Prepare course by removing default sections
                    self::prepare_course_sections($courseid);

                    // Transfer ALL course metadata including summary and images.
                    self::transfer_all_metadata($templatecourse->id, $courseid);

                    // Transfer course content using backup/restore API.
                    self::transfer_course_content($templatecourse->id, $courseid);

                    // Transfer enrolment methods.
                    if (get_config('local_templatetransfer', 'copy_enrolments')) {
                        self::copy_enrolment_methods($templatecourse->id, $courseid);
                    }

                    // Apply restrictions for first time.
                    if (get_config('local_templatetransfer', 'enable_activity_restrictions')) {
                        $modified = \local_templatetransfer\activity_restrictions::apply_configured_restrictions($courseid);
                    }

                } else {
                    // ALREADY TRANSFERRED: On update, always reapply restrictions
                    if ($event->eventname === '\core\event\course_updated') {
                        if (get_config('local_templatetransfer', 'enable_activity_restrictions')) {
                            // Clear old date restrictions and apply fresh
                            $modified = \local_templatetransfer\activity_restrictions::reapply_all_restrictions($courseid);
                        }
                    }
                }
            }
        }
    }

    /**
     * Prepare course by removing default sections before template transfer.
     *
     * @param int $courseid
     */
    private static function prepare_course_sections($courseid)
    {
        global $DB;

        // Get all sections except section 0 (general section)
        $sections = $DB->get_records_select(
            'course_sections',
            'course = :courseid AND section > 0',
            array('courseid' => $courseid),
            'section DESC'
        );

        // Delete sections from highest to lowest
        foreach ($sections as $section) {
            course_delete_section($courseid, $section->section, false, true);
        }

        rebuild_course_cache($courseid, true);
    }

    /**
     * Get template shortname from upload context based on configured method.
     *
     * @param \core\event\base $event
     * @param object $course Course record
     * @return string|null
     */
    private static function get_template_from_upload($event, $course)
    {
        global $DB;

        $method = get_config('local_templatetransfer', 'template_method');
        if (empty($method)) {
            $method = 'both';
        }

        $template = null;

        switch ($method) {
            case 'customfield':
                $template = self::get_template_from_customfield($course->id);
                break;

            case 'idnumber':
                $template = self::get_template_from_idnumber($course);
                break;

            case 'both':
            default:
                $template = self::get_template_from_customfield($course->id);
                if (empty($template)) {
                    $template = self::get_template_from_idnumber($course);
                }
                break;
        }

        // Cleanup: Remove trailing pipe from shortname if present.
        if (!empty($course->shortname) && substr($course->shortname, -1) === '|') {
            $newshortname = rtrim($course->shortname, '|');
            $DB->set_field('course', 'shortname', $newshortname, ['id' => $course->id]);
        }

        return $template;
    }

    /**
     * Get template from course custom field named 'template'.
     *
     * @param int $courseid
     * @return string|null
     */
    private static function get_template_from_customfield($courseid)
    {
        try {
            // Use Moodle's custom field handler.
            $handler = \core_customfield\handler::get_handler('core_course', 'course');

            // Get the custom field data for this course.
            $datas = $handler->get_instance_data($courseid);

            foreach ($datas as $data) {
                $field = $data->get_field();
                if ($field->get('shortname') === 'template') {
                    $value = $data->get_value();
                    if (!empty($value) && is_string($value)) {
                        return trim($value);
                    } else if (!empty($value)) {
                        // Try to convert to string.
                        return trim((string)$value);
                    }
                }
            }
        } catch (\Exception $e) {
            // Fall back to direct database query if API fails.
            return self::get_template_from_customfield_fallback($courseid);
        }

        return null;
    }

    /**
     * Fallback method to get template from custom field using direct DB query.
     *
     * @param int $courseid
     * @return string|null
     */
    private static function get_template_from_customfield_fallback($courseid)
    {
        global $DB;

        $sql = "SELECT cd.charvalue, cd.shortcharvalue, cd.intvalue
                FROM {customfield_data} cd
                JOIN {customfield_field} f ON f.id = cd.fieldid
                WHERE cd.instanceid = :courseid
                AND f.shortname = :fieldname";

        $params = [
            'courseid' => $courseid,
            'fieldname' => 'template',
        ];

        $record = $DB->get_record_sql($sql, $params);

        if (!$record) {
            return null;
        }

        // Check each possible value field.
        if (!empty($record->charvalue)) {
            return trim($record->charvalue);
        }
        if (!empty($record->shortcharvalue)) {
            return trim($record->shortcharvalue);
        }
        if (isset($record->intvalue) && $record->intvalue !== null) {
            return trim((string)$record->intvalue);
        }

        return null;
    }

    /**
     * Get template from idnumber pattern.
     *
     * @param object $course Course record
     * @return string|null
     */
    private static function get_template_from_idnumber($course)
    {
        global $DB;

        // Check for template marker in course idnumber.
        if (!empty($course->idnumber) && strpos($course->idnumber, 'TEMPLATE:') !== false) {
            $parts = explode('TEMPLATE:', $course->idnumber);
            if (count($parts) == 2) {
                $template = trim($parts[1]);
                $newidnumber = rtrim(trim($parts[0]), '|');
                $DB->set_field('course', 'idnumber', $newidnumber, ['id' => $course->id]);
                return $template;
            }
        }

        // Check if template info is in shortname.
        if (!empty($course->shortname) && strpos($course->shortname, 'TEMPLATE:') !== false) {
            $parts = explode('TEMPLATE:', $course->shortname);
            if (count($parts) == 2) {
                $template = trim($parts[1]);
                $newshortname = rtrim(trim($parts[0]), '|');
                $DB->set_field('course', 'shortname', $newshortname, ['id' => $course->id]);
                return $template;
            }
        }

        return null;
    }

    /**
     * Transfer course metadata based on plugin configuration.
     *
     * @param int $templateid
     * @param int $newcourseid
     */
    private static function transfer_all_metadata($templateid, $newcourseid)
    {
        global $DB;

        $template = $DB->get_record('course', ['id' => $templateid], '*', MUST_EXIST);
        $newcourse = $DB->get_record('course', ['id' => $newcourseid], '*', MUST_EXIST);

        $available_settings = [
            'format' => 'copy_format',
            'numsections' => 'copy_numsections',
            'hiddensections' => 'copy_hiddensections',
            'coursedisplay' => 'copy_coursedisplay',
            'summary' => 'copy_summary',
            'summaryformat' => 'copy_summaryformat',
            'lang' => 'copy_lang',
            'theme' => 'copy_theme',
            'showgrades' => 'copy_showgrades',
            'showreports' => 'copy_showreports',
            'showactivitydates' => 'copy_showactivitydates',
            'showcompletionconditions' => 'copy_showcompletionconditions',
            'maxbytes' => 'copy_maxbytes',
            'enablecompletion' => 'copy_enablecompletion',
            'completionnotify' => 'copy_completionnotify',
            'groupmode' => 'copy_groupmode',
            'groupmodeforce' => 'copy_groupmodeforce',
            'visible' => 'copy_visible',
            'startdate' => 'copy_startdate',
            'enddate' => 'copy_enddate',
            'relativedatesmode' => 'copy_relativedatesmode',
            'downloadcontent' => 'copy_downloadcontent',
        ];

        foreach ($available_settings as $field => $configkey) {
            $shouldcopy = get_config('local_templatetransfer', $configkey);

            if ($shouldcopy && property_exists($template, $field) && isset($template->$field)) {
                $newcourse->$field = $template->$field;
            }
        }

        $newcourse->timemodified = time();
        $DB->update_record('course', $newcourse);

        if (get_config('local_templatetransfer', 'copy_courseimages')) {
            self::copy_course_images($templateid, $newcourseid);
        }

        if (get_config('local_templatetransfer', 'copy_summaryfiles')) {
            self::copy_summary_files($templateid, $newcourseid);
        }

        self::copy_course_format_options($templateid, $newcourseid);
        rebuild_course_cache($newcourseid, true);
    }

    /**
     * Copy course overview images.
     *
     * @param int $templateid
     * @param int $newcourseid
     */
    private static function copy_course_images($templateid, $newcourseid)
    {
        $fs = get_file_storage();
        $templatecontext = \context_course::instance($templateid);
        $newcontext = \context_course::instance($newcourseid);

        $templatefiles = $fs->get_area_files($templatecontext->id, 'course', 'overviewfiles', 0, 'itemid, filepath, filename', false);

        foreach ($templatefiles as $file) {
            $filerecord = [
                'contextid' => $newcontext->id,
                'component' => 'course',
                'filearea'  => 'overviewfiles',
                'itemid'    => 0,
                'filepath'  => $file->get_filepath(),
                'filename'  => $file->get_filename(),
            ];
            $fs->create_file_from_storedfile($filerecord, $file);
        }
    }

    /**
     * Copy summary embedded files.
     *
     * @param int $templateid
     * @param int $newcourseid
     */
    private static function copy_summary_files($templateid, $newcourseid)
    {
        $fs = get_file_storage();
        $templatecontext = \context_course::instance($templateid);
        $newcontext = \context_course::instance($newcourseid);

        $summaryfiles = $fs->get_area_files($templatecontext->id, 'course', 'summary', 0, 'itemid, filepath, filename', false);

        foreach ($summaryfiles as $file) {
            $filerecord = [
                'contextid' => $newcontext->id,
                'component' => 'course',
                'filearea'  => 'summary',
                'itemid'    => 0,
                'filepath'  => $file->get_filepath(),
                'filename'  => $file->get_filename(),
            ];
            $fs->create_file_from_storedfile($filerecord, $file);
        }
    }

    /**
     * Copy course format specific options.
     *
     * @param int $templateid
     * @param int $newcourseid
     */
    private static function copy_course_format_options($templateid, $newcourseid)
    {
        global $DB;

        $formatoptions = $DB->get_records('course_format_options', ['courseid' => $templateid]);

        foreach ($formatoptions as $option) {
            $existing = $DB->get_record('course_format_options', [
                'courseid' => $newcourseid,
                'format' => $option->format,
                'sectionid' => 0,
                'name' => $option->name,
            ]);

            if ($existing) {
                $existing->value = $option->value;
                $DB->update_record('course_format_options', $existing);
            } else {
                $newoption = new \stdClass();
                $newoption->courseid = $newcourseid;
                $newoption->format = $option->format;
                $newoption->sectionid = 0;
                $newoption->name = $option->name;
                $newoption->value = $option->value;
                $DB->insert_record('course_format_options', $newoption);
            }
        }
    }

    /**
     * Transfer course content using Moodle's backup/restore API.
     *
     * @param int $templateid
     * @param int $newcourseid
     * @throws \Exception
     */
    private static function transfer_course_content($templateid, $newcourseid)
    {
        global $CFG, $USER;

        $originaluser = $USER;
        $admin = get_admin();
        \core\session\manager::set_user($admin);

        $bc = null;
        $rc = null;

        try {
            $bc = new \backup_controller(
                \backup::TYPE_1COURSE,
                $templateid,
                \backup::FORMAT_MOODLE,
                \backup::INTERACTIVE_NO,
                \backup::MODE_IMPORT,
                $admin->id
            );

            $plan = $bc->get_plan();

            $settings = [
                'users' => false,
                'role_assignments' => false,
                'activities' => true,
                'blocks' => true,
                'filters' => true,
                'comments' => false,
                'badges' => false,
                'userscompletion' => false,
                'logs' => false,
                'grade_histories' => false,
            ];

            foreach ($settings as $name => $value) {
                $setting = $plan->get_setting($name);
                if (
                    $setting->get_status() != \base_setting::LOCKED_BY_PERMISSION &&
                    $setting->get_status() != \base_setting::LOCKED_BY_CONFIG
                ) {
                    try {
                        $setting->set_value($value);
                    } catch (\base_setting_exception $e) {
                        // Skip locked settings.
                    }
                }
            }

            $bc->execute_plan();
            $backupid = $bc->get_backupid();
            $bc->destroy();
            unset($bc);

            $rc = new \restore_controller(
                $backupid,
                $newcourseid,
                \backup::INTERACTIVE_NO,
                \backup::MODE_IMPORT,
                $admin->id,
                \backup::TARGET_CURRENT_ADDING
            );

            if (!$rc->execute_precheck()) {
                $precheckresults = $rc->get_precheck_results();
                if (is_array($precheckresults) && !empty($precheckresults['errors'])) {
                    $errors = implode(', ', $precheckresults['errors']);
                    throw new \moodle_exception('Restore precheck failed: ' . $errors);
                }
            }

            $rc->execute_plan();
            $rc->destroy();
            unset($rc);

            rebuild_course_cache($newcourseid, true);
        } catch (\Exception $e) {
            if (isset($bc)) {
                try {
                    $bc->destroy();
                } catch (\Exception $ex) {
                    // Ignore cleanup errors.
                }
            }
            if (isset($rc)) {
                try {
                    $rc->destroy();
                } catch (\Exception $ex) {
                    // Ignore cleanup errors.
                }
            }
            throw $e;
        } finally {
            \core\session\manager::set_user($originaluser);
        }
    }

    /**
     * Copy enrolment methods from template to new course.
     *
     * @param int $templateid
     * @param int $newcourseid
     */
    private static function copy_enrolment_methods($templateid, $newcourseid)
    {
        global $DB;

        // Get enrolment instances from template
        $enrols = $DB->get_records('enrol', array('courseid' => $templateid));

        foreach ($enrols as $enrol) {
            // Check if this enrolment method already exists in new course
            $existing = $DB->get_record('enrol', array(
                'courseid' => $newcourseid,
                'enrol' => $enrol->enrol
            ));

            if (!$existing) {
                // Create new enrolment instance
                $newenrol = clone $enrol;
                $newenrol->courseid = $newcourseid;
                unset($newenrol->id);

                // Insert the enrolment method
                $newenrol->id = $DB->insert_record('enrol', $newenrol);

                // Trigger event for enrolment instance created
                $context = \context_course::instance($newcourseid);
                $event = \core\event\enrol_instance_created::create(array(
                    'objectid' => $newenrol->id,
                    'courseid' => $newcourseid,
                    'context' => $context,
                    'other' => array('enrol' => $enrol->enrol)
                ));
                $event->trigger();
            }
        }
    }
}
