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

namespace mod_wordcards;

use mod_wordcards_external;
use mod_wordcards_module;

/**
 * Moving through the steps of an activity in steps mode.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_wordcards_module
 * @covers     \mod_wordcards_external
 * @covers     \mod_wordcards\event\word_learned
 */
final class steps_test extends \advanced_testcase {
    /** @var \stdClass the course */
    protected $course;

    /** @var \stdClass a student in the course */
    protected $student;

    /**
     * Load the library files.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/mod/wordcards/lib.php');
        require_once($CFG->libdir . '/gradelib.php');
    }

    /**
     * A course with a student, who is the current user.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($this->student);
    }

    /**
     * Create an activity with three practice steps of four words each.
     *
     * @param array $fields instance fields to change
     * @param int $wordcount how many words to add
     * @return array the module and its terms
     */
    protected function create_activity(array $fields = [], int $wordcount = 10): array {
        $gen = $this->getDataGenerator();
        $wordcards = $gen->create_module('wordcards', $fields + [
            'course' => $this->course->id,
            'journeymode' => constants::MODE_STEPS,
            'grade' => 100,
            'learnpoint' => 2,
            'maxattempts' => 0,
            'step1practicetype' => mod_wordcards_module::PRACTICETYPE_MATCHSELECT,
            'step2practicetype' => mod_wordcards_module::PRACTICETYPE_MATCHTYPE,
            'step3practicetype' => mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV,
            'step4practicetype' => mod_wordcards_module::PRACTICETYPE_NONE,
            'step5practicetype' => mod_wordcards_module::PRACTICETYPE_NONE,
            'step1termcount' => 4,
            'step2termcount' => 4,
            'step3termcount' => 4,
            'step4termcount' => 4,
            'step5termcount' => 4,
        ]);
        $terms = [];
        for ($i = 1; $i <= $wordcount; $i++) {
            $terms[] = $gen->get_plugin_generator('mod_wordcards')->create_term($wordcards->id, ['term' => 'word' . $i]);
        }
        return [mod_wordcards_module::get_by_modid($wordcards->id), $terms];
    }

    /**
     * The status of each step, by state.
     *
     * @param mod_wordcards_module $mod
     * @return array
     */
    protected function statuses(mod_wordcards_module $mod): array {
        return array_column($mod->get_steps(), 'status', 'state');
    }

    /**
     * Steps open one at a time, and the last one finishes and grades the attempt.
     */
    public function test_steps_open_in_order(): void {
        [$mod] = $this->create_activity();
        $this->assertSame([
            'terms' => 'next',
            'step1practicetype' => 'locked',
            'step2practicetype' => 'locked',
            'step3practicetype' => 'locked',
        ], $this->statuses($mod));

        // Nothing can be finished before the words are learned, or out of order.
        $this->assertFalse($mod->complete_step(mod_wordcards_module::STATE_STEP1, 4));
        $this->assertTrue($mod->complete_learn());
        $this->assertFalse($mod->complete_step(mod_wordcards_module::STATE_STEP2, 4));
        $this->assertFalse($mod->complete_step('nonsense', 4));
        $this->assertSame('next', $this->statuses($mod)['step1practicetype']);

        $this->assertTrue($mod->complete_step(mod_wordcards_module::STATE_STEP1, 4));
        $this->assertSame(['done', 'done', 'next', 'locked'], array_values($this->statuses($mod)));
        $this->assertTrue($mod->complete_step(mod_wordcards_module::STATE_STEP2, 2));
        $this->assertFalse($mod->has_user_finished_latest_attempt());
        $this->assertTrue($mod->complete_step(mod_wordcards_module::STATE_STEP3, 0));

        $this->assertTrue($mod->has_user_finished_latest_attempt());
        $this->assertSame(['done', 'done', 'done', 'done'], array_values($this->statuses($mod)));
        $attempt = $mod->get_latest_attempt();
        $this->assertEquals([100, 50, 0, 50], [$attempt->grade1, $attempt->grade2, $attempt->grade3, $attempt->totalgrade]);
        $grades = grade_get_grades($this->course->id, 'mod', 'wordcards', $mod->get_id(), $this->student->id);
        $this->assertEquals(50, $grades->items[0]->grades[$this->student->id]->grade);
    }

