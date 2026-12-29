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
use mod_wordcards\local\mcp\tools;

/**
 * Creates a WordCards activity in a course section.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_activity extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'The course id'),
            'section' => new external_value(PARAM_INT, 'The section number, from list_activities'),
            'name' => new external_value(PARAM_TEXT, 'The name of the new activity'),
            'copyfrom' => new external_value(
                PARAM_INT,
                'The cmid of a WordCards activity to copy the settings of. 0 for the site defaults',
                VALUE_DEFAULT,
                0
            ),
            'settings' => settings::structure(
                'Settings that should differ from the defaults, or from the copied activity'
            ),
            'dryrun' => new external_value(PARAM_BOOL, 'True to check everything and save nothing', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Creates a WordCards activity in a course section.
     *
     * @param int $courseid
     * @param int $section
     * @param string $name
     * @param int $copyfrom
     * @param array $settings
     * @param bool $dryrun
     * @return array
     */
    public static function execute($courseid, $section, $name, $copyfrom = 0, $settings = [], $dryrun = false): array {
        $params = self::validate_parameters(
            self::execute_parameters(),
            compact('courseid', 'section', 'name', 'copyfrom', 'settings', 'dryrun')
        );
        self::validate_context(\context_course::instance($params['courseid']));
        $created = tools::create_activity(
            $params['courseid'],
            $params['section'],
            $params['name'],
            $params['copyfrom'],
            $params['settings'],
            $params['dryrun']
        );
        $values = [];
        foreach ($created['settings'] as $setting => $value) {
            $values[] = ['name' => $setting, 'value' => $value];
        }
        $url = new \moodle_url('/mod/wordcards/view.php', ['id' => $created['cmid']]);
        return [
            'created' => $created['cmid'] > 0,
            'cmid' => $created['cmid'],
            'url' => $created['cmid'] ? $url->out(false) : '',
            'settings' => $values,
        ];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'created' => new external_value(PARAM_BOOL, 'False for a dry run'),
            'cmid' => new external_value(PARAM_INT, 'The cmid of the new activity, or 0 for a dry run'),
            'url' => new external_value(PARAM_RAW, 'The address of the new activity'),
            'settings' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'The setting'),
                'value' => new external_value(PARAM_RAW, 'Its value'),
            ]), 'The settings it has, or would have'),
        ]);
    }
}
