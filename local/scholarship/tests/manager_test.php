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

namespace local_scholarship;

use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for scholarship code business logic.
 *
 * @package    local_scholarship
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[Group('local_scholarship')]
final class manager_test extends \advanced_testcase {
    /**
     * Issuing a code stores a normalised pending code and sends it to the recipient.
     */
    public function test_issue_code_creates_record_and_sends_email(): void {
        global $DB;

        $this->resetAfterTest();
        $sink = $this->redirectEmails();
        $admin = $this->getDataGenerator()->create_user();

        set_config('issue_expiry_days', 10, 'local_scholarship');

        $code = manager::issue_code(' Student@Example.COM ', (int) $admin->id, ' Needs help ');
        $record = $DB->get_record('local_scholarship_codes', ['code' => $code], '*', MUST_EXIST);

        $this->assertMatchesRegularExpression('/^[A-F0-9]{16}$/', $code);
        $this->assertSame('student@example.com', $record->email);
        $this->assertSame(manager::STATUS_ISSUED, $record->status);
        $this->assertSame('Needs help', $record->notes);
        $this->assertGreaterThan(time() + (9 * DAYSECS), (int) $record->timeissueexpires);
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * Redeeming a matching issued code activates scholarship access for that user.
     */
    public function test_redeem_code_activates_matching_user(): void {
        global $DB;

        $this->resetAfterTest();
        $this->redirectEmails();

        $admin = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $code = 'ABC123XYZ';
        $now = time();

        $DB->insert_record('local_scholarship_codes', (object) [
            'code' => $code,
            'email' => 'student@example.com',
            'userid' => null,
            'status' => manager::STATUS_ISSUED,
            'created_by' => $admin->id,
            'timecreated' => $now,
            'timeredeemed' => null,
            'timeexpires' => null,
            'timeissueexpires' => $now + DAYSECS,
            'warning_sent' => 0,
            'notes' => '',
        ]);

        $result = manager::redeem_code(' abc123xyz ', $student);
        $record = $DB->get_record('local_scholarship_codes', ['code' => $code], '*', MUST_EXIST);
        $log = $DB->get_record('local_scholarship_log', ['code_entered' => $code], '*', MUST_EXIST);

        $this->assertTrue($result['success']);
        $this->assertSame(manager::STATUS_REDEEMED, $record->status);
        $this->assertSame((int) $student->id, (int) $record->userid);
        $this->assertGreaterThan(time() + (manager::HARD_EXPIRY_DAYS - 1) * DAYSECS, (int) $record->timeexpires);
        $this->assertSame('success', $log->result);
        $this->assertTrue(manager::user_has_scholarship((int) $student->id));
    }
}
