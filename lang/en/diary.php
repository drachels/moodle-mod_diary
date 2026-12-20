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
 * English strings for diary plugin.
 *
 * @package   mod_diary
 * @copyright 2019 AL Rachels (drachels@drachels.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

$string['accessdenied'] = 'Access denied';
$string['additionallinks'] = 'Additional links for this activity and course:';
$string['addtofeedback'] = 'Add to feedback';
$string['advancedgradingentry'] = 'Grade entry with advanced grading';
$string['advancedgradingincomplete'] = 'Complete the grading form before saving.';
$string['advancedgradinginvalidscore'] = 'The grading method returned a score outside the Diary rating range.';
$string['advancedgradinglocked'] = 'This entry cannot be graded because the gradebook grade is locked or overridden.';
$string['advancedgradingnotready'] = 'The advanced grading form is not ready. In Advanced grading, define the form and save it as ready, not as a draft.';
$string['advancedgradinguseweb'] = 'Use Diary in a web browser to grade this entry.';
$string['alias'] = 'Keyword';
$string['aliases'] = 'Keyword(s)';
$string['aliases_help'] = 'Each diary entry can have an associated list of keywords (or aliases).

Enter each keyword on a new line (not separated by commas).';
$string['alwaysopen'] = 'Always open';
$string['alwaysshowdescription'] = 'Always show description';
$string['alwaysshowdescription_help'] = 'If disabled, the diary description above will only become visible to students on the "Open time" date.';
$string['and'] = ' and ';
$string['assignzeronoentry'] = 'Assign zero and create entry';
$string['attachment'] = 'Attachment';
$string['attachment_help'] = 'You can optionally attach one or more files to a diary entry.';
$string['autograderuleadd'] = 'Add autograde rule';
$string['autograderulebehavior'] = 'Phrase behavior';
$string['autograderulecaseinsensitive'] = 'Case insensitive';
$string['autograderulecasesensitive'] = 'Case sensitive';
$string['autograderuledeleted'] = 'Prompt autograde rule deleted.';
$string['autograderulefullmatch'] = 'Full match';
$string['autograderuleignorebreaks'] = 'Ignore line breaks';
$string['autograderulelineif'] = 'If';
$string['autograderulelineofgrade'] = 'of the entry grade.';
$string['autograderulelineusedaward'] = 'is used, award';
$string['autograderulematchcontains'] = 'Contains';
$string['autograderulematchexact'] = 'Exact';
$string['autograderulematchregex'] = 'Regex';
$string['autograderulematchtype'] = 'Match type';
$string['autograderulephrase'] = 'Phrase';
$string['autograderulephraseempty'] = 'Phrase cannot be blank.';
$string['autograderulerecognizebreaks'] = 'Respect line breaks';
$string['autograderulerequired'] = 'Required phrase';
$string['autograderulesaved'] = 'Prompt autograde rule saved.';
$string['autograderulesheading'] = 'Prompt autograde rules';
$string['autograderulesintro'] = 'Define phrase-based rules for this prompt. These values are stored now and will be applied when scoring integration is enabled.';
$string['autograderulesortorder'] = 'Sort order';
$string['autograderuleupdate'] = 'Update autograde rule';
$string['autograderulevisible'] = 'Student visibility';
$string['autograderulevisible_help'] = 'When set to Visible, this phrase and any missing-phrase feedback are shown to the student. When Hidden, the rule still affects the grade silently — the student is not told about it.';
$string['autograderulevisiblehidden'] = 'Hidden from students';
$string['autograderulevisiblevisible'] = 'Visible to students';
$string['autograderuleweightpercent'] = 'Weight percent';
$string['autorating'] = 'Auto-rating';
$string['autorating_descr'] = 'If enabled, the rating for an entry will be automatically calculated based on the Min/Max counts settings.';
$string['autorating_help'] = 'This setting along with Min/Max counts define the defaults for autorating in all new diarys.';
$string['autorating_title'] = 'Auto-rating enable';
$string['autoratingbelowmaxitemdetails'] = 'Auto-rating requires {$a->one} or more {$a->two} with a possible {$a->three}% penalty for each missing one.<br>You have {$a->four}. You need to come up with {$a->five}. Possible penalty is {$a->six} points.';
$string['autoratingitempenaltymath'] = 'The automatic item rating penalty math is (max({$a->one} - {$a->two}, 0)) * {$a->three} =  {$a->four}.<br> Note: max prevents negative numbers caused by having more than is required.';
$string['autoratingitempercentset'] = 'Auto-rating percent settings: {$a}%';
$string['autoratingovermaxitemdetails'] = 'Auto-rating limit is a maximum of {$a->one} {$a->two} with a possible {$a->three}% penalty for each extra one.<br>You have {$a->four}, which is {$a->five} too many. Possible penalty is {$a->six} points.';
$string['availabilityhdr'] = 'Availability';
$string['avgsylperword'] = 'Average syllables per word {$a}';
$string['avgsylperword_help'] = 'Average number of syllables per word in the entry text.';
$string['avgwordlenchar'] = 'Average word length {$a} characters';
$string['avgwordlenchar_help'] = 'Average number of characters per word in the entry text.';
$string['avgwordpara'] = 'Average words per paragraph {$a}';
$string['avgwordpara_help'] = 'Average number of words per paragraph in the entry text.';
$string['blankentry'] = 'Blank entry';
$string['bordercolor'] = 'Border color';
$string['bordercolor_default'] = '#666666';
$string['bordercolor_descr'] = 'Default border color for new Diary activities.';
$string['bordercolor_help'] = 'Choose the border color used for entries and prompts when borders are enabled.';
$string['bordercolor_title'] = 'Default border color';
$string['borderstyle'] = 'Border style';
$string['borderstyle_descr'] = 'Default border style for new Diary activities.';
$string['borderstyle_help'] = 'Choose how entry and prompt borders are drawn when borders are enabled.';
$string['borderstyle_title'] = 'Default border style';
$string['borderstyledouble'] = 'Double';
$string['borderstylenone'] = 'None';
$string['borderstylethin'] = 'Thin';
$string['calendarend'] = '{$a} closes';
$string['calendarstart'] = '{$a} opens';
$string['cancel'] = 'Cancel transfer';
$string['changessaved'] = 'Changes saved';
$string['chars'] = 'Characters:';
$string['charspersentence'] = 'Characters per sentence';
$string['charspersentence_help'] = 'Average number of characters per sentence in the entry text.';
$string['clearfeedback'] = 'Clear feedback';
$string['clearmanualprompt'] = 'Clear manual override';
$string['commonerrorpercentset'] = 'Common error percent setting {$a}%';
$string['commonerrors'] = 'Common Errors';
$string['commonerrors_help'] = 'The common errors are defined in the "Glossary of errors" associated with this question.';
$string['completionmetricinvalidnumber'] = 'Enter a numeric required value for each selected metric requirement.';
$string['completionmetricinvalidpenalty'] = 'Enter a valid non-negative penalty for each selected metric requirement.';
$string['completionmetricoperator'] = 'Requirement operator';
$string['completionmetricoperatoratleast'] = 'At least (>=)';
$string['completionmetricoperatoratmost'] = 'At most (<=)';
$string['completionmetricpenalty'] = 'Penalty points';
$string['completionmetricrequirements'] = 'Completion metric requirements';
$string['completionmetricrequirements_help'] = 'Optionally require one or more advanced writing metrics for completion. For each selected metric, choose whether the entry value must be at least (>=) or at most (<=) the threshold. Completion is achieved when at least one entry meets all selected metric requirements.';
$string['completionmetricstudentmetatleast'] = 'Target met. Aim to stay at or above {$a->target}. This goal is worth {$a->penalty} {$a->pointlabel}.';
$string['completionmetricstudentmetatmost'] = 'Target met. Aim to stay at or below {$a->target}. This goal is worth {$a->penalty} {$a->pointlabel}.';
$string['completionmetricstudentneedsworkatleast'] = 'Keep working. Aim for at least {$a->target}. This goal is worth {$a->penalty} {$a->pointlabel}.';
$string['completionmetricstudentneedsworkatmost'] = 'Keep working. Aim to stay at or below {$a->target}. This goal is worth {$a->penalty} {$a->pointlabel}.';
$string['completionmetricstudentpointplural'] = 'points';
$string['completionmetricstudentpointsingular'] = 'point';
$string['completionmetricthreshold'] = 'Required value';
$string['configdateformat'] = 'This defines how dates are shown in diary reports. The default value, "M d, Y G:i" is Month, day, year and 24 hour format time. Refer to Date in the PHP manual for more examples and predefined date constants.';
$string['coursetopiccurrentpromptcount'] = 'Current writing prompts: {$a} to choose from.';
$string['coursetopiccurrentpromptlabel'] = 'Current writing prompt: ';
$string['coursetopiccurrentpromptmode'] = 'Prompt mode: {$a}';
$string['coursetopiccurrentpromptmodechoicecomplete'] = 'Prompt mode: Choice ({$a->required} of {$a->total} required)';
$string['coursetopiccurrentpromptmoderandomcomplete'] = 'Prompt mode: Random ({$a->required} of {$a->total} required)';
$string['created'] = 'Created {$a->one} days and {$a->two} hours ago.';
$string['createnewprompt'] = 'Create new prompt';
$string['crontask'] = 'Background processing for Diary module';
$string['csvexport'] = 'Export to .csv';
$string['currententry'] = 'Current diary entries:';
$string['currpotrating'] = 'Your current potential rating is: {$a->one} points, or {$a->two}%.';
$string['datechanged'] = 'Date changed';
$string['dateformat'] = 'Default date format';
$string['datestart'] = 'Set date to start using prompt ID {$a}:';
$string['datestop'] = 'Set date to stop using prompt ID {$a}:';
$string['daysavailable'] = 'Days available';
$string['daysavailable_help'] = 'If using Weekly format, you can set how many days the diary is open for use.';
$string['deadline'] = 'Days Open';
$string['delete'] = 'Delete';
$string['deleteallratings'] = 'Delete all ratings';
$string['deleteentries'] = 'Delete entries';
$string['deleteentries_help'] = 'If enabled and the activity is still open, a regular user can delete an entry.';
$string['deleteentry'] = 'Delete this entry';
$string['deleteentry_help'] = 'If enabled and the activity is still open, a user can delete an entry.';
$string['deleteentryconfirm'] = 'Confirm you are about to delete this entry ID ';
$string['deleteexconfirm'] = 'Confirm you are about to delete writing prompt ID ';
$string['deletenotenrolled'] = 'Delete entries by users not enrolled';
$string['details'] = 'Details: ';
$string['detectallphrasespresent'] = 'Detected that all {$a->one} prompt phrase-rules are being used.';
$string['detectcommonerror'] = 'Detected at least {$a->one}, {$a->two}. They are: {$a->three}
<br>If allowed, you should fix and re-submit.';
$string['detectmissingphrase'] = 'Detected {$a->one} missing prompt phrase-rule matches. They are: {$a->two}
<br>If allowed, you should fix and re-submit.';
$string['diary:addentries'] = 'Add diary entries';
$string['diary:addinstance'] = 'Add diary instances';
$string['diary:emailconfirmsubmission'] = 'Confirm a student\'s diary entry submission.';
$string['diary:emailnotifysubmission'] = 'Notify teacher that a user has submitted a diary entry.';
$string['diary:manageentries'] = 'Manage diary entries';
$string['diary:rate'] = 'Rate diary entries';
$string['diaryclosetime'] = 'Close time';
$string['diaryclosetime_help'] = 'If enabled, you can set a date for the diary to be closed and no longer open for use.';
$string['diarydescription'] = 'Diary description';
$string['diaryentrydate'] = 'Set date for this entry';
$string['diaryid'] = 'diaryid to transfer to';
$string['diarymail'] = 'Greetings {$a->user},
{$a->teacher} has posted some feedback on your diary entry for \'{$a->diary}\'.

You can see it appended to your diary entry:

    {$a->url}';
$string['diarymailhtml'] = '<strong>Greetings {$a->user},</strong><br /><br />
{$a->teacher} has posted some feedback on your
diary entry for \'<i>{$a->diary}</i>\'.<br /><br />
You can see it appended to your <a href="{$a->url}">diary entry</a>.';
$string['diarymailhtmluser'] = 'has posted a diary entry for \'<i>{$a->diary}</i>\' Created {$a->timecreated} and modified {$a->timemodified}.<br /><br />
You may view the <a href="{$a->url}">diary entry here</a>.<br /><br />Note: You may need to provide feedback or update the status of the entry in order for the activity to be set to complete.';
$string['diarymailuser'] = 'has posted a diary entry for \'{$a->diary}\'

You may view the entry here:

    {$a->url}

Note: You may need to provide feedback or update the status of the entry in order for the activity to be set to complete.';
$string['diaryname'] = 'Diary name';
$string['diaryopentime'] = 'Open time';
$string['diaryopentime_help'] = 'If enabled, you can set a date for the diary to be opened for use.';
$string['diarytitle'] = 'Title';
$string['diarytitle_help'] = 'You can add an optional title/description.';
$string['duplicateprompt'] = 'Duplicate';
$string['duplicatepromptsuccess'] = 'Duplicated {$a} prompt(s).';
$string['editall'] = 'Edit all entries';
$string['editall_help'] = 'When enabled, users can edit any entry.';
$string['editdates'] = 'Edit entry dates';
$string['editdates_help'] = 'When enabled, users can edit the date of any entry.';
$string['editingended'] = 'Editing period has ended';
$string['editingends'] = 'Editing period ends';
$string['editlimitnote_maxopens'] = 'Note: You may open this entry for editing a maximum of <strong>{$a}</strong> times.';
$string['editlimitnote_promptonedone'] = 'Note: This prompt is one-and-done. After an entry is saved, it cannot be opened again for editing.';
$string['editlimitreached'] = 'Edit limit reached for this entry ({$a->one} of {$a->two}).';
$string['editthisentry'] = 'Edit this entry';
$string['edittopoflist'] = 'Edit top of the list';
$string['eeditlabel'] = 'Edit';
$string['emaillater'] = 'Email later';
$string['emailnow'] = 'Email now';
$string['emailpreference'] = 'Toggle emails';
$string['enableautorating'] = 'Enable automatic rating';
$string['enableautorating_help'] = 'Enable, or disable, automatic ratings';
$string['enableborders'] = 'Show entry and prompt borders';
$string['enableborders_descr'] = 'Default for new Diary activities. Teachers can override this per activity in Appearance settings.';
$string['enableborders_help'] = 'Enable to show borders around diary entries and prompts. Disable for a borderless look controlled by theme/background colors.';
$string['enableborders_title'] = 'Default entry and prompt borders';
$string['enablecomments'] = 'Enable comments';
$string['enablecomments_descr'] = 'If enabled, comments can be made on individual diary entries.';
$string['enablecomments_help'] = 'If enabled, teachers and students can add comments to individual diary entries.';
$string['enablecomments_title'] = 'Enable comments';
$string['enablestats'] = 'Enable statistics';
$string['enablestats_descr'] = 'If enabled, the statistics for each entry will be shown.';
$string['enablestats_help'] = 'Enable, or disable, viewing statistics for each entry.';
$string['enablestats_title'] = 'Enable statistics';
$string['enabletitles'] = 'Enable titles';
$string['enabletitles_descr'] = 'If enabled, the titles for each entry will be required and shown.';
$string['enabletitles_help'] = 'Enable, or disable, requiring titles for each entry.';
$string['enabletitles_title'] = 'Enable titles';
$string['entries'] = 'Entries';
$string['entry'] = 'Entry';
$string['entrybgc'] = 'Diary entry/feedback background color';
$string['entrybgc_colour'] = '#93FC84';
$string['entrybgc_descr'] = 'This sets the background color of a diary entry/feedback.';
$string['entrybgc_help'] = 'This sets the overall background color of each diary entry and feedback.';
$string['entrybgc_title'] = 'Diary entry/feedback background color';
$string['entrycomment'] = 'Entry comment';
$string['entrysuccess'] = 'Your entry has been saved! It may need to be reviewed or rated before activity is set to complete.';
$string['entrytextbgc'] = 'Diary text background color';
$string['entrytextbgc_colour'] = '#EEFC84';
$string['entrytextbgc_descr'] = 'This sets the background color of the text in a diary entry.';
$string['entrytextbgc_help'] = 'This sets the background color of the text in a diary entry.';
$string['entrytextbgc_title'] = 'Diary text background color';
$string['errorbehavior'] = 'Error matching behavior';
$string['errorbehavior_help'] = 'These settings refine the matching behavior for entries in the Glossary of common errors.';
$string['errorcmid'] = 'Glossary of errors';
$string['errorcmid_help'] = 'Choose the Glossary that contains a list of common errors. Each time one of the errors is found in the essay response, the specified penalty will be deducted from the student\'s rating for this entry.';
$string['errorfullmatch'] = 'Error matching behavior';
$string['errorfullmatch_help'] = 'This setting refines the matching behavior for entries in the Glossary of Common Errors.';
$string['errorpercent'] = 'Penalty per error';
$string['errorpercent_help'] = 'Select the percentage of total rating that should be deducted for each error that is found in the response.';
$string['errp'] = ' Err %: ';
$string['eventdiarycreated'] = 'Diary created';
$string['eventdiarydeleted'] = 'Diary deleted';
$string['eventdiaryviewed'] = 'Diary viewed';
$string['eventdownloadentriess'] = 'Download entries';
$string['evententriesviewed'] = 'Diary entries viewed';
$string['evententrycreated'] = 'Diary entry created';
$string['evententrydeleted'] = 'Diary entry deleted';
$string['evententrytagsdeleted'] = 'Diary entry tags deleted';
$string['evententryupdated'] = 'Diary entry updated';
$string['eventfeedbackupdated'] = 'Diary feedback updated';
$string['eventinvalidentryattempt'] = 'Diary invalid entry attempt';
$string['eventpromptcreated'] = 'Prompt created';
$string['eventpromptedited'] = 'Prompt edited';
$string['eventpromptinuse'] = 'Prompt delete prevented';
$string['eventpromptremoved'] = 'Prompt removed';
$string['eventpromptsviewed'] = 'Prompts viewed';
$string['eventxfrentries'] = 'Journal to Diary entry transfer';
$string['exportfilename'] = 'entries.csv';
$string['exportfilenamep1'] = 'All_Site';
$string['exportfilenamep2'] = '_Diary_Entries_Exported_On_';
$string['feedback'] = 'Feedback';
$string['feedbackclearedbodyhtml'] = '<p>{$a->teacher} cleared feedback for one of your entries in <strong>{$a->diary}</strong> ({$a->course}).</p><p>You can review your entry here: <a href="{$a->url}">{$a->url}</a></p>';
$string['feedbackclearedbodyplain'] = '{$a->teacher} cleared feedback for one of your entries in {$a->diary} ({$a->course}).

You can review your entry here:
{$a->url}';
$string['feedbackclearedsubject'] = 'Diary feedback cleared in {$a->diary}';



$string['feedbackupdated'] = 'Feedback updated for {$a} entries';
$string['files'] = 'Files';
$string['firstentry'] = 'First diary entries:';
$string['fkgrade'] = 'FK Grade';
$string['fkgrade_help'] = 'Flesch Kincaid grade level indicates the number of years of education generally required to understand this text. Try to aim for a grade level below 10.';
$string['fogindex'] = 'Fog index';
$string['fogindex_help'] = 'The Gunning fog index is a measure of readability. It is calculated using the following formula.

 ((words per sentence) + (long words per sentence)) x 0.4

Try to aim for a grade level below 10. For more information see: <https://en.wikipedia.org/wiki/Gunning_fog_index>';
$string['for'] = ' for site: ';
$string['format'] = 'Format';
$string['freadingease'] = 'Flesch reading ease';
$string['freadingease_help'] = 'Flesch reading ease: high scores indicate your text is easier to read while lower scores indicate your text is more difficult to read. Try to aim for a reading ease over 60.';
$string['generalerror'] = 'There has been an error.';
$string['generalerrorinsert'] = 'Could not insert a new diary entry.';
$string['generalerrorupdate'] = 'Could not update your diary.';
$string['gradeentrieslink']   = 'Grading';
$string['gradeingradebook'] = 'Current rating in gradebook';
$string['gradeitem:entry'] = 'Diary entry';
$string['highestgradeentry'] = 'Highest rated entries:';
$string['idlable'] = ' (ID: {$a})';
$string['incorrectcourseid'] = 'Course ID is incorrect';
$string['incorrectmodule'] = 'Course Module ID was incorrect';
$string['inlineattachmentpreviews'] = 'Show inline attachment previews';
$string['inlineattachmentpreviews_descr'] = 'Default for new Diary activities. Teachers can override this per activity in Appearance settings.';
$string['inlineattachmentpreviews_help'] = 'When enabled, Diary can show attachment previews inline below entries (for supported file types). Disable to show download links only.';
$string['inlineattachmentpreviews_title'] = 'Default inline attachment previews';
$string['invalidaccess'] = 'Invalid access';
$string['invalidaccessexp'] = 'You do not have permission to view the page you attempted to access! The attempt was logged!';
$string['invalidtimechange'] = 'An invalid attempt to change this entry\'s, Time created, has been detected. ';
$string['invalidtimechangenewtime'] = 'The changed time was: {$a->one}. ';
$string['invalidtimechangeoriginal'] = 'The original time was: {$a->one}. ';
$string['invalidtimeresettime'] = 'The time was reset to the original time of: {$a->one}.';
$string['journalid'] = 'journalid to transfer from';
$string['journalmissing'] = 'Currently, there are not any Journal activities in this course.';
$string['journaltodiaryxfrdid'] = '<br>This is a list of each Diary activity in this course.<br><b>    ID</b> | Course | Diary name<br>';
$string['journaltodiaryxfrjid'] = 'This is a list of each Journal activity in this course.<br><b>    ID</b> | Course | Journal name<br>';
$string['journaltodiaryxfrp1'] = 'This is an admin user only function to transfer Journal entries to Diary entries. Entries from multiple Journal\'s can be transferred to a single Diary or to multiple separate Diary\'s. This is a new capability and is still under development.<br><br>';
$string['journaltodiaryxfrp2'] = 'If you use the, <b>Transfer and send email</b>, checkbox, any journal entry transferred to a diary activity will mark the new entry as needing an email sent to the user so they know the entry has been transferred to a diary activity.<br><br>';
$string['journaltodiaryxfrp3'] = 'If you use the, <b>Transfer without email</b>, button an email will NOT be sent to each user even though the process automatically adds feedback in the new Diary entry, even if the original Journal entry had not feedback included.<br><br>';
$string['journaltodiaryxfrp4'] = 'The name of this course you are working in is: <b> {$a->one}</b>, with a Course ID of: <b> {$a->two}</b><br><br>';
$string['journaltodiaryxfrp5'] = 'If you elect to include feedback regarding the transfer and the journal entry does not already have any feedback, you will automatically be added as the teacher for the entry to prevent an error.<br><br>';
$string['journaltodiaryxfrtitle'] = 'Journal to Diary xfr';
$string['lastnameasc'] = 'Last name ascending:';
$string['lastnamedesc'] = 'Last name descending:';
$string['latestmodifiedentry'] = 'Most recently modified entries:';
$string['lexicaldensity'] = 'Lexical density';
$string['lexicaldensity_help'] = 'The lexical density is a percentage calculated using the following formula.

 100 x (number of unique words) / (total number of words)

Thus, an essay in which many words are repeated has a low lexical density, while a essay with many unique words has a high lexical density.';
$string['longwords'] = 'Unique long words';
$string['longwords_help'] = 'Long words are words that have three or more syllables. Note that the algorithm for determining the number of syllables yields only approximate results.';
$string['longwordspersentence'] = 'Long words per sentence';
$string['longwordspersentence_help'] = 'Average number of long words per sentence in the entry text.';
$string['lowestgradeentry'] = 'Lowest rated entries:';
$string['mailed'] = 'Mailed';
$string['mailsubject'] = 'Diary feedback';
$string['manualpromptactive'] = 'Manual prompt override is active (Prompt ID: {$a}).';
$string['manualpromptclearsuccess'] = 'Manual prompt override cleared. Prompt assignment now follows prompt mode rules again.';
$string['manualpromptselected'] = 'Manual prompt selected';
$string['manualpromptsetfailure'] = 'Could not set manual prompt override to prompt ID {$a}.';
$string['manualpromptsetsuccess'] = 'Manual prompt override set to prompt ID {$a}.';
$string['max'] = ' max';
$string['maxc'] = ' Max: ';
$string['maxchar'] = 'Character count maximum';
$string['maxchar_help'] = 'If a number greater than zero is entered, the user must use less characters than the maximum number listed, or receive a penalty for each of the extra characters.';
$string['maxcharacterlimit'] = 'Character count maximum';
$string['maxcharacterlimit_desc'] = 'Note: This entry can use a <strong>maximum of {$a} characters.</strong>';
$string['maxcharacterlimit_help'] = 'If a number is entered, the user must use less characters than the maximum number listed.';
$string['maxeditopens'] = 'Maximum edit openings per entry';
$string['maxeditopens_help'] = 'Set the maximum number of times a student can open an existing entry in the editor. 0 means unlimited.';
$string['maxparagraph'] = 'Paragraph count maximum';
$string['maxparagraph_help'] = 'If a number greater than zero is entered, the user must use less paragraphs than the maximum number listed, or receive a penalty for each of the extra paragraphs.';
$string['maxparagraphlimit'] = 'Paragraph count maximum';
$string['maxparagraphlimit_desc'] = 'Note: This entry can use a <strong>maximum of {$a} paragraphs.</strong>';
$string['maxparagraphlimit_help'] = 'If a number is entered, the user must use less paragraphs than the maximum number listed.';
$string['maxpossrating'] = 'The maximum possible rating for this entry is {$a} points.';
$string['maxsentence'] = 'Sentence count maximum';
$string['maxsentence_help'] = 'If a number greater than zero is entered, the user must use less sentences than the maximum number listed, or receive a penalty for each of the extra sentences.';
$string['maxsentencelimit'] = 'Sentence count maximum';
$string['maxsentencelimit_desc'] = 'Note: This entry can use a <strong>maximum of {$a} sentences.</strong>';
$string['maxsentencelimit_help'] = 'If a number is entered, the user must use less sentences than the maximum number listed.';
$string['maxword'] = 'Word count maximum';
$string['maxword_help'] = 'If a number greater than zero is entered, the user must use less words than the maximum number listed, or receive a penalty for each of the extra words.';
$string['maxwordlimit'] = 'Word count maximum';
$string['maxwordlimit_desc'] = 'Note: This entry can use a <strong>maximum of {$a} words.</strong>';
$string['maxwordlimit_help'] = 'If a number is entered, the user must use less words than the maximum number listed.';
$string['mediumwords'] = 'Unique medium words';
$string['mediumwords_help'] = 'Medium words are words that have two syllables. Note that the algorithm for determining the number of syllables yields only approximate results.';
$string['messagegreeting'] = 'Hi there ';
$string['messageprovider:diary_entries_due'] = 'Diary is due in 7 days';
$string['messageprovider:diary_entries_due_soon'] = 'Your Diary entry is due soon';
$string['messageprovider:diary_entries_overdue'] = 'Warning when your Diary attempt becomes overdue';
$string['messageprovider:diary_entry_confirmation'] = 'Diary entry confirmation';
$string['messageprovider:diary_entry_notification'] = 'Notify teacher that a user has submitted a Diary entry';
$string['min'] = ' min';
$string['minc'] = ' Min: ';
$string['minchar'] = 'Character count minimum';
$string['minchar_help'] = 'If a number greater than zero is entered, the user must use more characters than the minimum number listed, or receive a penalty for each of the missing characters.';
$string['mincharacterlimit'] = 'Character count minimum';
$string['mincharacterlimit_desc'] = 'Note: This entry must use a <strong>minimum of {$a} characters.</strong>';
$string['mincharacterlimit_help'] = 'If a number is entered, the user must use more characters than the minimum number listed.';
$string['minmaxcharpercent'] = 'Character penalty per Min/Max count error';
$string['minmaxcharpercent_help'] = 'Select the percentage of total rating that should be deducted for each Min/Max character count error.';
$string['minmaxhdr'] = 'Min/Max counts';
$string['minmaxhdr_help'] = 'These settings define the defaults for minimum and maximum character and word counts in all new diarys.';
$string['minmaxparagraphpercent'] = 'Paragraph penalty per Min/Max count error';
$string['minmaxparagraphpercent_help'] = 'Select the percentage of total rating that should be deducted for each Min/Max paragraph count error.';
$string['minmaxparapercent'] = 'Paragraph penalty per Min/Max count error';
$string['minmaxparapercent_help'] = 'Select the percentage of total rating that should be deducted for each Min/Max paragraph count error.';
$string['minmaxpercent'] = 'Penalty per Min/Max count error';
$string['minmaxpercent_help'] = 'Select the percentage of total rating that should be deducted for each Min/Max count error.';
$string['minmaxsentencepercent'] = 'Sentence penalty per Min/Max count error';
$string['minmaxsentencepercent_help'] = 'Select the percentage of total rating that should be deducted for each Min/Max sentence count error.';
$string['minmaxsentpercent'] = 'Sentence penalty per Min/Max count error';
$string['minmaxsentpercent_help'] = 'Select the percentage of total rating that should be deducted for each Min/Max sentence count error.';
$string['minmaxwordpercent'] = 'Word penalty per Min/Max count error';
$string['minmaxwordpercent_help'] = 'Select the percentage of total rating that should be deducted for each Min/Max word count error.';
$string['minparagraph'] = 'Paragraph count minimum';
$string['minparagraph_help'] = 'If a number greater than zero is entered, the user must use more paragraphs than the minimum number listed, or receive a penalty for each of the missing paragraphs.';
$string['minparagraphlimit'] = 'Paragraph count minimum';
$string['minparagraphlimit_desc'] = 'Note: This entry must use a <strong>minimum of {$a} paragraphs.</strong>';
$string['minparagraphlimit_help'] = 'If a number is entered, the user must use more paragraphs than the minimum number listed.';
$string['minsentence'] = 'Sentence count minimum';
$string['minsentence_help'] = 'If a number greater than zero is entered, the user must use more sentences than the minimum number listed, or receive a penalty for each of the missing sentences.';
$string['minsentencelimit'] = 'Sentence count minimum';
$string['minsentencelimit_desc'] = 'Note: This entry must use a <strong>minimum of {$a} sentences.</strong>';
$string['minsentencelimit_help'] = 'If a number is entered, the user must use more sentences than the minimum number listed.';
$string['minword'] = 'Word count minimum';
$string['minword_help'] = 'If a number greater than zero is entered, the user must use more words than the minimum number listed, or receive a penalty for each of the missing words.';
$string['minwordlimit'] = 'Word count minimum';
$string['minwordlimit_desc'] = 'Note: This entry must use a <strong>minimum of {$a} words.</strong>';
$string['minwordlimit_help'] = 'If a number is entered, the user must use more words than the minimum number listed.';
$string['missing'] = 'Missing';
$string['modulename'] = 'Diary';
$string['modulename_help'] = '###### Key features
- Collect writing entries from students or groups for review, feedback, and grading
- Support individual writing, group work, essays, reports, projects, and learning journals
- Set prompts, writing requirements, availability dates, and edit limits
- Add teacher feedback, ratings, tags, and attachments to individual entries

###### Ways to use it
- Assign reflective writing, essays, reports, projects, or regular progress reports
- Collect individual or group writing and provide formative feedback over time
- Use writing prompts and automatic checks to guide student responses';
$string['modulenameplural'] = 'Diaries';
$string['modulename_summary'] = 'Collect writing entries from students or groups, such as essays, reports, or projects, and provide feedback and grades.';
$string['modulename_tip'] = 'Use prompts, availability dates, and group settings to structure writing activities.';
$string['needsgrading'] = ' This entry has not been given feedback or rated yet.';
$string['needsregrade'] = 'This entry has changed since feedback or a rating was given.';
$string['newdiaryentries'] = 'New diary entries';
$string['nextentry'] = 'Next entry';
$string['nodeadline'] = 'Always open';
$string['noentriesfound'] = 'No entry found for this user.';
$string['noentriesmanagers'] = 'There are no teachers';
$string['noentry'] = 'No entry. ';
$string['nograde'] = 'No grade';
$string['noratinggiven'] = 'No rating given';
$string['notextdetected'] = '<b>No text detected!</b>';
$string['notopenuntil'] = 'This diary won\'t be open until';
$string['notstarted'] = 'You have not started this diary yet';
$string['numwordscln'] = '{$a->one} clean text words using {$a->two} characters, NOT including {$a->three} spaces. ';
$string['numwordsnew'] = 'New calculation: {$a->one} raw text words using {$a->two} characters, in {$a->three} sentences, in {$a->four} paragraphs. ';
$string['numwordsraw'] = '{$a->one} raw text words using  {$a->two} characters, including {$a->three} spaces. ';
$string['numwordsstd'] = '{$a->one} standardized words using {$a->two} characters, including {$a->three} spaces. ';
$string['oneentry'] = 'One entry';
$string['outof'] = ' out of {$a} entries.';
$string['overallrating'] = 'Overall rating';
$string['pagesize'] = 'Entries per page';
$string['paragraphs'] = 'Paragraphs:';
$string['percentofentryrating'] = '{$a}% of the entry rating.';
$string['phrasecasesensitiveno'] = 'Match is case-insensitive.';
$string['phrasecasesensitiveyes'] = 'Match is case-sensitive.';
$string['phrasefullmatchno'] = 'Match full or partial words.';
$string['phrasefullmatchyes'] = 'Match full words only.';
$string['phraseignorebreaksno'] = 'Recognize line breaks.';
$string['phraseignorebreaksyes'] = 'Ignore line breaks.';
$string['pluginadministration'] = 'Diary module administration';
$string['pluginname'] = 'Diary';
$string['popoverhelp'] = 'click for info';
$string['potautoratingerrpen'] = 'Potential Autorating error penalty: {$a->one}% or {$a->two} points off.';
$string['potcommerrpen'] = 'Potential Common error penalty: {$a->one} * {$a->two} = {$a->three}% or {$a->four} points off.';
$string['potphraserulepen'] = 'Potential prompt phrase-rule penalty: total rules {$a->one}, matched {$a->two}, missing {$a->three}, missing required {$a->four}, total phrase penalty {$a->five}%.';
$string['present'] = 'Present';
$string['previousentry'] = 'Previous entry';
$string['privacy:metadata:core_grading'] = 'Diary stores completed advanced grading forms for entries.';
$string['privacy:metadata:diary_entries'] = 'A record of a diary entry.';
$string['privacy:metadata:diary_entries:diary'] = 'The ID of the Diary activity in which the entry was posted.';
$string['privacy:metadata:diary_entries:entrycomment'] = 'Teacher feedback and possibly, auto rating feedback.';
$string['privacy:metadata:diary_entries:mailed'] = 'Has this user been mailed yet?';
$string['privacy:metadata:diary_entries:promptdatestart'] = 'The date the automatic writing prompt started being used.';
$string['privacy:metadata:diary_entries:promptdatestop'] = 'The date the automatic writing prompt stopped being used.';
$string['privacy:metadata:diary_entries:promptid'] = 'The ID of the automatic writing prompt used for auto-rating and feedback.';
$string['privacy:metadata:diary_entries:prompttext'] = 'The text of the writing prompt used for auto-rating and feedback.';
$string['privacy:metadata:diary_entries:rating'] = 'The numerical grade for this diary entry. Can be determined by scales/advancedgradingforms etc., but will always be converted back to a floating point number.';
$string['privacy:metadata:diary_entries:teacher'] = 'The user ID of the person rating the entry.';
$string['privacy:metadata:diary_entries:text'] = 'The content of this entry.';
$string['privacy:metadata:diary_entries:timecreated'] = 'Time the entry was created.';
$string['privacy:metadata:diary_entries:timemarked'] = 'Time the entry was rated.';
$string['privacy:metadata:diary_entries:timemodified'] = 'Time the entry was last modified.';
$string['privacy:metadata:diary_entries:title'] = 'The title or description of this entry.';
$string['privacy:metadata:diary_entries:userid'] = 'ID of the user.';
$string['prompt'] = 'Enter your writing prompt';
$string['promptbgc'] = 'Background color for this prompt';
$string['promptbgc_help'] = 'This sets the overall background color for this prompt.';
$string['promptcopybutton'] = 'Copy prompts';
$string['promptcopyheading'] = 'Copy prompts from a Diary';
$string['promptcopyincluderules'] = 'Also copy prompt autograde rules';
$string['promptcopyinvalidsource'] = 'The selected source Diary activity is not available.';
$string['promptcopynosources'] = 'There are no Diary activities with prompts in this course.';
$string['promptcopyselectprompts'] = 'Prompts to copy';
$string['promptcopyselectprompts_help'] = 'All prompts are selected initially. Use Ctrl (Windows/Linux) or Command (Mac) to select or deselect individual prompts.';
$string['promptcopyselectpromptserror'] = 'Select at least one prompt to copy.';
$string['promptcopysource'] = 'Copy from';
$string['promptcopysource_help'] = 'Choose the Diary activity to copy prompts from. You can select this activity to duplicate its existing prompts. The number in brackets is how many prompts that activity currently has. Copied prompts are added to this activity; existing prompts are left alone.';
$string['promptcopysuccess'] = 'Copied {$a} prompt(s) into this Diary activity.';
$string['promptdateinvalid'] = 'Prompt end date must be after its start date.';
$string['promptdateoverlap'] = 'Sequential prompts cannot have overlapping availability dates.';
$string['promptdatestatusclosed'] = 'Closed';
$string['promptdatestatusfuture'] = 'Not yet open';
$string['promptexportbutton'] = 'Export prompts';
$string['promptexportcolumns'] = 'The downloaded file has a header row naming every column, and can be fed straight back into the import section on this page, either here or on another site.';
$string['promptexportdateformat'] = 'Date export format';
$string['promptexportdateformat_help'] = 'Readable dates use YYYY-MM-DD HH:MM:SS UTC and can be edited then imported again. Unix timestamps preserve the raw seconds value for exact transfers.';
$string['promptexportdateformatreadable'] = 'Readable date and time (UTC)';
$string['promptexportdateformattimestamp'] = 'Unix timestamp (seconds)';
$string['promptexportheading'] = 'Export prompts to a CSV file';
$string['promptexportinvalidsource'] = 'The selected Diary activity to export from is not available.';
$string['promptexportnoprompts'] = 'No prompts matched the export selection.';
$string['promptexportnosources'] = 'There are no Diary activities with prompts in this course.';
$string['promptexportselectprompts'] = 'Prompts to export';
$string['promptexportselectprompts_help'] = 'All prompts are selected initially. Use Ctrl (Windows/Linux) or Command (Mac) to select or deselect individual prompts.';
$string['promptexportselectpromptserror'] = 'Select at least one prompt to export.';
$string['promptexportsource'] = 'Export from';
$string['promptexportsource_help'] = 'Choose the Diary activity to export prompts from. The number in brackets is how many prompts that activity currently has. Unlike copying, this activity is included in the list.';
$string['promptid'] = 'Prompt id';
$string['promptimportbutton'] = 'Import prompts';
$string['promptimportcolumns'] = 'The first CSV row must be a header row. Recognized columns are: {$a}. Only the text column is required; dates accept yyyy-mm-dd, yyyy-mm-dd hh:mm, or a unix timestamp.';
$string['promptimportfile'] = 'CSV file';
$string['promptimportfile_help'] = 'Upload a CSV file whose first row names the columns. Rows with an empty text column are skipped.';
$string['promptimportheading'] = 'Import prompts from a CSV file';
$string['promptimportinvaliddate'] = 'Row {$a->row} was skipped because {$a->column} contains an invalid date: {$a->value}';
$string['promptimportnodiary'] = 'No destination Diary activity was resolved for this import.';
$string['promptimportnofile'] = 'No CSV file content could be read.';
$string['promptimportnorows'] = 'The CSV file needs a header row plus at least one data row.';
$string['promptimportnotextcolumn'] = 'The CSV header row must include a text column.';
$string['promptimportrowskipped'] = 'Row {$a} was skipped because its text column was empty.';
$string['promptimportsuccess'] = 'Imported {$a} prompt(s) into this Diary activity.';
$string['promptinfo'] = 'There are {$a->past} past prompts, {$a->current} current prompt, and {$a->future} future prompts for this diary activity.<br>';
$string['promptmaxc'] = 'Char max';
$string['promptmaxeditopens'] = 'Prompt edit opening override';
$string['promptmaxeditopens_help'] = 'Set prompt-specific edit opening behavior for existing entries. Use -1 to inherit the diary setting, 0 for one-and-done (no re-open), or a positive number to limit edit openings for this prompt.';
$string['promptmaxp'] = 'Para max';
$string['promptmaxs'] = 'Sent max';
$string['promptmaxw'] = 'Word max';
$string['promptminc'] = 'Char min';
$string['promptminmaxcp'] = 'Char %';
$string['promptminmaxpp'] = 'Para %';
$string['promptminmaxsp'] = 'Sent %';
$string['promptminmaxwp'] = 'Word %';
$string['promptminp'] = 'Para min';
$string['promptmins'] = 'Sent min';
$string['promptminw'] = 'Word min';
$string['promptmode'] = 'Prompt assignment mode';
$string['promptmode_help'] = 'Choose how prompts are assigned for this Diary activity. Sequential Date/Time uses the global prompt date windows. Sequential Graded unlocks prompts in order after the previous entry has been graded. Choice x of xx lets students choose which prompts to complete from the pool, and Random x of xx assigns prompts automatically until the required count is met.';
$string['promptmodechoice'] = 'Choice';
$string['promptmodechoicecomplete'] = 'Choice x of xx';
$string['promptmodecompleteall'] = 'Complete all';
$string['promptmodeinvalid'] = 'Invalid prompt mode selected.';
$string['promptmodepickerchoice'] = 'Choose a writing prompt:';
$string['promptmodepickerchoicecomplete'] = 'Choose {$a->remaining} more prompt(s) to complete — {$a->required} required total:';
$string['promptmodepickercompleteall'] = 'Complete every writing prompt — choose where to start:';
$string['promptmodepickercompleted'] = 'Completed';
$string['promptmodepickercurrent'] = 'Current';
$string['promptmodepickerdone'] = 'All required prompts completed.';
$string['promptmodepickeritem'] = 'Prompt {$a->counter}: {$a->text}';
$string['promptmodepickerrandom'] = 'Assigned writing prompt:';
$string['promptmodepickerrandomcomplete'] = 'Assigned prompts — {$a->remaining} of {$a->required} required remaining:';
$string['promptmoderandom'] = 'Random';
$string['promptmoderandomcomplete'] = 'Random x of xx';
$string['promptmodesequential'] = 'Sequential Date/Time';
$string['promptmodesequentialgraded'] = 'Sequential Graded';
$string['promptremovefailure'] = 'This prompt, ID {$a}, is in use and cannot be removed.';
$string['promptremovesuccess'] = 'You have successfully removed prompt, ID {$a}.';
$string['promptsc'] = 'Current';
$string['promptsf'] = 'Future';
$string['promptsp'] = 'Past';
$string['promptstart'] = 'Prompt start';
$string['promptstitle'] = 'Diary writing prompts';
$string['promptstop'] = 'Prompt stop';
$string['promptsviewtitle'] = 'View writing prompts';
$string['prompttext'] = 'Prompt text';
$string['prompttitle'] = 'Prompt title';
$string['prompttitle_help'] = 'Optional short title shown in the compact prompt picker. If blank, the first part of the prompt text is used instead.';
$string['prompttransfertitle'] = 'Copy, export, or import prompts';
$string['promptzerocount'] = '<td>Currently, there are, {$a} prompts for this Diary activity. </td>';
$string['rate'] = 'Rate';
$string['rating'] = 'Rating for this entry';
$string['reload'] = 'Reload and show from current to oldest diary entry';
$string['removealldiarytags'] = 'Remove all Diary tags';
$string['removeentries'] = 'Remove all entries';
$string['removemessages'] = 'Remove all Diary entries';
$string['reportsingle'] = 'Get all Diary entries for this user.';
$string['reportsingleallentries'] = 'All Diary entries for this user.';
$string['requiredpromptcount'] = 'Required prompt completions (x)';
$string['requiredpromptcount_help'] = 'Used only in Choice x of xx and Random x of xx modes. Set how many prompts each student must complete from the prompt pool.';
$string['requiredpromptcountinvalid'] = 'Required prompt completions cannot be negative.';
$string['requiredpromptcountnonpartial'] = 'Required prompt completions must be 0 unless Prompt assignment mode is Choice x of xx or Random x of xx.';
$string['returnto'] = 'Return to {$a}';
$string['returntoreport'] = 'Return to report page for - {$a}';
$string['saveallfeedback'] = 'Save all my feedback';
$string['saveandcontinueediting'] = 'Save and continue editing';
$string['savefeedback'] = 'Save feedback';
$string['savesettings'] = 'Save settings';
$string['search'] = 'Search';
$string['search:activity'] = 'Diary - activity information';
$string['search:entry'] = 'Diary - entries';
$string['search:entrycomment'] = 'Diary - entry comment';
$string['selectentry'] = 'Select entry for marking';
$string['selectuserforreport'] = 'View single user entries';
$string['sentences'] = 'Sentences:';
$string['sentencesperparagraph'] = 'Sentences per paragraph';
$string['sentencesperparagraph_help'] = 'Average number of sentences per paragraph in the entry text.';
$string['sequentialgradedpacing'] = 'Use prompt dates as relative pacing';
$string['sequentialgradedpacing_help'] = 'When enabled, each student receives the same intervals between prompt start dates, measured from when they submit the first prompt. A later prompt still requires the previous prompt to be graded before it unlocks.';
$string['setmanualprompt'] = 'Set as activity prompt';
$string['shortwords'] = 'Unique short words';
$string['shortwords_help'] = 'Short words are words that have only one syllable. Note that the algorithm for determining the number of syllables yields only approximate results.';
$string['showlistno'] = 'Hide no entry';
$string['showlistpreference'] = 'Show users without entries';
$string['showlistyes'] = 'Show no entry';
$string['shownone'] = 'Show none';
$string['showoverview'] = 'Show diarys overview on my moodle';
$string['showrecentactivity'] = 'Show recent activity';
$string['showstudentsonly'] = 'Show students only';
$string['showteacherandstudents'] = 'Show teacher and students';
$string['showteachersonly'] = 'Show teachers only';
$string['showtextstats'] = 'Show text statistics?';
$string['showtextstats_help'] = 'If this option is enabled, statistics about the text will be shown.';
$string['showtostudentsonly'] = 'Yes, show to students only';
$string['showtoteachersandstudents'] = 'Yes, show to teachers and students';
$string['showtoteachersonly'] = 'Yes, show to teachers only';
$string['sortcurrententry'] = 'From current diary entry to the first entry.';
$string['sortfirstentry'] = 'From first diary entry to the latest entry.';
$string['sorthighestentry'] = 'From highest rated diary entry to the lowest rated entry.';
$string['sortlastentry'] = 'From latest modified diary entry to the oldest modified entry.';
$string['sortlowestentry'] = 'From lowest rated diary entry to the highest entry.';
$string['sortoptions'] = ' Sort options: ';
$string['sortorder'] = 'Sort order is: ';
$string['started'] = 'Started';
$string['startnewentry'] = 'Start new entry';
$string['startoredit'] = 'Start new or edit today\'s entry';
$string['statshdr'] = 'Text statistics';
$string['statshdr_help'] = 'These settings dfine the defaults for the statistics in all new diarys.';
$string['statshide'] = 'Hide statistics';
$string['statsshow'] = 'Show statistics';
$string['studentemail'] = 'Send feedback email notifications to students';
$string['studentemail_help'] = 'Enable or disable the capability to immediately send email notifications to students.';
$string['submissionemail'] = 'Email teacher when submitting an entry';
$string['submissionemail_help'] = 'If enabled in settings and the teacher preference is set to, Email now, the teacher receives an immediate email when a user submits an entry';
$string['submissionsettings'] = 'Submission settings';
$string['tablecolumncharacters'] = 'Characters';
$string['tablecolumnedit'] = 'Edit&nbsp;&nbsp;&nbsp;&nbsp;';
$string['tablecolumnparagraphs'] = 'Paragraphs';
$string['tablecolumnprompts'] = 'Prompts';
$string['tablecolumnpromptsbgc'] = 'Prompt background color';
$string['tablecolumnpromptsbgc_help'] = 'Click the box to choose a background color for this specific prompt.';
$string['tablecolumnsentences'] = 'Sentences';
$string['tablecolumnstart'] = 'Start';
$string['tablecolumnstatus'] = 'Status';
$string['tablecolumnstop'] = 'Stop';
$string['tablecolumnwords'] = 'Words&nbsp;&nbsp;&nbsp;&nbsp;';
$string['tagarea_diary_entries'] = 'Diary entries';
$string['tcount'] = 'Currently, this diary activity has a total of {$a} writing prompts that belong to it.<br>';
$string['teacher'] = 'Teacher';
$string['teachercreatedemptyentry'] = 'This entry was created by {$a->one} on {$a->two} because no student submission existed at grading time.';
$string['teachercreatedemptytitle'] = 'Teacher-created entry (no student submission)';
$string['teacheremail'] = 'Send email notifications to teachers';
$string['teacheremail_help'] = 'Enable or disable the capability to immediately send email notifications to teachers.';
$string['text'] = 'Enter your writing prompt';
$string['text_editor'] = 'Prompt text';
$string['textstatitems'] = 'Statistical items';
$string['textstatitems_help'] = 'Select any items here that you wish to appear in the text statistics that are shown on a view page, report page, and reportsingle page.';
$string['timecreated'] = 'Time created';
$string['timemarked'] = 'Time marked';
$string['timemodified'] = 'Time modified';
$string['toolbar'] = 'Toolbar:';
$string['totalentries'] = 'Total entries';
$string['totalsyllables'] = 'Total Syllables {$a}';
$string['totalsyllables_help'] = 'Total estimated number of syllables in the entry text.';
$string['transfer'] = 'Transfer entry\'s';
$string['transferwemail'] = 'Transfer and send email. <b>Default: Do not send email</b>';
$string['transferwfb'] = 'Transfer and include feedback regarding the transfer. <b>Default: Do not include feedback</b>';
$string['transferwfbmsg'] = '<br> This entry was transferred from the Journal named:  {$a}';
$string['transferwoe'] = 'Transfer without email';
$string['ungradedentries'] = 'Entries needing grading';
$string['uniquewords'] = 'Unique words';
$string['uniquewords_help'] = 'Number of unique words used in the entry text.';
$string['userid'] = 'User id';
$string['usertoolbar'] = 'User toolbar:';
$string['viewalldiaries'] = 'View all course diaries';
$string['viewallentries'] = 'View {$a} diary entries';
$string['viewentries'] = 'View entries';
$string['viewungraded'] = 'View ungraded';
$string['warning'] = '<b>WARNING - You have {$a} current prompts, which is an error. You cannot have multiple, overlapping current dates! This needs to be fixed!</b><br>';
$string['words'] = 'Words:';
$string['wordspersentence'] = 'Words per sentence';
$string['wordspersentence_help'] = 'Average number of words per sentence in the entry text.';
$string['writingpromptlable'] = 'Current writing prompt: {$a->counter} (ID: {$a->entryid}) which started on {$a->starton} and will end on {$a->endon}.<br>{$a->datatext}';
$string['writingpromptlable2'] = 'Writing prompt: ';
$string['writingpromptlable3'] = 'Writing Prompt Editor';
$string['writingpromptnotused'] = 'The normal diary settings were used for this entry\'s auto-rating percent settings.';
$string['writingpromptused'] = 'Writing prompt ID: {$a} was used for this entry\'s auto-rating percent settings.';
$string['xfrresults'] = 'There were {$a->one} entry\'s processed, and {$a->two} of them transferred.';

// Deprecated since Moodle 4.3.
$string['countofratingspointvalidation'] = 'For Aggregate type "Count of ratings", Point maximum grade must be {$a->threshold} or less.';
$string['countofratingspointwarning'] = 'Warning: Aggregate type "Count of ratings" with Grade type "Point" can produce unintuitive grade totals as the number of ratings increases. Consider using a point maximum at or below {$a->threshold}, or selecting a different aggregate type. Site settings: default point={$a->pointdefault}, maximum point={$a->pointmax}.';
$string['grade'] = 'Grade';
$string['itemcount'] = 'Expected number of items';
$string['itemcount_help'] = 'The minimum number of countable items that must be in the essay text
    in order to achieve the maximum rating for this entry.

Note, that this value may be rendered ineffective by the rating bands, if any, defined below.';
$string['itempercent'] = 'Penalty per item';
$string['itempercent_help'] = 'Select the percentage of total rating that should be deducted for each missing countable item.';
$string['itemtype'] = 'Type of countable items';
$string['itemtype_desc'] = 'The type of items in the essay text that will contribute to the auto-rating is,
    <strong>{$a->one}</strong>, and for full marks you must use, <strong>{$a->two}</strong>, of them.';
$string['itemtype_descr'] = 'Select the type of items in the essay text that will contribute to the auto-rating.';
$string['itemtype_help'] = 'Select the type of items in the essay text that will contribute to the auto-rating.';
$string['itemtype_title'] = 'Type of countable items';
$string['itemtypechars'] = 'Characters';
$string['itemtypefiles'] = 'Files';
$string['itemtypenone'] = 'None';
$string['itemtypensentences'] = 'Sentences';
$string['itemtypeparagraphs'] = 'Paragraphs';
$string['itemtypewords'] = 'Words';
