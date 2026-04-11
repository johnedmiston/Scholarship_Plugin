<?php
// This file is part of the Cybermissions Scholarship Plugin.

/**
 * Hooks for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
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
