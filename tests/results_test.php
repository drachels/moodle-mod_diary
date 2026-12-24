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

namespace mod_diary;

use mod_diary\local\results;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Diary report results tests.
 *
 * @package mod_diary
 * @copyright 2026 AL Rachels (drachels@drachels.com)
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(results::class)]
final class results_test extends \advanced_testcase {
    /**
     * A saved rating is only outdated when the rounded autograde rating differs from it.
     */
    public function test_autograde_rating_outdated(): void {
        $diary = (object)['enableautorating' => 1, 'assessed' => 1, 'scale' => 100];
        $entry = (object)['rating' => '85'];

        $this->assertFalse(results::autograde_rating_outdated($entry, $diary, 85.4));
        $this->assertTrue(results::autograde_rating_outdated($entry, $diary, 80));
        $this->assertFalse(results::autograde_rating_outdated((object)['rating' => null], $diary, 80));
        $this->assertFalse(results::autograde_rating_outdated($entry, $diary, ''));

        $scaled = (object)['enableautorating' => 1, 'assessed' => 1, 'scale' => -2];
        $this->assertFalse(results::autograde_rating_outdated($entry, $scaled, 80));
    }

    /**
     * Teachers are warned about settings changes, and about recalculated ratings only for autograde feedback.
     */
    public function test_autograde_warning(): void {
        global $DB;
        $this->resetAfterTest();

        $diary = (object)['enableautorating' => 1, 'assessed' => 1, 'scale' => 100, 'timemodified' => 100];
        $settings = get_string('autogradesettingschanged', 'diary');
        $autograde = str_replace('{$a->one}', '85', get_string('currpotrating', 'diary'));
        $manual = (object)[
            'rating' => 85, 'promptid' => 0, 'timemodified' => 50, 'timemarked' => 200, 'entrycomment' => 'Well done',
        ];
        $autograded = clone $manual;
        $autograded->entrycomment = $autograde;

        // Nothing changed, or only a hand-chosen rating differs.
        $this->assertSame('', results::autograde_warning($autograded, $diary, 85));
        $this->assertSame('', results::autograde_warning($manual, $diary, 80));

        // A rating saved with Add to feedback that autograde now calculates differently.
        $warning = results::autograde_warning($autograded, $diary, 80);
        $this->assertStringContainsString('80', $warning);
        $this->assertStringNotContainsString($settings, $warning);

        // Diary settings saved after rating warn for any rating.
        $diary->timemodified = 300;
        $warning = results::autograde_warning($manual, $diary, 85);
        $this->assertStringContainsString($settings, $warning);
        $this->assertStringNotContainsString('80', $warning);
        $this->assertStringContainsString('80', results::autograde_warning($manual, $diary, 80));

        // Settings saved after the entry was written but before it was rated do not warn.
        $diary->timemodified = 100;
        $this->assertSame('', results::autograde_warning($manual, $diary, 85));

        // A rating without timemarked falls back to the entry's timemodified.
        $unmarked = clone $manual;
        $unmarked->timemarked = 0;
        $this->assertStringContainsString($settings, results::autograde_warning($unmarked, $diary, 85));
        $unmarked->timemodified = 150;
        $this->assertSame('', results::autograde_warning($unmarked, $diary, 85));

        // Prompt autograde rules saved after rating.
        $prompted = clone $manual;
        $prompted->promptid = 987654;
        $this->assertSame('', results::autograde_warning($prompted, $diary, 85));
        $DB->insert_record('diary_prompt_autograde_rules', [
            'diaryid' => 1, 'promptid' => 987655, 'phrase' => 'Next', 'timemodified' => 300,
        ]);
        $prompted->promptid = 987655;
        $this->assertStringContainsString($settings, results::autograde_warning($prompted, $diary, 85));

        $diary->enableautorating = 0;
        $this->assertSame('', results::autograde_warning($prompted, $diary, 80));
    }
}
