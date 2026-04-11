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

namespace availability_scholarship;

/**
 * Availability condition that grants access to users with active scholarships.
 *
 * @package    availability_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class condition extends \core_availability\condition {
    /**
     * Construct condition from JSON data.
     *
     * @param \stdClass $structure JSON structure from availability settings.
     */
    public function __construct(\stdClass $structure) {
        // This condition has no per-activity configuration.
    }

    /**
     * Check whether the user has an active scholarship.
     *
     * @param bool $not Whether condition is inverted.
     * @param \core_availability\info $info Availability info.
     * @param bool $grabthelot Whether to load all data for current user.
     * @param int $userid User ID to check.
     * @return bool
     */
    public function is_available($not, \core_availability\info $info, $grabthelot, $userid): bool {
        $hasaccess = \local_scholarship\manager::user_has_scholarship((int) $userid);
        return $not ? !$hasaccess : $hasaccess;
    }

    /**
     * Get display description.
     *
     * @param bool $full Whether full description is requested.
     * @param bool $not Whether condition is inverted.
     * @param \core_availability\info $info Availability info.
     * @return string
     */
    public function get_description($full, $not, \core_availability\info $info): string {
        return $not
            ? get_string('condition_description_not', 'availability_scholarship')
            : get_string('condition_description', 'availability_scholarship');
    }

    /**
     * Get standalone display description.
     *
     * @param bool $full Whether full description is requested.
     * @param bool $not Whether condition is inverted.
     * @param \core_availability\info $info Availability info.
     * @return string
     */
    public function get_standalone_description($full, $not, \core_availability\info $info): string {
        return $this->get_description($full, $not, $info);
    }

    /**
     * Save condition settings.
     *
     * @return \stdClass
     */
    public function save(): \stdClass {
        return (object) ['type' => 'scholarship'];
    }

    /**
     * Debug output.
     *
     * @return string
     */
    protected function get_debug_string(): string {
        return 'scholarship_active';
    }
}
