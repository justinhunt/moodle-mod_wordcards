<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Renderer.
 *
 * @package    mod_wordcards
 * @author     Frédéric Massart - FMCorz.net
 * @copyright  2016 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Renderer class.
 *
 * @package mod_wordcards
 * @author  Frédéric Massart - FMCorz.net
 */

namespace mod_wordcards\output;

use mod_wordcards\my_words_pool;
use mod_wordcards\utils;
use mod_wordcards\constants;
use mod_wordcards\cbcredentials;

class renderer extends \plugin_renderer_base
{

    public function definitions_page_data(\mod_wordcards_module $mod, $definitions, $embed = 0)
    {
        global $USER;

        $mywordspool = new my_words_pool($mod->get_course()->id);

        // Randomize definitions.
        shuffle($definitions);

        $firstcardset = false;
        foreach ($definitions as $def) {
            // we cheat here , and add an index to avoid flicker before we apply the show/hide to flashcards
            if (!$firstcardset) {
                $def->isfirstcard = true;
                $firstcardset = true;
            }
            // make sure each definition has a voice
            if ($def->ttsvoice == 'Auto' || $def->ttsvoice == '') {
                $def->ttsvoice = utils::fetch_auto_voice($mod->get_mod()->ttslanguage);
            }
            // Add flag to show if it's in "My words" or not.
            $def->isinmywords = $mywordspool->has_term($def->id);
        }

        // is this word learned?
        $definitions = $mod->insert_learned_state($definitions);

        // attempt info
        $canattempt = $mod->can_attempt();
        $attempts = $mod->get_attempts();
        $canmanage = $mod->can_manage();
        if ($attempts) {
            $attemptcount = count($attempts);
        } else {
            $attemptcount = 0;
        }
        $maxattempts = $mod->get_mod()->maxattempts;
        $isreattempt = $attemptcount > 0 && $canattempt && !$canmanage;
        if ($isreattempt) {
            $nextaction = 'reattempt';
            $reattempt = 1;
            // $nextbuttontext=get_string('reattempt',constants::M_COMPONENT);
            // some felt "try again" was confusing here ... not sure .. but ok justin 20231118
            $nextbuttontext = get_string('continue', constants::M_COMPONENT);
        } else if ($attemptcount == 0 || $canattempt) {
            $nextaction = 'attempt';
            $reattempt = 0;
            $nextbuttontext = get_string('continue', constants::M_COMPONENT);
        } else {
            $nextaction = 'none';
            $reattempt = 0;
            $nextbuttontext = get_string('continue', constants::M_COMPONENT);
        }

        // config
        $config = get_config('mod_wordcards');
        $token = utils::fetch_token($config->apiuser, $config->apisecret);
        $journeymode = $mod->get_mod()->journeymode; // get_config(constants::M_COMPONENT, 'journeymode');

        // video examples (or not)
        if ($mod->get_mod()->videoexamples) {
            // fetch the lang name and accent (if any) for youglish
            $youglish = utils::get_youglish_config($mod->get_mod()->ttslanguage);
        } else {
            $youglish = false;
        }

        $data = [
            'uniqid' => \html_writer::random_id('wordcards'),
            'canmanage' => $mod->can_manage(),
            'canattempt' => $canattempt,
            'attemptcount' => $attemptcount,
            'maxattempts' => $maxattempts,
            'nextaction' => $nextaction,
            'nextbuttontext' => $nextbuttontext,
            'isreattempt' => $isreattempt,
            'str_definition' => get_string('definition', 'mod_wordcards'),
            'definitions' => array_values($definitions),
            'imageonfront' => $mod->get_mod()->imageonfront,
            // Step 1 plumbs this through unused: the template still renders the two sided card
            // either way, so flipping the setting is provably inert until the card itself lands.
            'onesided' => (int)$mod->get_mod()->learnmodecards === constants::M_CARDS_ONESIDED,
            'youglish' => $youglish,
            'gotit' => get_string('gotit', 'mod_wordcards'),
            'loading' => get_string('loading', 'mod_wordcards'),
            'loadingurl' => $this->image_url('i/loading_small')->out(true),
            'markasseen' => get_string('markasseen', 'mod_wordcards'),
            'modid' => $mod->get_id(),
            'nexturl' => (new \moodle_url('/mod/wordcards/activity.php', [
                'id' => $mod->get_cmid(),
                'nextstep' => \mod_wordcards_module::STATE_STEP1,
                'reattempt' => $reattempt,
                'embed' => $embed,
            ]))->out(true),
            'noteaboutseenforteachers' => get_string('noteaboutseenforteachers', 'mod_wordcards'),
            'notseenurl' => $this->image_url('not-seen', 'mod_wordcards')->out(true),
            'definition_grid' => $this->image_url('grid', 'mod_wordcards')->out(true),
            'definition_flashcards' => $this->image_url('flashcards', 'mod_wordcards')->out(true),
            'seenurl' => $this->image_url('seen', 'mod_wordcards')->out(true),
            'str_term' => get_string('term', 'mod_wordcards'),
            'termnotseen' => get_string('termnotseen', 'mod_wordcards'),
            'termseen' => get_string('termseen', 'mod_wordcards'),
            'token' => $token,
            'region' => $config->awsregion,
            'owner' => hash('md5', $USER->username),
            'cloudpoodllurl' => utils::get_cloud_poodll_server(),
            'cmid' => $mod->get_cmid(),
            'freemodeavailable' => $journeymode == constants::MODE_FREE || ($journeymode == constants::MODE_STEPSTHENFREE && $attemptcount > 0),
            'stepsmodeavailable' => $journeymode == constants::MODE_STEPS || $journeymode == constants::MODE_STEPSTHENFREE,
        ];

        $data['optshtml'] = \html_writer::tag('input', '', ['id' => $data['uniqid'], 'type' => 'hidden', 'value' => json_encode($data)]);
        $jsdata = ['widgetid' => $data['uniqid']];
        $this->page->requires->js_call_amd("mod_wordcards/definitions", 'init', [$jsdata]);

        // Heading and intro paras (these are after opthtml for JS as we dont want to include them there).
        $data['introheading'] = get_string('tabdefinitions', 'mod_wordcards');
        $stringmanager = get_string_manager();
        $data['introstrings'] = [];
        for ($x = 1; $x <= 10; $x++) {
            $stringkey = 'startintropara' . $x;
            if ($stringmanager->string_exists($stringkey, 'mod_wordcards')) {
                $data['introstrings'][] = get_string($stringkey, 'mod_wordcards');
            } else {
                break;
            }
        }
        return $data;
    }

