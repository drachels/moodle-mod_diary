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
 * Results utilities for Diary.
 *
 * 2020071700 Moved these functions from lib.php to here.
 *
 * @package   mod_diary
 * @copyright AL Rachels (drachels@drachels.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace mod_diary\local;

defined('MOODLE_INTERNAL') || die(); // phpcs:ignore
define('DIARY_EVENT_TYPE_OPEN', 'open');
define('DIARY_EVENT_TYPE_CLOSE', 'close');
use mod_diary\local\results;
use mod_diary\local\prompts;
use stdClass;
use csv_export_writer;
use html_writer;
use context_module;
use calendar_event;
use core_tag_tag;
use moodle_url;
/**
 * Utility class for Diary results.
 *
 * @package   mod_diary
 * @copyright AL Rachels (drachels@drachels.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class results {
    /**
     * Handle report.php request to create zero-grade placeholder entries for users with no entry.
     *
     * @param stdClass $cm Course module record.
     * @param stdClass $context Module context.
     * @param stdClass $course Course record.
     * @param stdClass $diary Diary record.
     * @param array $data Submitted form data.
     * @param array $users Users currently listed as having no entries.
     * @param array $entrybyuser Entry map keyed by userid.
     * @param array $entrybyentry Entry map keyed by entry id.
     * @return int Created entry id for anchor targeting, or 0 if none.
     */
    public static function create_zero_entries_from_report_submission(
        $cm,
        $context,
        $course,
        $diary,
        array $data,
        array $users,
        array $entrybyuser,
        array $entrybyentry
    ) {
        $createdentryid = 0;
        if (entry_grading::enabled($context, $diary)) {
            return $createdentryid;
        }
        foreach ($data as $key => $value) {
            if (strpos((string)$key, 'createzero') !== 0 || empty($value)) {
                continue;
            }

            $userid = (int)substr((string)$key, strlen('createzero'));
            if ($userid <= 0 || !isset($users[$userid])) {
                continue;
            }
            if (isset($entrybyuser[$userid])) {
                continue;
            }

            $newentryid = self::create_zero_placeholder_entry($cm, $context, $course, $diary, $users[$userid]);
            if ($newentryid > 0) {
                // Keep the most recently created entry id for reliable post-submit anchor targeting.
                $createdentryid = $newentryid;
            }
        }

        return $createdentryid;
    }

    /**
     * Create a teacher-generated placeholder entry with zero grade for a student who has no entry.
     *
     * @param stdClass $cm Course module record.
     * @param stdClass $context Module context.
     * @param stdClass $course Course record.
     * @param stdClass $diary Diary record.
     * @param stdClass $student Student record.
     * @return int New entry id on success, 0 on failure.
     */
    protected static function create_zero_placeholder_entry($cm, $context, $course, $diary, $student) {
        global $DB, $SESSION, $USER;

        if ($DB->record_exists('diary_entries', ['diary' => $diary->id, 'userid' => $student->id])) {
            return 0;
        }

        $now = time();
        $entry = new stdClass();
        $entry->diary = (int)$diary->id;
        $entry->promptid = 0;
        $entry->userid = (int)$student->id;
        $entry->timecreated = $now;
        $entry->timemodified = $now;
        $entry->editcount = 0;
        $entry->title = get_string('teachercreatedemptytitle', 'diary');
        $entry->text = get_string('teachercreatedemptyentry', 'diary', [
            'one' => fullname($USER),
            'two' => userdate($now),
        ]);
        $entry->entrynoticemailed = 1;
        $entry->format = FORMAT_HTML;
        $entry->rating = 0;
        $entry->entrycomment = '';
        $entry->teacher = $USER->id;
        $entry->timemarked = $now;
        $entry->mailed = 1;

        $entryid = $DB->insert_record('diary_entries', $entry);
        if (!$entryid) {
            return 0;
        }

        if ($diary->assessed != RATING_AGGREGATE_NONE) {
            $rating = new stdClass();
            $rating->contextid = $context->id;
            $rating->component = 'mod_diary';
            $rating->ratingarea = 'entry';
            $rating->itemid = $entryid;
            $rating->scaleid = $diary->scale;
            $rating->rating = 0;
            $rating->userid = $student->id;
            $rating->timecreated = $now;
            $rating->timemodified = $now;
            $DB->insert_record('rating', $rating, false);
        }

        diary_update_grades($diary, $student->id);
        diary_sync_completion_state($course, $cm, $student->id, $diary);

        $event = \mod_diary\event\entry_created::create([
            'objectid' => $entryid,
            'context' => $context,
        ]);
        $event->add_record_snapshot('course_modules', $cm);
        $event->add_record_snapshot('course', $course);
        $event->add_record_snapshot('diary', $diary);
        $event->trigger();

        // Keep report-page anchor behavior consistent after creating a no-entry placeholder.
        $SESSION->diary_clicked_entry = (int)$entryid;

        return (int)$entryid;
    }

    /**
     * Update the calendar entries for this diary activity.
     *
     * @param stdClass $diary the row from the database table diary.
     * @param int $cmid The coursemodule id
     * @return bool
     */
    public static function diary_update_calendar(stdClass $diary, $cmid) {
        global $DB, $CFG;

        if ($CFG->branch > 30) { // If Moodle less than version 3.1 skip this.
            require_once($CFG->dirroot . '/calendar/lib.php');

            // Get CMID if not sent as part of $diary.
            if (! isset($diary->coursemodule)) {
                $cm = get_coursemodule_from_instance('diary', $diary->id, $diary->course);
                $diary->coursemodule = $cm->id;
            }

            // Diary start calendar events.
            $event = new stdClass();
            $event->eventtype = DIARY_EVENT_TYPE_OPEN;
            // The DIARY_EVENT_TYPE_OPEN event should only be an action event if no close time is specified.
            $event->type = empty($diary->timeclose) ? CALENDAR_EVENT_TYPE_ACTION : CALENDAR_EVENT_TYPE_STANDARD;
            if (
                $event->id = $DB->get_field('event', 'id', [
                'modulename' => 'diary',
                'instance' => $diary->id,
                'eventtype' => $event->eventtype,
                ])
            ) {
                if ((! empty($diary->timeopen)) && ($diary->timeopen > 0)) {
                    // Calendar event exists so update it.
                    $event->name = get_string('calendarstart', 'diary', $diary->name);
                    $event->description = format_module_intro('diary', $diary, $cmid);
                    $event->timestart = $diary->timeopen;
                    $event->timesort = $diary->timeopen;
                    $event->visible = instance_is_visible('diary', $diary);
                    $event->timeduration = 0;

                    $calendarevent = calendar_event::load($event->id);
                    $calendarevent->update($event, false);
                } else {
                    // Calendar event is no longer needed.
                    $calendarevent = calendar_event::load($event->id);
                    $calendarevent->delete();
                }
            } else {
                // Event doesn't exist so create one.
                if ((! empty($diary->timeopen)) && ($diary->timeopen > 0)) {
                    $event->name = get_string('calendarstart', 'diary', $diary->name);
                    $event->description = format_module_intro('diary', $diary, $cmid);
                    $event->courseid = $diary->course;
                    $event->groupid = 0;
                    $event->userid = 0;
                    $event->modulename = 'diary';
                    $event->instance = $diary->id;
                    $event->timestart = $diary->timeopen;
                    $event->timesort = $diary->timeopen;
                    $event->visible = instance_is_visible('diary', $diary);
                    $event->timeduration = 0;

                    calendar_event::create($event, false);
                }
            }

            // Diary end calendar events.
            $event = new stdClass();
            $event->type = CALENDAR_EVENT_TYPE_ACTION;
            $event->eventtype = DIARY_EVENT_TYPE_CLOSE;
            if (
                $event->id = $DB->get_field('event', 'id', [
                'modulename' => 'diary',
                'instance' => $diary->id,
                'eventtype' => $event->eventtype,
                ])
            ) {
                if ((! empty($diary->timeclose)) && ($diary->timeclose > 0)) {
                    // Calendar event exists so update it.
                    $event->name = get_string('calendarend', 'diary', $diary->name);
                    $event->description = format_module_intro('diary', $diary, $cmid);
                    $event->timestart = $diary->timeclose;
                    $event->timesort = $diary->timeclose;
                    $event->visible = instance_is_visible('diary', $diary);
                    $event->timeduration = 0;

                    $calendarevent = calendar_event::load($event->id);
                    $calendarevent->update($event, false);
                } else {
                    // Calendar event is on longer needed.
                    $calendarevent = calendar_event::load($event->id);
                    $calendarevent->delete();
                }
            } else {
                // Event doesn't exist so create one.
                if ((! empty($diary->timeclose)) && ($diary->timeclose > 0)) {
                    $event->name = get_string('calendarend', 'diary', $diary->name);
                    $event->description = format_module_intro('diary', $diary, $cmid);
                    $event->courseid = $diary->course;
                    $event->groupid = 0;
                    $event->userid = 0;
                    $event->modulename = 'diary';
                    $event->instance = $diary->id;
                    $event->timestart = $diary->timeclose;
                    $event->timesort = $diary->timeclose;
                    $event->visible = instance_is_visible('diary', $diary);
                    $event->timeduration = 0;

                    calendar_event::create($event, false);
                }
            }
            return true;
        }
    }

    /**
     * Send a notification to the student when a teacher clears feedback.
     *
     * @param stdClass $context Module context.
     * @param stdClass $course Course record.
     * @param stdClass $diary Diary record.
     * @param stdClass $entry Diary entry record.
     */
    protected static function send_feedback_cleared_notification($context, $course, $diary, $entry) {
        global $DB, $USER;

        if ((int) get_config('mod_diary', 'studentemail') !== 1 || empty($diary->studentemail)) {
            return;
        }

        $student = $DB->get_record('user', ['id' => $entry->userid]);
        if (!$student || !empty($student->deleted) || !empty($student->suspended)) {
            return;
        }

        $a = new stdClass();
        $a->teacher = fullname($USER);
        $a->diary = format_string($diary->name, true);
        $a->course = format_string($course->shortname, true);

        $cm = get_coursemodule_from_instance('diary', $diary->id, $course->id, false, MUST_EXIST);
        $a->url = (new moodle_url('/mod/diary/view.php', ['id' => $cm->id]))->out(false);

        $message = new \core\message\message();
        $message->courseid = $course->id;
        $message->component = 'mod_diary';
        $message->name = 'diary_entry_confirmation';
        $message->userfrom = $USER;
        $message->userto = $student;
        $message->subject = get_string('feedbackclearedsubject', 'diary', $a);
        $message->fullmessage = get_string('feedbackclearedbodyplain', 'diary', $a);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = get_string('feedbackclearedbodyhtml', 'diary', $a);
        $message->notification = 1;
        $message->contexturl = $a->url;
        $message->contexturlname = get_string('modulename', 'diary');

        try {
            message_send($message);
        } catch (\Throwable $e) {
            debugging(
                'mod_diary clear-feedback notification failed for entry ' . $entry->id . ': ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
        }
    }

    /**
     * Returns availability status.
     * Added 20200903.
     *
     * @param array $diary
     */
    public static function diary_available($diary) {
        $timeopen = $diary->timeopen;
        $timeclose = $diary->timeclose;
        return (($timeopen == 0 || time() >= $timeopen) && ($timeclose == 0 || time() < $timeclose));
    }

    /**
     * Download entries in this diary activity.
     *
     * @param array $context Context for this download.
     * @param array $course Course for this download.
     * @param array $diary Diary to download.
     * @return nothing
     */
    public static function download_entries($context, $course, $diary) {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/csvlib.class.php');
        $data = new stdClass();
        $data->diary = $diary->id;

        // Trigger download_diary_entries event.
        $event = \mod_diary\event\download_diary_entries::create([
            'objectid' => $data->diary,
            'context' => $context,
        ]);
        $event->trigger();

        // Construct sql query and filename based on admin, teacher, or student.
        // Add filename details based on course and Diary activity name.
        $csv = new csv_export_writer();
        $whichuser = ''; // Leave blank for an admin or teacher.
        if (is_siteadmin($USER->id)) {
            $whichdiary = ('AND de.diary > 0');
            $whichprompt = ('AND dp.diaryid > 0');
            $csv->filename = clean_filename(get_string('exportfilenamep1', 'diary'));
        } else if (has_capability('mod/diary:manageentries', $context)) {
            $whichdiary = ('AND de.diary = ');
            $whichdiary .= ($diary->id);
            $whichprompt = ('AND dp.diaryid = ');
            $whichprompt .= ($diary->id);
            $csv->filename = clean_filename(($course->shortname) . '_');
            $csv->filename .= clean_filename(($diary->name));
        } else if (has_capability('mod/diary:addentries', $context)) {
            $whichdiary = ('AND de.diary = ');
            $whichdiary .= ($diary->id);
            $whichprompt = ('AND dp.diaryid = ');
            $whichprompt .= ($diary->id);
            $whichuser = (' AND de.userid = ' . $USER->id); // Not an admin or teacher so can only get their OWN entries.
            $csv->filename = clean_filename(($course->shortname) . '_');
            $csv->filename .= clean_filename(($diary->name));
        }
        $csv->filename .= clean_filename(get_string('exportfilenamep2', 'diary') . gmdate("Ymd_Hi") . 'GMT.csv');

        $promptfields = [];
        $promptfields = [
            get_string('promptid', 'diary'),
            get_string('pluginname', 'diary'),
            get_string('promptstart', 'diary'),
            get_string('promptstop', 'diary'),
            get_string('prompttext', 'diary'),
            get_string('format', 'diary'),
            get_string('promptminc', 'diary'),
            get_string('promptmaxc', 'diary'),
            get_string('promptminmaxcp', 'diary'),
            get_string('promptminw', 'diary'),
            get_string('promptmaxw', 'diary'),
            get_string('promptminmaxwp', 'diary'),
            get_string('promptmins', 'diary'),
            get_string('promptmaxs', 'diary'),
            get_string('promptminmaxsp', 'diary'),
            get_string('promptminp', 'diary'),
            get_string('promptmaxp', 'diary'),
            get_string('promptminmaxpp', 'diary'),
        ];

        // Create SQL for prompts.
        if ($CFG->dbtype == 'pgsql') {
            $psql = "SELECT dp.id AS promptid,
                            dp.diaryid AS diaryid,
                            to_char(to_timestamp(dp.datestart), 'YYYY-MM-DD HH24:MI:SS') AS promptstart,
                            to_char(to_timestamp(dp.datestop), 'YYYY-MM-DD HH24:MI:SS') AS promptstop,
                            dp.text AS text,
                            dp.format AS format,
                            dp.minchar AS promptminc,
                            dp.maxchar AS promptmaxc,
                            dp.minmaxcharpercent AS promptminmaxcp,
                            dp.minword AS promptminw,
                            dp.maxword AS promptmaxw,
                            dp.minmaxwordpercent AS promptminmaxwp,
                            dp.minsentence AS promptmins,
                            dp.maxsentence AS promptmaxs,
                            dp.minmaxsentencepercent AS promptminmaxsp,
                            dp.minparagraph AS promptminp,
                            dp.maxparagraph AS promptmaxp,
                            dp.minmaxparagraphpercent AS promptminmaxpp
                      FROM {diary_prompts} dp
                      JOIN {diary} d ON d.id = dp.diaryid
                     WHERE dp.id > 0 ";
        } else {
            $psql = "SELECT dp.id AS promptid,
                            dp.diaryid AS diaryid,
                            FROM_UNIXTIME(dp.datestart) AS promptstart,
                            FROM_UNIXTIME(dp.datestop) AS promptstop,
                            dp.text AS text,
                            dp.format AS format,
                            dp.minchar AS promptminc,
                            dp.maxchar AS promptmaxc,
                            dp.minmaxcharpercent AS promptminmaxcp,
                            dp.minword AS promptminw,
                            dp.maxword AS promptmaxw,
                            dp.minmaxwordpercent AS promptminmaxwp,
                            dp.minsentence AS promptmins,
                            dp.maxsentence AS promptmaxs,
                            dp.minmaxsentencepercent AS promptminmaxsp,
                            dp.minparagraph AS promptminp,
                            dp.maxparagraph AS promptmaxp,
                            dp.minmaxparagraphpercent AS promptminmaxpp
                      FROM {diary_prompts} dp
                      JOIN {diary} d ON d.id = dp.diaryid
                     WHERE dp.id > 0 ";
        }

        $psql .= ($whichprompt);
        $psql .= "   GROUP BY dp.id, d.id
                     ORDER BY d.id ASC, dp.id ASC";

        // Create field list for diary entries.
        $entryfields = [];
        $entryfields = [
            get_string('firstname'),
            get_string('lastname'),
            get_string('pluginname', 'diary'),
            get_string('promptid', 'diary'),
            get_string('userid', 'diary'),
            get_string('timecreated', 'diary'),
            get_string('timemodified', 'diary'),
            get_string('format', 'diary'),
            get_string('rating', 'diary'),
            get_string('entrycomment', 'diary'),
            get_string('teacher', 'diary'),
            get_string('timemarked', 'diary'),
            get_string('mailed', 'diary'),
            get_string('diarytitle', 'diary'),
            get_string('entry', 'diary'),
        ];

        // Create SQL for diary entries.
        if ($CFG->dbtype == 'pgsql') {
            $sql = "SELECT de.id AS entry,
                           u.firstname AS firstname,
                           u.lastname AS lastname,
                           de.diary AS diary,
                           de.promptid AS promptid,
                           de.userid AS userid,
                           to_char(to_timestamp(de.timecreated), 'YYYY-MM-DD HH24:MI:SS') AS timecreated,
                           to_char(to_timestamp(de.timemodified), 'YYYY-MM-DD HH24:MI:SS') AS timemodified,
                           de.title AS title,
                           de.text AS text,
                           de.format AS format,
                           de.rating AS rating,
                           de.entrycomment AS entrycomment,
                           de.teacher AS teacher,
                           to_char(to_timestamp(de.timemarked), 'YYYY-MM-DD HH24:MI:SS') AS timemarked,
                           de.mailed AS mailed,
                           d.id AS did,
                           d.course AS course
                      FROM {user} u
                      JOIN {diary_entries} de ON de.userid = u.id
                      JOIN {diary} d ON d.id = de.diary
                     WHERE de.userid > 0 ";
        } else {
            $sql = "SELECT de.id AS entry,
                           u.firstname AS 'firstname',
                           u.lastname AS 'lastname',
                           de.diary AS diary,
                           de.promptid AS promptid,
                           de.userid AS userid,
                           FROM_UNIXTIME(de.timecreated) AS TIMECREATED,
                           FROM_UNIXTIME(de.timemodified) AS TIMEMODIFIED,
                           de.title AS title,
                           de.text AS text,
                           de.format AS format,
                           de.rating AS rating,
                           de.entrycomment AS entrycomment,
                           de.teacher AS teacher,
                           FROM_UNIXTIME(de.timemarked) AS TIMEMARKED,
                           de.mailed AS mailed,
                           d.id AS did,
                           d.course AS course
                      FROM {user} u
                      JOIN {diary_entries} de ON de.userid = u.id
                      JOIN {diary} d ON d.id = de.diary
                     WHERE de.userid > 0 ";
        }

        $sql .= ($whichdiary);
        $sql .= ($whichuser);
        $sql .= " GROUP BY d.id, de.id, u.lastname, u.firstname
                  ORDER BY d.id ASC, d.course ASC, u.lastname ASC, u.firstname ASC, de.timecreated ASC";

        // Add the list of users and diaries to our data array.
        if ($des = $DB->get_records_sql($sql, $entryfields)) {
            $firstrowflag = 1;
            if (is_siteadmin($USER->id)) {
                // 20221113 Use the array_shift, in case the first diary id is not 1.
                array_shift($des);
                $currentdiary = $des[0]->diary;
            } else {
                $currentdiary = '';
            }

            foreach ($des as $d) {
                $fields2 = [
                    $d->firstname,
                    $d->lastname,
                    $d->diary,
                    $d->promptid,
                    $d->userid,
                    $d->timecreated,
                    $d->timemodified,
                    $d->format,
                    $d->rating,
                    $d->entrycomment,
                    $d->teacher,
                    $d->timemarked,
                    $d->mailed,
                    $d->title,
                    strip_tags($d->text),
                ];

                // 20221110 Split admins output into sections by Diary activities.
                if ((($currentdiary <> $d->diary) && (is_siteadmin($USER->id))) || ($firstrowflag)) {
                    $currentdiary = $d->diary;
                    // 20220819 Add the course shortname and the Diary activity name to our data array.
                    $currentcrsname = $DB->get_record('course', ['id' => $d->course], 'shortname');
                    $currentdiaryname = $DB->get_record('diary', ['id' => $d->diary], 'name');
                    $blankrow = [' ', null];

                    // 20221110 Only include filename, date, and URL on the first row of the export.
                    // 20221110 Add a blank line before each diary activity output, except for the first Diary activity.
                    if (!$firstrowflag) {
                        $csv->add_data($blankrow);
                        $activityinfo = [get_string('course')
                            . ': ' . $currentcrsname->shortname,
                            get_string('activity')
                            . ': ' . $currentdiaryname->name,
                        ];
                    } else {
                        // 20221112 Create filename for first line of CSV file depending on whether admin, teacher, or student.
                        if (is_siteadmin($USER->id)) {
                            $tempfilename = get_string('exportfilenamep1', 'diary') .
                                                get_string('exportfilenamep2', 'diary');
                        } else {
                            $tempfilename = $currentdiaryname->name .
                                                get_string('exportfilenamep2', 'diary');
                        }

                        $activityinfo = [$tempfilename .
                                            gmdate("Ymd_Hi") . get_string('for', 'diary') .
                                            $CFG->wwwroot,
                                        ];
                        $csv->add_data($activityinfo);
                        $activityinfo = [get_string('course') . ': ' . $currentcrsname->shortname,
                                            get_string('activity') . ': ' . $currentdiaryname->name,
                                        ];
                        $csv->add_data($blankrow);
                    }

                    // Add row heading for showing course and activity the prompts belong to.
                    $csv->add_data($activityinfo);
                    $csv->add_data($promptfields);

                    // Need the currentdiary index to use as the diary ID for our prompt total count.
                    $diary->id = $currentdiary;

                    // Check to see if there are prompts for this diary.
                    [$tcount, $past, $current, $future ] = prompts::diary_count_prompts($diary);
                    // Add the list of prompts for this diary to our data array.
                    if ($tcount > 0) {
                        $pes = $DB->get_records_sql($psql, $promptfields);
                        foreach ($pes as $p) {
                            if ($p->diaryid == $currentdiary) {
                                $pfields2 = [
                                    $p->promptid,
                                    $p->diaryid,
                                    $p->promptstart,
                                    $p->promptstop,
                                    strip_tags($p->text),
                                    $p->format,
                                    $p->promptminc,
                                    $p->promptmaxc,
                                    $p->promptminmaxcp,
                                    $p->promptminw,
                                    $p->promptmaxw,
                                    $p->promptminmaxwp,
                                    $p->promptmins,
                                    $p->promptmaxs,
                                    $p->promptminmaxsp,
                                    $p->promptminp,
                                    $p->promptmaxp,
                                    $p->promptminmaxpp,
                                ];
                                // Add the data for the current prompt.
                                $csv->add_data($pfields2);
                            }
                        }
                    } else {
                        // Since there are no prompts for this diary activity, say so.
                        $pfields2 = [strip_tags(get_string('promptzerocount', 'diary', $tcount)), $diary->id];
                        $csv->add_data($pfields2);
                    }

                    $csv->add_data($activityinfo);
                    $csv->add_data($entryfields);
                    $firstrowflag = 0;
                }

                $cleanedentry = format_string(
                    $d->text,
                    $striplinks = true,
                    $options = null
                );
                $cleanedentrycomment = format_string(
                    $d->entrycomment,
                    $striplinks = true,
                    $options = null
                );

                $output = [$d->firstname, $d->lastname, $d->diary, $d->promptid, $d->userid,
                    $d->timecreated, $d->timemodified, $d->format, $d->rating, $cleanedentrycomment,
                    $d->teacher, $d->timemarked, $d->mailed, $d->title, $cleanedentry,
                ];

                $csv->add_data($output);
            }
        }
        // Download the completed file.
        $csv->download_file();
    }

    /**
     * Prints the currently selected diary entry of student identified as $user, on the report page.
     *
     * @param array $context
     * @param array $course
     * @param array $diary
     * @param array $user
     * @param array $entry
     * @param array $teachers
     * @param array $grades
     * @param bool $allowemptygrading Whether to allow empty grading fields.
     */
    public static function diary_print_user_entry(
        $context,
        $course,
        $diary,
        $user,
        $entry,
        $teachers,
        $grades,
        $allowemptygrading = false
    ) {
        global $CFG, $DB, $OUTPUT, $SESSION, $USER;
        $id = required_param('id', PARAM_INT); // Course module.
        // 20241204 Added $cm for delete entry code.
        $cm = get_coursemodule_from_id(
            'diary',
            $id,
            0,
            false,
            MUST_EXIST
        ); // Complete details for cmid.
        $diaryid = optional_param('diary', $diary->id, PARAM_INT); // Diaryid.
        $action = optional_param('action', '', PARAM_ALPHANUMEXT); // Current sort Action.

        // 20210605 Changed to this format.
        require_once(__DIR__ . '/../../../../lib/gradelib.php');
        require_once($CFG->dirroot . '/rating/lib.php');
        $canrate = has_capability('mod/diary:rate', $context);
        $advancedgrading = entry_grading::enabled($context, $diary);
        $caneditrating = $canrate && !$advancedgrading;
        // 20210705 Added new activity color setting.
        $dcolor4 = $diary->entrytextbgc;
        $bordercssvars = diary_get_border_css_vars($diary->id);

        // Stable per-user anchor used by report.php redirects after create-zero actions.
        echo '<a id="user-anchor-' . $user->id . '"></a>';

        // Create a table for the current users entry with area for teacher feedback.
        echo '<table id="entry-' . $user->id . '" class="diaryuserentry">';
        if ($entry) {
            // 20211109 Needed for, Add to feedback/Clear feedback, buttons. 20211219 Moved here.
            // 20241203 Modified and not set unless one of the buttons is clicked.
            $param1 = optional_param('button1' . $entry->id, '', PARAM_ALPHANUMEXT); // Transfer entry.
            $param2 = optional_param('button2' . $entry->id, '', PARAM_ALPHANUMEXT); // Clear entry.

            // 20241201 To make the parameters compatible with a foreign language.
            if ($param1) {
                $param1 = get_string('addtofeedback', 'diary');
            } else if ($param2) {
                $param2 = get_string('clearfeedback', 'diary');
            }

            // 20231110 Add a title for the entry, only if there is one.
            if ($entry->title) {
                echo '<tr>';
                echo '<td class="diary-col-narrow"><h6>' . get_string('diarytitle', 'diary') . ':</h6></td>';
                echo '<td><h6>' . $entry->title . '</h6></td>';
                echo '<td></td>';
                echo '</tr>';
            }

            // 20240206 Somehow, I lost this block of code and have just recreated it.
            // 20230314 If one exists, display the apllicable prompt.
            if ($entry->promptid > 0) {
                $promptused = get_string('writingpromptused', 'diary', $entry->promptid);
                $prompt = $DB->get_record('diary_prompts', ['id' => $entry->promptid, 'diaryid' => $diary->id]);
                // 20230321 Added capability to use contrasting color for the prompt background.
                // 20240116 Added code to use a prompt background color.
                // 20240117 Gave promptentry it's own class name to enable
                echo '<tr>';
                echo '<td class="diary-col-narrow"><h6>' . get_string('prompttext', 'diary') . ':</h6></td>';
                echo '<td><div class="promptentry diary-prompt-themed" style="--diary-prompt-bg: ' .
                    s($prompt->promptbgc) .
                    ';' . s($bordercssvars) .
                    ';">' .
                    file_rewrite_pluginfile_urls(
                        $prompt->text,
                        'pluginfile.php',
                        $context->id,
                        'mod_diary',
                        'prompt',
                        $prompt->id
                    ) .
                    '</div></td>';
                echo '<td></td>';
                echo '</tr>';
            }

            // 20241204 Create delete entry toolbutton link to use for each individual entry.
            $deloptions['id'] = $cm->id;
            $deloptions['action'] = 'deleteentry';
            $deloptions['firstkey'] = $entry->id;
            $deloptions['promptid'] = $entry->promptid;
            $url2 = new moodle_url('/mod/diary/deleteentry.php', $deloptions);

            // Add an entry label followed by the date of the entry.
            echo '<tr>';
            echo '<td class="diary-col-narrow">' . get_string('entry', 'diary') . ':</td>';

            if (has_capability('mod/diary:manageentries', $context)) {
                // 20241204 Added delete entry check enabled code.
                $deletethisentry = html_writer::link($url2, $OUTPUT->pix_icon(
                    'i/delete',
                    get_string('deleteentry', 'diary')
                ), ['class' => 'toolbutton']);
            }
            echo '<td>ID ' . $entry->id . ',  ' . userdate($entry->timecreated) . $deletethisentry;

            // 20201202 Added link to show all entries for a single user.
            // 20230810 Changed based on pull request #29. Also had to add, use moodle_url at the head of the file.
            $url = new moodle_url('reportsingle.php', ['id' => $id, 'user' => $user->id, 'action' => 'allentries']);
            echo '  <a href="' . $url->out(false) . '">' . get_string('reportsingle', 'diary')
                . '</a></td><td></td>';
            echo '</tr>';
        }

        // Add first of two rows, this one showing the user picture and users name.
        echo '<tr>';
        echo '<td class="userpix" rowspan="2">';
        echo $OUTPUT->user_picture(
            $user,
            [
                'courseid' => $course->id,
                'alttext' => true,
            ]
        );
        echo '</td>';
        echo '<td class="userfullname">' . fullname($user) . '<br>';
        echo '</td><td class="diary-col-actions"></td>';
        echo '</tr>';

        // Add the second of two rows, this one containing the users text for this entry.
        echo '<tr><td>';
        echo '<div class="entry diary-entry-themed" style="--diary-entry-bg: ' . s($dcolor4) . ';' . s($bordercssvars) . '">';

        // If there is a user entry, format it and show it.
        if ($entry) {
            $temp = $entry;
            echo self::diary_format_entry_text($entry, $course);
            // 20230302 Added tags to each entry.
            // 20250125 Moved tags to this location.
            echo $OUTPUT->tag_list(
                core_tag_tag::get_item_tags(
                    'mod_diary',
                    'diary_entries',
                    $entry->id
                ),
                null,
                'diary-tags'
            );
            echo self::diary_render_entry_attachments($entry, $course, $cm);
            // 20260830 Added comments right after the user entry.
            echo self::diary_render_entry_comments($entry, $diary, $course, $cm);
            // 20210701 Moved copy 1 of 2 here due to new stats.
            echo '</div></td><td class="diary-col-actions"></td></tr>';

            // 20210703 Moved to here from up above so the table gets rendered in the right spot.
            $statsdata = diarystats::get_diary_stats($temp, $diary);
            // 20211212 Moved the echo for output here instead of in the function in the diarystats file.
            echo $statsdata;

            // 20211212 Added separate function to get the common error data here.
            $comerrdata = diarystats::get_common_error_stats($temp, $diary);
            echo $comerrdata;
            // 20211212 List all the auto rating data.
            [$autoratingdata, $currentratingdata] = diarystats::get_auto_rating_stats($temp, $diary);
            // 20211212 Added list function to get and print the autorating data here.
            echo $autoratingdata;
        } else {
            // 20231209 changed from print_string to echo get_string.
            // ...echo get_string('noentry', 'diary');...
            // 20231209 This is a good place to add code that checks for an end date and then
            // automatically create an entry for the student and mark it as a zero rating.
            if (prompts::diary_available($diary)) {
                echo get_string('noentry', 'diary') .
                    'The student can still write because the diary activity is available.';
            } else {
                echo get_string('noentry', 'diary') .
                'The student did not complete the writing assignment and this diary activity is no longer
                 available because the activity is currently closed.';
            }

            if ($allowemptygrading && !$advancedgrading && has_capability('mod/diary:manageentries', $context)) {
                echo '<p><input class="btn btn-warning btn-sm diary-btn-rounded"
                    role="button"
                        name="createzero' . $user->id . '"
                        type="submit"
                        value="' . get_string('assignzeronoentry', 'diary') . '"></input></p>';
            }

            // 20210701 Moved copy 2 of 2 here due to new stats.
            echo '</div></td><td class="diary-col-actions"></td></tr>';
        }

        echo '</table>';

        echo '<table class="diaryuserentry" id="entry-' . $user->id . '">';

        // If there is a user entry, add a teacher feedback area for grade
        // and comments. Add previous grades and comments, if available.
        if ($entry) {
            echo '<tr>';
            echo '<td class="userpix">';
            if (! $entry->teacher) {
                $entry->teacher = $USER->id;
            }
            if (empty($teachers[$entry->teacher])) {
                $teachers[$entry->teacher] = $DB->get_record(
                    'user',
                    [
                        'id' => $entry->teacher,
                    ]
                );
            }
            // 20200816 Get the current rating for this user.
            if ($diary->assessed != RATING_AGGREGATE_NONE) {
                $gradinginfo = grade_get_grades($course->id, 'mod', 'diary', $diary->id, $user->id);
                $currentuserrating = '';
                if (!empty($gradinginfo->items[0])) {
                    $gradeitem = $gradinginfo->items[0];
                    if (!empty($gradeitem->grades[$user->id])) {
                        $userfinalgrade = $gradeitem->grades[$user->id];
                        if (!empty($userfinalgrade->str_long_grade)) {
                            $currentuserrating = $userfinalgrade->str_long_grade;
                        }
                    }
                }
            } else {
                $currentuserrating = '';
            }
            // Get the type of rating as a string so we can use it as a label.
            $aggregatestr = self::get_diary_aggregation($diary->assessed);

            // Add picture of the last teacher to rate this entry.
            echo $OUTPUT->user_picture(
                $teachers[$entry->teacher],
                [
                    'courseid' => $course->id,
                    'alttext' => true,
                ]
            );
            echo '</td>';

            // 20260211 Added scroll-to-rating-anchor before Add/Clear feedback buttons to improve teacher UX.
            // Uses session to store clicked entry ID and scrolls to rating-anchor-{$entry->id}.
            // Uses 300px margin-top to clear fixed header.
            echo '<div><a id="rating-anchor-' . $entry->id . '"></a>';

            // 20210707 Added teachers name to go with their picture.
            // 20211027 Added button to insert auto grade stats and rating to feedback.
            // Also added button to remove anything in the feedback text area.
                echo '<td>' . $teachers[$entry->teacher]->firstname . ' ' . $teachers[$entry->teacher]->lastname .
                ' <input class="btn btn-warning btn-sm diary-btn-rounded"
                    role="button"
                        name="button1' . $entry->id . '"
                        type="submit"
                        value="' . get_string('addtofeedback', 'diary') . '"></input> ' .

                '<input class="btn btn-warning btn-sm diary-btn-rounded"
                        name="button2' . $entry->id . '"
                        type="submit"
                        value="' . get_string('clearfeedback', 'diary') . '"></input>';

            // 20260210 Close the anchor container.
            echo '</div>';

            echo '<br>' . get_string('rating', 'diary') . ':  ';

            $attrs = [];
            $hiddengradestr = '';
            $gradebookgradestr = '';
            $feedbackdisabledstr = '';
            $feedbacktext = $entry->entrycomment;

            // 20220107 If the, Add to feedback, button is clicked process it here.
            // 20241203 Modified to work for the three report pages.
            // 20260209 Modified to update the system rating based on the rating for this entry.
            if ($param1 == get_string('addtofeedback', 'diary')) {
                if ($caneditrating && $diary->assessed > 0) {
                    // Set rating from autorating calculation.
                    $entry->rating = $currentratingdata;
                }

                // Build and append the feedback text.
                $feedbacktext .= $statsdata . $comerrdata . $autoratingdata;
                $entry->entrycomment .= $feedbacktext;  // Adjust if you want different concatenation.
                // Adding autograde feedback is grading, so record when and by whom.
                $entry->teacher = $USER->id;
                $entry->timemarked = time();

                // Save changes to the diary entry.
                $DB->update_record('diary_entries', $entry, $bulk = false);

                if ($caneditrating && $diary->assessed > 0) {
                    // Ensure core mdl_rating record exists/updated (using the existing $context).
                    global $USER;  // The teacher.

                    $ratingdata = new stdClass();
                    $ratingdata->contextid    = $context->id;
                    $ratingdata->component    = 'mod_diary';
                    $ratingdata->ratingarea   = 'entry';
                    $ratingdata->itemid       = $entry->id;
                    $ratingdata->scaleid      = $diary->scale;
                    $ratingdata->rating       = $currentratingdata;
                    $ratingdata->userid       = $user->id;
                    $ratingdata->timemodified = time();

                    // Look for an existing rating of this entry.
                    $existing = $DB->get_record('rating', [
                        'contextid'  => $context->id,
                        'component'  => 'mod_diary',
                        'ratingarea' => 'entry',
                        'itemid'     => $entry->id,
                        'userid'     => $user->id, // Match on student's ID.
                    ]);

                    if ($existing) {
                        $ratingdata->id = $existing->id;
                        $DB->update_record('rating', $ratingdata);
                    } else {
                        $ratingdata->timecreated = time();
                        $DB->insert_record('rating', $ratingdata);
                    }

                    // Recalculate grade (now with rating in place).
                    diary_update_grades($diary, $entry->userid);
                    diary_sync_completion_state($course, $cm, $entry->userid, $diary);
                }

                // 20260211 Added due to Grok recommendation.
                $SESSION->diary_clicked_entry = $entry->id;
            }

            // 20220107 If the, Clear feedback, button is clicked process it here.
            // 20241203 Modified to work for the three report pages.
            if ($param2 == get_string('clearfeedback', 'diary')) {
                $currententry = $DB->get_record('diary_entries', ['id' => $entry->id]);
                if ($currententry) {
                    $hadfeedback = trim(strip_tags((string)$currententry->entrycomment)) !== '';
                    $hadrating = $caneditrating && $currententry->rating !== null && $currententry->rating !== '';

                    // Only clear and notify when there is something to clear.
                    if ($hadfeedback || $hadrating) {
                        $clearupdate = new StdClass();
                        $clearupdate->id = $currententry->id;
                        $clearupdate->entrycomment = null;
                        if ($caneditrating) {
                            $clearupdate->rating = null;
                        }
                        $clearupdate->teacher = $USER->id;
                        $clearupdate->timemarked = time();
                        $clearupdate->mailed = 0;
                        $DB->update_record('diary_entries', $clearupdate, false);

                        if ($caneditrating) {
                            $DB->delete_records('rating', [
                                'contextid' => $context->id,
                                'component' => 'mod_diary',
                                'ratingarea' => 'entry',
                                'itemid' => $entry->id,
                                'userid' => $entry->userid,
                            ]);

                            diary_update_grades($diary, $entry->userid);
                            diary_sync_completion_state($course, $cm, $entry->userid, $diary);
                        }
                        self::send_feedback_cleared_notification($context, $course, $diary, $entry);

                        if ($caneditrating) {
                            $entry->rating = null;
                        }
                        $entry->entrycomment = null;
                        $feedbacktext = null;
                    }
                }

                // 20260211 Added due to Grok recommendation.
                $SESSION->diary_clicked_entry = $entry->id;
            }

            // If the grade was modified from the gradebook disable edition also skip if diary is not graded.
            $gradinginfo = grade_get_grades(
                $course->id,
                'mod',
                'diary',
                $entry->diary,
                [
                    $user->id,
                ]
            );

            if (!empty($gradinginfo->items[0]) && !empty($gradinginfo->items[0]->grades[$user->id]->str_long_grade)) {
                $gradebookgrade = $gradinginfo->items[0]->grades[$user->id];
                if (
                    $gradingdisabled = !empty($gradebookgrade->locked)
                    || !empty($gradebookgrade->overridden)
                ) {
                    $attrs['disabled'] = 'disabled';
                    $hiddengradestr = '<input type="hidden" name="r' . $entry->id . '" value="' . $entry->rating . '"/>';
                    $gradebooklink = '<a href="' . $CFG->wwwroot . '/grade/report/grader/index.php?id=' . $course->id . '">';
                    $gradebooklink .= $gradebookgrade->str_long_grade . '</a>';
                    $gradebookgradestr = '<br/>' . get_string("gradeingradebook", "diary") . ':&nbsp;' . $gradebooklink;

                    $feedbackdisabledstr = 'disabled="disabled"';
                    $feedbacktext = $gradebookgrade->str_feedback ?? $feedbacktext;
                }
            }

            // 20210510 Modified Grade selector to check for Moodle version.
            $attrs['id'] = 'r' . $entry->id;
            if ($CFG->branch < 311) {
                echo html_writer::label(
                    fullname($user) . " " . get_string('grade'),
                    'r' . $entry->id,
                    true,
                    ['class' => 'accesshide']
                );
            } else {
                echo html_writer::label(
                    fullname($user) . " " . get_string('gradenoun'),
                    'r' . $entry->id,
                    true,
                    ['class' => 'accesshide']
                );
            }

            if ($advancedgrading) {
                echo isset($grades[$entry->rating]) ? s($grades[$entry->rating]) : get_string('nograde');
                if ($canrate && empty($gradingdisabled) && entry_grading::can_access_author($context, $cm, $entry->userid)) {
                    if (entry_grading::manager($context)->get_active_controller()) {
                        $url = new moodle_url('/mod/diary/grade_entry.php', ['id' => $cm->id, 'entryid' => $entry->id]);
                        echo ' ' . html_writer::link($url, get_string('advancedgradingentry', 'diary'));
                    } else {
                        echo ' ' . get_string('advancedgradingnotready', 'diary');
                        if (has_capability('moodle/grade:managegradingforms', $context)) {
                            $manageurl = new moodle_url('/grade/grading/manage.php', [
                                'contextid' => $context->id,
                                'component' => 'mod_diary',
                                'area' => 'entry',
                            ]);
                            echo ' ' . html_writer::link($manageurl, get_string('gradingmanagement', 'core_grading'));
                        }
                    }
                }
            } else if ($diary->assessed > 0) {
                if ($canrate) {
                    echo html_writer::select($grades, 'r' . $entry->id, $entry->rating, get_string("nograde") . '...', $attrs);
                } else {
                    // Keep current value stable for non-raters while allowing feedback saves.
                    $hiddengradestr = '<input type="hidden" name="r' . $entry->id . '" value="' . $entry->rating . '"/>';
                }
            }
            echo $hiddengradestr;

            $hasfeedback = trim(strip_tags((string)$entry->entrycomment)) !== '';
            $hasrating = $entry->rating !== null && $entry->rating !== '';
            $hasteacherresponse = $hasfeedback || $hasrating;

            // Rewrote next three lines to show entry needs to be regraded due to resubmission.
            if (! $hasteacherresponse) {
                echo ' <span class="needsedit">' . get_string("needsgrading", "diary") . '</span>';
            } else if (! empty($entry->timemarked) && $entry->timemodified > $entry->timemarked) {
                echo ' <span class="needsedit">' . get_string("needsregrade", "diary") . '</span>';
            } else if ($entry->timemarked) {
                echo ' <span class="lastedit"> ' . userdate($entry->timemarked) . '</span>';
            }
            if ($caneditrating && empty($gradingdisabled) && $hasrating) {
                echo self::autograde_warning($entry, $diary, $currentratingdata);
            }
            echo $gradebookgradestr;

            // 20200816 Added overall rating type and rating.
            echo '<br>' . $aggregatestr . ' ' . $currentuserrating;

            // Feedback text.
            echo html_writer::label(
                fullname($user) . " " . get_string('feedback'),
                'c' . $entry->id,
                true,
                [
                    'class' => 'accesshide',
                ]
            );
            echo '<p><textarea id="c' . $entry->id . '" name="c' . $entry->id . '" rows="6" cols="60" $feedbackdisabledstr>';
            echo p($feedbacktext);
            echo '</textarea></p>';

            // 20210630 Switched from plain textarea to an editor.
            $editor = editors_get_preferred_editor(FORMAT_HTML);
            echo $editor->use_editor(
                'c' . $entry->id,
                ['context' => $context, 'autosave' => false],
                ['return_types' => FILE_EXTERNAL]
            );

            if ($feedbackdisabledstr != '') {
                echo '<input type="hidden" name="c' . $entry->id . '" value="' . $feedbacktext . '"/>';
            }
            echo '</td></tr>';
        }
        echo '</table>';
    }

    /**
     * Teacher-only warning that a saved rating may no longer match the autograde settings.
     *
     * Settings changes are detected by comparing when the entry was rated with when the Diary settings
     * or the entry's prompt autograde rules were last saved. Other changes, such as glossary edits,
     * are detected by recalculating, but only for ratings saved with "Add to feedback".
     *
     * @param stdClass $entry The diary entry with its saved rating.
     * @param stdClass $diary The diary settings.
     * @param mixed $currentratingdata The rating autograde calculates now, or null/'' if none.
     * @return string HTML warning, or '' if none applies.
     */
    public static function autograde_warning($entry, $diary, $currentratingdata) {
        if (empty($diary->enableautorating) || $diary->assessed <= 0) {
            return '';
        }
        $messages = [];
        $settingschanged = self::autograde_settings_changed($entry, $diary);
        if ($settingschanged) {
            $messages[] = get_string('autogradesettingschanged', 'diary');
        }
        if (
            self::autograde_rating_outdated($entry, $diary, $currentratingdata)
            && ($settingschanged || self::rated_with_autograde($entry))
        ) {
            $messages[] = get_string('autogradeoutdated', 'diary', (object)[
                'current' => (int)round((float)$currentratingdata),
                'saved' => (int)$entry->rating,
                'addtofeedback' => get_string('addtofeedback', 'diary'),
            ]);
        }
        return $messages ? ' <span class="needsedit">' . implode(' ', $messages) . '</span>' : '';
    }

    /**
     * Whether the Diary settings or the entry's prompt autograde rules were saved after the entry was rated.
     *
     * The rating time is timemarked. Ratings saved without a timemarked, such as those saved by older
     * versions of "Add to feedback", fall back to the entry's timemodified.
     *
     * @param stdClass $entry The diary entry.
     * @param stdClass $diary The diary settings.
     * @return bool
     */
    public static function autograde_settings_changed($entry, $diary) {
        global $DB;
        static $rulestimes = [];

        $ratedtime = !empty($entry->timemarked) ? (int)$entry->timemarked : (int)($entry->timemodified ?? 0);
        if ($ratedtime <= 0) {
            return false;
        }
        $changed = (int)$diary->timemodified;
        $promptid = (int)$entry->promptid;
        if ($promptid > 0) {
            if (!array_key_exists($promptid, $rulestimes)) {
                $rulestimes[$promptid] = (int)$DB->get_field_sql(
                    'SELECT MAX(timemodified) FROM {diary_prompt_autograde_rules} WHERE promptid = ?',
                    [$promptid]
                );
            }
            $changed = max($changed, $rulestimes[$promptid]);
        }
        return $changed > $ratedtime;
    }

    /**
     * Whether the saved feedback shows the rating was added with "Add to feedback".
     *
     * Advanced grading forms and ratings chosen by hand do not add the autograde results to the feedback.
     *
     * @param stdClass $entry The diary entry.
     * @return bool
     */
    public static function rated_with_autograde($entry) {
        $marker = trim(explode('{', get_string('currpotrating', 'diary'))[0]);
        return $marker !== '' && str_contains((string)$entry->entrycomment, $marker);
    }

    /**
     * Whether autograde now calculates a different rating than the one saved for an entry.
     *
     * The saved rating is a whole number, so the calculated rating is rounded before comparing.
     *
     * @param stdClass $entry The diary entry with its saved rating.
     * @param stdClass $diary The diary settings.
     * @param mixed $currentratingdata The rating autograde calculates now, or null/'' if none.
     * @return bool
     */
    public static function autograde_rating_outdated($entry, $diary, $currentratingdata) {
        if (empty($diary->enableautorating) || $diary->assessed <= 0 || $diary->scale <= 0) {
            return false;
        }
        if ($entry->rating === null || $entry->rating === '' || !is_numeric($currentratingdata)) {
            return false;
        }
        return (int)round((float)$currentratingdata) !== (int)$entry->rating;
    }

    /**
     * Print the teacher feedback.
     * This renders the teacher feedback on the view.php page.
     *
     * @param array $course
     * @param array $entry
     * @param array $grades
     */
    public static function diary_print_feedback($course, $entry, $grades) {
        global $CFG, $DB, $OUTPUT, $PAGE, $USER;

        require_once($CFG->dirroot . '/lib/gradelib.php');

        $teacher = !empty($entry->teacher)
            ? $DB->get_record('user', ['id' => $entry->teacher])
            : false;

        echo '<table class="feedbackbox">';

        echo '<tr>';
        echo '<td class="left picture">';

        if ($teacher) {
            echo $OUTPUT->user_picture(
                $teacher,
                [
                    'courseid' => $course->id,
                    'alttext' => true,
                ]
            );
        }
        echo '</td>';
        echo '<td class="entryheader">';
        if ($teacher) {
            echo '<span class="author">' . fullname($teacher) . '</span>';
            echo '&nbsp;&nbsp;';
        }
        if (!empty($entry->timemarked)) {
            echo '<span class="time">' . userdate($entry->timemarked) . '</span>';
        }
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<td class="left side">&nbsp;</td>';
        echo '<td class="entrycontent">';

        echo '<div class="grade">';

        // Gradebook preference.
        $gradinginfo = grade_get_grades(
            $course->id,
            'mod',
            'diary',
            $entry->diary,
            [
                $entry->userid,
            ]
        );
        $grademax = null;
        if (!empty($gradinginfo->items[0]) && isset($gradinginfo->items[0]->grademax)) {
            $grademax = (float)$gradinginfo->items[0]->grademax;
        }

        // 20210609 Added branch check for string compatibility.
        if ($entry->rating !== null && $entry->rating !== '') {
            if ($CFG->branch > 310) {
                echo get_string('gradenoun') . ': ';
            } else {
                echo get_string('grade') . ': ';
            }
            if ($grademax !== null) {
                echo $entry->rating . '/' . number_format($grademax, 2);
            } else {
                echo $entry->rating;
            }
        } else {
            echo get_string('gradenoun') . ': ';
            if ($grademax !== null) {
                echo $entry->rating . '/' . number_format($grademax, 2);
            } else {
                echo get_string('nograde', 'diary');
            }
        }
        echo '</div>';

        // Feedback text.
        // Original code, echo format_text($entry->entrycomment, FORMAT_PLAIN); followed by new code.
        echo format_text($entry->entrycomment, FORMAT_HTML);
        $gradeitem = $gradinginfo->items[0] ?? null;
        if (
            $gradeitem && empty($gradeitem->hidden) && empty($gradeitem->grades[$entry->userid]->hidden)
                && (int)$USER->id === (int)$entry->userid && $entry->rating !== null
        ) {
            $controller = entry_grading::manager($PAGE->context)->get_active_controller();
            if ($controller) {
                echo $controller->render_grade($PAGE, $entry->id, $gradinginfo, '', false);
            }
        }
        echo '</td></tr></table>';
    }

    /**
     * Return formatted text.
     *
     * @param array $entry
     * @param array $course
     * @param array $cm
     * @return string $entrytext Text string containing a user entry.
     * @return int $entry-format Format for user entry.
     * @return array $formatoptions Array of options for a user entry.
     */
    public static function diary_format_entry_text($entry, $course = false, $cm = false) {
        if (! $cm) {
            if ($course) {
                $courseid = $course->id;
            } else {
                $courseid = 0;
            }
            $cm = get_coursemodule_from_instance('diary', $entry->diary, $courseid);
        }

        $context = context_module::instance($cm->id);
        $entrytext = file_rewrite_pluginfile_urls($entry->text, 'pluginfile.php', $context->id, 'mod_diary', 'entry', $entry->id);

        $formatoptions = [
            'context' => $context,
            'noclean' => false,
            'trusted' => false,
        ];
        return format_text($entrytext, $entry->format, $formatoptions);
    }

    /**
     * Determine whether an attached file should be rendered inline as media.
     *
     * @param \stored_file $file Stored file.
     * @return string One of: video, audio, image, or empty string.
     */
    private static function diary_get_inline_attachment_media_type($file) {
        $mimetype = strtolower((string)$file->get_mimetype());
        if (strpos($mimetype, 'video/') === 0) {
            return 'video';
        }
        if (strpos($mimetype, 'audio/') === 0) {
            return 'audio';
        }
        if (strpos($mimetype, 'image/') === 0) {
            return 'image';
        }

        $extension = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
        if (in_array($extension, ['mp4', 'webm', 'ogg', 'ogv', 'm4v', 'mov'], true)) {
            return 'video';
        }
        if (in_array($extension, ['mp3', 'm4a', 'aac', 'wav', 'oga', 'opus'], true)) {
            return 'audio';
        }
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true)) {
            return 'image';
        }

        return '';
    }

    /**
     * Resolve a browser-safe media MIME type for audio/video previews.
     *
     * @param \stored_file $file Stored file.
     * @param string $mediatype One of video, audio, image.
     * @return string Empty string means omit the type attribute.
     */
    private static function diary_get_inline_preview_mimetype($file, $mediatype) {
        $rawmimetype = strtolower(trim((string)$file->get_mimetype()));
        if ($mediatype === 'video' && strpos($rawmimetype, 'video/') === 0) {
            return $rawmimetype;
        }
        if ($mediatype === 'audio' && strpos($rawmimetype, 'audio/') === 0) {
            return $rawmimetype;
        }

        $extension = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
        $videomap = [
            'mp4' => 'video/mp4',
            'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'ogg' => 'video/ogg',
            'ogv' => 'video/ogg',
            'mov' => 'video/quicktime',
        ];
        $audiomap = [
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'aac' => 'audio/aac',
            'wav' => 'audio/wav',
            'oga' => 'audio/ogg',
            'ogg' => 'audio/ogg',
            'opus' => 'audio/opus',
            'webm' => 'audio/webm',
        ];

        if ($mediatype === 'video') {
            return $videomap[$extension] ?? '';
        }
        if ($mediatype === 'audio') {
            return $audiomap[$extension] ?? '';
        }

        return '';
    }

    /**
     * Render a single inline attachment preview block.
     *
     * @param string $mediatype One of video, audio, image.
     * @param string $filename Attachment filename.
     * @param moodle_url $streamurl Non-forced pluginfile URL.
     * @param moodle_url $downloadurl Forced-download pluginfile URL.
     * @param string $mimetype Attachment MIME type.
     * @return string
     */
    private static function diary_render_inline_attachment_preview($mediatype, $filename, $streamurl, $downloadurl, $mimetype) {
        $stream = $streamurl->out(false);
        $fallback = html_writer::link($downloadurl, get_string('download'));
        $media = '';

        if ($mediatype === 'video') {
            $sourceattrs = ['src' => $stream];
            if ($mimetype !== '') {
                $sourceattrs['type'] = $mimetype;
            }
            $source = html_writer::empty_tag('source', $sourceattrs);
            $media = html_writer::tag('video', $source . $fallback, [
                'controls' => 'controls',
                'preload' => 'metadata',
                'class' => 'diary-entry-attachment-video',
            ]);
        } else if ($mediatype === 'audio') {
            $sourceattrs = ['src' => $stream];
            if ($mimetype !== '') {
                $sourceattrs['type'] = $mimetype;
            }
            $source = html_writer::empty_tag('source', $sourceattrs);
            $media = html_writer::tag('audio', $source . $fallback, [
                'controls' => 'controls',
                'preload' => 'metadata',
                'class' => 'diary-entry-attachment-audio',
            ]);
        } else if ($mediatype === 'image') {
            $media = html_writer::empty_tag('img', [
                'src' => $stream,
                'alt' => s($filename),
                'loading' => 'lazy',
                'class' => 'diary-entry-attachment-image',
            ]);
        }

        if ($media === '') {
            return '';
        }

        return html_writer::tag(
            'div',
            html_writer::tag('div', s($filename), ['class' => 'diary-entry-attachment-media-name']) . $media,
            ['class' => 'diary-entry-attachment-media-wrap diary-entry-attachment-media-wrap-' . $mediatype]
        );
    }

    /**
     * Detect whether a file is already referenced in the entry body.
     *
     * @param \stdClass $entry Diary entry record.
     * @param \stored_file $file Stored file.
     * @return bool
     */
    private static function diary_entry_text_references_file($entry, $file) {
        $entrytext = (string)($entry->text ?? '');
        if ($entrytext === '') {
            return false;
        }

        $decodedtext = rawurldecode(html_entity_decode($entrytext, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $filepath = trim((string)$file->get_filepath(), '/');
        $filename = (string)$file->get_filename();
        $relativepath = ($filepath === '') ? $filename : ($filepath . '/' . $filename);

        $pluginfiletoken = '@@PLUGINFILE@@/';
        if (
            strpos($decodedtext, $pluginfiletoken . $relativepath) !== false
                || strpos($decodedtext, $pluginfiletoken . $filename) !== false
        ) {
            return true;
        }

        $pluginfilepath = '/mod_diary/entry/' . (int)$entry->id . '/';
        return strpos($decodedtext, $pluginfilepath . $relativepath) !== false
            || strpos($decodedtext, $pluginfilepath . $filename) !== false;
    }

    /**
     * Return a compact attachment list for a diary entry.
     *
     * @param \\stdClass $entry Diary entry record.
     * @param \\stdClass|false $course Course record.
     * @param \\stdClass|false $cm Course module record.
     * @return string
     */
    public static function diary_render_entry_attachments($entry, $course = false, $cm = false) {
        if (! $cm) {
            $courseid = $course ? (int)$course->id : 0;
            $cm = get_coursemodule_from_instance('diary', (int)$entry->diary, $courseid);
        }

        if (!$cm) {
            return '';
        }

        $context = context_module::instance($cm->id);
        $fs = get_file_storage();
        $fileswithareas = [];

        foreach (['entry', 'attachment'] as $filearea) {
            $areafiles = $fs->get_area_files($context->id, 'mod_diary', $filearea, (int)$entry->id, 'filename', false);
            if (empty($areafiles)) {
                continue;
            }

            foreach ($areafiles as $file) {
                if ($file->is_directory()) {
                    continue;
                }
                $uniquekey = $file->get_filepath() . '|' . $file->get_filename() . '|' . $file->get_contenthash();
                if (!isset($fileswithareas[$uniquekey])) {
                    $fileswithareas[$uniquekey] = [
                        'file' => $file,
                        'filearea' => $filearea,
                    ];
                }
            }
        }

        if (empty($fileswithareas)) {
            return '';
        }

        $items = [];
        $mediapreviews = [];
        $allowinlinepreviews = \diary_get_inline_attachment_previews((int)$entry->diary);

        foreach ($fileswithareas as $entryfile) {
            $file = $entryfile['file'];
            $filearea = $entryfile['filearea'];

            $downloadurl = moodle_url::make_pluginfile_url(
                $context->id,
                'mod_diary',
                $filearea,
                (int)$entry->id,
                $file->get_filepath(),
                $file->get_filename(),
                true
            );

            $streamurl = moodle_url::make_pluginfile_url(
                $context->id,
                'mod_diary',
                $filearea,
                (int)$entry->id,
                $file->get_filepath(),
                $file->get_filename(),
                false
            );

            $items[] = html_writer::tag('li', html_writer::link($downloadurl, s($file->get_filename())));

            $mediatype = self::diary_get_inline_attachment_media_type($file);
            if (
                $allowinlinepreviews
                    && $mediatype !== ''
                    && !self::diary_entry_text_references_file($entry, $file)
            ) {
                $preview = self::diary_render_inline_attachment_preview(
                    $mediatype,
                    (string)$file->get_filename(),
                    $streamurl,
                    $downloadurl,
                    self::diary_get_inline_preview_mimetype($file, $mediatype)
                );
                if ($preview !== '') {
                    $mediapreviews[] = $preview;
                }
            }
        }

        if (empty($items)) {
            return '';
        }

        $output = html_writer::start_div('diary-entry-attachments');

        if (!empty($mediapreviews)) {
            $output .= html_writer::start_div('diary-entry-attachment-previews');
            $output .= implode('', $mediapreviews);
            $output .= html_writer::end_div();
        }

        $output .= html_writer::tag('strong', 'Attachments:');
        $output .= html_writer::start_tag('ul', ['class' => 'diary-entry-attachments-list']);
        $output .= implode('', $items);
        $output .= html_writer::end_tag('ul');
        $output .= html_writer::end_div();

        return $output;
    }

    /**
     * Render comments for a diary entry.
     *
     * @param stdClass $entry Diary entry object.
     * @param stdClass $diary Diary activity object.
     * @param stdClass|bool $course Course object.
     * @param stdClass|cm_info|bool $cm Course module object.
     * @return string HTML comments output.
     */
    public static function diary_render_entry_comments($entry, $diary, $course = false, $cm = false) {
        global $CFG;

        if (empty($diary->enablecomments)) {
            return '';
        }

        if (!$cm) {
            $courseid = $course ? (int)$course->id : 0;
            $cm = get_coursemodule_from_instance('diary', (int)$entry->diary, $courseid);
        }

        if (!$cm) {
            return '';
        }

        require_once($CFG->dirroot . '/comment/lib.php');

        $context = context_module::instance($cm->id);
        $cmt = new \stdClass();
        $cmt->context = $context;
        if ($course) {
            $cmt->course = $course;
        }
        $cmt->cm = $cm;
        $cmt->area = 'diary_entries';
        $cmt->itemid = (int)$entry->id;
        $cmt->showcount = true;
        $cmt->component = 'mod_diary';

        $comment = new \comment($cmt);
        return html_writer::div($comment->output(true), 'diary-entry-comments');
    }

    /**
     * Return the editor and attachment options when editing a diary entry.
     *
     * @param array $course Course object.
     * @param array $context Context object.
     * @param array $diary Diary object.
     * @param array $entry Entry object.
     * @param string $action Action object.
     * @param string $firstkey Firstkey object.
     * @return array $editoroptions Array containing the editor and attachment options.
     * @return array $attachmentoptions Array containing the editor and attachment options.
     */
    public static function diary_get_editor_and_attachment_options($course, $context, $diary, $entry, $action, $firstkey) {
        $maxfiles = 99; // Need to add some setting.

        // 20210613 Added more custom data to use in edit_form.php to prevent illegal access.
        // 20260503 Added maxfiles/maxbytes so file_postupdate_standard_editor calls
        // file_save_draft_area_files for TinyMCE-embedded media (audio/video recordings).
        $editoroptions = [
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => $course->maxbytes,
            'timeclose' => $diary->timeclose,
            'editall' => $diary->editall,
            'editdates' => $diary->editdates,
            'enabletitles' => $diary->enabletitles,
            'autosave' => !empty($entry),
            'action' => $action,
            'firstkey' => $firstkey,
            'context' => $context,
        ];

        $attachmentoptions = [
            'subdirs' => 0,
            'maxbytes' => $course->maxbytes,
            'maxfiles' => 50,
            'accepted_types' => '*',
        ];

        return [
            $editoroptions,
            $attachmentoptions,
        ];
    }

    /**
     * Get the latest entry in mdl_diary_entries for the current user.
     *
     * Used in lib.php.
     *
     * @param int $diary ID of the current Diary activity.
     * @param int $user ID of the current user.
     * @param int $timecreated Unix time when Diary entry was created.
     * @param int $timemodified Unix time when Diary entry was last changed.
     */
    public static function get_grade_entry($diary, $user, $timecreated, $timemodified) {
        global $USER, $DB, $CFG;
        $sql = "SELECT * FROM " . $CFG->prefix . "diary_entries"
                     . " WHERE diary = " . $diary
                        . "AND userid = " . $user
                        . "AND timecreated = " . $timecreated
                        . "AND timemodified = " . $timemodified
                        . "ORDER BY timecreated";

        if ($rec = $DB->get_record_sql($sql, [])) {
            return $rec;
        } else {
            return null;
        }
    }

    /**
     * Check for existing rating entry in mdl_rating for the current user.
     *
     * Used in report.php.
     *
     * @param array $ratingoptions An array of current entry data.
     * @return array $rec An entry was found, so return it for update.
     */
    public static function check_rating_entry($ratingoptions) {
        global $USER, $DB, $CFG;
        $params = [];
        $params['contextid'] = $ratingoptions->contextid;
        $params['component'] = $ratingoptions->component;
        $params['ratingarea'] = $ratingoptions->ratingarea;
        $params['itemid'] = $ratingoptions->itemid;
        $params['userid'] = $ratingoptions->userid;
        // Optional: include timecreated in the filter if future logic requires it.

        $sql = 'SELECT * FROM ' . $CFG->prefix . 'rating'
                     . ' WHERE contextid =  ?'
                       . ' AND component =  ?'
                       . ' AND ratingarea =  ?'
                       . ' AND itemid =  ?'
                       . ' AND userid =  ?';
                       // Optional: add a timecreated condition if needed.

        if ($rec = $DB->record_exists_sql($sql, $params)) {
            $rec = $DB->get_record_sql($sql, $params);
            return ($rec);
        } else {
            return null;
        }
    }

    /**
     * Check for existing rating entry in mdl_rating for the current user.
     *
     * Used in view.php.
     *
     * @param int $aggregate The Diary rating method.
     * @return string $aggregatestr Return the language string for the rating method.
     */
    public static function get_diary_aggregation($aggregate) {
        $aggregatestr = null;
        switch ($aggregate) {
            case 0:
                $aggregatestr = get_string('aggregatenone', 'rating');
                break;
            case 1:
                $aggregatestr = get_string('aggregateavg', 'rating');
                break;
            case 2:
                $aggregatestr = get_string('aggregatecount', 'rating');
                break;
            case 3:
                $aggregatestr = get_string('aggregatemax', 'rating');
                break;
            case 4:
                $aggregatestr = get_string('aggregatemin', 'rating');
                break;
            case 5:
                $aggregatestr = get_string('aggregatesum', 'rating');
                break;
            default:
                $aggregatestr = 'AVG'; // Default to this to avoid real breakage - MDL-22270.
                debugging('Incorrect call to get_aggregation_method(), incorrect aggregate method ' . $aggregate, DEBUG_DEVELOPER);
        }
        return $aggregatestr;
    }

    /**
     * Counts all the diary entries (optionally in a given group).
     * Called from view.php and index.php.
     * 20211219 Moved here from lib.php.
     * @param array $diary
     * @param int $groupid
     * @return int count($diarys) Count of diary entries.
     */
    public static function diary_count_entries($diary, $groupid = 0) {
        global $DB, $CFG, $USER;
        $cm = diary_get_coursemodule($diary->id);
        $context = context_module::instance($cm->id);
        // Get the groupmode which should be 0, 1, or 2.
        $groupmode = $cm->groupmode;

        // If user is in a group, how many users in each Diary activity?
        if ($groupid && ($groupmode > '0')) {
            // Show entry counts only if a member of the currently selected group.
            // 20230131 Fixed ticket Diary_954.
            $sql = "SELECT DISTINCT u.id FROM {diary_entries} de
                       JOIN {groups_members} g ON g.userid = de.userid
                       JOIN {user} u ON u.id = g.userid
                      WHERE de.diary = :did AND g.groupid = :gidid";

            $params = [];
            // 20230131 Changed gidid to use $groupid;
            $params = ['did' => $diary->id] + ['gidid' => $groupid];
            $diarys = $DB->get_records_sql($sql, $params);
        } else if (!$groupid && ($groupmode > '0')) {
            // Check all the diary entries from the whole course.
            // If not currently a group member, but group mode is set for separate groups or visible groups,
            // see if this user has made entries anyway, made an entry before mode was changed or made an
            // entry before removal from a group.
            $sql = "SELECT DISTINCT u.id
                       FROM {diary_entries} de
                       JOIN {user} u ON u.id = de.userid
                      WHERE de.diary = :did";
            $params = [];
            $params = ['did' => $diary->id];
            $diarys = $DB->get_records_sql($sql, $params);
        } else {
            // 20230131 Swapped this and the one right above. If activity is set to, No groups, use this.
            $sql = "SELECT DISTINCT u.id
                       FROM {diary_entries} de
                       JOIN {user} u ON u.id = de.userid
                      WHERE de.diary = :did";
            $params = [];
            $params = ['did' => $diary->id];
            $diarys = $DB->get_records_sql($sql, $params);
        }

        if (!$diarys) {
            return 0;
        }

        $canadd = get_users_by_capability($context, 'mod/diary:addentries', 'u.id');
        $entriesmanager = get_users_by_capability($context, 'mod/diary:manageentries', 'u.id');

        // If not enrolled or not an admin, teacher, or manager, then return nothing.
        if ($canadd || $entriesmanager) {
            return count($diarys);
        } else {
            return 0;
        }
    }

    /**
     * Update diary entries feedback(optionally in a given group).
     * Called from report.php, reportsingle.php, and reportone.php.
     * 20220105 Moved here from report.php and reportsingle.php.
     * 20240930 Now also used from reportone.php.
     * @param array $cm
     * @param array $context
     * @param array $diary
     * @param array $data
     * @param array $entrybyuser
     * @param array $entrybyentry
     * @return int count($diarys) Count of diary entries.
     */
    public static function diary_entries_feedback_update($cm, $context, $diary, $data, $entrybyuser, $entrybyentry) {
        global $DB, $CFG, $OUTPUT, $USER, $SESSION;

        confirm_sesskey();
        $canrate = has_capability('mod/diary:rate', $context) && !entry_grading::enabled($context, $diary);
        $feedback = [];
        $data = (array) $data;
        // My single data entry contains id, sesskey, and three other items, entry, feedback, and ???
        // Peel out all the data from variable names.
        // 20260909 Only accept keys matching r<id> or c<id> (e.g. "r15", "c15") so that unrelated
        // form fields starting with "r" or "c" (such as an editor field literally named "content")
        // can't be misread as feedback data and cause an undefined array key later.
        foreach ($data as $key => $val) {
            if (preg_match('/^([rc])(\d+)$/', (string)$key, $matches)) {
                $type = $matches[1];
                $num = $matches[2];
                $feedback[$num][$type] = $val;
            }
        }

        // 20260215 Get the last edited entry ID for scroll-back functionality.
        $lasteditedentry = isset($data['last_edited_entry']) ? (int)$data['last_edited_entry'] : 0;

        $timenow = time();
        // 20241129 Changed from 0 to 1. 20250113 Changed from 0 to 1, again.
        // 20211203 Changed back to 0.
        $count = 1;
        foreach ($feedback as $num => $vals) {
            // 20260909 Guard against stray/unexpected keys that don't correspond to a real entry.
            if (!isset($entrybyentry[$num])) {
                continue;
            }
            $entry = $entrybyentry[$num];
            // Only update entries where feedback has actually changed.
            $ratingchanged = false;
            $commentchanged = false;
            if ($diary->assessed != RATING_AGGREGATE_NONE && $canrate && array_key_exists('r', $vals)) {
                $studentrating = clean_param($vals['r'], PARAM_INT);
            } else {
                $studentrating = $entry->rating;
            }
            $studentcomment = clean_text($vals['c'] ?? '', FORMAT_HTML);
            if ($canrate && $studentrating != $entry->rating && !($studentrating == '' && $entry->rating == "0")) {
                $ratingchanged = true;
            }

            if ($studentcomment != $entry->entrycomment) {
                $commentchanged = true;
            }

            if ($ratingchanged || $commentchanged) {
                $newentry = new StdClass();
                if ($canrate) {
                    $newentry->rating = $studentrating;
                }
                $newentry->entrycomment = $studentcomment;
                $newentry->teacher = $USER->id;
                $newentry->timemarked = $timenow;
                $newentry->mailed = 0; // Make sure mail goes out (again, even). This might need to be entrynoticemailed.
                $newentry->id = $num;
                if (!$DB->update_record("diary_entries", $newentry)) {
                    notify("Failed to update the diary feedback for user $entry->userid");
                } else {
                    $count++;
                }
                if ($canrate) {
                    $entrybyuser[$entry->userid]->rating = $studentrating;
                }
                $entrybyuser[$entry->userid]->entrycomment = $studentcomment;
                $entrybyuser[$entry->userid]->teacher = $USER->id;
                $entrybyuser[$entry->userid]->timemarked = $timenow;

                $records[$entry->id] = $entrybyuser[$entry->userid];

                // Compare to database view.php line 465.
                if ($diary->assessed != RATING_AGGREGATE_NONE && $canrate) {
                    // 20200812 Added rating code and got it working.
                    $ratingoptions = new stdClass();
                    $ratingoptions->contextid = $context->id;
                    $ratingoptions->component = 'mod_diary';
                    $ratingoptions->ratingarea = 'entry';
                    $ratingoptions->itemid = $entry->id;
                    $ratingoptions->aggregate = $diary->assessed; // The aggregation method.
                    $ratingoptions->scaleid = $diary->scale;
                    $ratingoptions->rating = $studentrating;
                    $ratingoptions->userid = $entry->userid;
                    $ratingoptions->timecreated = $entry->timecreated;
                    $ratingoptions->timemodified = $entry->timemodified;
                    $ratingoptions->returnurl = $CFG->wwwroot . '/mod/diary/report.php?id' . $cm->id;
                    $ratingoptions->assesstimestart = $diary->assesstimestart;
                    $ratingoptions->assesstimefinish = $diary->assesstimefinish;
                    // 20200813 Check if there is already a rating, and if so, just update it.
                    if ($rec = self::check_rating_entry($ratingoptions)) {
                        $ratingoptions->id = $rec->id;
                        $DB->update_record('rating', $ratingoptions, false);
                    } else {
                        $DB->insert_record('rating', $ratingoptions, false);
                    }
                }

                $diary = $DB->get_record(
                    "diary",
                    [
                        "id" => $entrybyuser[$entry->userid]->diary,
                    ]
                );
                $diary->cmidnumber = $cm->idnumber;

                diary_update_grades($diary, $entry->userid);
                $synccourse = get_course($cm->course);
                diary_sync_completion_state($synccourse, $cm, $entry->userid, $diary);
            }
            echo $OUTPUT->notification(get_string("feedbackupdated", "diary", "$count"), "notifysuccess");
        }

        // 20260215 Set session variable to scroll back to last edited entry.
        if ($lasteditedentry > 0) {
            $SESSION->diary_clicked_entry = $lasteditedentry;
        }
    }

    /**
     * 20240924 Created to check permissions before deleting an entry.
     *
     * Check if current user can delete and the timeclose has not expired.
     *
     * @param int $usr User id.
     * @param int $id Course module id.
     * @param stdClass $entry Diary entry record.
     * @param stdClass|null $course Course record if already available.
     * @return bool
     */
    public static function is_deleteable_by_me($usr, $id, $entry, $course) {
        global $DB;
        $context = context_module::instance($id);
        $diary = $DB->get_record(
            'diary',
            [
                'id' => $entry->diary,
            ]
        );

        // If the limits above are all okay, can use the function just above here, for the actual delete.

        $entry = $DB->get_record('diary_entries', ['id' => $id]);
        if (is_null($course)) {
            $crs = 0;
        } else {
            $crs = $course->id;
        }

        // 20241004 At this point, we need to check if can manageentries and can addentries.
        // For someone with manageentries let them always delete.
        // For someone with ONLY addentries let them delete if dates allow.
        $entriesmanager = has_capability('mod/diary:manageentries', $context);
        $diarymanager = has_capability('mod/diary:addinstance', $context);
        $canadd = has_capability('mod/diary:addentries', $context);

        if ($entriesmanager && $diarymanager && $canadd) {
            return true;
        } else if ($canadd && self::diary_available($diary)) {
            // Students wind up here, only if deleteentry is enabled.
            return true;
        }
    }
}
