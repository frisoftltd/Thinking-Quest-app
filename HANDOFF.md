# Handoff — Tangnest Thinking Quest

## Version

- Released: 0.2.4 (learner look). Previous: 0.2.3 (panel spacing), 0.2.2 (mapped-lesson layout),
  0.2.1 (Phase 1 fix), 0.2.0 (Phase 1), 0.1.1 (updater).
- Database schema: 3 (option `tq_db_version`).

## Approved phases

- Phase 0: plugin skeleton, GitHub updater, release workflow — released (0.1.0, 0.1.1).
- Phase 1: foundation, course mapping, identities and permissions — released (0.2.0), not yet
  tested on staging.
- Not started (do not build yet): activities, reviews, chat, uploads, exams, badges.

## Decisions

- Tutor LMS 4.0+ required. All Tutor calls go through `src/Integration/TutorAdapter.php`
  (checked against the Tutor LMS 4.2.5 source; Tutor LMS Pro source was not available).
- Enrolment = completed Tutor enrolment only (`EnrollmentModel::is_enrolled`, default), checked
  again on every request. The user always comes from the session, never from the request.
- Access rules live in `src/Access/AccessPolicy.php` (plain PHP, unit tested):
  guest / not enrolled: nothing; enrolled learner: chapter + own record; course instructor
  (approved, including co-instructors): chapter + all records in that course; unrelated
  instructor: nothing; administrator (`tq_manage`): chapter + mapping, other people's records
  only with `tq_view_private_records` (each view logged). Rights add up.
- `tq_view_private_records` is read from the user's own stored capabilities, so a multisite
  super admin does not get it silently. Granted and removed per user on the settings screen.
- An unmapped chapter is visible only to administrators (with a "not mapped" note).
- A public Tutor course does not open the chapter: the check always uses enrolment in the
  mapped course.
- REST `tangnest-quest/v1`: guest 401; forbidden and missing chapter/record give the same 404;
  mapping change by a non-administrator 403; bad mapping 422; lesson already mapped 409.
  `Cache-Control: no-store` on all responses.
- Completion guard: the mapped lesson and its course cannot be completed in Phase 1. Blocked by
  `tutor_validate_lesson_complete` and `tutor_user_can_complete_course`; the lesson mark set by
  `sync_video_playback` is removed on `tutor_mark_lesson_complete_after`; a course completion
  from paths that skip the filter (auto-complete, page-builder AJAX) is removed on
  `tutor_course_complete_after` for that user and course only. All reverts are logged.
  One decision method: `CompletionGuard::may_complete()` (Phase 5 replaces it).
- Existing completion marks are left alone when a lesson is mapped; the settings screen shows
  how many learners had already completed the lesson.
- Migrations run on load and on activation with an atomic lock (`INSERT IGNORE` on the options
  table; `add_option` is not atomic). Deactivation keeps everything; uninstall removes only
  transients.
- Assets are plain CSS/JS in `assets/src/` (no build step). Loaded only on pages with the
  shortcode; printed inline as a fallback when they were not enqueued.
- 0.2.1 shortcode repair: Tutor's course-builder TinyMCE saves with entity_encoding "raw", so a
  non-breaking space typed after the tag is stored as U+00A0, and WordPress's do_shortcode()
  then prints the shortcode as text. `src/Frontend/ShortcodeNormalizer.php` (plain PHP, unit
  tested) repairs only our own tag on `the_content` at priority 9 (before wptexturize and
  do_shortcode): U+00A0, U+200B, `&nbsp;`, `&#160;` become spaces, curly quotes become straight.
  Fallback on Tutor's `tutor_lesson/single/content` runs our tag only. Attributes left in
  positional form are recovered.
