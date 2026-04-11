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
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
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
     * Expired scholarship records do not grant access.
     */
    public function test_is_available_denies_expired_scholarship(): void {
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $scholarshipgenerator = $generator->get_plugin_generator('local_scholarship');
        $course = $generator->create_course();
        $student = $generator->create_user(['email' => 'student@example.com']);
        $info = new \core_availability\mock_info($course, $student->id);
        $condition = new condition((object) []);

        $scholarshipgenerator->create_code([
            'code' => 'EXPIREDCONDITION',
            'email' => 'student@example.com',
            'userid' => $student->id,
            'status' => \local_scholarship\manager::STATUS_REDEEMED,
            'timeexpires' => time() - DAYSECS,
        ]);

        $this->assertFalse($condition->is_available(false, $info, true, $student->id));
        $this->assertTrue($condition->is_available(true, $info, true, $student->id));
    }

    /**
     * Descriptions reflect normal and inverted conditions.
     */
    public function test_descriptions_use_language_strings(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $info = new \core_availability\mock_info($course);
        $condition = new condition((object) []);

        $this->assertSame(
            get_string('condition_description', 'availability_scholarship'),
            $condition->get_description(false, false, $info)
        );
        $this->assertSame(
            get_string('condition_description_not', 'availability_scholarship'),
            $condition->get_standalone_description(false, true, $info)
        );
    }

    /**
     * The condition saves the expected availability JSON type.
     */
    public function test_save_returns_scholarship_type(): void {
        $condition = new condition((object) []);

        $this->assertEquals((object) ['type' => 'scholarship'], $condition->save());
    }
}
