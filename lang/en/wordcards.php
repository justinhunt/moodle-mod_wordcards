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
 * Displays information about the wordcards in the course.
 *
 * @package    mod_wordcards
 * @author     Frédéric Massart - FMCorz.net
 * @copyright  2016 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activitycompleted'] = 'Activity completed';
// $string['completedmsg'] = 'Completed message';
// $string['completedmsg_help'] = 'This is the message displayed on the final screen of the activity when the student complete the last practice.';
$string['completionwhenfinish'] = 'The student has finished the activity.';
$string['completionwhenfinishdesc'] = 'Complete all the activity steps.';
$string['completionwhenlearned'] = 'The student has learned all the words.';
$string['completionwhenlearneddesc'] = 'Learn all the words.';
$string['completiondetail:finish'] = 'Finish all steps in the activity';
$string['completiondetail:learned'] = 'Learn all {$a} words';
$string['congrats'] = 'Congratulations!';
$string['definition'] = 'Definition';
$string['shortdefinition'] = 'Def:';
$string['definition_help'] = 'Enter definition of the term(word/phrase) here. It should be short but still tell the student what the term means.';
// $string['definitions'] = 'Definitions';
$string['deleteallentries'] = 'Delete all user attempts and stats (keep the terms/definitions)';
$string['deleteterm'] = 'Delete term \'{$a}\'';
$string['delimiter'] = 'Delimiter Character';
$string['delim_tab'] = 'tab';
$string['delim_comma'] = 'comma';
$string['delim_pipe'] = 'pipe';
$string['description'] = 'Description';
$string['editterm'] = 'Edit term \'{$a}\'';
$string['finishscatterin'] = '<h4 style="text-align: center;">Congratulations!</h4><br><br><p style="text-align: center;">Your score is [[totalgrade]]%</p>';
$string['wordcards:addinstance'] = 'Add an instance';
$string['wordcards:view'] = 'View the module';
$string['wordcards:viewreports'] = 'View reports';
$string['wordcards:manageattempts'] = 'Manage Attempts';
$string['wordcards:manage'] = 'Manage';
$string['wordcards:export'] = 'Export Wordcards';
$string['wordcards:push'] = 'Push settings from one instance to others';
$string['wordcards:useai'] = 'Use the site AI to fill in missing translations';
$string['reviewactivity'] = 'Review';

$string['privacy:metadata:attemptid'] = 'The unique identifier of a users Wordcards attempt.';
$string['privacy:metadata:wordcardsid'] = 'The unique identifier of a Wordcards activity instance.';
$string['privacy:metadata:userid'] = 'The user id for the Wordcards user';
$string['privacy:metadata:grade1'] = 'The score for the attempt on step 1 ';
$string['privacy:metadata:grade2'] = 'The score for the attempt on step 2 ';
$string['privacy:metadata:grade3'] = 'The score for the attempt on step 3 ';
$string['privacy:metadata:grade4'] = 'The score for the attempt on step 4 ';
$string['privacy:metadata:grade5'] = 'The score for the attempt on step 5 ';
$string['privacy:metadata:totalgrade'] = 'The total score for the attempt';
$string['privacy:metadata:timecreated'] = 'The time that the record was created';
$string['privacy:metadata:timemodified'] = 'The last time the record was modified';
$string['privacy:metadata:attempttable'] = 'Stores the scores and other user data associated with a WordCards attempt.';
$string['privacy:metadata:seentable'] = 'Stores a record of WordCards words the user has commenced learning.';
$string['privacy:metadata:associationstable'] = 'Stores a record of failed or successful attempts to associate words with their definitions.';
$string['privacy:metadata:mywordstable'] = 'Stores a record of WordCards words the user has selected for their personal learning list.';
$string['privacy:metadata'] = 'The Poodll Wordcards plugin does store personal data.';
$string['privacy:metadata:modid'] = 'The unique identifier of a Poodll Wordcards activity instance.';
$string['privacy:metadata:termid'] = 'The unique identifier of a Poodll Wordcards word.';
$string['privacy:metadata:lastfail'] = 'The last time the user failed to associate a specific Poodll Wordcards word correctly.';
$string['privacy:metadata:lastsuccess'] = 'The last time the user succcessfully associated a specific Poodll Wordcards word correctly.';
$string['privacy:metadata:failcount'] = 'The total number of times the user failed to associate a specific Poodll Wordcards word correctly.';
$string['privacy:metadata:successcount'] = 'The total number of times the user successfully associated a specific Poodll Wordcards word correctly.';
$string['privacy:metadata:deflangpref'] = 'The user\'s native language, used to choose the language of the definitions in Poodll WordCards. It is shared with Poodll MiniLesson.';


// $string['reviewactivityfinished'] = 'You finished the review session in {$a->seconds} seconds.';

$string['gotit'] = 'Got it';
$string['import'] = 'Import';
$string['importdata'] = 'Import Data';
$string['importresults'] = 'Successfully imported {$a->imported} rows. {$a->failed} rows failed.';
$string['introduction'] = 'Introduction';
// $string['learnactivityfinished'] = 'You finished the practice session in {$a->seconds} seconds.';
// $string['finishedstepmsg'] = 'Finished message';
// $string['finishedstepmsg_help'] = 'This is the message displayed when you end a practice session.';
$string['step1termcount'] = 'Step 1 word set size';
$string['step2termcount'] = 'Step 2 word set size';
$string['step3termcount'] = 'Step 3 word set size';
$string['step4termcount'] = 'Step 4 word set size';
$string['step5termcount'] = 'Step 5 word set size';
$string['loading'] = 'Loading';
$string['learnactivity'] = 'New Words';
$string['markasseen'] = 'Mark as seen';
$string['modulename'] = 'Poodll Wordcards';
$string['modulename_help'] = 'Poodll Wordcards allows teachers to assigns lists of words for students to learn. Using the "steps" or "free" modes students practice with the words until Poodll thinks the words have been learned. Some of the features of the activity include:
    
* AI powered dictionary (image and definitions)
    
* Tracking of words learnt per student
    
* Audio by AI or manual upload
    
* 6 Word practice activities
    
