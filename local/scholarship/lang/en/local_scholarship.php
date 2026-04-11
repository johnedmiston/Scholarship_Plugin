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

/**
 * English language strings for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Scholarship Manager';
$string['privacy:metadata:codes'] = 'Scholarship codes issued and redeemed by users.';
$string['privacy:metadata:codes:code'] = 'The scholarship code value.';
$string['privacy:metadata:codes:email'] = 'The email address to which the code was issued.';
$string['privacy:metadata:codes:userid'] = 'The user who redeemed the code.';
$string['privacy:metadata:codes:status'] = 'The current code status.';
$string['privacy:metadata:codes:created_by'] = 'The admin user who issued the code.';
$string['privacy:metadata:codes:timecreated'] = 'The time the code was issued.';
$string['privacy:metadata:codes:timeredeemed'] = 'The time the code was redeemed.';
$string['privacy:metadata:codes:timeexpires'] = 'The time the redeemed scholarship expires.';
$string['privacy:metadata:codes:timeissueexpires'] = 'The time the unredeemed code expires.';
$string['privacy:metadata:codes:warning_sent'] = 'Whether an expiry warning has been sent.';
$string['privacy:metadata:codes:notes'] = 'Admin notes about the issued code.';
$string['privacy:metadata:log'] = 'Scholarship redemption audit log.';
$string['privacy:metadata:log:codeid'] = 'The scholarship code record related to the attempt.';
$string['privacy:metadata:log:userid'] = 'The user who attempted redemption.';
$string['privacy:metadata:log:code_entered'] = 'The code value entered during redemption.';
$string['privacy:metadata:log:result'] = 'The redemption attempt result.';
$string['privacy:metadata:log:ip'] = 'The IP address used for the attempt.';
$string['privacy:metadata:log:timecreated'] = 'The time of the redemption attempt.';
$string['admin_title'] = 'Scholarship Code Management';
$string['redeem_title'] = 'Redeem Your Scholarship Code';
$string['redeem_instructions'] = 'Enter the code you received by email. The code is personal to you and will activate free access to exams that allow scholarship access.';
$string['issue_code_heading'] = 'Issue New Scholarship Code';
$string['enter_code'] = 'Your scholarship code';
$string['redeem_btn'] = 'Activate Scholarship';
$string['redeem_success'] = 'Your scholarship has been activated.';
$string['already_has_scholarship'] = 'You have an active scholarship.';
$string['active_until'] = 'Your scholarship is valid until {$a}.';
$string['code_revoked'] = 'Scholarship code revoked.';
$string['code_not_found'] = 'Scholarship code not found.';
$string['task_expire_scholarships'] = 'Expire scholarship codes';
$string['setting_inactivity_days'] = 'Inactivity expiry (days)';
$string['setting_inactivity_days_desc'] = 'Expire redeemed scholarships when a student has not accessed Moodle for this many days.';
$string['setting_issue_expiry_days'] = 'Unredeemed code expiry (days)';
$string['setting_issue_expiry_days_desc'] = 'Expire issued codes after this many days if the student has not redeemed them.';
$string['setting_warning_days'] = 'Warning email (days before expiry)';
$string['setting_warning_days_desc'] = 'Send students an expiry warning this many days before the scholarship hard expiry.';
$string['error_invalid_code'] = 'That code is not valid. Please check the code and try again, or contact your administrator.';
$string['error_already_redeemed'] = 'That code has already been used.';
$string['error_code_expired'] = 'That code has expired. Please contact your administrator.';
$string['error_code_already_exists'] = 'An active scholarship already exists for that email address.';
$string['error_code_generation_failed'] = 'A unique scholarship code could not be generated. Please try again.';
$string['error_user_already_has_scholarship'] = 'You already have an active scholarship.';
$string['email_code_subject'] = 'Your scholarship code for {$a}';
$string['email_redeemed_subject'] = 'Scholarship activated - {$a}';
$string['email_expiry_warning_subject'] = 'Your scholarship is expiring soon - {$a}';
$string['email_inactivity_expired_subject'] = 'Your scholarship has expired - {$a}';
$string['email_greeting'] = 'Hello {$a},';
$string['email_code_intro_html'] = 'You have been granted a scholarship on <strong>{$a}</strong>. This scholarship covers exams configured to accept scholarship access.';
$string['email_code_intro_text'] = 'You have been granted a scholarship on {$a}. This scholarship covers exams configured to accept scholarship access.';
$string['email_code_label'] = 'Your scholarship code is:';
$string['email_code_text'] = 'Your code: {$a}';
$string['email_redeem_link'] = 'Click here to redeem your scholarship';
$string['email_redeem_text'] = 'Redeem at: {$a}';
$string['email_redeem_fallback_html'] = 'Or visit: <a href="{$a}">{$a}</a>';
$string['email_code_rules_html'] = 'This code is personal to you and cannot be transferred. It expires if not redeemed in time or after one year of active use.';
$string['email_code_rules_text'] = 'This code is personal to you and cannot be transferred. It expires if not redeemed in time or after one year of active use.';
$string['email_redeemed_body_html'] = 'Your scholarship has been successfully activated on <strong>{$a}</strong>. Exams configured for scholarship access are now available at no cost.';
$string['email_redeemed_body_text'] = 'Your scholarship has been activated on {$a}. Exams configured for scholarship access are now available at no cost.';
$string['email_redeemed_expiry_html'] = 'Your scholarship is valid until {$a}.';
$string['email_redeemed_expiry_text'] = 'Your scholarship is valid until {$a}.';
$string['email_expiry_warning_body_html'] = 'Your scholarship on <strong>{$a->site}</strong> will expire on <strong>{$a->date}</strong>.';
$string['email_expiry_warning_body_text'] = 'Your scholarship on {$a->site} will expire on {$a->date}.';
$string['email_inactivity_expired_body_html'] = 'Your scholarship on <strong>{$a}</strong> has expired due to inactivity.';
$string['email_inactivity_expired_body_text'] = 'Your scholarship on {$a} has expired due to inactivity.';
$string['email_contact_admin_html'] = 'Please contact your administrator if you have any questions.';
$string['student'] = 'Student';
$string['status'] = 'Status';
$string['status_issued'] = 'Issued';
$string['status_redeemed'] = 'Active';
$string['status_expired'] = 'Expired';
$string['status_revoked'] = 'Revoked';
$string['filter'] = 'Filter';
$string['allstatuses'] = 'All statuses';
$string['searchplaceholder'] = 'Search email or code';
$string['email'] = 'Email';
$string['code'] = 'Code';
$string['notes'] = 'Notes';
$string['notes_placeholder'] = 'Notes (optional)';
$string['issue_and_email'] = 'Issue and email code';
$string['issued'] = 'Issued';
$string['redeemed'] = 'Redeemed';
$string['expires'] = 'Expires';
$string['actions'] = 'Actions';
$string['revoke'] = 'Revoke';
$string['confirm_revoke'] = 'Revoke this scholarship? The student will lose scholarship access.';
$string['scholarship_issued'] = 'Scholarship issued';
$string['scholarship_issued_detail'] = 'The code has been emailed to {$a}.';
$string['copy'] = 'Copy';
$string['copy_hint'] = 'This code is bound to {$a} and cannot be used by any other student.';
$string['never'] = 'Never';
