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

namespace mod_diary\local;

use context_module;
use grading_manager;
use gradingform_instance;
use stdClass;

/**
 * Connects Moodle grading forms to Diary's existing entry ratings.
 *
 * @package mod_diary
 * @copyright 2026 AL Rachels (drachels@drachels.com)
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class entry_grading {
    /**
     * Get the entry grading area.
     *
     * @param context_module $context Activity context.
     * @return grading_manager
     */
    public static function manager(context_module $context): grading_manager {
        global $CFG;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        return get_grading_manager($context, 'mod_diary', 'entry');
    }

    /**
     * Whether a grading method is selected for rated entries, even if its form is still a draft.
     *
     * @param context_module $context Activity context.
     * @param stdClass $diary Diary record.
     * @return bool
     */
    public static function enabled(context_module $context, stdClass $diary): bool {
        return !empty($diary->assessed) && !empty($diary->scale) && (bool)self::manager($context)->get_active_method();
    }

    /**
     * Whether the grader can access this author in the activity's groups.
     *
     * @param context_module $context Activity context.
     * @param stdClass $cm Course module.
     * @param int $userid Entry author.
     * @return bool
     */
    public static function can_access_author(context_module $context, stdClass $cm, int $userid): bool {
        if (
            groups_get_activity_groupmode($cm) != SEPARATEGROUPS
                || has_capability('moodle/site:accessallgroups', $context)
        ) {
            return true;
        }
        return (bool)array_intersect(
            array_keys(groups_get_activity_allowed_groups($cm)),
            array_keys(groups_get_all_groups($cm->course, $userid, $cm->groupingid))
        );
    }

    /**
     * Save a completed grading form and publish its score as one entry rating.
     *
     * @param context_module $context Activity context.
     * @param stdClass $cm Course module.
     * @param stdClass $diary Diary record.
     * @param stdClass $entry Diary entry.
     * @param gradingform_instance $instance Validated grading instance.
     * @param array $formdata Validated grading element data.
     */
    public static function save(
        context_module $context,
        stdClass $cm,
        stdClass $diary,
        stdClass $entry,
        gradingform_instance $instance,
        array $formdata
    ): void {
        global $DB, $USER;

        $transaction = $DB->start_delegated_transaction();
        $score = $instance->submit_and_get_grade($formdata, $entry->id);
        $menu = make_grades_menu($diary->scale);
        if (
            !$menu || !is_numeric($score) || !is_finite((float)$score) || $score < min(array_keys($menu))
                || $score > max(array_keys($menu))
        ) {
            throw new \moodle_exception('advancedgradinginvalidscore', 'mod_diary');
        }
        // Both Diary and Moodle ratings store integer scores.
        $score = (int)round((float)$score);
        $now = time();
        $DB->update_record('diary_entries', (object)[
            'id' => $entry->id,
            'rating' => $score,
            'teacher' => $USER->id,
            'timemarked' => $now,
            'mailed' => 0,
        ]);
        $keys = [
            'contextid' => $context->id,
            'component' => 'mod_diary',
            'ratingarea' => 'entry',
            'itemid' => $entry->id,
            'userid' => $entry->userid,
        ];
        $rating = (object)($keys + ['rating' => $score, 'scaleid' => $diary->scale, 'timemodified' => $now]);
        if ($existing = $DB->get_record('rating', $keys, 'id')) {
            $rating->id = $existing->id;
            $DB->update_record('rating', $rating);
        } else {
            $rating->timecreated = $now;
            $DB->insert_record('rating', $rating);
        }
        diary_update_grades($diary, $entry->userid);
        $course = get_course($cm->course);
        diary_sync_completion_state($course, $cm, $entry->userid, $diary);

        $event = \mod_diary\event\feedback_updated::create(['objectid' => $diary->id, 'context' => $context]);
        $event->add_record_snapshot('course_modules', $cm);
        $event->add_record_snapshot('course', $course);
        $event->add_record_snapshot('diary', $diary);
        $event->trigger();

        $transaction->allow_commit();
    }
}