* Integrated word review';
$string['modulenameplural'] = 'Poodll Wordcards';
$string['name'] = 'Name';
$string['nodefinitions'] = 'No words were added yet.';
$string['noteaboutseenforteachers'] = 'Note: Teachers\' seen status are not saved.';
$string['pluginadministration'] = 'Wordcards administration';
$string['pluginname'] = 'Poodll Wordcards';
$string['reallydeleteterm'] = 'Are you sure you want to delete the term \'{$a}\'?';
$string['removeuserdata'] = 'Remove Wordcards user data';
// $string['setup'] = 'Setup';
$string['managewords'] = 'Manage Words';
// $string['skipreview'] = 'Hide first review session';
// $string['skipreview_help'] = 'Hide the review session of this specific activity if no wordcards activities have been completed in this course.';
$string['tabdefinitions'] = 'Start';
$string['tabmanagewords'] = 'Words Admin';
$string['tabimport'] = 'Import';
$string['term'] = 'Term';
$string['term_help'] = 'Enter the word or phrase to be learned here.';
$string['termadded'] = 'The term \'{$a}\' has been added.';
$string['termdeleted'] = 'The term has been deleted.';
$string['termnotseen'] = 'Term not seen';
$string['termsaved'] = 'The term \'{$a}\' has been saved.';
$string['termseen'] = 'Term seen';

$string['step1practicetype'] = 'Step 1 activity';
$string['step2practicetype'] = 'Step 2 activity';
$string['step3practicetype'] = 'Step 3 activity';
$string['step4practicetype'] = 'Step 4 activity';
$string['step5practicetype'] = 'Step 5 activity';
$string['matchselect'] = 'Choose match';
$string['matchtype'] = 'Type match';
$string['dictation'] = 'Dictation';
$string['scatter'] = 'Scatter';
$string['speechcards'] = 'Speech Cards';


$string['apiuser'] = 'Poodll API User ';
$string['apiuser_details'] = 'The Poodll account username that authorises Poodll on this site.';
$string['apisecret'] = 'Poodll API Secret ';
$string['apisecret_details'] = 'The Poodll API secret. See <a href= "https://support.poodll.com/support/solutions/articles/19000083076-cloud-poodll-api-secret">here</a> for more details';
$string['useast1'] = 'US East';
$string['tokyo'] = 'Tokyo, Japan';
$string['sydney'] = 'Sydney, Australia';
$string['dublin'] = 'Dublin, Ireland';
$string['ottawa'] = 'Ottawa, Canada';
$string['frankfurt'] = 'Frankfurt, Germany';
$string['london'] = 'London, U.K';
$string['saopaulo'] = 'Sao Paulo, Brazil';
$string['mumbai'] = 'Mumbai, India';
$string['singapore'] = 'Singapore';
$string['bahrain'] = 'Bahrain';
$string['capetown'] = 'Capetown, South Africa';
$string['ningxia'] = 'Ningxia, China';
$string['forever'] = 'Never expire';

$string['en-us'] = 'English (US)';
$string['en-gb'] = 'English (GB)';
$string['en-au'] = 'English (AU)';
$string['en-in'] = 'English (IN)';
$string['en-nz'] = 'English (NZ)';
$string['en-za'] = 'English (ZA)';
$string['es-es'] = 'Spanish (ES)';
$string['es-us'] = 'Spanish (US)';
$string['fr-fr'] = 'French (FR.)';
$string['fr-ca'] = 'French (CA)';
$string['fil-ph'] = 'Filipino';
$string['ko-kr'] = 'Korean(KR)';
$string['pt-br'] = 'Portuguese (BR)';
$string['it-it'] = 'Italian(IT)';
$string['da-dk'] = 'Danish';
$string['de-de'] = 'German (DE)';
$string['de-at'] = 'German (AT)';
$string['de-ch'] = 'German (CH)';
$string['hi-in'] = 'Hindi (IN)';
$string['ko-kr'] = 'Korean';
$string['ar-ae'] = 'Arabic (Gulf)';
$string['ar-sa'] = 'Arabic (Modern Standard)';
$string['zh-cn'] = 'Chinese (Mandarin-Mainland)';
$string['nl-nl'] = 'Dutch (NL)';
$string['nl-be'] = 'Dutch (BE)';
$string['en-ie'] = 'English (Ireland)';
$string['en-wl'] = 'English (Wales)';
$string['en-ab'] = 'English (Scotland)';
$string['fa-ir'] = 'Farsi';
$string['he-il'] = 'Hebrew';
$string['id-id'] = 'Indonesian';
$string['ja-jp'] = 'Japanese';
$string['ms-my'] = 'Malay';
$string['pt-pt'] = 'Portuguese (PT)';
$string['ru-ru'] = 'Russian';
$string['ta-in'] = 'Tamil';
$string['te-in'] = 'Telugu';
$string['tr-tr'] = 'Turkish';
$string['mi-nz'] = 'Maori';
$string['bg-bg'] = 'Bulgarian'; // Bulgarian
$string['cs-cz'] = 'Czech'; // Czech
$string['el-gr'] = 'Greek'; // Greek
$string['et-ee'] = 'Estonian';
$string['hr-hr'] = 'Croatian'; // Croatian
$string['hu-hu'] = 'Hungarian'; // Hungarian
$string['lt-lt'] = 'Lithuanian'; // Lithuanian
$string['lv-lv'] = 'Latvian'; // Latvian
$string['sk-sk'] = 'Slovak'; // Slovak
$string['sl-si'] = 'Slovenian'; // Slovenian
$string['is-is'] = 'Icelandic'; // Icelandic
$string['mk-mk'] = 'Macedonian'; // Macedonian
$string['no-no'] = 'Norwegian'; // Norwegian
$string['sr-rs'] = 'Serbian'; // Serbian
$string['vi-vn'] = 'Vietnamese'; // Vietnamese

$string['uk-ua'] = 'Ukranian';
$string['eu-es'] = 'Basque';
$string['fi-fi'] = 'Finnish';
$string['hu-hu'] = 'Hungarian';

$string['sv-se'] = 'Swedish';
$string['no-no'] = 'Norwegian';
$string['nb-no'] = 'Norwegian'; // unused
$string['pl-pl'] = 'Polish';
$string['ro-ro'] = 'Romanian';
$string['xx-xx'] = 'Other'; // Other

$string['awsregion'] = 'AWS Region';
// $string['region']='AWS Region';
$string['expiredays'] = 'Days to keep file';
$string['displaysubs'] = '{$a->subscriptionname} : expires {$a->expiredate}';
$string['noapiuser'] = "No API user entered. Word Cards will not work correctly.";
$string['noapisecret'] = "No API secret entered. Word Cards will not work correctly.";
$string['credentialsinvalid'] = "The API user and secret entered could not be used to get access. Please check them.";
$string['appauthorised'] = "Poodll Word Cards is authorised for this site.";
$string['appnotauthorised'] = "Poodll Word Cards is NOT authorised for this site.";
$string['refreshtoken'] = "Refresh license information";
$string['notokenincache'] = "Refresh to see license information. Contact Poodll support if there is a problem.";
// these errors are displayed on activity page
$string['nocredentials'] = 'API user and secret not entered. Please enter them on <a href="{$a}">the settings page.</a> You can get them from <a href="https://poodll.com/member">Poodll.com.</a>';
$string['novalidcredentials'] = 'API user and secret were rejected and could not gain access. Please check them on <a href="{$a}">the settings page.</a> You can get them from <a href="https://poodll.com/member">Poodll.com.</a>';
$string['nosubscriptions'] = "There is no current subscription for this site/plugin.";

