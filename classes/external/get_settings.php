<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_wordcards\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_wordcards\local\mcp\settings;

/**
 * Reads the settings of a WordCards activity, or the defaults for a new one.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_settings extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(
                PARAM_INT,
                'The cmid of the WordCards activity, or 0 for the defaults of a new activity',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Reads the settings of a WordCards activity, or the defaults for a new one.
     *
     * @param int $cmid
     * @return array
     */
    public static function execute($cmid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid'));
        if ($params['cmid']) {
            $mod = \mod_wordcards_module::get_by_cmid($params['cmid']);
            self::validate_context($mod->get_context());
            $mod->require_manage();
            $values = settings::current($mod);
        } else {
            self::validate_context(\context_system::instance());
            $values = settings::defaults();
        }
        $values = settings::to_client($values);
        $ret = [];
        foreach (settings::definitions() as $name => $def) {
            $allowed = [];
            foreach ($def->labels as $value => $label) {
                $allowed[] = ['value' => $value, 'meaning' => $label];
            }
            $ret[] = [
                'name' => $name,
                'value' => $values[$name] ?? '',
                'description' => $def->description,
                'type' => $def->type,
                'allowed' => $allowed,
                'min' => $def->min,
                'max' => $def->max,
            ];
        }
        return ['settings' => $ret];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'settings' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'The setting'),
                'value' => new external_value(PARAM_RAW, 'Its value'),
                'description' => new external_value(PARAM_RAW, 'What it does'),
                'type' => new external_value(PARAM_ALPHA, 'text, html, boolean, number, choice or list'),
                'allowed' => new external_multiple_structure(new external_single_structure([
                    'value' => new external_value(PARAM_RAW, 'The value to send'),
                    'meaning' => new external_value(PARAM_RAW, 'What it is called on the site'),
                ]), 'The values a choice or a list allows'),
                'min' => new external_value(PARAM_INT, 'The lowest value of a number'),
                'max' => new external_value(PARAM_INT, 'The highest value of a number'),
            ])),
        ]);
    }
}
