<?php
// This file is part of the Cybermissions Scholarship Plugin.

namespace availability_scholarship\privacy;

/**
 * Privacy provider for availability_scholarship.
 *
 * @package    availability_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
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