$string['transcriber'] = 'Transcriber';
$string['transcriber_details'] = 'The transcription engine to use';
$string['transcriber_auto'] = 'Open STT (Strict)';
$string['transcriber_poodll'] = 'Guided STT (Poodll)';
$string['enabletts_details'] = 'TTS is currently not implemented';
$string['ttslanguage'] = 'Target Language';
$string['ttsvoice'] = 'TTS Voice';
$string['ttsvoice_help'] = 'These are the machine voices that will read your words when users press the listen icons or do dictation activity. TTS is not used if you have uploaded an audio file for the word. The voices are limited to those for the language and dialect specified in the \'target language\' setting for the activity.';
$string['alternates'] = 'Acceptable mistranscribes';
$string['alternates_help'] = 'Enter a comma separated list of acceptable speech recognition mistranscriptions here. eg For the word \'seventy\' , \'70\' and \'seven tea\' would be ok so you might enter <i>\'70, seven tea\'</i>. Only use this if recognition is failing for the term.';

$string['audiofile'] = 'Audio file';
$string['audiofile_help'] = 'Upload an audio file illustrating the pronunciation of the word/phrase. Ths will be used in place of machine voices in dication and when students use the audio player icons for the word.';
$string['imagefile'] = 'Image file';
$string['imagefile_help'] = 'Upload an image file to be displayed on the cards.';
$string['starttest'] = 'Begin';
// $string['quit'] = 'Quit';
$string['next'] = 'Next';
$string['previous'] = 'Prev';
// $string['ok'] = 'OK';
$string['listen'] = 'Listen';
// $string['delete'] = 'Delete';
// $string['submit'] = 'Submit';
$string['flip'] = 'Flip';
$string['word'] = 'Word';
$string['meaning'] = 'Meaning';
$string['correct'] = 'Correct';
// $string['backtostart'] = 'Back to Start';
$string['loading'] = 'Loading';
$string['title_matchselect'] = 'Choose the Answer';
$string['title_matchtype'] = 'Type the Answer';
$string['title_dictation'] = 'Listen and Type';
$string['title_speechcards'] = 'Say the Words';
$string['title_listenchoose'] = 'Listen and Choose';
$string['title_spacegame'] = 'Space Game';
$string['title_scatter'] = 'Match the Words';

$string['review'] = 'Review';
$string['practice'] = 'Practice';

$string['title_noactivity'] = 'None';
$string['title_matchselect_rev'] = 'Choose the Answer (Review)';
$string['title_matchtype_rev'] = 'Type the Answer (Review)';
$string['title_dictation_rev'] = 'Listen and Type (Review)';
$string['title_speechcards_rev'] = 'Say the Words (Review)';
$string['title_listenchoose_rev'] = 'Listen and Choose (Review)';
$string['title_spacegame_rev'] = 'Space Game (Review)';
$string['title_scatter_rev'] = 'Match the Words (Review)';

$string['title_vocablist'] = 'Get Ready';
$string['instructions_matchselect'] = 'Tap the best match from the choices below for the highlighted word.';
$string['instructions_matchtype'] = 'Type the best match for the highlighted word.';
$string['instructions_dictation'] = 'Listen and type the word(s) that you hear. Tap the blue button to hear the word(s).';
$string['instructions_scatter'] = 'Clear the grid by tapping a word and then the card that matches it.';
$string['instructions_speechcards'] = 'Tap the blue button and speak the word(s) shown on the card. Speak slowly and clearly.';
$string['instructions_vocablist'] = 'Review the words that will be used in this activity. Tap the word card or the \'Flip\' button to show the other side of the cards. When you are ready, tap \'Begin\' to test your knowledge of these words.';
// $string['pushtospeak'] = 'Tap to Speak';

// Reports
$string['itemsperpage'] = "Items per Page";
$string['itemsperpage_details'] = "";
$string['tabreports'] = "Reports";
$string['reports'] = "Reports";
$string['deleteattemptconfirm'] = "Really delete this attempt?";
$string['delete'] = "Delete";
$string['attemptsreport'] = "All Attempts Report";
$string['attemptsheading'] = "All Attempts Report";
$string['basicheading'] = "Basic Report";
$string['id'] = "ID";
$string['name'] = "Name";
$string['username'] = "Username";
$string['grade'] = "Grade";
$string['grade_p'] = "Total Grade(%)";
$string['timecreated'] = "Created";
$string['deletenow'] = "Delete";

$string['returntoreports'] = "Return to Reports";
$string['exportexcel'] = "Export to Excel";
$string['nodataavailable'] = "No  data available";

$string['maxattempts'] = "Maximum Attempts";
$string['maxattempts_details'] = "The maximum number of allowed attempts";
$string['unlimited'] = "Unlimited";

// grades report
$string['grades'] = "Grades";
$string['userattemptsheading'] = "User Attempts Report";
$string['gradesheadinglatest'] = "Grades Report (latest attempt)";
$string['gradesheadinghighest'] = "Grades Report (highest scoring attempt)";
$string['gradesreport'] = "Grades Report";
$string['grade1_p'] = "Step1(%)";
$string['grade2_p'] = "Step2(%)";
$string['grade3_p'] = "Step3(%)";
$string['grade4_p'] = "Step4(%)";
$string['grade5_p'] = "Step5(%)";
$string['attempts'] = "Attempts";
$string['reportsmenutop'] = "Choose from the reports available below. You can export the data to CSV using the button on the lower right of the report when displayed.";
$string['try_again'] = "Try again";
$string['next_step'] = "Next";
$string['done'] = 'Next';
$string['skip'] = 'Skip';
$string['reattempt'] = 'Try Again';
$string['continue'] = 'Continue';
$string['reattempttitle'] = 'Really Try Again?';
$string['reattemptbody'] = 'If you continue your previous attempt will be replaced with this one. OK?';
$string['importinstructions'] = 'You can import lists of words using the \'import data\' text area below. Each line should contain one term(word/phrase) and it\'s definition separated by a delimiter. Optionally specify 3rd and 4th fields for TTS voice and model sentence. You can choose a delimiter from the dropdown box below. The format of each line should be:<br><br> new-word | definition | TTS Voice | Model Sentence<br><br> Each line therefore should look something like this:<br> <i>Bonjour | Hello| Celine | Bonjour Monsieur</i>';
$string['managewordsinstructions'] = "Use the 'Add New' button to add new words for the activity. You can view, edit and delete previously added words from the table at the bottom of the page. Only the term and definition are required.";
$string['model_sentence'] = 'Model sentence';
$string['model_sentence_audio'] = 'Model sentence audio';
$string['model_sentence_help'] = 'Enter model sentence of the term(word/phrase) here. It should be short but still tell the student what the term means.';
$string['audioandimages'] = 'Audio and Images';
$string['addnewterm'] = "Add New";
$string['enablesetuptab'] = "Enable setup tab";
$string['enablesetuptab_details'] = "Show a tab containing the activity instance settings to admins. Not super useful in most cases.";
$string['setup'] = "Setup";
$string['tabsetup'] = "Setup";

