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
use mod_wordcards\local\wordwizard\background;

/**
 * Lists the words of a WordCards activity.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class list_words extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The cmid of the WordCards activity'),
        ]);
    }

    /**
     * Lists the words of a WordCards activity.
     *
     * @param int $cmid
     * @return array
     */
    public static function execute($cmid): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid'));
        $mod = \mod_wordcards_module::get_by_cmid($params['cmid']);
        self::validate_context($mod->get_context());
        $mod->require_manage();
        $pending = background::pending($mod->get_id());
        return [
            'words' => tools::words($mod),
            'pendingwords' => $pending['words'],
            'retrying' => $pending['retrying'],
            'pendingimages' => $pending['images'] > 0,
        ];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'words' => new external_multiple_structure(new external_single_structure([
                'termid' => new external_value(PARAM_INT, 'The id of the word'),
                'term' => new external_value(PARAM_RAW, 'The word'),
                'definition' => new external_value(PARAM_RAW, 'Its definition'),
                'modelsentence' => new external_value(PARAM_RAW, 'Its example sentence'),
                'hasimage' => new external_value(PARAM_BOOL, 'Whether it has a picture'),
            ])),
            'pendingwords' => new external_value(PARAM_INT, 'Words still being added in the background'),
            'retrying' => new external_value(PARAM_INT, 'How many of those failed at least once and will be tried again'),
            'pendingimages' => new external_value(PARAM_BOOL, 'Whether pictures are still to be made'),
        ]);
    }
}
