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

namespace local_templatetransfer;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/completionlib.php');

/**
 * Activity restriction manager.
 */
class activity_restrictions
{

    /**
     * Apply configured date restrictions to course activities.
     *
     * @param int $courseid The course ID
     * @return int Number of activities modified
     */
    public static function apply_configured_restrictions($courseid)
    {
        global $DB;

        // Check if feature is enabled
        if (!get_config('local_templatetransfer', 'enable_activity_restrictions')) {
            return 0;
        }

        $course = $DB->get_record('course', array('id' => $courseid), '*', MUST_EXIST);

        // Get configured rules
        $rulestext = get_config('local_templatetransfer', 'activity_restriction_rules');
        $rules = self::parse_rules_from_config($rulestext);

        if (empty($rules)) {
            return 0;
        }

        $modifiedcount = 0;

        foreach ($rules as $rule) {
            // Determine base date for this rule
            $basedate = self::get_basedate_for_rule($course, $rule);

            if (empty($basedate)) {
                mtrace("  WARNING: No base date available for rule: {$rule['idnumber']}");
                continue;
            }

            $count = self::apply_rule($course, $rule, $basedate);
            $modifiedcount += $count;
        }

        if ($modifiedcount > 0) {
            rebuild_course_cache($courseid, true);
        }

        return $modifiedcount;
    }

    /**
     * Get the base date for a specific rule.
     *
     * @param object $course Course object
     * @param array $rule Rule configuration
     * @return int Timestamp of base date
     */
    private static function get_basedate_for_rule($course, $rule)
    {
        // Check if rule specifies its own base date
        if (!empty($rule['basedate'])) {
            $basetype = strtolower($rule['basedate']);

            if ($basetype === 'start' || $basetype === 'startdate') {
                return $course->startdate;
            } else if ($basetype === 'end' || $basetype === 'enddate') {
                return $course->enddate;
            }
        }

        // Default to end date if not specified
        // (Most common use case: restrictions before course ends)
        return $course->enddate;
    }



    /**
     * Find activities by course module idnumber.
     *
     * @param int $courseid Course ID
     * @param string $idnumber Course module idnumber
     * @return array Array of course module objects
     */
    private static function find_activities_by_idnumber($courseid, $idnumber)
    {
        global $DB;

        if (empty($idnumber)) {
            return array();
        }

        // Query course_modules table directly
        $sql = "SELECT cm.*, m.name as modname
            FROM {course_modules} cm
            JOIN {modules} m ON m.id = cm.module
            WHERE cm.course = :courseid
            AND cm.idnumber = :idnumber
            AND cm.deletioninprogress = 0";

        $params = array(
            'courseid' => $courseid,
            'idnumber' => $idnumber
        );

        $matching = $DB->get_records_sql($sql, $params);

        return array_values($matching);
    }



    /**
     * Parse restriction rules from configuration text.
     *
     * @param string $rulestext Rules text from configuration
     * @return array Array of parsed rules
     */
    private static function parse_rules_from_config($rulestext)
    {
        if (empty($rulestext)) {
            return array();
        }

        $rules = array();
        $lines = explode("\n", $rulestext);

        foreach ($lines as $line) {
            $line = trim($line);

            // Skip empty lines and comments
            if (empty($line) || substr($line, 0, 1) === '#') {
                continue;
            }

            // Parse format: "ActivityIdNumber|offset|type|basedate"
            // Example: "quiz-final|-1 day|from|end"
            $parts = explode('|', $line);

            if (count($parts) >= 2) {
                $rules[] = array(
                    'idnumber' => trim($parts[0]),
                    'offset' => trim($parts[1]),
                    'type' => isset($parts[2]) ? trim($parts[2]) : 'until',
                    'basedate' => isset($parts[3]) ? trim($parts[3]) : null,
                );
            }
        }

        return $rules;
    }

    /**
     * Apply a single restriction rule.
     *
     * @param object $course Course object
     * @param array $rule Restriction rule
     * @param int $basedate Base timestamp
     * @return int Number of activities modified
     */
    private static function apply_rule($course, $rule, $basedate)
    {
        $idnumber = $rule['idnumber'];
        $offset = self::parse_offset($rule['offset']);
        $type = $rule['type'];
        $basedatetype = !empty($rule['basedate']) ? $rule['basedate'] : 'config default';

        // Calculate actual restriction date
        $restrictiondate = $basedate + $offset;

        // Find matching activities by course_modules.idnumber
        $modules = self::find_activities_by_idnumber($course->id, $idnumber);

        $count = 0;
        foreach ($modules as $cm) {
            if (self::set_activity_date_restriction($cm, $restrictiondate, $type)) {
                $count++;
            }
        }

        return $count;
    }



