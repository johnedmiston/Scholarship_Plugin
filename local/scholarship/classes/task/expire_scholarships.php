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

namespace local_scholarship\task;

use local_scholarship\manager;

/**
 * Scheduled task for expiring scholarship codes and warning students.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class expire_scholarships extends \core\task\scheduled_task {
    /**
     * Get task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_expire_scholarships', 'local_scholarship');
    }

    /**
     * Execute the expiry checks.
     */
    public function execute(): void {
        global $DB;

        $now = time();
        $inactivitydays = manager::get_config_days('inactivity_days', manager::INACTIVITY_DAYS);
        $warningdays = manager::get_config_days('warning_days_before', manager::WARNING_DAYS_BEFORE);
        $inactivitycutoff = $now - ($inactivitydays * DAYSECS);
        $warningcutoff = $now + ($warningdays * DAYSECS);

        $unredeemed = $DB->get_records_select(
            'local_scholarship_codes',
            'status = :status AND timeissueexpires IS NOT NULL AND timeissueexpires < :now',
            ['status' => manager::STATUS_ISSUED, 'now' => $now]
        );
        foreach ($unredeemed as $code) {
            $DB->set_field('local_scholarship_codes', 'status', manager::STATUS_EXPIRED, ['id' => $code->id]);
            mtrace("Expired unredeemed scholarship code {$code->id} for {$code->email}");
        }

        $hardexpired = $DB->get_records_select(
            'local_scholarship_codes',
            'status = :status AND timeexpires IS NOT NULL AND timeexpires < :now',
            ['status' => manager::STATUS_REDEEMED, 'now' => $now]
        );
        foreach ($hardexpired as $code) {
            $DB->set_field('local_scholarship_codes', 'status', manager::STATUS_EXPIRED, ['id' => $code->id]);
            mtrace("Hard-expired scholarship code {$code->id} for user {$code->userid}");
        }

        $sql = "SELECT sc.*
                  FROM {local_scholarship_codes} sc
                  JOIN {user} u ON u.id = sc.userid
                 WHERE sc.status = :status
                   AND u.deleted = 0
                   AND u.lastaccess > 0
                   AND u.lastaccess < :cutoff";
        $inactive = $DB->get_records_sql($sql, [
            'status' => manager::STATUS_REDEEMED,
            'cutoff' => $inactivitycutoff,
        ]);

        foreach ($inactive as $code) {
            $DB->set_field('local_scholarship_codes', 'status', manager::STATUS_EXPIRED, ['id' => $code->id]);
            mtrace("Inactivity-expired scholarship code {$code->id} for user {$code->userid}");

            $user = $DB->get_record('user', ['id' => $code->userid, 'deleted' => 0]);
            if ($user) {
                \local_scholarship\mailer::send_inactivity_expiry_notice($user);
            }
        }

        $expiringsoon = $DB->get_records_select(
            'local_scholarship_codes',
            'status = :status AND timeexpires IS NOT NULL AND timeexpires > :now ' .
                'AND timeexpires <= :warningcutoff AND warning_sent = 0',
            [
                'status' => manager::STATUS_REDEEMED,
                'now' => $now,
                'warningcutoff' => $warningcutoff,
            ]
        );
        foreach ($expiringsoon as $code) {
            $user = $DB->get_record('user', ['id' => $code->userid, 'deleted' => 0]);
            if (!$user) {
                continue;
            }

            \local_scholarship\mailer::send_expiry_warning($user, (int) $code->timeexpires);
            $DB->set_field('local_scholarship_codes', 'warning_sent', 1, ['id' => $code->id]);
            mtrace("Sent scholarship expiry warning for code {$code->id} to user {$code->userid}");
        }

        mtrace('Scholarship expiry task complete.');
    }
}
