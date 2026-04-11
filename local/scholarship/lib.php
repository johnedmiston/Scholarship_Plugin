<?php
// This file is part of the Cybermissions Scholarship Plugin.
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Hooks for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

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
