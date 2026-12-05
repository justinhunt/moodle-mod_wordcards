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
 * Poodll Wordcards
 *
 * @package    mod_wordcards
 * @copyright  2015 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_wordcards;

defined('MOODLE_INTERNAL') || die();

use mod_wordcards\constants;


/**
 * Functions used generally across this mod
 *
 * @package    mod_wordcards
 * @copyright  2015 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class utils
{

    // Get the Cloud Poodll Server URL
    public static function get_cloud_poodll_server()
    {
        $conf = get_config(constants::M_COMPONENT);
        if (isset($conf->cloudpoodllserver) && !empty($conf->cloudpoodllserver)) {
            return 'https://' . $conf->cloudpoodllserver;
        } else {
            return 'https://' . constants::M_DEFAULT_CLOUDPOODLL;
        }
    }

    // are we willing and able to transcribe submissions?
    public static function can_transcribe($instance)
    {
        // we default to true
        // but it only takes one no ....
        $ret = true;

        // The regions that can transcribe
        switch ($instance->region) {
            default:
                $ret = true;
        }

        // If user disables ai, we do not transcribe.
        if (!$instance->enableai) {
            $ret = false;
        }
        return $ret;
    }

    // convert a phrase or word to a series of phonetic characters that we can use to compare text/spoken
    public static function convert_to_phonetic($phrase, $language)
    {

        switch ($language) {
            case 'en':
                $phonetic = metaphone($phrase);
                break;
            case 'ja':
                // gettting phonetics for JP requires php-mecab library doc'd here
                // https://github.com/nihongodera/php-mecab-documentation
                if (extension_loaded('mecab')) {
                    $mecab = new \MeCab\Tagger();
                    $nodes = $mecab->parseToNode($phrase);
                    $katakanaarray = [];
                    foreach ($nodes as $n) {
                        $f = $n->getFeature();
                        $reading = explode(',', $f)[8];
                        if ($reading != '*') {
                            $katakanaarray[] = $reading;
                        }
                    }
                    $phonetic = implode('', $katakanaarray);
                    break;
                }
            default:
                $phonetic = $phrase;
        }
        return $phonetic;
    }

    public static function update_stepgrade($modid, $correct)
    {
        global $DB, $USER;
        $mod = \mod_wordcards_module::get_by_modid($modid);
        $records = $DB->get_records(constants::M_ATTEMPTSTABLE, ['modid' => $modid, 'userid' => $USER->id], 'timecreated DESC');

        if (!$records) {
            return false;
        }
        $record = array_shift($records);
        if (!$record) {
            return false;
        }

        $field = false;
        $termcount = 0;
        switch ($record->state) {
            case \mod_wordcards_module::STATE_STEP1:
                $termcount = $mod->get_mod()->step1termcount;
                $field = 'grade1';
                break;
            case \mod_wordcards_module::STATE_STEP2:
                $termcount = $mod->get_mod()->step2termcount;
                $field = 'grade2';
                break;
            case \mod_wordcards_module::STATE_STEP3:
                $termcount = $mod->get_mod()->step3termcount;
                $field = 'grade3';
                break;
            case \mod_wordcards_module::STATE_STEP4:
                $termcount = $mod->get_mod()->step4termcount;
                $field = 'grade4';
                break;
            case \mod_wordcards_module::STATE_STEP5:
                $termcount = $mod->get_mod()->step5termcount;
                $field = 'grade5';
                break;
            case \mod_wordcards_module::STATE_END:
            case \mod_wordcards_module::STATE_TERMS:
            default:
                // do nothing
                break;
        }
        if ($field && $termcount && $termcount > 0) {
            $grade = round(($correct / $termcount) * 100, 0);
            // It could be over 100 in the case of wordspreview -  a real bogey TBH.
            if ($grade > 100) {
                $grade = 100;
            }
            $DB->set_field(constants::M_ATTEMPTSTABLE, $field, $grade, ['id' => $record->id]);
        } else {
            // In the unusual case that the termcount = 0
            if ($termcount == 0) {
                $DB->set_field(constants::M_ATTEMPTSTABLE, $field, 0, ['id' => $record->id]);
            }
        }

        return true;
    }

    // recalculate all final grades
    public static function recalculate_final_grades($moduleinstance)
    {
        global $DB;

        $records = $DB->get_records(constants::M_ATTEMPTSTABLE, ['modid' => $moduleinstance->id]);
        foreach ($records as $record) {
            self::update_finalgrade($moduleinstance->id, $record->userid);
        }
    }

    // calc and update final grade of a single user
    public static function update_finalgrade($modid, $userid = 0)
    {
        global $DB, $USER;

        // if we arrive off the finished page, we are just grading, not regrading..
        if ($userid == 0) {
            $userid = $USER->id;
            $regrading = false;
        } else {
            $regrading = true;
        }

        $mod = \mod_wordcards_module::get_by_modid($modid);
        $moduleinstance = $mod->get_mod();
        $updateusergradebook = false; // post new grades to gradebook, set to true if find something gradeable

        $states = [
            \mod_wordcards_module::STATE_STEP1,
            \mod_wordcards_module::STATE_STEP2,
            \mod_wordcards_module::STATE_STEP3,
            \mod_wordcards_module::STATE_STEP4,
            \mod_wordcards_module::STATE_STEP5,
        ];

        $records = $DB->get_records(
            constants::M_ATTEMPTSTABLE,
            ['modid' => $modid, 'userid' => $userid, 'state' => \mod_wordcards_module::STATE_END]
        );

        if (!$records) {
            return false;
        }
        foreach ($records as $record) {

            // dont redo grading unless that is what we are doing (ie from recalculate final grades)
            if ($record->totalgrade > 0 && $regrading == false) {
                continue;
            }

            $totalgrade = 0;
            $totalsteps = 0;
            foreach ($states as $state) {
                // if we have a practice type for the step and it has terms, then tally the grade
                // If this is wordpreview then we do not want to count it in the grade.
                if ($moduleinstance->{$state} != \mod_wordcards_module::PRACTICETYPE_NONE &&
                $moduleinstance->{$state} != \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW &&
                $moduleinstance->{$state} != \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV) {
                    switch ($state) {
                        case \mod_wordcards_module::STATE_STEP1:
                            $termcount = $moduleinstance->step1termcount;
                            $grade = $record->grade1;
                            break;
                        case \mod_wordcards_module::STATE_STEP2:
                            $termcount = $moduleinstance->step2termcount;
                            $grade = $record->grade2;
                            break;
                        case \mod_wordcards_module::STATE_STEP3:
                            $termcount = $moduleinstance->step3termcount;
                            $grade = $record->grade3;
                            break;
                        case \mod_wordcards_module::STATE_STEP4:
                            $termcount = $moduleinstance->step4termcount;
                            $grade = $record->grade4;
                            break;
                        case \mod_wordcards_module::STATE_STEP5:
                            $termcount = $moduleinstance->step5termcount;
                            $grade = $record->grade5;
                            break;
                        case \mod_wordcards_module::STATE_END:
                        case \mod_wordcards_module::STATE_TERMS:
                        default:
                            $grade = 0;
                            $termcount = 0;
                            break;
                    }
                    if ($termcount > 0) {
                        $totalsteps++;
                        $totalgrade += $grade;
                    }
                }
            }
            if ($totalsteps > 0) {
                $grade = round(($totalgrade / $totalsteps), 0);
                $DB->set_field(constants::M_ATTEMPTSTABLE, 'totalgrade', $grade, ['id' => $record->id]);
                $updateusergradebook = true;
            }
        }
        // if we have something to update, do the re-grade
        if ($updateusergradebook) {
            wordcards_update_grades($moduleinstance, $userid, false);
        }
        return true;
    }

    // we use curl to fetch transcripts from AWS and Tokens from cloudpoodll
    // this is our helper
    public static function curl_fetch($url, $postdata = false)
    {
        global $CFG;

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();

        $result = $curl->get($url, $postdata);
        return $result;
    }

    // This is called from the settings page and we do not want to make calls out to cloud.poodll.com on settings
    // page load, for performance and stability issues. So if the cache is empty and/or no token, we just show a
    // "refresh token" links
    public static function fetch_token_for_display($apiuser, $apisecret)
    {
        global $CFG;

        // First check that we have an API id and secret
        // refresh token
        $refresh = \html_writer::link(
            $CFG->wwwroot . '/mod/wordcards/refreshtoken.php',
            get_string('refreshtoken', constants::M_COMPONENT)
        ) . '<br>';

        $message = '';
        $apiuser = self::super_trim($apiuser);
        $apisecret = self::super_trim($apisecret);
        if (empty($apiuser)) {
            $message .= get_string('noapiuser', constants::M_COMPONENT) . '<br>';
        }
        if (empty($apisecret)) {
            $message .= get_string('noapisecret', constants::M_COMPONENT);
        }

        if (!empty($message)) {
            return $refresh . $message;
        }

        // Fetch from cache and process the results and display
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('recentpoodlltoken');

        // if we have no token object the creds were wrong ... or something
        if (!($tokenobject)) {
            $message = get_string('notokenincache', constants::M_COMPONENT);
            // if we have an object but its no good, creds werer wrong ..or something
        } else if (!property_exists($tokenobject, 'token') || empty($tokenobject->token)) {
            $message = get_string('credentialsinvalid', constants::M_COMPONENT);
            // if we do not have subs, then we are on a very old token or something is wrong, just get out of here.
        } else if (!property_exists($tokenobject, 'subs')) {
            $message = 'No subscriptions found at all';
        }
        if (!empty($message)) {
            return $refresh . $message;
        }

        // we have enough info to display a report. Lets go.
        foreach ($tokenobject->subs as $sub) {
            $sub->expiredate = date('d/m/Y', $sub->expiredate);
            $message .= get_string('displaysubs', constants::M_COMPONENT, $sub) . '<br>';
        }

        // Is app authorised
        if (
            in_array(constants::M_COMPONENT, $tokenobject->apps) &&
            self::is_site_registered($tokenobject->sites, true)
        ) {
            $message .= get_string('appauthorised', constants::M_COMPONENT) . '<br>';
        } else {
            $message .= get_string('appnotauthorised', constants::M_COMPONENT) . '<br>';
        }

        return $refresh . $message;

    }

    // We need a Poodll token to make all this recording and transcripts happen
    public static function fetch_token($apiuser, $apisecret, $force = false)
    {

        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('recentpoodlltoken');
        $tokenuser = $cache->get('recentpoodlluser');
        $apiuser = self::super_trim($apiuser);
        $apisecret = self::super_trim($apisecret);

        // if we got a token and its less than expiry time
        // use the cached one
        if ($tokenobject && $tokenuser && $tokenuser == $apiuser && !$force) {
            if ($tokenobject->validuntil == 0 || $tokenobject->validuntil > time()) {
                return $tokenobject->token;
            }
        }

        // Send the request & save response to $resp
        $tokenurl = self::get_cloud_poodll_server() . "/local/cpapi/poodlltoken.php";
        $postdata = [
            'username' => $apiuser,
            'password' => $apisecret,
            'service' => 'cloud_poodll',
        ];
        $tokenresponse = self::curl_fetch($tokenurl, $postdata);
        if ($tokenresponse) {
            $respobject = json_decode($tokenresponse);
            if ($respobject && property_exists($respobject, 'token')) {
                $token = $respobject->token;
                // store the expiry timestamp and adjust it for diffs between our server times
                if ($respobject->validuntil) {
                    $validuntil = $respobject->validuntil - ($respobject->poodlltime - time());
                    // we refresh one hour out, to prevent any overlap
                    $validuntil = $validuntil - (1 * HOURSECS);
                } else {
                    $validuntil = 0;
                }

                // cache the token
                $tokenobject = new \stdClass();
                $tokenobject->token = $token;
                $tokenobject->validuntil = $validuntil;
                $tokenobject->subs = false;
                $tokenobject->apps = false;
                $tokenobject->sites = false;
                if (property_exists($respobject, 'subs')) {
                    $tokenobject->subs = $respobject->subs;
                }
                if (property_exists($respobject, 'apps')) {
                    $tokenobject->apps = $respobject->apps;
                }
                if (property_exists($respobject, 'sites')) {
                    $tokenobject->sites = $respobject->sites;
                }
                if (property_exists($respobject, 'awsaccesssecret')) {
                    $tokenobject->awsaccesssecret = $respobject->awsaccesssecret;
                }
                if (property_exists($respobject, 'awsaccessid')) {
                    $tokenobject->awsaccessid = $respobject->awsaccessid;
                }

                $cache->set('recentpoodlltoken', $tokenobject);
                $cache->set('recentpoodlluser', $apiuser);

            } else {
                $token = '';
                if ($respobject && property_exists($respobject, 'error')) {
                    // ERROR = $resp_object->error
                }
            }
        } else {
            $token = '';
        }
        return $token;
    }

    // check site URL is actually registered
    static function is_site_registered($sites, $wildcardok = true)
    {
        global $CFG;

        foreach ($sites as $site) {

            // get arrays of the wwwroot and registered url
            // just in case, lowercase'ify them
            $thewwwroot = strtolower($CFG->wwwroot);
            $theregisteredurl = strtolower($site);
            $theregisteredurl = self::super_trim($theregisteredurl);

            // add http:// or https:// to URLs that do not have it
            if (
                strpos($theregisteredurl, 'https://') !== 0 &&
                strpos($theregisteredurl, 'http://') !== 0
            ) {
                $theregisteredurl = 'https://' . $theregisteredurl;
            }

            // if neither parsed successfully, that a no straight up
            $wwwrootbits = parse_url($thewwwroot);
            $registeredbits = parse_url($theregisteredurl);
            if (!$wwwrootbits || !$registeredbits) {
                // this is not a match
                continue;
            }

            // get the subdomain widlcard address, ie *.a.b.c.d.com
            $wildcardsubdomainwwwroot = '';
            if (array_key_exists('host', $wwwrootbits)) {
                $wildcardparts = explode('.', $wwwrootbits['host']);
                $wildcardparts[0] = '*';
                $wildcardsubdomainwwwroot = implode('.', $wildcardparts);
            } else {
                // this is not a match
                continue;
            }

            // match either the exact domain or the wildcard domain or fail
            if (array_key_exists('host', $registeredbits)) {
                // this will cover exact matches and path matches
                if ($registeredbits['host'] === $wwwrootbits['host']) {
                    // this is a match
                    return true;
                    // this will cover subdomain matches
                } else if (($registeredbits['host'] === $wildcardsubdomainwwwroot) && $wildcardok) {
                    // yay we are registered!!!!
                    return true;
                } else {
                    // not a match
                    continue;
                }
            } else {
                // not a match
                return false;
            }
        }
        return false;
    }

    // check token and tokenobject(from cache)
    // return error message or blank if its all ok
    public static function fetch_token_error($token)
    {
        global $CFG;

        // check token authenticated
        if (empty($token)) {
            $message = get_string(
                'novalidcredentials',
                constants::M_COMPONENT,
                $CFG->wwwroot . constants::M_PLUGINSETTINGS
            );
            return $message;
        }

        // Fetch from cache and process the results and display.
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $tokenobject = $cache->get('recentpoodlltoken');

        // we should not get here if there is no token, but lets gracefully die, [v unlikely]
        if (!($tokenobject)) {
            $message = get_string('notokenincache', constants::M_COMPONENT);
            return $message;
        }

        // We have an object but its no good, creds were wrong ..or something. [v unlikely]
        if (!property_exists($tokenobject, 'token') || empty($tokenobject->token)) {
            $message = get_string('credentialsinvalid', constants::M_COMPONENT);
            return $message;
        }
        // if we do not have subs.
        if (!property_exists($tokenobject, 'subs')) {
            $message = get_string('nosubscriptions', constants::M_COMPONENT);
            return $message;
        }
        // Is app authorised?
        if (!property_exists($tokenobject, 'apps') || !in_array(constants::M_COMPONENT, $tokenobject->apps)) {
            $message = get_string('appnotauthorised', constants::M_COMPONENT);
            return $message;
        }

        // just return empty if there is no error.
        return '';
    }

    public static function get_journeymode_options()
    {
        global $CFG;
        $options = [
            constants::MODE_STEPSTHENFREE => get_string("mode_freeaftersteps", constants::M_COMPONENT),
            constants::MODE_STEPS => get_string("mode_steps", constants::M_COMPONENT),
            constants::MODE_FREE => get_string("mode_free", constants::M_COMPONENT)
        ];

        if (isset($CFG->wordcards_sessionmode) && $CFG->wordcards_sessionmode) {
            $options[constants::MODE_SESSION] = get_string("mode_session", constants::M_COMPONENT);
            $options[constants::MODE_SESSIONTHENFREE] = get_string("mode_freeaftersession", constants::M_COMPONENT);
        }
        return $options;
    }

    public static function get_region_options()
    {
        return [
            "useast1" => get_string("useast1", constants::M_COMPONENT),
            "tokyo" => get_string("tokyo", constants::M_COMPONENT),
            "sydney" => get_string("sydney", constants::M_COMPONENT),
            "dublin" => get_string("dublin", constants::M_COMPONENT),
            "ottawa" => get_string("ottawa", constants::M_COMPONENT),
            "frankfurt" => get_string("frankfurt", constants::M_COMPONENT),
            "london" => get_string("london", constants::M_COMPONENT),
            "saopaulo" => get_string("saopaulo", constants::M_COMPONENT),
            "singapore" => get_string("singapore", constants::M_COMPONENT),
            "mumbai" => get_string("mumbai", constants::M_COMPONENT),
            "capetown" => get_string("capetown", constants::M_COMPONENT),
            "bahrain" => get_string("bahrain", constants::M_COMPONENT),
            "ningxia" => get_string("ningxia", constants::M_COMPONENT),
        ];
    }

    public static function translate_region($key)
    {
        switch ($key) {
            case "useast1":
                return "us-east-1";
            case "tokyo":
                return "ap-northeast-1";
            case "sydney":
                return "ap-southeast-2";
            case "dublin":
                return "eu-west-1";
            case "ottawa":
                return "ca-central-1";
            case "frankfurt":
                return "eu-central-1";
            case "london":
                return "eu-west-2";
            case "saopaulo":
                return "sa-east-1";
            case "singapore":
                return "ap-southeast-1";
            case "mumbai":
                return "ap-south-1";
            case "capetown":
                return "af-south-1";
            case "bahrain":
                return "me-south-1";
            case "ningxia":
                return "cn-northwest-1";
        }
    }

    public static function get_timelimit_options()
    {
        return [
            0 => get_string("notimelimit", constants::M_COMPONENT),
            15 => get_string("xsecs", constants::M_COMPONENT, '15'),
            30 => get_string("xsecs", constants::M_COMPONENT, '30'),
            45 => get_string("xsecs", constants::M_COMPONENT, '45'),
            60 => get_string("onemin", constants::M_COMPONENT),
            90 => get_string("oneminxsecs", constants::M_COMPONENT, '30'),
            120 => get_string("xmins", constants::M_COMPONENT, '2'),
            150 => get_string("xminsecs", constants::M_COMPONENT, ['minutes' => 2, 'seconds' => 30]),
            180 => get_string("xmins", constants::M_COMPONENT, '3'),
        ];
    }

    public static function get_expiredays_options()
    {
        return [
            "1" => "1",
            "3" => "3",
            "7" => "7",
            "30" => "30",
            "90" => "90",
            "180" => "180",
            "365" => "365",
            "730" => "730",
            "9999" => get_string('forever', constants::M_COMPONENT),
        ];
    }

    public static function fetch_options_transcribers()
    {
        $options = [
            constants::TRANSCRIBER_AUTO => get_string("transcriber_auto", constants::M_COMPONENT),
            constants::TRANSCRIBER_POODLL => get_string("transcriber_poodll", constants::M_COMPONENT)
        ];
        return $options;
    }

    public static function fetch_options_reportstable()
    {
        $options = [
            constants::M_USE_DATATABLES => get_string("reporttableajax", constants::M_COMPONENT),
            constants::M_USE_PAGEDTABLES => get_string("reporttablepaged", constants::M_COMPONENT)
        ];
        return $options;
    }

    public static function fetch_filemanager_opts($mediatype)
    {
        global $CFG;
        $fileexternal = 1;
        $fileinternal = 2;
        return [
            'subdirs' => 0,
            'maxbytes' => $CFG->maxbytes,
            'areamaxbytes' => 10485760,
            'maxfiles' => 1,
            'accepted_types' => [$mediatype],
            'return_types' => $fileinternal | $fileexternal
        ];
    }

    // see if this is truly json or some error
    public static function is_json($string)
    {
        if (!$string) {
            return false;
        }
        if (empty($string)) {
            return false;
        }
        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE);
    }

    // fetch the MP3 URL of the text we want transcribed
    public static function fetch_polly_url($token, $region, $speaktext, $texttype, $voice)
    {
        global $USER;

        // If this is the "notts" voice, then we just return false
        if ($voice = constants::M_NO_TTS) {
            return false;
        }

        // The REST API we are calling
        $functionname = 'local_cpapi_fetch_polly_url';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $token;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['text'] = urlencode($speaktext);
        $params['texttype'] = $texttype;
        $params['voice'] = $voice;
        $params['appid'] = constants::M_COMPONENT;
        $params['owner'] = hash('md5', $USER->username);
        $params['region'] = $region;
        $params['engine'] = self::can_speak_neural($voice, $region) ? 'neural' : 'standard';
        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params);
        if (!self::is_json($response)) {
            return false;
        }
        $payloadobject = json_decode($response);

        // returnCode > 0  indicates an error
        if ($payloadobject->returnCode > 0) {
            return false;
            // if all good, then lets do the embed
        } else if ($payloadobject->returnCode === 0) {
            $pollyurl = $payloadobject->returnMessage;
            return $pollyurl;
        } else {
            return false;
        }
    }

    public static function export_terms_to_csv($modid)
    {
        global $DB;
        $terms = $DB->get_records(constants::M_TERMSTABLE, ['modid' => $modid]);

        // echo header row
        $name = constants::M_TERMSTABLE;
        $quote = '"';
        $delim = ",";// "\t";
        $newline = "\r\n";

        header("Content-Disposition: attachment; filename=$name.csv");
        header("Content-Type: text/comma-separated-values");

        // echo header
        $head = ['term', 'ar', 'es', 'fr', 'th', 'vi', 'ja', 'ko', 'pt', 'ru', 'zh', 'zh_tw', 'id'];
        $heading = "";
        foreach ($head as $headfield) {
            $heading .= $quote . $headfield . $quote . $delim;
        }
        echo $heading . $newline;

        // echo data rows
        $quote = '"';
        $delim = ",";// "\t";
        $newline = "\r\n";
        $handle = fopen('php://output', 'w+');

        foreach ($terms as $term) {
            $translations = json_decode($term->translations);
            $rowarray = [];
            $rowarray[] = $term->term;
            $rowarray[] = isset($translations->ar) ? $translations->ar : '';
            $rowarray[] = isset($translations->es) ? $translations->es : '';
            $rowarray[] = isset($translations->fr) ? $translations->fr : '';
            $rowarray[] = isset($translations->th) ? $translations->th : '';
            $rowarray[] = isset($translations->vi) ? $translations->vi : '';
            $rowarray[] = isset($translations->ja) ? $translations->ja : '';
            $rowarray[] = isset($translations->ko) ? $translations->ko : '';
            $rowarray[] = isset($translations->pt) ? $translations->pt : '';
            $rowarray[] = isset($translations->rus) ? $translations->rus : '';
            $rowarray[] = isset($translations->zh) ? $translations->zh : '';
            $rowarray[] = isset($translations->zh_tw) ? $translations->zh_tw : '';
            $rowarray[] = isset($translations->id) ? $translations->id : '';
            fputcsv($handle, $rowarray, $delim, $quote);
        }
        fclose($handle);
        // After file is created, die
        die();
    }

    // fetch the dictionary entries from cloud poodll
    public static function fetch_youglish_token()
    {
        global $USER;

        // if we already have a token just use that
        $cache = \cache::make_from_params(\cache_store::MODE_APPLICATION, constants::M_COMPONENT, 'token');
        $youglishtoken = $cache->get('youglishtoken');
        if ($youglishtoken) {
            return $youglishtoken;
        }

        // If we dont have a youglish token we need a poodlltoken to make the API call to get one
        $poodlltoken = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $poodlltoken = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$poodlltoken || empty($poodlltoken)) {
            return false;
        }

        // The REST API we are calling
        $functionname = 'local_cpapi_fetch_youglish_token';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $poodlltoken;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['appid'] = constants::M_COMPONENT;
        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params);
        if (!self::is_json($response)) {
            return false;
        }
        $payloadobject = json_decode($response);

        // returnCode > 0  indicates an error
        if ($payloadobject->returnCode > 0) {
            return false;
            // if all good, then lets do the embed
        } else if ($payloadobject->returnCode === 0) {
            $youglishtoken = $payloadobject->returnMessage;
            $cache->set('youglishtoken', $youglishtoken);
            return $youglishtoken;
        } else {
            return false;
        }
    }

    // stage remote processing job ..just logging really
    public static function stage_remote_process_job($language, $cmid)
    {

        global $CFG, $USER;

        $token = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $token = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$token || empty($token)) {
            return false;
        }

        $host = parse_url($CFG->wwwroot, PHP_URL_HOST);
        if (!$host) {
            $host = "unknown";
        }
        // owner
        $owner = hash('md5', $USER->username);
        $ownercomphash = hash('md5', $USER->username . constants::M_COMPONENT . $cmid . date("Y-m-d"));

        // The REST API we are calling
        $functionname = 'local_cpapi_stage_remoteprocess_job';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $token;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['appid'] = constants::M_COMPONENT;
        $params['region'] = $conf->awsregion;
        $params['host'] = $host;
        $params['s3outfilename'] = $ownercomphash; // we just want a unique value per session here
        $params['owner'] = $owner;
        $params['transcode'] = '0';
        $params['transcoder'] = 'default';
        $params['transcribe'] = '0';
        $params['subtitle'] = '0';
        $params['language'] = $language;
        $params['vocab'] = 'none';
        $params['s3path'] = '/';
        $params['mediatype'] = 'other';
        $params['notificationurl'] = 'none';
        $params['sourcemimetype'] = 'unknown';

        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params);
        if (!self::is_json($response)) {
            return false;
        }
        $payloadobject = json_decode($response);

        // returnCode > 0  indicates an error
        if ($payloadobject->returnCode > 0) {
            return false;
            // if all good, then lets just return true
        } else if ($payloadobject->returnCode === 0) {
            return true;
        } else {
            return false;
        }
    }


    /**
     * Fetch the dictionary entries from cloud poodll.
     *
     * @param string $terms the word, or a comma separated list of words
     * @param string $sourcelang
     * @param string $targetlangs comma separated
     * @param string|null $error set to why it failed, when it does
     * @return string|false the entries as json, or false
     */
    public static function fetch_dictionary_entries($terms, $sourcelang, $targetlangs, &$error = null)
    {
        global $USER;

        $token = false;
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            $token = self::fetch_token($conf->apiuser, $conf->apisecret);
        }
        if (!$token || empty($token)) {
            $error = 'No Cloud Poodll token';
            return false;
        }

        // The REST API we are calling
        $functionname = 'local_cpapi_fetch_words';

        // log.debug(params);
        $params = [];
        $params['wstoken'] = $token;
        $params['wsfunction'] = $functionname;
        $params['moodlewsrestformat'] = 'json';
        $params['terms'] = $terms;
        $params['sourcelang'] = $sourcelang;
        $params['targetlangs'] = urlencode(self::dictionary_target_langs($sourcelang, $targetlangs));
        $params['appid'] = constants::M_COMPONENT;
        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params);
        if (!self::is_json($response)) {
            $error = 'Not json: ' . \core_text::substr(trim(strip_tags((string) $response)), 0, 300);
            return false;
        }
        $payloadobject = json_decode($response);

        // returnCode > 0  indicates an error
        if (isset($payloadobject->returnCode) && $payloadobject->returnCode > 0) {
            $error = 'Error ' . $payloadobject->returnCode . ': ' . json_encode($payloadobject->returnMessage ?? '');
            return false;
            // if all good, then lets do the embed
        } else if (isset($payloadobject->returnCode) && $payloadobject->returnCode === 0) {
            $pollyurl = $payloadobject->returnMessage;
            return $pollyurl;
        } else {
            // Most likely a web service exception, which has no returnCode.
            $error = 'Unexpected reply: ' . \core_text::substr($response, 0, 300);
            return false;
        }
    }

    /**
     * Ask the Poodll server to translate a sentence that is not the dictionary's own.
     *
     * @param string $term the word the sentence is built around
     * @param string $sourcelang the language the term and sentence are in
     * @param string $sentence the sentence to translate
     * @param string $targetlangs csv of language codes
     * @param string $knownwords json of language code to the word already stored for it
     * @return string|false json of language code to sentence, or false
     */
    public static function fetch_sentence_translation($term, $sourcelang, $sentence, $targetlangs, $knownwords = '') {
        $conf = get_config(constants::M_COMPONENT);
        if (empty($conf->apiuser) || empty($conf->apisecret)) {
            return false;
        }
        $token = self::fetch_token($conf->apiuser, $conf->apisecret);
        if (empty($token)) {
            return false;
        }

        $params = [];
        $params['wstoken'] = $token;
        $params['wsfunction'] = 'local_cpapi_translate_sentence';
        $params['moodlewsrestformat'] = 'json';
        $params['term'] = $term;
        $params['sourcelang'] = $sourcelang;
        $params['sentence'] = $sentence;
        $params['targetlangs'] = $targetlangs;
        $params['knownwords'] = $knownwords;
        $params['appid'] = constants::M_COMPONENT;

        $serverurl = self::get_cloud_poodll_server() . '/webservice/rest/server.php';
        $response = self::curl_fetch($serverurl, $params);
        if (!self::is_json($response)) {
            return false;
        }
        $payloadobject = json_decode($response);
        if (!isset($payloadobject->returnCode) || $payloadobject->returnCode != 0) {
            return false;
        }
        // An empty object means every language was rejected, which is worth nothing to a caller.
        $empty = ['', '[]', '{}'];
        if (in_array($payloadobject->returnMessage, $empty, true)) {
            return false;
        }
        return $payloadobject->returnMessage;
    }

    public static function fetch_auto_voice($langcode)
    {
        $voices = self::get_tts_voices($langcode, false);
        $autoindex = array_rand($voices);
        return $autoindex;
    }

    public static function get_tts_voices($langcode, $showall = false)
    {
        $region = get_config(constants::M_COMPONENT, 'awsregion');
        switch ($region) {
            case "ningxia":
                $alllang = constants::ALL_VOICES_NINGXIA;
                break;
            case "useast1":
            case "tokyo":
            case "sydney":
            case "dublin":
            case "ottawa":
            case "capetown":
            case "frankfurt":
            case "london":
            case "singapore":
            case "mumbai":
            default:
                $alllang = constants::ALL_VOICES;
        }
        $alllang[constants::M_LANG_OTHER] = [constants::M_NO_TTS => get_string('notts', constants::M_COMPONENT)];

        if (array_key_exists($langcode, $alllang) && !$showall) {
            return $alllang[$langcode];
        } else if ($showall && array_key_exists($langcode, $alllang)) {
            $usearray = [];

            // add current language first
            foreach ($alllang[$langcode] as $v => $thevoice) {
                $neuraltag = in_array($v, constants::M_NEURALVOICES) ? ' (+)' : '';
                $usearray[$v] = get_string(strtolower($langcode), constants::M_COMPONENT) . ': ' . $thevoice . $neuraltag;
            }
            // then all the rest
            foreach ($alllang as $lang => $voices) {
                if ($lang == $langcode) {
                    continue;
                }
                foreach ($voices as $v => $thevoice) {
                    $neuraltag = in_array($v, constants::M_NEURALVOICES) ? ' (+)' : '';
                    $usearray[$v] = get_string(strtolower($lang), constants::M_COMPONENT) . ': ' . $thevoice . $neuraltag;
                }
            }
            return $usearray;
        } else if (!array_key_exists($langcode, $alllang)) {
            return [constants::M_NO_TTS => get_string('notts', constants::M_COMPONENT)];
        } else {
            // what could this be?
            return $alllang[constants::M_LANG_ENUS];
        }

    }

    /* An activity typoe will be eith practice or review */
    public static function fetch_activity_tablabel($activitytype)
    {
        switch ($activitytype) {
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT:
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE:
            case \mod_wordcards_module::PRACTICETYPE_DICTATION:
            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS:
            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE:
            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME:
            case \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW:
                return get_string('practice', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV:
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV:
            case \mod_wordcards_module::PRACTICETYPE_DICTATION_REV:
            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV:
            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE_REV:
            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV:
            case \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV:
                return get_string('review', constants::M_COMPONENT);

        }
    }

    /* An activity typoe will be eith practice or review */
    public static function is_review_activity($activitytype)
    {
        switch ($activitytype) {
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT:
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE:
            case \mod_wordcards_module::PRACTICETYPE_DICTATION:
            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS:
                return false;
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV:
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV:
            case \mod_wordcards_module::PRACTICETYPE_DICTATION_REV:
            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV:
                return true;

        }
    }

    /* Each activity shows an icon on the tab tree */
    public static function fetch_activity_tabicon($activitytype)
    {
        switch ($activitytype) {
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT:
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV:
                return 'fa-bars';

            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE:
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV:
                return 'fa-keyboard-o';

            case \mod_wordcards_module::PRACTICETYPE_DICTATION:
            case \mod_wordcards_module::PRACTICETYPE_DICTATION_REV:
                return 'fa-headphones';

            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE:
            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE_REV:
                return 'fa-headphones';

            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME:
            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV:
                return 'fa-rocket';

            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS:
            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV:
                return 'fa-comment-o';

            case \mod_wordcards_module::PRACTICETYPE_SCATTER:
            case \mod_wordcards_module::PRACTICETYPE_SCATTER_REV:
                return 'fa-th';

            default:
                return 'fa-dot-circle-o';
        }
    }

    public static function get_stars($grade)
    {
        // Every item stars.
        if ($grade == 0) {
            $ystarcnt = 0;
        } else if ($grade < 19) {
            $ystarcnt = 1;
        } else if ($grade < 39) {
            $ystarcnt = 2;
        } else if ($grade < 59) {
            $ystarcnt = 3;
        } else if ($grade < 79) {
            $ystarcnt = 4;
        } else {
            $ystarcnt = 5;
        }
        $yellowstars = array_fill(0, $ystarcnt, true);
        $gstarcnt = 5 - $ystarcnt;
        $graystars = array_fill(0, $gstarcnt, true);
        return [$yellowstars, $graystars];
    }

    public static function get_practicetype_label($practicetype)
    {
        switch ($practicetype) {
            case \mod_wordcards_module::PRACTICETYPE_NONE:
                return get_string('title_noactivity', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT:
                return get_string('title_matchselect', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE:
                return get_string('title_matchtype', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_DICTATION:
                return get_string('title_dictation', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS:
                return get_string('title_speechcards', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE:
                return get_string('title_listenchoose', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME:
                return get_string('title_spacegame', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV:
                return get_string('title_matchselect_rev', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV:
                return get_string('title_matchtype_rev', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_DICTATION_REV:
                return get_string('title_dictation_rev', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV:
                return get_string('title_speechcards_rev', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE_REV:
                return get_string('title_listenchoose_rev', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV:
                return get_string('title_spacegame_rev', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_SCATTER:
                return get_string('title_scatter', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_SCATTER_REV:
                return get_string('title_scatter_rev', constants::M_COMPONENT);
            case \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW:
            case \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV:
                return get_string('title_wordpreview', constants::M_COMPONENT);
        }
    }

    public static function get_available_freemode_activities($freemodeoptions)
    {
        $candidates = [];
        $available = [];
        // For free mode we need to unpack the activity settings
        // free mode settings might not be there if the user restored from an old moodle version
        // or if something awful happend. So if its not there, default to admin config settings
        // so first build the candidate list of activities, before choosing the enabled ones
        $freemodeoptionsarray = ['freemodeoptions' => $freemodeoptions];
        if ($freemodeoptionsarray['freemodeoptions']) {
            $candidates = self::unpack_freemode_options($freemodeoptionsarray);
        } else {
            // Set the default free mode options.
            foreach (constants::FREEMODE_ACTIVITIES as $activity) {
                if (get_config(constants::M_COMPONENT, 'freemode_' . $activity)) {
                    $candidates['freemode_' . $activity] = 1;
                }
            }
        }

        // then we build the return data from the candidates that are set to show in free mode
        foreach ($candidates as $activity => $enabled) {
            if (!$enabled) {
                continue;
            }
            switch ($activity) {
                case 'freemode_matchselect':
                    $available[\mod_wordcards_module::PRACTICETYPE_MATCHSELECT] = get_string('title_matchselect', constants::M_COMPONENT);
                    break;
                case 'freemode_matchtype':
                    $available[\mod_wordcards_module::PRACTICETYPE_MATCHTYPE] = get_string('title_matchtype', constants::M_COMPONENT);
                    break;
                case 'freemode_dictation':
                    $available[\mod_wordcards_module::PRACTICETYPE_DICTATION] = get_string('title_dictation', constants::M_COMPONENT);
                    break;
                case 'freemode_speechcards':
                    $available[\mod_wordcards_module::PRACTICETYPE_SPEECHCARDS] = get_string('title_speechcards', constants::M_COMPONENT);
                    break;
                case 'freemode_listenchoose':
                    $available[\mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE] = get_string('title_listenchoose', constants::M_COMPONENT);
                    break;
                case 'freemode_spacegame':
                    $available[\mod_wordcards_module::PRACTICETYPE_SPACEGAME] = get_string('title_spacegame', constants::M_COMPONENT);
                    break;
                case 'freemode_wordpreview':
                    $available[\mod_wordcards_module::PRACTICETYPE_WORDPREVIEW] = get_string('title_wordpreview', constants::M_COMPONENT);
                    break;
                case 'freemode_scatter':
                    $available[\mod_wordcards_module::PRACTICETYPE_SCATTER] = get_string('title_scatter', constants::M_COMPONENT);
                    break;
            }
        }
        return $available;
    }

    public static function get_practicetype_options($wordpool = false)
    {
        $none = [\mod_wordcards_module::PRACTICETYPE_NONE => get_string('title_noactivity', constants::M_COMPONENT)];
        $learnoptions = [
            \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW => get_string('title_wordpreview', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_MATCHSELECT => get_string('title_matchselect', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_MATCHTYPE => get_string('title_matchtype', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_DICTATION => get_string('title_dictation', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS => get_string('title_speechcards', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE => get_string('title_listenchoose', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_SPACEGAME => get_string('title_spacegame', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_SCATTER => get_string('title_scatter', constants::M_COMPONENT),
        ];

        $reviewoptions = [
            \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV => get_string('title_wordpreview_rev', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV => get_string('title_matchselect_rev', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_MATCHTYPE_REV => get_string('title_matchtype_rev', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_DICTATION_REV => get_string('title_dictation_rev', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS_REV => get_string('title_speechcards_rev', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE_REV => get_string('title_listenchoose_rev', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_SPACEGAME_REV => get_string('title_spacegame_rev', constants::M_COMPONENT),
            \mod_wordcards_module::PRACTICETYPE_SCATTER_REV => get_string('title_scatter_rev', constants::M_COMPONENT),
        ];

        if ($wordpool === \mod_wordcards_module::WORDPOOL_LEARN) {
            $options = $learnoptions;
        } else {
            // We need to merge arrays this way, not with array_merge, in order to preserve keys
            $options = $none + $learnoptions + $reviewoptions;
        }
        return $options;
    }

    public static function fetch_options_listenchoose()
    {
        return [
            constants::M_LC_AUDIO_TERM => get_string('lc_termterm', constants::M_COMPONENT),
            constants::M_LC_AUDIO_DEF => get_string('lc_termdef', constants::M_COMPONENT)
        ];
    }

    public static function fetch_options_matchselect()
    {
        return [
            constants::M_MS_TERM_AT_TOP => get_string('ms_termattop', constants::M_COMPONENT),
            constants::M_MS_DEF_AT_TOP => get_string('ms_defattop', constants::M_COMPONENT)
        ];
    }

    public static function fetch_options_spacegame()
    {
        return [
            constants::M_SG_TERM_AS_ALIEN => get_string('sg_termasalien', constants::M_COMPONENT),
            constants::M_SG_DEF_AS_ALIEN => get_string('sg_defasalien', constants::M_COMPONENT)
        ];
    }

    /**
     * The display options for the matching card in the scatter activity.
     *
     * @return array of constants::M_SCATTER_* => display name
     */
    public static function fetch_options_scatter()
    {
        return [
            constants::M_SCATTER_DEF_ONLY => get_string('scatter_defonly', constants::M_COMPONENT),
            constants::M_SCATTER_IMAGE_ONLY => get_string('scatter_imageonly', constants::M_COMPONENT),
            constants::M_SCATTER_DEF_AND_IMAGE => get_string('scatter_defandimage', constants::M_COMPONENT),
        ];
    }

    public static function fetch_options_speechcards()
    {
        return [
            constants::M_WC_TERM_AS_READABLE => get_string('wc_termasreadable', constants::M_COMPONENT),
            constants::M_WC_MODELSENTENCE_AS_READABLE => get_string('wc_modelsentenceasreadable', constants::M_COMPONENT)
        ];
    }
    public static function fetch_options_fontfaceflip()
    {
        return [
            constants::M_FRONTFACEFLIP_TERM => get_string('term', constants::M_COMPONENT),
            constants::M_FRONTFACEFLIP_DEF => get_string('definition', constants::M_COMPONENT)
        ];
    }

    public static function fetch_options_animations()
    {
        return [
            constants::M_ANIM_FANCY => get_string('anim_fancy', constants::M_COMPONENT),
            constants::M_ANIM_PLAIN => get_string('anim_plain', constants::M_COMPONENT)
        ];
    }

    public static function get_lang_options()
    {
        return [
            constants::M_LANG_ARAE => get_string('ar-ae', constants::M_COMPONENT),
            constants::M_LANG_ARSA => get_string('ar-sa', constants::M_COMPONENT),
            constants::M_LANG_DEDE => get_string('de-de', constants::M_COMPONENT),
            constants::M_LANG_DECH => get_string('de-ch', constants::M_COMPONENT),
            constants::M_LANG_DEAT => get_string('de-at', constants::M_COMPONENT),
            constants::M_LANG_ENUS => get_string('en-us', constants::M_COMPONENT),
            constants::M_LANG_ENGB => get_string('en-gb', constants::M_COMPONENT),
            constants::M_LANG_ENAU => get_string('en-au', constants::M_COMPONENT),
            constants::M_LANG_ENIN => get_string('en-in', constants::M_COMPONENT),
            constants::M_LANG_ENIE => get_string('en-ie', constants::M_COMPONENT),
            constants::M_LANG_ENWL => get_string('en-wl', constants::M_COMPONENT),
            constants::M_LANG_ENAB => get_string('en-ab', constants::M_COMPONENT),
            constants::M_LANG_ESUS => get_string('es-us', constants::M_COMPONENT),
            constants::M_LANG_ESES => get_string('es-es', constants::M_COMPONENT),
            constants::M_LANG_FAIR => get_string('fa-ir', constants::M_COMPONENT),
            constants::M_LANG_FILPH => get_string('fil-ph', constants::M_COMPONENT),
            constants::M_LANG_FRCA => get_string('fr-ca', constants::M_COMPONENT),
            constants::M_LANG_FRFR => get_string('fr-fr', constants::M_COMPONENT),
            constants::M_LANG_HIIN => get_string('hi-in', constants::M_COMPONENT),
            constants::M_LANG_HEIL => get_string('he-il', constants::M_COMPONENT),
            constants::M_LANG_IDID => get_string('id-id', constants::M_COMPONENT),
            constants::M_LANG_ITIT => get_string('it-it', constants::M_COMPONENT),
            constants::M_LANG_JAJP => get_string('ja-jp', constants::M_COMPONENT),
            constants::M_LANG_KOKR => get_string('ko-kr', constants::M_COMPONENT),
            constants::M_LANG_MINZ => get_string('mi-nz', constants::M_COMPONENT),
            constants::M_LANG_MSMY => get_string('ms-my', constants::M_COMPONENT),
            constants::M_LANG_NLNL => get_string('nl-nl', constants::M_COMPONENT),
            constants::M_LANG_NLBE => get_string('nl-be', constants::M_COMPONENT),
            constants::M_LANG_PTBR => get_string('pt-br', constants::M_COMPONENT),
            constants::M_LANG_PTPT => get_string('pt-pt', constants::M_COMPONENT),
            constants::M_LANG_RURU => get_string('ru-ru', constants::M_COMPONENT),
            constants::M_LANG_TAIN => get_string('ta-in', constants::M_COMPONENT),
            constants::M_LANG_TEIN => get_string('te-in', constants::M_COMPONENT),
            constants::M_LANG_TRTR => get_string('tr-tr', constants::M_COMPONENT),
            constants::M_LANG_ZHCN => get_string('zh-cn', constants::M_COMPONENT),
            constants::M_LANG_NONO => get_string('no-no', constants::M_COMPONENT),
                // constants::M_LANG_NBNO => get_string('nb-no', constants::M_COMPONENT),
            constants::M_LANG_PLPL => get_string('pl-pl', constants::M_COMPONENT),
            constants::M_LANG_RORO => get_string('ro-ro', constants::M_COMPONENT),
            constants::M_LANG_SVSE => get_string('sv-se', constants::M_COMPONENT),
            constants::M_LANG_UKUA => get_string('uk-ua', constants::M_COMPONENT),
            constants::M_LANG_EUES => get_string('eu-es', constants::M_COMPONENT),
            constants::M_LANG_FIFI => get_string('fi-fi', constants::M_COMPONENT),
            constants::M_LANG_HUHU => get_string('hu-hu', constants::M_COMPONENT),

            constants::M_LANG_BGBG => get_string('bg-bg', constants::M_COMPONENT),
            constants::M_LANG_CSCZ => get_string('cs-cz', constants::M_COMPONENT),
            constants::M_LANG_DADK => get_string('da-dk', constants::M_COMPONENT),
            constants::M_LANG_ELGR => get_string('el-gr', constants::M_COMPONENT),
            constants::M_LANG_ETEE => get_string('et-ee', constants::M_COMPONENT),
            constants::M_LANG_HRHR => get_string('hr-hr', constants::M_COMPONENT),
            constants::M_LANG_LTLT => get_string('lt-lt', constants::M_COMPONENT),
            constants::M_LANG_LVLV => get_string('lv-lv', constants::M_COMPONENT),
            constants::M_LANG_SKSK => get_string('sk-sk', constants::M_COMPONENT),
            constants::M_LANG_SLSI => get_string('sl-si', constants::M_COMPONENT),
            constants::M_LANG_ISIS => get_string('is-is', constants::M_COMPONENT),
            constants::M_LANG_MKMK => get_string('mk-mk', constants::M_COMPONENT),
            constants::M_LANG_SRRS => get_string('sr-rs', constants::M_COMPONENT),
            constants::M_LANG_VIVN => get_string('vi-vn', constants::M_COMPONENT),
            constants::M_LANG_OTHER => get_string('xx-xx', constants::M_COMPONENT),
        ];
    }

    public static function fetch_short_lang($longlang)
    {
        if (\core_text::strlen($longlang) <= 2) {
            return $longlang;
        }
        if ($longlang == "fil-PH") {
            return "fil";
        }
        $shortlang = substr($longlang, 0, 2);
        return $shortlang;
    }

    /*
     * Do we need to build a language model for this passage?
     *
     */
    public static function needs_lang_model($mod)
    {
        $region = get_config(constants::M_COMPONENT, 'awsregion');
        switch ($region) {
            case 'tokyo':
            case 'useast1':
            case 'dublin':
            case 'sydney':
            default:
                $shortlang = self::fetch_short_lang($mod->get_mod()->ttslanguage);
                return ($shortlang == 'en' ||
                    $shortlang == 'de' ||
                    $shortlang == 'fr' ||
                    $shortlang == 'ru' ||
                    $shortlang == 'eu' ||
                    $shortlang == 'pl' ||
                    $shortlang == 'fi' ||
                    $shortlang == 'it' ||
                    $shortlang == 'pt' ||
                    $shortlang == 'uk' ||
                    $shortlang == 'ro' ||
                    $shortlang == 'hu' ||
                    $shortlang == 'es') && $mod->get_terms();
        }
    }

    /*
     * Hash the passage and compare
     *
     */
    public static function fetch_passagehash($mod)
    {
        $cleantext = self::fetch_activity_text($mod);
        if (!empty($cleantext)) {
            return sha1($cleantext);
        } else {
            return false;
        }
    }


    /*
     * Build a language model for this passage
     *
     */
    public static function fetch_lang_model($mod)
    {
        $conf = get_config(constants::M_COMPONENT);
        if (!empty($conf->apiuser) && !empty($conf->apisecret)) {
            ;
            $token = self::fetch_token($conf->apiuser, $conf->apisecret);

            if (empty($token)) {
                return false;
            }
            $url = self::get_cloud_poodll_server() . "/webservice/rest/server.php";
            $params["wstoken"] = $token;
            $params["wsfunction"] = 'local_cpapi_generate_lang_model';
            $params["moodlewsrestformat"] = 'json';
            $params["passage"] = self::fetch_activity_text($mod);
            $params["language"] = $mod->get_mod()->ttslanguage;
            $params["region"] = $conf->awsregion;

            $resp = self::curl_fetch($url, $params);
            $respobj = json_decode($resp);
            $ret = new \stdClass();
            if (isset($respobj->returnCode)) {
                $ret->success = $respobj->returnCode == '0' ? true : false;
                $ret->payload = $respobj->returnMessage;
            } else {
                $ret->success = false;
                $ret->payload = "unknown problem occurred";
            }
            return $ret;
        } else {
            return false;
        }
    }

    /*
     * Return all the cleaned and connected text for the activity
     * Borrowed from read aloud
     *
     */
    public static function fetch_activity_text($mod)
    {

        $terms = $mod->get_terms();
        if (!$terms) {
            return "";
        }
        $thetext = "";
        foreach ($terms as $term) {
            $thetext .= $term->term . " ";
            if (!empty($term->model_sentence)) {
                $thetext .= $term->model_sentence . " ";
            }
        }

        // f we think its unicodemb4, first test and then get on with it
        $unicodemb4 = self::isUnicodemb4($thetext);

        // lowercaseify
        $thetext = strtolower($thetext);

        // remove any html
        $thetext = strip_tags($thetext);

        // replace all line ends with spaces
        if ($unicodemb4) {
            $thetext = preg_replace('/#\R+#/u', ' ', $thetext);
            $thetext = preg_replace('/\r/u', ' ', $thetext);
            $thetext = preg_replace('/\n/u', ' ', $thetext);
        } else {
            $thetext = preg_replace('/#\R+#/', ' ', $thetext);
            $thetext = preg_replace('/\r/', ' ', $thetext);
            $thetext = preg_replace('/\n/', ' ', $thetext);
        }

        // remove punctuation. This is where we needed the unicode flag
        // see https://stackoverflow.com/questions/5233734/how-to-strip-punctuation-in-php
        // $thetext = preg_replace("#[[:punct:]]#", "", $thetext);
        // https://stackoverflow.com/questions/5689918/php-strip-punctuation
        if ($unicodemb4) {
            $thetext = preg_replace("/[[:punct:]]+/u", "", $thetext);
        } else {
            $thetext = preg_replace("/[[:punct:]]+/", "", $thetext);
        }

        // remove bad chars
        $bopen = "“";
        $bclose = "”";
        $bsopen = '‘';
        $bsclose = '’';
        $bads = [$bopen, $bclose, $bsopen, $bsclose];
        foreach ($bads as $bad) {
            $thetext = str_replace($bad, '', $thetext);
        }

        // remove double spaces
        // split on spaces into words
        $textbits = explode(' ', $thetext);
        // remove any empty elements
        $textbits = array_filter($textbits, function ($value) {
            return $value !== '';
        });
        $thetext = implode(' ', $textbits);
        return $thetext;
    }

    /*
     * Regexp replace with /u will return empty text if not unicodemb4
     * some DB collations and char sets may do that to us. So we test for that here
     */
    public static function isunicodemb4($thetext)
    {
        // $testtext = "test text: " . "\xf8\xa1\xa1\xa1\xa1"; //this will fail for sure

        $thetext = strtolower($thetext);
        $thetext = strip_tags($thetext);
        $testtext = "test text: " . $thetext;
        $test1 = preg_replace('/#\R+#/u', ' ', $testtext);
        if (empty($test1)) {
            return false;
        }
        $test2 = preg_replace('/\r/u', ' ', $testtext);
        if (empty($test2)) {
            return false;
        }
        $test3 = preg_replace('/\n/u', ' ', $testtext);
        if (empty($test3)) {
            return false;
        }
        $test4 = preg_replace("/[[:punct:]]+/u", "", $testtext);
        if (empty($test4)) {
            return false;
        } else {
            return true;
        }
    }

    public static function add_mform_elements($mform, $context, $setuptab = false)
    {
        global $CFG;
        $config = get_config(constants::M_COMPONENT);

        // if this is setup tab we need to add a field to tell it the id of the activity
        if ($setuptab) {
            $mform->addElement('hidden', 'n');
            $mform->setType('n', PARAM_INT);
        }

        // -------------------------------------------------------------------------------
        // Adding the "general" fieldset, where all the common settings are showed
        $mform->addElement('header', 'general', get_string('general', 'form'));

        // Adding the standard "name" field
        $mform->addElement('text', 'name', get_string('modulename', constants::M_COMPONENT), ['size' => '64']);
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEAN);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'modulename', constants::M_COMPONENT);

        // Adding the standard "intro" and "introformat" fields
        // we do not support this in tabs
        if (!$setuptab) {
            $label = get_string('moduleintro');
            $mform->addElement('editor', 'introeditor', $label, ['rows' => 10], [
                'maxfiles' => EDITOR_UNLIMITED_FILES,
                'noclean' => true,
                'context' => $context,
                'subdirs' => true
            ]);
            $mform->setType('introeditor', PARAM_RAW); // no XSS prevention here, users must be trusted
            $mform->addElement('advcheckbox', 'showdescription', get_string('showdescription'));
            $mform->addHelpButton('showdescription', 'showdescription');
        }

        $options = self::get_journeymode_options();
        $mform->addElement(
            'select',
            'journeymode',
            get_string('journeymode', constants::M_COMPONENT),
            $options
        );
        $mform->setDefault('journeymode', $config->journeymode);

        $options = self::get_lang_options();
        $mform->addElement(
            'select',
            'ttslanguage',
            get_string('ttslanguage', constants::M_COMPONENT),
            $options
        );
        $mform->setDefault('ttslanguage', $config->ttslanguage);

        $deflangs = self::get_rcdic_langs();
        $options = [];
        foreach ($deflangs as $deflang) {
            $options[$deflang['code']] = $deflang['name'];
        }

        $mform->addElement(
            'select',
            'deflanguage',
            get_string('deflanguage', constants::M_COMPONENT),
            $options
        );
        $mform->setDefault('deflanguage', $config->deflanguage);
        $mform->addHelpButton('deflanguage', 'deflanguage', constants::M_COMPONENT);

        $mform->addElement('selectyesno', 'showlangchooser', get_string('showlangchooser', constants::M_COMPONENT));
        $mform->setDefault('showlangchooser', $config->showlangchooser);
        $mform->addHelpButton('showlangchooser', 'showlangchooser', constants::M_COMPONENT);

        // Two sided flip cards, or one sided cards, in learn mode.
        $cardoptions = [
            constants::M_CARDS_TWOSIDED => get_string('cards_twosided', constants::M_COMPONENT),
            constants::M_CARDS_ONESIDED => get_string('cards_onesided', constants::M_COMPONENT),
        ];
        $mform->addElement('select', 'learnmodecards', get_string('learnmodecards', constants::M_COMPONENT), $cardoptions);
        $mform->setDefault('learnmodecards', $config->learnmodecards);
        $mform->addHelpButton('learnmodecards', 'learnmodecards', constants::M_COMPONENT);

        // Show images for cards on front or back of card in learn mode.
        $img_options = [0=>get_string('cardback', constants::M_COMPONENT),1=>get_string('cardfront', constants::M_COMPONENT)];
        $mform->addElement('select', 'imageonfront', get_string('imageonfront', constants::M_COMPONENT),$img_options);
        $mform->setDefault('imageonfront', $config->imageonfront);
        $mform->addHelpButton('imageonfront', 'imageonfront', constants::M_COMPONENT);
        // A one sided card has no back to put the image on, so the question does not arise.
        $mform->hideIf('imageonfront', 'learnmodecards', 'eq', constants::M_CARDS_ONESIDED);

        $videooptions = [0 => get_string('no'), 1 => get_string('yes')];
        $mform->addElement(
            'select',
            'videoexamples',
            get_string('videoexamples', constants::M_COMPONENT),
            $videooptions,
            $config->videoexamples
        );
        $mform->addHelpButton('videoexamples', 'videoexamples', constants::M_COMPONENT);

        $mform->addElement('text', 'learnpoint', get_string('learnpoint', constants::M_COMPONENT), ['size' => '4']);
        $mform->setDefault('learnpoint', $config->learnpoint);
        $mform->setType('learnpoint', PARAM_INT);
        $mform->addHelpButton('learnpoint', 'learnpoint', constants::M_COMPONENT);

        // Attempts
        $attemptoptions = [
            0 => get_string('unlimited', constants::M_COMPONENT),
            1 => '1',
            2 => '2',
            3 => '3',
            4 => '4',
            5 => '5',
        ];
        $mform->addElement('select', 'maxattempts', get_string('maxattempts', constants::M_COMPONENT), $attemptoptions);

        $toptions = self::fetch_options_transcribers();
        $mform->addElement(
            'select',
            'transcriber',
            get_string('transcriber', constants::M_COMPONENT),
            $toptions,
            $config->transcriber
        );

        $mform->addElement('hidden', 'skipreview', 0);
        $mform->setType('skipreview', PARAM_INT);

        $mform->addElement('hidden', 'finishedstepmsg', '');
        $mform->addElement('hidden', 'completedstepmsg', '');
        $mform->setType('finishedstepmsg', PARAM_TEXT);
        $mform->setType('completedstepmsg', PARAM_TEXT);

        // Advanced.
        $mform->addElement('header', 'advancedheader', get_string('advancedheader', constants::M_COMPONENT));

        // master instance or not
        if (!has_capability('mod/wordcards:push', $context)) {
            $mform->addElement('hidden', 'masterinstance');
            $mform->setType('masterinstance', PARAM_INT);
            $mform->setDefault('masterinstance', constants::M_PUSHMODE_NONE);
        } else {
            $pushoptions = self::get_master_options();
            $mform->addElement('static', 'masterdescription', '', get_string('masterinstance_details', constants::M_COMPONENT));
            $mform->addElement(
                'select',
                'masterinstance',
                get_string('masterinstance', constants::M_COMPONENT),
                $pushoptions,
                constants::M_PUSHMODE_NONE
            );
        }

        $mform->addElement('header', 'stepsmodeoptions', get_string('stepsmodeoptions', constants::M_COMPONENT));
        $mform->setExpanded('stepsmodeoptions');
        $mform->addElement('static', 'description', '', get_string('stepsmodeoptions_details', constants::M_COMPONENT));

        // options for practicetype and term count
        $ptypeoptionslearn = self::get_practicetype_options(\mod_wordcards_module::WORDPOOL_LEARN);
        $ptypeoptionsall = self::get_practicetype_options();
        // remove wordpreview from "all" options .. because it does not make much sense to preview after learning
        unset($ptypeoptionsall[\mod_wordcards_module::PRACTICETYPE_WORDPREVIEW]);
        unset($ptypeoptionsall[\mod_wordcards_module::PRACTICETYPE_WORDPREVIEW_REV]);
        $termcountoptions = [4 => 4, 5 => 5, 6 => 6, 7 => 7, 8 => 8, 9 => 9, 10 => 10, 11 => 11, 12 => 12, 13 => 13, 14 => 14, 15 => 15];

        $mform->addElement(
            'select',
            'step1practicetype',
            get_string('step1practicetype', constants::M_COMPONENT),
            $ptypeoptionslearn
        );
        $mform->setDefault('step1practicetype', \mod_wordcards_module::PRACTICETYPE_MATCHSELECT);
        $mform->addElement('select', 'step1termcount', get_string('step1termcount', constants::M_COMPONENT), $termcountoptions, 4);
        $mform->disabledIf('step1termcount', 'step1practicetype', 'eq', \mod_wordcards_module::PRACTICETYPE_WORDPREVIEW);

        $mform->addElement(
            'select',
            'step2practicetype',
            get_string('step2practicetype', constants::M_COMPONENT),
            $ptypeoptionsall
        );
        $mform->setDefault('step2practicetype', \mod_wordcards_module::PRACTICETYPE_MATCHTYPE);
        $mform->addElement('select', 'step2termcount', get_string('step2termcount', constants::M_COMPONENT), $termcountoptions, 4);
        $mform->disabledIf('step2termcount', 'step2practicetype', 'eq', \mod_wordcards_module::PRACTICETYPE_NONE);

        $mform->addElement(
            'select',
            'step3practicetype',
            get_string('step3practicetype', constants::M_COMPONENT),
            $ptypeoptionsall
        );
        $mform->setDefault('step3practicetype', \mod_wordcards_module::PRACTICETYPE_LISTENCHOOSE);
        $mform->addElement('select', 'step3termcount', get_string('step3termcount', constants::M_COMPONENT), $termcountoptions, 4);
        $mform->disabledIf('step3termcount', 'step3practicetype', 'eq', \mod_wordcards_module::PRACTICETYPE_NONE);

        $mform->addElement(
            'select',
            'step4practicetype',
            get_string('step4practicetype', constants::M_COMPONENT),
            $ptypeoptionsall
        );
        $mform->setDefault('step4practicetype', \mod_wordcards_module::PRACTICETYPE_SPEECHCARDS);
        $mform->addElement('select', 'step4termcount', get_string('step4termcount', constants::M_COMPONENT), $termcountoptions, 4);
        $mform->disabledIf('step4termcount', 'step4practicetype', 'eq', \mod_wordcards_module::PRACTICETYPE_NONE);

        $mform->addElement(
            'select',
            'step5practicetype',
            get_string('step5practicetype', constants::M_COMPONENT),
            $ptypeoptionsall
        );
        $mform->setDefault('step5practicetype', \mod_wordcards_module::PRACTICETYPE_MATCHSELECT_REV);
        $mform->addElement('select', 'step5termcount', get_string('step5termcount', constants::M_COMPONENT), $termcountoptions, 4);
        $mform->disabledIf('step5termcount', 'step5practicetype', 'eq', \mod_wordcards_module::PRACTICETYPE_NONE);

        // Free Mode Options
        $mform->addElement('header', 'freemodeoptions', get_string('freemodeoptions', constants::M_COMPONENT));
        $mform->setExpanded('freemodeoptions');
        $mform->addElement('static', 'description', '', get_string('freemodeoptions_details', constants::M_COMPONENT));

        $freemodeoptions = constants::FREEMODE_ACTIVITIES;
        foreach ($freemodeoptions as $theoption) {
            $mform->addElement('advcheckbox', 'freemode_' . $theoption, get_string('title_' . $theoption, constants::M_COMPONENT));
            $mform->setDefault('freemode_' . $theoption, $config->{'freemode_' . $theoption});
        }

        // practice type options
        $name = 'learningactivityoptions';
        $label = get_string($name, 'wordcards');
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, false);
        $mform->addElement('static', 'description', '', get_string('learningactivityoptions_details', constants::M_COMPONENT));

        // Show images on task flip screen
        $mform->addElement('selectyesno', 'showimageflip', get_string('showimageflip', constants::M_COMPONENT));
        $mform->setDefault('showimageflip', $config->showimageflip);

        $frontfaceoptions = self::fetch_options_fontfaceflip();
        $mform->addElement(
            'select',
            'frontfaceflip',
            get_string('frontfaceflip', constants::M_COMPONENT),
            $frontfaceoptions,
            $config->frontfaceflip
        );

        $lcoptions = self::fetch_options_listenchoose();
        $mform->addElement(
            'select',
            'lcoptions',
            get_string('lcoptions', constants::M_COMPONENT),
            $lcoptions,
            $config->lcoptions
        );

        $msoptions = self::fetch_options_matchselect();
        $mform->addElement(
            'select',
            'msoptions',
            get_string('msoptions', constants::M_COMPONENT),
            $msoptions,
            $config->msoptions
        );

        $sgoptions = self::fetch_options_spacegame();
        $mform->addElement(
            'select',
            'sgoptions',
            get_string('sgoptions', constants::M_COMPONENT),
            $sgoptions,
            $config->sgoptions
        );

        $scoptions = self::fetch_options_speechcards();
        $mform->addElement(
            'select',
            'scoptions',
            get_string('scoptions', constants::M_COMPONENT),
            $scoptions,
            $config->scoptions
        );

        $scatteroptions = self::fetch_options_scatter();
        $mform->addElement(
            'select',
            'scatteroptions',
            get_string('scatteroptions', constants::M_COMPONENT),
            $scatteroptions,
            $config->scatteroptions
        );

        // show activity open closes
        $dateoptions = ['optional' => true];
        $name = 'activityopenscloses';
        $label = get_string($name, 'wordcards');
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, false);
        // -----------------------------------------------------------------------------

        $name = 'viewstart';
        $label = get_string($name, "wordcards");
        $mform->addElement('date_time_selector', $name, $label, $dateoptions);
        $mform->addHelpButton($name, $name, constants::M_COMPONENT);

        $name = 'viewend';
        $label = get_string($name, "wordcards");
        $mform->addElement('date_time_selector', $name, $label, $dateoptions);
        $mform->addHelpButton($name, $name, constants::M_COMPONENT);
    } //end of add_mform_elements

    public static function pack_freemode_options($module)
    {

        $freemodeactivities = constants::FREEMODE_ACTIVITIES;
        $freemodeoptions = new \stdClass();
        $selectedactivities = [];
        foreach ($freemodeactivities as $activity) {
            if (isset($module->{'freemode_' . $activity}) && $module->{'freemode_' . $activity} == 1) {
                $selectedactivities[] = $activity;
            }
        }
        $freemodeoptions->activities = $selectedactivities;
        $jsondata = json_encode($freemodeoptions);
        return $jsondata;
    }

    public static function unpack_freemode_options($data)
    {

        if (isset($data['freemodeoptions']) && self::is_json($data['freemodeoptions'])) {
            // first uncheck all the activity boxes
            $freemodeactivities = constants::FREEMODE_ACTIVITIES;
            foreach ($freemodeactivities as $theactivity) {
                $data['freemode_' . $theactivity] = 0;
            }
            // then check the selected ones
            $freemodeoptions = json_decode($data['freemodeoptions']);
            foreach ($freemodeoptions->activities as $activity) {
                $data['freemode_' . $activity] = 1;
            }
            unset($data['freemodeoptions']);
        }
        return $data;
    }

    public static function get_master_options()
    {
        return [
            constants::M_PUSHMODE_NONE => get_string('pushmode_none', constants::M_COMPONENT),
            constants::M_PUSHMODE_MODULENAME => get_string('pushmode_modulename', constants::M_COMPONENT),
            constants::M_PUSHMODE_COURSE => get_string('pushmode_course', constants::M_COMPONENT),
            constants::M_PUSHMODE_SITE => get_string('pushmode_site', constants::M_COMPONENT)
        ];
    }

    // What multi-attempt grading approach
    public static function get_grade_options()
    {
        return [
            constants::M_GRADELATEST => get_string("gradelatest", constants::M_COMPONENT),
            constants::M_GRADEHIGHEST => get_string("gradehighest", constants::M_COMPONENT),
        ];
    }

    public static function save_newterm(
        $modid,
        $term,
        $definition,
        $translations,
        $sourcedef,
        $modelsentence,
        $modelsentencetranslations = '',
        $sentenceedited = false
    ) {

        global $DB;
        $mod = \mod_wordcards_module::get_by_modid($modid);

        // A word set holding two senses of the same word makes the practice activities nonsensical,
        // e.g. two identical options of which only one counts as correct. So add a word only once.
        if (self::term_exists($modid, $term)) {
            return false;
        }

        $insertdata = new \stdClass();
        $insertdata->modid = $modid;
        $insertdata->term = self::super_trim($term);
        $insertdata->definition = self::super_trim($definition);
        $insertdata->translations = self::super_trim($translations);
        $insertdata->sourcedef = self::super_trim($sourcedef);
        $insertdata->model_sentence = self::super_trim($modelsentence);
        // The dictionary only carries these once the sentence filling task has reached that sense,
        // so a word looked up today often arrives without them. Store what came, if anything.
        $insertdata->model_sentence_translations = self::super_trim($modelsentencetranslations);
        $insertdata->ttsvoice = self::fetch_auto_voice($mod->get_mod()->ttslanguage);
        $ret = $DB->insert_record(constants::M_TERMSTABLE, $insertdata);
        if (!$ret) {
            return $ret;
        }

        // Where the site's AI may be used, it fills in the languages the dictionary had no word for,
        // and makes an example sentence when there is none. For a sentence of the teacher's own it
        // also does the translating the Poodll server would otherwise do, below.
        $insertdata->id = $ret;
        $aiqueued = \mod_wordcards\local\ai\completer::queue_if_needed($insertdata, $mod, $sentenceedited);

        if (!empty($insertdata->model_sentence)) {
            $DB->update_record('wordcards', ['id' => $modid, 'hashisold' => 1]);

            if (empty($insertdata->model_sentence_translations)) {
                if ($sentenceedited) {
                    // This sentence is the teacher's own, so no dictionary sense holds it and
                    // looking it up would find nothing however long we waited. It has to be
                    // translated on its own, unless the site's AI is doing that already.
                    if (!$aiqueued) {
                        \mod_wordcards\task\translate_custom_sentence::queue_for_term($ret);
                    }
                } else {
                    // The dictionary makes these in a task of its own, so a word new to it arrives
                    // before they exist. Ask to come back for them tomorrow rather than leaving
                    // the card short for good. Queueing is deduplicated, so adding twenty words in
                    // a row leaves one task.
                    \mod_wordcards\task\sync_sentence_translations::queue_for_module($modid);
                }
            }
        }
        return $ret;
    }

    /**
     * Is this word already in the word set? Case is ignored, and deleted terms do not count.
     *
     * @param int $modid the wordcards instance id
     * @param string $term the word
     * @return bool
     */
    public static function term_exists($modid, $term)
    {
        global $DB;
        $select = 'modid = :modid AND deleted = 0 AND ' . $DB->sql_equal('term', ':term', false);
        return $DB->record_exists_select(
            constants::M_TERMSTABLE,
            $select,
            ['modid' => $modid, 'term' => self::super_trim($term)]
        );
    }

    /**
     * Which definitions languages can a dictionary lookup actually return, for a given source
     * language?
     *
     * All of them, whatever the source language. One the ESL Apps dictionary covers resolves
     * against it, and the AI adds the extras on top. Any other is looked up against English (see
     * dictionary_target_langs()), and the AI translates the English meaning into the rest.
     *
     * @param string $sourcelang short code of the language being taught
     * @return array of allowed short language codes
     */
    public static function get_lookup_deflangs($sourcelang) {
        return array_merge(constants::M_RSDIC_LANGS, constants::M_AIDEF_LANGS);
    }

    /**
     * The target languages to send the dictionary for a lookup.
     *
     * A source language the ESL Apps dictionary does not cover, German say, is looked up in the MS
     * dictionary, which only pairs languages with English: asked for German to French it finds
     * nothing at all. Asked for German to English it finds the word, and the AI then fills in
     * every other language, French included. So for those languages always ask for English, and
     * read the definitions language from what comes back.
     *
     * @param string $sourcelang the language of the words, as the dictionary knows it
     * @param string $targetlangs comma separated
     * @return string comma separated
     */
    public static function dictionary_target_langs($sourcelang, $targetlangs) {
        if (in_array($sourcelang, constants::M_RSDIC_LANGS)) {
            return $targetlangs;
        }
        return 'en';
    }

    /**
     * Build the definitions language list.
     *
     * @param string $selected the language to mark as selected
     * @param bool $other whether to offer the "Other" option
     * @param string|bool $sourcelang when set, restrict the list to languages a lookup can
     *        actually return for that source language. Pass it for the Word Wizard, where the
     *        choice drives a dictionary lookup; leave it off for the student language chooser,
     *        which only reads translations already stored on the term.
     * @return array
     */
    public static function get_rcdic_langs($selected = 'en', $other = true, $sourcelang = false)
    {

        $langdefs = [];
        $langdefs[] = ['code' => 'ar', 'name' => self::get_lang_name('ar')];
        // $langdefs[] = ['code'=>'de','name'=>self::get_lang_name('de')];
        $langdefs[] = ['code' => 'en', 'name' => self::get_lang_name('en')];
        $langdefs[] = ['code' => 'es', 'name' => self::get_lang_name('es')];
        $langdefs[] = ['code' => 'fr', 'name' => self::get_lang_name('fr')];
        $langdefs[] = ['code' => 'id', 'name' => self::get_lang_name('id')];
        $langdefs[] = ['code' => 'ja', 'name' => self::get_lang_name('ja')];
        $langdefs[] = ['code' => 'ko', 'name' => self::get_lang_name('ko')];
        $langdefs[] = ['code' => 'pt', 'name' => self::get_lang_name('pt')];
        $langdefs[] = ['code' => 'rus', 'name' => self::get_lang_name('ru')];
        $langdefs[] = ['code' => 'th', 'name' => self::get_lang_name('th')];
        $langdefs[] = ['code' => 'vi', 'name' => self::get_lang_name('vi')];
        $langdefs[] = ['code' => 'zh', 'name' => self::get_lang_name('zh')];
        $langdefs[] = ['code' => 'zh_tw', 'name' => self::get_lang_name('zh_tw')];

        // add ms dictionary languages
        $langdefs = self::get_msdic_langs($langdefs);

        // These have no dictionary coverage at all - the AI translates them - so they are not
        // part of the msdic list above, but a student can still read definitions in them.
        $langdefs[] = ['code' => 'so', 'name' => 'Somali'];
        $langdefs[] = ['code' => 'ti', 'name' => 'Tigrinya'];

        // Drop anything a lookup could not actually resolve for this source language.
        if ($sourcelang !== false) {
            $allowed = self::get_lookup_deflangs($sourcelang);
            $langdefs = array_values(array_filter($langdefs, function ($langdef) use ($allowed) {
                return in_array($langdef['code'], $allowed);
            }));
        }

        // Sort by display name. The list is assembled in several blocks - the ESL Apps dictionary
        // languages, then the MS dictionary ones, then the AI only ones - so without this the
        // alphabet restarts partway down the dropdown. Sort before "Other" is added, so that stays
        // at the bottom where it belongs, and reindex because the selection loop below counts from 0.
        \core_collator::asort_array_of_arrays_by_key($langdefs, 'name');
        $langdefs = array_values($langdefs);

        if ($other) {
            $langdefs[] = ['code' => constants::M_DEFLANG_OTHER, 'name' => self::get_lang_name(constants::M_DEFLANG_OTHER)];
        }
        $defaultset = false;
        for ($i = 0; $i < count($langdefs); $i++) {
            if ($langdefs[$i]['code'] == $selected) {
                $langdefs[$i]['selected'] = true;
                $defaultset = true;
                break;
            }
        }
        if (!$defaultset) {
            // Fall back to English, not to whatever happens to sit at a fixed index - the list is
            // shorter when it has been filtered, and "Other" must never become the default.
            $fallback = 0;
            for ($i = 0; $i < count($langdefs); $i++) {
                if ($langdefs[$i]['code'] == 'en') {
                    $fallback = $i;
                    break;
                }
            }
            $langdefs[$fallback]['selected'] = true;
        }
        return $langdefs;
    }

    // in most cases the rcdic lang code is two letters, but for russian it is rus and for Chinese there is a zh_tw
    // but we dont have an aws zh_tw so we use zh
    public static function fetch_rcdic_lang($ttslang)
    {
        $langcode = self::fetch_short_lang($ttslang);
        if ($langcode == 'ru') {
            $langcode = 'rus';
        }
        return $langcode;
    }

    public static function get_msdic_langs($langdefs)
    {
        // $langdefs = [];
        $langdefs[] = ['code' => 'af', 'name' => 'Afrikaans'];
        $langdefs[] = ['code' => 'bn', 'name' => 'Bangla'];
        $langdefs[] = ['code' => 'bs', 'name' => 'Bosnian'];
        $langdefs[] = ['code' => 'bg', 'name' => 'Bulgarian'];
        $langdefs[] = ['code' => 'ca', 'name' => 'Catalan'];
        $langdefs[] = ['code' => 'hr', 'name' => 'Croatian'];
        $langdefs[] = ['code' => 'cs', 'name' => 'Czech'];
        $langdefs[] = ['code' => 'da', 'name' => 'Danish'];
        $langdefs[] = ['code' => 'nl', 'name' => 'Dutch'];
        $langdefs[] = ['code' => 'fi', 'name' => 'Finnish'];
        $langdefs[] = ['code' => 'de', 'name' => 'German'];
        $langdefs[] = ['code' => 'el', 'name' => 'Greek'];
        $langdefs[] = ['code' => 'ht', 'name' => 'Haitian Creole'];
        $langdefs[] = ['code' => 'he', 'name' => 'Hebrew'];
        $langdefs[] = ['code' => 'hi', 'name' => 'Hindi'];
        $langdefs[] = ['code' => 'hu', 'name' => 'Hungarian'];
        $langdefs[] = ['code' => 'is', 'name' => 'Icelandic'];
        $langdefs[] = ['code' => 'it', 'name' => 'Italian'];
        $langdefs[] = ['code' => 'lv', 'name' => 'Latvian'];
        $langdefs[] = ['code' => 'lt', 'name' => 'Lithuanian'];
        $langdefs[] = ['code' => 'ms', 'name' => 'Malay'];
        $langdefs[] = ['code' => 'mt', 'name' => 'Maltese'];
        $langdefs[] = ['code' => 'nb', 'name' => 'Norwegian'];
        $langdefs[] = ['code' => 'fa', 'name' => 'Persian'];
        $langdefs[] = ['code' => 'pl', 'name' => 'Polish'];
        $langdefs[] = ['code' => 'ro', 'name' => 'Romanian'];
        // No Serbian here on purpose. It is not one of the languages the AI translates into
        // (local_cpapi's M_EXTRALANGS), so it could only ever resolve to "No translation available".
        $langdefs[] = ['code' => 'sk', 'name' => 'Slovak'];
        $langdefs[] = ['code' => 'sl', 'name' => 'Slovenian'];
        $langdefs[] = ['code' => 'sw', 'name' => 'Swahili'];
        $langdefs[] = ['code' => 'sv', 'name' => 'Swedish'];
        $langdefs[] = ['code' => 'ta', 'name' => 'Tamil'];
        $langdefs[] = ['code' => 'tr', 'name' => 'Turkish'];
        $langdefs[] = ['code' => 'uk', 'name' => 'Ukrainian'];
        $langdefs[] = ['code' => 'ur', 'name' => 'Urdu'];
        $langdefs[] = ['code' => 'cy', 'name' => 'Welsh'];
        return $langdefs;
    }

    /**
     * The locale code to store in the native language preference for a definitions language.
     *
     * @param string $deflang a definitions language code, e.g. ja, rus or zh_tw
     * @return string the locale code, e.g. ja-JP, or '' if the language is not one we know
     */
    public static function deflang_to_locale($deflang) {
        return constants::M_DEFLANG_LOCALES[$deflang] ?? '';
    }

    /**
     * The definitions language for a locale code from the native language preference.
     *
     * The preference is shared with mod_minilesson, which offers more locales than there are
     * definitions languages, so several locales map to one language (en-GB and en-US are both en)
     * and some map to none at all.
     *
     * @param string $locale a locale code, e.g. ja-JP or zh-TW
     * @return string the definitions language code, or '' if there is no matching one
     */
    public static function locale_to_deflang($locale) {
        $locale = trim((string) $locale);
        if ($locale === '') {
            return '';
        }
        $deflang = array_search($locale, constants::M_DEFLANG_LOCALES, true);
        if ($deflang !== false) {
            return $deflang;
        }
        // A definitions language code is accepted as it is.
        if (isset(constants::M_DEFLANG_LOCALES[$locale])) {
            return $locale;
        }
        $parts = explode('-', strtolower($locale));
        if ($parts[0] === 'zh' && in_array(end($parts), ['tw', 'hk', 'mo', 'hant'])) {
            return 'zh_tw';
        }
        $aliases = ['ru' => 'rus', 'no' => 'nb', 'nn' => 'nb', 'iw' => 'he'];
        $base = $aliases[$parts[0]] ?? $parts[0];
        return isset(constants::M_DEFLANG_LOCALES[$base]) ? $base : '';
    }

    /**
     * The definitions language the user chose as their native language.
     *
     * @param int|null $userid the user, or null for the current user
     * @return string the definitions language code, or '' if they have not chosen one we can show
     */
    public static function get_user_deflang($userid = null) {
        return self::locale_to_deflang(get_user_preferences(constants::NATIVELANG_PREF, '', $userid));
    }

    public static function get_youglish_config($ttslang)
    {

        $langs = [
            constants::M_LANG_ARAE => ['lang' => 'Arabic', 'accent' => 'eg'],
            constants::M_LANG_ARSA => ['lang' => 'Arabic', 'accent' => 'sa'],
            constants::M_LANG_DEDE => ['lang' => 'German', 'accent' => false],
            constants::M_LANG_DECH => ['lang' => 'German', 'accent' => false],
            constants::M_LANG_DEAT => ['lang' => 'German', 'accent' => false],
            constants::M_LANG_ENUS => ['lang' => 'English', 'accent' => 'us'],
            constants::M_LANG_ENGB => ['lang' => 'English', 'accent' => 'uk'],
            constants::M_LANG_ENAU => ['lang' => 'English', 'accent' => 'aus'],
            constants::M_LANG_ENIN => ['lang' => 'English', 'accent' => 'uk'],
            constants::M_LANG_ENIE => ['lang' => 'English', 'accent' => 'ie'],
            constants::M_LANG_ENWL => ['lang' => 'English', 'accent' => 'uk'],
            constants::M_LANG_ENAB => ['lang' => 'English', 'accent' => 'sco'],
            constants::M_LANG_ESUS => ['lang' => 'Spanish', 'accent' => 'la'],
            constants::M_LANG_ESES => ['lang' => 'Spanish', 'accent' => 'es'],
            constants::M_LANG_FAIR => ['lang' => false, 'accent' => false],
            constants::M_LANG_FILPH => ['lang' => false, 'accent' => false],
            constants::M_LANG_FRCA => ['lang' => 'French', 'accent' => 'qc'],
            constants::M_LANG_FRFR => ['lang' => 'French', 'accent' => 'fr'],
            constants::M_LANG_HIIN => ['lang' => false, 'accent' => false],
            constants::M_LANG_HEIL => ['lang' => 'Hebrew', 'accent' => false],
            constants::M_LANG_IDID => ['lang' => false, 'accent' => false],
            constants::M_LANG_ITIT => ['lang' => 'Italian', 'accent' => false],
            constants::M_LANG_JAJP => ['lang' => 'Japanese', 'accent' => false],
            constants::M_LANG_KOKR => ['lang' => 'Korean', 'accent' => false],
            constants::M_LANG_MSMY => ['lang' => false, 'accent' => false],
            constants::M_LANG_NLNL => ['lang' => 'Dutch', 'accent' => 'nl'],
            constants::M_LANG_NLBE => ['lang' => 'Dutch', 'accent' => 'be'],
            constants::M_LANG_PTBR => ['lang' => 'Portuguese', 'accent' => 'br'],
            constants::M_LANG_PTPT => ['lang' => 'Portuguese', 'accent' => 'pt'],
            constants::M_LANG_RURU => ['lang' => 'Russian', 'accent' => false],
            constants::M_LANG_TAIN => ['lang' => false, 'accent' => false],
            constants::M_LANG_TEIN => ['lang' => false, 'accent' => false],
            constants::M_LANG_TRTR => ['lang' => 'Turkish', 'accent' => false],
            constants::M_LANG_ZHCN => ['lang' => 'Chinese', 'accent' => 'cn'],
            constants::M_LANG_NONO => ['lang' => false, 'accent' => false],
                // constants::M_LANG_NBNO => ['lang'=>false,'accent'=>false],
            constants::M_LANG_PLPL => ['lang' => 'Polish', 'accent' => false],
            constants::M_LANG_RORO => ['lang' => false, 'accent' => false],
            constants::M_LANG_SVSE => ['lang' => 'Swedish', 'accent' => false],
            constants::M_LANG_UKUA => ['lang' => 'Ukrainian', 'accent' => false],
            constants::M_LANG_EUES => ['lang' => false, 'accent' => false],
            constants::M_LANG_FIFI => ['lang' => false, 'accent' => false],
            constants::M_LANG_HUHU => ['lang' => false, 'accent' => false],
        ];

        if (array_key_exists($ttslang, $langs)) {
            $youglish = $langs[$ttslang];
            $youglish['token'] = self::fetch_youglish_token();
        } else {
            $youglish = ['lang' => false, 'accent' => false, 'token' => false];
        }
        return $youglish;
    }

    public static function get_lang_name($fulllangcode)
    {
        if (mb_strlen($fulllangcode) > 2) {
            $shortlangcode = mb_substr($fulllangcode, 0, 2);
        } else {
            $shortlangcode = $fulllangcode;
        }

        switch ($shortlangcode) {
            case 'ar':
                return 'Arabic';
            case 'en':
                return 'English';
            case 'es':
                return 'Spanish';
            case 'fr':
                return 'French';
            case 'id':
                return 'Indonesian';
            case 'ja':
                return 'Japanese';
            case 'ko':
                return 'Korean';
            case 'pt':
                return 'Portuguese';
            case 'rus':
                return 'Russian';
            case 'ru':
                return 'Russian';
            case 'th':
                return 'Thai';
            case 'tr':
                return 'Turkish';
            case 'vi':
                return 'Vietnamese';
            case 'zh':
                return $fulllangcode == "zh_tw" ? 'Chinese (Traditional)' : 'Chinese (Simplified)';
            case constants::M_DEFLANG_OTHER:
                return get_string('deflang_other', constants::M_COMPONENT);
        }
    }

    public static function update_deflanguage($mod)
    {
        global $DB;
        $terms = $DB->get_records(constants::M_TERMSTABLE, ['modid' => $mod->get_mod()->id]);
        if (!$terms) {
            return;
        }
        // if the definitions language is other, we can not translate it
        if ($mod->get_mod()->deflanguage == constants::M_DEFLANG_OTHER) {
            return;
        }
        foreach ($terms as $term) {
            if (empty($term->translations)) {
                continue;
            }
            if (!self::is_json($term->translations)) {
                continue;
            }
            $translations = json_decode($term->translations);
            // english is a special case, lets support it
            // Terms the Word Wizard added before 1.3.92 have no source definition, and an empty one
            // must not blank out the definition the term already has.
            if ($mod->get_mod()->deflanguage == 'en' && !empty($term->sourcedef)) {
                $translations->en = $term->sourcedef;
            }
            if (
                !empty($translations) &&
                isset($translations->{$mod->get_mod()->deflanguage})
            ) {
                if (isset($translations->{$mod->get_mod()->deflanguage}->text)) {
                    // lexicala
                    $newdef = $translations->{$mod->get_mod()->deflanguage}->text;
                    if (is_array($newdef)) {
                        // something is wrong here, we cant really trust the data
                        continue;
                    }
                } else {
                    // r and c db
                    $newdef = $translations->{$mod->get_mod()->deflanguage};
                }
                $DB->update_record(constants::M_TERMSTABLE, ['id' => $term->id, 'definition' => $newdef]);
            }
        }
    }

    // can speak neural?
    public static function can_speak_neural($voice, $region)
    {

        // check if the region is supported
        switch ($region) {
            case "useast1":
            case "tokyo":
            case "sydney":
            case "dublin":
            case "ottawa":
            case "frankfurt":
            case "london":
            case "singapore":
                // ok
                break;
            default:
                return false;
        }

        // check if the voice is supported
        if (in_array($voice, constants::M_NEURALVOICES)) {
            return true;
        } else {
            return false;
        }
    }

    public static function prepare_usercourseprogress_data($courseid)
    {
        global $DB, $USER;

        // Data defaults to zeros
        $data = [
            'termslearned' => 0,
            'termstolearn' => 0,
            'totalterms' => 0,
            'activitiescomplete' => 0,
            'totalactivities' => 0,
            'recentwordslearned' => [],
            'recentwordsunlearned' => [],
            'continueactivity' => null,
            'continueactivityname' => null,
        ];

        //get all wordcards in course
        $wordcardsids = $DB->get_fieldset_select(constants::M_TABLE, 'id', 'course = ?', array($courseid));
        if ($wordcardsids === false || count($wordcardsids) == 0) {
            // No wordcards in course
            return $data;
        }
        list($wordcardswhere, $allparams) = $DB->get_in_or_equal($wordcardsids);

        //get total terms and learned totals
        $countsql = "SELECT COUNT(t.id) FROM {wordcards_terms} t
                     INNER JOIN {wordcards} m
                     ON t.modid = m.id
                     WHERE m.course = ? 
                     AND t.deleted = 0";
        $totalterms = $DB->count_records_sql($countsql, [$courseid]);

        $allsql = "SELECT COUNT((CASE WHEN a.successcount >=  m.learnpoint  THEN 1 END)) as termslearned, SUM(a.selfclaim) as selfclaimed, $totalterms as totalterms 
                  FROM {wordcards_associations} a
                  INNER JOIN {wordcards_terms} t
                  INNER JOIN {wordcards} m
                    ON a.termid = t.id
                    AND t.modid = m.id     
                    WHERE t.modid $wordcardswhere
                    AND t.deleted = 0
                    AND a.userid = ?";

        $allparams = array_merge($allparams, [$USER->id]);
        $alldata = $DB->get_record_sql($allsql, $allparams);
        if ($alldata) {
            $data['termslearned'] = $alldata->termslearned - $alldata->selfclaimed;
            $data['termstolearn'] = $alldata->totalterms - $alldata->termslearned;
            $data['totalterms'] = $alldata->totalterms - $alldata->selfclaimed;
        }

        //Get count of wordcards modules completed by user
        $modinfo = get_fast_modinfo($courseid, $USER->id);
        $completioninfo = new \completion_info($modinfo->get_course());
        $nextactivity = null;
        foreach($modinfo->cms as $cm) {

            //If it is not wordcards we are not interested
            if($cm->modname != constants::M_MODNAME) {
                continue;
            }

            // Always ignore activities that have been deleted.
            if (!empty($cm->deletioninprogress)) {
                continue;
            }

            // Check whether completion is enabled.
            $isenabled = $completioninfo->is_enabled($cm) != COMPLETION_TRACKING_NONE;
            if (!$isenabled) {
                continue;
            }
            $data['totalactivities']++;

            // Check whether activity is complete.
            $loadwholecourse = true;
            $modcompletiondata = $completioninfo->get_data($cm, $loadwholecourse, $modinfo->get_user_id());
            $iscompleted = $modcompletiondata->completionstate == COMPLETION_COMPLETE || $modcompletiondata->completionstate == COMPLETION_COMPLETE_PASS;
            if ($iscompleted) {
                $data['activitiescomplete']++;
            }elseif($nextactivity === null) {
                $nextactivity = $cm;
                $data['continueactivity'] = $cm->get_url()->out(false);
                $data['continueactivityname'] = $cm->get_formatted_name();
            }
        }

        //get recently learned words
        $recentlearnedsql = "SELECT t.term 
                  FROM {wordcards_associations} a
                  INNER JOIN {wordcards_terms} t
                  INNER JOIN {wordcards} m
                    ON a.termid = t.id
                    AND t.modid = m.id     
                    WHERE t.modid $wordcardswhere
                    AND a.successcount >=  m.learnpoint
                    AND a.selfclaim = 0    
                    AND t.deleted = 0
                    AND a.userid = ?
                    ORDER BY a.lastsuccess DESC";
        $records = $DB->get_records_sql($recentlearnedsql, $allparams, 0, 5);
        // Extract terms from the records
        $data['recentwordslearned'] = [];
        if ($records) {
            foreach ($records as $record) {
                $data['recentwordslearned'][] = $record->term;
            }
        }

        //get recent unlearned words
        $recentunlearnedsql = "SELECT t.term 
                  FROM {wordcards_associations} a
                  INNER JOIN {wordcards_terms} t
                  INNER JOIN {wordcards} m
                    ON a.termid = t.id
                    AND t.modid = m.id     
                    WHERE t.modid $wordcardswhere
                    AND a.successcount <  m.learnpoint
                    AND a.selfclaim = 0 
                    AND t.deleted = 0
                    AND a.userid = ?
                    ORDER BY CASE 
                        WHEN a.lastsuccess > a.lastfail 
                        THEN a.lastsuccess
                        ELSE a.lastfail
                    END DESC";
        $records = $DB->get_records_sql($recentunlearnedsql, $allparams, 0, 5);
        // Extract terms from the records
        $data['recentwordsunlearned'] = [];
        if ($records) {
            foreach ($records as $record) {
                $data['recentwordsunlearned'][] = $record->term;
            }
        }

        return $data;
    }

    // Prepare the data for import
    // a row will look like this: term|definition|voice|modelsentence
    public static function prepare_import_data_row($rowdata, $delimiter, $mod)
    {
        $trimchars = " \t\n\r\0\x0B";
        // we limit at 4 so any commas in the model answer will not be split on
        $cols = explode($delimiter, $rowdata, 4);
        if (count($cols) >= 2 && !empty($cols[0]) && !empty($cols[1])) {
            $insertdata = new \stdClass();
            $insertdata->modid = $mod->get_mod()->id;
            $insertdata->term = self::super_trim($cols[0], $trimchars);
            $insertdata->definition = self::super_trim($cols[1], $trimchars);
            // voices
            $voices = self::get_tts_voices($mod->get_mod()->ttslanguage);
            $insertdata->ttsvoice = '';
            if (!empty($cols[2])) {
                $thevoice = self::super_trim($cols[2], $trimchars);
                if (in_array($thevoice, $voices) && $thevoice != 'auto') {
                    $voice = array_search($thevoice, $voices);
                    $insertdata->ttsvoice = $voice;
                }
            }
            if (empty($insertdata->ttsvoice)) {
                $insertdata->ttsvoice = self::fetch_auto_voice($mod->get_mod()->ttslanguage);
            }

            // model sentence
            if (!empty($cols[3])) {
                $insertdata->model_sentence = self::super_trim($cols[3], $trimchars);
            }
            return $insertdata;
        } else {
            return false;
        }//end of if cols ok
    }

    public static function fetch_glossaries_list($courseid)
    {
        global $DB;
        $glossaries = $DB->get_records(constants::M_GLOSSARYTABLE, ['course' => $courseid]);
        $glossarylist = [];
        foreach ($glossaries as $glossary) {
            $glossarylist[$glossary->id] = $glossary->name;
        }
        return $glossarylist;
    }

    /**
     * Check if AI Placement HTML editor action is available for the context.
     *
     * @param \context $context The context.
     * @param string $actionname The name of the action.
     * @param string $actionclass The class name of the action.
     * @return bool True if the action is available, false otherwise.
     */
    public static function is_ai_placement_action_available($context, $actionname, $actionclass)
    {
        if (!class_exists('\core_ai\manager')) {
            return false;
        }
        [$plugintype, $pluginname] = explode('_', \core_component::normalize_componentname('aiplacement_poodll'), 2);
        $manager = \core_plugin_manager::resolve_plugininfo_class($plugintype);

        if ($manager::is_plugin_enabled($pluginname)) {
            if (
                has_capability("aiplacement/poodll:{$actionname}", $context)
                && \core_ai\manager::is_action_available($actionclass)
                && \core_ai\manager::is_action_enabled('aiplacement_poodll', $actionclass)
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * array_key_last polyfill
     *
     * @param mixed $arr
     * @return int|string|null
     */
    public static function array_key_last($arr) {
        if (function_exists('array_key_last')) {
            return array_key_last($arr);
        }
        if (!empty($arr)) {
            return key(array_slice($arr, -1, 1, true));
        }
        return null;
    }

    public static function super_trim($str)
    {
        if ($str == null) {
            return '';
        } else {
            $str = trim($str);
            return $str;
        }
    }

}
