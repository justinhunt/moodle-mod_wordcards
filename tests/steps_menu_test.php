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

use mod_wordcards_module;

/**
 * What the steps menu shows.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_wordcards\output\renderer
 */
final class steps_menu_test extends \advanced_testcase {
    /** @var \stdClass the course */
    protected $course;

    /** @var \stdClass[] the words of the activity */
    protected $terms = [];

    /**
     * A course with a student, who is the current user.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/wordcards/lib.php');
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
    }

    /**
     * Create an activity with four words and two practice steps, the second a review.
     *
     * @param array $fields instance fields to change
     * @return mod_wordcards_module
     */
    protected function create_activity(array $fields = []): mod_wordcards_module {
        $gen = $this->getDataGenerator();
        $wordcards = $gen->create_module('wordcards', $fields + [
            'course' => $this->course->id,
            'journeymode' => constants::MODE_STEPS,
            'grade' => 100,
            'learnpoint' => 2,
            'maxattempts' => 0,
            'step1practicetype' => mod_wordcards_module::PRACTICETYPE_MATCHSELECT,
            'step2practicetype' => mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV,
            'step3practicetype' => mod_wordcards_module::PRACTICETYPE_NONE,
            'step4practicetype' => mod_wordcards_module::PRACTICETYPE_NONE,
            'step5practicetype' => mod_wordcards_module::PRACTICETYPE_NONE,
            'step1termcount' => 4,
            'step2termcount' => 4,
        ]);
        $this->terms = [];
        foreach (['tent', 'trail', 'canoe', 'kettle'] as $word) {
            $this->terms[] = $gen->get_plugin_generator('mod_wordcards')->create_term($wordcards->id, [
                'term' => $word, 'definition' => 'about ' . $word, 'ttsvoice' => 'Amy',
            ]);
        }
        return mod_wordcards_module::get_by_modid($wordcards->id);
    }

    /**
     * The data of the menu, after checking that the template renders with it.
     *
     * @param mod_wordcards_module $mod
     * @return array
     */
    protected function menu(mod_wordcards_module $mod): array {
        $page = new \moodle_page();
        $page->set_url('/mod/wordcards/view.php', ['id' => $mod->get_cmid()]);
        $page->set_cm($mod->get_cm());
        $page->set_pagelayout('incourse');
        $renderer = $page->get_renderer('mod_wordcards');
        $data = $renderer->steps_home_data($mod, $mod->get_terms());
        $html = $renderer->render_from_template('mod_wordcards/steps_menu', $data);
        $links = array_filter(array_column($data['steps'], 'url'));
        $this->assertSame(count($links), substr_count($html, '<a class="wc-step '));
        $this->assertSame(count($data['steps']) - count($links), substr_count($html, '<div class="wc-step '));
        return $data;
    }

    /**
     * Only the next step and finished ones are links, and each card says what it is and how it went.
     */
    public function test_step_cards(): void {
        $mod = $this->create_activity();
        $steps = $this->menu($mod)['steps'];
        // With no words to review yet, the review step is a practice step.
        $this->assertSame(['Learn Words', 'Practice 1', 'Practice 2'], array_column($steps, 'name'));
        $this->assertSame(['Meet the new words', 'Choose the Answer', 'Type the Answer'], array_column($steps, 'activity'));
        $this->assertSame(['Start', 'Locked', 'Locked'], array_column($steps, 'statustext'));
        $this->assertSame([true, false, false], array_map(fn($step) => $step['url'] !== '', $steps));

        $mod->complete_learn();
        $mod->complete_step(mod_wordcards_module::STATE_STEP1, 3);
        $data = $this->menu($mod);
        $this->assertSame(['Done. View again', 'Done, 75%. Again?', 'Start'], array_column($data['steps'], 'statustext'));
        $this->assertSame([true, true, true], array_map(fn($step) => $step['url'] !== '', $data['steps']));
        $this->assertFalse($data['finished']);
    }

    /**
     * Once everything is finished the menu shows the result, and practice steps are no longer links.
     */
    public function test_finished(): void {
        $mod = $this->create_activity(['maxattempts' => 1]);
        $mod->complete_learn([$this->terms[0]->id]);
        $mod->complete_step(mod_wordcards_module::STATE_STEP1, 4);
        $mod->complete_step(mod_wordcards_module::STATE_STEP2, 2);
        $data = $this->menu($mod);
        $this->assertSame('Your score is 75%. You have learned 1 of 4 words.', $data['finished']['message']);
        $this->assertSame('', $data['finished']['tryagainurl']);
        $this->assertNotEmpty($data['finished']['courseurl']);
        $this->assertSame(['Done. View again', 'Done, 100%', 'Done, 50%'], array_column($data['steps'], 'statustext'));
        $this->assertSame([true, false, false], array_map(fn($step) => $step['url'] !== '', $data['steps']));
        $this->assertSame('', $data['freemodeurl']);
    }

