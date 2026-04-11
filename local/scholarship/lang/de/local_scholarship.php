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
 * German language strings for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Stipendienverwaltung';
$string['privacy:metadata:codes'] = 'Von Nutzern eingeloste und ausgegebene Stipendiencodes.';
$string['privacy:metadata:codes:code'] = 'Der Wert des Stipendiencodes.';
$string['privacy:metadata:codes:email'] = 'Die E-Mail-Adresse, an die der Code ausgegeben wurde.';
$string['privacy:metadata:codes:userid'] = 'Der Nutzer, der den Code eingelost hat.';
$string['privacy:metadata:codes:status'] = 'Der aktuelle Status des Codes.';
$string['privacy:metadata:codes:created_by'] = 'Der Administrator, der den Code ausgegeben hat.';
$string['privacy:metadata:codes:timecreated'] = 'Der Zeitpunkt, zu dem der Code ausgegeben wurde.';
$string['privacy:metadata:codes:timeredeemed'] = 'Der Zeitpunkt, zu dem der Code eingelost wurde.';
$string['privacy:metadata:codes:timeexpires'] = 'Der Zeitpunkt, zu dem das eingeloste Stipendium abläuft.';
$string['privacy:metadata:codes:timeissueexpires'] = 'Der Zeitpunkt, zu dem der nicht eingeloste Code abläuft.';
$string['privacy:metadata:codes:warning_sent'] = 'Ob eine Ablaufwarnung gesendet wurde.';
$string['privacy:metadata:codes:notes'] = 'Administratornotizen zum ausgegebenen Code.';
$string['privacy:metadata:log'] = 'Audit-Protokoll der Stipendieneinlosungen.';
$string['privacy:metadata:log:codeid'] = 'Der mit dem Versuch verknüpfte Stipendiencode-Datensatz.';
$string['privacy:metadata:log:userid'] = 'Der Nutzer, der die Einlösung versucht hat.';
$string['privacy:metadata:log:code_entered'] = 'Der bei der Einlösung eingegebene Codewert.';
$string['privacy:metadata:log:result'] = 'Das Ergebnis des Einlösungsversuchs.';
$string['privacy:metadata:log:ip'] = 'Die für den Versuch verwendete IP-Adresse.';
$string['privacy:metadata:log:timecreated'] = 'Der Zeitpunkt des Einlösungsversuchs.';
$string['admin_title'] = 'Stipendiencode-Verwaltung';
$string['redeem_title'] = 'Ihren Stipendiencode einlösen';
$string['redeem_instructions'] = 'Geben Sie den Code ein, den Sie per E-Mail erhalten haben. Der Code ist persönlich und aktiviert kostenlosen Zugang zu Prüfungen, die Stipendienzugang zulassen.';
$string['issue_code_heading'] = 'Neuen Stipendiencode ausgeben';
$string['enter_code'] = 'Ihr Stipendiencode';
$string['redeem_btn'] = 'Stipendium aktivieren';
$string['redeem_success'] = 'Ihr Stipendium wurde aktiviert.';
$string['already_has_scholarship'] = 'Sie haben ein aktives Stipendium.';
$string['active_until'] = 'Ihr Stipendium ist bis {$a} gültig.';
$string['code_revoked'] = 'Stipendiencode widerrufen.';
$string['code_not_found'] = 'Stipendiencode nicht gefunden.';
$string['task_expire_scholarships'] = 'Stipendiencodes ablaufen lassen';
$string['setting_inactivity_days'] = 'Ablauf wegen Inaktivität (Tage)';
$string['setting_inactivity_days_desc'] = 'Eingelöste Stipendien ablaufen lassen, wenn ein Student Moodle seit dieser Anzahl von Tagen nicht aufgerufen hat.';
$string['setting_issue_expiry_days'] = 'Ablauf nicht eingelöster Codes (Tage)';
$string['setting_issue_expiry_days_desc'] = 'Ausgegebene Codes nach dieser Anzahl von Tagen ablaufen lassen, wenn der Student sie nicht eingelöst hat.';
$string['setting_warning_days'] = 'Warn-E-Mail (Tage vor Ablauf)';
$string['setting_warning_days_desc'] = 'Studenten diese Anzahl von Tagen vor dem endgültigen Ablauf des Stipendiums eine Ablaufwarnung senden.';
$string['error_invalid_code'] = 'Dieser Code ist nicht gültig. Prüfen Sie den Code und versuchen Sie es erneut oder wenden Sie sich an Ihren Administrator.';
$string['error_already_redeemed'] = 'Dieser Code wurde bereits verwendet.';
$string['error_code_expired'] = 'Dieser Code ist abgelaufen. Bitte wenden Sie sich an Ihren Administrator.';
$string['error_code_already_exists'] = 'Für diese E-Mail-Adresse existiert bereits ein aktives Stipendium.';
$string['error_code_generation_failed'] = 'Es konnte kein eindeutiger Stipendiencode generiert werden. Bitte versuchen Sie es erneut.';
$string['error_user_already_has_scholarship'] = 'Sie haben bereits ein aktives Stipendium.';
$string['email_code_subject'] = 'Ihr Stipendiencode für {$a}';
$string['email_redeemed_subject'] = 'Stipendium aktiviert - {$a}';
$string['email_expiry_warning_subject'] = 'Ihr Stipendium läuft bald ab - {$a}';
$string['email_inactivity_expired_subject'] = 'Ihr Stipendium ist abgelaufen - {$a}';
$string['email_greeting'] = 'Hallo {$a},';
$string['email_code_intro_html'] = 'Ihnen wurde auf <strong>{$a}</strong> ein Stipendium gewährt. Dieses Stipendium deckt Prüfungen ab, die für Stipendienzugang konfiguriert sind.';
$string['email_code_intro_text'] = 'Ihnen wurde auf {$a} ein Stipendium gewährt. Dieses Stipendium deckt Prüfungen ab, die für Stipendienzugang konfiguriert sind.';
$string['email_code_label'] = 'Ihr Stipendiencode lautet:';
$string['email_code_text'] = 'Ihr Code: {$a}';
$string['email_redeem_link'] = 'Klicken Sie hier, um Ihr Stipendium einzulösen';
$string['email_redeem_text'] = 'Einlösen unter: {$a}';
$string['email_redeem_fallback_html'] = 'Oder besuchen Sie: <a href="{$a}">{$a}</a>';
$string['email_code_rules_html'] = 'Dieser Code ist persönlich und nicht übertragbar. Er läuft ab, wenn er nicht rechtzeitig eingelöst wird oder nach einem Jahr aktiver Nutzung.';
$string['email_code_rules_text'] = 'Dieser Code ist persönlich und nicht übertragbar. Er läuft ab, wenn er nicht rechtzeitig eingelöst wird oder nach einem Jahr aktiver Nutzung.';
$string['email_redeemed_body_html'] = 'Ihr Stipendium wurde auf <strong>{$a}</strong> erfolgreich aktiviert. Prüfungen, die für Stipendienzugang konfiguriert sind, sind jetzt kostenlos verfügbar.';
$string['email_redeemed_body_text'] = 'Ihr Stipendium wurde auf {$a} aktiviert. Prüfungen, die für Stipendienzugang konfiguriert sind, sind jetzt kostenlos verfügbar.';
$string['email_redeemed_expiry_html'] = 'Ihr Stipendium ist bis {$a} gültig.';
$string['email_redeemed_expiry_text'] = 'Ihr Stipendium ist bis {$a} gültig.';
$string['email_expiry_warning_body_html'] = 'Ihr Stipendium auf <strong>{$a->site}</strong> läuft am <strong>{$a->date}</strong> ab.';
$string['email_expiry_warning_body_text'] = 'Ihr Stipendium auf {$a->site} läuft am {$a->date} ab.';
$string['email_inactivity_expired_body_html'] = 'Ihr Stipendium auf <strong>{$a}</strong> ist wegen Inaktivität abgelaufen.';
$string['email_inactivity_expired_body_text'] = 'Ihr Stipendium auf {$a} ist wegen Inaktivität abgelaufen.';
$string['email_contact_admin_html'] = 'Bitte wenden Sie sich an Ihren Administrator, wenn Sie Fragen haben.';
$string['student'] = 'Student';
$string['status'] = 'Status';
$string['status_issued'] = 'Ausgegeben';
$string['status_redeemed'] = 'Aktiv';
$string['status_expired'] = 'Abgelaufen';
$string['status_revoked'] = 'Widerrufen';
$string['filter'] = 'Filtern';
$string['allstatuses'] = 'Alle Status';
$string['searchplaceholder'] = 'E-Mail oder Code suchen';
$string['email'] = 'E-Mail';
$string['code'] = 'Code';
$string['notes'] = 'Notizen';
$string['notes_placeholder'] = 'Notizen (optional)';
$string['issue_and_email'] = 'Code ausgeben und per E-Mail senden';
$string['issued'] = 'Ausgegeben';
$string['redeemed'] = 'Eingelöst';
$string['expires'] = 'Läuft ab';
$string['actions'] = 'Aktionen';
$string['revoke'] = 'Widerrufen';
$string['confirm_revoke'] = 'Dieses Stipendium widerrufen? Der Student verliert den Stipendienzugang.';
$string['scholarship_issued'] = 'Stipendium ausgegeben';
$string['scholarship_issued_detail'] = 'Der Code wurde per E-Mail an {$a} gesendet.';
$string['copy'] = 'Kopieren';
$string['copy_hint'] = 'Dieser Code ist an {$a} gebunden und kann von keinem anderen Studenten verwendet werden.';
$string['never'] = 'Nie';