    // Use page layout to reconstruct embed flag so we can generate links that maintain it.
    public function get_embed_flag()
    {
        switch ($this->page->pagelayout) {
            case 'popup':
                $embed = 2;
                break;
            case 'embedded':
                $embed = 1;
                break;
            default:
                $embed = 0;
        }
        return $embed;
    }

    public function cancel_attempt_button($mod)
    {

        // teachers can not attempt, so they cant quite attempts either
        if ($mod->can_manage() || $mod->can_viewreports()) {
            return "";
        }

        $data = [
            'modid' => $mod->get_id(),
            'cancelurl' => (new \moodle_url('/mod/wordcards/activity.php', [
                'id' => $mod->get_cmid(),
                'cancelattempt' => 1,
                'embed' => $this->get_embed_flag(),
            ]))->out(true),
        ];
        $this->page->requires->js_call_amd("mod_wordcards/cancel_attempt_button", 'init', [$data]);
        return $this->render_from_template('mod_wordcards/cancel_attempt_button', $data);
    }

    public function no_definitions_yet($mod)
    {
        $displaytext = $this->output->box_start();
        $displaytext .= $this->output->heading(get_string('nodefinitions', constants::M_COMPONENT), 3, 'main');
        $showaddwordlinks = $mod->can_manage();
        if ($showaddwordlinks) {
            $displaytext .= \html_writer::div(get_string('letsaddwords', constants::M_COMPONENT), '', []);
            $displaytext .= $this->output->single_button(new \moodle_url(
                constants::M_URL . '/managewords.php',
                ['id' => $mod->get_cmid()]
            ), get_string('addwords', constants::M_COMPONENT));
        }
        $displaytext .= $this->output->box_end();
        $ret = \html_writer::div($displaytext, '');
        return $ret;
    }

    private function make_json_string($definitions, $mod)
    {

        $defs = [];
        foreach ($definitions as $definition) {
            $def = new \stdClass();
            $def->image = $definition->image;
            $def->audio = $definition->audio;
            $def->alternates = $definition->alternates;
            $def->ttsvoice = $definition->ttsvoice;
            $def->id = $definition->id;
            $def->term = $definition->term;
            $def->model_sentence = $definition->model_sentence;
            $def->model_sentence_audio = $definition->model_sentence_audio;
            $def->definition = $definition->definition;
            if (isset($definition->learned)) {
                $def->learned = $definition->learned;
            }
            if (isset($definition->learned_progress)) {
                $def->learnedprogress = $definition->learned_progress;
            }
            if ($mod->get_mod()->showimageflip) {
                $def->showimageflip = true;
            }
            // which face to tag as front and which as back
            if ($mod->get_mod()->frontfaceflip == constants::M_FRONTFACEFLIP_DEF) {
                $def->frontfacedef = true;
            }
            $defs[] = $def;
        }
        $defsobject = new \stdClass();
        $defsobject->terms = $defs;
        return json_encode($defsobject);
    }