    /**
     * The message suggests free mode and trying again only when the student can do them.
     */
    public function test_finished_message_suggestions(): void {
        $cases = [
            [constants::MODE_STEPSTHENFREE, 0, 'Use free mode or try again to learn the rest.'],
            [constants::MODE_STEPSTHENFREE, 1, 'Use free mode to learn the rest.'],
            [constants::MODE_STEPS, 0, 'Try again to learn the rest.'],
        ];
        foreach ($cases as [$mode, $maxattempts, $expected]) {
            $mod = $this->create_activity(['journeymode' => $mode, 'maxattempts' => $maxattempts]);
            $mod->complete_learn();
            $mod->complete_step(mod_wordcards_module::STATE_STEP1, 4);
            $mod->complete_step(mod_wordcards_module::STATE_STEP2, 4);
            $this->assertSame(
                'Your score is 100%. You have learned 0 of 4 words. ' . $expected,
                $this->menu($mod)['finished']['message']
            );
        }
    }

    /**
     * In steps then free mode, free mode opens when the steps are finished and stays open.
     */
    public function test_free_mode_link(): void {
        $mod = $this->create_activity(['journeymode' => constants::MODE_STEPSTHENFREE]);
        $mod->complete_learn();
        $this->assertSame('', $this->menu($mod)['freemodeurl']);
        $mod->complete_step(mod_wordcards_module::STATE_STEP1, 4);
        $mod->complete_step(mod_wordcards_module::STATE_STEP2, 4);
        $data = $this->menu($mod);
        $this->assertNotEmpty($data['freemodeurl']);
        $this->assertNotEmpty($data['finished']['tryagainurl']);

        $mod->create_reattempt();
        $mod->update_state();
        $data = $this->menu($mod);
        $this->assertFalse($data['finished']);
        $this->assertNotEmpty($data['freemodeurl']);
    }

    /**
     * Each word shows whether it is known, learned, or how far along it is.
     */
    public function test_word_statuses(): void {
        $mod = $this->create_activity();
        $this->assertSame(array_fill(0, 4, 'Not yet'), array_column($this->menu($mod)['words'], 'status'));

        $mod->complete_learn([$this->terms[0]->id]);
        $mod->record_successful_association($this->terms[1]);
        $mod->record_successful_association($this->terms[1]);
        $mod->record_successful_association($this->terms[2]);
        $data = $this->menu($mod);
        $this->assertSame(['Known', 'Learned', '1 of 2', 'Not yet'], array_column($data['words'], 'status'));
        $this->assertSame('<b>2</b> of 4 words learned', $data['learnedsummary']);
        $this->assertEquals([100, 100, 50, 0], $data['segments']);
    }

    /**
     * The data of the Learn Words step, after checking that the template renders with it.
     *
     * @param mod_wordcards_module $mod
     * @return array
     */
    protected function learn(mod_wordcards_module $mod): array {
        $page = new \moodle_page();
        $page->set_url('/mod/wordcards/activity.php', ['id' => $mod->get_cmid(), 'nextstep' => 'terms']);
        $page->set_cm($mod->get_cm());
        $page->set_pagelayout('incourse');
        $renderer = $page->get_renderer('mod_wordcards');
        $data = $renderer->learn_page_data($mod, $mod->get_terms());
        $html = $renderer->render_from_template('mod_wordcards/learn_page', $data);
        $this->assertSame(4, substr_count($html, '<article '));
        $this->assertSame($data['canclaim'] ? 1 : 0, substr_count($html, 'data-action="know"'));
        $this->assertSame($data['onesided'] ? 0 : 8, substr_count($html, 'data-action="turn"'));
        return $data;
    }

    /**
     * Words can be chosen as known the first time only, up to half of the list.
     */
    public function test_learn_page(): void {
        $mod = $this->create_activity(['learnmodecards' => constants::M_CARDS_ONESIDED]);
        $mod->update_state();
        $data = $this->learn($mod);
        $this->assertTrue($data['canclaim']);
        $this->assertTrue($data['onesided']);
        $this->assertSame(
            ['You have chosen 2. That is the most you can choose.', 'You can choose 1 more word.', 'You can choose 2 words.'],
            json_decode($data['hints'])
        );
        $this->assertSame(['Card 1 of 4', 'Card 2 of 4', 'Card 3 of 4', 'Card 4 of 4'], array_column($data['words'], 'position'));

        $mod->complete_learn([$this->terms[1]->id]);
        $data = $this->learn($mod);
        $this->assertFalse($data['canclaim']);
        $this->assertSame([false, true, false, false], array_column($data['words'], 'learned'));
    }

    /**
     * Teachers can try choosing words, and nothing is saved. Two sided cards can be turned.
     */
    public function test_learn_page_for_teacher(): void {
        global $DB;
        $mod = $this->create_activity(['learnmodecards' => constants::M_CARDS_TWOSIDED]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $data = $this->learn($mod);
        $this->assertTrue($data['canclaim']);
        $this->assertFalse($data['onesided']);
        $this->assertTrue($mod->complete_learn([$this->terms[0]->id]));
        $this->assertSame(0, $DB->count_records(constants::M_ASSOCTABLE));
    }

    /**
     * Teachers can open every step.
     */
    public function test_teacher(): void {
        $mod = $this->create_activity();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $data = $this->menu($mod);
        $this->assertTrue($data['isteacher']);
        $this->assertFalse($data['finished']);
        $this->assertSame(['Open', 'Open', 'Open'], array_column($data['steps'], 'statustext'));
        $this->assertSame('Review 2', $data['steps'][2]['name']);
        $this->assertCount(3, array_filter(array_column($data['steps'], 'url')));
    }
}
