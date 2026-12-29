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
 * Adds words to a WordCards activity.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class add_words extends external_api {
    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The cmid of the WordCards activity'),
            'words' => new external_multiple_structure(new external_single_structure([
                'term' => new external_value(PARAM_TEXT, 'The word'),
                'senseid' => new external_value(
                    PARAM_ALPHANUM,
                    'The meaning you chose from lookup_words. Left out, the dictionary\'s first is used, right or not',
                    VALUE_DEFAULT,
                    ''
                ),
                'definition' => new external_value(
                    PARAM_TEXT,
                    'Your own definition, in the language of the definitions, when no meaning of the dictionary fits',
                    VALUE_DEFAULT,
                    ''
                ),
                'modelsentence' => new external_value(
                    PARAM_TEXT,
                    'With your own definition: an example sentence, in the language taught',
                    VALUE_DEFAULT,
                    ''
                ),
                'sourcedefinition' => new external_value(
                    PARAM_TEXT,
                    'With your own definition, when it is not in English: the same in English',
                    VALUE_DEFAULT,
                    ''
                ),
            ]), 'The words to add'),
            'withimages' => new external_value(
                PARAM_BOOL,
                'Also make a picture for each word added, in the background. This costs money',
                VALUE_DEFAULT,
                false
            ),
        ]);
    }

    /**
     * Adds words to a WordCards activity.
     *
     * @param int $cmid
     * @param array $words
     * @param bool $withimages
     * @return array
     */
    public static function execute($cmid, $words, $withimages = false): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'words', 'withimages'));
        $mod = \mod_wordcards_module::get_by_cmid($params['cmid']);
        self::validate_context($mod->get_context());
        $mod->require_manage();
        return ['results' => tools::add_words($mod, $params['words'], $params['withimages'])];
    }

    /**
     * Describes the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'results' => new external_multiple_structure(new external_single_structure([
                'term' => new external_value(PARAM_RAW, 'The word'),
                'status' => new external_value(
                    PARAM_ALPHA,
                    'added, queued (the site adds it in a few minutes: do not send it again), alreadyinset, notfound '
                        . 'or failed'
                ),
                'termid' => new external_value(PARAM_INT, 'The id of the word, once added'),
                'definition' => new external_value(PARAM_RAW, 'The definition it was given'),
                'message' => new external_value(PARAM_RAW, 'Why it was not added'),
            ])),
        ]);
    }
}
