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

use context_module;
use mod_diary\form\grade_entry;
use mod_diary\local\entry_grading;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Advanced entry grading tests.
 *
 * @package mod_diary
 * @copyright 2026 AL Rachels (drachels@drachels.com)
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(entry_grading::class)]
final class entry_grading_test extends \advanced_testcase {
    /**
     * An advanced score replaces only its own entry rating and updates the existing gradebook average.
     */
    public function test_advanced_grade_updates_the_existing_aggregate(): void {
        global $CFG, $DB, $PAGE, $USER;
        require_once($CFG->dirroot . '/mod/diary/lib.php');
        require_once($CFG->dirroot . '/rating/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $module = $generator->create_module('diary', [
            'course' => $course->id,
            'scale' => 100,
            'assessed' => RATING_AGGREGATE_AVERAGE,
        ]);
        $cm = get_coursemodule_from_id('diary', $module->cmid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        $PAGE->set_cm($cm, $course);
        $PAGE->set_url('/mod/diary/grade_entry.php', ['id' => $cm->id]);
        $diary = $DB->get_record('diary', ['id' => $cm->instance], '*', MUST_EXIST);
        $this->assertFalse(entry_grading::enabled($context, $diary));
        $manager = entry_grading::manager($context);
        $manager->set_active_method('guide');
        $this->assertTrue(entry_grading::enabled($context, $diary));
        $this->assertNull($manager->get_active_controller());

        $entry = (object)['diary' => $diary->id, 'userid' => $student->id, 'text' => 'Diary entry'];
        $entry->id = $DB->insert_record('diary_entries', $entry);
        $otherentryid = $DB->insert_record('diary_entries', [
            'diary' => $diary->id, 'userid' => $student->id, 'text' => 'Earlier entry', 'rating' => 40,
        ]);
        $rating = [
            'contextid' => $context->id, 'component' => 'mod_diary', 'ratingarea' => 'entry',
            'scaleid' => 100, 'userid' => $student->id, 'timecreated' => 1, 'timemodified' => 1,
        ];
        $originalratingid = $DB->insert_record('rating', $rating + ['itemid' => $entry->id, 'rating' => 20]);
        $DB->insert_record('rating', $rating + ['itemid' => $otherentryid, 'rating' => 40]);

        $rubricgenerator = $generator->get_plugin_generator('gradingform_rubric');
        $controller = $rubricgenerator->get_test_rubric($context, 'mod_diary', 'entry');
        $manager->set_active_method('rubric');
        $controller->set_grade_range(make_grades_menu(100));
        $this->assertInstanceOf(\gradingform_rubric_controller::class, $manager->get_active_controller());
        $instance = $controller->get_or_create_instance(0, $USER->id, $entry->id);
        $data = $rubricgenerator->get_test_form_data($controller, $entry->id, 2, 'Good', 2, 'Good');
        grade_entry::mock_submit([
            'id' => $cm->id,
            'entryid' => $entry->id,
            'gradinginstanceid' => $instance->get_id(),
            'advancedgrading' => $data,
        ]);
        $form = new grade_entry($PAGE->url, ['id' => $cm->id, 'entryid' => $entry->id, 'instance' => $instance]);
        $validated = $form->get_data();
        $this->assertNotNull($validated);
        entry_grading::save($context, $cm, $diary, $entry, $instance, $validated->advancedgrading);

        $this->assertEquals(100, $DB->get_field('diary_entries', 'rating', ['id' => $entry->id]));
        $this->assertEquals(40, $DB->get_field('diary_entries', 'rating', ['id' => $otherentryid]));
        $this->assertEquals(100, $DB->get_field('rating', 'rating', ['id' => $originalratingid]));
        $this->assertEquals(2, $DB->count_records('rating', ['contextid' => $context->id]));
        $this->assertEquals(70, diary_get_user_grades($diary, $student->id)[$student->id]->rawgrade);
        $item = grade_get_grades($course->id, 'mod', 'diary', $diary->id, $student->id)->items[0];
        $this->assertEquals(70, $item->grades[$student->id]->grade);
    }

    /**
     * The activity settings offer core's grading methods under Ratings.
     */
    public function test_grading_method_selector_in_ratings_settings(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/diary/mod_form.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_course($course);
        $PAGE->set_url('/course/modedit.php', ['add' => 'diary', 'course' => $course->id, 'section' => 0]);
        [, , $section, $cm, $data] = prepare_new_moduleinfo_data($course, 'diary', 0);
        $form = new \mod_diary_mod_form($data, $section->section, $cm, $course);
        $html = $form->render();
        $this->assertStringContainsString('name="advancedgradingmethod_entry"', $html);
        $this->assertStringContainsString('value="rubric"', $html);
        $this->assertStringContainsString('value="guide"', $html);
        if (isset(\grading_manager::available_methods()['checklist'])) {
            $this->assertStringContainsString('value="checklist"', $html);
        }
    }

    /**
     * A third-party Checklist can grade an entry against a Moodle scale.
     */
    public function test_checklist_grades_an_entry_on_a_scale(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/mod/diary/lib.php');
        require_once($CFG->dirroot . '/rating/lib.php');
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        if (!isset(\grading_manager::available_methods()['checklist'])) {
            $this->markTestSkipped('The Checklist advanced grading plugin is not installed.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $scale = $generator->create_scale(['scale' => 'Needs work,Meets expectations,Exceeds expectations']);
        $diary = $generator->create_module('diary', [
            'course' => $course->id, 'scale' => -$scale->id, 'assessed' => RATING_AGGREGATE_MAXIMUM,
        ]);
        $cm = get_coursemodule_from_id('diary', $diary->cmid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        $manager = entry_grading::manager($context);
        $manager->set_active_method('checklist');
        $controller = $manager->get_controller('checklist');
        $controller->update_definition((object)[
            'name' => 'Entry checklist',
            'status' => \gradingform_controller::DEFINITION_STATUS_READY,
            'description_editor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
            'checklist' => ['groups' => ['NEWID1' => [
                'description' => 'Entry content',
                'sortorder' => 1,
                'items' => [
                    'NEWID1' => ['definition' => 'Addresses the prompt', 'score' => 1, 'sortorder' => 1],
                    'NEWID2' => ['definition' => 'Reflects on the topic', 'score' => 1, 'sortorder' => 2],
                ],
            ]]],
        ]);
        $controller = $manager->get_active_controller();
        $this->assertInstanceOf(\gradingform_checklist_controller::class, $controller);
        $controller->set_grade_range(make_grades_menu(-$scale->id));
        $entry = (object)['diary' => $diary->id, 'userid' => $student->id, 'text' => 'Diary entry'];
        $entry->id = $DB->insert_record('diary_entries', $entry);
        $groups = $controller->get_definition()->checklist_groups;
        $groupid = array_key_first($groups);
        $itemid = array_key_first($groups[$groupid]['items']);
        $instance = $controller->get_or_create_instance(0, $USER->id, $entry->id);
        entry_grading::save($context, $cm, $diary, $entry, $instance, [
            'groups' => [$groupid => ['items' => [$itemid => ['id' => $itemid]]]],
        ]);

        $this->assertEquals(2, $DB->get_field('diary_entries', 'rating', ['id' => $entry->id]));
        $this->assertEquals(2, diary_get_user_grades($diary, $student->id)[$student->id]->rawgrade);
    }
}
