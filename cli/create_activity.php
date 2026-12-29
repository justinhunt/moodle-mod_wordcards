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
 * Create a wordcards activity from the command line, with the site's default settings or those of another activity.
 *
 * Words are added afterwards, with add_words.php.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (justin at poodll.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use mod_wordcards\local\mcp\settings;
use mod_wordcards\local\mcp\tools;

[$options, $unrecognised] = cli_get_params(
    [
        'help' => false,
        'courseid' => 0,
        'section' => null,
        'name' => '',
        'copyfrom' => 0,
        'settings' => '',
        'listsettings' => false,
        'dryrun' => false,
    ],
    ['h' => 'help']
);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL . '  ', $unrecognised)));
}

if (!empty($options['listsettings'])) {
    $defaults = settings::to_client(settings::defaults());
    foreach (settings::definitions() as $name => $def) {
        cli_writeln($name . ' (' . $def->type . ') = ' . ($defaults[$name] ?? ''));
        cli_writeln('    ' . $def->description . '.');
        if ($def->options) {
            cli_writeln('    ' . implode(', ', array_keys($def->options)));
        }
    }
    exit(0);
}

if ($options['help'] || empty($options['courseid']) || $options['section'] === null || $options['name'] === '') {
    echo "
Create a wordcards activity, without words. It is hidden from students unless the settings say otherwise.

Options:
  -h, --help          Print this help.
      --courseid      The course. Required.
      --section       The section number, 0 for the top of the course. Required.
      --name          The name of the activity. Required.
      --copyfrom      The course module id of a wordcards activity to copy the settings of.
      --settings      Settings to change from the defaults or the copied ones, as json.
      --listsettings  List the settings, their defaults and the values they allow.
      --dryrun        Check everything and show the settings, without creating the activity.

Examples:
  php mod/wordcards/cli/create_activity.php --courseid=5 --section=1 --name=\"Unit 2\" --copyfrom=123
  php mod/wordcards/cli/create_activity.php --courseid=5 --section=1 --name=\"Unit 2\" \\
    --settings='{\"ttslanguage\":\"en-GB\",\"deflanguage\":\"ja\",\"visible\":true}'
";
    die;
}

$given = [];
if ($options['settings'] !== '') {
    $given = json_decode($options['settings'], true);
    if (!is_array($given)) {
        cli_error('--settings is not a json object.');
    }
}

// The capability checks and the log want a user.
\core\session\manager::set_user(get_admin());

try {
    $created = tools::create_activity(
        (int) $options['courseid'],
        (int) $options['section'],
        (string) $options['name'],
        (int) $options['copyfrom'],
        $given,
        !empty($options['dryrun'])
    );
} catch (moodle_exception $e) {
    cli_error($e->getMessage());
}

foreach ($created['settings'] as $name => $value) {
    cli_writeln('  ' . $name . ': ' . $value);
}
if (!empty($options['dryrun'])) {
    cli_writeln('DRY RUN. Nothing was created.');
} else {
    cli_writeln('Created. Course module id: ' . $created['cmid']);
}
