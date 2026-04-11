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
 * French language strings for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Gestionnaire de bourses';
$string['privacy:metadata:codes'] = 'Codes de bourse émis et utilisés par les utilisateurs.';
$string['privacy:metadata:codes:code'] = 'La valeur du code de bourse.';
$string['privacy:metadata:codes:email'] = 'L\'adresse e-mail à laquelle le code a été émis.';
$string['privacy:metadata:codes:userid'] = 'L\'utilisateur qui a utilisé le code.';
$string['privacy:metadata:codes:status'] = 'Le statut actuel du code.';
$string['privacy:metadata:codes:created_by'] = 'L\'administrateur qui a émis le code.';
$string['privacy:metadata:codes:timecreated'] = 'La date d\'émission du code.';
$string['privacy:metadata:codes:timeredeemed'] = 'La date d\'utilisation du code.';
$string['privacy:metadata:codes:timeexpires'] = 'La date d\'expiration de la bourse activée.';
$string['privacy:metadata:codes:timeissueexpires'] = 'La date d\'expiration du code non utilisé.';
$string['privacy:metadata:codes:warning_sent'] = 'Indique si un avertissement d\'expiration a été envoyé.';
$string['privacy:metadata:codes:notes'] = 'Notes administratives concernant le code émis.';
$string['privacy:metadata:log'] = 'Journal d\'audit de l\'utilisation des bourses.';
$string['privacy:metadata:log:codeid'] = 'L\'enregistrement du code de bourse associé à la tentative.';
$string['privacy:metadata:log:userid'] = 'L\'utilisateur qui a tenté d\'utiliser le code.';
$string['privacy:metadata:log:code_entered'] = 'La valeur du code saisie lors de l\'utilisation.';
$string['privacy:metadata:log:result'] = 'Le résultat de la tentative d\'utilisation.';
$string['privacy:metadata:log:ip'] = 'L\'adresse IP utilisée pour la tentative.';
$string['privacy:metadata:log:timecreated'] = 'La date de la tentative d\'utilisation.';
$string['admin_title'] = 'Gestion des codes de bourse';
$string['redeem_title'] = 'Utiliser votre code de bourse';
$string['redeem_instructions'] = 'Saisissez le code reçu par e-mail. Ce code vous est personnel et activera un accès gratuit aux examens qui acceptent l\'accès par bourse.';
$string['issue_code_heading'] = 'Émettre un nouveau code de bourse';
$string['enter_code'] = 'Votre code de bourse';
$string['redeem_btn'] = 'Activer la bourse';
$string['redeem_success'] = 'Votre bourse a été activée.';
$string['already_has_scholarship'] = 'Vous avez une bourse active.';
$string['active_until'] = 'Votre bourse est valable jusqu\'au {$a}.';
$string['code_revoked'] = 'Code de bourse révoqué.';
$string['code_not_found'] = 'Code de bourse introuvable.';
$string['task_expire_scholarships'] = 'Faire expirer les codes de bourse';
$string['setting_inactivity_days'] = 'Expiration pour inactivité (jours)';
$string['setting_inactivity_days_desc'] = 'Faire expirer les bourses utilisées lorsqu\'un étudiant n\'a pas accédé à Moodle depuis ce nombre de jours.';
$string['setting_issue_expiry_days'] = 'Expiration des codes non utilisés (jours)';
$string['setting_issue_expiry_days_desc'] = 'Faire expirer les codes émis après ce nombre de jours si l\'étudiant ne les a pas utilisés.';
$string['setting_warning_days'] = 'E-mail d\'avertissement (jours avant expiration)';
$string['setting_warning_days_desc'] = 'Envoyer aux étudiants un avertissement d\'expiration ce nombre de jours avant l\'expiration définitive de la bourse.';
$string['error_invalid_code'] = 'Ce code n\'est pas valide. Vérifiez le code et réessayez, ou contactez votre administrateur.';
$string['error_already_redeemed'] = 'Ce code a déjà été utilisé.';
$string['error_code_expired'] = 'Ce code a expiré. Veuillez contacter votre administrateur.';
$string['error_code_already_exists'] = 'Une bourse active existe déjà pour cette adresse e-mail.';
$string['error_code_generation_failed'] = 'Impossible de générer un code de bourse unique. Veuillez réessayer.';
$string['error_user_already_has_scholarship'] = 'Vous avez déjà une bourse active.';
$string['email_code_subject'] = 'Votre code de bourse pour {$a}';
$string['email_redeemed_subject'] = 'Bourse activée - {$a}';
$string['email_expiry_warning_subject'] = 'Votre bourse expire bientôt - {$a}';
$string['email_inactivity_expired_subject'] = 'Votre bourse a expiré - {$a}';
$string['email_greeting'] = 'Bonjour {$a},';
$string['email_code_intro_html'] = 'Une bourse vous a été accordée sur <strong>{$a}</strong>. Cette bourse couvre les examens configurés pour accepter l\'accès par bourse.';
$string['email_code_intro_text'] = 'Une bourse vous a été accordée sur {$a}. Cette bourse couvre les examens configurés pour accepter l\'accès par bourse.';
$string['email_code_label'] = 'Votre code de bourse est :';
$string['email_code_text'] = 'Votre code : {$a}';
$string['email_redeem_link'] = 'Cliquez ici pour utiliser votre bourse';
$string['email_redeem_text'] = 'Utiliser à cette adresse : {$a}';
$string['email_redeem_fallback_html'] = 'Ou consultez : <a href="{$a}">{$a}</a>';
$string['email_code_rules_html'] = 'Ce code vous est personnel et ne peut pas être transféré. Il expire s\'il n\'est pas utilisé à temps ou après un an d\'utilisation active.';
$string['email_code_rules_text'] = 'Ce code vous est personnel et ne peut pas être transféré. Il expire s\'il n\'est pas utilisé à temps ou après un an d\'utilisation active.';
$string['email_redeemed_body_html'] = 'Votre bourse a été activée avec succès sur <strong>{$a}</strong>. Les examens configurés pour l\'accès par bourse sont maintenant disponibles sans frais.';
$string['email_redeemed_body_text'] = 'Votre bourse a été activée sur {$a}. Les examens configurés pour l\'accès par bourse sont maintenant disponibles sans frais.';
$string['email_redeemed_expiry_html'] = 'Votre bourse est valable jusqu\'au {$a}.';
$string['email_redeemed_expiry_text'] = 'Votre bourse est valable jusqu\'au {$a}.';
$string['email_expiry_warning_body_html'] = 'Votre bourse sur <strong>{$a->site}</strong> expirera le <strong>{$a->date}</strong>.';
$string['email_expiry_warning_body_text'] = 'Votre bourse sur {$a->site} expirera le {$a->date}.';
$string['email_inactivity_expired_body_html'] = 'Votre bourse sur <strong>{$a}</strong> a expiré pour cause d\'inactivité.';
$string['email_inactivity_expired_body_text'] = 'Votre bourse sur {$a} a expiré pour cause d\'inactivité.';
$string['email_contact_admin_html'] = 'Veuillez contacter votre administrateur si vous avez des questions.';
$string['student'] = 'Étudiant';
$string['status'] = 'Statut';
$string['status_issued'] = 'Émis';
$string['status_redeemed'] = 'Active';
$string['status_expired'] = 'Expiré';
$string['status_revoked'] = 'Révoqué';
$string['filter'] = 'Filtrer';
$string['allstatuses'] = 'Tous les statuts';
$string['searchplaceholder'] = 'Rechercher un e-mail ou un code';
$string['email'] = 'E-mail';
$string['code'] = 'Code';
$string['notes'] = 'Notes';
$string['notes_placeholder'] = 'Notes (facultatif)';
$string['issue_and_email'] = 'Émettre et envoyer le code par e-mail';
$string['issued'] = 'Émis';
$string['redeemed'] = 'Utilisé';
$string['expires'] = 'Expire';
$string['actions'] = 'Actions';
$string['revoke'] = 'Révoquer';
$string['confirm_revoke'] = 'Révoquer cette bourse ? L\'étudiant perdra l\'accès par bourse.';
$string['scholarship_issued'] = 'Bourse émise';
$string['scholarship_issued_detail'] = 'Le code a été envoyé par e-mail à {$a}.';
$string['copy'] = 'Copier';
$string['copy_hint'] = 'Ce code est lié à {$a} et ne peut être utilisé par aucun autre étudiant.';
$string['never'] = 'Jamais';
