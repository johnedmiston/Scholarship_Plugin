<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Hooks for local_scholarship.
 *
 * @package    local_scholarship
 * @copyright  2026 Scholarship Plugin contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Add a scholarship redemption link to site navigation for logged-in users.
 *
 * @param global_navigation $navigation Global navigation tree.
 */
function local_scholarship_extend_navigation(global_navigation $navigation): void {
    global $USER;

    if (empty($USER->id) || isguestuser()) {
        return;
    }

    $context = context_system::instance();
    if (!has_capability('local/scholarship:redeem', $context)) {
        return;
    }

    $navigation->add(
        get_string('redeem_title', 'local_scholarship'),
        new moodle_url('/local/scholarship/redeem.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_scholarship_redeem'
    );
}
