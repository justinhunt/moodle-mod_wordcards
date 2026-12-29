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
 * Lists the courses where the user can add WordCards activities.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class list_courses extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'search' => new external_value(
                PARAM_TEXT,
                'Words to find in the name of any course the user can see. Empty for the courses they are enrolled in',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Lists the courses where the user can add WordCards activities.
     *
     * @param string $search
     * @return array
     */
    public static function execute($search = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('search'));
        self::validate_context(\context_system::instance());
        return ['courses' => tools::courses($params['search'])];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'courses' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'The course id, to pass as courseid'),
                'shortname' => new external_value(PARAM_RAW, 'The course short name'),
                'fullname' => new external_value(PARAM_RAW, 'The course full name'),
                'activities' => new external_value(PARAM_INT, 'WordCards activities in the course'),
            ])),
        ]);
    }
}
