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

use mod_wordcards\constants;
use mod_wordcards\utils;

/**
 * The tools AI clients use to make activities, set them up and add words.
 *
 * They are called through the facade, as mcp.php does. The dictionary's answers come from the cache,
 * so nothing is looked up.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(tools::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(facade::class)]
final class tools_test extends \advanced_testcase {
    /** @var \stdClass the teacher's course */
    protected $course;

    /** @var \stdClass a course the teacher is not in */
    protected $othercourse;

    /** @var \stdClass an editing teacher in the first course */
    protected $teacher;

    /**
     * Two courses, and a teacher in the first who is logged in.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/wordcards/lib.php');
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['numsections' => 3, 'enablecompletion' => 1]);
        $this->othercourse = $gen->create_course();
        $this->teacher = $gen->create_and_enrol($this->course, 'editingteacher');
        // Forced rather than saved: putting the table of plugin settings back takes 10 seconds a test.
        $CFG->forced_plugin_settings['mod_wordcards'] = ['apiuser' => 'someone', 'apisecret' => 'something'];
        $this->setUser($this->teacher);
    }

    /**
     * Call a tool, and expect it to work.
     *
     * @param string $tool
     * @param array $args
     * @return array what it returned
     */
    protected function ok(string $tool, array $args = []): array {
        $_POST['sesskey'] = sesskey();
        $response = facade::call(facade::full_name($tool), $args);
        $this->assertFalse($response['error'], $response['exception']->message ?? '');
        return $response['data'];
    }

    /**
     * Call a tool, and expect it to be refused.
     *
     * @param string $tool
     * @param array $args
     * @return string the message
     */
    protected function refused(string $tool, array $args = []): string {
        $_POST['sesskey'] = sesskey();
        $response = facade::call(facade::full_name($tool), $args);
        $this->assertTrue($response['error']);
        return $response['exception']->message;
    }

    /**
     * An activity.
     *
     * @param array $fields
     * @return \stdClass
     */
    protected function activity(array $fields = []): \stdClass {
        return $this->getDataGenerator()->create_module('wordcards', $fields + ['course' => $this->course->id]);
    }

    /**
     * Put a dictionary answer in the cache.
     *
     * @param string $word
     * @param array $meanings each a definition and a sentence
     * @return array the ids of the meanings
     */
    protected function dictionary(string $word, array $meanings): array {
        $senses = [];
        foreach ($meanings as $i => [$definition, $sentence]) {
            $senses[] = [
                'senseindex' => $i,
                'definition' => $definition,
                'hasdefinition' => $definition !== '',
                'sourcedefinition' => $definition,
                'modelsentence' => $sentence,
                'translations' => '{"ja":"ja ' . $definition . '"}',
                'modelsentencetranslations' => '{}',
            ];
        }
        $entry = ['term' => $word, 'found' => true, 'failed' => false, 'senses' => $senses];
        \cache::make('mod_wordcards', 'dictionary')->set(tools::cache_key('en', 'en', $word), $entry);
        return array_map([tools::class, 'sense_id'], $senses);
    }

    /**
     * Every tool is in the service, and describes its arguments.
     */
    public function test_schemas(): void {
        $infos = facade::functions_info();
        $this->assertCount(8, $infos);
        // Some clients cut long instructions off.
        $this->assertLessThan(2048, strlen(facade::agent_instructions()));
        $schema = facade::input_schema($infos['mod_wordcards_create_activity']);
        $this->assertEqualsCanonicalizing(['courseid', 'section', 'name'], $schema['required']);
        $this->assertNotEmpty($schema['properties']['settings']['description']);
        $steps = $schema['properties']['settings']['properties'];
        $this->assertStringContainsString('matchselect_rev', $steps['step2activity']['description']);
        $this->assertStringNotContainsString('matchselect_rev', $steps['step1activity']['description']);
        $this->assertStringNotContainsString('wordpreview', $steps['step2activity']['description']);
    }

    /**
     * Every column is either copied from a model activity or left out on purpose.
     */
    public function test_every_column_is_accounted_for(): void {
        global $DB;
        $known = array_merge(
            settings::COPIED,
            settings::NOTCOPIED,
            array_column(array_map('get_object_vars', settings::definitions()), 'column')
        );
        $this->assertSame([], array_values(array_diff(array_keys($DB->get_columns('wordcards')), $known)));
    }

    /**
     * Only the courses the teacher can add to are listed, and only their activities.
     */
    public function test_list(): void {
        $wordcards = $this->activity(['name' => 'Fruit', 'section' => 2]);
        $this->getDataGenerator()->get_plugin_generator('mod_wordcards')->create_term($wordcards->id, ['term' => 'apple']);
        $this->getDataGenerator()->enrol_user($this->teacher->id, $this->othercourse->id, 'student');

        $courses = $this->ok('list_courses')['courses'];
        $this->assertSame([(int) $this->course->id], array_column($courses, 'id'));
        $this->assertSame(1, $courses[0]['activities']);
        $found = $this->ok('list_courses', ['search' => $this->course->fullname])['courses'];
        $this->assertContains((int) $this->course->id, array_column($found, 'id'));
        $this->assertNotContains((int) $this->othercourse->id, array_column($found, 'id'));

        $sections = $this->ok('list_activities', ['courseid' => $this->course->id])['sections'];
        $this->assertCount(4, $sections);
        $this->assertSame((int) $wordcards->cmid, $sections[2]['activities'][0]['cmid']);
        $this->assertSame(1, $sections[2]['activities'][0]['words']);
        $this->refused('list_activities', ['courseid' => $this->othercourse->id]);
    }

    /**
     * A new activity is hidden, and has the settings a teacher would find on the form.
     */
    public function test_create_with_defaults(): void {
        global $CFG, $DB;
        $CFG->forced_plugin_settings['mod_wordcards']['freemode_dictation'] = 0;
        $made = $this->ok('create_activity', ['courseid' => $this->course->id, 'section' => 1, 'name' => 'Unit 1']);
        $this->assertTrue($made['created']);
        $cm = get_coursemodule_from_id('wordcards', $made['cmid'], 0, true, MUST_EXIST);
        $this->assertEquals(0, $cm->visible);
        $this->assertEquals(1, $cm->sectionnum);
        $record = $DB->get_record('wordcards', ['id' => $cm->instance]);
        $this->assertSame('Unit 1', $record->name);
        $this->assertEquals(\mod_wordcards_module::PRACTICETYPE_MATCHSELECT, $record->step1practicetype);
        $this->assertEquals(\mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV, $record->step5practicetype);
        $this->assertEquals(4, $record->step1termcount);
        $this->assertEquals(get_config('mod_wordcards', 'learnpoint'), $record->learnpoint);
        $free = json_decode($record->freemodeoptions)->activities;
        $this->assertContains('matchselect', $free);
        $this->assertNotContains('dictation', $free);
    }

    /**
     * Settings can be given, a dry run saves nothing, and what is wrong is named.
     */
    public function test_create_with_settings(): void {
        global $DB;
        $args = [
            'courseid' => $this->course->id,
            'section' => 1,
            'name' => 'Unit 1',
            'settings' => ['deflanguage' => 'ja', 'step2activity' => 'scatter_rev', 'freemodeactivities' => '', 'visible' => true],
        ];
        $made = $this->ok('create_activity', $args + ['dryrun' => true]);
        $this->assertFalse($made['created']);
        $this->assertSame('ja', array_column($made['settings'], 'value', 'name')['deflanguage']);
        $this->assertSame(0, $DB->count_records('wordcards'));

        // Some clients send an object as a string.
        $args['settings'] = json_encode($args['settings']);
        $made = $this->ok('create_activity', $args);
        $cm = get_coursemodule_from_id('wordcards', $made['cmid'], 0, false, MUST_EXIST);
        $this->assertEquals(1, $cm->visible);
        $record = $DB->get_record('wordcards', ['id' => $cm->instance]);
        $this->assertSame('ja', $record->deflanguage);
        $this->assertEquals(\mod_wordcards_module::PRACTICETYPE_SCATTER_REV, $record->step2practicetype);
        $this->assertSame('{"activities":[]}', $record->freemodeoptions);

        $args['settings'] = ['step1activity' => 'matchselect_rev'];
        $this->assertStringContainsString('step1activity', $this->refused('create_activity', $args));
        $args['settings'] = ['step1words' => 40];
        $this->assertStringContainsString('4 - 15', $this->refused('create_activity', $args));
        $args['settings'] = ['nosuchsetting' => 1];
        $this->assertStringContainsString('nosuchsetting', $this->refused('create_activity', $args));
        $args['settings'] = [];
        $this->assertStringContainsString('9', $this->refused('create_activity', ['section' => 9] + $args));
        $this->refused('create_activity', ['courseid' => $this->othercourse->id] + $args);
        $this->assertSame(1, $DB->count_records('wordcards'));
    }

    /**
     * A model activity's settings are copied, with completion and grading, but not what is its own.
     */
    public function test_create_copy(): void {
        global $DB;
        $model = $this->activity([
            'name' => 'Model',
            'intro' => 'About this one',
            'ttslanguage' => 'en-GB',
            'learnpoint' => 3,
            'grade' => 50,
            'gradepass' => 30,
            'viewend' => 2000000000,
            'step2practicetype' => \mod_wordcards_module::PRACTICETYPE_DICTATION,
            'step2termcount' => 7,
            // Steps could be Words Preview once.
            'step3practicetype' => \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW,
            'freemode_spacegame' => 1,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionwhenfinish' => 1,
        ]);
        $this->getDataGenerator()->get_plugin_generator('mod_wordcards')->create_term($model->id, ['term' => 'apple']);
        $made = $this->ok('create_activity', [
            'courseid' => $this->course->id,
            'section' => 1,
            'name' => 'Unit 2',
            'copyfrom' => $model->cmid,
            'settings' => ['learnpoint' => 2],
        ]);
        $cm = get_coursemodule_from_id('wordcards', $made['cmid'], 0, false, MUST_EXIST);
        $record = $DB->get_record('wordcards', ['id' => $cm->instance]);
        $this->assertSame('Unit 2', $record->name);
        $this->assertSame('', $record->intro);
        $this->assertSame('en-GB', $record->ttslanguage);
        $this->assertEquals(2, $record->learnpoint);
        $this->assertEquals(\mod_wordcards_module::PRACTICETYPE_DICTATION, $record->step2practicetype);
        $this->assertEquals(7, $record->step2termcount);
        $this->assertEquals(\mod_wordcards_module::PRACTICETYPE_NONE, $record->step3practicetype);
        $this->assertSame('{"activities":["spacegame"]}', $record->freemodeoptions);
        $this->assertEquals(0, $record->viewend);
        $this->assertEquals(0, $cm->visible);
        $this->assertEquals(COMPLETION_TRACKING_AUTOMATIC, $cm->completion);
        $this->assertEquals(1, $record->completionwhenfinish);
        $item = $DB->get_record('grade_items', ['itemmodule' => 'wordcards', 'iteminstance' => $record->id]);
        $this->assertEquals(50, $item->grademax);
        $this->assertEquals(30, $item->gradepass);
        $this->assertSame(0, $DB->count_records('wordcards_terms', ['modid' => $record->id]));

        // Not from an activity the teacher may not manage.
        $other = $this->activity(['course' => $this->othercourse->id]);
        $this->refused('create_activity', [
            'courseid' => $this->course->id,
            'section' => 1,
            'name' => 'Unit 3',
            'copyfrom' => $other->cmid,
        ]);
    }

    /**
     * A scale that belongs to a course cannot be taken to another.
     */
    public function test_copy_course_scale(): void {
        global $DB;
        $scale = $this->getDataGenerator()->create_scale(['courseid' => $this->course->id]);
        // The ids of a full test run are too large for the grade column, unlike those of a real site.
        $DB->import_record('scale', (object) (['id' => 50] + (array) $scale));
        $scale->id = 50;
        $this->getDataGenerator()->enrol_user($this->teacher->id, $this->othercourse->id, 'editingteacher');
        $model = $this->activity(['grade' => -$scale->id]);
        $args = ['section' => 0, 'name' => 'Unit 2', 'copyfrom' => $model->cmid];
        $this->ok('create_activity', $args + ['courseid' => $this->course->id]);
        $this->assertSame(
            get_string('mcp_scale', 'mod_wordcards'),
            $this->refused('create_activity', $args + ['courseid' => $this->othercourse->id])
        );
    }

    /**
     * Only what is sent changes, and get_settings gives back what was set.
     */
    public function test_update_settings(): void {
        global $DB;
        $wordcards = $this->activity(['name' => 'Before', 'freemode_scatter' => 1, 'learnpoint' => 3]);
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_wordcards');
        $gen->create_term($wordcards->id, ['term' => 'apple', 'definition' => 'a fruit', 'translations' => '{"ja":"ringo"}']);
        $gen->create_term($wordcards->id, ['term' => 'pear', 'definition' => 'a green fruit']);

        $change = ['cmid' => $wordcards->cmid, 'settings' => ['name' => 'After', 'deflanguage' => 'ja', 'learnpoint' => 3]];
        $result = $this->ok('update_settings', $change + ['dryrun' => true]);
        $this->assertFalse($result['saved']);
        $this->assertSame(['name', 'deflanguage'], array_column($result['changes'], 'setting'));
        $this->assertCount(1, $result['warnings']);
        $this->assertSame('Before', $DB->get_field('wordcards', 'name', ['id' => $wordcards->id]));

        $this->assertTrue($this->ok('update_settings', $change)['saved']);
        $record = $DB->get_record('wordcards', ['id' => $wordcards->id]);
        $this->assertSame('After', $record->name);
        $this->assertSame('{"activities":["scatter"]}', $record->freemodeoptions);
        $this->assertSame(['ringo', 'a green fruit'], $DB->get_fieldset_select(
            'wordcards_terms',
            'definition',
            'modid = ? ORDER BY id',
            [$wordcards->id]
        ));
        $this->assertSame('After', get_fast_modinfo($this->course)->get_cm($wordcards->cmid)->name);

        $settings = $this->ok('get_settings', ['cmid' => $wordcards->cmid])['settings'];
        $settings = array_column($settings, 'value', 'name');
        $this->assertSame('ja', $settings['deflanguage']);
        $this->assertSame('scatter', $settings['freemodeactivities']);

        // The words have voices of the language they were added in.
        $this->assertStringContainsString('en-US', $this->refused(
            'update_settings',
            ['cmid' => $wordcards->cmid, 'settings' => ['ttslanguage' => 'fr-FR']]
        ));
        $this->ok('update_settings', ['cmid' => $wordcards->cmid, 'settings' => ['visible' => false]]);
        $this->assertEquals(0, $DB->get_field('course_modules', 'visible', ['id' => $wordcards->cmid]));
    }

    /**
     * Words come from the dictionary, the first meaning or the chosen one, or from the client.
     */
    public function test_add_words(): void {
        global $DB;
        $wordcards = $this->activity();
        $this->dictionary('apple', [['a fruit', 'I ate an apple.']]);
        $this->dictionary('bank', [['a place for money', 'I went to the bank.'], ['the side of a river', 'We sat on the bank.']]);

        $found = $this->ok('lookup_words', ['cmid' => $wordcards->cmid, 'words' => ['bank']])['words'][0];
        $this->assertSame('found', $found['status']);
        $this->assertCount(2, $found['senses']);
        $this->assertSame(0, $DB->count_records('wordcards_terms'));

        $results = $this->ok('add_words', ['cmid' => $wordcards->cmid, 'words' => [
            ['term' => 'Apple'],
            ['term' => 'bank', 'senseid' => $found['senses'][1]['senseid']],
            ['term' => 'gizmo', 'definition' => 'a small tool', 'modelsentence' => 'Pass me that gizmo.'],
            ['term' => 'apple'],
        ]])['results'];
        $this->assertSame(['added', 'added', 'added', 'alreadyinset'], array_column($results, 'status'));

        $words = $this->ok('list_words', ['cmid' => $wordcards->cmid])['words'];
        $this->assertSame(['Apple', 'bank', 'gizmo'], array_column($words, 'term'));
        $this->assertSame(['a fruit', 'the side of a river', 'a small tool'], array_column($words, 'definition'));
        $this->assertSame('Pass me that gizmo.', $words[2]['modelsentence']);
        $this->assertStringContainsString('ja the side', $DB->get_field('wordcards_terms', 'translations', ['term' => 'bank']));

        $this->dictionary('spring', [['a season', 'Spring is warm.']]);
        $results = $this->ok('add_words', ['cmid' => $wordcards->cmid, 'words' => [
            ['term' => 'spring', 'senseid' => 'abcdef123456'],
        ]])['results'];
        $this->assertSame('notfound', $results[0]['status']);
        $this->assertSame(3, $DB->count_records('wordcards_terms'));
    }

    /**
     * A list with something wrong in it adds nothing, and pictures are only made when asked for.
     */
    public function test_add_words_refused(): void {
        global $CFG, $DB;
        $wordcards = $this->activity();
        $this->dictionary('apple', [['a fruit', 'I ate an apple.']]);
        $add = function (array $words) use ($wordcards) {
            return ['cmid' => $wordcards->cmid, 'words' => $words];
        };
        $this->refused('add_words', $add([]));
        $this->refused('add_words', $add([['term' => 'apple'], ['term' => ' ']]));
        $this->refused('add_words', $add([['term' => 'apple'], ['term' => 'pear, plum']]));
        $this->refused('add_words', $add([['term' => 'apple', 'modelsentence' => 'An apple a day.']]));
        $this->refused('add_words', $add(array_fill(0, 201, ['term' => 'apple'])));
        $this->assertSame(0, $DB->count_records('wordcards_terms'));

        // Without the dictionary, words can still be added with definitions.
        $DB->set_field('wordcards', 'deflanguage', constants::M_DEFLANG_OTHER, ['id' => $wordcards->id]);
        $this->assertStringContainsString('zz', $this->refused('add_words', $add([['term' => 'apple']])));
        $task = '\\' . \mod_wordcards\task\generate_word_images::class;
        $this->ok('add_words', $add([['term' => 'apple', 'definition' => 'aval']]));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks($task));
        $this->ok('add_words', $add([['term' => 'pear', 'definition' => 'aas']]) + ['withimages' => true]);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks($task));

        $CFG->forced_plugin_settings['mod_wordcards']['apisecret'] = '';
        $this->assertSame(
            get_string('mcp_nocredentials', 'mod_wordcards'),
            $this->refused('lookup_words', $add(['plum']))
        );
    }

    /**
     * A student, or a teacher of another course, can do nothing to an activity.
     */
    public function test_access(): void {
        $wordcards = $this->activity();
        $calls = [
            'get_settings' => [],
            'update_settings' => ['settings' => ['name' => 'Mine now']],
            'list_words' => [],
            'lookup_words' => ['words' => ['apple']],
            'add_words' => ['words' => [['term' => 'apple', 'definition' => 'a fruit']]],
        ];
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $outsider = $this->getDataGenerator()->create_and_enrol($this->othercourse, 'editingteacher');
        foreach ([$student, $outsider] as $user) {
            $this->setUser($user);
            foreach ($calls as $tool => $args) {
                $this->refused($tool, ['cmid' => $wordcards->cmid] + $args);
            }
            $this->refused('create_activity', ['courseid' => $this->course->id, 'section' => 1, 'name' => 'Mine']);
        }
        $this->setUser($student);
        $this->assertSame([], $this->ok('list_courses')['courses']);
    }

    /**
     * A token needs the MCP capability, each time it is used.
     */
    public function test_token(): void {
        global $DB;
        set_config('enablewebservices', 1);
        try {
            facade::mint_or_reuse_token($this->teacher->id);
            $this->fail('A token was made without the capability');
        } catch (\moodle_exception $e) {
            $this->assertSame('nocapabilitytousethisservice', $e->errorcode);
        }
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('mod/wordcards:usemcp', CAP_ALLOW, $roleid, \context_system::instance());
        role_assign($roleid, $this->teacher->id, \context_system::instance());
        $token = facade::mint_or_reuse_token($this->teacher->id);
        $this->assertSame($token, facade::mint_or_reuse_token($this->teacher->id));
        $info = facade::authenticate($token);
        $this->assertTrue(facade::token_allows($info, 'mod_wordcards_add_words'));
        $this->assertFalse(facade::token_allows($info, 'mod_wordcards_queue_words'));

        role_unassign($roleid, $this->teacher->id, \context_system::instance()->id);
        try {
            facade::authenticate($token);
            $this->fail('The token still worked');
        } catch (\moodle_exception $e) {
            $this->assertSame('accessexception', $e->errorcode);
        }
        facade::revoke_tokens($this->teacher->id);
        $this->assertFalse($DB->record_exists('external_tokens', ['token' => $token]));
    }

    /**
     * Saving without the free mode checkboxes leaves free mode alone. Unticking them all turns it off.
     */
    public function test_freemode_without_the_form(): void {
        global $DB;
        $wordcards = $this->activity();
        $stored = $DB->get_field('wordcards', 'freemodeoptions', ['id' => $wordcards->id]);
        $this->assertNull($stored);
        $this->assertNotEmpty(utils::get_available_freemode_activities($stored));

        $save = $DB->get_record('wordcards', ['id' => $wordcards->id]);
        $save->instance = $save->id;
        $save->coursemodule = $wordcards->cmid;
        $save->freemode_scatter = 1;
        wordcards_update_instance(clone $save);
        unset($save->freemode_scatter, $save->freemodeoptions);
        wordcards_update_instance(clone $save);
        $stored = $DB->get_field('wordcards', 'freemodeoptions', ['id' => $wordcards->id]);
        $this->assertSame('{"activities":["scatter"]}', $stored);

        foreach (constants::FREEMODE_ACTIVITIES as $activity) {
            $save->{'freemode_' . $activity} = 0;
        }
        wordcards_update_instance(clone $save);
        $stored = $DB->get_field('wordcards', 'freemodeoptions', ['id' => $wordcards->id]);
        $this->assertSame('{"activities":[]}', $stored);
    }
}
