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

use local_scholarship\manager;

/**
 * Test data generator for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_scholarship_generator extends component_generator_base {
    /** @var int Counter used for deterministic default code values. */
    protected int $codecount = 0;

    /**
     * Create a scholarship code record.
     *
     * @param array $record Code fields.
     * @return stdClass Inserted record.
     */
    public function create_code(array $record = []): stdClass {
        global $DB;

        $this->codecount++;
        $now = 1700000000 + $this->codecount;

        if (isset($record['user']) && $record['user'] !== '') {
            $record['userid'] = $this->get_user_id_from_username($record['user']);
        }
        unset($record['user']);
        if (isset($record['creator']) && $record['creator'] !== '') {
            $record['created_by'] = $this->get_user_id_from_username($record['creator']);
        }
        unset($record['creator']);

        $status = $record['status'] ?? manager::STATUS_ISSUED;
        $userid = $this->normalise_optional_int($record['userid'] ?? null);
        if ($userid === null && $status === manager::STATUS_REDEEMED) {
            $userid = $this->datagenerator->create_user()->id;
        }

        $email = $record['email'] ?? null;
        if (($email === null || $email === '') && $userid !== null) {
            $email = $DB->get_field('user', 'email', ['id' => $userid], MUST_EXIST);
        }
        if ($email === null || $email === '') {
            $email = "student{$this->codecount}@example.com";
        }

        $createdby = $this->normalise_optional_int($record['created_by'] ?? null);
        if ($createdby === null) {
            $createdby = $this->datagenerator->create_user()->id;
        }

        $defaults = [
            'code' => sprintf('SCHOLAR%08d', $this->codecount),
            'email' => $email,
            'userid' => $userid,
            'status' => $status,
            'created_by' => $createdby,
            'timecreated' => $now,
            'timeredeemed' => $status === manager::STATUS_REDEEMED ? $now + 10 : null,
            'timeexpires' => null,
            'timeissueexpires' => $status === manager::STATUS_ISSUED ? time() + DAYSECS : null,
            'warning_sent' => 0,
            'notes' => '',
        ];

        $record = (object) array_merge($defaults, $record);
        foreach (['userid', 'timeredeemed', 'timeexpires', 'timeissueexpires'] as $field) {
            $record->{$field} = $this->normalise_optional_int($record->{$field});
        }
        foreach (['created_by', 'timecreated', 'warning_sent'] as $field) {
            $record->{$field} = (int) $record->{$field};
        }

        $record->id = $DB->insert_record('local_scholarship_codes', $record);
        return $record;
    }

    /**
     * Create a scholarship redemption log record.
     *
     * @param array $record Log fields.
     * @return stdClass Inserted record.
     */
    public function create_log(array $record = []): stdClass {
        global $DB;

        if (isset($record['user']) && $record['user'] !== '') {
            $record['userid'] = $this->get_user_id_from_username($record['user']);
        }
        unset($record['user']);

        $userid = $this->normalise_optional_int($record['userid'] ?? null);
        if ($userid === null) {
            $userid = $this->datagenerator->create_user()->id;
        }

        $defaults = [
            'codeid' => null,
            'userid' => $userid,
            'code_entered' => 'SCHOLARLOG',
            'result' => 'invalid_code',
            'ip' => '127.0.0.1',
            'timecreated' => 1700001000 + $userid,
        ];

        $record = (object) array_merge($defaults, $record);
        $record->codeid = $this->normalise_optional_int($record->codeid);
        $record->userid = (int) $record->userid;
        $record->timecreated = (int) $record->timecreated;
        $record->id = $DB->insert_record('local_scholarship_log', $record);
        return $record;
    }

    /**
     * Convert blank/null strings from Behat tables to nullable integers.
     *
     * @param mixed $value Value to normalise.
     * @return int|null
     */
    protected function normalise_optional_int($value): ?int {
        if ($value === null || $value === '' || $value === 'null') {
            return null;
        }
        return (int) $value;
    }

    /**
     * Resolve a Behat username to a Moodle user id.
     *
     * @param string $username Username.
     * @return int
     */
    protected function get_user_id_from_username(string $username): int {
        global $DB;

        return (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
    }
}
