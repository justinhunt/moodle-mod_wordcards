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
 * Changes settings of a WordCards activity.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_settings extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The cmid of the WordCards activity'),
            'settings' => settings::structure('The settings to change'),
            'dryrun' => new external_value(PARAM_BOOL, 'True to check everything and save nothing', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Changes settings of a WordCards activity.
     *
     * @param int $cmid
     * @param array $settings
     * @param bool $dryrun
     * @return array
     */
    public static function execute($cmid, $settings, $dryrun = false): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'settings', 'dryrun'));
        $mod = \mod_wordcards_module::get_by_cmid($params['cmid']);
        self::validate_context($mod->get_context());
        $mod->require_manage();
        require_capability('moodle/course:manageactivities', $mod->get_context());
        $result = settings::update($mod, $params['settings'], $params['dryrun']);
        return ['saved' => !$params['dryrun'] && $result['changes']] + $result;
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'saved' => new external_value(PARAM_BOOL, 'False for a dry run, or when nothing changed'),
            'changes' => new external_multiple_structure(new external_single_structure([
                'setting' => new external_value(PARAM_ALPHANUMEXT, 'The setting'),
                'before' => new external_value(PARAM_RAW, 'Its value before'),
                'after' => new external_value(PARAM_RAW, 'Its value after'),
            ]), 'The settings that changed, or would'),
            'warnings' => new external_multiple_structure(new external_value(PARAM_RAW, 'Something to tell the teacher')),
        ]);
    }
}
