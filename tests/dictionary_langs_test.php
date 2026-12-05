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

namespace mod_wordcards;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the languages a dictionary lookup is asked for and can give.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(utils::class)]
final class dictionary_langs_test extends \basic_testcase {
    /**
     * Source and target languages, and what the dictionary should be asked for.
     *
     * @return array
     */
    public static function target_provider(): array {
        return [
            'english source keeps its target' => ['en', 'fr', 'fr'],
            'covered source keeps its target' => ['ja', 'zh_tw', 'zh_tw'],
            'russian source keeps its target' => ['rus', 'en', 'en'],
            'german to english' => ['de', 'en', 'en'],
            'german to french goes through english' => ['de', 'fr', 'en'],
            'german to chinese goes through english' => ['de', 'zh', 'en'],
            'finnish to japanese goes through english' => ['fi', 'ja', 'en'],
        ];
    }

    /**
     * A source language the ESL Apps dictionary does not cover is always looked up against English.
     *
     * @param string $sourcelang
     * @param string $targetlangs
     * @param string $expected
     * @dataProvider target_provider
     */
    #[DataProvider('target_provider')]
    public function test_dictionary_target_langs(string $sourcelang, string $targetlangs, string $expected): void {
        $this->assertSame($expected, utils::dictionary_target_langs($sourcelang, $targetlangs));
    }

    /**
     * Every definitions language can be chosen, whatever language is being taught.
     */
    public function test_lookup_deflangs_same_for_every_source(): void {
        $all = utils::get_lookup_deflangs('en');
        foreach (['de', 'fi', 'it', 'ja', 'rus'] as $sourcelang) {
            $this->assertSame($all, utils::get_lookup_deflangs($sourcelang), $sourcelang);
        }
        foreach (['en', 'fr', 'zh', 'zh_tw', 'rus', 'de', 'so'] as $deflang) {
            $this->assertContains($deflang, $all);
        }
    }

    /**
     * The Word Wizard offers more than English for German.
     */
    public function test_wizard_offers_more_than_english_for_german(): void {
        $codes = array_column(utils::get_rcdic_langs('en', false, 'de'), 'code');
        $this->assertContains('en', $codes);
        $this->assertContains('fr', $codes);
        $this->assertContains('zh', $codes);
    }
}
