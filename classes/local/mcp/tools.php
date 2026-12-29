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

namespace mod_wordcards\local\mcp;

use mod_wordcards\cbcredentials;
use mod_wordcards\constants;
use mod_wordcards\local\wordwizard\background;
use mod_wordcards\local\wordwizard\word_adder;
use mod_wordcards\task\generate_word_images;
use mod_wordcards\utils;

/**
 * The WordCards tools as external clients (MCP) and the command line use them.
 *
 * Errors a client can put right are moodle_exceptions with their own strings, because a web
 * service only passes on the message of an exception, and that of an invalid_parameter_exception
 * says nothing about what was wrong.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tools {
    /** @var int How many words to ask the dictionary for at once. A new word can take it 10 seconds or more. */
    const BATCH = 5;

    /** @var int No new batch is started after this many seconds, so a client does not time out. */
    const TIME_BUDGET = 30;

    /** @var int The most words lookup_words takes. */
    const MAX_LOOKUP = 10;

    /** @var int The most courses a search returns. */
    const MAX_COURSES = 50;

    /**
     * Whether the current user can add and set up WordCards activities in a course.
     *
     * @param \context_course $context
     * @return bool
     */
    protected static function can_create(\context_course $context): bool {
        return has_all_capabilities(['mod/wordcards:addinstance', 'moodle/course:manageactivities'], $context);
    }

    /**
     * The courses the current user can add WordCards activities to.
     *
     * @param string $search words to find in any course the user can see, or empty for the courses they are enrolled in
     * @return array each id, shortname, fullname and activities (how many WordCards activities it has)
     */
    public static function courses(string $search = ''): array {
        global $DB;
        if (trim($search) !== '') {
            $courses = \core_course_category::search_courses(
                ['search' => $search],
                ['limit' => self::MAX_COURSES],
                ['mod/wordcards:addinstance']
            );
        } else {
            $courses = enrol_get_my_courses(['id', 'shortname', 'fullname'], 'fullname ASC');
        }
        $ret = [];
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            if (!self::can_create($context)) {
                continue;
            }
            $ret[] = [
                'id' => (int) $course->id,
                'shortname' => format_string($course->shortname, true, ['context' => $context]),
                'fullname' => format_string($course->fullname, true, ['context' => $context]),
                'activities' => $DB->count_records(constants::M_TABLE, ['course' => $course->id]),
            ];
        }
        return $ret;
    }

    /**
     * The sections of a course and the WordCards activities in them.
     *
     * @param int $courseid
     * @return array sections, each section (number), name, visible and activities
     */
    public static function activities(int $courseid): array {
        global $DB;
        $modinfo = get_fast_modinfo($courseid);
        $records = $DB->get_records(constants::M_TABLE, ['course' => $courseid], '', 'id, ttslanguage, deflanguage');
        $counts = $DB->get_records_sql_menu(
            'SELECT t.modid, COUNT(t.id)
               FROM {' . constants::M_TERMSTABLE . '} t
               JOIN {' . constants::M_TABLE . '} w ON w.id = t.modid
              WHERE w.course = :courseid AND t.deleted = 0
           GROUP BY t.modid',
            ['courseid' => $courseid]
        );
        $sections = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            $activities = [];
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (
                    $cm->modname !== constants::M_MODNAME || $cm->deletioninprogress || !$cm->uservisible
                    || !isset($records[$cm->instance])
                ) {
                    continue;
                }
                $activities[] = [
                    'cmid' => (int) $cm->id,
                    'name' => $cm->get_formatted_name(),
                    'visible' => (bool) $cm->visible,
                    'words' => (int) ($counts[$cm->instance] ?? 0),
                    'ttslanguage' => $records[$cm->instance]->ttslanguage,
                    'deflanguage' => $records[$cm->instance]->deflanguage,
                ];
            }
            $sections[] = [
                'section' => (int) $section->section,
                'name' => get_section_name($courseid, $section),
                'visible' => (bool) $section->visible,
                'activities' => $activities,
            ];
        }
        return $sections;
    }

    /**
     * Create an activity.
     *
     * The caller checks that the user may see the course. That they may add an activity, and
     * manage the one it is made from, is checked here.
     *
     * @param int $courseid
     * @param int $sectionnum the section's number in the course
     * @param string $name
     * @param int $copyfrom the cmid of an activity to copy the settings of, or 0 for the site's defaults
     * @param array $given settings by name, on top of those
     * @param bool $dryrun check and report, without creating anything
     * @return array cmid (0 for a dry run) and settings (name => value)
     */
    public static function create_activity(
        int $courseid,
        int $sectionnum,
        string $name,
        int $copyfrom,
        array $given,
        bool $dryrun
    ): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->libdir . '/filelib.php');

        $context = \context_course::instance($courseid);
        require_capability('mod/wordcards:addinstance', $context);
        require_capability('moodle/course:manageactivities', $context);
        // Core would make a section that is not there.
        if (!get_fast_modinfo($courseid)->get_section_info($sectionnum)) {
            throw new \moodle_exception('mcp_nosection', constants::M_COMPONENT, '', $sectionnum);
        }

        $source = null;
        if ($copyfrom) {
            $source = \mod_wordcards_module::get_by_cmid($copyfrom);
            $source->require_manage();
            $values = settings::copy_from($source->get_mod());
        } else {
            $values = settings::defaults();
        }
        $values = settings::clean(['name' => $name] + $given) + $values + ['intro' => ''];
        if (!empty($values['visible'])) {
            require_capability('moodle/course:activityvisibility', $context);
        }
        self::check_scale((int) $values['grade'], $courseid);
        $clientsettings = settings::to_client($values);
        if ($dryrun) {
            return ['cmid' => 0, 'settings' => $clientsettings];
        }

        $moduleinfo = (object) $values;
        // The activity's own code packs these from the checkboxes of the settings form.
        unset($moduleinfo->freemodeoptions);
        $free = utils::unpack_freemode_options(['freemodeoptions' => $values['freemodeoptions']]);
        foreach ($free as $field => $value) {
            $moduleinfo->{$field} = $value;
        }
        unset($moduleinfo->intro);
        $moduleinfo->introeditor = ['text' => $values['intro'], 'format' => FORMAT_HTML, 'itemid' => IGNORE_FILE_MERGE];
        $moduleinfo->modulename = constants::M_MODNAME;
        $moduleinfo->course = $courseid;
        $moduleinfo->section = $sectionnum;
        $moduleinfo->viewstart = 0;
        $moduleinfo->viewend = 0;
        $moduleinfo->masterinstance = constants::M_PUSHMODE_NONE;
        foreach (self::course_module_fields($source) as $field => $value) {
            $moduleinfo->{$field} = $value;
        }
        $created = create_module($moduleinfo);
        return ['cmid' => (int) $created->coursemodule, 'settings' => $clientsettings];
    }

    /**
     * A scale of one course cannot grade an activity of another.
     *
     * @param int $grade the grade setting: a scale when it is below 0
     * @param int $courseid the course the activity will be in
     */
    protected static function check_scale(int $grade, int $courseid): void {
        global $DB;
        if ($grade >= 0) {
            return;
        }
        $scalecourse = $DB->get_field('scale', 'courseid', ['id' => -$grade]);
        if ($scalecourse === false || ($scalecourse != 0 && $scalecourse != $courseid)) {
            throw new \moodle_exception('mcp_scale', constants::M_COMPONENT);
        }
    }

    /**
     * What a new activity needs that is not stored in its own table: completion, the grade to pass, and AI.
     *
     * @param \mod_wordcards_module|null $source the activity it is made from, if any
     * @return array field => value, as the settings form names them
     */
    protected static function course_module_fields(?\mod_wordcards_module $source): array {
        global $DB;
        $fields = [];
        // Core stores the AI actions that are not sent as off, where the settings form has them on.
        $aiactions = ['generate_text' => 1, 'generate_image' => 1, 'summarise_text' => 1, 'explain_text' => 1];
        if ($source) {
            $cm = $DB->get_record('course_modules', ['id' => $source->get_cmid()], '*', MUST_EXIST);
            $fields['completion'] = $cm->completion;
            $fields['completionview'] = $cm->completionview;
            if ($cm->completiongradeitemnumber !== null) {
                $fields['completionusegrade'] = 1;
                $fields['completiongradeitemnumber'] = $cm->completiongradeitemnumber;
                $fields['completionpassgrade'] = $cm->completionpassgrade;
            }
            $gradepass = $DB->get_field('grade_items', 'gradepass', [
                'itemtype' => 'mod',
                'itemmodule' => constants::M_MODNAME,
                'iteminstance' => $source->get_id(),
                'itemnumber' => 0,
            ]);
            if ($gradepass !== false) {
                $fields['gradepass'] = $gradepass;
            }
            // These columns came with Moodle 5.0.
            if (isset($cm->enableaitools)) {
                $fields['enableaitools'] = $cm->enableaitools;
            }
            if (!empty($cm->enabledaiactions)) {
                $aiactions = json_decode($cm->enabledaiactions, true) ?: [];
            }
        }
        foreach ($aiactions as $action => $enabled) {
            $fields['action-' . $action] = (int) !empty($enabled);
        }
        return $fields;
    }

    /**
     * The words of an activity.
     *
     * @param \mod_wordcards_module $mod
     * @return array each termid, term, definition, modelsentence and hasimage
     */
    public static function words(\mod_wordcards_module $mod): array {
        $words = [];
        foreach ($mod->get_term_records() as $term) {
            $words[] = [
                'termid' => (int) $term->id,
                'term' => (string) $term->term,
                'definition' => (string) $term->definition,
                'modelsentence' => (string) $term->model_sentence,
                'hasimage' => !empty($term->image),
            ];
        }
        return $words;
    }

    /**
     * Check that the dictionary can be used for an activity.
     *
     * @param \mod_wordcards_module $mod
     */
    public static function require_dictionary(\mod_wordcards_module $mod): void {
        if (!cbcredentials::has_credentials()) {
            throw new \moodle_exception('mcp_nocredentials', constants::M_COMPONENT);
        }
        $deflang = $mod->get_mod()->deflanguage;
        $sourcelang = utils::fetch_rcdic_lang($mod->get_mod()->ttslanguage);
        if (!in_array($deflang, utils::get_lookup_deflangs($sourcelang))) {
            throw new \moodle_exception('mcp_nodictionary', constants::M_COMPONENT, '', $deflang);
        }
    }

    /**
     * Look words up, a few at a time, until they are done or the time is up.
     *
     * Answers are kept for a day, so that adding a word just looked up does not look it up again.
     *
     * @param \mod_wordcards_module $mod
     * @param string[] $words
     * @return array the words that were looked up, in lower case => an entry (see word_adder::read_entry()),
     *     or null if the lookup failed. Words there was no time for are left out.
     */
    public static function lookup(\mod_wordcards_module $mod, array $words): array {
        $sourcelang = utils::fetch_rcdic_lang($mod->get_mod()->ttslanguage);
        $deflang = $mod->get_mod()->deflanguage;
        $cache = \cache::make(constants::M_COMPONENT, 'dictionary');
        $entries = [];
        $todo = [];
        foreach ($words as $word) {
            $key = \core_text::strtolower($word);
            $entry = $cache->get(self::cache_key($sourcelang, $deflang, $word));
            if ($entry) {
                $entries[$key] = $entry;
            } else {
                $todo[$key] = $word;
            }
        }
        $started = time();
        foreach (array_chunk($todo, self::BATCH, true) as $number => $batch) {
            if ($number && time() - $started >= self::TIME_BUDGET) {
                break;
            }
            \core_php_time_limit::raise(180);
            $found = [];
            foreach (word_adder::lookup(implode(',', $batch), $sourcelang, $deflang) ?? [] as $entry) {
                $found[\core_text::strtolower($entry['term'])] = $entry;
            }
            foreach ($batch as $key => $word) {
                $entry = $found[$key] ?? null;
                if ($entry && empty($entry['failed'])) {
                    $entries[$key] = $entry;
                    if ($entry['found']) {
                        $cache->set(self::cache_key($sourcelang, $deflang, $word), $entry);
                    }
                } else {
                    $entries[$key] = null;
                }
            }
        }
        return $entries;
    }

    /**
     * Where the answer for a word is kept.
     *
     * @param string $sourcelang
     * @param string $deflang
     * @param string $word
     * @return string
     */
    public static function cache_key(string $sourcelang, string $deflang, string $word): string {
        return sha1($sourcelang . '|' . $deflang . '|' . \core_text::strtolower($word));
    }

    /**
     * An id for a meaning of a word. It is made from the text, so it does not depend on the order of the
     * dictionary's answer, and a meaning that has since changed is not mistaken for the one chosen.
     *
     * @param array $sense from word_adder::read_entry()
     * @return string
     */
    public static function sense_id(array $sense): string {
        return substr(sha1($sense['definition'] . '|' . $sense['sourcedefinition'] . '|' . $sense['modelsentence']), 0, 12);
    }

    /**
     * The meanings of words, for a client to choose from.
     *
     * @param \mod_wordcards_module $mod
     * @param string[] $words
     * @return array each term, status (found, notfound, failed or notreached) and senses
     */
    public static function lookup_words(\mod_wordcards_module $mod, array $words): array {
        self::require_dictionary($mod);
        $words = background::clean_words($words);
        if (!$words || count($words) > self::MAX_LOOKUP) {
            throw new \moodle_exception('mcp_wordcount', constants::M_COMPONENT, '', self::MAX_LOOKUP);
        }
        foreach ($words as $word) {
            if (strpos($word, ',') !== false) {
                throw new \moodle_exception('mcp_comma', constants::M_COMPONENT, '', s($word));
            }
        }
        $entries = self::lookup($mod, $words);
        $ret = [];
        foreach ($words as $word) {
            $key = \core_text::strtolower($word);
            $senses = [];
            foreach ($entries[$key]['senses'] ?? [] as $sense) {
                if ($sense['hasdefinition']) {
                    $senses[] = [
                        'senseid' => self::sense_id($sense),
                        'definition' => $sense['definition'],
                        'sourcedefinition' => $sense['sourcedefinition'],
                        'modelsentence' => $sense['modelsentence'],
                    ];
                }
            }
            if (!array_key_exists($key, $entries)) {
                $status = 'notreached';
            } else if ($entries[$key] === null) {
                $status = 'failed';
            } else {
                $status = $senses ? 'found' : 'notfound';
            }
            $ret[] = ['term' => $word, 'status' => $status, 'senses' => $senses];
        }
        return $ret;
    }

    /**
     * Add words to an activity.
     *
     * @param \mod_wordcards_module $mod
     * @param array $given each term, and optionally senseid, or definition, sourcedefinition and modelsentence
     * @param bool $withimages also have a picture made for each word added
     * @return array one result per word: term, status (added, queued, alreadyinset, notfound or failed),
     *     termid, definition and message
     */
    public static function add_words(\mod_wordcards_module $mod, array $given, bool $withimages): array {
        if (!$given || count($given) > background::MAX_WORDS) {
            throw new \moodle_exception('mcp_wordcount', constants::M_COMPONENT, '', background::MAX_WORDS);
        }
        // Say what is wrong with the list before adding any of it.
        $lookups = [];
        foreach ($given as $i => $word) {
            $term = trim($word['term']);
            $given[$i]['term'] = $term;
            if ($term === '' || \core_text::strlen($term) > 255) {
                throw new \moodle_exception('mcp_badterm', constants::M_COMPONENT, '', $i + 1);
            }
            $given[$i]['definition'] = trim($word['definition'] ?? '');
            if ($given[$i]['definition'] === '') {
                if (strpos($term, ',') !== false) {
                    throw new \moodle_exception('mcp_comma', constants::M_COMPONENT, '', s($term));
                }
                if (trim($word['modelsentence'] ?? '') !== '') {
                    throw new \moodle_exception('mcp_sentenceonly', constants::M_COMPONENT, '', s($term));
                }
                if (!utils::term_exists($mod->get_id(), $term)) {
                    $lookups[] = $term;
                }
            }
        }
        if ($lookups) {
            self::require_dictionary($mod);
        }

        $results = [];
        $entries = $lookups ? self::lookup($mod, background::clean_words($lookups)) : [];
        $queue = [];
        foreach ($given as $word) {
            $result = self::add_word($mod, $word, $entries);
            if ($result['status'] === 'queued') {
                $queue[] = $word['term'];
            }
            $results[] = $result;
        }
        if ($queue) {
            background::queue_words($mod, $queue, $mod->get_mod()->deflanguage, false);
        }
        if ($withimages) {
            $new = array_filter($results, function ($result) {
                return in_array($result['status'], ['added', 'queued']);
            });
            if ($new) {
                generate_word_images::queue($mod->get_id(), array_column($new, 'term'));
            }
        }
        return $results;
    }

    /**
     * Add one word, from what the client sent or the dictionary's answer.
     *
     * @param \mod_wordcards_module $mod
     * @param array $word as for add_words()
     * @param array $entries from lookup()
     * @return array as for add_words(). A queued word is still to be queued.
     */
    protected static function add_word(\mod_wordcards_module $mod, array $word, array $entries): array {
        $result = ['term' => $word['term'], 'status' => 'failed', 'termid' => 0, 'definition' => '', 'message' => ''];
        if (utils::term_exists($mod->get_id(), $word['term'])) {
            $result['status'] = 'alreadyinset';
            return $result;
        }

        if ($word['definition'] !== '') {
            $deflang = $mod->get_mod()->deflanguage;
            $entry = word_adder::ai_entry($word['term'], [[
                'definition' => $word['definition'],
                'sourcedefinition' => $deflang === 'en' ? $word['definition'] : trim($word['sourcedefinition'] ?? ''),
                'modelsentence' => trim($word['modelsentence'] ?? ''),
            ]], $deflang);
            $sense = $entry['senses'][0];
        } else {
            $key = \core_text::strtolower($word['term']);
            $senseid = trim($word['senseid'] ?? '');
            if (!array_key_exists($key, $entries)) {
                // There was no time for it. Cron can add it, but would not know which meaning was chosen.
                if ($senseid === '') {
                    $result['status'] = 'queued';
                } else {
                    $result['message'] = get_string('mcp_notreached', constants::M_COMPONENT);
                }
                return $result;
            }
            if ($entries[$key] === null) {
                $result['message'] = get_string('mcp_lookupfailed', constants::M_COMPONENT);
                return $result;
            }
            $sense = null;
            if ($senseid === '') {
                $sense = word_adder::best_sense($entries[$key]);
            } else {
                foreach ($entries[$key]['senses'] as $candidate) {
                    if ($candidate['hasdefinition'] && self::sense_id($candidate) === $senseid) {
                        $sense = $candidate;
                    }
                }
            }
            if (!$sense) {
                $result['status'] = 'notfound';
                $result['message'] = get_string($senseid === '' ? 'mcp_notfound' : 'mcp_nosense', constants::M_COMPONENT);
                return $result;
            }
        }

        $termid = word_adder::add_sense($mod->get_id(), $word['term'], $sense);
        if ($termid) {
            $result['status'] = 'added';
            $result['termid'] = (int) $termid;
            $result['definition'] = $sense['definition'];
        }
        return $result;
    }
}
