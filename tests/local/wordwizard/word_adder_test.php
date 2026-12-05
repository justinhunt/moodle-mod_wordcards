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

namespace mod_wordcards\local\wordwizard;

use mod_wordcards\constants;
use mod_wordcards\utils;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for reading dictionary results and refusing duplicate words.
 *
 * @package    mod_wordcards
 * @copyright  2026 Justin Hunt (poodllsupport@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(word_adder::class)]
final class word_adder_test extends \advanced_testcase {
    /**
     * A lookup of "bank" and of a word the dictionary does not know, as the dictionary sends it.
     *
     * @return string
     */
    protected function sample_payload(): string {
        return json_encode([
            [
                'term' => 'bank',
                'count' => 2,
                'results' => [
                    [
                        'definition' => 'an organisation where people keep their money',
                        'meaning' => 'a place for money',
                        'example' => 'I put my wages in the bank.',
                        'lang_ja' => '銀行',
                        'lang_es' => 'banco',
                        'sent_ja' => '給料を銀行に預けた。',
                    ],
                    [
                        'definition' => 'the land along the side of a river',
                        'example' => 'We sat on the bank of the river.',
                        'lang_es' => 'orilla',
                    ],
                ],
            ],
            [
                'term' => 'xyzzy',
                'count' => 0,
                'results' => [],
            ],
        ]);
    }

    public function test_read_payload_english(): void {
        $entries = word_adder::read_payload($this->sample_payload(), 'en');
        $this->assertCount(2, $entries);

        $bank = $entries[0];
        $this->assertSame('bank', $bank['term']);
        $this->assertTrue($bank['found']);
        $this->assertCount(2, $bank['senses']);

        // The short meaning wins over the long definition, and the definition is the fallback.
        $this->assertSame('a place for money', $bank['senses'][0]['definition']);
        $this->assertSame('the land along the side of a river', $bank['senses'][1]['definition']);
        $this->assertSame(1, $bank['senses'][1]['senseindex']);
        $this->assertSame('I put my wages in the bank.', $bank['senses'][0]['modelsentence']);

        $this->assertEquals(
            (object) ['ja' => '銀行', 'es' => 'banco'],
            json_decode($bank['senses'][0]['translations'])
        );
        $this->assertEquals(
            (object) ['ja' => '給料を銀行に預けた。'],
            json_decode($bank['senses'][0]['modelsentencetranslations'])
        );
        // No sentences yet is an empty object, not an empty list.
        $this->assertSame('{}', $bank['senses'][1]['modelsentencetranslations']);

        $this->assertSame('xyzzy', $entries[1]['term']);
        $this->assertFalse($entries[1]['found']);
        $this->assertSame([], $entries[1]['senses']);
    }

    public function test_read_payload_other_language(): void {
        $entries = word_adder::read_payload($this->sample_payload(), 'ja');
        $senses = $entries[0]['senses'];

        $this->assertSame('銀行', $senses[0]['definition']);
        $this->assertTrue($senses[0]['hasdefinition']);
        // The river sense has no Japanese, and must not fall back to English.
        $this->assertSame('', $senses[1]['definition']);
        $this->assertFalse($senses[1]['hasdefinition']);

        // The English definition is kept as the source definition, whatever the definitions language.
        $this->assertSame('a place for money', $senses[0]['sourcedefinition']);
        $this->assertSame('the land along the side of a river', $senses[1]['sourcedefinition']);
    }

    public function test_read_payload_drops_repeated_senses(): void {
        $payload = json_encode([[
            'term' => 'umbrella',
            'count' => 3,
            'results' => [
                ['definition' => 'Thing you open over your head', 'example' => 'Use an umbrella when it rains'],
                ['definition' => 'Including many smaller things', 'example' => 'This company is an umbrella'],
                ['definition' => 'Thing you open over your head', 'example' => 'Use an umbrella when it rains'],
            ],
        ]]);
        $senses = word_adder::read_payload($payload, 'en')[0]['senses'];
        $this->assertCount(2, $senses);
        $this->assertSame([0, 1], array_column($senses, 'senseindex'));
    }

