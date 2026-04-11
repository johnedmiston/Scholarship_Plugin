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
 * Spanish language strings for local_scholarship.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Gestor de becas';
$string['privacy:metadata:codes'] = 'Códigos de beca emitidos y canjeados por usuarios.';
$string['privacy:metadata:codes:code'] = 'El valor del código de beca.';
$string['privacy:metadata:codes:email'] = 'La dirección de correo electrónico a la que se emitió el código.';
$string['privacy:metadata:codes:userid'] = 'El usuario que canjeó el código.';
$string['privacy:metadata:codes:status'] = 'El estado actual del código.';
$string['privacy:metadata:codes:created_by'] = 'El usuario administrador que emitió el código.';
$string['privacy:metadata:codes:timecreated'] = 'La hora en que se emitió el código.';
$string['privacy:metadata:codes:timeredeemed'] = 'La hora en que se canjeó el código.';
$string['privacy:metadata:codes:timeexpires'] = 'La hora en que vence la beca canjeada.';
$string['privacy:metadata:codes:timeissueexpires'] = 'La hora en que vence el código no canjeado.';
$string['privacy:metadata:codes:warning_sent'] = 'Indica si se ha enviado un aviso de vencimiento.';
$string['privacy:metadata:codes:notes'] = 'Notas administrativas sobre el código emitido.';
$string['privacy:metadata:log'] = 'Registro de auditoría de canjes de becas.';
$string['privacy:metadata:log:codeid'] = 'El registro del código de beca relacionado con el intento.';
$string['privacy:metadata:log:userid'] = 'El usuario que intentó el canje.';
$string['privacy:metadata:log:code_entered'] = 'El valor del código introducido durante el canje.';
$string['privacy:metadata:log:result'] = 'El resultado del intento de canje.';
$string['privacy:metadata:log:ip'] = 'La dirección IP utilizada para el intento.';
$string['privacy:metadata:log:timecreated'] = 'La hora del intento de canje.';
$string['admin_title'] = 'Gestión de códigos de beca';
$string['redeem_title'] = 'Canjear su código de beca';
$string['redeem_instructions'] = 'Introduzca el código que recibió por correo electrónico. El código es personal y activará el acceso gratuito a los exámenes configurados para aceptar acceso por beca.';
$string['issue_code_heading'] = 'Emitir nuevo código de beca';
$string['enter_code'] = 'Su código de beca';
$string['redeem_btn'] = 'Activar beca';
$string['redeem_success'] = 'Su beca se ha activado.';
$string['already_has_scholarship'] = 'Tiene una beca activa.';
$string['active_until'] = 'Su beca es válida hasta {$a}.';
$string['code_revoked'] = 'Código de beca revocado.';
$string['code_not_found'] = 'Código de beca no encontrado.';
$string['task_expire_scholarships'] = 'Vencer códigos de beca';
$string['setting_inactivity_days'] = 'Vencimiento por inactividad (días)';
$string['setting_inactivity_days_desc'] = 'Vencer las becas canjeadas cuando un estudiante no haya accedido a Moodle durante esta cantidad de días.';
$string['setting_issue_expiry_days'] = 'Vencimiento de códigos no canjeados (días)';
$string['setting_issue_expiry_days_desc'] = 'Vencer los códigos emitidos después de esta cantidad de días si el estudiante no los ha canjeado.';
$string['setting_warning_days'] = 'Correo de aviso (días antes del vencimiento)';
$string['setting_warning_days_desc'] = 'Enviar a los estudiantes un aviso de vencimiento esta cantidad de días antes del vencimiento definitivo de la beca.';
$string['error_invalid_code'] = 'Ese código no es válido. Compruebe el código e inténtelo de nuevo, o contacte con su administrador.';
$string['error_already_redeemed'] = 'Ese código ya ha sido usado.';
$string['error_code_expired'] = 'Ese código ha vencido. Contacte con su administrador.';
$string['error_code_already_exists'] = 'Ya existe una beca activa para esa dirección de correo electrónico.';
$string['error_code_generation_failed'] = 'No se pudo generar un código de beca único. Inténtelo de nuevo.';
$string['error_user_already_has_scholarship'] = 'Ya tiene una beca activa.';
$string['email_code_subject'] = 'Su código de beca para {$a}';
$string['email_redeemed_subject'] = 'Beca activada - {$a}';
$string['email_expiry_warning_subject'] = 'Su beca vence pronto - {$a}';
$string['email_inactivity_expired_subject'] = 'Su beca ha vencido - {$a}';
$string['email_greeting'] = 'Hola {$a},';
$string['email_code_intro_html'] = 'Se le ha concedido una beca en <strong>{$a}</strong>. Esta beca cubre los exámenes configurados para aceptar acceso por beca.';
$string['email_code_intro_text'] = 'Se le ha concedido una beca en {$a}. Esta beca cubre los exámenes configurados para aceptar acceso por beca.';
$string['email_code_label'] = 'Su código de beca es:';
$string['email_code_text'] = 'Su código: {$a}';
$string['email_redeem_link'] = 'Haga clic aquí para canjear su beca';
$string['email_redeem_text'] = 'Canjear en: {$a}';
$string['email_redeem_fallback_html'] = 'O visite: <a href="{$a}">{$a}</a>';
$string['email_code_rules_html'] = 'Este código es personal y no se puede transferir. Vence si no se canjea a tiempo o después de un año de uso activo.';
$string['email_code_rules_text'] = 'Este código es personal y no se puede transferir. Vence si no se canjea a tiempo o después de un año de uso activo.';
$string['email_redeemed_body_html'] = 'Su beca se ha activado correctamente en <strong>{$a}</strong>. Los exámenes configurados para acceso por beca ya están disponibles sin coste.';
$string['email_redeemed_body_text'] = 'Su beca se ha activado en {$a}. Los exámenes configurados para acceso por beca ya están disponibles sin coste.';
$string['email_redeemed_expiry_html'] = 'Su beca es válida hasta {$a}.';
$string['email_redeemed_expiry_text'] = 'Su beca es válida hasta {$a}.';
$string['email_expiry_warning_body_html'] = 'Su beca en <strong>{$a->site}</strong> vencerá el <strong>{$a->date}</strong>.';
$string['email_expiry_warning_body_text'] = 'Su beca en {$a->site} vencerá el {$a->date}.';
$string['email_inactivity_expired_body_html'] = 'Su beca en <strong>{$a}</strong> ha vencido por inactividad.';
$string['email_inactivity_expired_body_text'] = 'Su beca en {$a} ha vencido por inactividad.';
$string['email_contact_admin_html'] = 'Contacte con su administrador si tiene alguna pregunta.';
$string['student'] = 'Estudiante';
$string['status'] = 'Estado';
$string['status_issued'] = 'Emitido';
$string['status_redeemed'] = 'Activa';
$string['status_expired'] = 'Vencida';
$string['status_revoked'] = 'Revocada';
$string['filter'] = 'Filtrar';
$string['allstatuses'] = 'Todos los estados';
$string['searchplaceholder'] = 'Buscar correo electrónico o código';
$string['email'] = 'Correo electrónico';
$string['code'] = 'Código';
$string['notes'] = 'Notas';
$string['notes_placeholder'] = 'Notas (opcional)';
$string['issue_and_email'] = 'Emitir y enviar código por correo';
$string['issued'] = 'Emitido';
$string['redeemed'] = 'Canjeado';
$string['expires'] = 'Vence';
$string['actions'] = 'Acciones';
$string['revoke'] = 'Revocar';
$string['confirm_revoke'] = '¿Revocar esta beca? El estudiante perderá el acceso por beca.';
$string['scholarship_issued'] = 'Beca emitida';
$string['scholarship_issued_detail'] = 'El código se ha enviado por correo electrónico a {$a}.';
$string['copy'] = 'Copiar';
$string['copy_hint'] = 'Este código está vinculado a {$a} y ningún otro estudiante puede usarlo.';
$string['never'] = 'Nunca';
