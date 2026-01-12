# Template Transfer for Moodle

A Moodle local plugin that automatically transfers course metadata, settings, and content from template courses to newly created courses during CSV upload, without modifying the core `tool_uploadcourse` plugin.

## Overview

This plugin extends Moodle's course upload functionality by allowing administrators to specify a template course that will be used to populate newly created courses with predefined content, settings, images, structure, and automated activity restrictions. It includes advanced features for category-level access management, configurable enrolment method transfer, and intelligent date-based activity restrictions.

## Features

### Core Functionality
- **Automatic Template Transfer**: Transfers content from template courses during CSV upload
- **Dual Event Support**: Works with both course creation and course update operations
- **No Core Modifications**: Extends functionality without modifying Moodle core or tool_uploadcourse
- **Duplication Prevention**: Intelligent tracking prevents transferring content multiple times to the same course
- **Permission-Based Security**: Verifies user capabilities before allowing template transfers
- **Category-Level Access Fix**: Automatic redirection for category-level users (solves known Moodle issue)
- **Configurable Enrolment Transfer**: Optional copying of enrolment method configurations
- **Activity Date Restrictions**: Automatically apply date-based availability restrictions to activities based on course start or end dates. Configure rules once (e.g., "Final exam available 1 day before course ends" or "Week 4 quiz available 4 weeks after start") and restrictions are automatically applied to all courses during CSV upload. When course dates are updated, all activity restrictions are automatically recalculated to maintain the relative offsets. Works with all activity types using course module ID numbers.

### Template Identification Methods
- **Custom Field Method**: Use a course custom field named 'template' (recommended for clean CSV)
- **idnumber Pattern Method**: Embed template reference in course idnumber (no setup required)
- **Both Methods**: Try custom field first, fall back to idnumber

### Configurable Metadata Transfer
Administrators can selectively enable/disable transfer of:
- Course format and structure (Topics, Weekly, Grid, etc.)
- Course summary and description
- Course images and embedded files
- Display settings (show grades, reports, activity dates, completion)
- Completion tracking settings
- Group mode settings
- Start and end dates (disabled by default)
- Language and theme
- File upload limits
- Enrolment methods and configurations
- And more...

### Content Transfer
- **Activities and Resources**: All course activities are copied via backup/restore API
- **Course Sections**: Section structure is preserved and adjusted to match template
- **Blocks**: Course blocks are transferred
- **Course Format Options**: Format-specific settings are copied
- **Files**: Course images and summary embedded files are transferred
- **Enrolment Methods**: Optional transfer of enrolment configurations (but not users)
- **Activity Restrictions**: Automated date-based availability restrictions

## Requirements

- Moodle 4.5 or higher
- PHP 7.4 or higher
- Administrator access for installation and configuration

## Installation

1. **Download/Clone the plugin** into your Moodle installation:
```

cd /path/to/moodle/local/
git clone [repository-url] templatetransfer

```
Or extract the ZIP file to `moodle/local/templatetransfer/`

2. **Visit Site Administration → Notifications** to install the plugin

3. **Configure the plugin**:
- Go to **Site Administration → Plugins → Local plugins → Template Transfer**
- Select your preferred template identification method
- Configure which metadata fields to transfer
- Enable/disable enrolment method transfer
- Configure activity date restrictions

## Permissions and Security

### Required User Capabilities

The plugin includes built-in permission checks to ensure only authorized users can trigger template transfers:

**Automatic Permission Check:**
The plugin verifies that users have the following capabilities before processing template transfers:
- `moodle/course:create` - Create new courses
- `moodle/backup:backupcourse` - Create course backups
- `moodle/restore:restorecourse` - Restore courses from backups
- `local/templatetransfer:usetemplates` - Use template transfer feature

**Site Administrators:**
- Always permitted to use template transfer
- Bypass the capability check via `is_siteadmin()` check

**Other Roles:**
- Must have ALL required capabilities listed above
- Capabilities can be assigned at system or category level
- If capabilities are missing, the plugin silently skips template transfer
- No error is shown to the user; course creation/update proceeds normally without template content

### Granting Permissions to Non-Admin Users

If you want to allow course creators or managers to use template transfer:

1. **Navigate to**: Site Administration → Users → Permissions → Define roles
2. **Select Role**: e.g., "Course Creator" or "Manager"
3. **Enable Capabilities**:
- `moodle/course:create`
- `moodle/backup:backupcourse`
- `moodle/restore:restorecourse`
- `moodle/restore:uploadfile` (for CSV upload access)
- `local/templatetransfer:usetemplates`
4. **Save Changes**

**Note**: These are powerful capabilities with security implications. Only grant to trusted users.

## Category-Level Access Fix

### Overview
This feature solves a known Moodle issue where category-level users receive "Access Denied" errors when accessing the course upload tool without a `categoryid` parameter.

### The Solution
The plugin implements automatic detection and redirection using Moodle's modern hooks API.

#### How It Works
1. User accesses `/admin/tool/uploadcourse/index.php` (no categoryid)
2. Hook callback detects missing category context
3. Checks user's capabilities across all categories
4. Finds first category where user has course creation permission
5. Redirects to `/admin/tool/uploadcourse/index.php?categoryid=X`
6. JavaScript maintains `categoryid` parameter through form submissions and navigation

#### Implementation Files
- **`db/hooks.php`**: Registers the `after_config` hook callback
- **`classes/local/hook_callbacks.php`**: Contains detection and redirection logic

## Configuration

### Step 1: Choose Template Identification Method

Navigate to **Site Administration → Plugins → Local plugins → Template Transfer**

**Option 1: Custom Field Method (Recommended for Clean CSV)**
- Requires one-time setup of a course custom field
- Results in cleaner CSV files
- Better for documentation and maintenance

**Option 2: idnumber Pattern Method**
- No setup required
- Works immediately
- Template reference embedded in course idnumber

**Option 3: Both (Default)**
- Maximum flexibility
- Tries custom field first, falls back to idnumber

### Step 2: Configure Metadata Transfer

Enable/disable transfer of specific course settings:
- ✅ Most settings enabled by default
- ❌ Start/End dates disabled by default (usually course-specific)
- All settings can be toggled via checkboxes

### Step 3: Configure Enrolment Transfer

- ✅ Enabled by default
- Transfers enrolment method configurations (not users)
- Can be disabled if not needed

### Step 4: Configure Activity Date Restrictions

- ❌ Disabled by default
- Define rules for automatic activity availability restrictions
- Specify per-rule whether to use start or end date as base

## Usage

### Method 1: Custom Field (Recommended)

#### Setup (One-Time)

1. **Create the custom field**:
- Go to **Site Administration → Courses → Course custom fields**
- Click **Add a new category** (or use existing)
- Click **Add a new custom field** → **Text input**
- **Short name**: `template`
- **Name**: `Template Course`
- Click **Save changes**

2. **Set plugin configuration**:
- Go to **Site Administration → Plugins → Local plugins → Template Transfer**
- Set **Template identification method** to: `Custom field 'template' only` or `Both`

#### CSV Format

```

shortname,fullname,category,customfield_template
COURSE-001,New Course 1,1,TEMPLATE-A
COURSE-002,New Course 2,1,TEMPLATE-B
COURSE-003,New Course 3,2,TEMPLATE-A

```

Where:
- `customfield_template`: The shortname of your template course
- `TEMPLATE-A`: Must be an existing course shortname or idnumber

### Method 2: idnumber Pattern (No Setup Required)

#### CSV Format

```

shortname,fullname,category,idnumber
COURSE-001,New Course 1,1,ID001|TEMPLATE:TEMPLATE-A
COURSE-002,New Course 2,1,ID002|TEMPLATE:TEMPLATE-B
COURSE-003,New Course 3,2,ID003|TEMPLATE:TEMPLATE-A

```

Where:
- Format: `[course_idnumber]|TEMPLATE:[template_shortname]`
- The plugin automatically removes the `|TEMPLATE:...` portion after processing
- Final idnumber will be just `ID001`, `ID002`, etc.

## Activity Date Restrictions

### Overview
This feature enables automatic application of date-based availability restrictions to activities based on course start or end dates. Restrictions are configured globally and applied automatically to all courses created from templates.

### Configuration

1. **Enable the Feature**:
   - Navigate to: **Site Administration → Plugins → Local plugins → Template Transfer**
   - Locate: **Activity Date Restrictions** section
   - Check: **Enable activity date restrictions**
   - Save changes