    public function test_read_payload_unreadable(): void {
        $this->assertNull(word_adder::read_payload('unable to fetch dictionary entries', 'en'));
        $this->assertNull(word_adder::read_payload('{"term":"bank"}', 'en'));
    }

    public function test_best_sense(): void {
        $entries = word_adder::read_payload($this->sample_payload(), 'es');
        $this->assertSame('banco', word_adder::best_sense($entries[0])['definition']);

        // Only the river sense has Spanish, so it is the one to take when the first has none.
        $entry = $entries[0];
        $entry['senses'][0]['hasdefinition'] = false;
        $this->assertSame('orilla', word_adder::best_sense($entry)['definition']);

        // A sense with no example sentence is passed over for a later one that has one.
        $entry = $entries[0];
        $entry['senses'][0]['modelsentence'] = '';
        $this->assertSame('orilla', word_adder::best_sense($entry)['definition']);

        // But it is taken when no sense has a sentence.
        $entry['senses'][1]['modelsentence'] = '';
        $this->assertSame('banco', word_adder::best_sense($entry)['definition']);

        $this->assertNull(word_adder::best_sense($entries[1]));
    }

    public function test_term_exists(): void {
        global $DB;
        $this->resetAfterTest();

        $DB->insert_record(constants::M_TERMSTABLE, (object) ['modid' => 7, 'term' => 'Bank', 'definition' => 'x']);
        $DB->insert_record(
            constants::M_TERMSTABLE,
            (object) ['modid' => 7, 'term' => 'river', 'definition' => 'x', 'deleted' => 1]
        );

        $this->assertTrue(utils::term_exists(7, 'bank'));
        $this->assertTrue(utils::term_exists(7, ' BANK '));
        $this->assertFalse(utils::term_exists(8, 'bank'));
        // A deleted term may be added again.
        $this->assertFalse(utils::term_exists(7, 'river'));
    }

    /**
     * Words come back from a lookup as they were typed, not lowercased as the dictionary sends them.
     */
    public function test_restore_case(): void {
        $entries = [
            ['term' => 'hund', 'found' => true, 'senses' => []],
            ['term' => 'schön', 'found' => true, 'senses' => []],
            ['term' => 'überraschung', 'found' => false, 'senses' => []],
            ['term' => 'stranger', 'found' => false, 'senses' => []],
        ];
        $restored = word_adder::restore_case($entries, ' Hund, schön,Überraschung ,');
        $this->assertSame(['Hund', 'schön', 'Überraschung', 'stranger'], array_column($restored, 'term'));
        // The rest of each entry is left alone.
        $this->assertTrue($restored[0]['found']);
        $this->assertFalse($restored[2]['found']);
    }

    /**
     * A word the dictionary could not look up is failed, not merely not found.
     */
    public function test_read_payload_failed(): void {
        $payload = json_encode([
            ['term' => 'schreibtisch', 'count' => 0, 'results' => [], 'failed' => true],
            ['term' => 'xyzzy', 'count' => 0, 'results' => []],
        ]);
        $entries = word_adder::read_payload($payload, 'en');
        $this->assertTrue($entries[0]['failed']);
        $this->assertFalse($entries[0]['found']);
        // An older dictionary sends no flag: the word simply is not there.
        $this->assertFalse($entries[1]['failed']);
        $this->assertFalse($entries[1]['found']);
        $this->assertFalse(word_adder::all_failed($entries));

        $this->assertTrue(word_adder::all_failed([$entries[0], $entries[0]]));
        $this->assertFalse(word_adder::all_failed([$entries[1]]));
        $this->assertFalse(word_adder::all_failed([]));
        // A word that was found is never failed.
        $found = word_adder::read_payload($this->sample_payload(), 'en');
        $this->assertFalse($found[0]['failed']);
        $this->assertFalse(word_adder::all_failed($found));
    }
}