- 0.2.1 "Add Thinking Quest Chapter" button (`src/Admin/LessonEditorButton.php`,
  `assets/src/teacher/lesson-editor-button.js`): Tutor 4.2.5 has no hook, filter or JS slot for
  editor buttons, so a script is enqueued on `tutor_before_course_builder_load` (both builders:
  wp-admin `admin.php?page=create-course` and the Pro front-end `dashboard/create-course`) and
  places the button inside the lesson modal (marker: Tutor's `data-testid="save-lesson"` button)
  after "Add H5P Content" or "Add Media". tq_manage users only. It inserts the shortcode with
  straight quotes and plain spaces. Depends on Tutor's markup (not a public API): re-check after
  every Tutor update; if the markup changes the button just does not appear.
- 0.2.1 setting "Show the chapter automatically in its mapped lesson" (`tq_settings`
  `auto_show_in_lesson`, default off, changes logged): appends the chapter's shortcode to the
  mapped lesson's content on the front end. Never added when the lesson already contains our
  shortcode. Keeps Tutor's Overview tab visible for an otherwise empty lesson
  (`tutor_has_lesson_content`).
- 0.2.2 mapped-lesson layout (`src/Frontend/LessonLayout.php`, Tutor 4.x learning area only):
  body class `tq-chapter-lesson` (WordPress `body_class`); Tutor filter
  `tutor_lesson_single_nav_items` keeps only "overview" so the tab bar (Overview, Comments,
  Notes, Take Note) is not printed; Tutor filter `tutor_learning_area_lesson_mark_as_complete`
  hides "Mark as Complete". Previous/Next, the course sidebar and the top bar stay. CSS in
  `chapter.css` is scoped to `body.tq-chapter-lesson` (fallback `:has(.tq-chapter--fill)`):
  no card frame, full width (container max-width removed), panel min-height = viewport minus
  about 180px (212px with the admin bar, 220px on phones). Other lessons are not matched.
  Tutor's legacy learning mode is not changed.
- 0.2.4 learner look (visual only, not Phase 2): the panel is a hero (inline SVG scene,
  "Thinking Quest, Chapter <position>", title, "Hi <display name>!" plus the chapter's lead),
  "Your quest" cards with an "Opening soon" pill (plain text, no links, no progress), then
  "Signed in as" and the record number in `.tq-details`, then the not-mapped note and the
  test panel. The outline text lives in `src/Content/ChapterOutline.php`; only chapter-01 has
  one, other chapters show the hero with "Hi <name>!" only. Part A of the 0.2.4 CSS styles our
  panel wherever the shortcode is used; Part B restyles Tutor's top bar, footer and left course
  sidebar, every rule starting with `body.tq-chapter-lesson` (mapped lesson only).
- IMPORTANT: the 0.2.4 sidebar and top-bar styling depends on Tutor LMS 4.2.5 class names
  (`tutor-learning-sidebar-curriculum`, `tutor-learning-nav-item`, `tutor-learning-progress`,
  `tutor-learning-sidebar-pages`, `tutor-learning-header-inner`, ...). Check the mapped lesson
  after EVERY Tutor LMS update; a renamed class silently falls back to Tutor's own look.
- 0.2.2 title colour: Tutor's `.tutor-lesson-content .tutor-lesson-wrapper h2` (0,2,1) made the
  title dark; ours is now `.tq-chapter.tq-chapter h2.tq-chapter__title` (0,3,1), turquoise.
- 0.2.2 editor button: placement starts from the visible "save lesson" button and uses the
  visible editor closest to it (never a hidden editor, a stale button is removed); second
  entry point `tutor_frontend_course_builder` (priority 5), loaded once per request.
  Diagnostics: `<html data-tq-editor-button="loaded|no-config|no-modal|no-editor|placed">`;
  `?tq_debug=1` on the builder URL logs each step to the console (nothing is sent anywhere).

## Tests run

- `php -l` on every PHP file: no syntax errors (local PHP 8.3; code written for PHP 7.4).
- `php tests/Unit/AccessPolicyTest.php`: 34 of 34 checks passed, exit code 0.
- `php tests/Unit/ShortcodeNormalizerTest.php`: 29 of 29 checks passed, exit code 0 (0.2.1, 0.2.2).
- 0.2.2: `node --check` on both JS files: OK.
- Class load check (all 25 classes and interfaces load without WordPress; migrations implement
  the interface).
- 0.2.1, outside the repo: WordPress 6.8 core `shortcodes.php` + `formatting.php` run with the
  normaliser in the the_content order (repair 9, wptexturize/wpautop 10, do_shortcode 11):
  U+00A0 after the tag printed the shortcode as text before the fix and rendered after it.

## Tests NOT RUN (need a WordPress staging site)

- Activation and migrations (tables created, seed rows, `tq_manage` on administrator,
  running twice changes nothing, lock under two parallel requests, update from 0.1.1 via
  Update Now).
- Tutor LMS missing / older than 4.0: admin notice and no fatal error.
- Mapping screen: course → lesson, refusal of a lesson from another course (422) and of an
  already mapped lesson (409), remove, audit entries, completed-learner count.
- Shortcode on a normal page and inside the mapped lesson; denied message; record creation;
  no-cache headers and `DONOTCACHEPAGE`; assets only on those pages.
- Inline CSS/JS fallback when Tutor loads lesson content by AJAX.
- REST status codes for each role; `Cache-Control: no-store`.
- Completion guard: Complete button, Course Complete button, `sync_video_playback` with
  `is_ended`, auto-complete, other lessons and courses untouched.
- Private-records grant/remove and logged views; multisite super admin without the capability.
- Uninstall removes only transients.
- Every test-panel button for: learner, course instructor, unrelated instructor, administrator,
  administrator with `tq_view_private_records`, guest.
- 0.2.1: the lesson from the defect report renders without retyping; curly-quoted and
  `&nbsp;` variants render; other shortcodes (H5P) unchanged.
- 0.2.1: "Add Thinking Quest Chapter" button in the wp-admin builder and the front-end
  `dashboard/create-course` builder (lesson modal only, not in quiz/assignment/course
  description editors), Visual and Text tabs, inserted text is saved with the lesson, button
  hidden for users without tq_manage.
- 0.2.4: mapped lesson on a computer and a phone, course menu open and closed; "More" opens
  and is readable; the collapse button hides and shows the sidebar; a lesson that is not
  mapped looks as before; signed in as a learner, the greeting shows the learner's own name;
  keyboard focus visible in the sidebar; the sidebar drawing appears only on tall windows.
- 0.2.2: mapped lesson as a learner: no tab bar, no card frame, no "Mark as Complete",
  Previous/Next kept, panel full width and about viewport height, turquoise title; another
  lesson of the same course and another course look unchanged; phone width.
- 0.2.2: front-end builder (dashboard/create-course) as administrator: button appears in the
  lesson modal; `data-tq-editor-button` value and `?tq_debug=1` console lines if it does not.
- 0.2.1: auto-show setting off by default; on: chapter appears in the mapped lesson only, not
  twice when the shortcode is also present, Overview tab shown for an empty lesson.

## Known issues

- Learners who completed the mapped lesson before it was mapped keep that mark (left alone on
  purpose). The settings screen shows how many after each save.
- `sync_video_playback` with `is_ended` also fires Tutor's `tutor_lesson_completed_email_after`,
  so a "lesson completed" email may still be sent although the mark is removed. On staging:
  switch off Tutor's "lesson completed" email in Tutor's email settings if that option exists,
  and use only synthetic email addresses for test learners.
- The test panel's lesson test writes Tutor's `_lesson_reading_info` for the current user (the
  video position is reset to 0), as Tutor always does for that request.
- Tutor LMS Pro may have completion paths that were not checked (source not available).
- Whether Tutor 4.x loads lesson content by AJAX, and whether the inline fallback then runs,
  is NOT VERIFIED.
- The audit log has no screen for older entries yet (latest 20 on the settings screen).
- 0.2.1 editor button depends on Tutor's course-builder markup (`.button.insert-media.add_media`,
  `.add-h5p-content-button`, `data-testid="save-lesson"`, `.wp-editor-wrap`). Not in an editor
  that Tutor renders inside an iframe (inline TinyMCE mode). NOT VERIFIED on staging.
- If the H5P button is drawn before "Add Media", our button can stay next to the H5P button's
  first position (cosmetic).
- 0.2.1 front-end builder: the button did not appear for an administrator. The cause was NOT
  confirmed from the source (hook, marker and main-page modal were ruled out); 0.2.2 ships a
  placement fix plus diagnostics. Read `data-tq-editor-button` on staging to close this.
- 0.2.3 left clipping: cause taken from the Tutor source, NOT confirmed on screen. Since
  0.2.2 the panel had 0px space next to Tutor's fixed 320px sidebar (z-index 20) on desktop,
  and Tutor's -16px margin put it on the window edge on phones. 0.2.3 adds 24px/16px
  container padding, removes that margin on the chapter lesson only, and sets 32px/20px
  panel padding with higher specificity (a theme rule cannot zero it).
- 0.2.2 full-height offset (180/212/220px) is an estimate; NOT VERIFIED visually.

## Next action

Update staging to 0.2.4 (Check for Updates, or upload the release zip), copy the Environment box from the
Thinking Quest screen, map Chapter 1, switch on the test panel, and run the NOT RUN list with
test accounts that use synthetic email addresses.
