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
 * Frontend integration for the scholarship availability condition.
 *
 * @package    availability_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class frontend extends \core_availability\frontend {
    /**
     * Strings used by the JavaScript editor UI.
     *
     * @return array<int, string>
     */
    protected function get_javascript_strings(): array {
        return [
            'title',
            'description',
            'condition_description',
        ];
    }

    /**
     * Initialisation parameters for the JavaScript editor UI.
     *
     * @param \stdClass $course Course object.
     * @param \cm_info|null $cm Course module, if editing an activity.
     * @param \section_info|null $section Section info, if editing a section.
     * @return array<int, mixed>
     */
    protected function get_javascript_init_params($course, ?\cm_info $cm = null, ?\section_info $section = null): array {
        return [];
    }
}
