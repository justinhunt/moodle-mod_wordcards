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
 * Displays the global scatter.
 *
 * @package    mod_wordcards
 * @author     Frédéric Massart - FMCorz.net
 * @copyright  2019 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_wordcards\constants;

$cmid = required_param('id', PARAM_INT);
// the step that the user is requesting
$nextstep = optional_param('nextstep', '', PARAM_ALPHANUMEXT);
// The student has been through the words.
$learned = optional_param('learned', 0, PARAM_BOOL);

// request a reattempt
$reattempt = optional_param('reattempt', 0, PARAM_INT);
// cancel an attempt
$cancelattempt = optional_param('cancelattempt', 0, PARAM_INT);
// embed mode
$embed = optional_param('embed', 0, PARAM_INT);

$mod = mod_wordcards_module::get_by_cmid($cmid);
$course = $mod->get_course();
$cm = $mod->get_cm();

$PAGE->set_url('/mod/wordcards/activity.php', ['id' => $cmid, 'nextstep' => $nextstep, 'embed' => $embed]);
require_login($course, true, $cm);
$mod->require_view();

$homeurl = new moodle_url('/mod/wordcards/view.php', ['id' => $cm->id, 'embed' => $embed]);

// Links that change something need the session key. Without it, as from a bookmark, they only lead to the menu.
$sesskey = optional_param('sesskey', '', PARAM_RAW);
$hassesskey = $sesskey !== '' && confirm_sesskey($sesskey);

if ($reattempt) {
    if ($hassesskey && $mod->can_attempt() && $mod->create_reattempt()) {
        // Learning the words stays done, even if the teacher has added some since.
        $mod->mark_terms_as_seen();
    }
    redirect($homeurl);
}

if ($learned) {
    if ($hassesskey) {
        $mod->complete_learn();
    }
    redirect($homeurl);
}

[$currentstate] = $mod->get_state();
if ($currentstate != mod_wordcards_module::STATE_TERMS && $mod->can_attempt()) {
    // The teacher may have added words since the student learned them.
    $mod->mark_terms_as_seen();
}

if ($cancelattempt) {
    if ($currentstate !== mod_wordcards_module::STATE_END) {
        $mod->remove_attempt();
        // The menu takes the words as learned when they are all seen, so with no attempt left they become unseen.
        if ($mod->get_latest_attempt() === false) {
            $mod->mark_terms_as_unseen();
        }
    }
    redirect($homeurl);
}

// The menu shows what the student can do now.
if (!$mod->can_open_step($nextstep)) {
    redirect($homeurl);
}
$currentstep = $nextstep;
$islearnstep = $currentstep == mod_wordcards_module::STATE_TERMS;

// Get our practicetype and wordpool.
$practicetype = $islearnstep ? mod_wordcards_module::PRACTICETYPE_NONE : $mod->get_practicetype($currentstep);
$wordpool = $mod->get_wordpool($currentstep);

// If its  review type and we have no review words, we just use a learn pool.
// We used to skip such tabs, but grading would get messed up.
if($wordpool == mod_wordcards_module::WORDPOOL_REVIEW) {
    $reviewpoolempty = !$mod->are_there_words_to_review();// $mod->get_review_terms(mod_wordcards_module::STATE_STEP2) ? false : true;
    if($reviewpoolempty){
        $wordpool = mod_wordcards_module::WORDPOOL_LEARN;
    };
}

// depending on wordpool set page title
//$pagetitle = format_string($mod->get_mod()->name, true, $course->id);
if ($islearnstep) {
    $pagetitle = get_string('steps_learnwords', 'mod_wordcards');
} else if ($wordpool == mod_wordcards_module::WORDPOOL_REVIEW) {
    $pagetitle = get_string('reviewactivity', 'mod_wordcards');
} else {
    $pagetitle = get_string('learnactivity', 'mod_wordcards');
}


// iif it looks like we have had some vocab updates, request an update of the lang speech model
if($mod->get_mod()->hashisold) {
    $mod->set_region_passagehash();
}


$PAGE->navbar->add($pagetitle, $PAGE->url);
$PAGE->set_heading(format_string($course->fullname, true, $course->id));
$PAGE->set_title($pagetitle);

$config = get_config(constants::M_COMPONENT);
// get our page layout
if ($mod->get_mod()->foriframe == 1  || $embed == 1) {
    $PAGE->set_pagelayout('embedded');
}else if ($config->enablesetuptab || $embed == 2) {
    $PAGE->set_pagelayout('popup');
    $PAGE->add_body_class('poodll-wordcards-embed');
} else {
    $PAGE->set_pagelayout('incourse');
}

switch ($practicetype) {

    case mod_wordcards_module::PRACTICETYPE_SPEECHCARDS:
    case mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV:
        // this library is licensed with the hippocratic license (https://github.com/EthicalSource/hippocratic-license/)
        // which is high minded but not GPL3 compat. so cant be distributed with plugin. Hence we load it from CDN
        if($config->animations == constants::M_ANIM_FANCY) {
            $PAGE->requires->css(new moodle_url('https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css'));
        }
        break;
    default:
}

// this library is licensed with the hippocratic license (https://github.com/EthicalSource/hippocratic-license/)
// which is high minded but not GPL3 compat. so cant be distributed with plugin. Hence we load it from CDN
if($config->animations == constants::M_ANIM_FANCY) {
    $PAGE->requires->css(new moodle_url('https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css'));
}

