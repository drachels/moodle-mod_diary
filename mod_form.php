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
 * This file contains the forms to create and edit an instance of the diary module.
 *
 * @package   mod_diary
 * @copyright 2019 AL Rachels (drachels@drachels.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
use mod_diary\local\diarystats;
use mod_diary\local\prompts;

require_once($CFG->dirroot . '/course/moodleform_mod.php');
require_once($CFG->dirroot . '/rating/lib.php');
require_once($CFG->dirroot . '/mod/diary/lib.php');

/**
 * Diary settings form.
 *
 * @package   mod_diary
 * @copyright 2019 AL Rachels (drachels@drachels.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_diary_mod_form extends moodleform_mod {
    /** Threshold above which Count of ratings + Point warning applies. */
    /** @var int */
    const COUNT_RATINGS_POINT_WARNING_THRESHOLD = 10;

    /** Settings for adding repeated form elements. */
    /** @var int */
    const NUM_ITEMS_DEFAULT = 0;
    /** @var int */
    const NUM_ITEMS_MIN = 0;
    /** @var int */
    const NUM_ITEMS_ADD = 1;

    /** Number of rows in TEXTAREA elements. */
    /** @var int */
    const TEXTAREA_ROWS = 3;

    /**
     * diary is plugin name without leading "mod_".
     */
    public function mod() {
        return substr($this->plugin_name(), 4);
    }

    /**
     * Plugin name is class name without trailing "mod_form"
     */
    public function plugin_name() {
        return substr(get_class($this), 0, -9);
    }

    /**
     * Fetch a constant from the plugin class.
     *
     * @param string $name
     */
    protected function plugin_constant($name) {
        $plugin = $this->plugin_name();
        return constant($plugin . '::' . $name);
    }

    /**
     * Define the diary activity settings form.
     *
     * @return void
     */
    public function definition() {
        global $COURSE, $PAGE, $CFG;
        // Cache the plugin name.
        $plugin = 'mod_diary';
        $diaryconfig = get_config('mod_diary');

        // 20210706 Add Javascript to expand/contract text input fields. NOT sure if this is needed.
        $params = [];
        $PAGE->requires->js_call_amd("$plugin/form", 'init', $params);

        // 20210706 Cache options for form elements to input text.
        $shorttextoptions = ['size' => 3, 'style' => 'width: auto'];
        $mediumtextoptions = ['size' => 5, 'style' => 'width: auto'];
        $longtextoptions = ['size' => 10, 'style' => 'width: auto'];

        // 20210706 Cache options for show/hide elements.
        // 20220115 NOT in use yet.
        $showhideoptions = diarystats::get_showhide_options($plugin);

        // 20210706 Cache options for form elements to select a rating.
        $ratingoptions = diarystats::get_rating_options($plugin);

        $mform = &$this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('diaryname', 'diary'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        $this->standard_intro_elements(get_string('diarydescription', 'diary'));

        // 20210706 Add the availability header.
        $name = 'availibilityhdr';
        $label = get_string('availability');
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, true);

        // 20200915 Moved check so daysavailable is hidden unless using weekly format.
        if ($COURSE->format == 'weeks') {
            $options = [];
            $options[0] = get_string('alwaysopen', 'diary');
            for ($i = 1; $i <= 13; $i++) {
                $options[$i] = get_string('numdays', '', $i);
            }
            for ($i = 2; $i <= 16; $i++) {
                $days = $i * 7;
                $options[$days] = get_string('numweeks', '', $i);
            }
            $options[365] = get_string('numweeks', '', 52);
            $mform->addElement('select', 'days', get_string('daysavailable', 'diary'), $options);
            $mform->addHelpButton('days', 'daysavailable', 'diary');

            $mform->setDefault('days', '7');
        } else {
            $mform->setDefault('days', '0');
        }

        $mform->addElement(
            'date_time_selector',
            'timeopen',
            get_string('diaryopentime', 'diary'),
            [
                'optional' => true,
                'step' => 1,
            ]
        );
        $mform->addHelpButton('timeopen', 'diaryopentime', 'diary');

        $mform->addElement(
            'date_time_selector',
            'timeclose',
            get_string('diaryclosetime', 'diary'),
            [
                'optional' => true,
                'step' => 1,
            ]
        );
        $mform->addHelpButton('timeclose', 'diaryclosetime', 'diary');

        // 20201015 Added Edit all, enable/disable setting. 20230925 Modified to use site default.
        $name = 'editall';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->editall);

        // 20241113 Added Delete entry, enable/disable setting.
        $name = 'deleteentry';
        $label = get_string('deleteentries', $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->deleteentries);

        // 20201119 Added Edit dates, enable/disable setting. 20230925 Modified to use site default.
        $name = 'editdates';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->editdates);

        // Maximum number of times an existing entry can be opened for editing.
        $name = 'maxeditopens';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, (int)($diaryconfig->maxeditopens ?? 0));

        // Prompt assignment mode controls (Phase 1 plumbing, default keeps current behavior).
        $name = 'promptmode';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $this->get_promptmode_options($plugin));
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 0);

        $name = 'sequentialgradedpacing';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 1);
        $mform->disabledIf($name, 'promptmode', 'neq', prompts::PROMPTMODE_SEQUENTIALGRADED);

        $name = 'requiredpromptcount';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 0);
        $mform->disabledIf($name, 'promptmode', 'in', [0, 1, 2, 3]);

        // 20210704 Added heading for appearance options section.
        $name = 'appearancehdr';
        $label = get_string('appearance');
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, true);

        // Diary entry/feedback overall background colour setting.
        $name = 'entrybgc';
        $label = get_string('entrybgc_title', 'diary');
        $description = get_string('entrybgc_descr', 'diary');
        $default = get_string('entrybgc_colour', 'diary');
        $mform->setType($name, PARAM_TEXT);
        $mform->addElement('text', $name, $label, ['id' => 'diary_entrybgc_picker']);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setDefault($name, $diaryconfig->entrybgc);

        // Diary entry text background colour setting.
        $name = 'entrytextbgc';
        $label = get_string('entrytextbgc_title', 'diary');
        $description = get_string('entrytextbgc_descr', 'diary');
        $default = get_string('entrytextbgc_colour', 'diary');
        $mform->setType($name, PARAM_TEXT);
        $mform->addElement('text', $name, $label, ['id' => 'diary_entrytextbgc_picker']);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setDefault($name, $diaryconfig->entrytextbgc);

        // Entry/prompt border toggle for this activity.
        $name = 'enableborders';
        $label = get_string('enableborders', 'diary');
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, (int)($diaryconfig->enableborders ?? 0));

        $name = 'borderstyle';
        $label = get_string('borderstyle', 'diary');
        $mform->addElement('select', $name, $label, [
            'none' => get_string('borderstylenone', 'diary'),
            'thin' => get_string('borderstylethin', 'diary'),
            'double' => get_string('borderstyledouble', 'diary'),
        ]);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_ALPHANUMEXT);
        $mform->setDefault($name, $diaryconfig->borderstyle ?? 'none');
        $mform->disabledIf($name, 'enableborders', 'eq', 0);

        $name = 'bordercolor';
        $label = get_string('bordercolor', 'diary');
        $mform->addElement('text', $name, $label, ['id' => 'diary_bordercolor_picker']);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_TEXT);
        $mform->setDefault($name, $diaryconfig->bordercolor ?? get_string('bordercolor_default', 'diary'));
        $mform->disabledIf($name, 'enableborders', 'eq', 0);

        $name = 'inlineattachmentpreviews';
        $label = get_string('inlineattachmentpreviews', 'diary');
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, (int)($diaryconfig->inlineattachmentpreviews ?? 0));

        $mform->addElement('html', "
            <script>
                (function() {
                    var ids = ['diary_entrybgc_picker', 'diary_entrytextbgc_picker', 'diary_bordercolor_picker'];
                    var colors = {
                        'red': '#ff0000', 'blue': '#0000ff', 'green': '#008000',
                        'yellow': '#ffff00', 'pink': '#ffc0cb', 'white': '#ffffff',
                        'orange': '#ffa500', 'purple': '#800080'
                    };
                    ids.forEach(function(id) {
                        var cp = document.getElementById(id);
                        if (cp) {
                            var currentVal = cp.value.toLowerCase();
                            if (colors[currentVal]) {
                                cp.value = colors[currentVal];
                            }
                            cp.type = 'color';
                            cp.style.width = '60px';
                            cp.style.height = '35px';
                            cp.style.cursor = 'pointer';
                        }
                    });
                })();
            </script>
        ");

        // 20210812 Added enable/disable setting for statistics.
        $name = 'enablestats';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->enablestats);

        // 20231109 Added enable/disable setting for titles.
        $name = 'enabletitles';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->enabletitles);

        // 20260830 Added enable/disable setting for entry comments.
        $name = 'enablecomments';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->enablecomments ?? 0);

        // 20250301 Added heading for submission options section.
        $name = 'submissionsettingshdr';
        $label = get_string('submissionsettings', 'diary');
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, true);

        // 20250301 Added enable/disable setting for email upon submitting an entry.
        $name = 'submissionemail';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, 0);

        // 20230204 Added enable/disable setting for teacheremail.
        $options = [];
        $options['0'] = 'Delay';
        $options['1'] = 'Now';

        // 20230204 Added enable/disable setting for teacheremail.
        $name = 'teacheremail';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $options);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->teacheremail);
        $mform->disabledIf($name, 'submissionemail', 'eq', 0);

        // 20230204 Added enable/disable setting for studentemail.
        $name = 'studentemail';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $options);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->studentemail);
        $mform->disabledIf($name, 'submissionemail', 'eq', 0);

        // 20210704 Added heading for autorating options section.
        $name = 'autorating';
        $label = get_string($name, $plugin);
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, true);

        // 20210709 Added enable/disable setting for autorating.
        $name = 'enableautorating';
        $label = get_string($name, $plugin);
        $mform->addElement('selectyesno', $name, $label);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->autorating);

        // 20210711 Added heading for minimum/maximum options section.
        $name = 'minmaxhdr';
        $label = get_string($name, $plugin);
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, true);

        // 20210709 Added minimum character count setting.
        $name = 'mincharacterlimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->mincharacterlimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20210709 Added maximum character count setting.
        $name = 'maxcharacterlimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->maxcharacterlimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added a selector to set error percent of each minimum or maximum character penalty.
        $name = 'minmaxcharpercent';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $ratingoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setDefault($name, $diaryconfig->minmaxcharpercent);
        $mform->setType($name, PARAM_INT);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20210709 Added minimum word count setting.
        $name = 'minwordlimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->minwordlimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20210709 Added maximum word count setting.
        $name = 'maxwordlimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->maxwordlimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added a selector to set error percent of each minimum or maximum word penalty.
        $name = 'minmaxwordpercent';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $ratingoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setDefault($name, $diaryconfig->minmaxwordpercent);
        $mform->setType($name, PARAM_INT);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added minimum sentence count setting.
        $name = 'minsentencelimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->minsentencelimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added maximum sentence count setting.
        $name = 'maxsentencelimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->maxsentencelimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added a selector to set error percent of each minimum or maximum sentence penalty.
        $name = 'minmaxsentpercent';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $ratingoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setDefault($name, $diaryconfig->minmaxsentpercent);
        $mform->setType($name, PARAM_INT);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added minimum paragraph count setting.
        $name = 'minparagraphlimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->minparagraphlimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added maximum paragraph count setting.
        $name = 'maxparagraphlimit';
        $label = get_string($name, $plugin);
        $mform->addElement('text', $name, $label, $mediumtextoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType($name, PARAM_INT);
        $mform->setDefault($name, $diaryconfig->maxparagraphlimit);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20211006 Added a selector to set error percent of each minimum or maximum paragraph penalty.
        $name = 'minmaxparapercent';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $ratingoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setDefault($name, $diaryconfig->minmaxparapercent);
        $mform->setType($name, PARAM_INT);
        $mform->disabledIf($name, 'enableautorating', 'eq', 0);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // Optional completion requirements based on advanced writing metrics.
        $name = 'completionmetricrequirementshdr';
        $label = get_string('completionmetricrequirements', $plugin);
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, false);
        $mform->addElement(
            'static',
            'completionmetricrequirementshelp',
            '',
            get_string('completionmetricrequirements_help', $plugin)
        );

        $operatoroptions = $this->get_metric_operator_options($plugin);
        foreach ($this->get_metric_requirement_definitions() as $key => $stringkey) {
            $metriclabel = get_string($stringkey, $plugin);
            $enabledname = 'metricreq_enable_' . $key;
            $operatorname = 'metricreq_op_' . $key;
            $valuename = 'metricreq_val_' . $key;
            $penaltyname = 'metricreq_pen_' . $key;

            $mform->addElement('advcheckbox', $enabledname, $metriclabel, '', [], [0, 1]);
            $mform->addHelpButton($enabledname, $stringkey, $plugin);
            $mform->setType($enabledname, PARAM_INT);
            $mform->setDefault($enabledname, 0);

            $mform->addElement('select', $operatorname, get_string('completionmetricoperator', $plugin), $operatoroptions);
            $mform->setType($operatorname, PARAM_INT);
            $mform->setDefault($operatorname, in_array($key, ['fkgrade', 'fogindex']) ? 1 : 0);
            $mform->disabledIf($operatorname, $enabledname, 'eq', 0);

            $mform->addElement('text', $valuename, get_string('completionmetricthreshold', $plugin), $mediumtextoptions);
            $mform->setType($valuename, PARAM_RAW_TRIMMED);
            $mform->disabledIf($valuename, $enabledname, 'eq', 0);

            $mform->addElement('text', $penaltyname, get_string('completionmetricpenalty', $plugin), $mediumtextoptions);
            $mform->setType($penaltyname, PARAM_INT);
            $mform->setDefault($penaltyname, 1);
            $mform->disabledIf($penaltyname, $enabledname, 'eq', 0);
        }

        // 20210703 Added the common errors header.
        $name = 'commonerrors';
        $label = get_string($name, $plugin);
        $mform->addElement('header', $name, $label);
        $mform->setExpanded($name, true);

        // 20210703 Added selector to pick a glossary of common errors.
        $name = 'errorcmid';
        $label = get_string($name, $plugin);
        $options = $this->get_errorcmid_options($PAGE->course->id);
        $mform->addElement('select', $name, $label, $options);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setType('errorcmid', PARAM_INT);
        $mform->disabledIf('errorcmid', 'itemtype', 'eq', 5);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20210703 Added a selector to set error percent of each penalty.
        $name = 'errorpercent';
        $label = get_string($name, $plugin);
        $mform->addElement('select', $name, $label, $ratingoptions);
        $mform->addHelpButton($name, $name, $plugin);
        $mform->setDefault($name, $this->get_my_default_value($name, 5));
        $mform->setType($name, PARAM_INT);
        $mform->disabledIf($name, 'errorcmid', 'eq', 0);
        $mform->disabledIf($name, 'itemtype', 'eq', 5);
        $mform->disabledIf($name, 'enablestats', 'eq', 0);

        // 20260401 Keep the three common-error matching controls on one row (Essay-style).
        $errormatchgroup = [];
        $errormatchgroup[] = $mform->createElement('select', 'errorfullmatch', '', $this->diary_get_fullmatch_options($plugin));
        $errormatchgroup[] = $mform->createElement('select', 'errorcasesensitive', '', $this->get_casesensitive_options($plugin));
        $errormatchgroup[] = $mform->createElement('select', 'errorignorebreaks', '', $this->get_ignorebreaks_options($plugin));
        $mform->addGroup($errormatchgroup, 'errorbehavior', get_string('errorbehavior', $plugin), ' ', false);
        $mform->addHelpButton('errorbehavior', 'errorbehavior', $plugin);

        $mform->setDefault('errorfullmatch', $this->get_my_default_value('errorfullmatch', 1));
        $mform->setType('errorfullmatch', PARAM_INT);
        $mform->disabledIf('errorfullmatch', 'errorcmid', 'eq', 0);
        $mform->disabledIf('errorfullmatch', 'itemtype', 'eq', 5);
        $mform->disabledIf('errorfullmatch', 'enablestats', 'eq', 0);

        $mform->setDefault('errorcasesensitive', $this->get_my_default_value('errorcasesensitive', 0));
        $mform->setType('errorcasesensitive', PARAM_INT);
        $mform->disabledIf('errorcasesensitive', 'errorcmid', 'eq', 0);
        $mform->disabledIf('errorcasesensitive', 'itemtype', 'eq', 5);
        $mform->disabledIf('errorcasesensitive', 'enablestats', 'eq', 0);

        $mform->setDefault('errorignorebreaks', $this->get_my_default_value('errorignorebreaks', 0));
        $mform->setType('errorignorebreaks', PARAM_INT);
        $mform->disabledIf('errorignorebreaks', 'errorcmid', 'eq', 0);
        $mform->disabledIf('errorignorebreaks', 'itemtype', 'eq', 5);
        $mform->disabledIf('errorignorebreaks', 'enablestats', 'eq', 0);

        // Add the rest of the common settings.
        $this->standard_grading_coursemodule_elements();

        // Warn about Count of ratings with Point maximum grade >10.
        $name = 'countofratingswarning';
        $warningdata = (object) [
            'threshold' => self::COUNT_RATINGS_POINT_WARNING_THRESHOLD,
            'pointdefault' => $CFG->gradepointdefault ?? '',
            'pointmax' => $CFG->gradepointmax ?? '',
        ];
        $warning = '<div class="alert alert-warning">'
            . get_string('countofratingspointwarning', 'diary', $warningdata)
            . '</div>';
        $mform->addElement('static', $name, '', $warning);
        $mform->hideIf($name, 'assessed', 'neq', RATING_AGGREGATE_COUNT);
        $mform->hideIf($name, 'scale[modgrade_type]', 'neq', 'point');
        $mform->hideIf($name, 'scale[modgrade_point]', 'in', '|0|1|2|3|4|5|6|7|8|9|10');

        $this->standard_coursemodule_elements();
        $methods = $this->current->_advancedgradingdata['methods'] ?? [];
        if ($methods) {
            $field = 'advancedgradingmethod_entry';
            $selector = $mform->createElement('select', $field, get_string('gradingmethod', 'core_grading'), $methods);
            $mform->insertElementBefore($selector, 'ratingtime');
            $mform->addHelpButton($field, 'gradingmethod', 'core_grading');
            $mform->hideIf($field, 'assessed', 'eq', 0);
        }
        $this->add_action_buttons();
    }

    /**
     * Preprocess form data before rendering.
     *
     * Loads per-activity border setting stored in plugin config.
     *
     * @param array $defaultvalues
     * @return void
     */
    public function data_preprocessing(&$defaultvalues) {
        if (!empty($defaultvalues['instance'])) {
            $instanceid = (int)$defaultvalues['instance'];
            $stored = get_config('mod_diary', 'enableborders_' . $instanceid);
            if ($stored !== false && $stored !== null && $stored !== '') {
                $defaultvalues['enableborders'] = (int)$stored;
            }
            $storedstyle = get_config('mod_diary', 'borderstyle_' . $instanceid);
            if ($storedstyle !== false && $storedstyle !== null && $storedstyle !== '') {
                $defaultvalues['borderstyle'] = (string)$storedstyle;
            }
            $storedcolor = get_config('mod_diary', 'bordercolor_' . $instanceid);
            if ($storedcolor !== false && $storedcolor !== null && $storedcolor !== '') {
                $defaultvalues['bordercolor'] = (string)$storedcolor;
            }
            $storedinlinepreviews = get_config('mod_diary', 'inlineattachmentpreviews_' . $instanceid);
            if ($storedinlinepreviews !== false && $storedinlinepreviews !== null && $storedinlinepreviews !== '') {
                $defaultvalues['inlineattachmentpreviews'] = (int)$storedinlinepreviews;
            }

            $metricrequirements = diary_get_metric_requirements($instanceid);
            foreach ($this->get_metric_requirement_definitions() as $key => $unused) {
                $enabledname = 'metricreq_enable_' . $key;
                $operatorname = 'metricreq_op_' . $key;
                $valuename = 'metricreq_val_' . $key;
                $penaltyname = 'metricreq_pen_' . $key;

                if (isset($metricrequirements[$key])) {
                    $defaultvalues[$enabledname] = 1;
                    $defaultvalues[$operatorname] = (int)($metricrequirements[$key]['operator'] ?? 0);
                    $defaultvalues[$valuename] = (string)($metricrequirements[$key]['value'] ?? '');
                    $defaultvalues[$penaltyname] = (int)($metricrequirements[$key]['penalty'] ?? 1);
                } else {
                    $defaultvalues[$enabledname] = 0;
                    $defaultvalues[$penaltyname] = 1;
                }
            }
        }
    }

    /**
     * Validate submitted form data.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $assessed = $data['assessed'] ?? 0;
        $gradetype = $data['scale']['modgrade_type'] ?? '';
        $gradepoint = $data['scale']['modgrade_point'] ?? '';

        if (
            (int)$assessed === RATING_AGGREGATE_COUNT
            && $gradetype === 'point'
            && $gradepoint !== ''
            && is_numeric($gradepoint)
            && (float)$gradepoint > self::COUNT_RATINGS_POINT_WARNING_THRESHOLD
        ) {
            $errors['scale[modgrade_point]'] = get_string(
                'countofratingspointvalidation',
                'diary',
                (object)['threshold' => self::COUNT_RATINGS_POINT_WARNING_THRESHOLD]
            );
        }

        $promptmode = isset($data['promptmode']) ? (int)$data['promptmode'] : 0;
        $requiredpromptcount = isset($data['requiredpromptcount']) ? (int)$data['requiredpromptcount'] : 0;

        if ($promptmode < 0 || $promptmode > prompts::PROMPTMODE_SEQUENTIALGRADED) {
            $errors['promptmode'] = get_string('promptmodeinvalid', 'diary');
        }

        if ($requiredpromptcount < 0) {
            $errors['requiredpromptcount'] = get_string('requiredpromptcountinvalid', 'diary');
        }

        if (!in_array($promptmode, [4, 5]) && $requiredpromptcount !== 0) {
            $errors['requiredpromptcount'] = get_string('requiredpromptcountnonpartial', 'diary');
        }

        foreach ($this->get_metric_requirement_definitions() as $key => $unused) {
            $enabledname = 'metricreq_enable_' . $key;
            $valuename = 'metricreq_val_' . $key;
            $penaltyname = 'metricreq_pen_' . $key;
            if (!empty($data[$enabledname])) {
                $rawvalue = $data[$valuename] ?? '';
                if ($rawvalue === '' || !is_numeric($rawvalue)) {
                    $errors[$valuename] = get_string('completionmetricinvalidnumber', 'diary');
                }

                $rawpenalty = $data[$penaltyname] ?? '';
                if ($rawpenalty === '' || !is_numeric($rawpenalty) || (int)$rawpenalty < 0) {
                    $errors[$penaltyname] = get_string('completionmetricinvalidpenalty', 'diary');
                }
            }
        }

        return $errors;
    }

    /**
     * Metric requirement definitions in UI order.
     *
     * @return array<string, string>
     */
    protected function get_metric_requirement_definitions() {
        return [
            'uniquewords' => 'uniquewords',
            'shortwords' => 'shortwords',
            'mediumwords' => 'mediumwords',
            'longwords' => 'longwords',
            'charspersentence' => 'charspersentence',
            'sentencesperparagraph' => 'sentencesperparagraph',
            'wordspersentence' => 'wordspersentence',
            'longwordspersentence' => 'longwordspersentence',
            'totalsyllables' => 'totalsyllables',
            'avgsyllperword' => 'avgsylperword',
            'avgwordlenchar' => 'avgwordlenchar',
            'avgwordpara' => 'avgwordpara',
            'lexicaldensity' => 'lexicaldensity',
            'fkgrade' => 'fkgrade',
            'freadingease' => 'freadingease',
            'fogindex' => 'fogindex',
        ];
    }

    /**
     * Operator options for metric completion requirements.
     *
     * @param string $plugin name
     * @return array
     */
    protected function get_metric_operator_options($plugin) {
        return [
            0 => get_string('completionmetricoperatoratleast', $plugin),
            1 => get_string('completionmetricoperatoratmost', $plugin),
        ];
    }

    /**
     * Get array of prompt mode options.
     *
     * @param string $plugin name
     * @return array
     */
    protected function get_promptmode_options($plugin) {
        return [
            0 => get_string('promptmodesequential', $plugin),
            1 => get_string('promptmodechoice', $plugin),
            2 => get_string('promptmoderandom', $plugin),
            3 => get_string('promptmodecompleteall', $plugin),
            4 => get_string('promptmodechoicecomplete', $plugin),
            5 => get_string('promptmoderandomcomplete', $plugin),
            6 => get_string('promptmodesequentialgraded', $plugin),
        ];
    }

    /**
     * Get array of glossary options.
     *
     * @param array $courseid
     * @return array $options
     */
    protected function get_errorcmid_options($courseid = 0) {
        $options = ['0' => ''];
        $modinfo = get_fast_modinfo($courseid);
        foreach ($modinfo->cms as $cmid => $cm) {
            if ($cm->modname == 'glossary' && $cm->uservisible) {
                $options[$cm->id] = format_text($cm->name);
            }
        }
        return $options;
    }

    /**
     * Returns default value for an item.
     *
     * @param string $name Item name
     * @param string|mixed|null $default Default value (optional, default = null)
     * @return string|mixed|null Default value for field with this $name
     */
    protected function get_my_default_value($name, $default) {
        if (method_exists($this, 'get_default_value')) {
            // Moodle >= 3.10.
            return $this->get_default_value($name, $default);
        } else {
            // Moodle <= 3.9.
            return get_user_preferences($this->plugin_name() . '_' . $name, $default);
        }
    }

    /**
     * Get array of countable item types.
     *
     * @param string $plugin name
     * @return [type => description]
     */
    protected function get_itemtype_options($plugin) {
        $options['0'] = get_string('none');
        $options['1'] = get_string('chars', $plugin);
        $options['2'] = get_string('words', $plugin);
        $options['3'] = get_string('sentences', $plugin);
        $options['4'] = get_string('paragraphs', $plugin);
        return $options;
    }

    /**
     * Get array of full match options.
     *
     * @param string $plugin name
     * @return [value => description]
     */
    protected function diary_get_fullmatch_options($plugin) {
        return [0 => get_string('phrasefullmatchno', $plugin), 1 => get_string('phrasefullmatchyes', $plugin)];
    }

    /**
     * Get array of case sensitivity options.
     *
     * @param string $plugin name
     * @return [value => description]
     */
    protected function get_casesensitive_options($plugin) {
        return [0 => get_string('phrasecasesensitiveno', $plugin), 1 => get_string('phrasecasesensitiveyes', $plugin)];
    }

    /**
     * Get array of options for ignoring breaks
     *
     * @param string $plugin name
     * @return [value => description]
     */
    protected function get_ignorebreaks_options($plugin) {
        return [0 => get_string('phraseignorebreaksno', $plugin), 1 => get_string('phraseignorebreaksyes', $plugin)];
    }
}