2. **Define Restriction Rules**:

Add rules in the **Activity restriction rules** text area using this format:

```

ActivityIdNumber|Offset|Type|BaseDate

```

**Parameters:**
- **ActivityIdNumber**: The ID number from activity's "Common module settings"
- **Offset**: Time relative to base date (e.g., `-1 day`, `+2 weeks`, `-1 month`)
- **Type**: `from` (available from date) or `until` (available until date)
- **BaseDate**: `start` or `end` (which course date to use as reference)

**Example Rules:**
```


# Welcome page available from course start

page-welcome|+0 days|from|start

# Week 1 quiz available 1 week after start

quiz-week1|+1 week|from|start

# Midterm quiz available 4 weeks after start

quiz-midterm|+4 weeks|from|start

# Final exam available 1 day before course ends

quiz-final|-1 day|from|end

# End-of-course survey available 1 week before end

quest-survey|-1 week|from|end

# Assignment closes 2 weeks after start

assign-1|+2 weeks|until|start

```

### Setting Activity ID Numbers

For restrictions to work, activities in your **template course** must have ID numbers set:

1. Open your template course
2. Turn editing on
3. For each activity:
   - Click **Edit** → **Edit settings**
   - Scroll to **"Common module settings"**
   - Set **"ID number"** field (e.g., `quiz-final`, `page-welcome`, `quest-survey`)
   - Save changes

### Automatic Updates

When course dates are changed via CSV upload, the plugin automatically:
- Detects the date change
- Recalculates all restriction dates
- Updates activity availability settings

**Example:**
- **Initial upload**: Course ends 2025-06-30, Final exam available from 2025-06-29
- **Update dates**: Course ends 2025-07-31
- **Automatic adjustment**: Final exam now available from 2025-07-30

## Enrolment Method Transfer

### Overview
This configurable feature enables automatic transfer of enrolment method configurations from template courses to newly created courses.

### What Gets Transferred

**Included:**
- ✅ Enrolment method types (Manual, Self, Guest, Cohort sync, etc.)
- ✅ Status (enabled/disabled)
- ✅ Custom names
- ✅ Enrolment keys (for self-enrolment)
- ✅ Duration/period settings
- ✅ Date restrictions
- ✅ Expiry notifications
- ✅ Default roles
- ✅ All plugin-specific custom settings

**Excluded:**
- ❌ Enrolled users
- ❌ User role assignments
- ❌ Enrolment history

### Security Considerations

**Enrolment Keys:**
If your template uses self-enrolment with a key, that **exact same key** will be copied to all new courses. Consider:
- Using generic keys for public courses
- Changing keys per-course after creation if needed
- Or omitting keys from templates and adding them manually

## CSV Upload Modes

The plugin works with all tool_uploadcourse modes:

### Create New Courses Only
```

php admin/tool/uploadcourse/cli/uploadcourse.php --file=courses.csv --mode=create

```

### Update Existing Courses
```

php admin/tool/uploadcourse/cli/uploadcourse.php --file=courses.csv --mode=update

```

### Create or Update
```

php admin/tool/uploadcourse/cli/uploadcourse.php --file=courses.csv --mode=createorupdate

```

## Plugin Structure

```

local/templatetransfer/
├── version.php                          \# Plugin version information
├── settings.php                         \# Admin configuration page
├── db/
│   ├── events.php                       \# Event observer registration
│   ├── access.php                       \# Capability definitions
│   └── hooks.php                        \# Hook callback registration
├── classes/
│   ├── observer.php                     \# Main event handler logic
│   ├── activity_restrictions.php        \# Activity restriction manager
│   ├── local/
│   │   └── hook_callbacks.php           \# Hook callback implementations
│   └── privacy/
│       └── provider.php                 \# Privacy API implementation
├── lang/
│   └── en/
│       └── local_templatetransfer.php   \# Language strings
└── README.md                            \# This file

```

## Troubleshooting

### Template Transfer Issues

#### Issue: Courses are empty (no content transferred)

**Solutions:**
1. Verify template course exists
2. Check plugin configuration is enabled
3. Verify user permissions
4. Purge all caches
5. Enable debugging to see detailed error messages

#### Issue: Template not transferring for non-admin users