$string['showimageflip'] = "Show images on flip cards";
$string['showimageflip_details'] = "If the wordcards set has images, and this property is true, the image will be displayed under the word on the flip cards screen before a practice activity.";
$string['frontfaceflip'] = "Front face on flip cards";
$string['frontfaceflip_details'] = "Show the term or definition on the front face of the wordcards.";
$string['pushalltogradebook'] = "Re-push grades to gradebook";
$string['gradespushed'] = "Grades pushed to gradebook";
$string['gradesadmin'] = "Grades Administration";

$string['gradelatest'] = "most recent attempt";
$string['gradehighest'] = "highest scoring attempt";
$string['gradeoptions'] = 'Grade Options';
$string['gradeoptions_help'] =
    'When there are multiple attempts by a user, this setting determines which attempt to use when grading';
$string['gradeoptions_details'] =
    'NB This determines the gradebook entry. The activity grading report will display the attempt selected here.';
$string['letsaddwords'] = "Lets add some words..";
$string['addwords'] = "Add Words";

$string['freetrial'] = "Get a Poodll free trial";
$string['freetrial_desc'] = "Poodll Word Cards is a premium Moodle plugin. A free trial can be set up in a couple of minutes without leaving your Moodle site. For details on pricing visit <a href='https://poodll.com/pricing'>Poodll.com</a>. ";
$string['fillcredentials'] = "Set API user and secret with existing credentials";