    /**
     * Getting a word right does not finish a step that was only opened.
     */
    public function test_opened_step_is_not_finished(): void {
        [$mod, $terms] = $this->create_activity();
        $mod->complete_learn([$terms[0]->id]);
        $mod->record_successful_association($terms[1]);
        $mod->update_state();
        $this->assertSame(mod_wordcards_module::STATE_STEP1, $mod->get_state()[0]);
    }

    /**
     * Redoing a finished step changes neither its score nor the student's place.
     */
    public function test_redo_keeps_first_score(): void {
        [$mod] = $this->create_activity();
        $mod->complete_learn();
        $mod->complete_step(mod_wordcards_module::STATE_STEP1, 1);
        $this->assertTrue($mod->can_open_step(mod_wordcards_module::STATE_STEP1));
        $this->assertTrue($mod->can_open_step(mod_wordcards_module::STATE_STEP2));
        $this->assertFalse($mod->can_open_step(mod_wordcards_module::STATE_STEP3));

        $this->assertTrue($mod->complete_step(mod_wordcards_module::STATE_STEP1, 4));
        $attempt = $mod->get_latest_attempt();
        $this->assertEquals(25, $attempt->grade1);
        $this->assertEquals(0, $attempt->grade2);
        $this->assertSame(mod_wordcards_module::STATE_STEP2, $attempt->state);
    }

    /**
     * Once every step is finished the steps close, until the student tries again.
     */
    public function test_finished_attempt_and_try_again(): void {
        [$mod, $terms] = $this->create_activity(['maxattempts' => 2]);
        $this->assertTrue($mod->is_first_learn_pass());
        $mod->complete_learn();
        foreach ([1, 2, 3] as $step) {
            $mod->complete_step('step' . $step . 'practicetype', 4);
        }
        $this->assertFalse($mod->can_open_step(mod_wordcards_module::STATE_STEP1));
        $this->assertTrue($mod->can_open_step(mod_wordcards_module::STATE_TERMS));
        $this->assertTrue($mod->can_attempt());

        // Trying again starts at the first practice step, and known words can no longer be chosen.
        $mod->create_reattempt();
        $this->assertFalse($mod->is_first_learn_pass());
        $mod->update_state();
        $this->assertSame(['done', 'next', 'locked', 'locked'], array_values($this->statuses($mod)));
        $mod->complete_learn([$terms[0]->id]);
        $this->assertSame(0, $mod->get_user_learned_count());

        foreach ([1, 2, 3] as $step) {
            $mod->complete_step('step' . $step . 'practicetype', 4);
        }
        $this->assertFalse($mod->can_attempt());
    }

    /**
     * The most words that can be claimed as known is six, or half of a short list.
     */
    public function test_max_known_words(): void {
        foreach ([4 => 2, 5 => 2, 10 => 5, 12 => 6, 30 => 6] as $wordcount => $max) {
            [$mod] = $this->create_activity([], $wordcount);
            $this->assertSame($max, $mod->get_max_known_words());
        }
    }

    /**
     * Words the student knows count as learned, and are flagged as claimed.
     */
    public function test_known_words_are_learned(): void {
        global $DB;
        [$mod, $terms] = $this->create_activity();
        $this->assertTrue(mod_wordcards_external::complete_learn($mod->get_id(), [$terms[0]->id, $terms[3]->id]));
        $this->assertSame(2, $mod->get_user_learned_count());
        $this->assertSame(2, $DB->count_records('wordcards_associations', ['userid' => $this->student->id, 'selfclaim' => 1]));
        $this->assertTrue($mod->has_seen_all_terms());
        $this->assertSame(mod_wordcards_module::STATE_STEP1, $mod->get_state()[0]);

        // Sending it again, as after a dropped connection, is harmless.
        $this->assertTrue(mod_wordcards_external::complete_learn($mod->get_id(), [$terms[0]->id, $terms[3]->id]));
        // Other words can not be added later, as from a second window.
        $this->assertFalse(mod_wordcards_external::complete_learn($mod->get_id(), [$terms[5]->id]));
        $this->assertSame(2, $mod->get_user_learned_count());
    }

    /**
     * Claims over the limit are refused, and nothing is saved.
     */
    public function test_too_many_known_words(): void {
        [$mod, $terms] = $this->create_activity();
        try {
            mod_wordcards_external::complete_learn($mod->get_id(), array_column(array_slice($terms, 0, 6), 'id'));
            $this->fail('Six of ten words were accepted');
        } catch (\invalid_parameter_exception $e) {
            $this->assertSame(0, $mod->get_user_learned_count());
            $this->assertSame(mod_wordcards_module::STATE_TERMS, $mod->get_state()[0]);
        }
    }

