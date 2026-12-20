# Moodle Diary module
Diary is based off the Journal plugin. The Diary module allows a teacher to collect online text, audio, and video from a user. Depending on the Diary setup options, a user can create a new entry each calendar day or even each minute. Each entry can be individually reviewed, provided with feedback, and graded, with overall rating results being shown based on the selected aggregate type of rating. Currently, the user can edit any entry, and can even create a new entry for a skipped day. The data submitted by a student is visible only to the teacher, course manager, or site admin, and not to the other users in the course. 

Inside or outside the classroom, students post entry's into a Diary
activity from notebook, netbook, android, iPhone, iPod or any other device
which can access the Moodle site. 

- Moodle tracker component: https://github.com/drachels/moodle-mod_diary/issues
- Documentation: https://docs.moodle.org/405/en/Diary
- Source Code: https://github.com/drachels/moodle-mod_diary
- Release run sheet: mod/diary/RELEASE_RUN_SHEET.md
- License: http://www.gnu.org/licenses/gpl-2.0.txt

## Advanced grading for entries

In the activity settings, choose a Ratings aggregate type and a point maximum or scale,
then choose a **Grading method**. Diary offers the advanced grading methods installed on
your site, such as Rubric, Marking guide, or Checklist. Define the form under
**Advanced grading**, then select **Grade entry with advanced grading** next to an
entry in the teacher's browser report.

The form produces one entry rating. Diary still combines the student's ratings using
the selected aggregate type and publishes one activity grade to the gradebook.
Existing ratings are retained until regraded. With an advanced method selected,
grade entries in the browser; the Moodle app can still save written feedback.
Choose **Simple direct grading** to use the original rating controls.

## Install from git
- Navigate to Moodle root folder.
- **git clone git://github.com/drachels/moodle-mod_diary.git mod/diary**
- **cd diary
- **git checkout MOODLE_XY_STABLE** (where XY is the moodle version, e.g: MOODLE_377_STABLE, MOODLE_379_STABLE...)
- Click the 'Notifications' link on the frontpage administration block or **php admin/cli/upgrade.php** if you have access to a command line interpreter.

## Install from a compressed file
- Extract the compressed file data.
- Rename the main folder to diary.
- Copy to the Moodle mod/ folder.
- Click the 'Notifications' link on the frontpage administration block.

## Install directly in newer versions of Moodle
- Download the zip file from Moodle downloads.
- In your Moodle navigate to Site administration > Plugins > Install plugins.
- Drag and drop the downloaded zip file into the file area.
- Click the 'Install plugin from the ZIP file' button.

## Install directly from Moodle plugins
- Your site must be registered at Moodle.
- In your web browser navigate to Moodle.org > Downloads > Moodle Plugins directory > Search for 'Diary'.
- From the Diary plugin page, click on, 'Install now'.
- Click the 'Install now' link corresponding to your site.
- Follow the prompts to complete the install.