// In-app management of the Poodll API credentials (see classes/cbcredentials.php).
$string['cbsetupheading'] = "Set up your Poodll API credentials";
$string['cbsetupintro'] = "Poodll Word Cards cannot run until the Poodll API user and secret have been set for this site. They are site wide settings, so you only need to do this once.";
$string['cbsetupfound'] = "Another Poodll plugin on this site already has credentials. You can copy them across with the button below, then save them.";
$string['cbsetupnotfound'] = "No Poodll credentials were found anywhere on this site. If you do not have them yet you can take a free trial, and your API user and secret will be emailed to you.";
$string['cbsavecredentials'] = "Save credentials";
$string['cbgotosettings'] = "Go to the Word Cards settings page";
$string['cbcredentialssaved'] = "Your Poodll API credentials were saved and accepted.";
$string['cbnocredentialsset'] = "Word Cards cannot run yet because the Poodll API user and secret have not been set for this site.";
$string['cbaskadmin'] = "Please ask your site administrator to set up the Poodll API credentials for this site.";
$string['nocredentialsentered'] = "No API user and secret were entered.";
$string['cbgetfreetrial'] = "Get free trial";
$string['cbtrialstep1'] = "Click the \"Get free trial\" button below and fill in the Poodll checkout form. There is nothing to pay and no credit card is required.";
$string['cbtrialstep2'] = "Check your email. Your Poodll API user and secret will arrive there a moment after you register.";
$string['cbtrialstep3'] = "Return to the tab you came from, paste the API user and secret into the form there, and save.";
$string['cbtrialsiteurl'] = "Your subscription will be registered for the site URL:";
$string['cbtrialsiteurl_desc'] = "If that is not the address your users visit this Moodle site on, register the correct URL in the members dashboard at member.poodll.com after signing up.";
$string['cbaftercheckout'] = "Almost done: check your email";
$string['cbaftercheckout_desc'] = "Your Poodll API user and secret are on their way by email. When they arrive, return to the tab you came from, paste them into the credentials form and save.";
$string['cbtrialfailed'] = "The Poodll signup form could not be loaded. Please check your internet connection and try again, or sign up at member.poodll.com instead.";
$string['ww_words_instructions'] = " Wordcards will fetch a list of definitions for the words you entered.";
$string['ww_words'] = "e.g. cat, dog";
$string['ww_words_label'] = 'Words to look up, separated by commas or one per line';
$string['ww_words_fetch'] = "Fetch Definitions";
$string['word_wizard'] = "Word Wizard";
$string['wordwizard'] = "Word Wizard";
$string['ww_langdef'] = "Definitions Language";
$string['model'] = "Model";
$string['use'] = "Use";
$string['dismiss'] = "Dismiss";
$string['deflanguage'] = "Definitions Language";
$string['deflanguage_help'] = "This preselects the correct language when using the dictionary in the Word Wizard, and the default language in the language chooser. (Not all langs are available ..sorry)";
$string['wizardinstructions'] = 'Word Wizard will search the {$a} dictionary for the words you enter. <ol><li>Enter the {$a} words, separated by commas or one per line.</li><li>Press the \'Fetch Definitions\' button.</li><li>For each word, find the meaning you want and press \'Use this\' to add it to the activity. Press \'Edit\' first to change the definition or example sentence.</li></ol>';
$string['nodefinitionfound'] = "No definition found";
$string['ww_lookupfailed'] = 'The dictionary lookup failed. Please try this word again.';
$string['ww_notranslation'] = 'No translation available, please enter one';
$string['ww_nosentence'] = 'No example sentence. Use Edit to add one.';
$string['ww_createai'] = 'Create with AI';
$string['ww_createai_working'] = 'Asking the site AI. This can take a few seconds.';
$string['ww_createai_none'] = 'The site AI could not make anything of this either. Check the spelling, or add it by hand on the Manage words page.';
$string['ww_createai_failed'] = 'The site AI could not be asked. Please try again.';
$string['ww_aimade'] = 'Not in the dictionary. The site AI suggested these meanings, so check them before adding one.';
$string['ww_added_heading'] = 'Added to this activity';
$string['ww_managewords'] = 'Manage words';
$string['ww_choosesense'] = 'Choose the meaning you want';
$string['ww_skip'] = 'Skip';
$string['ww_skipword'] = 'Skip {$a}';
$string['ww_alreadyinset'] = 'This word is already in this activity.';
$string['ww_retry'] = 'Try again';
$string['ww_edit'] = 'Edit';
$string['ww_usethis'] = 'Use this';
$string['ww_lookingup'] = 'Looking up...';
$string['ww_addfailed'] = 'The word could not be added. Please try again.';
$string['ww_needdefinition'] = 'Please enter a definition first.';
$string['ww_background'] = 'Add the words in the background';
$string['ww_background_help'] = 'The first meaning of each word is chosen for you, and you do not need to stay on this page. You can check and edit the words afterwards in Manage words.';
$string['ww_withimages'] = 'Also make a picture for each word';
$string['ww_words_queue'] = 'Add words';
$string['ww_queued'] = '{$a} word(s) will be added in the background.';
$string['ww_queued_already'] = 'Already in this activity: {$a}.';
$string['ww_queuefailed'] = 'The words could not be queued. Please try again.';
$string['ww_bg_words'] = 'A task is scheduled to add {$a} word(s) to this activity.';
$string['ww_bg_images'] = 'A task is scheduled to make pictures for words in this activity.';
$string['ww_bg_retrying'] = 'Some lookups failed and will be tried again shortly.';
$string['ww_bg_when'] = 'This happens when the site\'s scheduled tasks run, usually within a few minutes.';
$string['ww_bg_done'] = 'The words have been added.';
$string['ww_bg_reload'] = 'Reload the page to see them.';
$string['ww_images_background'] = 'Make the pictures in the background, so you do not need to wait on this page';
$string['ww_images_queued'] = 'The pictures will be made in the background.';
$string['viewstart'] = "Activity open";
$string['viewend'] = "Activity close";
$string['viewstart_help'] = "If set, prevents a student from entering the activity before the start date/time.";
$string['viewend_help'] = "If set, prevents a student from entering the activity after the closing date/time.";
$string['activitydate:submissionsdue'] = 'Due:';
$string['activitydate:submissionsopen'] = 'Opens:';
$string['activitydate:submissionsopened'] = 'Opened:';
$string['activityisnotopenyet'] = "This activity is not open yet.";
$string['activityisclosed'] = "This activity is closed.";
$string['open'] = "Open: ";
$string['until'] = "Until: ";
$string['activityopenscloses'] = "Activity open/close dates";
$string['wordcards:preview'] = "Can preview Wordcards activities";
$string['mode_steps'] = "Steps mode";
$string['mode_free'] = "Free mode";
$string['mode_freeaftersteps'] = "Steps mode then Free mode";
$string['mode_session'] = "Session mode";
$string['mode_freeaftersession'] = "Session mode then Free mode";
$string['journeymode'] = "Mode";
$string['journeymode_details'] = "How students move through the activity: steps, or free mode";
$string['m'] = "m";
$string['addtomywords'] = "Click to add to My Words";
$string['removefrommywords'] = "Click to remove from My Words";
$string['saving'] = "Saving";
$string['freemode'] = "Free mode";
$string['stepsmode'] = "Steps mode";
$string['exitfreemode'] = "Exit free mode";
$string['mywords'] = "My words";
$string['empty'] = "empty";
$string['words'] = "Words";
$string['practicetype'] = "Practice type";
$string['freemodeintropara1'] = "Choose the words and practice type from the menu. Practice as often as you wish; your scores are not recorded. Tap the + button to add a word to your 'my words' set.";
$string['seenwords'] = "Review Words";
$string['selectedpoolhasnowords'] = "The selected set of words is empty. Please add words, or choose another set of words";
$string['startintropara1'] = "Review the words below. When you are ready press the continue button to practice the words. You must finish each practice step to complete the activity. Tap the + button to add a word to your 'my words' set.";
$string['flashcards'] = "Flashcards";
$string['grid'] = "Grid";
$string['selectwordstolearn'] = "Select words to learn";
$string['freemodenotavailable'] = "The Site Administrator has not enabled free mode.";
$string['sessionmodenotavailable'] = "The Site Administrator has not enabled session mode.";
$string['def_wordstoshow'] = "Max words to show (free mode)";
$string['def_wordstoshow_details'] = "How many words to show the user from the wordpool when in free mode.";
$string['reportstable'] = "Reports Style";
$string['reportstable_details'] = "Ajax tables are faster to use and can sort data. Paged tables load faster but are harder to navigate with.";
$string['reporttableajax'] = "Ajax Tables";
$string['reporttablepaged'] = "Paged Tables";
$string['backtocourse'] = "Back to Course";
$string['morepractice'] = "More Practice";
$string['lc_termterm'] = "Audio: term, Options: terms";
$string['lc_termdef'] = "Audio: term, Options: definitions";
$string['lcoptions'] = "Listen and Choose options";
$string['lcoptions_details'] = "Display terms as options, or word definitions";
$string['msoptions'] = "Choose the Answer options";
$string['msoptions_details'] = "Display terms as options, or word definitions";
$string['sgoptions'] = "Space Game options";
$string['sgoptions_details'] = "Display terms as aliens, or definitions as aliens";
$string['scoptions'] = "Speechcards options";
$string['scoptions_details'] = "Display new word, or model sentence on the speechcard";
$string['scatteroptions'] = "Match the Words options";
$string['scatteroptions_details'] = "Display the definition, the picture, or both, on the matching card";

$string['animations'] = "Animations";
$string['animations_details'] = "Transitions between item subtypes are animated. If fancy animation causes trouble, choose plain.";
$string['anim_fancy'] = "Fancy animation";
$string['anim_plain'] = "Plain animation";
$string['eventwordcardsstepsubmitted'] = 'Wordcards step submitted';
$string['eventwordcardsattemptsubmitted'] = 'Wordcards attempt submitted';
$string['eventwordcardswordlearned'] = 'Wordcards word learned';
$string['listofwords'] = "List of words";

// spacegame
$string['removescores'] = 'Remove all user scores';
$string['score'] = 'Score: {$a->score} Lives: {$a->lives}';
$string['scoreheader'] = 'Score';
$string['points'] = 'Points';
$string['scoreslink'] = 'View all attempts';
$string['scoreslinkhelp'] = 'View all player attempts and scores';
$string['spacetostart'] = 'Press space or click to start';
$string['shootthepairs'] = 'shoot the pairs';
$string['sound'] = 'Sound';
$string['playerscores'] = 'Player scores';
$string['notyetplayed'] = 'Not yet played';
$string['achievedhighscoreof'] = 'Achieved a high score of {$a}';
$string['playedxtimeswithhighscore'] = 'Played {$a->times} times. The last game ended with a high score of {$a->score}';
$string['fullscreen'] = 'Fullscreen';
$string['howtoplay'] = 'How to play';
$string['endofgame'] = 'Your score was: {$a}. Press space or click to restart.';
$string['emptyquiz'] = 'There are no multiple choice questions in the selected category.';
$string['howtoplay_help'] = 'You can move the ship by using the arrow keys, or by dragging it with the mouse.


