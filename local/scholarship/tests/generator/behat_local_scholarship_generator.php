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
 * Behat data generator for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_scholarship_generator extends behat_generator_base {
    /**
     * Return creatable Behat entities.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'codes' => [
                'singular' => 'code',
                'datagenerator' => 'code',
                'required' => ['code'],
            ],
            'logs' => [
                'singular' => 'log',
                'datagenerator' => 'log',
                'required' => ['code_entered'],
            ],
        ];
    }
}
