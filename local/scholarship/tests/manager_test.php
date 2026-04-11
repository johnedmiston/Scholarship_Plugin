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
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[Group('local_scholarship')]
final class manager_test extends \advanced_testcase {
    /**
     * Get the local scholarship test generator.
     *
     * @return \local_scholarship_generator
     */
    protected function generator(): \local_scholarship_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_scholarship');
    }

    /**
     * Issuing a code stores a normalised pending code and sends it to the recipient.
     */
    public function test_issue_code_creates_record_with_configured_expiry_and_sends_email(): void {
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
     * Invalid recipient addresses are rejected before any data is stored.
     */
    public function test_issue_code_rejects_invalid_email(): void {
        global $DB;

        $this->resetAfterTest();
        $admin = $this->getDataGenerator()->create_user();

        $this->expectException(\invalid_parameter_exception::class);
        manager::issue_code('not an email', (int) $admin->id);

        $this->assertSame(0, $DB->count_records('local_scholarship_codes'));
    }

    /**
     * A user cannot receive a second issued or redeemed code for the same email.
     */
    public function test_issue_code_rejects_duplicate_active_email(): void {
        $this->resetAfterTest();
        $this->redirectEmails();

        $admin = $this->getDataGenerator()->create_user();
        $this->generator()->create_code([
            'code' => 'DUPLICATE1',
            'email' => 'student@example.com',
            'created_by' => $admin->id,
        ]);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_code_already_exists', 'local_scholarship'));
        manager::issue_code(' STUDENT@example.com ', (int) $admin->id);
    }

    /**
     * Duplicate emails are allowed when previous records are no longer active.
     */
    public function test_issue_code_allows_duplicate_inactive_email(): void {
        global $DB;

        $this->resetAfterTest();
        $this->redirectEmails();

        $admin = $this->getDataGenerator()->create_user();
        $this->generator()->create_code([
            'code' => 'EXPIRED1',
            'email' => 'student@example.com',
            'status' => manager::STATUS_EXPIRED,
            'created_by' => $admin->id,
        ]);
        $this->generator()->create_code([
            'code' => 'REVOKED1',
            'email' => 'student@example.com',
            'status' => manager::STATUS_REVOKED,
            'created_by' => $admin->id,
        ]);

        $code = manager::issue_code('student@example.com', (int) $admin->id);

        $this->assertNotEmpty($code);
        $this->assertSame(3, $DB->count_records('local_scholarship_codes', ['email' => 'student@example.com']));
    }

    /**
     * Config days use positive site config values and fall back for empty or invalid values.
     */
    public function test_get_config_days_uses_positive_value_or_default(): void {
        $this->resetAfterTest();

        $this->assertSame(42, manager::get_config_days('missing_value', 42));

        set_config('configured_days', 12, 'local_scholarship');
        $this->assertSame(12, manager::get_config_days('configured_days', 42));

        set_config('configured_days', 0, 'local_scholarship');
        $this->assertSame(42, manager::get_config_days('configured_days', 42));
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

    /**
     * Empty and unknown codes fail with an invalid-code log entry.
     */
    public function test_redeem_code_logs_invalid_code_failures(): void {
        global $DB;

        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user();

        $empty = manager::redeem_code('', $student);
        $unknown = manager::redeem_code('DOESNOTEXIST', $student);

        $this->assertFalse($empty['success']);
        $this->assertFalse($unknown['success']);
        $this->assertSame(2, $DB->count_records('local_scholarship_log', [
            'userid' => $student->id,
            'result' => 'invalid_code',
        ]));
    }

    /**
     * Revoked codes are hidden behind the generic invalid-code public message.
     */
    public function test_redeem_code_rejects_revoked_code(): void {
        global $DB;

        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $this->generator()->create_code([
            'code' => 'REVOKEDCODE',
            'email' => 'student@example.com',
            'status' => manager::STATUS_REVOKED,
        ]);

        $result = manager::redeem_code('REVOKEDCODE', $student);
        $log = $DB->get_record('local_scholarship_log', ['code_entered' => 'REVOKEDCODE'], '*', MUST_EXIST);

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('error_invalid_code', 'local_scholarship'), $result['reason']);
        $this->assertSame('revoked', $log->result);
    }

    /**
     * Expired records and issued records past their issue-expiry both fail as expired.
     */
    public function test_redeem_code_rejects_expired_codes_and_marks_late_issued_codes_expired(): void {
        global $DB;

        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $this->generator()->create_code([
            'code' => 'EXPIREDSTATUS',
            'email' => 'student@example.com',
            'status' => manager::STATUS_EXPIRED,
        ]);
        $late = $this->generator()->create_code([
            'code' => 'TOOLATE',
            'email' => 'student@example.com',
            'timeissueexpires' => time() - DAYSECS,
        ]);

        $expired = manager::redeem_code('EXPIREDSTATUS', $student);
        $lateissued = manager::redeem_code('TOOLATE', $student);
        $late = $DB->get_record('local_scholarship_codes', ['id' => $late->id], '*', MUST_EXIST);

        $this->assertFalse($expired['success']);
        $this->assertFalse($lateissued['success']);
        $this->assertSame(get_string('error_code_expired', 'local_scholarship'), $expired['reason']);
        $this->assertSame(manager::STATUS_EXPIRED, $late->status);
        $this->assertSame(2, $DB->count_records('local_scholarship_log', ['result' => 'expired']));
    }

    /**
     * Already redeemed codes cannot be redeemed again.
     */
    public function test_redeem_code_rejects_already_redeemed_code(): void {
        global $DB;

        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $this->generator()->create_code([
            'code' => 'USEDALREADY',
            'email' => 'student@example.com',
            'user' => $student->username,
            'status' => manager::STATUS_REDEEMED,
        ]);

        $result = manager::redeem_code('USEDALREADY', $student);

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('error_already_redeemed', 'local_scholarship'), $result['reason']);
        $this->assertSame(1, $DB->count_records('local_scholarship_log', ['result' => 'already_redeemed']));
    }

    /**
     * Codes are bound to the issued recipient email address.
     */
    public function test_redeem_code_rejects_wrong_email(): void {
        global $DB;

        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $this->generator()->create_code([
            'code' => 'WRONGEMAIL',
            'email' => 'other@example.com',
        ]);

        $result = manager::redeem_code('WRONGEMAIL', $student);

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('error_invalid_code', 'local_scholarship'), $result['reason']);
        $this->assertSame(1, $DB->count_records('local_scholarship_log', ['result' => 'wrong_email']));
    }

    /**
     * A student with an active scholarship cannot redeem another issued code.
     */
    public function test_redeem_code_rejects_user_who_already_has_scholarship(): void {
        global $DB;

        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $this->generator()->create_code([
            'code' => 'ACTIVEONE',
            'email' => 'student@example.com',
            'userid' => $student->id,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + DAYSECS,
        ]);
        $this->generator()->create_code([
            'code' => 'ACTIVETWO',
            'email' => 'student@example.com',
        ]);

        $result = manager::redeem_code('ACTIVETWO', $student);

        $this->assertFalse($result['success']);
        $this->assertSame(get_string('error_user_already_has_scholarship', 'local_scholarship'), $result['reason']);
        $this->assertSame(1, $DB->count_records('local_scholarship_log', ['result' => 'already_redeemed']));
    }

    /**
     * Active scholarship checks ignore invalid users and expire stale redeemed records lazily.
     */
    public function test_user_has_scholarship_handles_invalid_and_expired_records(): void {
        global $DB;

        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user();
        $expired = $this->generator()->create_code([
            'code' => 'STALEACTIVE',
            'email' => $student->email,
            'userid' => $student->id,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() - 1,
        ]);

        $this->assertFalse(manager::user_has_scholarship(0));
        $this->assertFalse(manager::user_has_scholarship((int) $student->id));
        $expired = $DB->get_record('local_scholarship_codes', ['id' => $expired->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATUS_EXPIRED, $expired->status);
    }

    /**
     * The newest active scholarship is returned when more than one exists.
     */
    public function test_get_active_scholarship_returns_latest_active_record(): void {
        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user();

        $this->assertNull(manager::get_active_scholarship((int) $student->id));

        $older = $this->generator()->create_code([
            'code' => 'OLDERACTIVE',
            'email' => $student->email,
            'userid' => $student->id,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + DAYSECS,
        ]);
        $newer = $this->generator()->create_code([
            'code' => 'NEWERACTIVE',
            'email' => $student->email,
            'userid' => $student->id,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + (2 * DAYSECS),
        ]);

        $active = manager::get_active_scholarship((int) $student->id);

        $this->assertNotEquals($older->id, $active->id);
        $this->assertSame((int) $newer->id, (int) $active->id);
    }

    /**
     * Revocation updates existing codes and rejects invalid identifiers.
     */
    public function test_revoke_code_updates_existing_record_only(): void {
        global $DB;

        $this->resetAfterTest();
        $code = $this->generator()->create_code(['code' => 'REVOKEME']);

        $this->assertFalse(manager::revoke_code(0));
        $this->assertFalse(manager::revoke_code(999999));
        $this->assertTrue(manager::revoke_code((int) $code->id));

        $code = $DB->get_record('local_scholarship_codes', ['id' => $code->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATUS_REVOKED, $code->status);
    }

    /**
     * Admin list retrieval filters by status and searches by email or code.
     */
    public function test_get_codes_filters_status_and_searches_email_or_code(): void {
        $this->resetAfterTest();

        $this->generator()->create_code([
            'code' => 'ALPHA111',
            'email' => 'alpha@example.com',
            'status' => manager::STATUS_ISSUED,
            'timecreated' => 100,
        ]);
        $this->generator()->create_code([
            'code' => 'BETA222',
            'email' => 'beta@example.com',
            'status' => manager::STATUS_REDEEMED,
            'timecreated' => 200,
        ]);
        $this->generator()->create_code([
            'code' => 'GAMMA333',
            'email' => 'other@example.com',
            'status' => manager::STATUS_EXPIRED,
            'timecreated' => 300,
        ]);

        $redeemed = manager::get_codes(manager::STATUS_REDEEMED);
        $emailsearch = manager::get_codes('', 'alp');
        $codesearch = manager::get_codes('', 'beta222');

        $this->assertCount(1, $redeemed);
        $this->assertSame('BETA222', reset($redeemed)->code);
        $this->assertCount(1, $emailsearch);
        $this->assertSame('ALPHA111', reset($emailsearch)->code);
        $this->assertCount(1, $codesearch);
        $this->assertSame('BETA222', reset($codesearch)->code);
    }
}