Press the spacebar or click the mouse button to shoot, or tap with two fingers anywhere on the game.

Clear as many questions as possible by shooting the correct answer.  Good Luck!';

// Video Examples
$string['videoexamples'] = 'Video Examples';
$string['videoexamples_details'] = 'In definitions/start mode automatically generated video examples can be shown on the back face of the card.';
$string['videoexamples_help'] = 'In definitions/start mode automatically generated video examples can be shown on the back face of the card.';

$string['learnpoint'] = 'Learned Point';
$string['learnpoint_details'] = 'The number of correct associations during practice or review at which to consider the word as learned.';
$string['learnpoint_help'] = 'The number of correct associations during practice or review at which to consider the word as learned.';
$string['learned'] = 'Learned';
$string['notlearned'] = 'Not yet learned';
$string['termslearned'] = 'Terms Learned';
$string['learnedheading'] = 'Terms Learned';
$string['courselearnedheading'] = 'Terms learned in course: {$a}';
$string['courselearnedreport'] = 'Terms Learned in course';
$string['learnedreport'] = 'Terms Learned';
$string['learned_p'] = "Learned(%)";
$string['learned_progress'] = "Learned(%)";
$string['userlearned'] = "User Learned Terms";
$string['userlearnedheading'] = 'Terms learned by: {$a}';
$string['courseuserlearned'] = 'User Learned Terms in Course';
$string['courseuserlearnedheading'] = 'Terms learned by {$a->username} in course: {$a->coursename}: ';
$string['sitelearned'] = 'Terms Learned (Site)';
$string['sitelearnedheading'] = 'Terms Learned (Site)';
$string['siteuserlearned'] = 'User Learned Terms (Site)';
$string['siteuserlearnedheading'] = 'Terms learned by {$a->username} (Site)';
$string['reportsmenutoptext'] = "Review attempts on WordCards activities using the reports below.";
$string['learnedreport_explanation'] = 'A list of the number of terms learned by each user in this activity.';
$string['courselearnedreport_explanation'] = 'A list of the number of terms learned by each user in this course.';
$string['sitelearnedreport_explanation'] = 'A list of the number of terms learned by each user across the entire site.';
$string['gradesreport_explanation'] = 'The grades for each user in this activity.';
$string['attemptsreport_explanation'] = 'A summary of WordCards attempts per user in this activity.';
$string['deflang_other'] = "Other";
$string['bulkdelete'] = 'Delete selected';
$string['reallybulkdelete'] = 'Are you sure you want to delete the selected term ?';
$string['notts'] = "No TTS";
$string['invalidvoice'] = "Invalid Voice";
$string['developer'] = "Developer";
$string['exportallterms'] = "Export Terms";
$string['exportterms_expl'] = "Export all the terms in the current wordcards activity to a simple CSV file. This file can be used to import the terms into another wordcards activity. No image or audio files are exported. You can choose the delimiter for the exported file rows. Tabs will work best if you plan to edit with Excel or Google Sheets.";
$string['glossary'] = "Glossary";
$string['importfromtext'] = "Import From Text";
$string['importfromglossary'] = "Import From Glossary";
$string['importedglossaryentries'] = 'Imported {$a} glossary entries';
$string['loadthensave'] = 'Confirm before importing';
$string['loadedglossaryentries'] = 'Load {$a} glossary entries';
$string['glossaryimportinstructions'] = "Select a glossary to import terms from. The terms will be imported into the current wordcards activity.";
$string['importwords'] = 'Import Words';
$string['ms_termattop'] = 'Term at top, Definitions as choices';
$string['ms_defattop'] = 'Definition at top, Terms as choices';
$string['sg_termasalien'] = 'Terms as aliens (enemies)';
$string['sg_defasalien'] = 'Definition as aliens (enemies)';
$string['scatter_defonly'] = 'Definition only';
$string['scatter_imageonly'] = 'Picture only';
$string['scatter_defandimage'] = 'Definition and picture';
$string['wc_termasreadable'] = 'Term on speech card';
$string['wc_modelsentenceasreadable'] = 'Model sentence on speech card';
$string['learningactivityoptions'] = 'Learning Activity Options';
$string['learningactivityoptions_details'] = 'Configure how the different learning activity types behave in WordCards.';
$string['stepsmodeoptions'] = 'Steps Mode Options';
$string['stepsmodeoptions_details'] = 'Choose the learning activity for each step when in steps mode. Note that you have the choice of using the new words pool, or review words pool in the learning activity.';
$string['freemodesettings'] = 'Free Mode Defaults';
$string['freemodesettings_details'] = 'Choose which activity types are available in WordCards free mode by default. These defaults can be overriden in the activity instance.';
$string['freemodeoptions'] = 'Free Mode Options';
$string['freemodeoptions_details'] = 'Enable the learning activities that should be available to students in free mode.';
$string['never'] = 'Never';
$string['choose_deflang'] = "Change"; // "Choose definitions language";
$string['showlangchooser'] = "Show language chooser";
$string['showlangchooser_help'] = "The language chooser allows the user to select the language that the wordcard definition is displayed in. Multiple language definitions will only be available if the word as added via the Word Wizard. The language chooser is available from Moodle 4.3 and newer.";
$string['showlangchooser_details'] = "The language chooser allows the user to select the language that the wordcard definition is displayed in. Multiple language definitions will only be available if the word as added via the Word Wizard. The language chooser is available from Moodle 4.3 and newer.";
$string['advancedheader'] = "Advanced";
$string['notmasterinstance'] = 'You can not push settings from this WordCards activity unless master instance is selected in activity settings (advanced).';
$string['masterinstance'] = 'Master Instance';
$string['masterinstance_details'] = 'Master instance allows the author to push the individual settings of one Wordcards activity to other WordCards activities. When enabled a \'Push\' tab will appear in the activity tabset. Use this with caution, and not at all unless you are sure of your intention.';
$string['push'] = 'Push';
$string['pushpage'] = 'Push Page';
$string['pushpage_explanation'] = "Use the buttons on this page to push settings from this WordCards instance to other WordCards activities. Be careful. There is no going back. So be sure of your intention before using.";
$string['pushpage_mastercount'] = 'Pushing settings from this activity will not affect <b>{$a}</b> other activities in the same scope, because they are master instances.';
$string['pushpage_clonecount'] = 'Pushing settings from this activity will affect <b>{$a}</b> other activities.';
$string['pushpage_noclones'] = 'This activity IS a master instance, but there are no other activities are in the affected scope. So there is nothing to push settings to. Check that your target WordCards are not set as Master instances<br><br>';
$string['pushpage_done'] = 'Settings pushed to {$a} WordCards activities';
$string['pushmode_none'] = 'NOT a master instance';
$string['pushmode_modulename'] = 'for WordCard activities with this activity name';
$string['pushmode_course'] = 'for WordCard activities in this course';
$string['pushmode_site'] = 'for all WordCard activities sitewide';
$string['pushpage_scopemodule'] = 'Scope: WordCard activities (sitewide) with this activity name: {$a}';
$string['pushpage_scopecourse'] = 'Scope: WordCard activities in this course: {$a}';
$string['pushpage_scopesite'] = 'Scope: All WordCard activities SITEWIDE';
$string['pushpage_scopenone'] = 'Scope: NO WordCard activities';
$string['wordpreview'] = 'Words Preview';
$string['bigtitle_wordpreview'] = 'Select the words you already know.';
$string['title_wordpreview'] = 'Words Preview';
$string['title_wordpreview_rev'] = 'Words Preview (Review)';
$string['instructions_wordpreview'] = 'Select the words that you already know from the list of words below. Then press start. We will test you on those words and then mark them as learned.';
$string['selectedwordstest'] = 'We will test you on the words that you selected. If you know them, then we will mark them as "learned." OK?';
$string['nowordsselected'] = 'Continue on to practice words the words you don\'t know?';
$string['selfselect-selected'] = 'I know this word already';
$string['imagegen'] = 'Make Image';
$string['imageprompt_label'] = 'Describe the image you want AI to create';
$string['imageprompt_placeholder'] = 'Try \'Mountain landscape\'';
$string['imagequality'] = 'Image quality';
$string['imagestyle'] = 'Image style';
$string['aspectlandscape'] = 'Landscape';
$string['aspectportrait'] = 'Portrait';
$string['aspectratio'] = 'Image shape';
$string['aspectsquare'] = 'Square';
$string['back'] = 'Go back';
$string['buttontitle'] = 'tester';
$string['definitionhigh'] = 'High';
$string['definitionstandard'] = 'Standard';
$string['cloudpoodllserver'] = 'Cloud Poodll Server';
$string['cloudpoodllserver_details'] = 'The server to use for Cloud Poodll. Only change this if Poodll has provided a different one.';
$string['selfclaim'] = 'Self Claim';
$string['selfclaimed'] = 'Self Claimed';
$string['termstolearn'] = 'Terms to Learn';
$string['totalterms'] = 'Total Terms';
$string['ww_images_fetch'] = 'Fetch Images';
$string['bulkimagewizard'] = 'Image Wizard';
$string['imagesgenerated'] = 'images were generated.';
$string['generatingimages'] = 'Generating images for terms .. please wait';
$string['noimagesgenerated'] = 'No images were generated for the terms. They all have images already, or the AI could not generate images for them.';
$string['ww_bulk_images_instructions'] = 'Generate an image for each term that does not already have an image';
$string['activitiescomplete'] = 'Activities Complete';
$string['recentlylearned'] = 'Recently Learned';
$string['recentlypracticed'] = 'Recently Practiced';
$string['langchooser'] = 'My Native Language';
$string['nextactivity'] = 'Next Activity';
$string['imageonfront'] = 'Image location (learn mode)';
$string['imageonfront_details'] = 'If an image is specified for a wordcard, should it be shown on the front or back of the card in learn mode?';
$string['imageonfront_help'] = 'If an image is specified for a wordcard, should it be shown on the front or back of the card in learn mode?';
$string['cardfront'] = 'Card front';
$string['cardback'] = 'Card back';
$string['learnmodecards'] = 'Card style (learn mode)';
$string['learnmodecards_details'] = 'Should learn mode show two sided cards that flip between the term and its details, or one sided cards that show everything at once?';
$string['learnmodecards_help'] = 'Two sided cards show the term on the front and its definition on the back, and the learner flips the card. One sided cards show the term, its definition, the example sentence and its translation together on a single face.';
$string['cards_twosided'] = 'Two sided';
$string['cards_onesided'] = 'One sided';
$string['learn_backtocards'] = 'Back to cards';
$string['learn_canchoose'] = 'You can choose {$a} words.';
$string['learn_canchoosemore'] = 'You can choose {$a} more words.';
$string['learn_canchooseone'] = 'You can choose 1 word.';
$string['learn_canchooseonemore'] = 'You can choose 1 more word.';
$string['learn_check'] = 'Quick check';
$string['learn_checkintro'] = 'Match each meaning to its word. If you get it right, the word is marked as known. If not, you will practice it with the others.';
$string['learn_checkmany'] = 'Show that you know these {$a} words';
$string['learn_checkone'] = 'Show that you know this word';
$string['learn_checkstart'] = 'Start the check';
$string['learn_correct'] = 'Correct';
$string['learn_finish'] = 'Finish';
$string['learn_iknow'] = 'I already know this';
$string['learn_incorrect'] = 'Not correct. The answer is {$a}';
$string['learn_marked'] = 'Marked as known';
$string['learn_nomore'] = 'You have chosen {$a}. That is the most you can choose.';
$string['learn_notsaved'] = 'Your progress could not be saved. Check your connection, then try again.';
$string['learn_position'] = 'Card {$a->number} of {$a->total}';
$string['learn_result'] = 'You know {$a->known} of {$a->total}';
$string['learn_resultall'] = 'These words now count as learned.';
$string['learn_resultsome'] = 'The other words stay in your list to practice.';
$string['learn_review'] = 'Look through the cards as often as you like.';
$string['learn_showmeaning'] = 'Show the meaning';
$string['learn_showword'] = 'Show the word';
$string['learn_teachernote'] = 'This is what a student sees the first time. Your choices are not saved.';
$string['learn_topractice'] = 'To practice';
$string['learn_tryagain'] = 'Try again';
$string['learn_undo'] = 'Undo';
$string['learn_video'] = 'Show or hide a video example';
$string['learn_willcheck'] = 'We will check this word at the end.';
$string['task_sync_sentence_translations'] = 'Fetch translated example sentences for new words';
$string['task_translate_custom_sentence'] = 'Translate an example sentence written by a teacher';
$string['task_complete_translations'] = 'Fill in a word\'s missing translations with the site AI';
$string['localaitranslations'] = 'Fill in missing translations with the site AI';
$string['localaitranslations_details'] = 'When the dictionary has no translation of a word in a language the activity offers, ask this site\'s own AI provider for one, as the word is used in its example sentence. A word with no example sentence is given one first. This runs in the background when words are added with the Word Wizard, and when a teacher asks for it there. It needs an AI provider that can generate text, AI allowed in the course, and the teacher to have accepted the AI policy. What the AI writes stays on this site.';
$string['ai_completetranslations'] = 'Missing translations';
$string['ai_completetranslations_instructions'] = 'The dictionary does not have every word in every language. This site\'s AI can fill in the gaps, translating each word as it is used in its example sentence, and writing an example sentence for a word that has none. It runs in the background, one word at a time.';
$string['ai_completetranslations_btn'] = 'Complete missing translations with AI';
$string['ai_completetranslations_queued'] = '{$a} word(s) queued. Their translations will be filled in shortly, in the background.';
$string['ai_completetranslations_nothing'] = 'No word is missing a translation.';
$string['ai_completetranslations_unavailable'] = 'The site AI cannot be used here.';
$string['ai_completetranslations_policy'] = 'The AI policy has to be accepted first. Once it is, press the button again.';
$string['ai_completetranslations_failed'] = 'The words could not be queued.';
$string['task_add_word'] = 'Add a word to a Wordcards activity in the background';
$string['task_generate_word_images'] = 'Make pictures for words added to a Wordcards activity in the background';
$string['ww_syncsentences'] = 'Translated example sentences';
$string['ww_syncsentences_instructions'] = 'Example sentence translations in the learner\'s own language are generated as a background task. Newly created entries will show here when the task is complete. This button just pulls what is already ready.';
$string['ww_syncsentences_btn'] = 'Fetch translated sentences';
$string['ww_syncsentences_working'] = 'Fetching. This makes one dictionary lookup for each word, so it may take a moment.';
$string['ww_syncsentences_result'] = '{$a->updated} word(s) updated. {$a->alreadyhave} already had translations, {$a->nodata} are not translated at the dictionary yet, {$a->failed} could not be looked up.';
$string['ww_syncsentences_queued'] = '{$a} sentence(s) of your own were queued to be translated.';
$string['ww_syncsentences_failed'] = 'The lookup could not be completed.';
$string['playtermaudio'] = 'Play the word';
$string['playsentenceaudio'] = 'Play the example sentence';
$string['steps_back'] = 'Back to steps';
$string['steps_done'] = 'Done, {$a}%';
$string['steps_doneagain'] = 'Done, {$a}%. Again?';
$string['steps_doneview'] = 'Done. View again';
$string['steps_finished'] = 'All steps finished';
$string['steps_known'] = 'Known';
$string['steps_learnedall'] = 'You learned all {$a} words.';
$string['steps_learnedsome'] = 'You have learned {$a->learned} of {$a->total} words.';
$string['steps_learnrest'] = 'Try again to learn the rest.';
$string['steps_learnrest_free'] = 'Use free mode to learn the rest.';
$string['steps_learnrest_freeortry'] = 'Use free mode or try again to learn the rest.';
$string['steps_learnwords'] = 'Learn Words';
$string['steps_learnwords_desc'] = 'Meet the new words';
$string['steps_locked'] = 'Locked';
$string['steps_notsaved'] = 'Your score could not be saved. Check your connection, then save it again.';
$string['steps_notyet'] = 'Not yet';
$string['steps_open'] = 'Open';
$string['steps_practice'] = 'Practice {$a}';
$string['steps_review'] = 'Review {$a}';
$string['steps_saveagain'] = 'Save again';
$string['steps_showdefinitionsin'] = 'Show definitions in';
$string['steps_start'] = 'Start';
$string['steps_teachernote'] = 'You can open every step here. Students open them one at a time. Your scores are not recorded.';
$string['steps_wordlist'] = 'Words in this activity';
$string['steps_wordprogress'] = '{$a->count} of {$a->total}';
$string['steps_wordslearned'] = '{$a->learned} of {$a->total} words learned';
$string['steps_yourscore'] = 'Your score is {$a}%.';

