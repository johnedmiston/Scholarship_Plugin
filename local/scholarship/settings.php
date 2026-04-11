<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Settings for local_scholarship.
 *
 * @package    local_scholarship
 * @copyright  2026 Scholarship Plugin contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_scholarship', get_string('pluginname', 'local_scholarship'));

    $settings->add(new admin_setting_configtext(
        'local_scholarship/inactivity_days',
        get_string('setting_inactivity_days', 'local_scholarship'),
        get_string('setting_inactivity_days_desc', 'local_scholarship'),
        \local_scholarship\manager::INACTIVITY_DAYS,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_scholarship/issue_expiry_days',
        get_string('setting_issue_expiry_days', 'local_scholarship'),
        get_string('setting_issue_expiry_days_desc', 'local_scholarship'),
        \local_scholarship\manager::ISSUE_EXPIRY_DAYS,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_scholarship/warning_days_before',
        get_string('setting_warning_days', 'local_scholarship'),
        get_string('setting_warning_days_desc', 'local_scholarship'),
        \local_scholarship\manager::WARNING_DAYS_BEFORE,
        PARAM_INT
    ));

    $ADMIN->add('localplugins', $settings);

    $ADMIN->add('localplugins', new admin_externalpage(
        'local_scholarship_dashboard',
        get_string('admin_title', 'local_scholarship'),
        new moodle_url('/local/scholarship/admin_dashboard.php'),
        'local/scholarship:manage'
    ));
}
