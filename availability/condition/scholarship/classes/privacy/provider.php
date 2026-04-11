<?php
// This file is part of Moodle - http://moodle.org/

namespace availability_scholarship\privacy;

/**
 * Privacy provider for availability_scholarship.
 *
 * @package    availability_scholarship
 * @copyright  2026 Scholarship Plugin contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\null_provider {
    /**
     * This plugin stores no personal data itself.
     *
     * @return string
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
