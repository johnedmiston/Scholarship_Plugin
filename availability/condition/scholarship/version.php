<?php
// This file is part of the Cybermissions Scholarship Plugin.

/**
 * Version information for availability_scholarship.
 *
 * @package    availability_scholarship
 * @author     Oliver Earl <oliver@oliverearl.co.uk>
 * @author     John Edmiston <johned@cybermissions.org>
 * @copyright  2026 Cybermissions
 * @license    http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'availability_scholarship';
$plugin->version = 2026041100;
$plugin->requires = 2025100600; // Moodle 5.1.
$plugin->maturity = MATURITY_ALPHA;
$plugin->release = '0.1.0';
$plugin->dependencies = [
    'local_scholarship' => 2026041100,
];