// AI clients (MCP).
$string['cachedef_dictionary'] = 'Dictionary answers for AI clients';
$string['mcp_badsetting'] = '"{$a->value}" is not allowed for the setting {$a->setting}. Allowed: {$a->allowed}';
$string['mcp_badterm'] = 'Word number {$a} is empty or longer than 255 characters. No words were added.';
$string['mcp_comma'] = '"{$a}" has a comma in it, so it cannot be looked up in the dictionary. Send several words as separate words. No words were added.';
$string['mcp_deflanguagemissing'] = '{$a} words have no definition in the new language, and keep the one they have.';
$string['mcp_lookupfailed'] = 'The dictionary could not be reached for this word. Send it again.';
$string['mcp_nocredentials'] = 'The Poodll API user and secret are not set on this site, so the dictionary cannot be used. The site administrator can set them. Words can still be added with your own definitions.';
$string['mcp_nodictionary'] = 'The dictionary cannot give definitions in the language "{$a}" of this activity. Send your own definition with each word, or change the setting deflanguage.';
$string['mcp_nosection'] = 'The course has no section {$a}. Call list_activities for its sections.';
$string['mcp_nosense'] = 'The dictionary has no meaning with this senseid for this word. Call lookup_words for its meanings.';
$string['mcp_notfound'] = 'The dictionary has no definition of this word. Send it again with your own definition and modelsentence, or without an inflected ending.';
$string['mcp_notreached'] = 'There was no time to look this word up. Send it again.';
$string['mcp_scale'] = 'The activity to copy is graded with a scale that belongs to another course. Copy an activity that is graded with points, or with a site scale.';
$string['mcp_sentenceonly'] = '"{$a}" has a modelsentence but no definition. Send both, or only the word. No words were added.';
$string['mcp_ttslanguagefixed'] = 'The activity already has words in {$a}, so ttslanguage cannot be changed. Create another activity for the other language.';
$string['mcp_unknownsetting'] = 'There is no setting "{$a->setting}". The settings are: {$a->allowed}';
$string['mcp_wordcount'] = 'Send between 1 and {$a} words at a time.';
$string['oauthresourcedescription'] = 'Create WordCards activities, change their settings and add words to them, in the courses where you can do that yourself.';
$string['wordcards:usemcp'] = 'Create and change WordCards activities from an AI client (MCP)';
