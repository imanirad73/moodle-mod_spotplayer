<?php
// This file is part of Moodle - https://moodle.org/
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
 * Upgrade steps for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin database schema.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool
 */
function xmldb_spotplayer_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112900) {
        // The watermark text now comes from a profile field chosen in each activity.
        $table = new xmldb_table('spotplayer');
        $field = new xmldb_field('watermarkfield', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'email', 'accesslimit');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        unset_config('watermarktemplate', 'mod_spotplayer');

        upgrade_mod_savepoint(true, 2026112900, 'spotplayer');
    }

    if ($oldversion < 2026113000) {
        // Optional per-activity device limits sent with new licences (SpotPlayer device.p0 to p6).
        $table = new xmldb_table('spotplayer');
        $fields = [
            new xmldb_field('devicelimits', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'watermarkfield'),
            new xmldb_field('devall', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '2', 'devicelimits'),
            new xmldb_field('devwindows', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'devall'),
            new xmldb_field('devmacos', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'devwindows'),
            new xmldb_field('devlinux', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'devmacos'),
            new xmldb_field('devandroid', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'devlinux'),
            new xmldb_field('devios', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'devandroid'),
            new xmldb_field('devweb', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'devios'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_mod_savepoint(true, 2026113000, 'spotplayer');
    }

    return true;
}