    public function a4e_page(\mod_wordcards_module $mod, int $practicetype, array $definitions, int $currentmode, $currentstep = '')
    {
        global $USER, $PAGE, $OUTPUT;

        // Config.
        $config = get_config('mod_wordcards');

        // Get state.
        list($state) = $mod->get_state();

        // make sure each definition has a voice
        foreach ($definitions as $def) {
            if ($def->ttsvoice == 'Auto' || $def->ttsvoice == '') {
                $def->ttsvoice = utils::fetch_auto_voice($mod->get_mod()->ttslanguage);
            }
        }

        $widgetid = \html_writer::random_id();
        $jsonstring = $this->make_json_string($definitions, $mod);
        $optshtml = \html_writer::tag('input', '', ['id' => $widgetid, 'type' => 'hidden', 'value' => $jsonstring]);

        if ($currentstep) {
            $nexturl = $this->steps_home_url($mod);
        } else {
            // In Freemode we will not have a next or current step, so we pass an empty next URL to JS.
            $nexturl = '';
        }

        $token = utils::fetch_token($config->apiuser, $config->apisecret);

        $opts = [
            'widgetid' => $widgetid,
            'ttslanguage' => $mod->get_mod()->ttslanguage,
            'dryRun' => $mod->can_manage() && ($currentmode == constants::CURRENTMODE_STEPS),
            'nexturl' => $nexturl,
            'step' => $currentstep,
            'region' => $config->awsregion,
            'token' => $token,
            'owner' => hash('md5', $USER->username),
            'cloudpoodllurl' => utils::get_cloud_poodll_server(),
            'modid' => $mod->get_id(),
            'isfreemode' => ($currentmode == constants::CURRENTMODE_FREE),
        ];

        $data = [];
        switch ($practicetype) {
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT:
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV:
                $opts['msoptions'] = $mod->get_mod()->msoptions;
                $this->page->requires->js_call_amd("mod_wordcards/matchselect", 'init', [$opts]);
                $activityhtml = $this->render_from_template('mod_wordcards/matchselect_page', $data);
                break;
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE:
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV:
                $this->page->requires->js_call_amd("mod_wordcards/matchtype", 'init', [$opts]);
                $activityhtml = $this->render_from_template('mod_wordcards/matchtype_page', $data);
                break;
            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE:
            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE_REV:
                $opts['lcoptions'] = $mod->get_mod()->lcoptions;
                $this->page->requires->js_call_amd("mod_wordcards/listenchoose", 'init', [$opts]);
                $activityhtml = $this->render_from_template('mod_wordcards/listenchoose_page', $data);
                break;
            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME:
            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV:
                $opts['sgoptions'] = $mod->get_mod()->sgoptions;
                $this->page->requires->js_call_amd("mod_wordcards/spacegame", 'init', [$opts]);
                $activityhtml = $this->render_from_template('mod_wordcards/spacegame_page', $data);
                break;

            case \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW:
            case \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV:
                // $opts['wpoptions'] = $mod->get_mod()->wpoptions;
                $this->page->requires->js_call_amd("mod_wordcards/wordpreview", 'init', [$opts]);
                $activityhtml = $this->render_from_template('mod_wordcards/wordpreview_page', $data);
                break;

            case \mod_wordcards_module::PRACTICETYPE_SCATTER:
            case \mod_wordcards_module::PRACTICETYPE_SCATTER_REV:
                $opts['scatteroptions'] = $mod->get_mod()->scatteroptions;
                $this->page->requires->js_call_amd("mod_wordcards/scatter", 'init', [$opts]);
                $activityhtml = $this->render_from_template('mod_wordcards/scatter_page', $data);
                break;

            case \mod_wordcards_module::PRACTICETYPE_DICTATION:
            case \mod_wordcards_module::PRACTICETYPE_DICTATION_REV:
            default:
                $this->page->requires->js_call_amd("mod_wordcards/dictation", 'init', [$opts]);
                $activityhtml = $this->render_from_template('mod_wordcards/dictation_page', $data);
        }
        return $optshtml . $activityhtml;
    }

    /**
     * The address of the steps menu, where the user goes back to after each step.
     *
     * @param \mod_wordcards_module $mod
     * @return string
     */
    public function steps_home_url(\mod_wordcards_module $mod): string {
        return (new \moodle_url('/mod/wordcards/view.php', [
            'id' => $mod->get_cmid(),
            'embed' => $this->get_embed_flag(),
        ]))->out(false);
    }

    /**
     * The steps menu, with the list of words under it.
     *
     * @param \mod_wordcards_module $mod
     * @param array $terms the words of the activity
     * @return string HTML
     */
    public function steps_home(\mod_wordcards_module $mod, array $terms): string {
        $this->init_steps_audio();
        return $this->render_from_template(constants::M_COMPONENT . '/steps_menu', $this->steps_home_data($mod, $terms));
    }

    /**
     * Make the audio buttons of the steps menu and the Learn Words step work.
     */
    protected function init_steps_audio(): void {
        global $USER;
        $config = get_config(constants::M_COMPONENT);
        $this->page->requires->js_call_amd(constants::M_COMPONENT . '/a4e', 'init_audio', [
            utils::fetch_token($config->apiuser, $config->apisecret),
            $config->awsregion,
            hash('md5', $USER->username),
            utils::get_cloud_poodll_server(),
        ]);
    }

    /**
     * The Learn Words step: the cards, and the check of the words the student says they know.
     *
     * @param \mod_wordcards_module $mod
     * @param array $terms the words of the activity
     * @return string HTML
     */
    public function learn_page(\mod_wordcards_module $mod, array $terms): string {
        $data = $this->learn_page_data($mod, $terms);
        $this->init_steps_audio();
        $this->page->requires->js_call_amd(constants::M_COMPONENT . '/cardactions', 'init', [$data['youglish']]);
        $this->page->requires->js_call_amd(constants::M_COMPONENT . '/learnwords', 'init');
        return $this->render_from_template(constants::M_COMPONENT . '/learn_page', $data);
    }

