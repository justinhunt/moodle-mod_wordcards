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

/**
 * Services definition.
 *
 * @package    mod_wordcards
 * @author     Frédéric Massart - FMCorz.net
 * @copyright  2016 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$functions = array(

    'mod_wordcards_mark_as_seen' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'mark_as_seen',
        'description' => 'Mark a term as seen.',
        'capabilities'=> 'mod/wordcards:view',
        'type'        => 'write',
        'ajax'        => true,
    ),

    'mod_wordcards_report_successful_association' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'report_successful_association',
        'description' => 'Reports a successful association of terms.',
        'capabilities'=> 'mod/wordcards:view',
        'type'        => 'write',
        'ajax'        => true,
    ),

    'mod_wordcards_report_failed_association' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'report_failed_association',
        'description' => 'Reports a failed association of terms.',
        'capabilities'=> 'mod/wordcards:view',
        'type'        => 'write',
        'ajax'        => true,
    ),

    'mod_wordcards_check_by_phonetic' => array(
            'classname'   => 'mod_wordcards_external',
            'methodname'  => 'check_by_phonetic',
            'description' => 'compares a spoken phrase to a correct phrase by phoneme' ,
            'capabilities'=> 'mod/wordcards:view',
            'type'        => 'read',
            'ajax'        => true,
    ),

    'mod_wordcards_report_step_grade' => array(
            'classname'   => 'mod_wordcards_external',
            'methodname'  => 'report_step_grade',
            'description' => 'Reports the grade of a step',
            'capabilities'=> 'mod/wordcards:view',
            'type'        => 'write',
            'ajax'        => true,
    ),
    'mod_wordcards_complete_learn' => [
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'complete_learn',
        'description' => 'Records that the user has been through the words, and which they already knew',
        'capabilities' => 'mod/wordcards:view',
        'type'        => 'write',
        'ajax'        => true,
    ],
    'mod_wordcards_submit_mform' => array(
                'classname'   => 'mod_wordcards_external',
                'methodname'  => 'submit_mform',
                'description' => 'saves or edits term/def form',
                'capabilities'=> 'mod/wordcards:manage',
                'type'        => 'write',
                'ajax'        => true,
     ),
    'mod_wordcards_submit_newterm' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'submit_newterm',
        'description' => 'saves a new term in the db',
        'capabilities'=> 'mod/wordcards:manage',
        'type'        => 'write',
        'ajax'        => true,
    ),
    'mod_wordcards_sync_sentence_translations' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'sync_sentence_translations',
        'description' => 'fetches translated example sentences for terms that do not have them',
        'capabilities'=> 'mod/wordcards:manage',
        'type'        => 'write',
        'ajax'        => true,
    ),
    'mod_wordcards_complete_translations' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'complete_translations',
        'description' => 'queues words to have their missing translations filled in by the site AI',
        'capabilities'=> 'mod/wordcards:manage, mod/wordcards:useai',
        'type'        => 'write',
        'ajax'        => true,
    ),
    'mod_wordcards_create_senses' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'create_senses',
        'description' => 'suggests meanings, with the site AI, for a word the dictionary does not have',
        'capabilities'=> 'mod/wordcards:manage, mod/wordcards:useai',
        'type'        => 'write',
        'ajax'        => true,
    ),
    'mod_wordcards_search_dictionary' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'search_dictionary',
        'description' => 'search dictionary term in the db',
        'capabilities'=> 'mod/wordcards:manage',
        'type'        => 'read',
        'ajax'        => true,
    ),

    'mod_wordcards_set_my_words' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'set_my_words',
        'description' => 'Set a word as being in my words or not',
        'capabilities'=> 'mod/wordcards:view',
        'type'        => 'write',
        'ajax'        => true,
    ),

    'mod_wordcards_report_successful_learnclaim' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'report_successful_learnclaim',
        'description' => 'Reports a successful claim that a term is learned(or known).',
        'capabilities'=> 'mod/wordcards:view',
        'type'        => 'write',
        'ajax'        => true,
    ),

    'mod_wordcards_set_user_preference' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'set_user_preference',
        'description' => 'Sets a wordcards user preference',
        'capabilities'=> 'mod/wordcards:view',
        'type'        => 'write',
        'ajax'        => true,
    ),

     'mod_wordcards_generate_image' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'generate_image',
        'description' => 'Generates an image based on the provided prompt',
        'capabilities' => 'mod/wordcards:manage',
        'type'        => 'write',
        'ajax'        => true,
    ),

    'mod_wordcards_queue_words' => [
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'queue_words',
        'description' => 'Queue words to be looked up and added in the background',
        'capabilities' => 'mod/wordcards:manage',
        'type'        => 'write',
        'ajax'        => true,
    ],
    'mod_wordcards_queue_images' => [
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'queue_images',
        'description' => 'Queue pictures to be made in the background for the words that have none',
        'capabilities' => 'mod/wordcards:manage',
        'type'        => 'write',
        'ajax'        => true,
    ],
    'mod_wordcards_get_background_status' => [
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'get_background_status',
        'description' => 'What is still to be done in the background for an activity',
        'capabilities' => 'mod/wordcards:manage',
        'type'        => 'read',
        'ajax'        => true,
    ],
    'mod_wordcards_generate_bulk_images' => array(
        'classname'   => 'mod_wordcards_external',
        'methodname'  => 'generate_bulk_images',
        'description' => 'Generates images based on the provided prompts',
        'capabilities' => 'mod/wordcards:manage',
        'type'        => 'write',
        'ajax'        => true,
    ),

    // The tools for AI clients (mcp.php), in the WordCards MCP Service below. Not callable by ajax: the
    // activity pages have their own functions above.
    'mod_wordcards_list_courses' => [
        'classname' => 'mod_wordcards\\external\\list_courses',
        'methodname' => 'execute',
        'description' => 'List the courses where the user can add WordCards activities. Call this first when the course '
            . 'id is not known.',
        'type' => 'read',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
    'mod_wordcards_list_activities' => [
        'classname' => 'mod_wordcards\\external\\list_activities',
        'methodname' => 'execute',
        'description' => 'List the sections of a course in order, with the WordCards activities in each: cmid, name, '
            . 'visibility, number of words and languages.',
        'type' => 'read',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
    'mod_wordcards_get_settings' => [
        'classname' => 'mod_wordcards\\external\\get_settings',
        'methodname' => 'execute',
        'description' => 'Read the settings of a WordCards activity, or the defaults for a new one, with what each '
            . 'setting means and the values it allows.',
        'type' => 'read',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
    'mod_wordcards_create_activity' => [
        'classname' => 'mod_wordcards\\external\\create_activity',
        'methodname' => 'execute',
        'description' => 'Create a WordCards activity in a course section. copyfrom copies the settings of an existing '
            . 'activity, and settings changes any of them. It has no words until add_words is called.',
        'type' => 'write',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
    'mod_wordcards_update_settings' => [
        'classname' => 'mod_wordcards\\external\\update_settings',
        'methodname' => 'execute',
        'description' => 'Change settings of a WordCards activity. Settings left out keep their values.',
        'type' => 'write',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
    'mod_wordcards_list_words' => [
        'classname' => 'mod_wordcards\\external\\list_words',
        'methodname' => 'execute',
        'description' => 'List the words of a WordCards activity with their definitions and example sentences, and how '
            . 'many are still being added in the background.',
        'type' => 'read',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
    'mod_wordcards_lookup_words' => [
        'classname' => 'mod_wordcards\\external\\lookup_words',
        'methodname' => 'execute',
        'description' => 'Look words up in the Poodll dictionary and list the meanings of each. Adds nothing. Call this '
            . 'before add_words, and choose the meaning that fits the passage, lesson or request.',
        'type' => 'read',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
    'mod_wordcards_add_words' => [
        'classname' => 'mod_wordcards\\external\\add_words',
        'methodname' => 'execute',
        'description' => 'Add words to a WordCards activity, each with the senseid of the meaning you chose from '
            . 'lookup_words, or with a definition of your own.',
        'type' => 'write',
        'capabilities' => 'mod/wordcards:addinstance',
        'loginrequired' => true,
    ],
);

$services = [
    'WordCards MCP Service' => [
        'shortname' => 'wordcardsmcpservice',
        'functions' => [
            'mod_wordcards_list_courses',
            'mod_wordcards_list_activities',
            'mod_wordcards_get_settings',
            'mod_wordcards_create_activity',
            'mod_wordcards_update_settings',
            'mod_wordcards_list_words',
            'mod_wordcards_lookup_words',
            'mod_wordcards_add_words',
        ],
        'enabled' => 1,
        'requiredcapability' => 'mod/wordcards:usemcp',
        'restrictedusers' => 0,
        'downloadfiles' => 0,
        'uploadfiles' => 0,
    ],
];
