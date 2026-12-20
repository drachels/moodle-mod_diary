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
 * Grade a Diary entry using the activity's selected advanced grading method.
 *
 * @package mod_diary
 * @copyright 2026 AL Rachels (drachels@drachels.com)
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_diary\form\grade_entry;
use mod_diary\local\entry_grading;
use mod_diary\local\results;

require_once('../../config.php');
require_once($CFG->libdir . '/gradelib.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);
$entryid = required_param('entryid', PARAM_INT);
$cm = get_coursemodule_from_id('diary', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, false, $cm);
$context = context_module::instance($id);
require_capability('mod/diary:manageentries', $context);
require_capability('mod/diary:rate', $context);

$diary = $DB->get_record('diary', ['id' => $cm->instance], '*', MUST_EXIST);
$entry = $DB->get_record('diary_entries', ['id' => $entryid, 'diary' => $diary->id], '*', MUST_EXIST);
if (!entry_grading::can_access_author($context, $cm, $entry->userid)) {
    throw new moodle_exception('notingroup');
}
$grades = grade_get_grades($course->id, 'mod', 'diary', $diary->id, $entry->userid);
$item = $grades->items[0] ?? null;
$grade = $item->grades[$entry->userid] ?? null;
if (!empty($item->locked) || !empty($grade->locked) || !empty($grade->overridden)) {
    throw new moodle_exception('advancedgradinglocked', 'diary');
}

$controller = entry_grading::enabled($context, $diary) ? entry_grading::manager($context)->get_active_controller() : null;
if (!$controller) {
    throw new moodle_exception('advancedgradingnotready', 'diary');
}
$controller->set_grade_range(make_grades_menu($diary->scale));

$PAGE->set_url('/mod/diary/grade_entry.php', ['id' => $id, 'entryid' => $entryid]);
$PAGE->set_title(get_string('advancedgradingentry', 'diary'));
$PAGE->set_heading($course->fullname);
$returnurl = new moodle_url('/mod/diary/reportone.php', ['id' => $id, 'entryid' => $entryid, 'user' => $entry->userid]);

$instanceid = 0;
if (data_submitted()) {
    require_sesskey();
    $instanceid = required_param('gradinginstanceid', PARAM_INT);
    $DB->get_record('grading_instances', [
        'id' => $instanceid,
        'definitionid' => $controller->get_definition()->id,
        'raterid' => $USER->id,
        'itemid' => $entryid,
        'status' => gradingform_instance::INSTANCE_STATUS_INCOMPLETE,
    ], 'id', MUST_EXIST);
}
$instance = $controller->get_or_create_instance($instanceid, $USER->id, $entryid);
$form = new grade_entry($PAGE->url, ['id' => $id, 'entryid' => $entryid, 'instance' => $instance]);
if ($form->is_cancelled()) {
    $instance->cancel();
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    entry_grading::save($context, $cm, $diary, $entry, $instance, $data->advancedgrading);
    redirect($returnurl, get_string('changessaved'));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('advancedgradingentry', 'diary'));
if ($entry->title) {
    echo $OUTPUT->heading(format_string($entry->title, true, ['context' => $context]), 3);
}
echo results::diary_format_entry_text($entry, $course, $cm);
echo results::diary_render_entry_attachments($entry, $course, $cm);
$form->display();
echo $OUTPUT->footer();
