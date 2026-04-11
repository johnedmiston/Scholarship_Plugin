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
 * Tests for the scholarship availability condition.
 *
 * @package    availability_scholarship
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[Group('availability_scholarship')]
final class condition_test extends \advanced_testcase {
    /**
     * Load core availability test fixtures.
     */
    public function setUp(): void {
        global $CFG;

        require_once($CFG->dirroot . '/availability/tests/fixtures/mock_info.php');
        parent::setUp();
    }

    /**
     * Active scholarship records make the condition available.
     */
    public function test_is_available_uses_active_scholarship_status(): void {
        global $DB;

        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $admin = $generator->create_user();
        $student = $generator->create_user(['email' => 'student@example.com']);
        $info = new \core_availability\mock_info($course, $student->id);
        $condition = new condition((object) []);

        $this->assertFalse($condition->is_available(false, $info, true, $student->id));
        $this->assertTrue($condition->is_available(true, $info, true, $student->id));

        $DB->insert_record('local_scholarship_codes', (object) [
            'code' => 'SCHOLARSHIP1',
            'email' => 'student@example.com',
            'userid' => $student->id,
            'status' => \local_scholarship\manager::STATUS_REDEEMED,
            'created_by' => $admin->id,
            'timecreated' => time(),
            'timeredeemed' => time(),
            'timeexpires' => time() + DAYSECS,
            'timeissueexpires' => null,
            'warning_sent' => 0,
            'notes' => '',
        ]);

        $this->assertTrue($condition->is_available(false, $info, true, $student->id));
        $this->assertFalse($condition->is_available(true, $info, true, $student->id));
    }

    /**
     * The condition saves the expected availability JSON type.
     */
    public function test_save_returns_scholarship_type(): void {
        $condition = new condition((object) []);

        $this->assertEquals((object) ['type' => 'scholarship'], $condition->save());
    }
}