    /**
     * Parse time offset string to seconds.
     *
     * @param string $offset Offset string (e.g., "-1 day", "+2 weeks")
     * @return int Offset in seconds
     */
    private static function parse_offset($offset)
    {
        // Handle common formats
        $offset = trim($offset);

        // Try to parse with strtotime
        $time = strtotime($offset, 0);

        return $time !== false ? $time : 0;
    }


    /**
     * Get activity name from instance.
     *
     * @param object $cm Course module object
     * @return string Activity name
     */
    private static function get_activity_name($cm)
    {
        global $DB;

        // Get the table name for this module type
        $tablename = $cm->modname;

        // Get instance
        $instance = $DB->get_record($tablename, array('id' => $cm->instance), 'name');

        return $instance ? $instance->name : '';
    }

    /**
     * Check if text matches pattern (with wildcard support).
     *
     * @param string $text Text to check
     * @param string $pattern Pattern (can use * as wildcard)
     * @return bool True if matches
     */
    private static function matches_pattern($text, $pattern)
    {
        // Exact match (case-insensitive)
        if (strcasecmp($text, $pattern) === 0) {
            return true;
        }

        // Convert wildcard pattern to regex
        $regex = '/^' . str_replace(array('\*', '\?'), array('.*', '.'), preg_quote($pattern, '/')) . '$/i';

        return preg_match($regex, $text) === 1;
    }

    /**
     * Set date restriction on activity.
     *
     * @param object $cm Course module object
     * @param int $timestamp Restriction timestamp
     * @param string $type 'from' or 'until'
     * @return bool True if modified
     */
    private static function set_activity_date_restriction($cm, $timestamp, $type)
    {
        global $DB;

        // Get current availability
        $availability = !empty($cm->availability) ? json_decode($cm->availability, true) : null;

        if (!is_array($availability)) {
            $availability = array(
                'op' => '&',
                'c' => array(),
                'showc' => array()
            );
        }

        // Create date condition
        $datecondition = array(
            'type' => 'date',
            'd' => ($type === 'from') ? '>=' : '<',
            't' => $timestamp
        );

        // Check if this exact condition already exists
        foreach ($availability['c'] as $condition) {
            if (
                isset($condition['type']) && $condition['type'] === 'date' &&
                $condition['d'] === $datecondition['d'] &&
                $condition['t'] === $datecondition['t']
            ) {
                // Already exists, skip
                return false;
            }
        }

        // Add to conditions
        $availability['c'][] = $datecondition;
        $availability['showc'][] = true;

        // Update course module
        $DB->set_field('course_modules', 'availability', json_encode($availability), array('id' => $cm->id));

        return true;
    }

    /**
     * Reapply all configured restrictions (removes old, applies fresh).
     * Useful when course dates change significantly.
     *
     * @param int $courseid Course ID
     * @return int Number of activities modified
     */
    public static function reapply_all_restrictions($courseid)
    {
        global $DB;


        // Option 1: Clear all date restrictions first
        self::clear_date_restrictions($courseid);

        // Option 2: Apply configured restrictions fresh
        return self::apply_configured_restrictions($courseid);
    }

    /**
     * Clear all date-based restrictions from course activities.
     *
     * @param int $courseid Course ID
     * @return int Number of activities cleared
     */
    public static function clear_date_restrictions($courseid)
    {
        global $DB;

        $sql = "SELECT cm.id, cm.availability
            FROM {course_modules} cm
            WHERE cm.course = :courseid
            AND cm.availability IS NOT NULL
            AND cm.availability != ''
            AND cm.deletioninprogress = 0";

        $modules = $DB->get_records_sql($sql, array('courseid' => $courseid));

        $cleared = 0;

        foreach ($modules as $cm) {
            $availability = json_decode($cm->availability, true);

            if (!is_array($availability) || empty($availability['c'])) {
                continue;
            }

            // Remove date conditions
            $newconditions = array();
            $newshowc = array();
            $removed = false;

            foreach ($availability['c'] as $index => $condition) {
                if (isset($condition['type']) && $condition['type'] === 'date') {
                    $removed = true;
                    continue; // Skip date conditions
                }
                $newconditions[] = $condition;
                if (isset($availability['showc'][$index])) {
                    $newshowc[] = $availability['showc'][$index];
                }
            }

            if ($removed) {
                if (empty($newconditions)) {
                    // No conditions left, clear availability
                    $DB->set_field('course_modules', 'availability', null, array('id' => $cm->id));
                } else {
                    // Update with remaining conditions
                    $availability['c'] = $newconditions;
                    $availability['showc'] = $newshowc;
                    $DB->set_field(
                        'course_modules',
                        'availability',
                        json_encode($availability),
                        array('id' => $cm->id)
                    );
                }
                $cleared++;
            }
        }


        return $cleared;
    }

}