    /**
     * Words of another activity cannot be claimed.
     */
    public function test_known_word_of_another_activity(): void {
        [$mod] = $this->create_activity();
        [, $otherterms] = $this->create_activity();
        $this->expectException(\invalid_parameter_exception::class);
        mod_wordcards_external::complete_learn($mod->get_id(), [$otherterms[0]->id]);
    }

    /**
     * The word learned event is sent once for each word, and not for a word the student already knew.
     */
    public function test_word_learned_event(): void {
        global $DB;
        [$mod, $terms] = $this->create_activity();
        $sink = $this->redirectEvents();
        $sent = function () use ($sink): array {
            $events = array_filter($sink->get_events(), fn($event) => $event instanceof event\word_learned);
            $sink->clear();
            return array_values($events);
        };

        // Two right answers are needed to learn a word. After that nothing more is sent.
        $mod->record_successful_association($terms[0]);
        $this->assertCount(0, $sent());
        $mod->record_successful_association($terms[0]);
        $events = $sent();
        $this->assertCount(1, $events);
        $this->assertSame('c', $events[0]->crud);
        $this->assertEquals($terms[0]->id, $events[0]->other['termid']);
        $this->assertEquals($this->student->id, $events[0]->userid);
        $row = $DB->get_record('wordcards_associations', ['userid' => $this->student->id, 'termid' => $terms[0]->id]);
        $this->assertEquals($row, $events[0]->get_record_snapshot('wordcards_associations', $row->id));
        $mod->record_successful_association($terms[0]);
        $mod->record_successful_learn($terms[0]);
        $this->assertCount(0, $sent());

        // A word can also be learned in one go.
        $mod->record_successful_learn($terms[1]);
        $this->assertCount(1, $sent());
        $mod->record_successful_learn($terms[1]);
        $this->assertCount(0, $sent());

        // The student said they knew this one.
        $mod->record_successful_learn($terms[2], true);
        $mod->record_successful_learn($terms[2]);
        $this->assertCount(0, $sent());
        $this->assertDebuggingNotCalled();
    }

    /**
     * Words Preview is not a step any more.
     */
    public function test_words_preview_is_skipped(): void {
        [$mod] = $this->create_activity([
            'step1practicetype' => mod_wordcards_module::PRACTICETYPE_WORDPREVIEW,
            'step3practicetype' => mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV,
        ]);
        $this->assertSame(['terms', 'step2practicetype'], array_keys($this->statuses($mod)));
        $mod->complete_learn();
        $this->assertSame(mod_wordcards_module::STATE_STEP2, $mod->get_state()[0]);
        $mod->complete_step(mod_wordcards_module::STATE_STEP2, 3);
        $this->assertEquals(75, $mod->get_latest_attempt()->totalgrade);
    }

    /**
     * The upgrade turns preview steps into unused ones, and leaves the other steps alone.
     */
    public function test_upgrade_removes_words_preview_steps(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/wordcards/db/upgrade.php');
        $types = [
            'step1practicetype' => mod_wordcards_module::PRACTICETYPE_WORDPREVIEW,
            'step2practicetype' => mod_wordcards_module::PRACTICETYPE_DICTATION,
            'step3practicetype' => mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV,
            'step4practicetype' => mod_wordcards_module::PRACTICETYPE_SCATTER,
            'step5practicetype' => mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV,
        ];
        [$mod] = $this->create_activity($types);
        set_config('version', 2026122600, 'mod_wordcards');
        xmldb_wordcards_upgrade(2026122600);
        $record = $DB->get_record('wordcards', ['id' => $mod->get_id()], implode(',', array_keys($types)));
        $this->assertEquals([0, 3, 0, 15, 12], array_values((array) $record));
    }

