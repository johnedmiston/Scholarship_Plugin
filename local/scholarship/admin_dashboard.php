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
 * Admin dashboard for scholarship code management.
 *
 * @package    local_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
$configpaths = [];
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $documentroot = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR);
    $configpaths[] = $documentroot . '/config.php';
    $configpaths[] = dirname($documentroot) . '/config.php';
}
$configpaths[] = __DIR__ . '/../../config.php';
$configpaths[] = __DIR__ . '/../../../config.php';

$configloaded = false;
foreach ($configpaths as $configpath) {
    if (is_readable($configpath)) {
        require_once($configpath);
        $configloaded = true;
        break;
    }
}
if (!$configloaded) {
    die('Moodle config.php could not be found.');
}
// phpcs:enable moodle.Files.MoodleInternal.MoodleInternalGlobalState

require_login();
$context = context_system::instance();
require_capability('local/scholarship:manage', $context);

$action = optional_param('action', '', PARAM_ALPHA);
$codeid = optional_param('codeid', 0, PARAM_INT);
$statusfilter = optional_param('status', '', PARAM_ALPHA);
$search = optional_param('search', '', PARAM_TEXT);

$url = new moodle_url('/local/scholarship/admin_dashboard.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('admin_title', 'local_scholarship'));
$PAGE->set_heading(get_string('admin_title', 'local_scholarship'));

$issuedcode = null;
$issuedemail = null;
$errormessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'issue') {
    require_sesskey();
    $email = required_param('email', PARAM_EMAIL);
    $notes = optional_param('notes', '', PARAM_TEXT);

    try {
        $issuedcode = \local_scholarship\manager::issue_code($email, (int) $USER->id, $notes);
        $issuedemail = clean_param($email, PARAM_EMAIL);
    } catch (Exception $exception) {
        $errormessage = $exception->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'revoke' && $codeid > 0) {
    require_sesskey();
    if (\local_scholarship\manager::revoke_code($codeid)) {
        redirect($url, get_string('code_revoked', 'local_scholarship'), null, \core\output\notification::NOTIFY_WARNING);
    }
    redirect($url, get_string('code_not_found', 'local_scholarship'), null, \core\output\notification::NOTIFY_ERROR);
}

$codes = \local_scholarship\manager::get_codes($statusfilter, $search);

$output = $PAGE->get_renderer('core');
echo $output->header();
echo $output->heading(get_string('admin_title', 'local_scholarship'));

if ($issuedcode !== null) {
    $copylabel = s(get_string('copy', 'local_scholarship'));
    $copyjs = "navigator.clipboard.writeText('" . s($issuedcode) . "');";
    $copyjs .= " this.textContent='Copied';";
    $copyjs .= " setTimeout(() => this.textContent='" . $copylabel . "', 2000);";

    $copybutton = html_writer::tag('button', get_string('copy', 'local_scholarship'), [
        'type' => 'button',
        'class' => 'btn btn-outline-primary',
        'onclick' => $copyjs,
    ]);

    $codeinput = html_writer::empty_tag('input', [
        'type' => 'text',
        'id' => 'new-code-display',
        'value' => $issuedcode,
        'readonly' => 'readonly',
        'class' => 'form-control font-monospace',
        'style' => 'max-width: 320px; font-size: 1.25rem; letter-spacing: .12rem; font-weight: 700;',
    ]);

    echo html_writer::div(
        html_writer::div(
            html_writer::tag('strong', get_string('scholarship_issued', 'local_scholarship')) . ' ' .
            get_string('scholarship_issued_detail', 'local_scholarship', s($issuedemail)),
            'alert alert-success'
        ) .
        html_writer::div($codeinput . $copybutton, 'd-flex flex-wrap align-items-center gap-2 mb-2') .
        html_writer::tag(
            'p',
            get_string('copy_hint', 'local_scholarship', s($issuedemail)),
            ['class' => 'text-muted small']
        ),
        'mb-4'
    );
}

if ($errormessage !== null) {
    echo $output->notification(s($errormessage), \core\output\notification::NOTIFY_ERROR);
}

$formurl = new moodle_url('/local/scholarship/admin_dashboard.php', ['action' => 'issue']);
echo html_writer::start_div('card mb-4');
echo html_writer::start_div('card-body');
echo html_writer::tag('h3', get_string('issue_code_heading', 'local_scholarship'), ['class' => 'h5 card-title']);
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $formurl->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::start_div('row g-2');
echo html_writer::div(html_writer::empty_tag('input', [
    'type' => 'email',
    'name' => 'email',
    'class' => 'form-control',
    'placeholder' => 'student@example.com',
    'required' => 'required',
]), 'col-md-5');
echo html_writer::div(html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'notes',
    'class' => 'form-control',
    'placeholder' => get_string('notes_placeholder', 'local_scholarship'),
]), 'col-md-4');
echo html_writer::div(html_writer::tag('button', get_string('issue_and_email', 'local_scholarship'), [
    'type' => 'submit',
    'class' => 'btn btn-success w-100',
]), 'col-md-3');
echo html_writer::end_div();
echo html_writer::end_tag('form');
echo html_writer::end_div();
echo html_writer::end_div();

