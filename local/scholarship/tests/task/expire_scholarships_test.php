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
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for the scholarship expiry scheduled task.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[Group('local_scholarship')]
final class expire_scholarships_test extends \advanced_testcase {
    /**
     * Get the local scholarship test generator.
     *
     * @return \local_scholarship_generator
     */
    protected function generator(): \local_scholarship_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_scholarship');
    }

    /**
     * Execute the scheduled task.
     */
    protected function execute_task(): void {
        ob_start();
        (new expire_scholarships())->execute();
        ob_end_clean();
    }

    /**
     * Unredeemed and hard-expired records are expired while eligible records remain active.
     */
    public function test_execute_expires_unredeemed_and_hard_expired_records_only(): void {
        $this->resetAfterTest();
        $student = $this->getDataGenerator()->create_user();
        $expiredissued = $this->generator()->create_code([
            'code' => 'OLDISSUED',
            'timeissueexpires' => time() - DAYSECS,
        ]);
        $activeissued = $this->generator()->create_code([
            'code' => 'NEWISSUED',
            'timeissueexpires' => time() + DAYSECS,
        ]);
        $hardexpired = $this->generator()->create_code([
            'code' => 'HARDOLD',
            'userid' => $student->id,
            'email' => $student->email,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() - DAYSECS,
        ]);
        $active = $this->generator()->create_code([
            'code' => 'HARDACTIVE',
            'userid' => $student->id,
            'email' => $student->email,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + DAYSECS,
        ]);

        $this->execute_task();

        $this->assert_code_status($expiredissued->id, manager::STATUS_EXPIRED);
        $this->assert_code_status($activeissued->id, manager::STATUS_ISSUED);
        $this->assert_code_status($hardexpired->id, manager::STATUS_EXPIRED);
        $this->assert_code_status($active->id, manager::STATUS_REDEEMED);
    }

    /**
     * Inactivity expiry uses last access and ignores deleted or never-accessed users.
     */
    public function test_execute_expires_inactive_users_only(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEmails();
        set_config('inactivity_days', 10, 'local_scholarship');

        $inactive = $this->getDataGenerator()->create_user(['lastaccess' => time() - (11 * DAYSECS)]);
        $recent = $this->getDataGenerator()->create_user(['lastaccess' => time() - DAYSECS]);
        $never = $this->getDataGenerator()->create_user(['lastaccess' => 0]);
        $deleted = $this->getDataGenerator()->create_user(['lastaccess' => time() - (11 * DAYSECS), 'deleted' => 1]);

        $inactivecode = $this->generator()->create_code([
            'code' => 'INACTIVE1',
            'userid' => $inactive->id,
            'email' => $inactive->email,
            'status' => manager::STATUS_REDEEMED,
        ]);
        $recentcode = $this->generator()->create_code([
            'code' => 'RECENT1',
            'userid' => $recent->id,
            'email' => $recent->email,
            'status' => manager::STATUS_REDEEMED,
        ]);
        $nevercode = $this->generator()->create_code([
            'code' => 'NEVER1',
            'userid' => $never->id,
            'email' => $never->email,
            'status' => manager::STATUS_REDEEMED,
        ]);
        $deletedcode = $this->generator()->create_code([
            'code' => 'DELETED1',
            'userid' => $deleted->id,
            'email' => $deleted->email,
            'status' => manager::STATUS_REDEEMED,
        ]);

        $this->execute_task();

        $this->assert_code_status($inactivecode->id, manager::STATUS_EXPIRED);
        $this->assert_code_status($recentcode->id, manager::STATUS_REDEEMED);
        $this->assert_code_status($nevercode->id, manager::STATUS_REDEEMED);
        $this->assert_code_status($deletedcode->id, manager::STATUS_REDEEMED);
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * Warning emails are sent once for active scholarships within the configured window.
     */
    public function test_execute_sends_expiry_warning_once_for_eligible_records(): void {
        global $DB;

        $this->resetAfterTest();
        $sink = $this->redirectEmails();
        set_config('warning_days_before', 7, 'local_scholarship');

        $eligible = $this->getDataGenerator()->create_user();
        $alreadywarned = $this->getDataGenerator()->create_user();
        $outsidewindow = $this->getDataGenerator()->create_user();
        $deleted = $this->getDataGenerator()->create_user(['deleted' => 1]);

        $eligiblecode = $this->generator()->create_code([
            'code' => 'WARNME',
            'userid' => $eligible->id,
            'email' => $eligible->email,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + (3 * DAYSECS),
        ]);
        $alreadycode = $this->generator()->create_code([
            'code' => 'WARNED',
            'userid' => $alreadywarned->id,
            'email' => $alreadywarned->email,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + (3 * DAYSECS),
            'warning_sent' => 1,
        ]);
        $outsidecode = $this->generator()->create_code([
            'code' => 'LATER',
            'userid' => $outsidewindow->id,
            'email' => $outsidewindow->email,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + (10 * DAYSECS),
        ]);
        $deletedcode = $this->generator()->create_code([
            'code' => 'NODELETED',
            'userid' => $deleted->id,
            'email' => $deleted->email,
            'status' => manager::STATUS_REDEEMED,
            'timeexpires' => time() + (3 * DAYSECS),
        ]);

        $this->execute_task();
        $this->execute_task();

        $this->assertCount(1, $sink->get_messages());
        $this->assertSame(1, (int) $DB->get_field('local_scholarship_codes', 'warning_sent', ['id' => $eligiblecode->id]));
        $this->assertSame(1, (int) $DB->get_field('local_scholarship_codes', 'warning_sent', ['id' => $alreadycode->id]));
        $this->assertSame(0, (int) $DB->get_field('local_scholarship_codes', 'warning_sent', ['id' => $outsidecode->id]));
        $this->assertSame(0, (int) $DB->get_field('local_scholarship_codes', 'warning_sent', ['id' => $deletedcode->id]));
    }

    /**
     * Assert a code status by id.
     *
     * @param int $codeid Code id.
     * @param string $expected Expected status.
     */
    protected function assert_code_status(int $codeid, string $expected): void {
        global $DB;

        $this->assertSame($expected, $DB->get_field('local_scholarship_codes', 'status', ['id' => $codeid]));
    }
}