    /**
     * Words Preview is not offered for any step. The first step can be left out, and only practices new words.
     */
    public function test_step_choices_in_settings(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        $mform = new \MoodleQuickForm('test', 'post', '');
        utils::add_mform_elements($mform, \context_course::instance($this->course->id));
        for ($step = 1; $step <= 5; $step++) {
            $element = $mform->getElement('step' . $step . 'practicetype');
            $values = array_map(fn($option) => (int) $option['attr']['value'], $element->_options);
            $this->assertSame(mod_wordcards_module::PRACTICETYPE_NONE, $values[0]);
            $this->assertNotContains(mod_wordcards_module::PRACTICETYPE_WORDPREVIEW, $values);
            $this->assertNotContains(mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV, $values);
            $this->assertCount($step == 1 ? 8 : 15, $values);
        }
    }

    /**
     * A student who was on a step that is no longer used moves on to the next one, or finishes.
     */
    public function test_attempt_parked_on_a_removed_step(): void {
        global $DB;
        [$mod] = $this->create_activity(['step3practicetype' => mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV]);
        $mod->complete_learn();
        $mod->complete_step(mod_wordcards_module::STATE_STEP1, 4);
        $mod->complete_step(mod_wordcards_module::STATE_STEP2, 4);
        $attempt = $mod->get_latest_attempt();
        $this->assertSame(mod_wordcards_module::STATE_END, $attempt->state);

        // As left by a version in which the preview was a step.
        $DB->update_record('wordcards_progress', ['id' => $attempt->id, 'state' => 'step3practicetype', 'totalgrade' => 0]);
        $this->assertSame(mod_wordcards_module::STATE_END, $mod->get_state()[0]);
        $mod->update_state();
        $this->assertTrue($mod->has_user_finished_latest_attempt());
        $this->assertEquals(100, $mod->get_latest_attempt()->totalgrade);
    }

    /**
     * Finishing the last step completes the activity.
     */
    public function test_completion_when_finished(): void {
        [$mod] = $this->create_activity(['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionwhenfinish' => 1]);
        $completion = new \completion_info($this->course);
        $mod->complete_learn();
        $mod->complete_step(mod_wordcards_module::STATE_STEP1, 4);
        $mod->complete_step(mod_wordcards_module::STATE_STEP2, 4);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($mod->get_cm())->completionstate);
        $mod->complete_step(mod_wordcards_module::STATE_STEP3, 4);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($mod->get_cm())->completionstate);
    }

    /**
     * Teachers can open everything, and nothing is recorded for them.
     */
    public function test_teacher_records_nothing(): void {
        global $DB;
        [$mod, $terms] = $this->create_activity();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->assertSame(['open'], array_values(array_unique($this->statuses($mod))));
        $this->assertTrue($mod->can_open_step(mod_wordcards_module::STATE_STEP3));
        $this->assertTrue(mod_wordcards_external::complete_learn($mod->get_id(), [$terms[0]->id]));
        $this->assertTrue(mod_wordcards_external::report_step_grade($mod->get_id(), 4, 'step1practicetype'));
        $this->assertSame(0, $DB->count_records('wordcards_progress'));
        $this->assertSame(0, $DB->count_records('wordcards_associations'));
    }

    /**
     * The step grade web service finishes the named step, or the current one when none is named.
     */
    public function test_report_step_grade(): void {
        [$mod] = $this->create_activity();
        $mod->complete_learn();
        $this->assertTrue(mod_wordcards_external::report_step_grade($mod->get_id(), 9, 'step1practicetype'));
        $this->assertEquals(100, $mod->get_latest_attempt()->grade1);
        $this->assertTrue(mod_wordcards_external::report_step_grade($mod->get_id(), 2));
        $this->assertEquals(50, $mod->get_latest_attempt()->grade2);
        $this->assertSame(mod_wordcards_module::STATE_STEP3, $mod->get_state()[0]);
    }

    /**
     * Practice in session mode, which also reports a grade, does not finish steps.
     */
    public function test_session_mode_does_not_finish_steps(): void {
        global $DB;
        [$mod] = $this->create_activity();
        $mod->complete_learn();
        $DB->set_field('wordcards', 'journeymode', constants::MODE_SESSION, ['id' => $mod->get_id()]);
        $this->assertFalse(mod_wordcards_external::report_step_grade($mod->get_id(), 4));
        $this->assertSame(mod_wordcards_module::STATE_STEP1, $mod->get_state()[0]);
    }

    /**
     * Someone outside the course cannot report a grade.
     */
    public function test_report_step_grade_needs_access(): void {
        [$mod] = $this->create_activity();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\require_login_exception::class);
        mod_wordcards_external::report_step_grade($mod->get_id(), 4, 'step1practicetype');
    }
}
