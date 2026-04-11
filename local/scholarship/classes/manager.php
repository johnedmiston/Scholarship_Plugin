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

/**
 * Scholarship code business logic.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var string Code has been issued but not redeemed. */
    public const STATUS_ISSUED = 'issued';

    /** @var string Code has been redeemed and grants active scholarship access. */
    public const STATUS_REDEEMED = 'redeemed';

    /** @var string Code or scholarship has expired. */
    public const STATUS_EXPIRED = 'expired';

    /** @var string Admin has revoked the code/scholarship. */
    public const STATUS_REVOKED = 'revoked';

    /** @var int Active scholarships expire after one year. */
    public const HARD_EXPIRY_DAYS = 365;

    /** @var int Default number of days before an unredeemed code expires. */
    public const ISSUE_EXPIRY_DAYS = 90;

    /** @var int Default number of inactive days before a redeemed scholarship expires. */
    public const INACTIVITY_DAYS = 180;

    /** @var int Default warning window before hard expiry. */
    public const WARNING_DAYS_BEFORE = 7;

    /**
     * Issue a new scholarship code for a student email address.
     *
     * @param string $email Student email address.
     * @param int $createdby Admin user ID.
     * @param string $notes Optional admin notes.
     * @return string Generated code.
     * @throws \moodle_exception
     */
    public static function issue_code(string $email, int $createdby, string $notes = ''): string {
        global $DB;

        $email = self::normalise_email($email);
        if ($email === '') {
            throw new \invalid_parameter_exception('Invalid email address.');
        }

        if (self::email_has_active_code($email)) {
            throw new \moodle_exception('error_code_already_exists', 'local_scholarship');
        }

        $now = time();
        $issueexpiry = self::get_config_days('issue_expiry_days', self::ISSUE_EXPIRY_DAYS);
        $code = self::generate_unique_code();

        $record = (object) [
            'code' => $code,
            'email' => $email,
            'userid' => null,
            'status' => self::STATUS_ISSUED,
            'created_by' => $createdby,
            'timecreated' => $now,
            'timeredeemed' => null,
            'timeexpires' => null,
            'timeissueexpires' => $now + ($issueexpiry * DAYSECS),
            'warning_sent' => 0,
            'notes' => trim($notes),
        ];

        $DB->insert_record('local_scholarship_codes', $record);
        mailer::send_code_email($email, $code);

        return $code;
    }

    /**
     * Redeem a code for the currently logged-in user.
     *
     * @param string $code Entered scholarship code.
     * @param \stdClass $user Moodle user object.
     * @return array{success: bool, reason?: string, expires?: int}
     */
    public static function redeem_code(string $code, \stdClass $user): array {
        global $DB;

        $code = self::normalise_code($code);
        $log = (object) [
            'userid' => $user->id,
            'code_entered' => $code,
            'ip' => getremoteaddr(),
            'timecreated' => time(),
        ];

        if ($code === '') {
            return self::fail_redemption($log, null, 'invalid_code', get_string('error_invalid_code', 'local_scholarship'));
        }

        $record = $DB->get_record('local_scholarship_codes', ['code' => $code]);
        if (!$record) {
            return self::fail_redemption($log, null, 'invalid_code', get_string('error_invalid_code', 'local_scholarship'));
        }

        $genericinvalid = get_string('error_invalid_code', 'local_scholarship');

        if ($record->status === self::STATUS_REVOKED) {
            return self::fail_redemption($log, $record, 'revoked', $genericinvalid);
        }
        if ($record->status === self::STATUS_EXPIRED) {
            return self::fail_redemption(
                $log,
                $record,
                'expired',
                get_string('error_code_expired', 'local_scholarship')
            );
        }
        if ($record->status === self::STATUS_REDEEMED) {
            return self::fail_redemption(
                $log,
                $record,
                'already_redeemed',
                get_string('error_already_redeemed', 'local_scholarship')
            );
        }

        if (!empty($record->timeissueexpires) && time() > $record->timeissueexpires) {
            $DB->set_field('local_scholarship_codes', 'status', self::STATUS_EXPIRED, ['id' => $record->id]);
            return self::fail_redemption($log, $record, 'expired', get_string('error_code_expired', 'local_scholarship'));
        }

        if (self::normalise_email($user->email ?? '') !== self::normalise_email($record->email)) {
            return self::fail_redemption($log, $record, 'wrong_email', $genericinvalid);
        }

        if (self::user_has_scholarship((int) $user->id)) {
            return self::fail_redemption(
                $log,
                $record,
                'already_redeemed',
                get_string('error_user_already_has_scholarship', 'local_scholarship')
            );
        }

        $now = time();
        $hardexpiry = $now + (self::HARD_EXPIRY_DAYS * DAYSECS);

        $record->status = self::STATUS_REDEEMED;
        $record->userid = $user->id;
        $record->timeredeemed = $now;
        $record->timeexpires = $hardexpiry;
        $record->warning_sent = 0;
        $DB->update_record('local_scholarship_codes', $record);

        $log->codeid = $record->id;
        $log->result = 'success';
        $DB->insert_record('local_scholarship_log', $log);

        mailer::send_redemption_confirmation($user, $hardexpiry);

        return [
            'success' => true,
            'expires' => $hardexpiry,
        ];
    }

    /**
     * Check whether a user currently has an active redeemed scholarship.
     *
     * @param int $userid Moodle user ID.
     * @return bool
     */
    public static function user_has_scholarship(int $userid): bool {
        global $DB;

        if ($userid <= 0) {
            return false;
        }

        $records = $DB->get_records('local_scholarship_codes', [
            'userid' => $userid,
            'status' => self::STATUS_REDEEMED,
        ], 'timeexpires DESC', '*', 0, 1);

        $record = reset($records);
        if (!$record) {
            return false;
        }

        if (!empty($record->timeexpires) && time() > $record->timeexpires) {
            $DB->set_field('local_scholarship_codes', 'status', self::STATUS_EXPIRED, ['id' => $record->id]);
            return false;
        }

        return true;
    }

    /**
     * Return the active scholarship record for a user, if one exists.
     *
     * @param int $userid Moodle user ID.
     * @return \stdClass|null
     */
    public static function get_active_scholarship(int $userid): ?\stdClass {
        global $DB;

        if (!self::user_has_scholarship($userid)) {
            return null;
        }

        $records = $DB->get_records('local_scholarship_codes', [
            'userid' => $userid,
            'status' => self::STATUS_REDEEMED,
        ], 'timeexpires DESC', '*', 0, 1);

        $record = reset($records);
        return $record ?: null;
    }

    /**
     * Revoke a scholarship code.
     *
     * @param int $codeid Code record ID.
     * @return bool True if a record was updated.
     */
    public static function revoke_code(int $codeid): bool {
        global $DB;

        if ($codeid <= 0 || !$DB->record_exists('local_scholarship_codes', ['id' => $codeid])) {
            return false;
        }

        $DB->set_field('local_scholarship_codes', 'status', self::STATUS_REVOKED, ['id' => $codeid]);
        return true;
    }

    /**
     * Get codes for the admin dashboard.
     *
     * @param string $status Optional status filter.
     * @param string $search Optional email/code search.
     * @return array<int, \stdClass>
     */
    public static function get_codes(string $status = '', string $search = ''): array {
        global $DB;

        $where = '1 = 1';
        $params = [];

        $status = clean_param($status, PARAM_ALPHA);
        if ($status !== '') {
            $where .= ' AND status = :status';
            $params['status'] = $status;
        }

        $search = trim($search);
        if ($search !== '') {
            $where .= ' AND (' . $DB->sql_like('email', ':searchemail', false) .
                ' OR ' . $DB->sql_like('code', ':searchcode', false) . ')';
            $params['searchemail'] = '%' . $DB->sql_like_escape($search) . '%';
            $params['searchcode'] = '%' . $DB->sql_like_escape(strtoupper($search)) . '%';
        }

        return $DB->get_records_select('local_scholarship_codes', $where, $params, 'timecreated DESC');
    }

    /**
     * Return the configured days value with a defensive lower bound.
     *
     * @param string $name Config key.
     * @param int $default Default value.
     * @return int
     */
    public static function get_config_days(string $name, int $default): int {
        $value = (int) get_config('local_scholarship', $name);
        return $value > 0 ? $value : $default;
    }

    /**
     * Generate a unique, copy-friendly code.
     *
     * @return string
     * @throws \moodle_exception
     */
    private static function generate_unique_code(): string {
        global $DB;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = strtoupper(bin2hex(random_bytes(8)));
            if (!$DB->record_exists('local_scholarship_codes', ['code' => $code])) {
                return $code;
            }
        }

        throw new \moodle_exception('error_code_generation_failed', 'local_scholarship');
    }

    /**
     * Check whether an email already has an issued or redeemed scholarship.
     *
     * @param string $email Normalised email address.
     * @return bool
     */
    private static function email_has_active_code(string $email): bool {
        global $DB;

        return $DB->record_exists_select(
            'local_scholarship_codes',
            'email = :email AND status IN (:issued, :redeemed)',
            [
                'email' => $email,
                'issued' => self::STATUS_ISSUED,
                'redeemed' => self::STATUS_REDEEMED,
            ]
        );
    }

    /**
     * Persist a failed redemption attempt and return the public response.
     *
     * @param \stdClass $log Log record being built.
     * @param \stdClass|null $record Matched code record, if any.
     * @param string $result Internal result code.
     * @param string $reason Public message.
     * @return array{success: bool, reason: string}
     */
    private static function fail_redemption(\stdClass $log, ?\stdClass $record, string $result, string $reason): array {
        global $DB;

        $log->codeid = $record->id ?? null;
        $log->result = $result;
        $DB->insert_record('local_scholarship_log', $log);

        return [
            'success' => false,
            'reason' => $reason,
        ];
    }

    /**
     * Normalise email addresses for storage and comparison.
     *
     * @param string $email Raw email address.
     * @return string
     */
    private static function normalise_email(string $email): string {
        $email = clean_param(\core_text::strtolower(trim($email)), PARAM_EMAIL);
        return $email ?: '';
    }

    /**
     * Normalise entered code values.
     *
     * @param string $code Raw code.
     * @return string
     */
    private static function normalise_code(string $code): string {
        return strtoupper(clean_param(trim($code), PARAM_ALPHANUMEXT));
    }
}
