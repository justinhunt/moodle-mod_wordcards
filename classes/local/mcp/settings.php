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

use core_external\external_single_structure;
use core_external\external_value;
use mod_wordcards\constants;
use mod_wordcards\utils;

/**
 * The activity settings that external clients (MCP) may read and change.
 *
 * Each has a name of its own, a description and a check. Choices go by name, not by the number
 * that is stored. Grades, completion, dates and the like are left to the settings form, but are
 * copied when an activity is made from another.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class settings {
    /** @var string Plain text, one line. */
    const TYPE_TEXT = 'text';
    /** @var string HTML. */
    const TYPE_HTML = 'html';
    /** @var string Yes or no. */
    const TYPE_BOOL = 'boolean';
    /** @var string A whole number between two others. */
    const TYPE_NUMBER = 'number';
    /** @var string One of a list of names. */
    const TYPE_CHOICE = 'choice';
    /** @var string Any of a list of names, separated by commas. */
    const TYPE_LIST = 'list';

    /** @var int The number of practice steps. */
    const STEPS = 5;

    /** @var string[] Columns a client cannot set, copied when an activity is made from another. */
    const COPIED = ['transcriber', 'grade', 'gradeoptions', 'mingrade', 'completionwhenfinish', 'completionwhenlearned',
        'skipreview', 'finishedstepmsg', 'completedmsg', 'foriframe'];

    /** @var string[] Columns that belong to one activity, and are not copied. */
    const NOTCOPIED = ['id', 'course', 'name', 'intro', 'introformat', 'timecreated', 'timemodified', 'passagehash',
        'hashisold', 'viewstart', 'viewend', 'masterinstance'];

    /**
     * The settings, by name.
     *
     * @return array name => object with type, column, description, options (name => stored value, for a
     *     choice or list), labels (name => label), and min and max (for a number)
     */
    public static function definitions(): array {
        $defs = [
            'name' => self::definition(self::TYPE_TEXT, 'name', 'The name of the activity on the course page'),
            'intro' => self::definition(self::TYPE_HTML, 'intro', 'The description of the activity, in HTML'),
            'visible' => self::definition(self::TYPE_BOOL, 'visible', 'Whether students can see the activity'),
        ];

        $labels = utils::get_lang_options();
        $defs['ttslanguage'] = self::choice(
            'ttslanguage',
            'The language taught, e.g. en-US. Cannot be changed once the activity has words',
            array_combine(array_keys($labels), array_keys($labels)),
            $labels
        );
        $labels = array_column(utils::get_rcdic_langs(), 'name', 'code');
        $defs['deflanguage'] = self::choice(
            'deflanguage',
            'The language of the definitions, e.g. en or ja. zz is any other language: the dictionary cannot be used',
            array_combine(array_keys($labels), array_keys($labels)),
            $labels
        );
        $defs['showlangchooser'] = self::definition(
            self::TYPE_BOOL,
            'showlangchooser',
            'Whether students can choose the language of the definitions'
        );

        $modes = [
            'stepsthenfree' => constants::MODE_STEPSTHENFREE,
            'steps' => constants::MODE_STEPS,
            'free' => constants::MODE_FREE,
            'session' => constants::MODE_SESSION,
            'sessionthenfree' => constants::MODE_SESSIONTHENFREE,
        ];
        $defs['journeymode'] = self::choice(
            'journeymode',
            'How students work: the steps in order, freely, or freely once the steps are done (stepsthenfree)',
            $modes,
            utils::get_journeymode_options()
        );

        $defs += self::step_definitions();

        $defs['freemodeactivities'] = self::definition(
            self::TYPE_LIST,
            'freemodeoptions',
            'The practice activities offered in free mode, separated by commas. Empty for none'
        );
        foreach (constants::FREEMODE_ACTIVITIES as $activity) {
            $defs['freemodeactivities']->options[$activity] = $activity;
            $defs['freemodeactivities']->labels[$activity] = get_string('title_' . $activity, constants::M_COMPONENT);
        }

        $defs['learnpoint'] = self::number(
            'learnpoint',
            'How many times a student must get a word right for it to count as learned',
            1,
            100
        );
        $defs['maxattempts'] = self::number('maxattempts', 'How many attempts a student may make. 0 is no limit', 0, 5);
        $defs['learnmodecards'] = self::choice(
            'learnmodecards',
            'The cards students learn from: twosided cards that flip, or onesided cards that show everything',
            ['twosided' => constants::M_CARDS_TWOSIDED, 'onesided' => constants::M_CARDS_ONESIDED],
            [
                constants::M_CARDS_TWOSIDED => get_string('cards_twosided', constants::M_COMPONENT),
                constants::M_CARDS_ONESIDED => get_string('cards_onesided', constants::M_COMPONENT),
            ]
        );
        $defs['imageonfront'] = self::definition(
            self::TYPE_BOOL,
            'imageonfront',
            'Whether the picture is on the front of a two sided card, rather than the back'
        );
        $defs['showimageflip'] = self::definition(
            self::TYPE_BOOL,
            'showimageflip',
            'Whether the cards in the practice activities show the picture'
        );
        $defs['videoexamples'] = self::definition(
            self::TYPE_BOOL,
            'videoexamples',
            'Whether students can watch video examples of a word'
        );
        $defs['frontfaceflip'] = self::choice(
            'frontfaceflip',
            'What is on the front of the cards in the practice activities',
            ['term' => constants::M_FRONTFACEFLIP_TERM, 'definition' => constants::M_FRONTFACEFLIP_DEF],
            utils::fetch_options_fontfaceflip()
        );
        $defs['matchselectprompt'] = self::choice(
            'msoptions',
            'What the matchselect activity shows at the top, to be matched',
            ['term' => constants::M_MS_TERM_AT_TOP, 'definition' => constants::M_MS_DEF_AT_TOP],
            utils::fetch_options_matchselect()
        );
        $defs['listenchooseanswers'] = self::choice(
            'lcoptions',
            'What students choose from in the listenchoose activity, after hearing the word',
            ['term' => constants::M_LC_AUDIO_TERM, 'definition' => constants::M_LC_AUDIO_DEF],
            utils::fetch_options_listenchoose()
        );
        $defs['spacegamealiens'] = self::choice(
            'sgoptions',
            'What the aliens show in the spacegame activity',
            ['term' => constants::M_SG_TERM_AS_ALIEN, 'definition' => constants::M_SG_DEF_AS_ALIEN],
            utils::fetch_options_spacegame()
        );
        $defs['speechcardstext'] = self::choice(
            'scoptions',
            'What students read aloud in the speechcards activity',
            ['term' => constants::M_WC_TERM_AS_READABLE, 'modelsentence' => constants::M_WC_MODELSENTENCE_AS_READABLE],
            utils::fetch_options_speechcards()
        );
        $defs['scattercards'] = self::choice(
            'scatteroptions',
            'What the card that matches a word shows in the scatter activity',
            [
                'definition' => constants::M_SCATTER_DEF_ONLY,
                'image' => constants::M_SCATTER_IMAGE_ONLY,
                'both' => constants::M_SCATTER_DEF_AND_IMAGE,
            ],
            utils::fetch_options_scatter()
        );
        return $defs;
    }

    /**
     * The definitions of the practice steps.
     *
     * As on the settings form: Words Preview is not a step, and the first step only practices new words.
     *
     * @return array name => definition
     */
    protected static function step_definitions(): array {
        $names = ['none' => \mod_wordcards_module::PRACTICETYPE_NONE];
        foreach (constants::FREEMODE_ACTIVITIES as $activity) {
            if ($activity !== 'wordpreview') {
                $constant = 'mod_wordcards_module::PRACTICETYPE_' . strtoupper($activity);
                $names[$activity] = constant($constant);
                $names[$activity . '_rev'] = constant($constant . '_REV');
            }
        }
        $labels = utils::get_practicetype_options();
        $learnlabels = utils::get_practicetype_options(\mod_wordcards_module::WORDPOOL_LEARN)
            + [\mod_wordcards_module::PRACTICETYPE_NONE => $labels[\mod_wordcards_module::PRACTICETYPE_NONE]];
        $defs = [];
        for ($step = 1; $step <= self::STEPS; $step++) {
            $defs["step{$step}activity"] = self::choice(
                "step{$step}practicetype",
                "The practice activity of step $step" . ($step === 1 ? '. The first step practices new words only' :
                    '. The _rev ones review words met earlier in the course'),
                $names,
                $step === 1 ? $learnlabels : $labels
            );
            $defs["step{$step}words"] = self::number("step{$step}termcount", "How many words step $step practices", 4, 15);
        }
        return $defs;
    }

    /**
     * A definition.
     *
     * @param string $type one of the TYPE_ constants
     * @param string $column where it is stored
     * @param string $description
     * @return \stdClass
     */
    protected static function definition(string $type, string $column, string $description): \stdClass {
        return (object) [
            'type' => $type,
            'column' => $column,
            'description' => $description,
            'options' => [],
            'labels' => [],
            'min' => 0,
            'max' => 0,
        ];
    }

    /**
     * The definition of a choice. Only the options that have a label can be chosen on this site.
     *
     * @param string $column
     * @param string $description
     * @param array $options name => stored value
     * @param array $labels stored value => label
     * @return \stdClass
     */
    protected static function choice(string $column, string $description, array $options, array $labels): \stdClass {
        $def = self::definition(self::TYPE_CHOICE, $column, $description);
        foreach ($options as $name => $value) {
            if (isset($labels[$value])) {
                $def->options[$name] = $value;
                $def->labels[$name] = (string) $labels[$value];
            }
        }
        return $def;
    }

    /**
     * The definition of a number.
     *
     * @param string $column
     * @param string $description
     * @param int $min
     * @param int $max
     * @return \stdClass
     */
    protected static function number(string $column, string $description, int $min, int $max): \stdClass {
        $def = self::definition(self::TYPE_NUMBER, $column, $description);
        $def->min = $min;
        $def->max = $max;
        return $def;
    }

    /**
     * The settings as a web service parameter, each one optional.
     *
     * @param string $description
     * @return external_single_structure
     */
    public static function structure(string $description): external_single_structure {
        $types = [self::TYPE_BOOL => PARAM_BOOL, self::TYPE_NUMBER => PARAM_INT];
        $keys = [];
        foreach (self::definitions() as $name => $def) {
            $text = $def->description;
            if ($def->type === self::TYPE_NUMBER) {
                $text .= '. ' . self::allowed_text($def);
            } else if (in_array($def->type, [self::TYPE_CHOICE, self::TYPE_LIST])) {
                // The languages are too many to list here.
                $text .= count($def->options) > 20 ? '. See get_settings for the values' : '. One of: ' . self::allowed_text($def);
                $text = str_replace('One of:', $def->type === self::TYPE_LIST ? 'Any of:' : 'One of:', $text);
            }
            $keys[$name] = new external_value($types[$def->type] ?? PARAM_RAW, $text, VALUE_OPTIONAL);
        }
        return new external_single_structure($keys, $description, VALUE_DEFAULT, []);
    }

    /**
     * The stored settings of a new activity, with the defaults the settings form has.
     *
     * @return array column => value
     */
    public static function defaults(): array {
        global $CFG;
        $config = get_config(constants::M_COMPONENT);
        $values = [
            'visible' => 0,
            'ttslanguage' => $config->ttslanguage ?? constants::M_LANG_ENUS,
            'deflanguage' => $config->deflanguage ?? 'en',
            'step1practicetype' => \mod_wordcards_module::PRACTICETYPE_MATCHSELECT,
            'step2practicetype' => \mod_wordcards_module::PRACTICETYPE_MATCHTYPE,
            'step3practicetype' => \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE,
            'step4practicetype' => \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS,
            'step5practicetype' => \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV,
            'maxattempts' => 0,
            'learnpoint' => $config->learnpoint ?? 1,
            'journeymode' => $config->journeymode ?? constants::MODE_STEPSTHENFREE,
            'transcriber' => $config->transcriber ?? 1,
            'grade' => $CFG->gradepointdefault,
            'gradeoptions' => constants::M_GRADELATEST,
            'mingrade' => 0,
            'completionwhenfinish' => 0,
            'completionwhenlearned' => 0,
            'skipreview' => 0,
        ];
        for ($step = 1; $step <= self::STEPS; $step++) {
            $values["step{$step}termcount"] = 4;
        }
        $same = ['showlangchooser', 'learnmodecards', 'imageonfront', 'showimageflip', 'videoexamples', 'frontfaceflip',
            'msoptions', 'lcoptions', 'sgoptions', 'scoptions', 'scatteroptions'];
        foreach ($same as $name) {
            $values[$name] = (int) ($config->{$name} ?? 0);
        }
        $values['freemodeoptions'] = self::pack_list(self::default_freemode());
        return $values;
    }

    /**
     * The free mode activities that are on by default on this site.
     *
     * @return string[]
     */
    protected static function default_freemode(): array {
        return array_values(array_filter(constants::FREEMODE_ACTIVITIES, function ($activity) {
            return !empty(get_config(constants::M_COMPONENT, 'freemode_' . $activity));
        }));
    }

    /**
     * The stored settings to give an activity made from another.
     *
     * @param \stdClass $source the record of the activity to copy
     * @return array column => value
     */
    public static function copy_from(\stdClass $source): array {
        $defaults = self::defaults();
        $values = ['visible' => 0];
        foreach (self::COPIED as $column) {
            $values[$column] = $source->{$column};
        }
        foreach (self::definitions() as $def) {
            if (in_array($def->column, self::NOTCOPIED) || $def->column === 'visible') {
                continue;
            }
            $value = $source->{$def->column};
            // An old activity can hold something that can no longer be chosen, such as Words Preview as a step.
            if ($def->type === self::TYPE_CHOICE && !in_array((string) $value, array_map('strval', $def->options), true)) {
                $value = $def->options['none'] ?? $defaults[$def->column];
            } else if ($def->type === self::TYPE_NUMBER) {
                $value = min($def->max, max($def->min, (int) $value));
            }
            // Nothing stored means the site's defaults, not none.
            if ($def->type === self::TYPE_LIST && empty($value)) {
                $value = $defaults[$def->column];
            }
            $values[$def->column] = $value;
        }
        return $values;
    }

    /**
     * Check settings a client sent, and turn them into the values to store.
     *
     * @param array $given name => value
     * @return array column => value
     */
    public static function clean(array $given): array {
        $defs = self::definitions();
        $values = [];
        foreach ($given as $name => $value) {
            if (!isset($defs[$name])) {
                throw new \moodle_exception('mcp_unknownsetting', constants::M_COMPONENT, '', (object) [
                    'setting' => s($name),
                    'allowed' => implode(', ', array_keys($defs)),
                ]);
            }
            $def = $defs[$name];
            $clean = self::clean_value($def, $value);
            if ($clean === null) {
                throw new \moodle_exception('mcp_badsetting', constants::M_COMPONENT, '', (object) [
                    'setting' => $name,
                    'value' => is_scalar($value) ? s((string) $value) : gettype($value),
                    'allowed' => self::allowed_text($def),
                ]);
            }
            $values[$def->column] = $clean;
        }
        return $values;
    }

    /**
     * Check one value.
     *
     * @param \stdClass $def the setting's definition
     * @param mixed $value
     * @return string|int|null the value to store, or null if it is not allowed
     */
    protected static function clean_value(\stdClass $def, $value) {
        if (!is_scalar($value)) {
            return null;
        }
        switch ($def->type) {
            case self::TYPE_BOOL:
                $map = ['1' => 1, 'true' => 1, 'yes' => 1, '0' => 0, 'false' => 0, 'no' => 0, '' => 0];
                return $map[strtolower(trim((string) $value))] ?? null;
            case self::TYPE_HTML:
                return clean_param((string) $value, PARAM_CLEANHTML);
            case self::TYPE_TEXT:
                $value = trim(clean_param((string) $value, PARAM_TEXT));
                return $value === '' || \core_text::strlen($value) > 255 ? null : $value;
            case self::TYPE_NUMBER:
                $value = trim((string) $value);
                return preg_match('/^\d{1,6}$/', $value) && $value >= $def->min && $value <= $def->max ? (int) $value : null;
            case self::TYPE_CHOICE:
                return $def->options[trim((string) $value)] ?? null;
            case self::TYPE_LIST:
                $names = array_filter(array_map('trim', explode(',', (string) $value)), 'strlen');
                return array_diff($names, array_keys($def->options)) ? null : self::pack_list($names);
        }
        return null;
    }

    /**
     * What a setting allows, for an error message.
     *
     * @param \stdClass $def
     * @return string
     */
    protected static function allowed_text(\stdClass $def): string {
        switch ($def->type) {
            case self::TYPE_BOOL:
                return 'true, false';
            case self::TYPE_NUMBER:
                return $def->min . ' - ' . $def->max;
            case self::TYPE_TEXT:
                return '1 - 255 characters';
            default:
                return implode(', ', array_keys($def->options));
        }
    }

    /**
     * The free mode activities as they are stored.
     *
     * @param string[] $names
     * @return string json
     */
    protected static function pack_list(array $names): string {
        $module = new \stdClass();
        foreach ($names as $name) {
            $module->{'freemode_' . $name} = 1;
        }
        return utils::pack_freemode_options($module);
    }

    /**
     * Settings as a client reads them.
     *
     * @param array $values column => value. Settings without a value are left out.
     * @return array name => string
     */
    public static function to_client(array $values): array {
        $ret = [];
        foreach (self::definitions() as $name => $def) {
            if (!array_key_exists($def->column, $values)) {
                continue;
            }
            $value = $values[$def->column];
            if ($def->type === self::TYPE_CHOICE) {
                // A value that can no longer be chosen has no name, so show what is stored.
                $found = array_search((string) $value, array_map('strval', $def->options), true);
                $value = $found === false ? $value : $found;
            } else if ($def->type === self::TYPE_BOOL) {
                $value = empty($value) ? 'false' : 'true';
            } else if ($def->type === self::TYPE_LIST) {
                $list = json_decode((string) $value);
                $value = implode(',', isset($list->activities) ? (array) $list->activities : self::default_freemode());
            }
            $ret[$name] = (string) $value;
        }
        return $ret;
    }

    /**
     * The stored settings of an activity.
     *
     * @param \mod_wordcards_module $mod
     * @return array column => value
     */
    public static function current(\mod_wordcards_module $mod): array {
        return ['visible' => (int) $mod->get_cm()->visible] + (array) $mod->get_mod();
    }

    /**
     * Change settings of an activity.
     *
     * Only the columns that change are saved. wordcards_update_instance() wants the whole settings
     * form, so what it does beside saving is done here for the settings that need it.
     *
     * @param \mod_wordcards_module $mod
     * @param array $given name => value
     * @param bool $dryrun check and report, without saving
     * @return array changes (each setting, before and after) and warnings
     */
    public static function update(\mod_wordcards_module $mod, array $given, bool $dryrun): array {
        global $CFG, $DB;
        $columns = self::clean($given);
        $current = self::current($mod);
        $before = self::to_client($current);
        $after = self::to_client($columns);
        $changes = [];
        $new = [];
        foreach (self::definitions() as $name => $def) {
            if (isset($after[$name]) && $after[$name] !== $before[$name]) {
                $changes[] = ['setting' => $name, 'before' => $before[$name], 'after' => $after[$name]];
                $new[$def->column] = $columns[$def->column];
            }
        }

        if (isset($new['visible'])) {
            require_capability('moodle/course:activityvisibility', $mod->get_context());
        }
        // Each word was given a voice in the language it was added in.
        if (isset($new['ttslanguage']) && $mod->get_terms_count()) {
            throw new \moodle_exception('mcp_ttslanguagefixed', constants::M_COMPONENT, '', $before['ttslanguage']);
        }
        $warnings = [];
        if (isset($new['deflanguage'])) {
            $missing = self::count_without_definition($mod, $new['deflanguage']);
            if ($missing) {
                $warnings[] = get_string('mcp_deflanguagemissing', constants::M_COMPONENT, $missing);
            }
        }
        if (!$new || $dryrun) {
            return ['changes' => $changes, 'warnings' => $warnings];
        }

        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/mod/wordcards/lib.php');
        $record = ['id' => $mod->get_id(), 'timemodified' => time()] + $new;
        unset($record['visible']);
        if (isset($new['intro'])) {
            $record['introformat'] = FORMAT_HTML;
        }
        $DB->update_record(constants::M_TABLE, (object) $record);

        $cmid = $mod->get_cmid();
        if (isset($new['visible'])) {
            set_coursemodule_visible($cmid, $new['visible']);
        }
        rebuild_course_cache($mod->get_course()->id, true);
        $mod = \mod_wordcards_module::get_by_cmid($cmid);
        if (isset($new['name'])) {
            wordcards_grade_item_update($mod->get_mod());
        }
        if (isset($new['deflanguage'])) {
            utils::update_deflanguage($mod);
        }
        \core\event\course_module_updated::create_from_cm($mod->get_cm())->trigger();
        return ['changes' => $changes, 'warnings' => $warnings];
    }

    /**
     * How many words have no definition in a language, and so keep the one they have.
     *
     * @param \mod_wordcards_module $mod
     * @param string $deflang
     * @return int
     */
    protected static function count_without_definition(\mod_wordcards_module $mod, string $deflang): int {
        $missing = 0;
        foreach ($mod->get_term_records() as $term) {
            $translations = json_decode((string) $term->translations, true) ?: [];
            if (empty($translations[$deflang]) && !($deflang === 'en' && $translations && !empty($term->sourcedef))) {
                $missing++;
            }
        }
        return $missing;
    }
}
