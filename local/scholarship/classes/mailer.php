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
 * Email delivery helpers for scholarship messages.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mailer {
    /**
     * Send the issued code to the student email address.
     *
     * @param string $email Student email address.
     * @param string $code Scholarship code.
     * @return bool Whether Moodle accepted the email for sending.
     */
    public static function send_code_email(string $email, string $code): bool {
        $user = \core_user::get_user_by_email($email);
        if (!$user) {
            $user = self::external_recipient($email);
        }

        $site = get_site()->fullname;
        $redeemurl = new \moodle_url('/local/scholarship/redeem.php');
        $subject = get_string('email_code_subject', 'local_scholarship', $site);
        $bodyhtml = self::render_code_email_html($code, $redeemurl->out(false), $site);
        $bodytext = self::render_code_email_text($code, $redeemurl->out(false), $site);

        return email_to_user($user, \core_user::get_noreply_user(), $subject, $bodytext, $bodyhtml);
    }

    /**
     * Send a confirmation after successful redemption.
     *
     * @param \stdClass $user Moodle user object.
     * @param int $timeexpires Expiry timestamp.
     * @return bool Whether Moodle accepted the email for sending.
     */
    public static function send_redemption_confirmation(\stdClass $user, int $timeexpires): bool {
        $site = get_site()->fullname;
        $expirydate = userdate($timeexpires, get_string('strftimedate', 'langconfig'));
        $subject = get_string('email_redeemed_subject', 'local_scholarship', $site);
        $firstname = s($user->firstname ?? get_string('student', 'local_scholarship'));
        $safesite = s($site);
        $safeexpiry = s($expirydate);

        $bodyhtml = "<p>" . get_string('email_greeting', 'local_scholarship', $firstname) . "</p>"
            . "<p>" . get_string('email_redeemed_body_html', 'local_scholarship', $safesite) . "</p>"
            . "<p><strong>" . get_string('email_redeemed_expiry_html', 'local_scholarship', $safeexpiry) . "</strong></p>"
            . "<p>" . get_string('email_contact_admin_html', 'local_scholarship') . "</p>";
        $firstnameplain = $user->firstname ?? get_string('student', 'local_scholarship');
        $bodytext = get_string('email_greeting', 'local_scholarship', $firstnameplain) . "\n\n"
            . get_string('email_redeemed_body_text', 'local_scholarship', $site) . "\n"
            . get_string('email_redeemed_expiry_text', 'local_scholarship', $expirydate) . "\n";

        return email_to_user($user, \core_user::get_noreply_user(), $subject, $bodytext, $bodyhtml);
    }

    /**
     * Send a warning before hard expiry.
     *
     * @param \stdClass $user Moodle user object.
     * @param int $timeexpires Expiry timestamp.
     * @return bool Whether Moodle accepted the email for sending.
     */
    public static function send_expiry_warning(\stdClass $user, int $timeexpires): bool {
        $site = get_site()->fullname;
        $expirydate = userdate($timeexpires, get_string('strftimedate', 'langconfig'));
        $subject = get_string('email_expiry_warning_subject', 'local_scholarship', $site);
        $firstname = s($user->firstname ?? get_string('student', 'local_scholarship'));
        $safesite = s($site);
        $safeexpiry = s($expirydate);

        $bodyhtml = "<p>" . get_string('email_greeting', 'local_scholarship', $firstname) . "</p>"
            . "<p>" . get_string('email_expiry_warning_body_html', 'local_scholarship', (object) [
                'site' => $safesite,
                'date' => $safeexpiry,
            ]) . "</p>"
            . "<p>" . get_string('email_contact_admin_html', 'local_scholarship') . "</p>";
        $firstnameplain = $user->firstname ?? get_string('student', 'local_scholarship');
        $bodytext = get_string('email_greeting', 'local_scholarship', $firstnameplain) . "\n\n"
            . get_string('email_expiry_warning_body_text', 'local_scholarship', (object) [
                'site' => $site,
                'date' => $expirydate,
            ]) . "\n";

        return email_to_user($user, \core_user::get_noreply_user(), $subject, $bodytext, $bodyhtml);
    }

    /**
     * Send an inactivity expiry notice.
     *
     * @param \stdClass $user Moodle user object.
     * @return bool Whether Moodle accepted the email for sending.
     */
    public static function send_inactivity_expiry_notice(\stdClass $user): bool {
        $site = get_site()->fullname;
        $subject = get_string('email_inactivity_expired_subject', 'local_scholarship', $site);
        $firstname = s($user->firstname ?? get_string('student', 'local_scholarship'));
        $safesite = s($site);

        $bodyhtml = "<p>" . get_string('email_greeting', 'local_scholarship', $firstname) . "</p>"
            . "<p>" . get_string('email_inactivity_expired_body_html', 'local_scholarship', $safesite) . "</p>"
            . "<p>" . get_string('email_contact_admin_html', 'local_scholarship') . "</p>";
        $firstnameplain = $user->firstname ?? get_string('student', 'local_scholarship');
        $bodytext = get_string('email_greeting', 'local_scholarship', $firstnameplain) . "\n\n"
            . get_string('email_inactivity_expired_body_text', 'local_scholarship', $site) . "\n";

        return email_to_user($user, \core_user::get_noreply_user(), $subject, $bodytext, $bodyhtml);
    }

    /**
     * Build a minimal recipient object for students who do not yet have Moodle accounts.
     *
     * @param string $email Email address.
     * @return \stdClass
     */
    private static function external_recipient(string $email): \stdClass {
        return (object) [
            'id' => -99,
            'email' => $email,
            'firstname' => get_string('student', 'local_scholarship'),
            'lastname' => '',
            'firstnamephonetic' => '',
            'lastnamephonetic' => '',
            'middlename' => '',
            'alternatename' => '',
            'maildisplay' => 1,
            'mailformat' => 1,
            'maildigest' => 0,
            'emailstop' => 0,
            'deleted' => 0,
            'suspended' => 0,
            'auth' => 'manual',
        ];
    }

    /**
     * Render the HTML code email.
     *
     * @param string $code Scholarship code.
     * @param string $url Redemption URL.
     * @param string $site Site name.
     * @return string
     */
    private static function render_code_email_html(string $code, string $url, string $site): string {
        $safeurl = s($url);
        $safesite = s($site);
        $safecode = s($code);

        $codestyle = 'font-family:monospace;font-size:28px;font-weight:bold;letter-spacing:4px;'
            . 'background:#f4f4f4;padding:16px 24px;border:2px dashed #999;'
            . 'display:inline-block;border-radius:6px;';
        $linkstyle = 'background:#0f6cbf;color:#fff;padding:12px 24px;border-radius:4px;'
            . 'text-decoration:none;font-weight:bold;display:inline-block;';

        return "<p>" . get_string('email_code_intro_html', 'local_scholarship', $safesite) . "</p>"
            . "<p><strong>" . get_string('email_code_label', 'local_scholarship') . "</strong></p>"
            . "<div style=\"margin:24px 0;text-align:center;\">"
            . "<span style=\"" . $codestyle . "\">"
            . $safecode . "</span></div>"
            . "<p><a href=\"" . $safeurl . "\" style=\"" . $linkstyle . "\">"
            . get_string('email_redeem_link', 'local_scholarship') . "</a></p>"
            . "<p style=\"color:#666;font-size:13px;\">"
            . get_string('email_redeem_fallback_html', 'local_scholarship', $safeurl) . "<br>"
            . get_string('email_code_rules_html', 'local_scholarship') . "</p>";
    }

    /**
     * Render the plain text code email.
     *
     * @param string $code Scholarship code.
     * @param string $url Redemption URL.
     * @param string $site Site name.
     * @return string
     */
    private static function render_code_email_text(string $code, string $url, string $site): string {
        return get_string('email_code_intro_text', 'local_scholarship', $site) . "\n\n"
            . get_string('email_code_text', 'local_scholarship', $code) . "\n\n"
            . get_string('email_redeem_text', 'local_scholarship', $url) . "\n\n"
            . get_string('email_code_rules_text', 'local_scholarship');
    }
}