    /**
     * The data for the Learn Words step.
     *
     * @param \mod_wordcards_module $mod
     * @param array $terms the words of the activity
     * @return array
     */
    public function learn_page_data(\mod_wordcards_module $mod, array $terms): array {
        global $USER;
        $isteacher = $mod->can_manage() || $mod->can_viewreports();
        $maxknown = $mod->get_max_known_words();
        $onesided = (int) $mod->get_mod()->learnmodecards === constants::M_CARDS_ONESIDED;
        $words = $this->steps_word_data($mod, $terms);
        $total = count($words);
        foreach ($words as $i => $word) {
            $words[$i]['isfirst'] = $i == 0;
            $words[$i]['position'] = get_string('learn_position', constants::M_COMPONENT, ['number' => $i + 1, 'total' => $total]);
        }

        // What to say for each number of words the student can still choose.
        $hints = [get_string('learn_nomore', constants::M_COMPONENT, $maxknown)];
        for ($left = 1; $left <= $maxknown; $left++) {
            $key = $left == 1 ? 'learn_canchooseone' : 'learn_canchoose';
            $hints[] = get_string($key . ($left == $maxknown ? '' : 'more'), constants::M_COMPONENT, $left);
        }

        // Only two sided cards have room for a video.
        $youglish = false;
        if (!$onesided && $mod->get_mod()->videoexamples) {
            $youglish = utils::get_youglish_config($mod->get_mod()->ttslanguage);
        }

        return [
            'isteacher' => $isteacher,
            'modid' => $mod->get_id(),
            'homeurl' => $this->steps_home_url($mod),
            // Teachers can try what a student does the first time. Nothing is saved for them.
            'canclaim' => $maxknown > 0 && ($isteacher || $mod->is_first_learn_pass()),
            'maxknown' => $maxknown,
            'hints' => json_encode($hints),
            'hint' => $hints[$maxknown],
            // The browser remembers the place in the cards, for this user and this attempt.
            'storagekey' => implode('_', ['mod_wordcards_learn', $mod->get_id(), $USER->id, $mod->get_latest_attempt()->id ?? 0]),
            'total' => $total,
            'position' => $words[0]['position'] ?? '',
            'islast' => $total == 1,
            'onesided' => $onesided,
            'imageonfront' => (bool) $mod->get_mod()->imageonfront,
            // Some languages have no videos.
            'youglish' => !empty($youglish['lang']) ? $youglish : false,
            'words' => $words,
        ];
    }

    /**
     * The data for the steps menu: progress, the steps, and the list of words.
     *
     * @param \mod_wordcards_module $mod
     * @param array $terms the words of the activity
     * @return array
     */
    public function steps_home_data(\mod_wordcards_module $mod, array $terms): array {
        $isteacher = $mod->can_manage() || $mod->can_viewreports();
        $embed = $this->get_embed_flag();
        $finished = $mod->has_user_finished_latest_attempt();
        $words = $this->steps_word_data($mod, $terms);
        $total = count($words);
        $learned = count(array_filter(array_column($words, 'learned')));
        $segments = array_column($words, 'percent');
        rsort($segments);

        $freemodeurl = '';
        if ($mod->can_free_mode() && ($isteacher || $mod->has_user_finished_an_attempt())) {
            $freemodeurl = (new \moodle_url('/mod/wordcards/freemode.php', [
                'id' => $mod->get_cmid(),
                'embed' => $embed,
            ]))->out(false);
        }

        return [
            'isteacher' => $isteacher,
            // The page prints the name of the activity itself, except in the layouts without a header.
            'title' => $embed ? format_string($mod->get_mod()->name) : '',
            'total' => $total,
            'learnedsummary' => get_string('steps_wordslearned', constants::M_COMPONENT, [
                'learned' => \html_writer::tag('b', $learned),
                'total' => $total,
            ]),
            'segments' => $segments,
            'steps' => $this->steps_card_data($mod, $finished),
            'finished' => $finished ? $this->steps_finished_data($mod, $learned, $total) : false,
            'freemodeurl' => $freemodeurl,
            'words' => $words,
            'haspictures' => !empty(array_filter(array_column($words, 'image'))),
            'langchooser' => $mod->get_mod()->showlangchooser ?
                $this->language_chooser($mod->get_mod()->deflanguage, 'wc-steps') : '',
        ];
    }

    /**
     * The data for the card of each step on the steps menu.
     *
     * @param \mod_wordcards_module $mod
     * @param bool $finished whether the student has finished every step
     * @return array
     */
    protected function steps_card_data(\mod_wordcards_module $mod, bool $finished): array {
        $cards = [];
        foreach ($mod->get_steps() as $number => $step) {
            $islearn = $step->state == \mod_wordcards_module::STATE_TERMS;
            if ($islearn) {
                $name = get_string('steps_learnwords', constants::M_COMPONENT);
                $activity = get_string('steps_learnwords_desc', constants::M_COMPONENT);
                $icon = 'fa-clone';
            } else {
                $isreview = $step->wordpool == \mod_wordcards_module::WORDPOOL_REVIEW;
                $name = get_string($isreview ? 'steps_review' : 'steps_practice', constants::M_COMPONENT, $number);
                $activity = utils::get_practicetype_label(utils::get_base_practicetype($step->practicetype));
                $icon = utils::fetch_activity_tabicon($step->practicetype);
            }

            switch ($step->status) {
                case \mod_wordcards_module::STEP_LOCKED:
                    $icon = 'fa-lock';
                    $statuskey = 'steps_locked';
                    break;
                case \mod_wordcards_module::STEP_DONE:
                    $icon = 'fa-check';
                    $statuskey = $islearn ? 'steps_doneview' : ($finished ? 'steps_done' : 'steps_doneagain');
                    break;
                case \mod_wordcards_module::STEP_OPEN:
                    $statuskey = 'steps_open';
                    break;
                default:
                    $statuskey = 'steps_start';
            }

            $cards[] = [
                'name' => $name,
                'activity' => $activity,
                'icon' => $icon,
                'status' => $step->status,
                'statustext' => get_string($statuskey, constants::M_COMPONENT, $step->grade),
                'url' => $mod->can_open_step($step->state) ? (new \moodle_url('/mod/wordcards/activity.php', [
                    'id' => $mod->get_cmid(),
                    'nextstep' => $step->state,
                    'embed' => $this->get_embed_flag(),
                ]))->out(false) : '',
            ];
        }
        return $cards;
    }

