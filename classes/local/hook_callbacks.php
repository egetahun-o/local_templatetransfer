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

namespace local_templatetransfer\local;

use moodle_url;
use context_coursecat;
use context_system;

defined('MOODLE_INTERNAL') || die();

class hook_callbacks {
    
    /**
     * Hook callback to redirect category-level users to upload course page with categoryid
     * This runs early in the page load, before permission checks
     *
     * @param \core\hook\after_config $hook
     * @return void
     */
    public static function after_config(\core\hook\after_config $hook): void {
        global $ME;
        
        // Only process if we're on the upload course page
        if (strpos($ME, '/admin/tool/uploadcourse/index.php') === false) {
            return;
        }
        
        // Get categoryid parameter
        $categoryid = optional_param('categoryid', 0, PARAM_INT);
        
        // If categoryid is already set, let the page load normally
        if (!empty($categoryid)) {
            return;
        }
        
        // Check if user is site admin - let them through
        if (is_siteadmin()) {
            return;
        }
        
        // Get categories where user has upload capability
        $categories = self::get_user_categories_with_capability('tool/uploadcourse:use');
        
        if (!empty($categories)) {
            // Redirect to first available category
            $firstcategory = reset($categories);
            $redirecturl = new moodle_url('/admin/tool/uploadcourse/index.php', 
                ['categoryid' => $firstcategory->id]);
            redirect($redirecturl);
        }
        
        // If user has no categories with permission, let default access denied show
    }
    
    /**
     * Get all categories where the current user has a specific capability
     *
     * @param string $capability The capability to check
     * @return array Array of category objects
     */
    private static function get_user_categories_with_capability(string $capability): array {
        global $DB;
        
        $categories = [];
        
        // First check if user has the capability at system level
        $systemcontext = context_system::instance();
        if (has_capability($capability, $systemcontext)) {
            // User has system-level permission, return all categories
            return $DB->get_records('course_categories', null, 'sortorder');
        }
        
        // Check each category
        $allcategories = $DB->get_records('course_categories', null, 'sortorder');
        
        foreach ($allcategories as $category) {
            try {
                $context = context_coursecat::instance($category->id);
                if (has_capability($capability, $context)) {
                    $categories[] = $category;
                }
            } catch (\Exception $e) {
                // Skip categories with issues
                continue;
            }
        }
        
        return $categories;
    }
}
