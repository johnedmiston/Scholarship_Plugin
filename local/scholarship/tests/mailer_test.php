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
 * Tests for scholarship email delivery helpers.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[Group('local_scholarship')]
final class mailer_test extends \advanced_testcase {
    /**
     * Code emails are sent to existing Moodle users with code and redemption link content.
     */
    public function test_send_code_email_to_existing_user(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEmails();
        $user = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $site = get_site()->fullname;

        $this->assertTrue(mailer::send_code_email($user->email, 'CODE123'));
        $messages = $sink->get_messages();

        $this->assertCount(1, $messages);
        $this->assertSame($user->email, $messages[0]->to);
        $this->assertSame(get_string('email_code_subject', 'local_scholarship', $site), $messages[0]->subject);
        $this->assertStringContainsString('CODE123', $messages[0]->body);
        $this->assertStringContainsString('/local/scholarship/redeem.php', $messages[0]->body);
    }

    /**
     * Code emails can be sent to recipients who do not yet have Moodle accounts.
     */
    public function test_send_code_email_to_external_recipient(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEmails();

        $this->assertTrue(mailer::send_code_email('external@example.com', 'EXTERNAL1'));
        $messages = $sink->get_messages();

        $this->assertCount(1, $messages);
        $this->assertSame('external@example.com', $messages[0]->to);
        $this->assertStringContainsString('EXTERNAL1', $messages[0]->body);
        $this->assertStringContainsString('/local/scholarship/redeem.php', $messages[0]->body);
    }

    /**
     * Redemption confirmation emails include the user greeting and expiry message.
     */
    public function test_send_redemption_confirmation(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEmails();
        $user = $this->getDataGenerator()->create_user([
            'firstname' => 'Ada',
            'email' => 'ada@example.com',
        ]);

        $this->assertTrue(mailer::send_redemption_confirmation($user, time() + WEEKSECS));
        $messages = $sink->get_messages();

        $this->assertCount(1, $messages);
        $this->assertSame($user->email, $messages[0]->to);
        $subject = get_string('email_redeemed_subject', 'local_scholarship', get_site()->fullname);
        $this->assertStringContainsString($subject, $messages[0]->subject);
        $this->assertStringContainsString('Hello Ada', $messages[0]->body);
        $this->assertStringContainsString('Your scholarship is valid until', $messages[0]->body);
    }

    /**
     * Warning emails include expiry warning language.
     */
    public function test_send_expiry_warning(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEmails();
        $user = $this->getDataGenerator()->create_user(['email' => 'warning@example.com']);

        $this->assertTrue(mailer::send_expiry_warning($user, time() + DAYSECS));
        $messages = $sink->get_messages();

        $this->assertCount(1, $messages);
        $this->assertSame($user->email, $messages[0]->to);
        $this->assertStringContainsString('expiring soon', $messages[0]->subject);
        $this->assertStringContainsString('will expire on', $messages[0]->body);
    }

    /**
     * Inactivity expiry emails include inactivity-specific language.
     */
    public function test_send_inactivity_expiry_notice(): void {
        $this->resetAfterTest();
        $sink = $this->redirectEmails();
        $user = $this->getDataGenerator()->create_user(['email' => 'inactive@example.com']);

        $this->assertTrue(mailer::send_inactivity_expiry_notice($user));
        $messages = $sink->get_messages();

        $this->assertCount(1, $messages);
        $this->assertSame($user->email, $messages[0]->to);
        $this->assertStringContainsString('has expired', $messages[0]->subject);
        $this->assertStringContainsString('expired due to inactivity', $messages[0]->body);
    }
}