$filterurl = new moodle_url('/local/scholarship/admin_dashboard.php');
echo html_writer::start_tag('form', ['class' => 'row g-2 mb-3', 'method' => 'get', 'action' => $filterurl->out(false)]);
echo html_writer::div(html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'search',
    'class' => 'form-control',
    'placeholder' => get_string('searchplaceholder', 'local_scholarship'),
    'value' => $search,
]), 'col-md-4');

$options = [
    '' => get_string('allstatuses', 'local_scholarship'),
    \local_scholarship\manager::STATUS_ISSUED => get_string('status_issued', 'local_scholarship'),
    \local_scholarship\manager::STATUS_REDEEMED => get_string('status_redeemed', 'local_scholarship'),
    \local_scholarship\manager::STATUS_EXPIRED => get_string('status_expired', 'local_scholarship'),
    \local_scholarship\manager::STATUS_REVOKED => get_string('status_revoked', 'local_scholarship'),
];
echo html_writer::div(html_writer::select($options, 'status', $statusfilter, false, ['class' => 'form-select']), 'col-md-3');
echo html_writer::div(html_writer::tag('button', get_string('filter', 'local_scholarship'), [
    'type' => 'submit',
    'class' => 'btn btn-primary w-100',
]), 'col-md-2');
echo html_writer::end_tag('form');

$table = new html_table();
$table->attributes['class'] = 'table table-striped table-hover table-sm';
$table->head = [
    get_string('code', 'local_scholarship'),
    get_string('email', 'local_scholarship'),
    get_string('status', 'local_scholarship'),
    get_string('issued', 'local_scholarship'),
    get_string('redeemed', 'local_scholarship'),
    get_string('expires', 'local_scholarship'),
    get_string('notes', 'local_scholarship'),
    get_string('actions', 'local_scholarship'),
];
$table->data = [];

foreach ($codes as $code) {
    $revokeurl = new moodle_url('/local/scholarship/admin_dashboard.php', [
        'action' => 'revoke',
        'codeid' => $code->id,
        'sesskey' => sesskey(),
    ]);

    $actions = '';
    $revokable = [
        \local_scholarship\manager::STATUS_ISSUED,
        \local_scholarship\manager::STATUS_REDEEMED,
    ];
    if (in_array($code->status, $revokable, true)) {
        $actions = html_writer::link($revokeurl, get_string('revoke', 'local_scholarship'), [
            'class' => 'btn btn-sm btn-danger',
            'onclick' => "return confirm('" . s(get_string('confirm_revoke', 'local_scholarship')) . "');",
        ]);
    }

    $timeredeemed = !empty($code->timeredeemed)
        ? userdate($code->timeredeemed, get_string('strftimedate', 'langconfig'))
        : get_string('never', 'local_scholarship');
    $timeexpires = !empty($code->timeexpires)
        ? userdate($code->timeexpires, get_string('strftimedate', 'langconfig'))
        : get_string('never', 'local_scholarship');

    $row = new html_table_row([
        html_writer::tag('code', s($code->code)),
        s($code->email),
        html_writer::span(
            s(get_string('status_' . $code->status, 'local_scholarship')),
            'badge ' . local_scholarship_status_badge_class($code->status)
        ),
        userdate($code->timecreated, get_string('strftimedate', 'langconfig')),
        $timeredeemed,
        $timeexpires,
        s($code->notes ?? ''),
        $actions,
    ]);
    $expiringsoon = $code->status === \local_scholarship\manager::STATUS_REDEEMED
        && !empty($code->timeexpires)
        && $code->timeexpires < time() + (14 * DAYSECS);
    if ($expiringsoon) {
        $row->attributes['class'] = 'table-warning';
    }
    $table->data[] = $row;
}

echo html_writer::table($table);
echo $output->footer();

/**
 * Map scholarship status to Bootstrap badge classes used by Moodle themes.
 *
 * @param string $status Scholarship status.
 * @return string
 */
function local_scholarship_status_badge_class(string $status): string {
    switch ($status) {
        case \local_scholarship\manager::STATUS_ISSUED:
            return 'bg-primary';
        case \local_scholarship\manager::STATUS_REDEEMED:
            return 'bg-success';
        case \local_scholarship\manager::STATUS_REVOKED:
            return 'bg-danger';
        case \local_scholarship\manager::STATUS_EXPIRED:
        default:
            return 'bg-secondary';
    }
}
