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

namespace local_scholarship\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\types\database_table;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_scholarship\manager;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for the local_scholarship privacy provider.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[Group('local_scholarship')]
final class provider_test extends provider_testcase {
    /**
     * Reset test state.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        writer::reset();
    }

    /**
     * Get the local scholarship test generator.
     *
     * @return \local_scholarship_generator
     */
    protected function generator(): \local_scholarship_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_scholarship');
    }

    /**
     * Metadata declares both scholarship tables and their privacy fields.
     */
    public function test_get_metadata(): void {
        $metadata = provider::get_metadata(new collection('local_scholarship'))->get_collection();

        $this->assertCount(2, $metadata);
        $this->assertContainsOnlyInstancesOf(database_table::class, $metadata);
        $this->assertSame('local_scholarship_codes', $metadata[0]->get_name());
        $this->assertArrayHasKey('email', $metadata[0]->get_privacy_fields());
        $this->assertArrayHasKey('notes', $metadata[0]->get_privacy_fields());
        $this->assertSame('local_scholarship_log', $metadata[1]->get_name());
        $this->assertArrayHasKey('ip', $metadata[1]->get_privacy_fields());
    }

    /**
     * Context discovery includes recipients, issuers, and redemption log owners.
     */
    public function test_get_contexts_for_userid(): void {
        $student = $this->getDataGenerator()->create_user();
        $issuer = $this->getDataGenerator()->create_user();
        $logger = $this->getDataGenerator()->create_user();
        $unrelated = $this->getDataGenerator()->create_user();
        $system = \context_system::instance();

        $code = $this->generator()->create_code([
            'code' => 'PRIVACY1',
            'email' => $student->email,
            'userid' => $student->id,
            'created_by' => $issuer->id,
            'status' => manager::STATUS_REDEEMED,
        ]);
        $this->generator()->create_log([
            'userid' => $logger->id,
            'codeid' => $code->id,
            'code_entered' => $code->code,
        ]);

        $this->assertContainsEquals($system->id, provider::get_contexts_for_userid($student->id)->get_contextids());
        $this->assertContainsEquals($system->id, provider::get_contexts_for_userid($issuer->id)->get_contextids());
        $this->assertContainsEquals($system->id, provider::get_contexts_for_userid($logger->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid($unrelated->id)->get_contextids());
    }

    /**
     * Context discovery includes email-only issued code recipients.
     */
    public function test_get_contexts_for_userid_includes_email_only_recipient(): void {
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $issuer = $this->getDataGenerator()->create_user();
        $unrelated = $this->getDataGenerator()->create_user(['email' => 'other@example.com']);
        $system = \context_system::instance();

        $this->generator()->create_code([
            'code' => 'EMAILCTX',
            'email' => $student->email,
            'userid' => null,
            'created_by' => $issuer->id,
            'status' => manager::STATUS_ISSUED,
        ]);

        $this->assertContainsEquals($system->id, provider::get_contexts_for_userid($student->id)->get_contextids());
        $this->assertContainsEquals($system->id, provider::get_contexts_for_userid($issuer->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid($unrelated->id)->get_contextids());
    }

    /**
     * User exports include code records and redemption logs for the approved user.
     */
    public function test_export_user_data(): void {
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $issuer = $this->getDataGenerator()->create_user();
        $system = \context_system::instance();
        $code = $this->generator()->create_code([
            'code' => 'EXPORT1',
            'email' => $student->email,
            'userid' => $student->id,
            'created_by' => $issuer->id,
            'status' => manager::STATUS_REDEEMED,
            'notes' => 'Export note',
        ]);
        $this->generator()->create_log([
            'userid' => $student->id,
            'codeid' => $code->id,
            'code_entered' => $code->code,
            'result' => 'success',
            'ip' => '192.0.2.5',
        ]);

        provider::export_user_data(new approved_contextlist($student, 'local_scholarship', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_scholarship')]);
        $codes = array_values($data->codes);
        $logs = array_values($data->redemptionlog);

        $this->assertCount(1, $codes);
        $this->assertSame('EXPORT1', $codes[0]->code);
        $this->assertSame('student@example.com', $codes[0]->email);
        $this->assertSame('Export note', $codes[0]->notes);
        $this->assertCount(1, $logs);
        $this->assertSame('EXPORT1', $logs[0]->code_entered);
        $this->assertSame('192.0.2.5', $logs[0]->ip);
    }

    /**
     * User exports include email-only issued code records for the recipient and issuer.
     */
    public function test_export_user_data_includes_email_only_recipient_code(): void {
        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $issuer = $this->getDataGenerator()->create_user();
        $system = \context_system::instance();

        $this->generator()->create_code([
            'code' => 'EMAILDATA',
            'email' => $student->email,
            'userid' => null,
            'created_by' => $issuer->id,
            'status' => manager::STATUS_ISSUED,
            'notes' => 'Email-only note',
        ]);

        provider::export_user_data(new approved_contextlist($student, 'local_scholarship', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_scholarship')]);
        $codes = array_values($data->codes);

        $this->assertCount(1, $codes);
        $this->assertSame('EMAILDATA', $codes[0]->code);
        $this->assertSame('student@example.com', $codes[0]->email);
        $this->assertNull($codes[0]->userid);
        $this->assertSame((int) $issuer->id, (int) $codes[0]->created_by);
        $this->assertSame('Email-only note', $codes[0]->notes);

        writer::reset();

        provider::export_user_data(new approved_contextlist($issuer, 'local_scholarship', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_scholarship')]);
        $codes = array_values($data->codes);

        $this->assertCount(1, $codes);
        $this->assertSame('EMAILDATA', $codes[0]->code);
        $this->assertSame('student@example.com', $codes[0]->email);
    }

    /**
     * User export is skipped when the system context is not approved.
     */
    public function test_export_user_data_skips_unapproved_context(): void {
        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);

        $this->generator()->create_code([
            'code' => 'NOTEXPORTED',
            'email' => $student->email,
            'userid' => $student->id,
            'status' => manager::STATUS_REDEEMED,
        ]);

        provider::export_user_data(new approved_contextlist($student, 'local_scholarship', [$coursecontext->id]));

        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());
    }

    /**
     * Deleting a user pseudonymises only that user's personal fields.
     */
    public function test_delete_data_for_user_pseudonymises_user_personal_fields(): void {
        global $DB;

        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $other = $this->getDataGenerator()->create_user(['email' => 'other@example.com']);
        $system = \context_system::instance();
        $studentcode = $this->generator()->create_code([
            'code' => 'DELETEUSER',
            'email' => $student->email,
            'userid' => $student->id,
            'status' => manager::STATUS_REDEEMED,
            'notes' => 'Sensitive note',
        ]);
        $othercode = $this->generator()->create_code([
            'code' => 'KEEPUSER',
            'email' => $other->email,
            'userid' => $other->id,
            'status' => manager::STATUS_REDEEMED,
            'notes' => 'Keep note',
        ]);
        $this->generator()->create_log([
            'userid' => $student->id,
            'codeid' => $studentcode->id,
            'ip' => '192.0.2.10',
        ]);

        provider::delete_data_for_user(new approved_contextlist($student, 'local_scholarship', [$system->id]));
        $studentcode = $DB->get_record('local_scholarship_codes', ['id' => $studentcode->id], '*', MUST_EXIST);
        $othercode = $DB->get_record('local_scholarship_codes', ['id' => $othercode->id], '*', MUST_EXIST);
        $log = $DB->get_record('local_scholarship_log', ['userid' => $student->id], '*', MUST_EXIST);

        $this->assertSame('', $studentcode->email);
        $this->assertSame('', $studentcode->notes);
        $this->assertSame(manager::STATUS_REDEEMED, $studentcode->status);
        $this->assertSame('other@example.com', $othercode->email);
        $this->assertSame('Keep note', $othercode->notes);
        $this->assertSame('', $log->ip);
    }

    /**
     * Deleting a user pseudonymises email-only issued code records for the recipient.
     */
    public function test_delete_data_for_user_pseudonymises_email_only_recipient_code(): void {
        global $DB;

        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $other = $this->getDataGenerator()->create_user(['email' => 'other@example.com']);
        $issuer = $this->getDataGenerator()->create_user();
        $system = \context_system::instance();
        $studentcode = $this->generator()->create_code([
            'code' => 'EMAILDEL',
            'email' => $student->email,
            'userid' => null,
            'created_by' => $issuer->id,
            'status' => manager::STATUS_ISSUED,
            'notes' => 'Email-only sensitive note',
        ]);
        $othercode = $this->generator()->create_code([
            'code' => 'EMAILKEEP',
            'email' => $other->email,
            'userid' => null,
            'created_by' => $issuer->id,
            'status' => manager::STATUS_ISSUED,
            'notes' => 'Keep email-only note',
        ]);

        provider::delete_data_for_user(new approved_contextlist($student, 'local_scholarship', [$system->id]));
        $studentcode = $DB->get_record('local_scholarship_codes', ['id' => $studentcode->id], '*', MUST_EXIST);
        $othercode = $DB->get_record('local_scholarship_codes', ['id' => $othercode->id], '*', MUST_EXIST);

        $this->assertSame('', $studentcode->email);
        $this->assertSame('', $studentcode->notes);
        $this->assertNull($studentcode->userid);
        $this->assertSame((int) $issuer->id, (int) $studentcode->created_by);
        $this->assertSame(manager::STATUS_ISSUED, $studentcode->status);
        $this->assertSame('other@example.com', $othercode->email);
        $this->assertSame('Keep email-only note', $othercode->notes);
    }

    /**
     * Context deletion pseudonymises all users only for the system context.
     */
    public function test_delete_data_for_all_users_in_context_pseudonymises_system_data(): void {
        global $DB;

        $student = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $course = $this->getDataGenerator()->create_course();
        $code = $this->generator()->create_code([
            'code' => 'DELETEALL',
            'email' => $student->email,
            'userid' => $student->id,
            'status' => manager::STATUS_REDEEMED,
            'notes' => 'All users note',
        ]);
        $this->generator()->create_log([
            'userid' => $student->id,
            'codeid' => $code->id,
            'ip' => '192.0.2.20',
        ]);

        provider::delete_data_for_all_users_in_context(\context_course::instance($course->id));
        $this->assertSame('student@example.com', $DB->get_field('local_scholarship_codes', 'email', ['id' => $code->id]));

        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $code = $DB->get_record('local_scholarship_codes', ['id' => $code->id], '*', MUST_EXIST);
        $log = $DB->get_record('local_scholarship_log', ['userid' => $student->id], '*', MUST_EXIST);

        $this->assertSame('', $code->email);
        $this->assertSame('', $code->notes);
        $this->assertSame('', $log->ip);
    }
}
