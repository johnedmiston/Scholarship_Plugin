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
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe stored personal data.
     *
     * @param collection $collection Metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_scholarship_codes', [
            'code' => 'privacy:metadata:codes:code',
            'email' => 'privacy:metadata:codes:email',
            'userid' => 'privacy:metadata:codes:userid',
            'status' => 'privacy:metadata:codes:status',
            'created_by' => 'privacy:metadata:codes:created_by',
            'timecreated' => 'privacy:metadata:codes:timecreated',
            'timeredeemed' => 'privacy:metadata:codes:timeredeemed',
            'timeexpires' => 'privacy:metadata:codes:timeexpires',
            'timeissueexpires' => 'privacy:metadata:codes:timeissueexpires',
            'warning_sent' => 'privacy:metadata:codes:warning_sent',
            'notes' => 'privacy:metadata:codes:notes',
        ], 'privacy:metadata:codes');

        $collection->add_database_table('local_scholarship_log', [
            'codeid' => 'privacy:metadata:log:codeid',
            'userid' => 'privacy:metadata:log:userid',
            'code_entered' => 'privacy:metadata:log:code_entered',
            'result' => 'privacy:metadata:log:result',
            'ip' => 'privacy:metadata:log:ip',
            'timecreated' => 'privacy:metadata:log:timecreated',
        ], 'privacy:metadata:log');

        return $collection;
    }

    /**
     * Get contexts that contain personal data for this user.
     *
     * @param int $userid User ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $email = self::get_normalised_user_email($userid);

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :contextlevel
                   AND (EXISTS (SELECT 1
                                   FROM {local_scholarship_codes} c
                                  WHERE c.userid = :codeuserid
                                     OR c.created_by = :createdby
                                     OR c.email = :recipientemail)
                    OR EXISTS (SELECT 1 FROM {local_scholarship_log} l WHERE l.userid = :loguserid))";
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_SYSTEM,
            'codeuserid' => $userid,
            'createdby' => $userid,
            'recipientemail' => $email,
            'loguserid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Export user data for approved contexts.
     *
     * @param approved_contextlist $contextlist Approved context list.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $systemcontextid = (int) \context_system::instance()->id;
        if (!in_array($systemcontextid, array_map('intval', $contextlist->get_contextids()), true)) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        $email = self::normalise_email($contextlist->get_user()->email ?? '');
        $context = \context_system::instance();
        $subcontext = [get_string('pluginname', 'local_scholarship')];

        $codes = $DB->get_records_select(
            'local_scholarship_codes',
            'userid = :userid OR created_by = :createdby OR email = :recipientemail',
            ['userid' => $userid, 'createdby' => $userid, 'recipientemail' => $email],
            'timecreated ASC'
        );

        $logs = $DB->get_records('local_scholarship_log', ['userid' => $userid], 'timecreated ASC');

        $data = (object) [
            'codes' => array_map([self::class, 'format_code_for_export'], $codes),
            'redemptionlog' => array_map([self::class, 'format_log_for_export'], $logs),
        ];

        writer::with_context($context)->export_data($subcontext, $data);
    }

    /**
     * Delete all user data for all users in a context.
     *
     * Audit data is pseudonymised instead of physically deleting code rows that affect access decisions.
     *
     * @param \context $context Context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }

        $DB->set_field_select('local_scholarship_codes', 'email', '', '1 = 1');
        $DB->set_field_select('local_scholarship_codes', 'notes', '', '1 = 1');
        $DB->set_field_select('local_scholarship_log', 'ip', '', '1 = 1');
    }

    /**
     * Delete user data for approved contexts.
     *
     * @param approved_contextlist $contextlist Approved context list.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $systemcontextid = (int) \context_system::instance()->id;
        if (!in_array($systemcontextid, array_map('intval', $contextlist->get_contextids()), true)) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        $email = self::normalise_email($contextlist->get_user()->email ?? '');
        $select = 'userid = :userid OR created_by = :createdby OR email = :recipientemail';
        $params = [
            'userid' => $userid,
            'createdby' => $userid,
            'recipientemail' => $email,
        ];

        $DB->set_field_select(
            'local_scholarship_codes',
            'notes',
            '',
            $select,
            $params
        );
        $DB->set_field_select(
            'local_scholarship_codes',
            'email',
            '',
            $select,
            $params
        );
        $DB->set_field('local_scholarship_log', 'ip', '', ['userid' => $userid]);
    }

    /**
     * Get a user's normalised email address for matching issued code records.
     *
     * @param int $userid User ID.
     * @return string Normalised email address, or an impossible sentinel when none is available.
     */
    private static function get_normalised_user_email(int $userid): string {
        global $DB;

        $email = $DB->get_field('user', 'email', ['id' => $userid]);
        return self::normalise_email($email ?: '');
    }

    /**
     * Normalise an email address for matching scholarship code records.
     *
     * @param string $email Raw email address.
     * @return string Normalised email address, or an impossible sentinel when blank.
     */
    private static function normalise_email(string $email): string {
        $email = clean_param(\core_text::strtolower(trim($email)), PARAM_EMAIL);
        return $email !== '' ? $email : '__local_scholarship_no_email__';
    }

    /**
     * Format a code for privacy export.
     *
     * @param \stdClass $record Code record.
     * @return \stdClass
     */
    private static function format_code_for_export(\stdClass $record): \stdClass {
        return (object) [
            'code' => $record->code,
            'email' => $record->email,
            'userid' => $record->userid,
            'status' => $record->status,
            'created_by' => $record->created_by,
            'timecreated' => transform::datetime($record->timecreated),
            'timeredeemed' => $record->timeredeemed ? transform::datetime($record->timeredeemed) : null,
            'timeexpires' => $record->timeexpires ? transform::datetime($record->timeexpires) : null,
            'timeissueexpires' => $record->timeissueexpires ? transform::datetime($record->timeissueexpires) : null,
            'warning_sent' => (bool) $record->warning_sent,
            'notes' => $record->notes,
        ];
    }

    /**
     * Format a log record for privacy export.
     *
     * @param \stdClass $record Log record.
     * @return \stdClass
     */
    private static function format_log_for_export(\stdClass $record): \stdClass {
        return (object) [
            'codeid' => $record->codeid,
            'userid' => $record->userid,
            'code_entered' => $record->code_entered,
            'result' => $record->result,
            'ip' => $record->ip,
            'timecreated' => transform::datetime($record->timecreated),
        ];
    }
}
