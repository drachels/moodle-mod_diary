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

use mod_diary\local\diarystats;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Diary statistics tests.
 *
 * @package mod_diary
 * @copyright 2026 AL Rachels (drachels@drachels.com)
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(diarystats::class)]
final class diarystats_test extends \advanced_testcase {
    /**
     * Common errors follow the Diary's matching settings unless the glossary entry is auto-linked.
     */
    public function test_common_errors_use_diary_matching_settings(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $glossary = $generator->create_module('glossary', ['course' => $course->id]);
        $glossarygenerator = $generator->get_plugin_generator('mod_glossary');
        $glossarygenerator->create_content($glossary, ['concept' => 'pita', 'usedynalink' => 0, 'fullmatch' => 0]);
        $glossarygenerator->create_content($glossary, ['concept' => 'Capital', 'usedynalink' => 0, 'casesensitive' => 0]);

        $diary = (object)[
            'errorcmid' => $glossary->cmid,
            'errorpercent' => 5,
            'errorfullmatch' => 1,
            'errorcasesensitive' => 1,
            'errorignorebreaks' => 0,
        ];
        $text = 'Capitalism and the capital city.';

        [$errors, , $penalty] = diarystats::get_common_errors($text, $diary);
        $this->assertSame([], $errors);
        $this->assertSame(0, $penalty);

        $diary->errorfullmatch = 0;
        $diary->errorcasesensitive = 0;
        [$errors] = diarystats::get_common_errors($text, $diary);
        $this->assertEqualsCanonicalizing(['Capital', 'pita'], array_keys($errors));

        // An auto-linked entry keeps its own glossary matching settings.
        $glossarygenerator->create_content($glossary, ['concept' => 'ism', 'usedynalink' => 1, 'fullmatch' => 0]);
        $diary->errorfullmatch = 1;
        $diary->errorcasesensitive = 1;
        [$errors] = diarystats::get_common_errors($text, $diary);
        $this->assertSame(['ism'], array_keys($errors));
    }

    /**
     * Prompt autograde rules accept any OR alternative in every match type.
     */
    public function test_autograde_rule_or_alternatives(): void {
        global $DB;
        $this->resetAfterTest();
        $promptid = 1;
        $rules = [
            'Next OR Then' => [0, 1],
            'Finally OR In the end' => [2, 0],
            '"First" OR "Last"' => [2, 0],
            'Moreover OR in the end,' => [1, 0],
            'Later, Afterwards OR Meanwhile' => [0, 1],
        ];
        $sortorder = 0;
        foreach ($rules as $phrase => [$matchtype, $fullmatch]) {
            $DB->insert_record('diary_prompt_autograde_rules', [
                'promptid' => $promptid, 'phrase' => $phrase, 'matchtype' => $matchtype,
                'fullmatch' => $fullmatch, 'weightpercent' => 10, 'sortorder' => $sortorder++,
            ]);
        }

        $result = diarystats::evaluate_prompt_autograde_rules('First, we ate. Then, in the end, we slept.', $promptid);
        $this->assertSame(['Later, Afterwards OR Meanwhile'], $result->missingphrases);

        // Full match applies to every alternative, so partial words do not count.
        $result = diarystats::evaluate_prompt_autograde_rules('Nextdoor, Athens, and Laterally.', $promptid);
        $this->assertContains('Next OR Then', $result->missingphrases);
        $this->assertContains('Later, Afterwards OR Meanwhile', $result->missingphrases);
    }
}