**Solutions:**
1. Check user has all required capabilities
2. Grant missing capabilities via role definition
3. Test with admin account to verify template setup
4. Check error logs for permission messages

### Category-Level Access Issues

#### Issue: Category-level users still get "Access Denied"

**Solutions:**
1. Verify hook callbacks are registered (check `db/hooks.php` exists)
2. Purge all caches
3. Check user has required capabilities: `moodle/course:create` AND `moodle/restore:uploadfile`
4. Check browser console for JavaScript errors

### Activity Restriction Issues

#### Issue: Restrictions not being applied

**Solutions:**
1. Verify feature is enabled in plugin settings
2. Check template activities have ID numbers set
3. Verify rules are properly formatted (4 parameters separated by `|`)
4. Enable debugging to see detailed logs

#### Issue: Restrictions not updating when dates change

**Solutions:**
1. Ensure CSV upload mode is update (not create)
2. Verify course dates actually changed
3. Check that activities have restrictions applied initially

#### Issue: Wrong dates being applied

**Solutions:**
1. Verify offset format (e.g., `-1 day` not `-1day`)
2. Check base date parameter is `start` or `end`
3. Review calculated dates in debug logs

## Performance Considerations

- **Large Templates**: Transferring large courses (many activities) takes time
- **Bulk Uploads**: Consider uploading in smaller batches (e.g., 50 courses at a time)
- **Cron**: Not required; plugin runs inline during course creation/update
- **Database**: Minimal impact; only stores transfer tracking records

## Security Considerations

### Data Protection
- **No User Data Transfer**: The plugin explicitly excludes user data, submissions, and grades
- **Template Isolation**: Template courses should be maintained separately from production courses
- **Permission Enforcement**: User capabilities are checked before any operations

### Best Practices
1. Limit CSV upload access to trusted users
2. Review Moodle logs regularly
3. Ensure template courses don't contain sensitive user data
4. Document which roles can use template transfer
5. Use meaningful activity ID numbers
6. Review applied restrictions after bulk uploads

## Best Practices

1. **Test First**: Test with a small CSV file before bulk uploads
2. **Template Maintenance**: Keep template courses up to date
3. **Naming Convention**: Use consistent naming for template courses
4. **Documentation**: Document which templates to use for different course types
5. **Backup**: Always backup before major bulk uploads
6. **Date Settings**: Keep start/end date transfer disabled to avoid incorrect dates
7. **Permission Testing**: Test with different user roles
8. **Activity ID Numbers**: Use descriptive IDs that indicate purpose

## Excluded from Transfer

The following are NOT transferred (by design):
- User enrollments
- User data (submissions, grades, completion records)
- Role assignments (except if configured in backup settings)
- Logs and history
- User comments
- Badges earned

These exclusions ensure the new course starts clean without user data from the template.

## Version History

### Version 1.4 (2025-11-23)
- **Added**: Automatic activity date restrictions based on course dates
- **Added**: Per-rule base date specification (start or end)
- **Added**: Automatic restriction updates when course dates change
- **Added**: Support for all activity types via course module ID numbers
- **Improved**: Flexible restriction configuration with offset calculations

### Version 1.2 (2025-11-14)
- **Added**: Category-level access fix using Moodle hooks API
- **Added**: Automatic redirection for category-level users accessing upload tool
- **Added**: JavaScript injection to maintain category context
- **Added**: Configurable enrolment method transfer
- **Added**: Programmatic copying of enrolment instance settings
- **Added**: Section count adjustment to match template
- **Fixed**: Section count mismatch between template and new courses
- **Improved**: More robust permission checking at category level
- **Updated**: Migrated from legacy callbacks to modern hooks API

### Version 1.1 (2025-11-08)
- **Added**: User permission checking before template transfer
- **Added**: Automatic verification of required capabilities
- **Added**: Silent fail for unauthorized users
- **Security**: Enhanced security by validating user permissions
- **Improved**: Documentation with detailed permission requirements

### Version 1.0 (2025-11-08)
- Initial release
- Dual event support (course_created and course_updated)
- Two template identification methods (custom field and idnumber)
- Configurable metadata transfer
- Automatic duplication prevention
- Shutdown function for custom field timing in create mode
- Compatible with Moodle 4.5+

## License

GNU GPL v3 or later