    /**
     * The data for each word on the steps menu.
     *
     * @param \mod_wordcards_module $mod
     * @param array $terms the words of the activity
     * @return array
     */
    protected function steps_word_data(\mod_wordcards_module $mod, array $terms): array {
        $mywordspool = new my_words_pool($mod->get_course()->id);
        $learnpoint = max(1, (int) $mod->get_mod()->learnpoint);
        $words = [];
        foreach ($mod->insert_learned_state($terms) as $term) {
            $count = min($learnpoint, (int) ($term->successcount ?? 0));
            $learned = $count >= $learnpoint;
            if ($learned) {
                $status = get_string(empty($term->selfclaim) ? 'learned' : 'steps_known', constants::M_COMPONENT);
            } else if ($count) {
                $status = get_string('steps_wordprogress', constants::M_COMPONENT, ['count' => $count, 'total' => $learnpoint]);
            } else {
                $status = get_string('steps_notyet', constants::M_COMPONENT);
            }
            $isautovoice = $term->ttsvoice == 'Auto' || $term->ttsvoice == '';
            $words[] = [
                'id' => $term->id,
                'term' => $term->term,
                'definition' => $term->definition,
                'image' => $term->image,
                'audio' => $term->audio,
                'ttsvoice' => $isautovoice ? utils::fetch_auto_voice($mod->get_mod()->ttslanguage) : $term->ttsvoice,
                'model_sentence' => $term->model_sentence,
                'model_sentence_audio' => $term->model_sentence_audio,
                'model_sentence_translation' => $term->model_sentence_translation ?? '',
                'isinmywords' => $mywordspool->has_term($term->id),
                'learned' => $learned,
                'percent' => round($count / $learnpoint * 100),
                'status' => $status,
            ];
        }
        return $words;
    }

    /**
     * The data for the message on the steps menu when every step is finished.
     *
     * @param \mod_wordcards_module $mod
     * @param int $learned how many words the student has learned
     * @param int $total how many words there are
     * @return array
     */
    protected function steps_finished_data(\mod_wordcards_module $mod, int $learned, int $total): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $canattempt = $mod->can_attempt();
        $message = [get_string('steps_yourscore', constants::M_COMPONENT, (int) $mod->get_latest_attempt()->totalgrade)];
        if ($learned >= $total) {
            $message[] = get_string('steps_learnedall', constants::M_COMPONENT, $total);
        } else {
            $message[] = get_string('steps_learnedsome', constants::M_COMPONENT, ['learned' => $learned, 'total' => $total]);
            if ($canattempt) {
                $message[] = get_string('steps_learnrest', constants::M_COMPONENT);
            }
        }

