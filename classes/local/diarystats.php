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
 * Diary stats utilities for Diary.
 *
 * 2020071700 Moved these functions from lib.php to here.
 *
 * @package   mod_diary
 * @copyright AL Rachels (drachels@drachels.com)
 * @copyright based on work by 2018 Gordon Bateson (gordon.bateson@gmail.com)
 * @copyright based on work by 2014 Dave Child
 * @copyright based on work by 2009 The Open University
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace mod_diary\local;

defined('MOODLE_INTERNAL') || die(); // phpcs:ignore

use mod_diary\local\diarystats;
use mod_diary\local\pluralise;
use mod_diary\local\syllables;
use stdClass;
use core_text;
use moodle_url;
use html_writer;

/**
 * Utility class for Diary stats.
 *
 * @package   mod_diary
 * @copyright AL Rachels (drachels@drachels.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class diarystats {
    /** @var Information about the latest response */
    protected $currentresponse = null;
    /**
     * These variables are only used if needed
     * to detect patterns in a student response.
     */
    /** @var array null */
    private static $aliases = null;
    /** @var array null */
    private static $metachars = null;
    /** @var array null */
    private static $flipmetachars = null;
    /** @var array null */
    private static $autoratepenaltys = null;
    /** @var bool|null Cache for diary_prompts.maxeditopens column availability. */
    private static $haspromptmaxeditopens = null;

    /**
     * Check whether prompt-level edit limit override column exists.
     *
     * This guards sites where code is newer than database schema.
     *
     * @return bool
     */
    public static function prompt_edit_limit_override_supported() {
        global $DB;

        if (self::$haspromptmaxeditopens !== null) {
            return self::$haspromptmaxeditopens;
        }

        $columns = $DB->get_columns('diary_prompts');
        self::$haspromptmaxeditopens = isset($columns['maxeditopens']);
        return self::$haspromptmaxeditopens;
    }

    /**
     * Get prompt-level edit limit override, if available.
     *
     * @param int $diaryid Diary id.
     * @param int $promptid Prompt id.
     * @return int|null Null means no override/inherit.
     */
    public static function get_prompt_edit_limit_override($diaryid, $promptid) {
        global $DB;

        $promptid = (int)$promptid;
        if ($promptid <= 0 || !self::prompt_edit_limit_override_supported()) {
            return null;
        }

        $promptlimit = $DB->get_field('diary_prompts', 'maxeditopens', ['id' => $promptid, 'diaryid' => (int)$diaryid]);
        if ($promptlimit === false || $promptlimit === null) {
            return null;
        }

        $promptlimit = (int)$promptlimit;
        return ($promptlimit >= 0) ? $promptlimit : null;
    }

    /**
     * Update the list of Common errors.
     *
     * @param string $text The cleaned plain text to search for errors.
     * @param array $diary The settings for this diary activity.
     * @return [$errors, count($errors) * $percent] An array of the common errors and percentage.
     */
    public static function get_common_errors($text, $diary) {
        global $DB;

        $errors = [];
        $matches = [];

        if (empty($diary->errorcmid)) {
            $cm = null;
        } else {
            $cm = get_coursemodule_from_id('', $diary->errorcmid);
        }

        if (empty($diary->errorpercent)) {
            $percent = 0;
        } else {
            $percent = $diary->errorpercent;
        }

        if ($cm) {
            $entryids = [];
            if ($entries = $DB->get_records('glossary_entries', ['glossaryid' => $cm->instance], 'concept')) {
                foreach ($entries as $entry) {
                    [$fullmatch, $casesensitive] = self::get_error_match_settings($entry, $diary);
                    if (
                        $match = self::glossary_diaryentry_search_text(
                            $entry->concept,
                            $text,
                            $fullmatch,
                            $casesensitive,
                            (int)$diary->errorignorebreaks
                        )
                    ) {
                        [$pos, $length, $match] = $match;
                        $errors[$match] = self::glossary_entry_link($cm->name, $entry, $match);
                        $matches[$pos] = (object)['pos' => $pos, 'length' => $length, 'match' => $match];
                    } else {
                        $entryids[] = $entry->id;
                    }
                }
            }

            if (count($entryids)) {
                [$select, $params] = $DB->get_in_or_equal($entryids);
                if ($aliases = $DB->get_records_select('glossary_alias', "entryid $select", $params)) {
                    foreach ($aliases as $alias) {
                        $entry = $entries[$alias->entryid];
                        [$fullmatch, $casesensitive] = self::get_error_match_settings($entry, $diary);
                        if (
                            $match = self::glossary_diaryentry_search_text(
                                $alias->alias,
                                $text,
                                $fullmatch,
                                $casesensitive,
                                (int)$diary->errorignorebreaks
                            )
                        ) {
                            [$pos, $length, $match] = $match;
                            $errors[$match] = self::glossary_entry_link($cm->name, $entry, $match);
                            $matches[$pos] = (object)['pos' => $pos, 'length' => $length, 'match' => $match];
                        }
                    }
                }
            }
        }

        $errortext = $text;
        if (count($matches)) {
            // Sort error $matches from last position to first position.
            krsort($matches);
            foreach ($matches as $match) {
                $pos = $match->pos;
                $length = $match->length;
                $match = $errors[$match->match]; // A link to the glossary.
                $errortext = substr_replace($errortext, $match, $pos, $length);
            }
        }

        if (count($errors)) {
            // Sort the matching errors by length (longest to shortest).
            // From https://stackoverflow.com/questions/3955536/php-sort-hash-array-by-key-length.
            $matches = array_keys($errors);
            $lengths = array_map('core_text::strlen', $matches);
            array_multisort($lengths, SORT_DESC, $matches);

            // Remove matches that are substrings of longer matches.
            if (!$diary->errorfullmatch) {
                $keys = [];
                foreach ($matches as $match) {
                    $search = '/^' . preg_quote($match, '/') . '.+/iu';
                    $search = preg_grep($search, $matches);
                    if (count($search)) {
                        unset($errors[$match]);
                    } else {
                        $keys[] = $match;
                    }
                }
            }
        }
        return [$errors, $errortext, count($errors) * $percent];
    }

    /**
     * Get the full-word and case matching settings to use for a common error glossary entry.
     *
     * Glossary entries that are auto-linked keep their own matching settings. Otherwise,
     * the Diary's Error matching behavior settings are used.
     *
     * @param stdClass $entry The glossary entry.
     * @param stdClass $diary The settings for this diary activity.
     * @return int[] [$fullmatch, $casesensitive]
     */
    public static function get_error_match_settings($entry, $diary) {
        if (empty($entry->usedynalink)) {
            return [(int)!empty($diary->errorfullmatch), (int)!empty($diary->errorcasesensitive)];
        }
        return [(int)$entry->fullmatch, (int)$entry->casesensitive];
    }

    /**
     * glossary_diaryentry_search_text
     *
     * @param string $search
     * @param string $text
     * @param int $fullmatch
     * @param int $casesensitive
     * @param int $ignorebreaks
     * @return string the matching substring in $text or ""
     */
    public static function glossary_diaryentry_search_text(
        $search,
        $text,
        $fullmatch = 0,
        $casesensitive = 0,
        $ignorebreaks = 0
    ) {
        return self::search_text($search, $text, $fullmatch, $casesensitive, $ignorebreaks);
    }

    /**
     * Store information about latest response to this entry.
     *
     * @param  string $glossaryname
     * @param  string $entry
     * @param  string $text
     * @return void, but will update currentresponse property of this object.
     */
    public static function glossary_entry_link($glossaryname, $entry, $text) {
        $params =
            [
                'eid' => $entry->id,
                'displayformat' => 'dictionary',
            ];
        $url = new moodle_url('/mod/glossary/showentry.php', $params);
        $params =
            [
                'target' => '_blank',
                'title' => $glossaryname . ': ' . $entry->concept,
                'class' => 'glossary autolink concept glossaryid' . $entry->glossaryid,
            ];
        return html_writer::link($url, $text, $params);
    }

    /**
     * Convert current entry to_plain_text.
     *
     * @param string $text The current text of this Diary entry.
     * @param string $format
     * @param array $options
     */
    public static function to_plain_text($text, $format, $options = ['noclean' => 'true']) {
        if (empty($text)) {
            return '';
        }
        // The following call to html_to_text uses the option that strips out
        // all URLs, but format_text complains if it finds @@PLUGINFILE@@ tokens.
        // So, we need to replace @@PLUGINFILE@@ with a real URL, but it doesn't
        // matter what. We use http://example.com/.
        $text = str_replace('@@PLUGINFILE@@/', 'http://example.com/', $text);
        $plaintext = html_to_text(format_text($text, $format, $options), 0, false);
        $plaintext = self::standardize_white_space($plaintext);
        return $plaintext;
    }

    /**
     * Convert non-breaking spaces to standardize_white_space($text).
     *
     * @param string $text string The text of the current diary entry.
     * @return string $text
     */
    public static function standardize_white_space($text) {
        // Standardize white space in $text.
        // Html-entity for non-breaking space, $nbsp;,
        // is converted to a unicode character, "\xc2\xa0",
        // that can be simulated by two ascii chars (194,160).
        $text = str_replace(chr(194) . chr(160), ' ', $text);
        $text = preg_replace('/[ \t]+/', ' ', trim($text));
        $text = preg_replace('/( *[\x0A-\x0D]+ *)+/s', "\n", $text);
        return $text;
    }

    /**
     * Execute search_text once for each glossary entry.
     *
     * @param string $search Glossary entry to search for in $text.
     * @param string $text Complete text of the current entry.
     * @param int $fullmatch
     * @param int $casesensitive
     * @param int $ignorebreaks
     * @return boolean TRUE if $text matches the $match; otherwise FALSE;
     */
    public static function search_text($search, $text, $fullmatch = false, $casesensitive = false, $ignorebreaks = true) {
        $text = trim($text);
        if ($text == '') {
            return false; // Unexpected?
        }
        $search = trim($search);
        if ($search == '') {
            return false; // Should not happen!
        }

        if (self::$aliases === null) {
            // Human readable aliases for regexp strings.
            self::$aliases =
                [
                    ' OR ' => '|',
                    ' OR' => '|',
                    'OR ' => '|',
                    ' , ' => '|',
                    ' ,' => '|',
                    ', ' => '|',
                    ',' => '|',
                    ' AND ' => '\\b.*\\b',
                    ' AND' => '\\b.*\\b',
                    'AND ' => '\\b.*\\b',
                    ' ANY ' => '\\b.*\\b',
                    ' ANY' => '\\b.*\\b',
                    'ANY ' => '\\b.*\\b',
                ];

            // Allowable regexp strings and their internal aliases.
            self::$metachars =
                [
                    '^' => 'CARET',
                    '$' => 'DOLLAR',
                    '.' => 'DOT',
                    '?' => 'QUESTION_MARK',
                    '*' => 'ASTERISK',
                    '+' => 'PLUS_SIGN',
                    '|' => 'VERTICAL_BAR',
                    '-' => 'HYPHEN',
                    ':' => 'COLON',
                    '!' => 'EXCLAMATION_MARK',
                    '=' => 'EQUALS_SIGN',
                    '(' => 'OPEN_ROUND',
                    ')' => 'CLOSE_ROUND',
                    '[' => 'OPEN_SQUARE',
                    ']' => 'CLOSE_SQUARE',
                    '{' => 'OPEN_CURLY',
                    '}' => 'CLOSE_CURLY',
                    '<' => 'OPEN_ANGLE',
                    '>' => 'CLOSE_ANGLE',
                    '\\' => 'BACKSLASH',
                ];
            self::$flipmetachars = array_flip(self::$metachars);
        }

        $regexp = strtr($search, self::$aliases);
        $regexp = strtr($regexp, self::$metachars);
        $regexp = preg_quote($regexp, '/');
        $regexp = strtr($regexp, self::$flipmetachars);
        if ($fullmatch) {
            $regexp = "\\b(?:$regexp)\\b";
        }
        $regexp = "/$regexp/u"; // Unicode match.
        if (empty($casesensitive)) {
            $regexp .= 'i';
        }
        if ($ignorebreaks) {
            $regexp .= 's';
        }
        // I think this is a problem with common errors as it only counts ONE error although there may be many.
        if (preg_match($regexp, $text, $match, PREG_OFFSET_CAPTURE)) {
            [$match, $offset] = $match[0];
            $length = strlen($match);
            if (core_text::strlen($search) < core_text::strlen($match)) {
                $match = $search;
            }
            return [$offset, $length, $match];
        } else {
            return ''; // No matches.
        }
    }

    /**
     * Evaluate prompt autograde rules against entry text.
     *
     * @param string $text Plain entry text.
     * @param int $promptid Prompt id.
     * @return stdClass
     */
    public static function evaluate_prompt_autograde_rules($text, $promptid) {
        $result = (object)[
            'rulecount' => 0,
            'matchedcount' => 0,
            'missingcount' => 0,
            'requiredmissing' => 0,
            'missingphrases' => [],
            'totalweight' => 0,
            'matchedweight' => 0,
            'penalty' => 0,
        ];

        if (empty($promptid)) {
            return $result;
        }

        $rules = prompts::get_autograde_rules((int)$promptid);
        if (empty($rules)) {
            return $result;
        }

        foreach ($rules as $rule) {
            $phrase = trim((string)$rule->phrase);
            if ($phrase === '') {
                continue;
            }

            $result->rulecount++;
            $weight = max(0, (int)$rule->weightpercent);
            $result->totalweight += $weight;

            $matched = false;
            foreach (self::get_autograde_rule_alternatives($phrase) as $alternative) {
                if (self::autograde_rule_alternative_matches($alternative, $text, $rule)) {
                    $matched = true;
                    break;
                }
            }

            if ($matched) {
                $result->matchedcount++;
                $result->matchedweight += $weight;
            } else {
                $result->missingcount++;
                $result->penalty += $weight;
                // Only surface the phrase to students if the rule is not hidden.
                if (!isset($rule->studentvisible) || !empty($rule->studentvisible)) {
                    $result->missingphrases[] = $phrase;
                }
                if (!empty($rule->required)) {
                    $result->requiredmissing++;
                }
            }
        }

        return $result;
    }

    /**
     * Split a prompt autograde rule phrase into its OR alternatives.
     *
     * Alternatives are separated by an uppercase OR surrounded by white space.
     * Double quotes around an alternative are removed.
     *
     * @param string $phrase The rule phrase.
     * @return string[] The non-empty alternatives.
     */
    public static function get_autograde_rule_alternatives($phrase) {
        $alternatives = [];
        foreach (preg_split('/\s+OR\s+/u', trim((string)$phrase)) as $alternative) {
            $alternative = trim($alternative);
            if (preg_match('/^(?:"(.+)"|\x{201C}(.+)\x{201D})$/us', $alternative, $quoted)) {
                $alternative = trim($quoted[1] !== '' ? $quoted[1] : $quoted[2]);
            }
            if ($alternative !== '') {
                $alternatives[] = $alternative;
            }
        }
        return $alternatives;
    }

    /**
     * Whether one alternative of a prompt autograde rule matches the entry text.
     *
     * @param string $alternative One alternative from the rule phrase.
     * @param string $text Plain entry text.
     * @param stdClass $rule The prompt autograde rule.
     * @return bool
     */
    protected static function autograde_rule_alternative_matches($alternative, $text, $rule) {
        $matchtype = (int)$rule->matchtype;
        if ($matchtype === 2) {
            $modifiers = 'u';
            if (empty($rule->casesensitive)) {
                $modifiers .= 'i';
            }
            if (!empty($rule->ignorebreaks)) {
                $modifiers .= 's';
            }
            $regexp = '/' . str_replace('/', '\\/', $alternative) . '/' . $modifiers;
            $test = @preg_match($regexp, $text);
            if ($test === false) {
                return !empty(self::search_text($alternative, $text, false, $rule->casesensitive, $rule->ignorebreaks));
            }
            return ($test === 1);
        }

        if ($matchtype === 1) {
            // Exact mode means literal phrase search (no alias expansion and no regex parsing).
            $haystack = (string)$text;
            $needle = $alternative;
            if (!empty($rule->ignorebreaks)) {
                $haystack = preg_replace('/\s+/u', ' ', $haystack);
                $needle = preg_replace('/\s+/u', ' ', $needle);
            }
            if (empty($rule->casesensitive)) {
                $haystack = core_text::strtolower($haystack);
                $needle = core_text::strtolower($needle);
            }
            return (core_text::strpos($haystack, $needle) !== false);
        }

        return !empty(self::search_text(
            $alternative,
            $text,
            (int)$rule->fullmatch,
            $rule->casesensitive,
            $rule->ignorebreaks
        ));
    }

    /**
     * Update the diary statistics for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @param array $diary The diary info for this entry.
     * @return string $currentstats String with table of current statistics.
     */
    public static function get_diary_stats($entry, $diary) {
        global $CFG, $DB, $OUTPUT;
        $precision = 1;

        // 20221021 Added to show prompt ID or not in use status.
        if ($entry->promptid > 0) {
            $promptid = $entry->promptid;
            $promptused = get_string('writingpromptused', 'diary', $entry->promptid);
            $prompt = $DB->get_record(
                'diary_prompts',
                [
                    'id' => $promptid,
                    'diaryid' => $diary->id,
                ]
            );

            $settingsused =
                (object)[
                    'promptused' => $promptused,
                    'minchar' => $prompt->minchar,
                    'maxchar' => $prompt->maxchar,
                    'minmaxcharpercent' => $prompt->minmaxcharpercent,
                    'minword' => $prompt->minword,
                    'maxword' => $prompt->maxword,
                    'minmaxwordpercent' => $prompt->minmaxwordpercent,
                    'minsentence' => $prompt->minsentence,
                    'maxsentence' => $prompt->maxsentence,
                    'minmaxsentencepercent' => $prompt->minmaxsentencepercent,
                    'minparagraph' => $prompt->minparagraph,
                    'maxparagraph' => $prompt->maxparagraph,
                    'minmaxparagraphpercent' => $prompt->minmaxparagraphpercent,
                ];
        } else {
            $promptused = get_string('writingpromptnotused', 'diary');
            $prompt = '';
            $settingsused =
                (object)[
                    'promptused' => $promptused,
                    'minchar' => $diary->mincharacterlimit,
                    'maxchar' => $diary->maxcharacterlimit,
                    'minmaxcharpercent' => $diary->minmaxcharpercent,
                    'minword' => $diary->minwordlimit,
                    'maxword' => $diary->maxwordlimit,
                    'minmaxwordpercent' => $diary->minmaxwordpercent,
                    'minsentence' => $diary->minsentencelimit,
                    'maxsentence' => $diary->maxsentencelimit,
                    'minmaxsentencepercent' => $diary->minmaxsentpercent,
                    'minparagraph' => $diary->minparagraphlimit,
                    'maxparagraph' => $diary->maxparagraphlimit,
                    'minmaxparagraphpercent' => $diary->minmaxparapercent,
                ];
        }

        // Temporary error fix.
        $errors = [];

        $temp = [];
        $text = self::to_plain_text($entry->text, $entry->format);
        [$errors, $errortext, $erropercent] = self::get_common_errors($text, $diary);
        $phraseeval = self::evaluate_prompt_autograde_rules($text, (int)$entry->promptid);
        $diarystats =
            (object)[
                'words' => self::get_stats_words($text),
                'characters' => self::get_stats_chars($text),
                'sentences' => self::get_stats_sentences($text),
                'paragraphs' => self::get_stats_paragraphs($text),
                'uniquewords' => self::get_stats_uniquewords($text),
                'minmaxpercent' => 0,
                'shortwords' => 0,
                'mediumwords' => 0,
                'longwords' => 0,
                'item' => 0,
                'itempercent' => 0,
                'fogindex' => 0,
                'commonerrors' => count($errors),
                'commonpercent' => 0,
                'lexicaldensity' => 0,
                'charspersentence' => 0,
                'wordspersentence' => 0,
                'longwordspersentence' => 0,
                'sentencesperparagraph' => 0,
                'totalsyllabels' => 0,
                'newtotalsyllabels' => 0,
                'fkgrade' => 0,
                'freadease' => 0,
            ];

        if ($diarystats->words) {
            $diarystats->lexicaldensity = number_format(($diarystats->uniquewords / $diarystats->words) * 100, 2, '.', '') . '%';
            [$diarystats->shortwords,
                 $diarystats->mediumwords,
                 $diarystats->longwords,
                 $diarystats->totalsyllabels]
                 = self::get_stats_longwords($text);
        }
        if ($diarystats->sentences) {
            $diarystats->charspersentence = round($diarystats->characters / $diarystats->sentences, $precision);
            $diarystats->wordspersentence = round($diarystats->words / $diarystats->sentences, $precision);
            $diarystats->longwordspersentence = round($diarystats->longwords / $diarystats->sentences, $precision);
            $diarystats->fkgrade = max(round(0.39 *
                                  ($diarystats->words / $diarystats->sentences) + 11.8 *
                                  ($diarystats->totalsyllabels / max($diarystats->words, 1)) - 15.59, $precision), 0);
            $diarystats->freadease = round(206.835 - 1.015 *
                                    ($diarystats->words / $diarystats->sentences) - 84.6 *
                                    ($diarystats->totalsyllabels / max($diarystats->words, 1)), $precision);
        }
        if ($diarystats->wordspersentence) {
            $diarystats->fogindex = ($diarystats->wordspersentence + $diarystats->longwordspersentence);
            $diarystats->fogindex = round($diarystats->fogindex * 0.4, $precision);
        }
        if ($diarystats->paragraphs) {
            $diarystats->sentencesperparagraph = round($diarystats->sentences / $diarystats->paragraphs, $precision);
        }
        if ($diarystats->commonerrors) {
            $diarystats->commonpercent = $diarystats->commonerrors * $diary->errorpercent;
        }

        $shortwordshelp = $OUTPUT->help_icon('shortwords', 'diary');
        $mediumwordshelp = $OUTPUT->help_icon('mediumwords', 'diary');
        $longwordshelp = $OUTPUT->help_icon('longwords', 'diary');
        $lexicaldensityhelp = $OUTPUT->help_icon('lexicaldensity', 'diary');
        $fkgradehelp = $OUTPUT->help_icon('fkgrade', 'diary');
        $freadingeasehelp = $OUTPUT->help_icon('freadingease', 'diary');
        $fogindexhelp = $OUTPUT->help_icon('fogindex', 'diary');
        $metricrequirements = [];
        $metricvalues = [];
        if (function_exists('diary_get_metric_requirements')) {
            $metricrequirements = \diary_get_metric_requirements((int)$diary->id);
        }
        if (!empty($metricrequirements) && function_exists('diary_calculate_entry_metrics')) {
            $metricvalues = \diary_calculate_entry_metrics($entry);
        }
        $formatmetricnumber = static function (float $number): string {
            return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
        };
        $buildmetriccell = static function (
            string $metrickey,
            string $basecontent
        ) use (
            $metricrequirements,
            $metricvalues,
            $formatmetricnumber
        ): string {
            $cellclass = '';
            $notemarkup = '';
            if (array_key_exists($metrickey, $metricrequirements)) {
                $rule = $metricrequirements[$metrickey];
                $operator = ((int)($rule['operator'] ?? 0) === 1) ? '<=' : '>=';
                $target = (float)($rule['value'] ?? 0.0);
                $actual = isset($metricvalues[$metrickey]) ? (float)$metricvalues[$metrickey] : 0.0;
                $penalty = max((int)($rule['penalty'] ?? 1), 0);
                $ismeeting = ((int)($rule['operator'] ?? 0) === 1) ? ($actual <= $target) : ($actual >= $target);
                $cellclass = $ismeeting ? 'table-success' : 'table-danger';
                $pointlabel = get_string(
                    ($penalty === 1)
                        ? 'completionmetricstudentpointsingular'
                        : 'completionmetricstudentpointplural',
                    'diary'
                );
                $stringparams = (object)[
                    'target' => $formatmetricnumber($target),
                    'penalty' => $penalty,
                    'pointlabel' => $pointlabel,
                ];
                if ($ismeeting) {
                    $stringkey = ($operator === '<=')
                        ? 'completionmetricstudentmetatmost'
                        : 'completionmetricstudentmetatleast';
                } else {
                    $stringkey = ($operator === '<=')
                        ? 'completionmetricstudentneedsworkatmost'
                        : 'completionmetricstudentneedsworkatleast';
                }
                $requirementtext = get_string($stringkey, 'diary', $stringparams);
                if ($ismeeting) {
                    $notemarkup = '<br>' . s($requirementtext);
                } else {
                    $notemarkup = '<br><span class="diary-stat-highlight">' . s($requirementtext) . '</span>';
                }
            }

            $classattr = ($cellclass === '') ? '' : ' class="' . $cellclass . '"';
            return '<td' . $classattr . '>' . $basecontent . $notemarkup . '</td>';
        };

        // 20210812 Show/hide statistics for each entry. 20220903 Total re-write of code.
        if ($diary->enablestats) {
            if ($prompt) {
                $tempminc = $settingsused->minchar . get_string('min', 'diary');
                $tempmaxc = $settingsused->maxchar . get_string('max', 'diary');
            } else {
                // 20220904 Code for auto-rating calculation w/regard min/max character limits.
                $tempminc = $diary->mincharacterlimit . get_string('min', 'diary');
                $tempmaxc = $diary->maxcharacterlimit . get_string('max', 'diary');
            }

            $autocharacters = '';
            $item = 'characters';
            if ($diary->enableautorating && $settingsused->minchar > 0 && $diarystats->characters) {
                if (
                    ((max($settingsused->minchar - $diarystats->characters, 0))
                    * $settingsused->minmaxcharpercent) <> 0
                ) {
                    $autocharacters = '<span class="diary-stat-highlight">' . get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minchar,
                        'two' => $item,
                        'three' => $settingsused->minmaxcharpercent,
                        'four' => $diarystats->characters,
                        'five' => (max($settingsused->minchar - $diarystats->characters, 0)),
                        'six' => ((max($settingsused->minchar - $diarystats->characters, 0))
                                 * $settingsused->minmaxcharpercent),
                        ]
                    )
                        . '</span>';
                } else {
                    $autocharacters = get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minchar,
                        'two' => $item,
                        'three' => $settingsused->minmaxcharpercent,
                        'four' => $diarystats->characters,
                        'five' => (max($settingsused->minchar - $diarystats->characters, 0)),
                        'six' => ((max($settingsused->minchar - $diarystats->characters, 0))
                                 * $settingsused->minmaxcharpercent),
                        ]
                    );
                }
            }
            if ($diary->enableautorating && $settingsused->maxchar > 0 && $diarystats->characters > $settingsused->maxchar) {
                $autocharacters = '<span class="diary-stat-highlight">' . get_string(
                    'autoratingovermaxitemdetails',
                    'diary',
                    ['one' => $settingsused->maxchar,
                    'two' => $item,
                    'three' => $settingsused->minmaxcharpercent,
                    'four' => $diarystats->characters,
                    'five' => (max($diarystats->characters - $settingsused->maxchar, 0)),
                    'six' => ((max($diarystats->characters - $settingsused->maxchar, 0))
                             * $settingsused->minmaxcharpercent),
                    ]
                )
                    . '</span>';
            }

            // 20220904 Code for auto-rating calculation w/regard min/max word limits.
            $tempminw = $settingsused->minword . get_string('min', 'diary');
            $tempmaxw = $settingsused->maxword . get_string('max', 'diary');

            $autowords = '';
            $item = 'words';
            if ($diary->enableautorating && $settingsused->minword > 0 && $diarystats->words) {
                if (((max($settingsused->minword - $diarystats->words, 0)) * $settingsused->minmaxwordpercent) <> 0) {
                    $autowords = '<span class="diary-stat-highlight">' . get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minword,
                        'two' => $item,
                        'three' => $settingsused->minmaxwordpercent,
                        'four' => $diarystats->words,
                        'five' => (max($settingsused->minword - $diarystats->words, 0)),
                        'six' => ((max($settingsused->minword - $diarystats->words, 0))
                                 * $settingsused->minmaxwordpercent),
                        ]
                    )
                        . '</span>';
                } else {
                    $autowords = get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minword,
                        'two' => $item,
                        'three' => $settingsused->minmaxwordpercent,
                        'four' => $diarystats->words,
                        'five' => (max($settingsused->minword - $diarystats->words, 0)),
                        'six' => ((max($settingsused->minword - $diarystats->words, 0))
                                 * $settingsused->minmaxwordpercent),
                        ]
                    );
                }
            }
            if ($diary->enableautorating && $settingsused->maxword > 0 && $diarystats->words > $settingsused->maxword) {
                $autowords = '<span class="diary-stat-highlight">' . get_string(
                    'autoratingovermaxitemdetails',
                    'diary',
                    ['one' => $settingsused->maxword,
                    'two' => $item,
                    'three' => $settingsused->minmaxwordpercent,
                    'four' => $diarystats->words,
                    'five' => (max($diarystats->words - $settingsused->maxword, 0)),
                    'six' => ((max($diarystats->words - $settingsused->maxword, 0))
                             * $settingsused->minmaxwordpercent),
                    ]
                )
                    . '</span>';
            }

            // 20220904 Code for auto-rating calculation w/regard min/max sentence limits.
            $tempmins = $settingsused->minsentence . get_string('min', 'diary');
            $tempmaxs = $settingsused->maxsentence . get_string('max', 'diary');

            $autosentences = '';
            $item = 'sentences';
            if ($diary->enableautorating && $settingsused->minsentence > 0 && $diarystats->sentences) {
                if (
                    ((max($settingsused->minsentence - $diarystats->sentences, 0))
                    * $settingsused->minmaxsentencepercent) <> 0
                ) {
                    $autosentences = '<span class="diary-stat-highlight">' . get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minsentence,
                        'two' => $item,
                        'three' => $settingsused->minmaxsentencepercent,
                        'four' => $diarystats->sentences,
                        'five' => (max($settingsused->minsentence - $diarystats->sentences, 0)),
                        'six' => ((max($settingsused->minsentence - $diarystats->sentences, 0))
                                 * $settingsused->minmaxsentencepercent),
                        ]
                    )
                        . '</span>';
                } else {
                    $autosentences = get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minsentence,
                        'two' => $item,
                        'three' => $settingsused->minmaxsentencepercent,
                        'four' => $diarystats->sentences,
                        'five' => (max($settingsused->minsentence - $diarystats->sentences, 0)),
                        'six' => ((max($settingsused->minsentence - $diarystats->sentences, 0))
                                 * $settingsused->minmaxsentencepercent),
                        ]
                    );
                }
            }
            if (
                $diary->enableautorating
                && $settingsused->maxsentence > 0
                && $diarystats->sentences > $settingsused->maxsentence
            ) {
                    $autosentences = '<span class="diary-stat-highlight">' . get_string(
                        'autoratingovermaxitemdetails',
                        'diary',
                        ['one' => $settingsused->maxsentence,
                        'two' => $item,
                        'three' => $settingsused->minmaxsentencepercent,
                        'four' => $diarystats->sentences,
                        'five' => (max($diarystats->sentences - $settingsused->maxsentence, 0)),
                        'six' => ((max($diarystats->sentences - $settingsused->maxsentence, 0))
                             * $settingsused->minmaxsentencepercent),
                        ]
                    )
                        . '</span>';
            }

            // 20220904 Code for auto-rating calculation w/regard min/max paragraph limits.
            $tempminp = $settingsused->minparagraph . get_string('min', 'diary');
            $tempmaxp = $settingsused->maxparagraph . get_string('max', 'diary');

            $autoparagraphs = '';
            $item = 'paragraphs';
            if ($diary->enableautorating && $settingsused->minparagraph > 0 && $diarystats->paragraphs) {
                if (
                    ((max($settingsused->minparagraph - $diarystats->paragraphs, 0))
                    * $settingsused->minmaxparagraphpercent) <> 0
                ) {
                    $autoparagraphs = '<span class="diary-stat-highlight">' . get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minparagraph,
                        'two' => $item,
                        'three' => $settingsused->minmaxparagraphpercent,
                        'four' => $diarystats->paragraphs,
                        'five' => (max($settingsused->minparagraph - $diarystats->paragraphs, 0)),
                        'six' => ((max($settingsused->minparagraph - $diarystats->paragraphs, 0))
                                 * $settingsused->minmaxparagraphpercent),
                        ]
                    )
                        . '</span>';
                } else {
                    $autoparagraphs = get_string(
                        'autoratingbelowmaxitemdetails',
                        'diary',
                        ['one' => $settingsused->minparagraph,
                        'two' => $item,
                        'three' => $settingsused->minmaxparagraphpercent,
                        'four' => $diarystats->paragraphs,
                        'five' => (max($settingsused->minparagraph - $diarystats->paragraphs, 0)),
                        'six' => ((max($settingsused->minparagraph - $diarystats->paragraphs, 0))
                                 * $settingsused->minmaxparagraphpercent),
                        ]
                    );
                }
            }
            if (
                $diary->enableautorating
                && $settingsused->maxparagraph > 0
                && $diarystats->paragraphs > $settingsused->maxparagraph
            ) {
                $autoparagraphs = '<span class="diary-stat-highlight">' . get_string(
                    'autoratingovermaxitemdetails',
                    'diary',
                    ['one' => $settingsused->maxparagraph,
                    'two' => $item,
                    'three' => $settingsused->minmaxparagraphpercent,
                    'four' => $diarystats->paragraphs,
                    'five' => (max($diarystats->paragraphs - $settingsused->maxparagraph, 0)),
                    'six' => ((max($diarystats->paragraphs - $settingsused->maxparagraph, 0))
                             * $settingsused->minmaxparagraphpercent),
                    ]
                )
                    . '</span>';
            }

            // 20210703 Consolidated the table here so using one instance instead of two.
            // 20221021 Changed td 3 to show prompt ID or not in use status. Moved percents to td 4.
            // 20210703 Consolidated the table here so using one instance instead of two.
            $limitssummary =
                'C ' . $settingsused->minchar . '/' . $settingsused->maxchar
                . ' (' . $settingsused->minmaxcharpercent . '%), '
                . 'W ' . $settingsused->minword . '/' . $settingsused->maxword
                . ' (' . $settingsused->minmaxwordpercent . '%), '
                . 'S ' . $settingsused->minsentence . '/' . $settingsused->maxsentence
                . ' (' . $settingsused->minmaxsentencepercent . '%), '
                . 'P ' . $settingsused->minparagraph . '/' . $settingsused->maxparagraph
                . ' (' . $settingsused->minmaxparagraphpercent . '%)';
            $percentsummary = 'C ' . $settingsused->minmaxcharpercent
                . '%, W ' . $settingsused->minmaxwordpercent
                . '%, S ' . $settingsused->minmaxsentencepercent
                . '%, P ' . $settingsused->minmaxparagraphpercent
                . '%, Ce ' . $diary->errorpercent . '%';

            $currentstats = '<table class="generaltable diary-stats-table">'
                . '<tr class="diary-stats-meta">'
                . '<td class="diary-stats-col">'
                . get_string('timecreated', 'diary') . ': ' . userdate($entry->timecreated)
                . '</td>'
                . '<td class="diary-stats-col">'
                . get_string('lastedited') . ': ' . userdate($entry->timemodified)
                . '</td>'
                . '<td class="diary-stats-col">' . $settingsused->promptused . '; ' . $limitssummary . '</td>'
                . '<td class="diary-stats-col">'
                . get_string('autoratingitempercentset', 'diary', $percentsummary)
                . '; ' . get_string('commonerrorpercentset', 'diary', $diary->errorpercent)
                . '</td></tr>';

            // 20211007 An output experiment check to see if there is any text.
            if ($diarystats->uniquewords > 0) {
                $currentstats .= '<tr><td>' . get_string('chars', 'diary') . ' '
                        . $tempminc . '/' . $diarystats->characters . '/' . $tempmaxc . '<br>' . $autocharacters . '</td>'
                    . '<td>' . get_string('words', 'diary') . ' '
                        . $tempminw . '/' . $diarystats->words . '/' . $tempmaxw . '<br>' . $autowords . '</td>'
                    . '<td>' . get_string('sentences', 'diary')
                        . ' ' . $tempmins . '/' . $diarystats->sentences . '/' . $tempmaxs . '<br>' . $autosentences . '</td>'
                    . '<td>' . get_string('paragraphs', 'diary')
                        . ' ' . $tempminp . '/' . $diarystats->paragraphs . '/' . $tempmaxp
                        . '<br>' . $autoparagraphs . '</td></tr>'
                . '<tr>'
                    . $buildmetriccell('uniquewords', get_string('uniquewords', 'diary') . ' ' . $diarystats->uniquewords)
                    . $buildmetriccell(
                        'shortwords',
                        get_string('shortwords', 'diary')
                        . ' ' . $shortwordshelp . ' '
                        . $diarystats->shortwords
                        . ' (' . number_format($diarystats->shortwords / $diarystats->uniquewords * 100, 2, '.', '')
                        . '%)'
                    )
                    . $buildmetriccell(
                        'mediumwords',
                        get_string('mediumwords', 'diary')
                        . ' ' . $mediumwordshelp . ' '
                        . $diarystats->mediumwords
                        . ' (' . number_format($diarystats->mediumwords / $diarystats->uniquewords * 100, 2, '.', '')
                        . '%)'
                    )
                    . $buildmetriccell(
                        'longwords',
                        get_string('longwords', 'diary')
                        . ' ' . $longwordshelp . ' '
                        . $diarystats->longwords
                        . ' (' . number_format($diarystats->longwords / $diarystats->uniquewords * 100, 2, '.', '')
                        . '%)'
                    )
                    . '</tr>'
                . '<tr>'
                    . $buildmetriccell(
                        'charspersentence',
                        get_string('charspersentence', 'diary') . ' ' . $diarystats->charspersentence
                    )
                    . $buildmetriccell(
                        'sentencesperparagraph',
                        get_string('sentencesperparagraph', 'diary') . ' ' . $diarystats->sentencesperparagraph
                    )
                    . $buildmetriccell(
                        'wordspersentence',
                        get_string('wordspersentence', 'diary') . ' ' . $diarystats->wordspersentence
                    )
                    . $buildmetriccell(
                        'longwordspersentence',
                        get_string('longwordspersentence', 'diary') . ' ' . $diarystats->longwordspersentence
                    )
                    . '</tr>'
                . '<tr>'
                    . $buildmetriccell('totalsyllables', get_string('totalsyllables', 'diary', $diarystats->totalsyllabels) . ' ')
                    . $buildmetriccell(
                        'avgsyllperword',
                        get_string(
                            'avgsylperword',
                            'diary',
                            number_format($diarystats->totalsyllabels / $diarystats->uniquewords, 2, '.', '')
                        )
                    )
                    . $buildmetriccell(
                        'avgwordlenchar',
                        get_string(
                            'avgwordlenchar',
                            'diary',
                            number_format($diarystats->characters / $diarystats->words, 2, '.', '')
                        )
                    )
                    . $buildmetriccell(
                        'avgwordpara',
                        get_string(
                            'avgwordpara',
                            'diary',
                            number_format($diarystats->words / $diarystats->paragraphs, 1, '.', '')
                        ) . ' '
                    )
                    . '</tr>'
                . '<tr>'
                    . $buildmetriccell(
                        'lexicaldensity',
                        get_string('lexicaldensity', 'diary')
                        . ' ' . $lexicaldensityhelp . ' '
                        . $diarystats->lexicaldensity
                    )
                    . $buildmetriccell(
                        'fkgrade',
                        get_string('fkgrade', 'diary')
                        . ' ' . $fkgradehelp . ' '
                        . $diarystats->fkgrade . ' '
                    )
                    . $buildmetriccell(
                        'freadingease',
                        get_string('freadingease', 'diary')
                        . ' ' . $freadingeasehelp . ' '
                        . $diarystats->freadease . ' '
                    )
                    . $buildmetriccell(
                        'fogindex',
                        get_string('fogindex', 'diary')
                        . ' ' . $fogindexhelp . ' '
                        . $diarystats->fogindex
                    )
                    . '</tr>';

                // 20211224 Moved return to prevent undefined variable: currentstats warning.
                return $currentstats;
            } else {
                $currentstats = '<table class="generaltable diary-stats-table">';
                $currentstats .= '<tr><td>' . get_string('notextdetected', 'diary') . '</td><td> </td><td> </td><td> </td></tr>';
                return $currentstats;
            }
            // 20211212 Moved the echo's to results file so they can be used by the new, Add to feedback, button.
        } else {
            // 20211230 If enablestats is off but autorating is on, we still need to define the start of the table.
            $currentstats = '<table class="generaltable">';
            return $currentstats;
        }
    }

    /**
     * Update the common error statistics, if any, for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @param array $diary The diary info for this entry.
     * @return string $usercommonerrors
     */
    public static function get_common_error_stats($entry, $diary) {
        global $CFG, $OUTPUT;
        $precision = 1;
        // Temporary error fix.
        $errors = [];

        $temp = [];
        $text = self::to_plain_text($entry->text, $entry->format);
        [$errors, $errortext, $erropercent] = self::get_common_errors($text, $diary);
        $diarystats =
            (object)['words' => self::get_stats_words($text),
                'characters' => self::get_stats_chars($text),
                'sentences' => self::get_stats_sentences($text),
                'paragraphs' => self::get_stats_paragraphs($text),
                'uniquewords' => self::get_stats_uniquewords($text),
                'minmaxpercent' => 0,
                'shortwords' => 0,
                'mediumwords' => 0,
                'longwords' => 0,
                'item' => 0,
                'itempercent' => 0,
                'fogindex' => 0,
                'commonerrors' => count($errors),
                'commonpercent' => 0,
                'lexicaldensity' => 0,
                'charspersentence' => 0,
                'wordspersentence' => 0,
                'longwordspersentence' => 0,
                'sentencesperparagraph' => 0,
                'totalsyllabels' => 0,
                'newtotalsyllabels' => 0,
                'fkgrade' => 0,
                'freadease' => 0,
            ];
        $phraseeval = self::evaluate_prompt_autograde_rules($text, (int)$entry->promptid);

        // 20210704 If common errors from the glossary are detected, list them here.
        if ($errors) {
            $x = 1;
            $temp = '';
            foreach ($errors as $error) {
                $temp .= $x . '. ' . $error . ' ';
                ++$x;
            }

            // 20211028 Put the info in a variable for later use. 20211208 Converted from hardcoded text to string.
            $usercommonerrors = '<tr class="table-warning"><td colspan="4">'
                                . get_string(
                                    'detectcommonerror',
                                    'diary',
                                    ['one' => $diarystats->commonerrors,
                                    'two' => get_string('commonerrors', 'diary'),
                                    'three' => $temp,
                                    ]
                                ) . '</td></tr>';
        } else {
            $usercommonerrors = '';
        }

        // Show missing phrase-rule matches in the same warning area as common errors.
        if (!empty($phraseeval->missingcount)) {
            $x = 1;
            $missingphrases = '';
            foreach ($phraseeval->missingphrases as $missingphrase) {
                $missingphrases .= $x . '. ' . s($missingphrase) . ' ';
                ++$x;
            }
            $usercommonerrors .= '<tr class="table-warning"><td colspan="4">'
                . get_string(
                    'detectmissingphrase',
                    'diary',
                    [
                        'one' => $phraseeval->missingcount,
                        'two' => $missingphrases,
                    ]
                ) . '</td></tr>';
        } else if (!empty($phraseeval->rulecount)) {
            $context = null;
            if (!empty($diary->cmid)) {
                $context = \context_module::instance((int)$diary->cmid);
            } else if (!empty($diary->id)) {
                $cm = get_coursemodule_from_instance('diary', (int)$diary->id);
                if (!empty($cm->id)) {
                    $context = \context_module::instance((int)$cm->id);
                }
            }
            // Only show this positive confirmation to teachers/managers in report-like contexts.
            if (
                $context && (has_capability('mod/diary:manageentries', $context)
                    || has_capability('mod/diary:rate', $context))
            ) {
                $usercommonerrors .= '<tr class="table-success"><td colspan="4">'
                    . get_string(
                        'detectallphrasespresent',
                        'diary',
                        [
                            'one' => $phraseeval->rulecount,
                        ]
                    ) . '</td></tr>';
            }
        }

        return $usercommonerrors;
    }

    /**
     * Update the auto rating info, if any, for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @param array $diary The diary info for this entry.
     * @return string $autoratingdata String with table of current autorating data.
     */
    public static function get_auto_rating_stats($entry, $diary) {
        global $CFG, $DB, $OUTPUT;
        $precision = 1;

        // 20221021 Added to show prompt ID or not in use status.
        if ($entry->promptid > 0) {
            $promptid = $entry->promptid;
            $promptused = get_string('writingpromptused', 'diary', $entry->promptid);
            $prompt = $DB->get_record('diary_prompts', ['id' => $promptid, 'diaryid' => $diary->id]);

            $settingsused =
                (object)[
                    'promptused' => $promptused,
                    'minchar' => $prompt->minchar,
                    'maxchar' => $prompt->maxchar,
                    'minmaxcharpercent' => $prompt->minmaxcharpercent,
                    'minword' => $prompt->minword,
                    'maxword' => $prompt->maxword,
                    'minmaxwordpercent' => $prompt->minmaxwordpercent,
                    'minsentence' => $prompt->minsentence,
                    'maxsentence' => $prompt->maxsentence,
                    'minmaxsentencepercent' => $prompt->minmaxsentencepercent,
                    'minparagraph' => $prompt->minparagraph,
                    'maxparagraph' => $prompt->maxparagraph,
                    'minmaxparagraphpercent' => $prompt->minmaxparagraphpercent,
                ];
        } else {
            $promptused = get_string('writingpromptnotused', 'diary');
            $prompt = '';
            $settingsused =
                (object)[
                    'promptused' => $promptused,
                    'minchar' => $diary->mincharacterlimit,
                    'maxchar' => $diary->maxcharacterlimit,
                    'minmaxcharpercent' => $diary->minmaxcharpercent,
                    'minword' => $diary->minwordlimit,
                    'maxword' => $diary->maxwordlimit,
                    'minmaxwordpercent' => $diary->minmaxwordpercent,
                    'minsentence' => $diary->minsentencelimit,
                    'maxsentence' => $diary->maxsentencelimit,
                    'minmaxsentencepercent' => $diary->minmaxsentpercent,
                    'minparagraph' => $diary->minparagraphlimit,
                    'maxparagraph' => $diary->maxparagraphlimit,
                    'minmaxparagraphpercent' => $diary->minmaxparapercent,
                ];
        }

        // Temporary error fix.
        $errors = [];

        $temp = [];
        $text = self::to_plain_text($entry->text, $entry->format);
        [$errors, $errortext, $erropercent] = self::get_common_errors($text, $diary);
        $phraseeval = self::evaluate_prompt_autograde_rules($text, (int)$entry->promptid);
        $diarystats =
            (object)[
                'words' => self::get_stats_words($text),
                'characters' => self::get_stats_chars($text),
                'sentences' => self::get_stats_sentences($text),
                'paragraphs' => self::get_stats_paragraphs($text),
                'uniquewords' => self::get_stats_uniquewords($text),
                'minmaxpercent' => 0,
                'shortwords' => 0,
                'mediumwords' => 0,
                'longwords' => 0,
                'item' => 0,
                'itempercent' => 0,
                'fogindex' => 0,
                'commonerrors' => count($errors),
                'commonpercent' => 0,
                'lexicaldensity' => 0,
                'charspersentence' => 0,
                'wordspersentence' => 0,
                'longwordspersentence' => 0,
                'sentencesperparagraph' => 0,
                'totalsyllabels' => 0,
                'newtotalsyllabels' => 0,
                'fkgrade' => 0,
                'freadease' => 0,
            ];
        // 20210711 Added potential auto rating penalty info. 20211205 Changed from hardcoded text to string.
        $autoratingdata = '<tr class="table-primary"><td colspan="4">'
            . get_string(
                'maxpossrating',
                'diary',
                ($diary->scale)
            ) . '</td></tr>';
        $currentratingdata = '';

        // 20210814 Show rating info only if enabled and item to rate is NOT = None.
        // if ($diary->enableautorating && $diary->itemtype <> 0) {
        $metricrequirements = [];
        $metricvalues = [];
        if (function_exists('diary_get_metric_requirements')) {
            $metricrequirements = \diary_get_metric_requirements((int)$diary->id);
        }
        if (!empty($metricrequirements) && function_exists('diary_calculate_entry_metrics')) {
            $metricvalues = \diary_calculate_entry_metrics($entry);
        }

        if (
            $diary->enableautorating
            && ($settingsused->minchar > 0
            || $settingsused->minword > 0
            || $settingsused->minsentence > 0
            || $settingsused->minparagraph > 0
            || $phraseeval->rulecount > 0
            || !empty($metricrequirements))
        ) {
            // 20220206 Added these two due to string changes.
            $diarystats->commonpercent = $diarystats->commonerrors * $diary->errorpercent;
            $commonerrorrating = $diarystats->commonpercent;
            $phrasepenalty = $phraseeval->penalty;

            // 20220904 Character potential auto-rating.
            $autoratecharacters = 0;
            if (
                $diary->enableautorating
                && $settingsused->minchar > 0
                && $diarystats->characters
            ) {
                $autoratecharacters = ((max($settingsused->minchar - $diarystats->characters, 0))
                                      * $settingsused->minmaxcharpercent);
            }
            if (
                $diary->enableautorating
                && $settingsused->maxchar > 0
                && $diarystats->characters > $settingsused->maxchar
            ) {
                $autoratecharacters = ((max($diarystats->characters - $settingsused->maxchar, 0))
                                     * $settingsused->minmaxcharpercent);
            }

            // 20220904 Word potential auto-rating.
            $autoratewords = 0;
            if (
                $diary->enableautorating
                && $settingsused->minword > 0
                && $diarystats->words
            ) {
                $autoratewords = ((max($settingsused->minword - $diarystats->words, 0))
                                 * $settingsused->minmaxwordpercent);
            }
            if (
                $diary->enableautorating
                && $settingsused->maxword > 0
                && $diarystats->words > $settingsused->maxword
            ) {
                $autoratewords = ((max($diarystats->words - $settingsused->maxword, 0))
                                 * $settingsused->minmaxwordpercent);
            }

            // 20220904 Sentence potential auto-rating.
            $autoratesentences = 0;
            if (
                $diary->enableautorating
                && $settingsused->minsentence > 0
                && $diarystats->sentences
            ) {
                $autoratesentences = ((max($settingsused->minsentence - $diarystats->sentences, 0))
                                     * $settingsused->minmaxsentencepercent);
            }
            if (
                $diary->enableautorating
                && $settingsused->maxsentence > 0
                && $diarystats->sentences > $settingsused->maxsentence
            ) {
                $autoratesentences = ((max($diarystats->sentences - $settingsused->maxsentence, 0))
                                     * $settingsused->minmaxsentencepercent);
            }

            // 20220904 Paragraph potential auto-rating.
            $autorateparagraphs = 0;
            if (
                $diary->enableautorating
                && $settingsused->minparagraph > 0
                && $diarystats->paragraphs
            ) {
                $autorateparagraphs = ((max($settingsused->minparagraph - $diarystats->paragraphs, 0))
                                      * $settingsused->minmaxparagraphpercent);
            }
            if (
                $diary->enableautorating
                && $settingsused->maxparagraph > 0
                && $diarystats->paragraphs > $settingsused->maxparagraph
            ) {
                $autorateparagraphs = ((max($diarystats->paragraphs - $settingsused->maxparagraph, 0))
                                      * $settingsused->minmaxparagraphpercent);
            }

            $minmaxpenalty = $autoratecharacters + $autoratewords + $autoratesentences + $autorateparagraphs;
            $potentialratingdisp = $autoratecharacters . '(char) - '
                . $autoratewords . '(word) - '
                . $autoratesentences . '(sent) - '
                . $autorateparagraphs . '(para) = '
                . $minmaxpenalty;

            $metricgroups = [
                'unique' => ['uniquewords', 'shortwords', 'mediumwords', 'longwords'],
                'per' => ['charspersentence', 'sentencesperparagraph', 'wordspersentence', 'longwordspersentence'],
                'totalavg' => ['totalsyllables', 'avgsyllperword', 'avgwordlenchar', 'avgwordpara'],
                'egghead' => ['lexicaldensity', 'fkgrade', 'freadingease', 'fogindex'],
            ];
            $groupresults = [];
            foreach ($metricgroups as $groupname => $groupkeys) {
                $configured = 0;
                $unmet = 0;
                $weightedpenalty = 0;
                $detailparts = [];
                foreach ($groupkeys as $metrickey) {
                    if (!array_key_exists($metrickey, $metricrequirements)) {
                        continue;
                    }
                    $configured++;
                    $rule = $metricrequirements[$metrickey];
                    $metricpenalty = isset($rule['penalty']) ? max((int)$rule['penalty'], 0) : 1;
                    $operator = ((int)$rule['operator'] === 1) ? '<=' : '>=';
                    $target = (float)$rule['value'];
                    $actual = isset($metricvalues[$metrickey]) ? (float)$metricvalues[$metrickey] : 0.0;
                    $ismeeting = ((int)$rule['operator'] === 1) ? ($actual <= $target) : ($actual >= $target);
                    if (!$ismeeting) {
                        $unmet++;
                        $weightedpenalty += $metricpenalty;
                    }
                    $detailparts[] = $metrickey . ' '
                        . rtrim(rtrim(number_format($actual, 2, '.', ''), '0'), '.')
                        . ' ' . $operator . ' '
                        . rtrim(rtrim(number_format($target, 2, '.', ''), '0'), '.')
                        . ($ismeeting ? ' [OK]' : ' [MISS]')
                        . ' [pen ' . $metricpenalty . ']';
                }

                $groupresults[$groupname] = [
                    'configured' => $configured,
                    'unmet' => $unmet,
                    'penalty' => $weightedpenalty,
                    'details' => empty($detailparts)
                        ? 'No metric requirements are configured in this group.'
                        : implode('; ', $detailparts),
                ];
            }

            $groupuniquepenalty = (int)$groupresults['unique']['penalty'];
            $groupperpenalty = (int)$groupresults['per']['penalty'];
            $grouptotalavgpenalty = (int)$groupresults['totalavg']['penalty'];
            $groupeggheadpenalty = (int)$groupresults['egghead']['penalty'];

            $currentratingtotal = max(
                $diary->scale
                - $minmaxpenalty
                - $groupuniquepenalty
                - $groupperpenalty
                - $grouptotalavgpenalty
                - $groupeggheadpenalty
                - $commonerrorrating,
                0
            );

            $currentratingdisp = $diary->scale . ' - '
                . $minmaxpenalty . '(minmax) - '
                . $groupuniquepenalty . '(unique) - '
                . $groupperpenalty . '(per) - '
                . $grouptotalavgpenalty . '(totalavg) - '
                . $groupeggheadpenalty . '(egghead) - '
                . $commonerrorrating . '(err) = '
                . $currentratingtotal;

            // Show prompt phrase-rule details first, including the no-rules case.
            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . get_string(
                    'potphraserulepen',
                    'diary',
                    [
                        'one' => $phraseeval->rulecount,
                        'two' => $phraseeval->matchedcount,
                        'three' => $phraseeval->missingcount,
                        'four' => $phraseeval->requiredmissing,
                        'five' => $phraseeval->penalty,
                    ]
                ) . '</td></tr>';

            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . get_string(
                    'potautoratingerrpen',
                    'diary',
                    [
                        'one' => $potentialratingdisp,
                        'two' => $minmaxpenalty,
                    ]
                )
                . '</td></tr>';

            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . 'Potential Autorating error penalty: '
                . $groupresults['unique']['unmet'] . ' unmet item(s) out of '
                . $groupresults['unique']['configured'] . ' configured requirement(s), '
                . $groupresults['unique']['penalty'] . ' points off.<br>'
                . $groupresults['unique']['details']
                . '</td></tr>';

            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . 'Potential Autorating error penalty: '
                . $groupresults['per']['unmet'] . ' unmet item(s) out of '
                . $groupresults['per']['configured'] . ' configured requirement(s), '
                . $groupresults['per']['penalty'] . ' points off.<br>'
                . $groupresults['per']['details']
                . '</td></tr>';

            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . 'Potential Autorating error penalty: '
                . $groupresults['totalavg']['unmet'] . ' unmet item(s) out of '
                . $groupresults['totalavg']['configured'] . ' configured requirement(s), '
                . $groupresults['totalavg']['penalty'] . ' points off.<br>'
                . $groupresults['totalavg']['details']
                . '</td></tr>';

            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . 'Potential Autorating error penalty: '
                . $groupresults['egghead']['unmet'] . ' unmet item(s) out of '
                . $groupresults['egghead']['configured'] . ' configured requirement(s), '
                . $groupresults['egghead']['penalty'] . ' points off.<br>'
                . $groupresults['egghead']['details']
                . '</td></tr>';

            // Show possible Glossary of common errors penalty. 20211208 Converted hardcoded text to string using {$a}.
            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . get_string(
                    'potcommerrpen',
                    'diary',
                    [
                        'one' => $diarystats->commonerrors,
                        'two' => $diary->errorpercent,
                        'three' => $diarystats->commonpercent,
                        'four' => $commonerrorrating,
                    ]
                ) . '</td></tr>';

            // 20211007 Calculate and show the possible overall rating. Modified 20211119. Modified 20220904.
            $autoratingdata .= '<tr><td colspan="4" class="table-danger">'
                . get_string(
                    'currpotrating',
                    'diary',
                    [
                        'one' => $currentratingdisp,
                        'two' => $currentratingtotal,
                    ]
                )
                . '</td></tr>';

            $currentratingdata = $currentratingtotal;
        }
        // 20211208 Cannot add buttons here because they will also show to everyone on the view page.
        $autoratingdata .= '</table>';

        // 20211230 Return autoratingdata only if autorating is enabled.
        if ($diary->enableautorating) {
            // 20211212 Return list of data to results.
            return [$autoratingdata, $currentratingdata];
        } else {
            return;
        }
    }

    /**
     * Add statistics to the feedback for this diary entry.
     *
     * @param string $entry The text for this entry.
     * @ return int The number of characters.
     */
    public static function add_stats($entry) {
        $entry->entrycomment = $currentstats;
        $entry->entrycomment .= $usercommonerrors;
        return;
    }

    /**
     * Update the diary character count statistics for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @ return int The number of characters.
     */
    public static function get_stats_chars($entry) {
        // 20221012 Original strlen() returns bytes while iconv_strlen and mb_strlen returns character count.
        $temp1 = mb_strlen($entry);
        $temp2 = $temp1 - substr_count($entry, ' ');
        return $temp2;
    }

    /**
     * Update the diary word count statistics for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @ return int The number of words.
     */
    public static function get_stats_words($entry) {
        // 20221011 Experimenting with  splitting the $entry on spaces, and then counting.
        // This gives a more accurate word count as it counts filname.ext as only one word.
        $pattern = '/\s+/';
        $results = preg_split($pattern, $entry, -1, PREG_SPLIT_NO_EMPTY);
        return count($results);
    }

    /**
     * Update the diary sentence count statistics for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @ return int The number of sentences.
     */
    public static function get_stats_sentences($entry) {
        // 20221011 Experimenting with separating $entry into paragraphs, then reassemble
        // into one text blob, before trying to count sentences. This method
        // seems pretty good at NOT counting something like, edit.php as the
        // ending and starting of a new sentence, but as one word.
        // 20231107 It also seems to not count recordings as a sentence, unless
        // the recording is the only thing in the entry.
        $items = self::multipleexplode(["<p", "<p>", "\n", "\r\n"], $entry);
        $items = array_filter($items);
        $results = '';
        foreach ($items as $item) {
            $results = $results . ' ' . $item;
        }
        $pattern = '/[!?.]+(?![0-9])+[. ]/';
        $results = preg_split($pattern, $results);
        return count($results);
    }

    /**
     * Update the diary paragraph count statistics for this diary activity.
     *
     * @param string $text The text for this entry.
     * @ return int $items The number of paragraphs.
     */
    public static function get_stats_paragraphs($text) {
        $items = self::multipleexplode(["<p", "<p>", "\n", "\r\n"], $text);
        $items = array_filter($items);
        return count($items);
    }

    /**
     * Process the multiple delimiters used for checking paragraphs.
     *
     * @param array $delimiters An array of paragraph delimeters.
     * @param string $entry The text to examine for paragraphs.
     * @return array $processed An array containing the separated pargraphs.
     */
    public static function multipleexplode($delimiters, $entry) {
        $phase = str_replace($delimiters, $delimiters[0], $entry);
        $processed = explode($delimiters[0], $phase);
        return  $processed;
    }

    /**
     * Update the diary unique word count statistics for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @return int The number of unique words.
     */
    public static function get_stats_uniquewords($entry) {
        $items = core_text::strtolower($entry);
        $items = str_word_count($items, 1);
        $items = array_unique($items);
        return count($items);
    }

    /**
     * Update the diary long word count statistics for this diary activity.
     *
     * @param string $entry The text for this entry.
     * @return array The number of one, two, and three or more syllable words and total number of syllables.
     */
    public static function get_stats_longwords($entry) {
        $swcount = 0;
        $mwcount = 0;
        $lwcount = 0;
        $totalsyllables = 0;
        $items = core_text::strtolower($entry);
        $items = str_word_count($items, 1);
        $items = array_unique($items);
        // Get the unicode word count for one, two, and three or more syllables.
        foreach ($items as $item) {
            $syllable = syllables::syllable_count($item, $strencoding = '');

            // Keep track of the total number of syllables used.
            $totalsyllables += $syllable;
            if ($syllable > 2) {
                $lwcount++;
            } else if ($syllable < 2) {
                 $swcount++;
            } else {
                $mwcount++;
            }
        }
        return [$swcount, $mwcount, $lwcount, $totalsyllables];
    }

    /**
     * Update the total number of syllables statistics for this diary activity.
     *
     * @param string $entry The text to check for number of syllables.
     * @return int The total number of syllables in the current diary entry.
     */
    public static function get_stats_totalsyllables($entry) {
        // Break entry into words and get the syllable count for each word.
        $totalsyllabels = 0;
        $items = core_text::strtolower($entry);
        $items = str_word_count($items, 1);
        foreach ($items as $item) {
            $totalsyllabels += syllables::syllable_count($item, $strencoding = '');
        }
        return $totalsyllabels;
    }

    /**
     * Update the list of item types that can be rated in this activity.
     *
     * @param string $itemtypes The array of item types.
     * @return array An array of the item types available for auto-rating.
     */
    public static function get_item_types($itemtypes) {
        // 20210710 Add check and description addition for type of countable items.
        $itemtypes['0'] = get_string('none');
        $itemtypes['1'] = get_string('chars', 'diary');
        $itemtypes['2'] = get_string('words', 'diary');
        $itemtypes['3'] = get_string('sentences', 'diary');
        $itemtypes['4'] = get_string('paragraphs', 'diary');
        // phpcs:ignore
        // ...$itemtypes['5'] = get_string('files', 'diary');...
        return $itemtypes;
    }

    /**
     * Get array of rating options.
     *
     * @param string $plugin name
     * @return array(rating => description)
     */
    public static function get_rating_options($plugin) {
        $options = [];
        for ($i = 0; $i <= 100; $i++) {
            $options[$i] = get_string('percentofentryrating', $plugin, $i);
        }
        return $options;
    }

    /**
     * Get array of show/hide options
     * Called from mod_form.php.
     *
     * @param string $plugin name
     * @return array(type => description)
     */
    public static function get_showhide_options($plugin) {
        $options['0'] = get_string('shownone', $plugin);
        $options['1'] = get_string('showstudentsonly', $plugin);
        $options['2'] = get_string('showteachersonly', $plugin);
        $options['3'] = get_string('showteacherandstudents', $plugin);
        return $options;
    }

    /**
     * Return edit-open limit note text for the current diary/prompt context.
     *
     * @param stdClass $diary The diary settings.
     * @param int $promptid Optional prompt id.
     * @return string
     */
    public static function get_edit_limit_note_html($diary, $promptid = 0) {
        $baselimit = max(0, (int)($diary->maxeditopens ?? 0));
        $effectivelimit = $baselimit;
        $source = 'diary';

        if (!empty($promptid)) {
            $promptlimit = self::get_prompt_edit_limit_override((int)$diary->id, (int)$promptid);
            if ($promptlimit !== null) {
                $effectivelimit = $promptlimit;
                $source = 'prompt';
            }
        }

        if ($source === 'prompt' && $effectivelimit === 0) {
            return get_string('editlimitnote_promptonedone', 'diary');
        }
        if ($effectivelimit > 0) {
            return get_string('editlimitnote_maxopens', 'diary', $effectivelimit);
        }

        return '';
    }

    /**
     * Update the list of item min/maxes in this activities intro/desciption.
     *
     * @param stdClass $diary The diary containing the min/maxes.
     * @param string $action Current page action.
     * @param int $promptid Current prompt id.
     * @return void
     */
    public static function get_minmaxes($diary, $action, $promptid) {
        global $DB;

        // 20210710 Add checks and description additions for mins and maxes.
        // This is temporary and probably needs to be moved to somewhere else so
        // it can be shown on the edit.php page, too. Maybe move to results.php.
        $id = required_param('id', PARAM_INT); // Course Module ID.
        $action = optional_param('action', 'currententry', PARAM_ALPHANUMEXT); // Action(default to current entry).
        $firstkey = optional_param('firstkey', '', PARAM_INT); // Which diary_entries id to edit.
        $promptid = optional_param('promptid', '', PARAM_INT); // Current entries promptid.
        if ($promptid > 0) {
            $prompt = $DB->get_record('diary_prompts', ['id' => $promptid]);
        }
        // 20221018 Added prompt info and counts above the note entries.
        $diary->intro .= prompts::prompts_viewcurrent($diary, $action, $promptid);

        [$tcount, $past, $current, $future] = prompts::diary_count_prompts($diary);
        $diary->intro .= get_string('tcount', 'diary', $tcount);
        $diary->intro .= get_string('promptinfo', 'diary', ['past' => $past, 'current' => $current, 'future' => $future]);

        // phpcs:ignore
        // 20240509 Modified all min/maxes below here to use data from diary_prompts table if there is a promptid in use.
        // Check for minimum character limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('mincharacterlimit_desc', 'diary', ($prompt->minchar)) . '<br>';
        } else if ($diary->mincharacterlimit > 0) {
            $diary->intro .= get_string('mincharacterlimit_desc', 'diary', ($diary->mincharacterlimit)) . '<br>';
        }
        // Check for maximum character limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('maxcharacterlimit_desc', 'diary', ($prompt->maxchar)) . '<br>';
        } else if ($diary->maxcharacterlimit > 0) {
            $diary->intro .= get_string('maxcharacterlimit_desc', 'diary', ($diary->maxcharacterlimit)) . '<br>';
        }
        // Check for minimum word limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('minwordlimit_desc', 'diary', ($prompt->minword)) . '<br>';
        } else if ($diary->minwordlimit > 0) {
            $diary->intro .= get_string('minwordlimit_desc', 'diary', ($diary->minwordlimit)) . '<br>';
        }
        // Check for maximum word limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('maxwordlimit_desc', 'diary', ($prompt->maxword)) . '<br>';
        } else if ($diary->maxwordlimit > 0) {
            $diary->intro .= get_string('maxwordlimit_desc', 'diary', ($diary->maxwordlimit)) . '<br>';
        }
        // Check for minimum sentence limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('minsentencelimit_desc', 'diary', ($prompt->minsentence)) . '<br>';
        } else if ($diary->minsentencelimit > 0) {
            $diary->intro .= get_string('minsentencelimit_desc', 'diary', ($diary->minsentencelimit)) . '<br>';
        }
        // Check for maximum sentence limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('maxsentencelimit_desc', 'diary', ($prompt->maxsentence)) . '<br>';
        } else if ($diary->maxsentencelimit > 0) {
            $diary->intro .= get_string('maxsentencelimit_desc', 'diary', ($diary->maxsentencelimit)) . '<br>';
        }
        // Check for minimum paragraph limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('minparagraphlimit_desc', 'diary', ($prompt->minparagraph)) . '<br>';
        } else if ($diary->minparagraphlimit > 0) {
            $diary->intro .= get_string('minparagraphlimit_desc', 'diary', ($diary->minparagraphlimit)) . '<br>';
        }
        // Check for maximum paragraph limit.
        if (
            (($promptid > 0) && ($action == 'editentry'))
            || (($promptid > 0) && ($action == 'currententry'))
            || (($promptid = 0) && ($action == 'currententry'))
        ) {
            $diary->intro .= get_string('maxparagraphlimit_desc', 'diary', ($prompt->maxparagraph)) . '<br>';
        } else if ($diary->maxparagraphlimit > 0) {
            $diary->intro .= get_string('maxparagraphlimit_desc', 'diary', ($diary->maxparagraphlimit)) . '<br>';
        }

        // Show edit-open limit info before lockout so users can plan revisions.
        $editlimitnote = self::get_edit_limit_note_html($diary, (int)$promptid);
        if ($editlimitnote !== '') {
            $diary->intro .= $editlimitnote . '<br>';
        }
        return;
    }
}
