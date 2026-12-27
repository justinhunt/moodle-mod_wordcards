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
 * Helper.
 *
 * @package    mod_wordcards
 * @author     Frédéric Massart - FMCorz.net
 * @copyright  2016 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_wordcards\utils;
use mod_wordcards\constants;

/**
 * Helper class.
 *
 * @package mod_wordcards
 * @author  Frédéric Massart - FMCorz.net
 */
class mod_wordcards_helper {

    public static function get_tabs(mod_wordcards_module $mod, $current, $embed = 0) {
        global $CFG;

        $config = get_config(constants::M_COMPONENT);
        $cmid = $mod->get_cmid();
        $canmanage = $mod->can_manage();
        $canpush = $mod->can_push();
        $canviewreports = $mod->can_viewreports();
        $inactives = array_diff(mod_wordcards_module::get_all_states(), $mod->get_allowed_states());

        $tablabel = utils::fetch_activity_tablabel($mod->get_practicetype(mod_wordcards_module::STATE_STEP1));
        $tabicon = utils::fetch_activity_tabicon($mod->get_practicetype(mod_wordcards_module::STATE_STEP1));

        //show different tabs for free and steps mode (free = admin only) (steps = practice steps + admin)
        $isfreemode = $mod->get_mod()->journeymode == constants::MODE_FREE;
        if ($isfreemode) {
            $tabs = [
                new tabobject(mod_wordcards_module::STATE_TERMS,
                    new moodle_url('/mod/wordcards/freemode.php', ['id' => $cmid]),
                    get_string('freemode', 'mod_wordcards'), 'fa-dot-circle-o', true),

            ];
        } else {
            $tabs = [
                new tabobject(mod_wordcards_module::STATE_TERMS,
                    new moodle_url('/mod/wordcards/view.php', ['id' => $cmid]),
                    get_string('tabdefinitions', 'mod_wordcards'), 'fa-dot-circle-o', true),
            ];
            if ($mod->is_step_used(mod_wordcards_module::STATE_STEP1)) {
                $tabs[] = new tabobject(
                    mod_wordcards_module::STATE_STEP1,
                    new moodle_url('/mod/wordcards/activity.php', ['id' => $cmid, 'nextstep' => mod_wordcards_module::STATE_STEP1]),
                    $tablabel,
                    $tabicon,
                    true
                );
            }
        }

        //in free mode dont show practice steps
        if(!$isfreemode) {
            if ($mod->is_step_used(mod_wordcards_module::STATE_STEP2)) {
                $practicetype = $mod->get_practicetype(mod_wordcards_module::STATE_STEP2);
                $tablabel = utils::fetch_activity_tablabel($practicetype);
                $tabicon = utils::fetch_activity_tabicon($practicetype);
                $tabs[] = new tabobject(mod_wordcards_module::STATE_STEP2,
                    new moodle_url('/mod/wordcards/activity.php',
                        ['id' => $cmid, 'nextstep' => mod_wordcards_module::STATE_STEP2]),
                    $tablabel, $tabicon, true);
            }

            if ($mod->is_step_used(mod_wordcards_module::STATE_STEP3)) {
                $practicetype = $mod->get_practicetype(mod_wordcards_module::STATE_STEP3);
                $tablabel = utils::fetch_activity_tablabel($practicetype);
                $tabicon = utils::fetch_activity_tabicon($practicetype);
                $tabs[] = new tabobject(mod_wordcards_module::STATE_STEP3,
                    new moodle_url('/mod/wordcards/activity.php',
                        ['id' => $cmid, 'nextstep' => mod_wordcards_module::STATE_STEP3]),
                    $tablabel, $tabicon, true);

            }


            if ($mod->is_step_used(mod_wordcards_module::STATE_STEP4)) {
                $practicetype = $mod->get_practicetype(mod_wordcards_module::STATE_STEP4);
                $tablabel = utils::fetch_activity_tablabel($practicetype);
                $tabicon = utils::fetch_activity_tabicon($practicetype);
                $tabs[] = new tabobject(mod_wordcards_module::STATE_STEP4,
                    new moodle_url('/mod/wordcards/activity.php',
                        ['id' => $cmid, 'nextstep' => mod_wordcards_module::STATE_STEP4]),
                    $tablabel, $tabicon, true);
            }

            if ($mod->is_step_used(mod_wordcards_module::STATE_STEP5)) {
                $practicetype = $mod->get_practicetype(mod_wordcards_module::STATE_STEP5);
                $tablabel = utils::fetch_activity_tablabel($practicetype);
                $tabicon = utils::fetch_activity_tabicon($practicetype);
                $tabs[] = new tabobject(mod_wordcards_module::STATE_STEP5,
                    new moodle_url('/mod/wordcards/activity.php',
                        ['id' => $cmid, 'nextstep' => mod_wordcards_module::STATE_STEP5]),
                    $tablabel, $tabicon, true);

            }
        }

        if ($canmanage && $config->enablesetuptab) {
            $tabs[] = new tabobject('setup',
                    new moodle_url('/mod/wordcards/setup.php', ['id' => $cmid]),
                    get_string('tabsetup', constants::M_COMPONENT), '', true);
        }

        if ($canviewreports && $embed !== 2) {
            $tabs[] = new tabobject('reports',
                    new moodle_url('/mod/wordcards/reports.php', ['id' => $cmid]),
                    get_string('tabreports', constants::M_COMPONENT), '', true);
        }
        if ($canmanage && $embed !== 2) {
            $tabs[] = new tabobject('managewords',
                new moodle_url('/mod/wordcards/managewords.php', ['id' => $cmid]),
                get_string('tabmanagewords', constants::M_COMPONENT), '', true);

            $tabs[] = new tabobject('import',
                new moodle_url('/mod/wordcards/import.php', ['id' => $cmid]),
                get_string('tabimport', constants::M_COMPONENT), '', true);

            //if we have a language that is in the dictionary, we show the word wizard
            if($mod->get_mod()->deflanguage !== constants::M_DEFLANG_OTHER) {
                $tabs[] = new tabobject('wordwizard',
                    new moodle_url('/mod/wordcards/wordwizard.php', ['id' => $cmid]),
                    get_string('wordwizard', constants::M_COMPONENT), '', true);
            }
        }

        if ($canpush && $embed !== 2) {
            $tabs[] = new tabobject('push',
                new moodle_url('/mod/wordcards/push.php', ['id' => $cmid]),
                get_string('push', constants::M_COMPONENT), '', true);
        }
        return new tabtree($tabs, $current, $inactives);
    }

}
