<?php
// This file is part of Moodle - http://moodle.org/

namespace availability_scholarship;

/**
 * Frontend integration for the scholarship availability condition.
 *
 * @package    availability_scholarship
 * @copyright  2026 Scholarship Plugin contributors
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