$renderer = $PAGE->get_renderer('mod_wordcards');

// Without working Poodll API credentials this activity cannot run. Administrators get an in page
// setup panel, everybody else gets an explanation.
$credentialserror = $embed == 0 ? \mod_wordcards\cbcredentials::credentials_error() : '';
if (!empty($credentialserror)) {
    echo $renderer->header();
    echo $renderer->show_cbcredentials_setup($PAGE->url, $credentialserror);
    echo $renderer->footer();
    die;
}

if ($islearnstep) {
    $PAGE->requires->css(new moodle_url('/mod/wordcards/freemode.css'));
    $PAGE->requires->js_call_amd(constants::M_COMPONENT . '/mywords', 'init', []);
}

echo $renderer->header();
//Do we still need this?
$heading = $renderer->heading($pagetitle, 3, 'main');
$displaytext = \html_writer::div($heading, constants::M_CLASS . '_center');
echo $displaytext;

// show module intro if this is an old moodle version
if( $CFG->version < 2022041900) {
    if (!empty($mod->get_mod()->intro)) {
        echo $renderer->box(format_module_intro('wordcards', $mod->get_mod(), $cm->id), 'generalbox', 'intro');
    }
}

echo $renderer->navigation($mod, $currentstep);

if ($islearnstep) {
    $terms = $mod->get_terms();
    if (empty($terms)) {
        echo $renderer->no_definitions_yet($mod);
    } else {
        $learndata = $renderer->definitions_page_data($mod, $terms, $embed);
        $learndata['embed'] = $embed;
        $learndata['isstepsmode'] = 1;
        $learndata['nextaction'] = 'learned';
        $learndata['nexturl'] = (new moodle_url('/mod/wordcards/activity.php', [
            'id' => $cm->id,
            'learned' => 1,
            'embed' => $embed,
            'sesskey' => sesskey(),
        ]))->out(false);
        if ($mod->get_mod()->showlangchooser) {
            $learndata['langchooser'] = $renderer->language_chooser($mod->get_mod()->deflanguage);
        }
        echo $renderer->render_from_template('mod_wordcards/definitions_page', $learndata);
    }
    echo $renderer->footer();
    die;
}

// get wordpool
switch ($practicetype){

    case mod_wordcards_module::PRACTICETYPE_MATCHSELECT:
    case mod_wordcards_module::PRACTICETYPE_MATCHTYPE:
    case mod_wordcards_module::PRACTICETYPE_DICTATION:
    case mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE:
    case mod_wordcards_module::PRACTICETYPE_SPACEGAME:
    case mod_wordcards_module::PRACTICETYPE_SPEECHCARDS:
    case mod_wordcards_module::PRACTICETYPE_SCATTER:
        $removealreadylearned = true;
        $definitions = $mod->get_learn_terms($mod->fetch_step_termcount($currentstep), $removealreadylearned);
        break;

    case mod_wordcards_module::PRACTICETYPE_WORDPREVIEW:
        $definitions = $mod->get_learn_terms(0);
        break;

    case mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV:
        $countonly = false;
        $definitions = $mod->get_allreview_terms($countonly);
        break;

    case mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV:
    case mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV:
    case mod_wordcards_module::PRACTICETYPE_DICTATION_REV:
    case mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE_REV:
    case mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV:
    case mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV:
    case mod_wordcards_module::PRACTICETYPE_SCATTER_REV:
    default:
        $definitions = $mod->get_review_terms($mod->fetch_step_termcount($currentstep));
        break;

}
switch ($practicetype){

    case mod_wordcards_module::PRACTICETYPE_MATCHSELECT:
    case mod_wordcards_module::PRACTICETYPE_MATCHTYPE:
    case mod_wordcards_module::PRACTICETYPE_DICTATION:
    case mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE:
    case mod_wordcards_module::PRACTICETYPE_WORDPREVIEW:
    case mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV:
    case mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV:
    case mod_wordcards_module::PRACTICETYPE_DICTATION_REV:
    case mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE_REV:
    case mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV:
    case mod_wordcards_module::PRACTICETYPE_SCATTER:
    case mod_wordcards_module::PRACTICETYPE_SCATTER_REV:
    default:
        echo $renderer->a4e_page($mod, $practicetype, $definitions, constants::CURRENTMODE_STEPS, $currentstep);
        break;
    case mod_wordcards_module::PRACTICETYPE_SPACEGAME:
    case mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV:
        echo $renderer->spacegame_page($mod, $definitions, constants::CURRENTMODE_STEPS, $currentstep);
        break;

    case mod_wordcards_module::PRACTICETYPE_SPEECHCARDS:
    case mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV:
        echo $renderer->speechcards_page($mod, $definitions, constants::CURRENTMODE_STEPS, $currentstep);
        break;
}
echo $renderer->cancel_attempt_button($mod);

// Add the ids of all terms in my words pool to the page markup so that JS can see them.
$mywordspool = new \mod_wordcards\my_words_pool($course->id);
echo html_writer::div(
    '', '',
    ['id' => "my-words-ids", 'data-my-words-term-ids' => json_encode(array_keys($mywordspool->get_words()))]
);

echo $renderer->footer();