        $data = ['message' => implode(' ', $message), 'tryagainurl' => '', 'courseurl' => ''];
        if ($canattempt) {
            $data['tryagainurl'] = (new \moodle_url('/mod/wordcards/activity.php', [
                'id' => $mod->get_cmid(),
                'reattempt' => 1,
                'embed' => $this->get_embed_flag(),
                'sesskey' => sesskey(),
            ]))->out(false);
        }
        if ($this->get_embed_flag() == 0) {
            $data['courseurl'] = course_get_url($mod->get_course(), $mod->get_cm()->sectionnum)->out(false);
        }
        return $data;
    }

    public function push_recorder()
    {
        $data = [];
        return $this->render_from_template('mod_wordcards/pushrecorder', $data);
    }

    /**
     * Initialises the game and returns its HTML code
     *
     * @param stdClass $quizgame The quizgame to be added
     * @param context $context The context
     * @return string The HTML code of the game
     */
    public function spacegame_page(\mod_wordcards_module $mod, array $definitions, int $currentmode, $currentstep = '')
    {
        global $USER;

        // config
        $config = get_config('mod_wordcards');

        // get state
        list($state) = $mod->get_state();

        $widgetid = \html_writer::random_id();
        $jsonstring = $this->make_json_string($definitions, $mod);
        $optshtml = \html_writer::tag('input', '', ['id' => $widgetid, 'type' => 'hidden', 'value' => $jsonstring]);

        if ($currentstep) {
            $nexturl = $this->steps_home_url($mod);
        } else {
            // In Freemode we will not have a next or current step, so we pass an empty next URL to JS.
            $nexturl = '';
        }

        $token = utils::fetch_token($config->apiuser, $config->apisecret);

        $opts = [];
        $opts['widgetid'] = $widgetid;
        $opts['dryRun'] = $mod->can_manage() && ($currentmode == constants::CURRENTMODE_STEPS);
        $opts['nexturl'] = $nexturl;
        $opts['step'] = $currentstep;
        $opts['token'] = $token;
        $opts['owner'] = hash('md5', $USER->username);
        $opts['cloudpoodllurl'] = utils::get_cloud_poodll_server();
        $opts['appid'] = constants::M_COMPONENT;
        $opts['modid'] = $mod->get_id();
        $opts['isfreemode'] = ($currentmode == constants::CURRENTMODE_FREE);


        $this->page->requires->strings_for_js([
            'score',
            'emptyquiz',
            'endofgame',
            'spacetostart',
            'shootthepairs',
        ], 'mod_wordcards');

        $opts['sgoptions'] = $mod->get_mod()->sgoptions;
        $this->page->requires->js_call_amd('mod_wordcards/spacegame', 'init', [$opts]);
        $spacegamehtml = $this->render_from_template('mod_wordcards/spacegame_page', []);
        return $optshtml . $spacegamehtml;
    }




    public function speechcards_page(\mod_wordcards_module $mod, array $definitions, int $currentmode, $currentstep = '')
    {
        global $CFG, $USER;

        // get state
        list($state) = $mod->get_state();

        // fitst confirm we have the cloud poodll token and can show the cards
        $apiuser = get_config(constants::M_COMPONENT, 'apiuser');
        $apisecret = get_config(constants::M_COMPONENT, 'apisecret');
        $region = get_config(constants::M_COMPONENT, 'awsregion');

        // Check the user has entered api credentials, and that Cloud Poodll accepts them.
        // Administrators get an in page setup panel, everybody else is told who to ask.
        $errormessage = cbcredentials::credentials_error();
        if (!empty($errormessage)) {
            return $this->show_cbcredentials_setup($this->page->url, $errormessage);
        }
        $token = utils::fetch_token($apiuser, $apisecret);

        // ok we now have a token and can continue to set up the cards
        $widgetid = \html_writer::random_id();

        // next url
        $nexturl = $this->steps_home_url($mod);

        // make sure each definition has a voice
        foreach ($definitions as $def) {
            if ($def->ttsvoice == 'Auto' || $def->ttsvoice == '') {
                $def->ttsvoice = utils::fetch_auto_voice($mod->get_mod()->ttslanguage);
            }
        }

        $jsonstring = $this->make_json_string($definitions, $mod);
        $optshtml = \html_writer::tag('input', '', ['id' => $widgetid, 'type' => 'hidden', 'value' => $jsonstring]);

        $opts = [];
        $opts['widgetid'] = $widgetid;
        $opts['dryRun'] = $mod->can_manage() && ($currentmode == constants::CURRENTMODE_STEPS);
        $opts['nexturl'] = $nexturl;
        $opts['step'] = $currentstep;
        $opts['language'] = $mod->get_mod()->ttslanguage;
        $opts['region'] = $region;
        $opts['token'] = $token;
        $opts['parent'] = $CFG->wwwroot;
        $opts['owner'] = hash('md5', $USER->username);
        $opts['cloudpoodllurl'] = utils::get_cloud_poodll_server();
        $opts['appid'] = constants::M_COMPONENT;
        $opts['modid'] = $mod->get_id();
        $opts['expiretime'] = 300;// max expire time is 300 seconds
        $opts['useanimatecss'] = get_config(constants::M_COMPONENT, 'animations') == constants::M_ANIM_FANCY;
        $opts['cardface'] = $mod->get_mod()->scoptions == constants::M_WC_TERM_AS_READABLE ? 'term' : 'model_sentence';

        if ($mod->get_mod()->transcriber == constants::TRANSCRIBER_POODLL) {
            // this will force browser recognition to use Poodll (not chrome or other browser speech)
            $opts['stt_guided'] = true;
        } else {
            $opts['stt_guided'] = false;
        }

        $this->page->requires->js_call_amd("mod_wordcards/speechcards", 'init', [$opts]);

        // are we going to force streaning transcription from AWS only if its android
        $hints = new \stdClass();
        // $ua = strtolower($_SERVER['HTTP_USER_AGENT']);
        // if(stripos($ua,'android') !== false) {
        // $hints->streamingtranscriber = 'aws';
        // }
        $stringhints = base64_encode(json_encode($hints));

        $data = [];
        $data['cloudpoodlltoken'] = $token;
        $data['language'] = $mod->get_mod()->ttslanguage;
        $data['wwwroot'] = $CFG->wwwroot;
        $data['region'] = $region;
        $data['hints'] = $stringhints;
        $data['owner'] = hash('md5', $USER->username);
        $opts['cloudpoodllurl'] = utils::get_cloud_poodll_server();

        // TT Recorder ---------------
        $data['waveheight'] = 75;
        $data['maxtime'] = 15000;
        $data['data-id'] = 'wordcards-speechcards_pushrecorder';
        // passagehash if not empty will be region|hash eg tokyo|2353531453415134545
        // but we only send the hash up so we strip the region
        $data['passagehash'] = "";
        if (!empty($mod->get_mod()->passagehash)) {
            $hashbits = explode('|', $mod->get_mod()->passagehash);
            if (count($hashbits) == 2) {
                $data['passagehash'] = $hashbits[1];
            }
        }
        switch ($region) {

            case 'useast1':
                $data['asrurl'] = 'https://useast.ls.poodll.com/transcribe';
                break;

            case 'ningxia':
                $data['asrurl'] = 'https://ningxia.ls.poodll.cn/transcribe';
                break;

            default:
                $data['asrurl'] = 'https://' . $region . '.ls.poodll.com/transcribe';

        }

        $speechcards = $this->render_from_template('mod_wordcards/speechcards_page', $data);
        return $optshtml . $speechcards;

    }

    public function navigation(\mod_wordcards_module $mod, $currentstate)
    {
        if (!$mod->can_manage() && !$mod->can_viewreports()) {
            // Students go from step to step on the steps menu.
            return $this->render_from_template(constants::M_COMPONENT . '/steps_back', ['url' => $this->steps_home_url($mod)]);
        }

        $embed = $this->get_embed_flag();
        $tabtree = \mod_wordcards_helper::get_tabs($mod, $currentstate, $embed);
        if ($embed !== 2) {
            // Teachers see the tabs, as normal tabs.
            return $this->render($tabtree);
        }

        $seencurrent = false;
        $step = 1;
        $tabs = array_map(function ($tab) use ($seencurrent, $currentstate, &$step, $tabtree) {
            $current = $tab->id == $currentstate;
            $seencurrent = $current || $seencurrent;
            $icon = $tab->title;
            $tab->title = '';

            return [
                'id' => $tab->id,
                'url' => $tab->link,
                'text' => $tab->text,
                'title' => '',
                'icon' => $icon,
                'current' => $tab->selected,
                'inactive' => $tab->inactive,
                'last' => $step == count($tabtree->subtree),
                'step' => $step++,
            ];
        }, $tabtree->subtree);

        $data = [
            'tabs' => $tabs,
            'cmid' => $mod->get_cmid(),
        ];
        return $this->render_from_template('mod_wordcards/student_navigation', $data);
    }

    public function language_chooser($activitydefinitionslanguage, $cssprefix = 'wordcards')
    {
        global $CFG;

        // get selected definitions language
        $selected = $activitydefinitionslanguage;
        $userprefdeflanguage = utils::get_user_deflang();
        if (!empty($userprefdeflanguage)) {
            $selected = $userprefdeflanguage;
        }

        // Get list of langs..
        // We pass in the selected lang but since we build the dropdown list differently here,.
        // We actually set selected in html_writer below.
        $alldeflangs = utils::get_rcdic_langs($selected, false);
        $options = [];
        foreach ($alldeflangs as $deflang) {
            $options[$deflang['code']] = $deflang['name'];
        }
        // prepare data for js and html in mustache template
        $data = [];
        $data['dropdownlist'] = \html_writer::select($options, 'mydefs_lang', $selected);
        $data['cssprefix'] = $cssprefix;
        return $this->render_from_template('mod_wordcards/deflang_chooser', $data);
    }

    public function embed_progressdashboard($courseid)
    {
        global $DB, $USER;

        $dd = [];
        // Get the embedded language chooser
        $currentlang = utils::get_user_deflang();
        $dd['langchooser'] = $this->language_chooser($currentlang, 'wordcardsdashboard');
        // Get the word totals and other data
        $dd  = $dd + utils::prepare_usercourseprogress_data($courseid);
        return $this->render_from_template('mod_wordcards/user_courseprogress_dashboard', $dd);

    }

    /**
     * Return HTML to embed a minilesson native language chooser
     */
    public function embed_nativelangchooser($cmid, $token)
    {
        global $DB;
        $currentlang = utils::get_user_deflang();
        return $this->language_chooser($currentlang, 'wordcardsembed');
    }

    public function embed_usercourseprogress($courseid)
    {
        $data = utils::prepare_usercourseprogress_data($courseid);
        return $this->render_from_template('mod_wordcards/user_course_progress', $data);
    }

    /**
     * Return HTML to display message about problem
     */
    public function show_problembox($msg)
    {
        $output = '';
        $output .= $this->output->box_start(constants::M_COMPONENT . '_problembox');
        $output .= $this->notification($msg, 'warning');
        $output .= $this->output->box_end();
        return $output;
    }

    /**
     * Return HTML to let an administrator sort out the Poodll API credentials without leaving the page.
     *
     * @param \moodle_url|string $returnurl where to send the administrator after saving
     * @param string $errormessage what is currently wrong with the credentials, if anything
     * @return string HTML
     */
    public function show_cbcredentials_setup($returnurl, $errormessage = '')
    {
        if (cbcredentials::can_manage()) {
            return $this->render_from_template(
                constants::M_COMPONENT . '/cbcredentialspanel',
                cbcredentials::export_panel_data($returnurl, $errormessage)
            );
        }
        // Users who cannot fix it get no technical detail, just who to ask.
        return $this->show_problembox(get_string('cbaskadmin', constants::M_COMPONENT));
    }

    /*
     * Show open and close dates to the activity
     */
    public function show_open_close_dates($moduleinstance)
    {
        $tdata = [];
        if ($moduleinstance->viewstart > 0) {
            $tdata['opendate'] = $moduleinstance->viewstart;
        }
        if ($moduleinstance->viewend > 0) {
            $tdata['closedate'] = $moduleinstance->viewend;
        }
        $ret = $this->output->render_from_template(constants::M_COMPONENT . '/openclosedates', $tdata);
        return $ret;
    }


    /**
     * Push Menu
     */
    public function push_buttons_menu($cm)
    {
        $templateitems = [];
        $pushthings = [
            'maxattempts',
            'transcriber',
            'learnpoint',
            'showimageflip',
            'frontfaceflip',
            'showlangchooser',
            'videoexamples',
            'journeymode',
            'stepsmodeoptions',
            'freemodeoptions',
            'lcoptions',
            'msoptions',
            'sgoptions',
            'scatteroptions',
            'imageonfront',
            'learnmodecards',
        ];

        foreach ($pushthings as $pushthing) {
            switch ($pushthing) {
                case 'transcriber':
                    $action = constants::M_PUSH_TRANSCRIBER;
                    break;
                case 'showimageflip':
                    $action = constants::M_PUSH_SHOWIMAGEFLIP;
                    break;
                case 'showlangchooser':
                    $action = constants::M_PUSH_SHOWLANGCHOOSER;
                    break;
                case 'showvideoexamples':
                    $action = constants::M_PUSH_VIDEOEXAMPLES;
                    break;
                case 'sgoptions':
                    $action = constants::M_PUSH_SGOPTIONS;
                    break;
                case 'stepsmodeoptions':
                    $action = constants::M_PUSH_STEPSMODEOPTIONS;
                    break;
                case 'maxattempts':
                    $action = constants::M_PUSH_MAXATTEMPTS;
                    break;
                case 'freemodeoptions':
                    $action = constants::M_PUSH_FREEMODEOPTIONS;
                    break;
                case 'frontfaceflip':
                    $action = constants::M_PUSH_FRONTFACEFLIP;
                    break;
                case 'journeymode':
                    $action = constants::M_PUSH_JOURNEYMODE;
                    break;
                case 'lcoptions':
                    $action = constants::M_PUSH_LCOPTIONS;
                    break;
                case 'learnpoint':
                    $action = constants::M_PUSH_LEARNPOINT;
                    break;
                case 'msoptions':
                    $action = constants::M_PUSH_MSOPTIONS;
                    break;
                case 'imageonfront':
                    $action = constants::M_PUSH_IMAGEONFRONT;
                    break;
                case 'scatteroptions':
                    $action = constants::M_PUSH_SCATTEROPTIONS;
                    break;
                case 'learnmodecards':
                    $action = constants::M_PUSH_LEARNMODECARDS;
                    break;

            }
            $templateitems[] = [
                'title' => get_string($pushthing, constants::M_COMPONENT),
                'description' => get_string($pushthing . '_details', constants::M_COMPONENT),
                'content' => $this->output->single_button(new \moodle_url(
                    constants::M_URL . '/push.php',
                    ['id' => $cm->id, 'action' => $action]
                ), get_string($pushthing, constants::M_COMPONENT))
            ];
        }

        // Generate and return menu
        $ret = $this->output->render_from_template(constants::M_COMPONENT . '/manybuttonsmenu', ['items' => $templateitems]);

        return $ret;

    }

    /**
     * Word Wizard
     */
    public function word_wizard($mod, $cm)
    {
        global $USER;
        $langterm = utils::fetch_rcdic_lang($mod->get_mod()->ttslanguage);
        $includeother = false;
        // Restrict the list to languages a lookup can actually return for this source language,
        // so the wizard cannot be pointed at a pairing that comes back empty.
        $langdefs = utils::get_rcdic_langs($mod->get_mod()->deflanguage, $includeother, $langterm);

        $data = [
            'modid' => $mod->get_mod()->id,
            'cmid' => $cm->id,
            'langterm' => $langterm,
            'langdefs' => $langdefs,
            'managewordsurl' => (new \moodle_url('/mod/wordcards/managewords.php', ['id' => $cm->id]))->out(false),
            'bgstatus' => $this->background_status($mod),
            // The policy is left out here because the page can ask for it.
            'aiavailable' => \mod_wordcards\local\ai\translator::is_available($mod->get_context(), null, false),
            'aipolicyaccepted' => \mod_wordcards\local\ai\translator::policy_accepted($USER->id),
        ];
        return $this->render_from_template('mod_wordcards/word_wizard', $data);
    }

    /**
     * A message saying what is still being done in the background, kept up to date as it is done.
     *
     * Renders an empty holder when there is nothing, so the message can appear later.
     *
     * @param \mod_wordcards_module $mod
     * @param \moodle_url|null $reloadurl if set, say when the work is done and link here to see it
     * @return string
     */
    public function background_status($mod, $reloadurl = null)
    {
        $pending = \mod_wordcards\local\wordwizard\background::pending($mod->get_id());
        $data = self::background_status_context($pending);
        $data['cmid'] = $mod->get_cmid();
        $data['reloadurl'] = $reloadurl ? $reloadurl->out(false) : '';
        $this->page->requires->js_call_amd('mod_wordcards/bgstatus', 'init', []);
        return $this->render_from_template('mod_wordcards/ww_bgstatus', $data);
    }

    /**
     * The ww_bgstatus template's context, from background::pending(). amd/src/bgstatus.js does the same.
     *
     * @param array $pending
     * @return array
     */
    public static function background_status_context(array $pending)
    {
        return $pending + [
            'active' => $pending['words'] > 0 || $pending['images'] > 0,
            'haswords' => $pending['words'] > 0,
            'hasimages' => $pending['images'] > 0,
            'hasretrying' => $pending['retrying'] > 0,
        ];
    }

    /**
     * Depending on wordpool etc, get page title.
     * @param int $practicetype
     * @param int $wordpool
     * @return string
     * @throws \coding_exception
     */
    public function page_heading(int $practicetype, int $wordpool): string
    {
        // First practice type.
        if ($practicetype !== \mod_wordcards_module::PRACTICETYPE_NONE) {
            $practicetypeoptions = utils::get_practicetype_options();
            $pagetitle = isset($practicetypeoptions[$practicetype]) ? $practicetypeoptions[$practicetype] : '';
        } else {
            $pagetitle = get_string('introduction', constants::M_COMPONENT);
        }
        // Then wordpool.
        $wordpoolstring = $this->get_wordpool_string($wordpool);
        if ($wordpoolstring) {
            $pagetitle = $pagetitle . ' (' . $wordpoolstring . ')';
        }
        return $pagetitle;
    }

    public function get_wordpool_string(int $wordpoolid)
    {
        $wordpoolstringkeys = [
            \mod_wordcards_module::WORDPOOL_LEARN => 'learnactivity',
            \mod_wordcards_module::WORDPOOL_REVIEW => 'seenwords',
            \mod_wordcards_module::WORDPOOL_MY_WORDS => 'mywords',
        ];
        return isset($wordpoolstringkeys[$wordpoolid]) ? get_string($wordpoolstringkeys[$wordpoolid], 'mod_wordcards') : '';
    }
}
