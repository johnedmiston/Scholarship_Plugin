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
 * Student scholarship redemption page.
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
require_capability('local/scholarship:redeem', $context);

$url = new moodle_url('/local/scholarship/redeem.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('redeem_title', 'local_scholarship'));
$PAGE->set_heading(get_string('redeem_title', 'local_scholarship'));

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $code = required_param('code', PARAM_ALPHANUMEXT);
    $result = \local_scholarship\manager::redeem_code($code, $USER);
}

$output = $PAGE->get_renderer('core');
echo $output->header();
echo $output->heading(get_string('redeem_title', 'local_scholarship'));

$active = \local_scholarship\manager::get_active_scholarship((int) $USER->id);
if ($active && $result === null) {
    $expiry = userdate($active->timeexpires, get_string('strftimedate', 'langconfig'));
    echo $output->notification(
        get_string('already_has_scholarship', 'local_scholarship') . ' ' .
            get_string('active_until', 'local_scholarship', $expiry),
        \core\output\notification::NOTIFY_INFO
    );
    echo $output->footer();
    exit;
}

if ($result !== null) {
    if (!empty($result['success'])) {
        $expiry = userdate($result['expires'], get_string('strftimedate', 'langconfig'));
        echo $output->notification(
            get_string('redeem_success', 'local_scholarship') . ' ' .
                get_string('active_until', 'local_scholarship', $expiry),
            \core\output\notification::NOTIFY_SUCCESS
        );
    } else {
        echo $output->notification(s($result['reason']), \core\output\notification::NOTIFY_ERROR);
    }
}

echo html_writer::start_div('card', ['style' => 'max-width: 520px;']);
echo html_writer::start_div('card-body');
echo html_writer::tag('p', get_string('redeem_instructions', 'local_scholarship'));
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::start_div('mb-3');
echo html_writer::tag('label', get_string('enter_code', 'local_scholarship'), ['for' => 'code', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'class' => 'form-control font-monospace',
    'id' => 'code',
    'name' => 'code',
    'maxlength' => '32',
    'required' => 'required',
    'placeholder' => 'A3F2C891D4E60B72',
    'autocomplete' => 'off',
    'style' => 'font-size: 1.125rem; letter-spacing: .12rem; text-transform: uppercase;',
]);
echo html_writer::end_div();
echo html_writer::tag('button', get_string('redeem_btn', 'local_scholarship'), [
    'type' => 'submit',
    'class' => 'btn btn-primary',
]);
echo html_writer::end_tag('form');
echo html_writer::end_div();
echo html_writer::end_div();

echo $output->footer();
