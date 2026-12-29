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
use mod_wordcards\local\mcp\tools;

/**
 * Lists the sections of a course and the WordCards activities in them.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class list_activities extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'The course id'),
        ]);
    }

    /**
     * Lists the sections of a course and the WordCards activities in them.
     *
     * @param int $courseid
     * @return array
     */
    public static function execute($courseid): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('courseid'));
        $context = \context_course::instance($params['courseid']);
        self::validate_context($context);
        require_capability('mod/wordcards:addinstance', $context);
        return ['sections' => tools::activities($params['courseid'])];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'sections' => new external_multiple_structure(new external_single_structure([
                'section' => new external_value(PARAM_INT, 'The section number, to pass as section'),
                'name' => new external_value(PARAM_RAW, 'The section name'),
                'visible' => new external_value(PARAM_BOOL, 'Whether students can see the section'),
                'activities' => new external_multiple_structure(new external_single_structure([
                    'cmid' => new external_value(PARAM_INT, 'The id the other tools take as cmid'),
                    'name' => new external_value(PARAM_RAW, 'The activity name'),
                    'visible' => new external_value(PARAM_BOOL, 'Whether students can see the activity'),
                    'words' => new external_value(PARAM_INT, 'How many words it has'),
                    'ttslanguage' => new external_value(PARAM_RAW, 'The language taught'),
                    'deflanguage' => new external_value(PARAM_RAW, 'The language of the definitions'),
                ])),
            ])),
        ]);
    }
}
