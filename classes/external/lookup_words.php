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
 * Looks words up in the dictionary, for a WordCards activity. Adds nothing.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lookup_words extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The cmid of the WordCards activity'),
            'words' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'A word'),
                'The words, at most ' . tools::MAX_LOOKUP
            ),
        ]);
    }

    /**
     * Looks words up in the dictionary, for a WordCards activity. Adds nothing.
     *
     * @param int $cmid
     * @param array $words
     * @return array
     */
    public static function execute($cmid, $words): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'words'));
        $mod = \mod_wordcards_module::get_by_cmid($params['cmid']);
        self::validate_context($mod->get_context());
        $mod->require_manage();
        return ['words' => tools::lookup_words($mod, $params['words'])];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'words' => new external_multiple_structure(new external_single_structure([
                'term' => new external_value(PARAM_RAW, 'The word'),
                'status' => new external_value(
                    PARAM_ALPHA,
                    'found, notfound, failed (the dictionary could not be reached: try again) or notreached '
                        . '(there was no time for it: send it again)'
                ),
                'senses' => new external_multiple_structure(new external_single_structure([
                    'senseid' => new external_value(PARAM_ALPHANUM, 'The id of this meaning, for add_words'),
                    'definition' => new external_value(PARAM_RAW, 'The definition, in the language of the definitions'),
                    'sourcedefinition' => new external_value(PARAM_RAW, 'The definition in English'),
                    'modelsentence' => new external_value(PARAM_RAW, 'An example sentence'),
                ]), 'The meanings, in the order of the dictionary, which is not always the commonest first'),
            ])),
        ]);
    }
}
