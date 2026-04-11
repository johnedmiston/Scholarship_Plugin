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

use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for availability_scholarship frontend integration.
 *
 * @package    availability_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[Group('availability_scholarship')]
final class frontend_test extends \advanced_testcase {
    /**
     * JavaScript strings required by the editor are declared.
     */
    public function test_javascript_strings_are_declared(): void {
        $frontend = $this->get_testable_frontend();

        $this->assertSame([
            'title',
            'description',
            'condition_description',
        ], $frontend->expose_javascript_strings());
    }

    /**
     * The condition has no per-instance JavaScript init params.
     */
    public function test_javascript_init_params_are_empty(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $frontend = $this->get_testable_frontend();

        $this->assertSame([], $frontend->expose_javascript_init_params($course));
    }

    /**
     * Get a frontend instance exposing protected methods.
     *
     * @return object
     */
    protected function get_testable_frontend(): object {
        return new class extends frontend {
            /**
             * Expose JavaScript strings for testing.
             *
             * @return array<int, string>
             */
            public function expose_javascript_strings(): array {
                return $this->get_javascript_strings();
            }

            /**
             * Expose JavaScript init params for testing.
             *
             * @param \stdClass $course Course.
             * @return array<int, mixed>
             */
            public function expose_javascript_init_params(\stdClass $course): array {
                return $this->get_javascript_init_params($course);
            }
        };
    }
}
