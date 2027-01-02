# Handoff — Tangnest Thinking Quest

## Version

- Released: 0.17.1 (look fixes on the activity screens; "Turn off" for "Teachers see only their own classrooms" asks
  first on a confirm page; no migration, schema 22).
- Previous: 0.17.0 (per course switch "Teachers see only their own classrooms", off by default; with it on a teacher
  sees only the learners of their classrooms on every Thinking Quest screen; classroom live classes and topics;
  "My classrooms" in the teacher bar; "Your class" on learner Home; Tutor's learner pages redirect for these teachers),
  0.16.0 (classrooms and placements: administrator screen Thinking Quest → Classrooms, rounds of 5,
  exception, move, remove, change teacher, pause, archive; nothing changed for teachers or learners),
  0.15.0 (Chapter 1 activity corrections: robot marker, blocks, practices, launch panel, automatic
  matching in Activity 2, prediction lock, missing-work notice, return to Home after submit; content version 4),
  0.14.2 (one font: Nunito, shipped with the plugin, on every screen in our shell),
  0.14.1 (Class overview fixes: "Badges awarded" counts learners with an active badge; the
  "Eligible" ring counts learners ready for the next chapter when the chapter has an examination),
  0.14.0 (progress reports: a teacher list of every learner with verified steps, the
  Level-Up Challenge, badges and progression; one printable report per learner with a section table,
  history, teacher notes and a saved report summary),
  0.13.0 (chapter examination, the "Level-Up Challenge": 10 questions from the checked private
  file, drafts, submit, automatic marking of 8 choice questions, teacher marking of 2 written answers with
  release, results with reviewed answers, retries after a result below 70, progress of 18 items and "Ready for
  Chapter 2"),
  0.12.0 (thinking badges and My learners: five badges per chapter that a teacher awards on
  verified project work with an explanation, a learner My badges screen with history, diamonds on Home and a
  celebration card; a teacher grid of learners x badges with an award panel, revoke with a reason, "Award a
  badge" on the learner view; a My learners roster with progress, waiting steps, messages and badges),
  0.11.0 (private messages and class discussions: "Ask your teacher" on every activity step
  and project stage, a learner Messages screen, a teacher Messages inbox with the learner's work beside the
  chat, a Message button on step reviews; class Discussions with teacher approval; bell items and menu counts),
  0.10.0 (live classes and notifications: teachers plan classes with a pasted Google Meet
  link, learners get a bell, a Live classes screen and a Next class card on Home; Join opens 10 minutes
  before the start; mirrored to Tutor Pro's Calendar when the Google Meet add-on is on),
  0.9.3 (owner comments: "Student demo" button for staff, notice page for an instructor
  without a course, big course cards on Courses, learner Calendar / Discussions / Settings in our
  colours, wider pages with no empty band, Notes item hidden),
  0.9.2 (staff dashboard completed: "Tutor statistics" opens Tutor's instructor Home once
  inside the shell (?tq_tutor_home=1), Tutor Pro's learner Notes item after Tool Vault, landing guard
  cleared on logout, tab colours with 4.5:1 contrast),
  0.9.1 (staff dashboard: teachers land on the Class overview after logging in, one
  grouped navy menu on Tutor's instructor pages and in the chapter view, menu scrolls in short windows),
  0.9.0 (teacher workspace: Class overview, review queue and step-by-step reviews with
  questions and learner replies; Tutor instructor menu item),
  0.8.4 (staff preview of a chapter shows the learner view: the 0.8.3 app shell and the
  learner Home, read-only),
  0.8.3 (Home learners: one app shell on the lesson page, the same navy menu and slim bar as
  the dashboard),
  0.8.2 (Home learners: slim top bar instead of Tutor's header, menu in the pilot's order),
  0.8.1 (Home look closer to the pilot: navy menu on every learner dashboard page),
  0.8.0 (Home dashboard and saved places),
  0.7.1 (Workspace reference look: My chapter home, top bar, Tool Vault, My activities),
  0.7.0 (Learner workspace: menu, resume, Tool Vault, My activities, private content upload),
  0.6.0 (Activities redesign: Castle Crasher V4 layout, content version 3),
  0.5.1 (Phase 3 fix: reviewed cards leave the filter they no longer match),
  0.5.0 (Teacher dashboard: review by item, learner feedback box),
  0.4.0 (Final Project: Castle Explorer, seven stages; staging-only test tool),
  0.3.7 (Tool Vault screen an exact copy of V1.5's),
  0.3.6 (real evidence file upload; sticky save bar lined up with the cards, last on the screen),
  0.3.5 (activity screens in the V1.5 layout; screen starts below the admin bar),
  0.3.4 (lesson bar moved to <body>, full width as in V1.5; content centred),
  0.3.3 (mapped lesson: our bar replaces Tutor's top bar; failed on staging, see
  0.3.4), 0.3.2 (desktop layout fix: top bar and chapter home sized by the panel's own
  width), 0.3.1 (Phase 2 fix: V1.5 chapter home, schema guard, programme title),
  0.3.0 (Phase 2: activities, Tool Vault, drafts and submissions),
  0.2.4 (learner look), 0.2.3 (panel spacing), 0.2.2 (mapped-lesson layout),
  0.2.1 (Phase 1 fix), 0.2.0 (Phase 1), 0.1.1 (updater).
- Database schema: 22 with 0.17.0 (migration 22: `classroom_id` bigint NULL on `tq_sessions` and `tq_posts` (NULL =
  whole course, every existing row stays NULL), table `tq_class_access` (course, private_on, changed by / at; InnoDB;
  no row = switch off); no other row touched, no notification sent; running it twice changes nothing).
- Database schema 21 with 0.16.0 (migration 21: tables `tq_classrooms`, `tq_placements`, `tq_classroom_events`,
  InnoDB, dbDelta only; nobody placed, no existing row touched, no notification sent; running it twice changes nothing).
- Database schema before: 20 with 0.15.0 (migration 20: imports content version 4 of Chapter 1 and moves the chapter's
  activity version from 3 to 4 only when it points to 3; items already started on version 3 keep version 3; no
  answer, submission or review touched, no notification sent; running it twice changes nothing).
- Database schema before: 19 with 0.14.0 to 0.14.2 (0.14.1 and 0.14.2 have no migration) (migration 19: table `tq_report_notes`, dbDelta only, no existing row
  touched, no notification sent; runs on the first page load after Update Now; used only while "New Home
  dashboard" is on);
  18 with 0.13.0 (migration 18: tables `tq_exam_attempts` and `tq_exam_answers`, dbDelta only, no
  existing row touched, no notification sent; runs on the first page load after Update Now; used only while "New
  Home dashboard" is on);
  17 with 0.12.0 (migration 17: table `tq_awards`, dbDelta only, no existing row touched, no
  notification sent; runs on the first page load after Update Now; used only while "New Home dashboard" is on);
  16 with 0.11.0 (migration 16: tables `tq_threads`, `tq_messages`, `tq_thread_reads`, `tq_posts`,
  `tq_post_replies`, dbDelta only, no existing row touched, no notification sent; runs on the first page load after
  Update Now; used only while "New Home dashboard" is on);
  15 with 0.10.0 (migration 15: tables `tq_sessions` and `tq_notifications`, dbDelta only, no
  existing row touched; runs on the first page load after Update Now; used only while "New Home dashboard" is on);
  14 with 0.9.0 to 0.9.3 (0.9.1 to 0.9.3 have no migration; migration 14: column `tq_reviews.step`, table `tq_replies`, index
  `tq_items.chapter_status`; it runs on the first page load after Update Now; step reviews are used only
  while the setting "New Home dashboard" is on); 13 with 0.8.0 to 0.8.4 (0.8.1 to 0.8.4 have no migration; migration 13: saved places `tq_places`; it runs on the first page load after
  Update Now, no activation hook needed; the setting "New Home dashboard" stays off by default and nothing
  changes for anyone until an administrator turns it on); 12 with 0.7.0 and 0.7.1 (0.7.1 has no migration; migration 12: resume position columns, chapter status, placeholder chapters 2-6, `tq_private_content`); 11 with 0.6.0 (migration 11: activity versions, Chapter 1 content version 3); 10 with 0.5.0 and 0.5.1 (0.5.1 has no migration; migration 10: review history `tq_reviews`); 9 with 0.4.0 (migration 9: Final Project content version 2, experiment file links); 8 with 0.3.6 and 0.3.7 (migration 8: evidence files); 7 with 0.3.1 to 0.3.5 (migration 7); 6 with 0.3.0 (migrations 4-6); 3 with 0.2.4
  (option `tq_db_version`).

## Approved phases

- Phase 0: plugin skeleton, GitHub updater, release workflow — released (0.1.0, 0.1.1).
- Phase 1: foundation, course mapping, identities and permissions — released (0.2.0-0.2.4),
  approved on 2026-12-23. The test panel buttons and the learner view of 0.2.4 were NOT
  checked on staging.
- Phase 2: three learner activities, Tool Vault, saved drafts and submissions, Final Project — released (0.3.0-0.4.0),
  not tested on staging.
- Phase 3: teacher review (Teacher dashboard, learner feedback box) — released (0.5.0, 0.5.1),
  not tested on staging.
- Phase 4: activities redesign (V4 layout, content version 3) — released (0.6.0), not tested on
  staging.
- Phase 5: learner workspace (menu, resume, Tool Vault, My activities, private content upload) —
  released (0.7.0), reference look released (0.7.1), not tested on staging.
- Phase 6: new Home dashboard for Tutor's learner dashboard and saved places — released (0.8.0),
  look closer to the pilot released (0.8.1), slim top bar and pilot menu released (0.8.2), one app shell
  on the lesson page released (0.8.3), staff preview as the learner view released (0.8.4), setting off by default, not tested on staging.
- Phase 7: teacher workspace and step reviews — released (0.9.0); staff dashboard (landing, grouped
  menu on Tutor's instructor pages) released (0.9.1), completed with the escape hatch (0.9.2), owner
  comments (Student demo, notice page, course cards, widths) released (0.9.3); class roster (My learners) built in 0.12.0; used
  only with the setting on; not tested on staging.
- Phase 8: live classes and in-app notifications — released (0.10.0); used only with the setting on;
  not tested on staging.
- Phase 9: private messages and class discussions — released (0.11.0); used only with the setting on;
  not tested on staging.
- Phase 10: thinking badges and My learners (class roster) — released (0.12.0); used only with the setting
  on; not tested on staging.
- Not started (do not build yet): other file uploads, exam.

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

### Phase 2 (0.3.0)

- Content: `content/chapter-01/v1.php` (text copied word for word from the Phase 2 brief) is
  imported once by migration 5 into `tq_content_versions` (version 1, status published, SHA-256
  checksum) and linked from `tq_chapters.published_version_id`. A version is never edited; a
  change needs a new file and a new migration. Learners get the content only through
  `GET /chapters/{id}/work`, never from the file. Content text is English only (not run through
  the translation functions); the interface text is translatable.
- Learner work: `tq_items` (one row per course + learner + chapter + item key, keys
  activity-1..3, created only for the enrolled learner's own account, `INSERT IGNORE`) and
  `tq_submissions` (one row per submit; `revision_no` counts up; unique `request_id` per item).
- Statuses (`src/Domain/ItemRules.php`, unit tested): draft and revision can be saved and
  submitted; submitted can only be withdrawn; verified allows nothing. Phase 2 never sets
  revision or verified. Display: a draft that was never saved shows "Not started"; then
  Draft / Awaiting teacher / Needs revision / Verified (words plus colour).
- "Submitted" for Next and for the count = submitted or verified.
- Withdraw ("Edit submitted responses", in-page confirm) puts the item back to draft, clears
  `current_submission_id` (NULL) and stamps the submission's `withdrawn_at`; the submission row
  stays. The text stays in the draft.
- Every write checks status and `lock_version` in the same UPDATE; submit and withdraw run in a
  transaction. Old version: 409 `tq_conflict` with the saved item. Not allowed in this status:
  409 `tq_locked` with the saved item. Bad input: 422 `tq_invalid` with `data.fields`
  (for example `response.answers.0`). Guest 401. Missing item and someone else's item: the same
  404. Submit with a `request_id` already used returns the first result (no second row).
- Only the enrolled owner may save, submit or withdraw (`AccessPolicy::can_work_on_item`, a new
  rule; the Phase 1 rules are unchanged). Instructors and administrators who are not enrolled
  get the content with `preview: true` and no items: fields usable, nothing saved, Next always
  works, banner "Preview. Nothing you type is saved." on the chapter and "Preview: nothing is
  saved." on the activity screen.
- Validation (`src/Domain/ResponseValidator.php`, unit tested): exactly
  `{answers:[2 texts], evidence, route}`; each text up to 5000 characters, valid UTF-8; route
  up to 20 blocks, drive forward/reverse 1-2000 mm, turn right/left 1-360°, whole numbers only;
  unknown fields refused. Submit also needs both answers and the evidence (spaces and
  invisible characters do not count).
- Learner text is never written to the audit log or the PHP error log: queries that carry it
  run with `$wpdb->suppress_errors()` (wpdb would otherwise log the failed query). It is never
  stored in localStorage or IndexedDB (shared computers).
- Saving (`assets/src/learner/work.js`): 1.5 s after typing stops, when leaving the screen or
  the page, and with Save draft; one request at a time. Labels "Saving…", "Saved at HH:MM"
  (only after the server answered), "Not saved. Try again". No connection: retries (2-30 s)
  and the browser warns before the page closes. Session ended: "Please sign in again in a new
  tab, then press Try again."; a fresh nonce comes from `admin-ajax.php?action=rest-nonce` and
  the work is reloaded first; if a different user is now signed in, nothing is sent. Conflict:
  "Keep what I wrote here" / "Use the saved version". Submitted elsewhere while this tab had
  unsaved text: the submitted version is shown locked and this tab's text stays in a
  read-only box.
- Activity screen: full screen, added directly under `<body>` (`.tq-work`, z-index 100100, above
  the admin bar), hash routes `#tq-activity-1..3` and `#tq-vault`, Back closes it, Escape closes
  a dialog first, focus moves in and returns to the card, Tab stays inside. Every work.css
  selector starts with `.tq-work`.
- Route tool: maths in `assets/src/shared/route-math.js` (Node tested); start (0,0) facing
  north, x east, y north; heading clockwise from north.
- Test panel renamed "Test panel"; shows the learner's item numbers; "Try to change an activity
  by number" sends `lock_version` 999999, so it never changes real work: 404 = not yours,
  409 = yours (out of date).

### Phase 2 fix (0.3.1)

- The chapter home follows the approved V1.5 Chapter 1 home (layout, CSS values and wording read
  from the V1.5 file; the file itself is never in the repository):
  - Top bar: "✦ TANGNEST THINKING QUEST", tabs Chapter 1 / Tool Vault / Exam / Badges / Teacher,
    "n / 3 verified" (live). Exam, Badges and Teacher are `aria-disabled` with "Opening soon" and
    stay keyboard-reachable. Teacher only for the course instructor or an administrator. Sticky
    on wide windows (below the admin bar and, in the mapped lesson, below Tutor's fixed top bar:
    `--tutor-learning-header-height`, 64px); not sticky at 760px or less, where the tabs scroll
    inside the bar. work.js draws the same bar at the top of the activity and Tool Vault screens
    (Chapter 1 closes the screen; Tool Vault opens `#tq-vault`).
  - Page header: eyebrow "<programme title> · Chapter 01" (capitals by CSS), title, the "Think
    clearly → …" line, "Ages 11–14".
  - Two columns (one when the panel is 760px or narrower, a container query): hero "Start here ·
    Grid Map" with an inline grid drawing and "Explore Activity 1 →"; "My Chapter Progress" with
    activities verified n/3 (live), exam "–" and project stages 0/7 (both fixed until those
    phases exist), plus the two V1.5 texts.
  - Navy "My Thinking Badges · 0/5" strip: "<first name> · Level 1 of 6" (preview: "Level 1 of
    6"), five grey icons, display only. First name = the profile "First name", else the display
    name.
  - Phase 1 rows: number, icon, title, goal, Guided Practice / Thinking Challenge tag, status pill
    (Not started / Draft plain, Awaiting teacher gold, Needs revision purple, Verified green),
    "Open →". Phase 2 and Phase 3 cards with the V1.5 text (project note: first sentence only) and
    one disabled "Opening soon" button each.
  - Removed: the 0.2.4 robot hero, "Hi <name>", the Tool Vault card, and the home's "n/3
    Activities submitted" line (V1.5 shows only the verified count). Kept: preview banner,
    "Signed in as", record number, test panel.
- The V1.5 home wording lives in `src/Content/ChapterOutline.php` (translatable). Activity text
  still comes from the published content.
- Schema guard: `Migrator::work_ready()` (stored `tq_db_version` ≥ 6, `Migrator::WORK_SCHEMA`).
  Until then `WorkService` returns no content and creates no items, the home shows the rows with
  "Opening soon" (no Open buttons, Tool Vault tab disabled), the REST work routes answer 503
  `tq_not_ready`, and administrators see "Database update not finished (schema n/7)".
- Migration 7 renames the seeded programme to "Foundation Programme 2027" only while its title is
  still "Beginner Programme"; the slug `beginner-programme` does not change.
- Setting renamed to "Show test panel".
- CSS: every chapter.css selector starts with `.tq-chapter`, `.tq-work` or the existing
  mapped-lesson prefixes (the Phase 1 test-panel rules were prefixed with `.tq-chapter`). The top
  bar rules are shared by `.tq-chapter` and `.tq-work`. The 0.2.4 Tutor sidebar and top-bar rules
  (Part B) are unchanged. Two theme leaks in work.css (0.3.0) fixed: a theme link background on
  the VEX links, a theme list-item margin on the step chips.

### Desktop layout fix (0.3.2)

- Every layout breakpoint uses the panel's own width (container queries on `.tq-chapter`; the
  activity screen `.tq-work` is a container too, and as a full-window screen its width is the
  window), because Tutor's 320px sidebar narrows the panel. Only "sticky or not" still uses the
  window (760px or less: not sticky), as approved.
- Top bar on one row: brand left, tabs in the middle, "n / 3 verified" right (never wraps).
  - Exam, Badges and Teacher (and Tool Vault before the database is ready) show a small lock icon
    instead of the words "Opening soon"; the words are the tooltip (`title`) and screen-reader
    text (", Opening soon"). They stay `aria-disabled` buttons, reachable by keyboard.
  - Not enough room: first the brand text is hidden and only ✦ stays (panel below 1020px, or
    below 1160px when the Teacher tab is shown; measured: the bar needs 1012px / 1147px with the
    text); then the tabs scroll sideways inside the bar.
  - Phones (panel below 560px): two rows as approved: ✦ and the verified pill on top, the
    scrolling tabs under them.
- Hero: the white card takes about 60% of the hero (minus its margin), the grid drawing sits in
  the right 40% and is never covered (measured overlap 0 at every width; robot inside the hero).
  Below a 900px panel the drawing becomes a short strip (140px) under the card, as approved.
  The drawing's view box was cropped to the route and the robot so it scales into both shapes.
- Hero and "My Chapter Progress" side by side only from a 1150px panel; otherwise stacked. The
  three progress boxes keep their labels on one or two lines; below a 520px panel they become
  three full-width rows (number and label on one line).
- Markup changes: the brand text is in its own span (`tq-topbar__brand-text`), the star in
  `tq-topbar__star`, locked tabs use `tq-tab__lock` and `tq-tab__sr`; work.js draws the same bar.

### Lesson top bar (0.3.3)

- On the MAPPED lesson only (`body.tq-chapter-lesson`, Tutor 4.2.5 class names, no Tutor or
  theme file edited), Tutor's white top bar (`.tutor-learning-header`: back arrow, course title,
  phone sidebar toggle, Complete course / Retake) is hidden and our Thinking Quest bar takes its
  place: full width at the very top, directly under the WordPress admin bar, above Tutor's
  sidebar and our panel. Wider than 760px it is fixed; at 760px or less it stays at the very top
  and full width but scrolls away (approved).
- Back button (←, left, "Back to the course"): the course page (approved; note Tutor 4.2.5's own
  arrow goes to the Tutor dashboard). The address comes from `TutorAdapter::course_url()`; no
  back button when it is empty.
- Course-menu button (☰, right, "Course content") at 992px or less, where Tutor shows the
  sidebar as a drawer (Tutor's own breakpoint). It fires Tutor's `toggle-sidebar` window event,
  like Tutor's hidden button; the click does not bubble, or Tutor's click-outside handler would
  close the sidebar again.
- Complete course / Retake from Tutor's bar are gone on this lesson (approved: the plugin
  controls completion here).
- Offsets come from the bar's real height: work.js measures it into `--tq-bar-h` on `<body>`
  (fallback 66px, one row). Tutor's 64px content padding becomes bar + 16px, link targets get the
  same `scroll-margin-top`, Tutor's sidebar (column and drawer) starts below the bar
  (`--tq-admin-h`: 32px, or 46px at 782px or less, WordPress's own sizes), Tutor's 8px margin
  above the lesson content is removed (it made the gap), and `--tutor-learning-header-height`
  is set to the bar's height for Tutor's theme-header mode.
- The bar's brand text now follows the bar's own width on the lesson (a named container,
  `tq-bar`): hidden below 1050px of bar content (1190px with the Teacher tab), measured with the
  back button.
- Other lessons, the shortcode on other pages and the activity / Tool Vault screens are
  unchanged.

### Lesson bar in <body> (0.3.4)

- Staging result of 0.3.3: the bar was not full width. It sat inside the content column (left
  edge at Tutor's sidebar), over the preview banner, eyebrow and title, with an empty band at the
  top.
- Cause: 0.3.3 made the bar `position: fixed` while it was still INSIDE the panel. A fixed
  element is placed against the window only while no ancestor has `transform`, `filter`,
  `perspective`, `will-change` on those, `backdrop-filter` or `contain: layout/paint`. Tutor
  4.2.5's CSS and JavaScript put none of these on the wrappers around the panel (checked in the
  source), and the 0.3.3 mock with Tutor's real CSS passed, so the rule comes from outside Tutor
  and the plugin, most likely the theme (an older Safari that treats our own
  `container-type: inline-size` as layout containment would do the same). With such an
  ancestor the bar is pinned to it: inside the content column, over the page header, while
  Tutor's content padding we reserved for the bar stays empty as a band at the top. Adding
  `transform: translateZ(0)` to `.tutor-learning-area-content` in the mock reproduces the
  staging screenshot exactly. The exact rule on staging is NOT confirmed (the theme's CSS is not
  available here).
- Fix: work.js moves the bar into a full-width holder near the top of `<body>`
  (`div.tq-chapter.tq-lessonbar`, under the theme header in Tutor's theme-header mode) and adds
  `body.tq-lessonbar-on`. At `<body>` level no wrapper can capture it. The holder carries the
  class `tq-chapter`, so all the bar's scoped styles and container queries still apply; it is
  navy, fixed under the admin bar (z-index 99990: above Tutor's sidebar and the page, below the
  admin bar and the activity screen); at 760px or less it is in the page at the very top and
  scrolls away (approved in 0.3.3). Clicks on its tab links and the live "n / 3 verified" count
  are wired to it in work.js. Without JavaScript the bar stays in the panel, in the page flow
  (never fixed).
- Inside the bar the contents are centred in 1160px, like V1.5's header
  (`padding: 10px max(18px, (100% - 1160px) / 2)`): back and menu buttons at the far left of
  that container, then the brand, the tabs in the middle, the verified pill on the right.
- The content and Tutor's sidebar start below the bar's measured height (`--tq-bar-h`); the page
  content (`.tutor-learning-area-container`) is centred, at most 1160px wide (about 1110px of
  content), like V1.5's `main`.
- With the Teacher tab the brand text is hidden even at 1920px: the 1160px container is narrower
  than the 1190px the five-tab bar needs with the name (the ✦ stays).

### Activity screen like V1.5 (0.3.5)

- Compared with V1.5's Activity 1 screen (read locally, never copied). All 3 activities now use
  V1.5's layout; only markup, classes, CSS and wording change. Saving, submit, lock and preview
  logic, element ids and handlers are unchanged.
- Header: V1.5 covers its own top bar with the activity screen, so activity screens show only
  V1.5's navy header ("← Back" left, "Activity N" centre, the title right, contents centred in
  920px, sticky). "← Back" does what "← Activities" does. Our Thinking Quest bar is no longer on
  activity screens; the Tool Vault screen keeps it (decision in 0.3.5 Step A).
- Admin bar fix: on staging the screen's top bar was under the WordPress admin bar. The screen
  (z-index 100100, above WordPress's default 99999) covered the window from the top, and
  something on staging (not Tutor: checked in its CSS; most likely the theme or another plugin)
  raises the admin bar above it. The screen now starts just below the admin bar (work.js measures
  its bottom edge into `--tq-work-top` on every render and on resize; 0 with no admin bar), so
  the admin bar's z-index no longer matters. This also applies to the Tool Vault screen.
- Width 920px for header and content (V1.5's activity screen width).
- Top row: small V1.5 buttons, white outlined "← Activities", turquoise "Next Activity →" faded
  when locked; the grey "Submit this activity to open the next one." hint is kept. Preview note
  below the row with space and rounded corners.
- Heading without a card: uppercase spaced turquoise eyebrow, large title with icon, goal line,
  step chips with decorative arrows (hidden from screen readers).
- "🎯 Your mission" in a light turquoise card with a turquoise left border; "Official VEX Activity
  ↗" filled turquoise and "Launch VEXcode VR ↗" white outlined, both new tab.
- "Learn the Idea": a bordered row per idea with a round ✓ (no 💡).
- "My Thinking": V1.5 intro line; a bordered card per question with the pill "QUESTION 1.1 ·
  Predict", the question as a bold label, the hint as small grey text (no "Hint:"), placeholder
  "Write a clear, short response...".
- "Try Your Robot Route": V1.5 intro text; map on the left (shown from the start, square, centred
  on the start, V1.5 colours; the route maths is unchanged), "Build a simple route" on the right
  with one control row, V1.5 buttons and blue blocks ("When Started" yellow), V1.5 bottom note.
  Stacks when the screen is 760px or narrower. The Block type / Direction / Amount labels stay
  for screen readers but are hidden on screen.
- "My Evidence & Reflection": V1.5 note "Your teacher will check the evidence you share…" (amber).
  No file upload (decision: not in scope).
- Save bar: V1.5 sticky strip with a thin top line, a status pill (Not started / Draft / Awaiting
  teacher / Needs revision / Verified; display only) beside our live "Saved at" text, "Save
  draft" (white) and "Submit for teacher review" (turquoise; was "Submit activity").
- Submitted / verified banners as V1.5's green ✅ box; revision as V1.5's amber note.
- Font sizes: goal line 15px and small notes 14px (V1.5: 13px) for readability.

### Evidence file and save bar (0.3.6)

- Compared with V1.5's evidence section (read locally, never copied). A "📎 Evidence" box sits
  under the reflection box: dashed turquoise border, light background, attach text, file picker,
  the status line ("No file selected yet", or the saved file), then the amber teacher note.
  The browser's own "No file chosen" text is hidden; the status line says it.
- Accepted (decision in 0.3.6 Step A): VEXcode VR projects `.vrblocks` and `.vrpython`, and
  screenshots `.png`, `.jpg`, `.jpeg`; at most 5 MB (lower if the server's PHP upload limit is
  lower: the picker uses the smaller value). Safari's `name.vrblocks.txt` / `name.vrpython.txt`
  are accepted and saved as `.vrblocks` / `.vrpython`. Projects must be UTF-8 text with no NUL
  byte; screenshots must start with the PNG or JPEG signature. Screenshots are kept as uploaded.
  The server checks type, contents and size again (`src/Domain/FileRules.php`, unit tested);
  the picker's check is only a convenience.
- One file per activity. Uploading again replaces it, Remove takes it away, both only while the
  activity is a draft or needs revision. Each change is one conditional update on
  `lock_version` and status, like saving text, so it cannot race with submit; another tab gets
  the usual conflict. Typed text is never replaced by an upload.
- Submit stores the item's current file id with the submission (`tq_submissions.file_id`), so a
  submitted file is frozen. A replaced or removed file is deleted from disk only if no
  submission (even a withdrawn one) uses it; otherwise it is kept for the record.
- Storage: the folder `uploads/tq-private/` (or `TQ_PRIVATE_DIR` set in `wp-config.php`, best
  outside the web root) with `.htaccess` (Apache), `web.config` (IIS) and `index.php`; files
  get random 32-character names in two-letter subfolders, no extension, mode 0640. Nginx does
  not read `.htaccess`: Settings → Evidence files checks whether a test file in the folder can
  be fetched from the web (cached 12 hours, "Check again" button) and says what to do.
- Download only through `GET /tangnest-quest/v1/files/{id}` with the REST nonce: the enrolled
  owner; the course instructor and administrators with the private-records permission only once
  the file is in a submission that was not withdrawn (decision in 0.3.6 Step A); an
  administrator's view of someone else's file is written to the audit log (ids only). Everyone
  else, guests and missing files: 401 or the same 404. Sent as an attachment with `nosniff`, a
  sandbox Content-Security-Policy and `no-store`. New rule `AccessPolicy::file_decision()`; the
  existing rules are unchanged.
- The audit log gets `file_uploaded` (id and size), `file_removed` (id) and
  `private_file_viewed` (id). File names and contents are never logged; nothing is stored in
  the browser (the download is kept in memory for 10 seconds).
- Migration 8 (schema 8): table `tq_files`, columns `tq_items.file_id` and
  `tq_submissions.file_id`. Before schema 8 the box is not shown and the routes answer 503.
- Preview: the box is shown with the picker disabled and "Preview: nothing is saved." inside.
- Save bar: sticky at the bottom of the screen while scrolling, as wide as the cards in the 920px
  column (lined up with their edges, as in V1.5; decision after 0.3.6 Step B), white with a top line
  and a soft shadow, 44px buttons that wrap to full-width halves on phones. The "← Activities"
  / "Next Activity →" row is now above it, so the bar is the last thing on the screen. The
  screen's scroll padding follows the bar's measured height, so the bar never covers the box
  being typed in.

### Tool Vault like V1.5 (0.3.7)

- Compared with V1.5's Tool Vault (read locally, never copied): its markup structure and the CSS
  values that apply in the end. The content (intro, tools, link) comes from
  `content/chapter-01/v1.php`, unchanged; it already matched V1.5 word for word.
- Removed: both "← Activities" rows and the white header card with the 🧰 icon. The screen is
  closed with the top bar's Chapter 1 tab, Escape or Back, as before.
- Heading without a card (V1.5 `.sectionhead`): eyebrow "My Coding Tools · Chapter 1" shown in
  capitals by CSS (12px, weight 950, letter-spacing .11em, #0c7988; screen readers read the
  words), then the title "My Coding Tools" (27px). Focus still moves to the title on open.
- One white card (V1.5 `.panel`: border 1px #e0e9f0, radius 22, padding 24, 16 at 700px or less,
  soft shadow) with the intro paragraph, the 3 tools and the button.
- Tools (V1.5 `.toolgrid` / `.tool`): side by side (`auto-fit, minmax(220px, 1fr)`, gap 14),
  stacked when there is no room, as in V1.5. Each card: icon 35px, name (h3), grey "what it
  does" (13px, #60748a), a divider, then bold run-in "Try it:" and "Why?" (16px, #075976) with
  13px text. The "What it does" label is dropped (decision in 0.3.7 Step A). The tools are a
  list (`ul`/`li`) instead of V1.5's plain divs, same look (decision in 0.3.7 Step A).
- "Open official VEXcode VR ↗" is V1.5's filled turquoise button (#04c5ca, radius 12, 44px) at
  the bottom left of the card; it opens a new tab and keeps the "(opens in a new tab)" text for
  screen readers.
- Width: content centred, at most 1140px, 25px top and 18px side padding (14px / 12px at 700px or
  less), as V1.5's main column. V1.5's light gradient background on the Tool Vault screen only
  (decision in 0.3.7 Step A). The Thinking Quest top bar is unchanged: the vault's fonts are set
  on the content only, so the bar keeps its own.
- Titles of the activity and Tool Vault screens no longer show a focus ring when the screen opens
  (they are focused only by the code, never by Tab); every other element keeps its keyboard
  ring (decision in 0.3.7 Step A).
- Strings: new "My Coding Tools · %s" (chapter label); "Try it" -> "Try it:", "Why it works" ->
  "Why?"; "What it does" removed. CSS block scoped to `.tq-work.tq-work--vault`; the old vault
  rules are removed.

### Final Project — Castle Explorer (0.4.0)

- Built from V1.5 (read locally, never copied): STAGES, the project list, the stage screens and
  the home "Phase 2 · My Final Project" card. Wording is V1.5's, word for word (decision in 0.4.0
  Step A), including stage 6's "Upload your finished .vrblocks project." although `.vrpython` is
  also accepted (decision 5).
- Content: `content/chapter-01/v2.php` = v1 unchanged plus a `project` section (eyebrow, title,
  intro, Castle Explorer hint with the VEXcode VR link, 7 stages: key, name, description, label,
  placeholder, tool, file). Migration 9 imports it as content version 2 and publishes it only
  where version 1 (or nothing) was published (decision 1). `v1.php` is unchanged.
- Home card: locked = V1.5 note "You can explore the stages and save drafts now.", a disabled
  "Open My Final Project →" and an "Explore project" link; unlocked (all 3 activities verified)
  = green note and both open the project. "Project stages verified n/7" is live.
- Project screen (`#tq-project`): V1.5 header (My Final Project · Seven thinking stages), eyebrow,
  title, intro, preview notice while locked (preview users: "Complete the three activities
  first."), the hint with "Open VEXcode VR ↗" (new tab), 7 stage cards with V1.5 pills (Draft,
  Not yet reviewed, Edit & resubmit, Reviewed) and "Open stage →", progress panel "n of 7 stages
  verified · Not yet approved" (always "Not yet approved" until Phase 3, decision 7).
- Stage screens (`#tq-stage-1` … `#tq-stage-7`): "← All 7 stages", STAGE n OF 7, title,
  description box, lock notice, the work card, then the V1.5 save bar (pill, All stages, Save
  draft, Submit stage / Submit My Algorithm; after submitting: Edit response and Next Thinking
  Stage →, the last stage "Return to Chapter Overview →"). Submitted / reviewed boxes as in V1.5.
  - Stages 1, 2, 6, 7: "My thinking" (stage 6 "How my program works"). Stage 2 adds the 0.3.6
    evidence box (projects and screenshots, optional). Stage 6 adds "Upload My Final Project"
    (`.vrblocks`, `.vrpython`, Safari `.txt` copies; no screenshots; required; decision 5).
  - Stage 3: V1.5 route planner: map (grid on/off, 5 castles, START, coloured lines, dashed
    reverse, numbered visits, labels, robot), 5 moves, amount, line colour, + Add / Update step,
    Undo, Reset (asks first), step list with Edit ↑ ↓ ×, status line (heading, visits, distance
    from start, out of the playground), plus "My thinking".
  - Stage 4: algorithm builder (4 moves, no colour) next to the stage 3 pathway; no text box
    (as in V1.5).
  - Stage 5: tip, "See my algorithm", experiments (4 prompts, result Worked as expected / Needs
    improvement, optional evidence file per experiment, Save / Edit / Remove (asks first),
    "+ Add experiment"); no text box (as in V1.5).
- Limits (decision 6): routes and algorithms at most 40 steps, at most 10 experiments, drives
  1-3000 mm, turns 1-360°, whole numbers only; texts up to 5,000 characters.
- Rules: drafts can always be saved. Submitting a stage needs all three activities verified,
  checked on the server on every submit (`409 tq_project_locked` with the item; the browser
  shows the V1.5 lock text). Submit also needs (V1.5 order): the text, a drive on stage 3, a
  block on stage 4, at least one experiment, each complete and saved, on stage 5, and the final
  file on stage 6 (`422`, field `file`). Unknown fields are refused (`422`).
- Data: stages are items like the activities (`stage-1` … `stage-7`, same drafts, submissions,
  `lock_version`, Edit response = withdraw, preview, access rules). New `ProjectRules` and
  `StageValidator` (plain PHP, unit tested); `castle-map.js` holds the map maths (Node tested).
- Experiment files: one optional file per experiment in a slot `x-` + the experiment id.
  Deviation from the Step A plan (a `slot` column on `tq_files`): migration 9 adds two link
  tables instead, `tq_item_files (item_id, slot, file_id)` and `tq_submission_files
  (submission_id, slot, file_id)`, so the file table is unchanged and a file is frozen with a
  submission in the same way. Submit copies only the slots the experiments refer to. Upload and
  remove change `lock_version` like the main file (one transaction). Download rules are the
  0.3.6 ones (owner; instructor and private-access administrators only while the submission is
  not withdrawn); `FileRepository` checks the link table too. Places that take no file answer
  `422` (field `slot`); a screenshot on stage 6 answers `415` "Only VEXcode VR projects
  (.vrblocks, .vrpython) can be attached here."
- Test tool (decision 2): Settings shows "Test tools" only when `wp_get_environment_type()` is not
  `production` (staging, development, local) and the user has `tq_manage`: learner user ID, "Mark
  activities verified" (submitted → verified) and "Set back to submitted". Nonce, the same check
  again on the handler (a forged post on production gets 403), audit `test_activities_verified`
  / `test_activities_reset` with ids and statuses only. Project stages are never changed by it.
- Migration 9 (schema 9). Before schema 9 the project stays "Opening soon" and experiment slots
  answer 503. Nothing is stored in the browser; learner text is never logged.
- CSS scoped to `.tq-work.tq-work--project` (V1.5 computed values: 920px column with 25px top and
  16px side padding, cards, notice, hint, stage cards, planner, experiments); container query at
  760px stacks the planner; controls stay at least 44px tall (V1.5's are 33-41px).

### Teacher dashboard (0.5.0)

- Built from V1.5's teacher screens (read locally, never copied): "My Students & Reviews",
  metrics, pills, submission cards, conversation bubbles, review box and the learner feedback
  box. Main change from V1.5 (brief): the teacher reviews BY ITEM, not by student.
- Who: the course instructor, and administrators with private access (logged
  `private_reviews_viewed`). Administrators without private access see no Teacher tab unless
  they are the instructor (decision 8). Learners never see it; `#tq-teacher` is cleared for them.
- Item view (`#tq-teacher`): item list on the left (activities, then stages) with
  "n waiting · n verified · n not started" (a select menu instead below 900px of panel width);
  on the right every enrolled learner's card for the item: name (WordPress display name,
  decision 6), status pill, submitted time, attempt number, answers, route blocks and drawing
  (activities), castle map / steps / experiments with prompts (stages), evidence file buttons,
  conversation history, and the review box. Filters Waiting (default), Revise requested,
  Verified, All, Not started (the filter stays when the item changes); name search (60
  characters); oldest waiting first; 20 per page with Previous / Next.
- Review: one comment per review, past reviews kept as history (decision 1). "Verify" (comment
  optional) or "Ask to revise" (comment required, decision 2). Saving replaces the card in place
  and moves focus to the next waiting card's comment box. Verified is final for learners; the
  teacher can "Reopen for revision" with a required comment, audited `item_reopened`
  (decision 3). No draft reviews (decision 4). Learner drafts appear under Not started with a
  small "Draft in progress" label and cannot be reviewed (decision 5). An unsent comment asks
  "Leave without sending?" before leaving the screen or changing item, filter, page or search.
  Comments live in memory only, never in localStorage or IndexedDB.
- Per-learner view (`#tq-learner-<id>`, "View learner →"): activities n/3 and stages n/7
  verified, then the V1.5 teacher rows; "Review →" opens the same card inline.
- Learner side: verified and revision banners became the V1.5 feedback box ("Your teacher
  reviewed your work!" / "Your teacher has a suggestion", the latest comment, "You can improve
  your work and submit it again.") plus "Earlier teacher comments (n)". No teacher name is
  shown to learners (decision 6). Revise unlocks editing (status revision, as in 0.3.0); three
  verified activities unlock the project (0.4.0 rule); verified stages count in n/7.
- Data: migration 10 (schema 10) adds `tq_reviews` (item_id, submission_id, reviewer_id,
  decision verified / revision / reopen, comment, created_at), append-only: rows are never
  updated or deleted. A review is one transaction: `tq_items` status and `lock_version` change
  only if `lock_version`, status and current submission still match, then the review row is
  inserted. Deviation from the Step A plan: no `tq_items.submitted_at` column; the submitted time
  comes from the current submission (no backfill).
- REST (`tangnest-quest/v1`): GET `chapters/{id}/review` (metrics, items with counts), GET
  `chapters/{id}/review/items/{key}` (filter, search, page, learner), GET
  `chapters/{id}/review/learners/{user_id}`, POST `items/{id}/review` (decision, comment,
  lock_version, submission_id). Guest 401; forbidden and missing the same 404; before schema 10
  503 `tq_not_ready`; 422 `tq_invalid` with fields; 409 `tq_not_reviewable` or `tq_conflict`
  with the fresh card and counts.
- Access (new rules only; the existing ones are unchanged): `AccessPolicy::review_decision()`
  and `review_learner_decision()`; the learner must hold a completed Tutor enrolment in the
  course (checked again on every request), never the reviewer themselves.
  `TutorAdapter::enrolled_user_ids()` reads Tutor's enrolment rows (read-only). Audit entries
  hold ids and statuses only, never comments. Exam and badges are left out (decision 7).
- Test tools (staging only, same guards as 0.4.0, decision 9): new "Submit all activities" for
  a learner user ID (valid draft, or fixed test text), audited `test_activities_submitted`.
- Front end: `assets/src/teacher/review.js` (installed into work.js, loaded before it). CSS in
  `work.css` scoped to `.tq-work--teacher` and `.tq-feedback`; container queries at 900px and
  760px; controls at least 44px tall.
- Notifications (email or other) are not part of 0.5.0 (decision 10: later).

### Teacher dashboard fix (0.5.1)

- Bug on staging: with "Waiting for review (0)" selected, a learner just verified still showed in
  the list with the Verified pill and "Reopen for revision" (the card was redrawn in place).
- A filter only ever lists cards with its status: Waiting = awaiting teacher, Revise requested,
  Verified, Not started; All lists every status. `review.js` drops any card that does not match
  the filter it was loaded for (guard; the server already filtered correctly).
- After Verify, Ask to revise or Reopen: the filter chips, the item counts in the left list and
  the 3 tiles update at once. If the card no longer matches the filter it shows only its name,
  pill and the confirmation ("… Moved to Verified." / "… Moved to Revise requested."), no
  buttons, then fades out and is removed after about 2 seconds; "Showing" and the pages are
  recalculated, and an emptied page with later pages is reloaded. The All filter and the
  per-learner view keep the card. If another teacher or the learner changed the work first
  (409), the message stays about 4 seconds, then the card leaves the same way (decision A).
- Focus moves at once to the next waiting card's comment box (oldest submission first); the page
  does not jump when the card above leaves; the confirmation is read out by screen readers.
  After Reopen in the Verified list, focus goes to the next card's name. Scrolling to a card now
  stops below the sticky top bar.
- When an item has no waiting cards (Waiting filter, no search): "All caught up on this item"
  with a button for the next item below in the list (wrapping to the top) that has waiting work,
  e.g. "Next: Stage 1 · My Goal · 2 waiting →"; none = "Nothing else is waiting for review."
  The dashboard never switches item on its own; the button opens that item on Waiting.
- Each fresh open of the dashboard starts on the first item with waiting work, on Waiting, page
  1, search cleared. "← All items" from a learner and "Try again" keep the item and filter.
  Clicking another item keeps the current filter (decision B).
- Review rules, REST routes and the database are unchanged.

### Activities redesign (0.6.0)

- Reference: the Castle Crasher V4 walkthrough (kept outside the repository, never copied).
  Learner layout, look and wording follow it; its model answers and teacher-only notes are not in
  the repository, the zip or anything sent to a browser (`ContentV3Test` checks every repository
  text file against stored hashes only).
- Content version 3 (`content/chapter-01/v3.php`): Activity 1 Drive forward and reverse (drive
  shape), Activity 2 Turn left and right (three predictions, three tests, compare; turns shape),
  Activity 3 Drive, turn and drive again (7 x 7 grid prediction, bring the robot home; grid
  shape). Each has Predict, Test my prediction, Check my understanding, a Practice here box that
  saves nothing, and optional evidence (images incl. WebP, or a VEXcode VR project).
- Screen: `assets/src/learner/activity3.js` with `work.js` (autosave, conflicts, preview,
  edit confirmation, protected files unchanged). Tabs with arrow keys / Home / End and one tab
  stop; 17px text, 44px targets, visible focus; sidebar with real statuses, 9-point progress and
  locks. Submit checks every required answer first and opens the step that is missing; the server
  checks again (`ActivityV3Validator`, 422 names the field). Block rows: one line when the column
  is wide, otherwise the block name on its own line; every dropdown option fits.
- Versions (`ActivityVersion::effective`): a new item uses version 3; an item with work keeps the
  version it was pinned to; an item moves from version 3 back to version 2 only when its draft
  exists, is not empty and has no `"format": 3`. An item with no draft (for example one already
  submitted) never moves. Old submissions always show with their own version.
- Locks: Activity 2 opens when Activity 1 is submitted, revise requested or verified, Activity 3
  likewise after Activity 2 (409 `tq_activity_locked`). An activity that already has work stays
  open, also after a withdraw of the previous one.
- Teacher: cards show version 2 and version 3 answers (route drawn for version 3), titles from
  version 3. Phone item picker (`#tq-rev-item`): short options ("Activity 2 · 3 waiting",
  "Stage 3 · 2 waiting"); the chosen item's full title and waiting / verified / not started counts
  are written under it (wrapping text, `aria-describedby`), updated after every review.
- Settings (staging test tools): "Delete activity work" for one learner (exact counts, files
  removed from disk, audit log with counts only, no learner text); the test submit tool writes the
  version each item uses.
- Migration 11 (schema 11): `tq_items.content_version_id` (0 = not pinned),
  `tq_chapters.activity_version_id`; started activity items are pinned to version 2 first, then
  content version 3 is imported and published as the activity version. `published_version_id`
  stays at version 2 (Final Project and Tool Vault).

### Learner workspace (0.7.0)

- Reference: the Chapter 1 workspace page (kept outside the repository, never copied). Learner
  menu, drawer and page layout follow it; its teacher area, exam, badges and messages are not
  built (see Known issues).
- Gate: everything new runs only when `Migrator::workspace_ready()` (schema 12). Below 12 the
  plugin behaves like 0.6.0 (old top bar, no workspace config, no new routes answering).
- Menu (`src/Frontend/LearnerMenu.php`, `assets/src/learner/workspace.js`,
  `assets/src/styles/workspace.css`): My chapter, Tool Vault, My activities, My project, then
  Examination, My badges and Messages shown disabled ("Opening soon"); Teaching -> Review work for
  staff. Fixed 220px menu above 960px, a drawer with a phone bar at 960px or narrower (focus trap,
  Esc, scrim, background inert). On the mapped lesson Tutor's sidebar is hidden and opens as an
  overlay from the menu. CSS scoped to `.tq-work` / `.tq-chapter`.
- My activities and the "Activity N of 3" row keep the 0.6.0 sidebar information: %, progress
  bar, short names, real status, tick, lock reason, one-click moves.
- Tool Vault: values can be tried, nothing is saved; seven learner prompts
  (`content/chapter-01/vault.php`), shown in the Vault only until 0.8.0.
- Resume: `PUT chapters/{id}/position` stores only kind / key / step / field
  (`ResumeRules::clean`, body at most 1024 bytes) in the `tq_progress` resume columns. Saves are
  throttled (5 s), sent with keepalive when the page is hidden or left, retried after a failure,
  never shown as an error, never sent in staff preview. Text not yet autosaved follows the
  existing save rules. Nothing is stored in localStorage or IndexedDB.
- Chapters: `tq_chapters.status`; chapters 2-6 are unpublished placeholders ("Chapter 2" to
  "Chapter 6") shown disabled. The server refuses every route for an unpublished chapter with 404
  (`AccessService::open`), not only the menu.
- Private content (Thinking Quest -> Private content, administrators only): upload a chapter JSON
  file (256 KB limit, checked by `PrivateContentValidator`; errors name the place and rule, never
  the value), review a summary, confirm or cancel. Pending uploads expire after 30 minutes and are
  deleted (page load, upload and a WP-Cron single event `tq_purge_private_pending`). Stored
  versions are append-only. "Delete all private content" needs the typed phrase and refuses while
  any exam attempt or content version uses a stored version. Audit entries hold counts only. The
  content is not encrypted: database backups contain it. Uninstall keeps the table and clears the
  cron event.
- Learner copy (`LearnerProjection`, not wired to a route yet): an allow-list. Project stage
  guidance and activity follow-up questions are teacher-only by default and never copied (tested).
- Migration 12 (schema 12): six resume columns on `tq_progress`, `tq_chapters.status` (default
  published), placeholder chapters 2-6, table `tq_private_content`.

### Workspace reference look (0.7.1)

- Reference: the Chapter 1 workspace page (kept outside the repository, never copied). Colours,
  sizes and spacing follow it; everything runs only at schema 12 (`Migrator::workspace_ready()`),
  below 12 the plugin behaves like 0.6.0.
- Top bar: chapter selector "Chapter 1 · Castle Explorer"; the display name is read from
  `content/chapter-01/home.php` (the stored chapter title and the Tutor lesson title are not
  changed).
- My chapter home (`src/Frontend/WorkspaceHome.php`, `src/Domain/HomeSummary.php`): hero with a
  continue button (next activity, otherwise the place saved last), chapter progress ("3 activities
  · 7 project stages", "N of 10 verified"), learning path (My activities, My project, Examination
  "Opening soon"), right column with the learner's own teacher feedback only (newest first, at most
  3, loaded in one query over the learner's own items; the reference empty text when there is
  none; none in staff preview), badges and next chapter (not links, "Opening soon").
- Tool Vault restyled; its practice boxes stay (an example the learner can change, nothing saved).
- My activities opens the activity to do next, otherwise the last one used; `#tq-activities` still
  works. The activity list follows the reference's own rule: on the left (237px, sticky) when the
  activity area is wider than 950px, a 3-column row above the activity at 950px or less (so at a
  1024 window with the 220px menu, and on phones). Kept: progress, real statuses, ticks, lock
  reasons, one-click moves. Status and lock text in the row is 12px and wraps (reference 11px).
  The 0.6.0 activity steps, saved work and links are unchanged.
- Focus: the activity heading takes focus when an activity opens (screen readers); its focus box
  shows only after a key press, not after a mouse click, a tap or a page opened from a link.
- No migration, no new table or column, no new REST route.

### New Home dashboard (0.8.0)

- Setting "New Home dashboard" (Thinking Quest -> Settings, `tq_settings` `home_dashboard`,
  default off, changes audited as `home_dashboard_changed` 0/1; it can be switched on only at
  schema 13). Setting off = 0.7.1: every filter returns its input, the lesson page markup is byte
  for byte the 0.7.1 markup (checked on 20 rendered pages), the new JavaScript paths are gated.
- Courses that use the new Home (same screen): courses with a mapped, published chapter are always
  in the list ("always included", not editable); the administrator can tick other published
  courses (`tq_settings` `home_courses`, sorted ids; audited as `home_courses_changed` with the
  old and new id lists; a ticked course that is no longer published keeps its tick).
- Who gets Home (`Domain\DashboardRules::qualifies()` / `shows_home()`, unit tested): setting on,
  schema 13, logged in, Tutor learner view (`TUTOR\User::is_student_view`), not an administrator,
  our manager or a Tutor instructor, a completed enrolment in a listed course, and Tutor's Kids
  mode. The Kids default (filter `tutor_user_preference_defaults`, priority 20, current user only:
  Tutor passes no user id) follows the same rule without the Kids condition.
- Kids / Modern choice (filter `tutor_user_preference_data`, priority 20): only inside Tutor's own
  save request (`tutor_save_user_preferences`), for the current user, setting on, learner
  qualifies. Modern sent -> `learning_mood` modern is stored (Tutor would drop it when it equals
  the site default); Kids sent while the stored value was not kids -> no `learning_mood` stored
  (our default applies); kids already stored -> left; nothing sent (text size, theme) -> nothing
  changed. Never written at other times. Tutor's Reset deletes the meta: back to the Kids default.
- Home page: our template replaces only `dashboard/student/dashboard` (filter
  `tutor_get_template_path`, priority 110) for learners who get Home. It keeps Tutor's
  `tutor_before_dashboard_content`, profile completion, instructor request alert and
  `tutor_after_continue_learning_section`; Tutor's header stays but its greeting is hidden on Home
  (body class `tq-dash-home`, scoped CSS) because the hero greets ("Hi, <first name>!", an h2).
  Tutor's stats and continue-learning blocks are not on Home. No server redirect.
- Course selector: every published course the learner is enrolled in (completed enrolment).
  Changing it swaps the whole panel (POST `tangnest-quest/v1/home/panel` {course, chapter};
  401 logged out, 404 when not on Home or not enrolled; `Cache-Control: no-store, private`).
  Without JavaScript the GET form (`?tq_course=`, `?tq_chapter=`) does the same. Default: the
  course chosen last (user meta `tq_home_course`, course id only, checked against the learner's
  own published enrolments on every load, written only when it changes), else the first Thinking
  Quest course at its lowest chapter position, else the first enrolled course. A forged id or a
  course the learner left falls back to the learner's own default.
- One provider per kind of course behind `Frontend\Home\HomeProvider`:
  `QuestHomeProvider` (mapped, published chapter: chapter selector with unpublished chapters
  shown "· Not published yet" and disabled; hero with "Chapter progress"; activities card,
  sequential locks as before: Activity N opens when Activity N-1 is submitted; My project card
  with "How to unlock", submitted and verified counts apart; Examination "Coming soon"; Tool Vault
  card with links `#tq-vault-start`, `-drive`, `-turn`) and `CourseHomeProvider` (any other
  course: hero with Tutor's own number labelled "Course progress", button to the next unfinished
  lesson, quiz or assignment, one topics card with states and a course link, a completion
  message; our own outline rule so a submitted assignment does not hold the learner on the same
  item; draft items and Zoom/Meet items skipped; at most four queries). A provider that throws
  shows an error state ("Try again", "Open the course") and the selector still works; only the
  exception class is logged, never its message.
- Hero button order (`DashboardRules::hero()`): required changes first ("Review my work"), then
  the newest saved place in work the learner can still change (locked activities, Tool Vault and
  Home never count), then the old single place, then the first open activity (Start when nothing
  is saved yet), else "See my work".
- Tool Vault menu item: added after "Courses" in Tutor's learner menu (filter
  `tutor_student_dashboard_nav`, priority 99, url item, Tutor icons `bulb-line` / `bulb`) only
  when the learner gets Home and has a Thinking Quest course. Tutor's phone menu order is kept.
- Saved places: migration 13 (schema 13) adds `tq_places` (course, user, chapter, item key, step,
  prediction, trial, field, content version, time; primary key course+user+chapter+item). No data
  is copied. `PUT chapters/{id}/position` still updates `tq_progress` as before and, for an
  activity or stage place at schema 13, the item's own row. Activity 2 prediction page 1-3 (step
  0) and trial tab 1-4 (step 1, 4 = Compare): anything else 400 `tq_invalid_position`; a locked
  activity 409 `tq_activity_locked`. Tool Vault and Home places touch only `tq_progress`.
- Lesson page for a learner who gets Home: no left menu; the top bar has "← Dashboard" (saves the
  open work first; when that fails the text stays on the page with an alert and "Try again") and
  "Course lessons" (Tutor's list). An empty address or `#tq-home` goes to Home with
  `location.replace` (Back never loops). Esc no longer leaves the page. Each activity reopens at
  its own saved place (step, prediction page, trial tab). The Tool Vault shows "Return to Activity
  N" / "Return to my project" (the page's own history state, never storage); `#tq-vault-start`,
  `-drive`, `-turn` open the Vault at that tool. Nothing is stored in localStorage or IndexedDB.
- Home stays light in Tutor's dark mode (explicit colours), works with Tutor's high contrast and
  text size; CSS scoped to `[data-tutor-ui="kids"] .tq-dash`. Hero picture
  `assets/img/castle-explorer.webp` (1650x550) and an 800px copy through `<picture>`: phones load
  only the 800px file, larger screens only the full one.
- Schema 13 with the 0.7.1 code (rollback): 0.7.1's migrator does nothing on a newer database and
  never touches `tq_places` (round trip tested).

### Home look closer to the pilot (0.8.1)

- No migration (schema 13), nothing new stored. Setting off = 0.7.1 (20 rendered pages identical).
- Two body classes (`Integration\TutorDashboard`):
  - `tq-dash-learner` (menu rules) = setting on AND `TutorAdapter::is_dashboard_page()` (any page of
    Tutor's frontend dashboard) AND `HomeService::shows_home()`;
  - `tq-dash-home` (width, background, profile card, hero, cards) = setting on AND
    `TutorAdapter::is_dashboard_home()` AND `shows_home()`;
  - `tq-dash-logo` when Tutor's dark-mode brand logo is a valid image.
  `assets/src/styles/dashboard.css` and `dashboard.js` are enqueued under `tq-dash-learner`; the
  no-cache headers only on Home. Modern learners, teachers, administrators and learners without
  Home get no new class and no new file (counted in the browser).
- Logo: Tutor LMS -> Settings -> Design -> Appearance -> Brand Logo -> Dark Mode
  (`brand_logo_dark`). Without it the menu shows the site name in two white lines (first word,
  then the rest in small capitals), split by `dashboard.js`; one line without JavaScript. Tutor
  prints no sidebar logo when its own "show site header" option is on.
- Profile card: Tutor LMS -> Settings -> Advanced -> Options -> Profile Completion. Printed below
  Home (it was above).
- Menu (CSS only, Tutor markup untouched): navy #132241, 220px, items 12px 15px, weight 600,
  radius 12px, hover #263f67, current item turquoise #06d5d9 with navy text, Explore Courses as
  the last item, original rocket picture (`assets/img/sidebar-art.svg`, hidden under 900px tall
  and on phones), navy phone bar and "More" list, 2px turquoise focus ring, no transitions with
  reduced motion (system or Tutor setting), same in Tutor's dark mode. At exactly 768px Tutor
  hides both its sidebar and its phone bar; the phone bar stays for these learners.
- Tutor's Kids menu icons are drawings with fixed colours: shown in grey tones matched to the text
  (light on navy, dark on the current item); line icons such as Tool Vault use currentColor.
- Home: page up to 1350px wide on the pilot's dotted light blue (#f0f6ff, 20px dots), book icon
  before the course picker ("My course" kept for screen readers), hero 325px high at 1440 and
  276px at 1024 with the pilot's heading size, eyebrow "Chapter N · <display name>" (the lesson
  home keeps its own eyebrow), activities card shows the Tutor lesson title then the opening rule
  on a smaller line, open rows no longer show the tool name, card headers in the pilot's colours
  with compass / flag / clipboard / layers icons, Tool Vault note "Explore your robot blocks.",
  filled chips, panel links outlined with a chevron, weights 700.
- Accepted differences from the pilot (owner decision, 0.8.1): Tutor's Kids icons (grey tones),
  no "T" logo mark (the owner uploads a logo), Tutor's menu items instead of the pilot's, Tutor's
  top bar without the Learner/Teacher switch and bell, no right-column cards (messages, badges,
  live class, learn at your own pace) yet, Tutor's phone bar instead of a hamburger menu, our own
  rocket picture.
- Tutor Pro: the "No Notifications Yet" panel comes from Tutor Pro (not in Tutor 4.2.5 free, added
  through `tutor_dashboard/before_header_button`); Tutor Pro's source was not available, so it is
  not styled and its file and version are not known.

### Slim top bar and pilot menu (0.8.2)

- No migration (schema 13), nothing new stored, no Tutor file edited. Setting off = 0.7.1 (20
  rendered pages identical).
- Who: the same learner as 0.8.1's `tq-dash-learner` (setting on AND a Tutor dashboard page AND
  `HomeService::shows_home()`). Teachers, administrators, Modern learners, learners without Home
  and everyone with the setting off keep Tutor's templates (`TutorDashboard::template_path()`
  returns Tutor's path unchanged for them).
- How: Tutor's `templates/dashboard.php` loads `dashboard.components.header`, `.sidebar` and
  `.sidebar-nav-mobile` through `tutor_load_template()`; our `tutor_get_template_path` filter
  (priority 110, already used for Home) points those three names to
  `templates/tutor/dashboard/components/{header,sidebar,sidebar-nav-mobile}.php`. Each file only
  fires `tangnest_quest_dashboard_header` / `_sidebar` / `_nav_mobile`; `TutorDashboard` prints
  `Frontend\Home\DashboardChrome` markup (Tutor's class names kept). Nothing is hidden with CSS.
- Top bar: Tutor's header (bell and its "No Notifications Yet" panel, avatar menu with Profile,
  Reviews, Billing, Settings, Logout, mode switch) is not rendered; its action
  `tutor_dashboard/before_header_button` (where Tutor Pro adds the bell) does not run for these
  learners. Our bar: 64px (56px on phones), 1px bottom border, page title on the left ("My
  learning" on Home; elsewhere Tutor's own title from `Dashboard::get_page_meta_data()`, or the
  page name from the address for a page that is not in the menu), the first name and an initials
  disc on the right (no avatar image, no Gravatar request). On Home it sits on the dotted light
  page and stays light in dark mode (navy border with high contrast); elsewhere it uses Tutor's
  surface and border colours, so dark mode and high contrast follow Tutor.
- Menu (`Domain\MenuRules`): Home, Courses, Tool Vault, My badges (Soon), Messages (Soon), Live
  Classes, Calendar, Discussions, any other Tutor item (kept, appended after Discussions, Tutor's
  order), Explore Courses (new tab), then a second list: Profile, Settings, Log out.
  - URL sources: Tutor's items as `tutor_dashboard_nav_ui_items()` gives them, resolved as Tutor's
    sidebar does (item `url`, else `get_tutor_dashboard_page_permalink()`, then Tutor's
    `tutor_dashboard_menu_link` filter); Explore = `course_archive_page_url()`; Profile and
    Settings = `Dashboard::get_account_page_url( 'profile' | 'settings' )`; Log out =
    `wp_logout_url( tutor_dashboard_url() )`, as Tutor's avatar menu (WordPress's own log-out
    nonce, `data-no-instant`).
  - Live Classes links to Tutor Pro's `zoom` item, else its `google-meet` item; with neither it is
    "Soon" (staging today: Calendar on, no Zoom / Google Meet, so Soon).
  - "Soon" items are not links, not in the Tab order, `aria-disabled="true"`, dimmer, read as
    "My badges, Soon".
  - Hidden on purpose: only Reviews and Billing (keys `reviews`, `my-reviews`, `billing`,
    `purchase_history`, `purchase-history`, `order-history`); their pages still work (Tutor's
    checkout success page links to Billing's order history). Tutor's menu and rewrite filters are
    not touched, so every Tutor address keeps working.
  - Phone bar: Home, Courses, Tool Vault, More; More holds the rest in the same order, a divider,
    Profile, Settings, Log out, then Tutor's "Back to Site" (Tutor's popover attributes kept).
- Account pages (Profile, Settings, Reviews, Billing) use Tutor's own `account.php`: full page,
  Tutor's look, Tutor's back arrow to `/dashboard/` (we do not filter `tutor_dashboard_back_url`
  or `tutor_dashboard_account_pages`). The navy menu and our bar are NOT expected there. Tutor's
  isolated pages (quiz attempt details) are the same.
- Profile completion card: no longer printed for Home learners (0.8.1 printed it below Home).

### One app shell on the lesson page (0.8.3)

- No migration (schema 13), nothing new stored, no Tutor file edited; all Tutor calls go through
  `TutorAdapter`. Setting off = 0.7.1 (20 rendered pages identical).
- Who: the same Home learner as 0.8.2 (setting on AND `HomeService::shows_home()`), on the mapped
  lesson. Modern learners, teachers, administrators, teacher preview of a chapter, learners without
  Home and everyone with the setting off keep the 0.8.0 / 0.7.1 lesson page.
- How: `TutorDashboard::lesson_menu()` builds the same items as the dashboard menu (MenuRules) and is
  passed to `ChapterShortcode` as a callable (no direct module call in the other direction).
  `Frontend\Home\DashboardChrome` prints a lesson variant: same classes as the dashboard menu, no
  item current, the Tool Vault item links to this chapter's `#tq-vault` (`data-tq-nav`), every link
  that leaves the page (logo, Home, Courses, Discussions, account items, Back to Site) has
  `data-tq-leave`, Explore Courses opens a new tab. The phone bar's More button controls a hidden
  `role="menu"` list (no Alpine): Escape closes it and focus returns to the More button; the list
  never covers the sticky save bar's buttons (screens end above the bar and above the open list).
- Body class `tq-ws-shell` (replaces 0.8.0's `tq-ws-dash` in this mode); new
  `assets/src/styles/lesson-shell.css`, scoped to `body.tq-ws-shell`, loaded only in this mode. Navy
  220px menu at 1024px and wider, phone bar below 1024px. Slim bar: "Chapter N · name", Course
  lessons, chapter picker, first name and initials disc ("← Dashboard" is gone in this mode).
  Tutor's lesson header stays hidden with CSS (since 0.3.3). The 0.8.0 redirect of the lesson home
  and `#tq-home` to Home is kept.
- Leaving links save first. If the save fails, the alert says the link can be chosen again; choosing
  it again leaves (no learner is trapped). Retry stays available.
- Activity and vault markup inside the content column is identical to 0.8.2; their CSS and JS are
  unchanged. Measured in Edge with a real 15px scrollbar: Activity side list on the left from a
  1171px window (column 936; also 1171 without a scrollbar); Tool Vault 3 cards in a row from 1024px
  to 1242px and 4 from 1243px (1228 without a scrollbar); no sideways scrolling.

### Teacher workspace and step reviews (0.9.0)

- Migration 14 (schema 14): `tq_reviews.step varchar(12) NOT NULL DEFAULT ''` with index
  `item_step (item_id,step,id)`; new table `tq_replies` (id, item_id, review_id, step, user_id, body,
  request_id, created_at; unique `item_request (item_id,request_id)`); index
  `tq_items.chapter_status (chapter_id,status,updated_at)`. Indexes are added by hand when missing.
  It runs on every load through `Migrator::maybe_migrate` (Update Now needs no activation). No row is
  moved or deleted; reviews written before 0.9.0 keep step ''.
- Active only when `tq_db_version` >= 14 AND the setting "New Home dashboard" is on
  (`StepService::active()`). Setting off = exactly 0.7.1 (item-level review, 20 rendered pages
  identical). No Tutor file edited; all Tutor calls go through `TutorAdapter`.
- Steps: activities have Predict, Test and Check (the evidence file belongs to Test); each project stage
  is one step. Decisions per step: Verify, Ask a question (clarify), Ask to improve (revise), Reopen
  (only a verified step). A comment is required for question, improve and reopen; the learner reads it
  exactly as typed (the box starts empty; a note asks the teacher to type it).
- Step state (StepRules::states): a draft is in progress (saved) or not started. Otherwise the latest
  review row that applies to the step (step row or legacy '' row): verified = verified; clarify with a
  reply for that review = replied, without = clarify; revision or reopen on an older submission =
  ready, on the current submission = revise. No row: revise if the item is in revision and has no step
  rows (legacy), otherwise ready.
- Stored item status (same transaction as the review row): any step revise = revision; all verified =
  verified; otherwise submitted. 0.8.4 code therefore always sees a valid status.
- Learner chips: Sent to teacher, Your teacher asked a question, Waiting for your teacher, Please
  improve this step, Verified. While an item is sent back only the steps to improve can change; the
  other steps are kept by the server on draft and resubmit. Withdraw is refused after any step
  decision. Stage drafts are refused (423) while the project is locked. The evidence file cannot
  change while Test is accepted and the item is sent back for other steps.
- Replies: plain text, HTML stripped, at most 2000 characters, shown as text with line breaks; several
  replies allowed; only the item's owner may reply, only while a question is open; a request id makes
  a repeated send harmless. Reply text is kept in memory only in the browser (shared computers).
- Progress (decision F): 16 items exist (9 activity steps + 7 stages); the 18-item list keeps the two
  exam items with exists=false ("Coming soon"). Home shows "N of 16 verified".
- Teacher workspace (lesson page with `?tq_view=teacher`, for whoever may review the chapter): navy
  menu Classroom (Overview, My learners Soon), Assessment (Activities, My projects, Examinations Soon,
  Thinking badges Soon), Communication (Messages Soon, Progress reports Soon, Discussions = Tutor Q&A);
  slim bar "Chapter workspace" + course, Learner/Teacher switch, chapter picker. Class overview: four
  cards with icons, "Needs my attention" tabs Ready (items) / Clarify / Revise / Replies (steps),
  oldest first, relative time with the full date on hover; Chapter progress ring and bars; Review by
  task. Activities / My projects = the queue (20 per page); a row opens the item's step review.
- REST: GET `chapters/{id}/teacher/overview` and `.../teacher/queue?tab&kind&page`
  (chapter_permission; 404 unless active); POST `items/{id}/review` with `step` (no step = 409
  tq_reload "Please reload"; 422 invalid; 409 tq_not_reviewable / tq_conflict with the card); POST
  `items/{id}/reply` (owner only; 409 tq_no_question; 422). Audit rows `step_reviewed` and
  `step_reply` hold ids only, never text.
- Tutor 4.2.5 instructor menu: "Thinking Quest" added through `tutor_dashboard/instructor_nav_items`
  with its own url (first published mapped chapter the user may review), only when active and the user
  may review at least one mapped chapter.
- Rollback to 0.8.4 (checked on a schema-14 database): 0.8.4 runs normally (its migrations stop at 13).
  It shows a question decision as the raw word "clarify" (teacher history) with an empty learner
  label; 0.9.0 maps it to "Question". 0.8.4 allows withdraw after step decisions and stage drafts while
  the project is locked. Its item-level verify writes step ''; back on 0.9.0 that item reads as all
  steps verified, and a whole-item resubmit keeps verified steps. Replies stay stored.

### Staff preview = learner view (0.8.4)

- No migration (schema 13), nothing new stored, no Tutor file edited; all Tutor calls go through
  `TutorAdapter`. Setting off = 0.7.1 (20 rendered pages identical); with the setting off the staff
  preview stays the 0.7.1 preview.
- Who: a teacher or administrator who may see the chapter but is not enrolled (WorkService preview
  mode), on the mapped lesson only, with the setting on. The staff member's Kids/Modern choice is
  ignored: the preview always shows the learner look (a `data-tutor-ui="kids"` wrapper gives the Home
  panel its styles on a Modern account).
- What: the 0.8.3 learner shell (navy 220px menu with the learner items from Tutor's
  `default_menus()`, never the instructor menu; slim bar with chapter title, Course lessons, chapter
  picker, the staff member's name and initials disc; phone bar below 1024px). Under the slim bar on
  every preview screen a blue note: "Preview: this is what a learner sees. Nothing you type is
  saved." Home opens the learner Home panel inside the page at `#tq-home` (same QuestHomeProvider,
  user 0 = empty progress: Activity 1 to start, Activities 2-3 Locked; greeting with the staff
  member's first name). Activities, Tool Vault and the project are read-only as before. Courses,
  Discussions, Calendar, Explore, Profile and Settings open the staff member's own Tutor pages; Log
  out works normally; Soon items as for learners.
- Teacher switch: Learner / Teacher in the slim bar (instructor, or administrator with private
  access). Teacher reloads the lesson with `?tq_view=teacher`, which is exactly the 0.8.3 teacher view
  (its Learner link returns to the preview Home). Old `#tq-teacher` / `#tq-learner-N` links go to the
  teacher view.
- Nothing is written for the preview user: no `tq_places`, no progress, no items, no user meta, no
  position save (checked twice in a row on the local database).
- Other finding: a staff member who is ENROLLED in the course is treated as a learner by Tutor's
  student view and therefore gets a real progress record and items (also in 0.8.3 and earlier).
  Recommendation: do not enrol staff in learner courses; use the preview instead.
### Staff dashboard (0.9.1)

- No migration (schema 14). Active only while `StepService::active()` (schema >= 14 and the setting
  "New Home dashboard" on). Setting off = exactly 0.9.0 (and so 0.7.1). Learner pages unchanged.
  No Tutor file edited; all Tutor calls go through `TutorAdapter`.
- Staff = an administrator with private access, or the instructor of a mapped course, who has a
  landing chapter (`TeacherNav::url_for()`: the first published mapped chapter the user may review).
- Landing (`StaffLanding`): `login_redirect` (priority 100) sends staff to the Class overview when
  wp-login has no redirect_to or redirect_to is Tutor's dashboard home; any other redirect_to (wp-admin
  or another page) is respected. Never for an error, AJAX, REST, interim (pop-up) or reauth login; a
  failing lookup returns Tutor's default (`wp_validate_redirect`). Tutor's AJAX login does not run
  `login_redirect`, so `template_redirect` (priority 9) also sends staff from the dashboard home to the
  Class overview: GET/HEAD only, 302 with no-cache headers, loop guard transient `tq_land_<user id>` for
  15 seconds (a second visit within 15 seconds shows Tutor's instructor home inside our shell).
- Only in Tutor's instructor view (`User::is_instructor_view()`); in learner view everything is as in
  0.9.0. "Switch to learner view" in the Account group posts to Tutor's own `tutor_switch_profile`
  action with Tutor's nonce, then reloads. There is no link back to Tutor's instructor Home.
- One grouped menu (`MenuRules::teacher()`, `StaffMenu`, `TeacherShell`) for the chapter view and for
  Tutor's instructor pages: Classroom (Class overview, My learners Soon), Assessment (Activities, My
  projects, Examinations Soon, Thinking badges Soon), Communication (Messages Soon, Progress reports
  Soon, Discussions, Announcements, Live classes = Tutor Pro Zoom / Google Meet page if any, else Soon),
  Course tools (Tutor's other instructor items, collapsible; open on Tutor pages, closed in the chapter
  view; the open/closed choice is kept in localStorage `tq-ts-tools`, nothing else), Account (Profile,
  Settings, Switch to learner view, Log out). Phone bar below 1024px: four entries and More.
- Tutor's instructor pages get the slim bar with Tutor's page title and the navy menu
  (`TutorDashboard` staff branch, body class `tq-staff-shell`). Courses, Quiz Attempts, Announcements,
  Discussions, the account pages and the other listed Tutor pages get a light restyle with Tutor's own
  tokens (`tq-staff-restyle`; not in dark or high-contrast mode). `staff.css` is scoped to those body
  classes only.
- Menu scroll (learner and teacher shells, learner dashboard): the logo stays, the menu list scrolls
  when the window is short, the current item is scrolled into view; CSS and a small script only, no
  markup change for learners.

### Staff dashboard completed (0.9.2)

0.9.1 was released before the 0.9.1 build brief arrived. 0.9.2 adds what that brief asked for on top
of 0.9.1. Still no migration (schema 14); setting off = exactly 0.9.0; no Tutor file edited.

- Landing rules (unchanged from 0.9.1): after wp-login with no redirect_to, or with redirect_to =
  Tutor's dashboard home, staff (course instructor, or administrator with private access, in Tutor's
  instructor view, with a published mapped chapter they may review) go to the Class overview. An
  explicit redirect_to (wp-admin or any other page) is kept. Never for failed, AJAX, REST, interim or
  reauth logins; a failing lookup keeps Tutor's default. The WordPress admin bar stays. Tutor's
  dashboard home (GET/HEAD) redirects the same staff to the Class overview, guarded by the transient
  `tq_land_<user id>` (15 seconds).
- Escape hatch: `/dashboard/?tq_tutor_home=1` shows Tutor's instructor Home (with Tutor's statistics)
  once, inside the staff shell, with no redirect and without setting the guard. "Tutor statistics", a
  small link at the end of Course tools, opens it and is marked current there. Any other value of the
  argument redirects as usual.
- Logout: `wp_logout` deletes the user's `tq_land_` transient, so the next login lands on the Class
  overview again at once.
- Learner menu: Tutor Pro's "Notes" item (kept since 0.8.2 as an unknown item) now sits right after
  Tool Vault (after Courses when there is no Tool Vault). Its key is not known without the Pro source:
  `MenuRules::NOTES_KEYS` (notes, my-notes, note, tutor-notes), else the first item titled "Notes".
  Without a Notes item the learner menu is byte-identical to 0.9.0.
- Course tools toggle: a real button (Enter and Space), `aria-controls` points at the list, the
  chevron turns when open (no motion with reduced motion), open/closed kept in this browser only
  (localStorage `tq-ts-tools`).
- Pro pages with unknown markup: only the chrome (header, sidebar, phone bar) is replaced; nothing
  inside Tutor's content column is moved or rewritten.
- Restyle: Tutor's focus rings stay visible; Tutor's tab fills (`--tutor-tab-l3*`,
  `--tutor-tab-sidebar-l2/l4-active`) become our light teal #eefbf9, so brand text on the active tab
  is 4.5:1 or more.

Teacher menu (chapter view and Tutor's instructor pages):

| Group | Entry | Where it goes |
| --- | --- | --- |
| Classroom | Class overview | first mapped chapter, `?tq_view=teacher#tq-teacher` |
| Classroom | My learners | Soon |
| Assessment | Activities, My projects | `#tq-t-activities`, `#tq-t-projects` (My projects Soon without stages) |
| Assessment | Examinations, Thinking badges | Soon |
| Communication | Messages, Progress reports | Soon |
| Communication | Discussions, Announcements | Tutor's own menu URLs |
| Communication | Live Classes | Tutor Pro Zoom / Google Meet item URL, else Soon |
| Course tools | Courses, Quiz Attempts, Assignments, Certificate, Analytics, other Pro items | Tutor's own URLs, Tutor's order |
| Course tools | Tutor statistics | `/dashboard/?tq_tutor_home=1` |
| Account | Profile, Settings, Switch to learner view, Log out | Tutor's account URLs; the switch posts to Tutor's `tutor_switch_profile` |

Not listed: Tutor's Home, the 0.9.0 "Thinking Quest" item, course and bundle builders, Withdraw,
Become an instructor, Reviews, Billing (their pages still work by URL). Phone bar: Class overview,
Activities, Discussions, Courses, More.

Restyled pages (allow-list, light mode only): my-courses, quiz-attempts, announcements, discussions,
account (Profile, Settings), assignments, certificate, analytics, zoom, google-meet, my-bundles,
bundles. Not restyled: Tutor's Home (also through the escape hatch), builders, any other page.

### Look fixes and the Turn off confirm page (0.17.1)

Brief (pasted, not in the repo). No migration (schema 22). No answer, question text, access rule or stored data
changed; no Tutor file edited.

- Activity screens, `work.css` only (block "0.17.1 look fixes" at the end): the `.tq-work.tq-work p` reset outranked
  the old spacing rules of the launch text, "Position from START" and the yellow help text, so they are restated with
  more weight (8 to 12 px, as elsewhere). The arrow of a launch link gets 8px before it (the link is a flex box, so
  the space in the arrow text was dropped). The run checkbox gets 10px after it (its label is display:block, so the
  flex gap never applied) and its missing-work outline sits 2px out. On a phone (container up to 670px) the
  "View test N" cell and button lose their side padding and the button is as wide as its text, at the left.
- Classrooms screen: "Turn off" in the On box still posts to `tq_cr_switch` with on=0 (same nonce, `guard()`), but
  without the new `confirmed=1` field the handler only redirects to `view=access_off` and changes nothing. That page
  (administrators only, like the whole screen) says every instructor of the course sees all learners again and that
  classroom topics and live classes, with their join links, become visible to the whole course; "Turn off" posts
  on=0 with confirmed=1, "Keep it on" goes back to the overview. Already off = a short line, no form.
- Rollback: install the 0.17.0 zip. Nothing stored changes; "Turn off" is one click again.

### Teachers see only their own classrooms (0.17.0)

Brief (pasted, not in the repo) plus Part C of the handoff. Migration 22 (schema 22). Switch off (the default) =
0.15.0 screens and access for teachers and learners.

- ONE rule, ONE place: `AccessService::learner_scope( course )` = 'all' (switch off, or an administrator with
  tq_view_private_records) or the learner ids placed in the non-archived classrooms the current user leads
  (`Access/ClassScope`, per-request cache, invalidated by `ClassScope::bump()` on every classroom write). Around it:
  `limited()`, `in_scope()`, `scope_ids()`, `view_ids()` (plus the "My classrooms" choice, checked again on every
  request), `teachers_of()` (notification recipients: every instructor with the switch off, else the classroom's
  teacher while still an approved instructor), `may_see_learner()` (other users). A learner's own records are never
  limited. With the switch on a refused learner, thread, file, exam attempt, report, session or post answers 404 like
  a missing one (403 as before with the switch off).
- Routes through it: review overview / cards / learner / queue / review; files; messages (inbox, counts, thread,
  send, start); discussions (list, counts, reply, moderate); live classes (list, plan, edit, cancel, Home card);
  badges (grid, roster, award, revoke); examinations (list, learner, marking, marks, summary); reports (list, one,
  summary); notifications (page and the bell count hide notes about learners the reader may no longer see and mark
  them read; never deleted). The full use list with outcomes is in the 0.17.0 report.
- Teacher bar (`Frontend/Teacher/ClassroomBar`): one classroom = name · time · N learners; several = "My classrooms"
  form (admin-post `tq_classroom_choice`, nonce; user meta `tq_classroom_choice` = course => classroom, ignored when
  no longer valid); none = "You have no assigned classroom yet.". Learner Home: "Your class" card (switch on only).
- `Integration/ClassroomInfo::for_learner( learner, course )`: documented read-only function for the parent part
  (classroom, teacher ('' = needs teacher), weekly time, next session without a join link). Nothing calls it yet; the
  Robotics plugin is not touched.
- `Integration/TutorGuard` (Tutor files not edited): for a limited teacher, Tutor's front pages students,
  my-students, quiz-attempts, assignments, question-answer, discussions, analytics, gradebook, reports and "Tutor
  statistics", and wp-admin pages tutor-students, tutor_quiz_attempts, question_answer, tutor(-)analytics,
  tutor(-)assignments, tutor(-)gradebook, tutor(-)report redirect to the Class overview with a short message; the
  menu entries are hidden. Still reachable on Tutor 4.2.5 (NOT limited, reported): Tutor AJAX actions
  (Q&A: tutor_qna_create_update, tutor_qna_update, tutor_qna_single_action, tutor_qna_bulk_action,
  tutor_q_and_a_load_more, tutor_qna_load_replies, tutor_delete_dashboard_question; quiz: review_quiz_answer,
  tutor_review_quiz_answers, tutor_instructor_feedback, tutor_quiz_details, tutor_attempt_delete,
  tutor_quiz_attempts_bulk_action, tutor_quiz_attempts_count; tutor_student_bulk_action), Tutor REST tutor/v1
  (quiz-attempt-details/{quiz} lists every attempt for a user with course access), Announcements and My Courses
  (kept). Classrooms do not make Tutor private.
- Choices (where the brief and handoff left one):
  - The switch is a row in `tq_class_access` (history rows access_on / access_off in the classroom history).
  - Administrators without tq_view_private_records are limited like teachers on teacher screens (they lead no
    classroom, so they see nobody there); the Classrooms admin screen still lists every learner for them.
  - Whole-course topics and live classes stay readable by the whole course; with the switch on only administrators
    with private access change them. A limited teacher does not see whole-course topics or replies written by
    learners outside their classrooms (learners still see them, as before).
  - A teacher's new topic or live class goes to the asked classroom if they lead it, else their "My classrooms"
    choice, else their first classroom; a teacher without a classroom cannot post or plan (read only). A learner
    without a classroom posts a whole-course topic that administrators moderate.
  - Notifications on a move or teacher change only while the switch is on, in-app only, with no learner name (they
    stay readable after the teacher loses the learner). Two notes about the same classroom within one minute are
    kept once (existing repeat guard).
  - The Home card only while the switch is on. The open reviews of learners without a classroom are always listed
    for administrators on the Classrooms screen.
- Rollback: install the 0.16.0 zip. Schema stays 22; 0.16.0 ignores the new table and columns (they stay, with
  their rows). GOING BACK FROM 0.17.0 TO 0.16.0 MAKES INSTRUCTORS SEE THE WHOLE COURSE AGAIN, and classroom live
  classes and topics become visible to the whole course (checked: `tests/Browser/v0170/rb0160_body.php`, 10 of 10).

### Classrooms and placements (0.16.0)

Brief (pasted, not in the repo) plus Part C of the handoff. Migration 21 (schema 21). Nothing changes for teachers
or learners: every course instructor still sees the whole course (the screen says so). 0.17.0 adds the switch.

- Tables (InnoDB): `tq_classrooms` (course, name unique in the course, teacher NULL, state draft / ready / paused /
  archived, rotation order, weekday 1-7 / start / end NULL, version, created by / at, updated at),
  `tq_placements` (one row per course and learner, index on classroom), `tq_classroom_events` (operation id, type,
  actor, course, classroom, learner, old / new classroom and teacher, reason; UNIQUE operation + type + learner; no
  message text, no links). Active, Full and Needs teacher are derived, never stored. The migration places nobody.
- `Domain/PlacementRules` (pure): target = min( floor(count / 5), rotation order, id ) over classrooms that are
  ready, not paused, staffed and below 25; learners in enrolment time order, then id; overflow stays unassigned.
- `Domain/ClassroomService`: every write checks tq_manage and the nonce `tq_classrooms`, takes GET_LOCK per course,
  then one transaction: classrooms FOR UPDATE in id order, enrolment check, preview token (every classroom id and
  version of the course) compared, enrolment / teacher / state / seats checked again, placement + event written.
  Any failure rolls back. The same operation id twice = one effect ("already saved").
- Enrolment check on every screen load and every write: a placement whose learner is no longer enrolled is closed
  (seat freed, `enrolment_ended` event, work untouched); a returning learner goes through Unassigned.
- `Admin/ClassroomsPage` (Thinking Quest → Classrooms, tq_manage): see RELEASE.md. Names appear on this screen only.
- Choices (where the brief and handoff left one):
  - Learner = completed Tutor enrolment, minus Tutor's instructors of the course, site administrators and accounts
    whose role name contains "parent". Enrolment time = the earliest completed enrolment record.
  - Teacher who may lead = an approved Tutor instructor of the course whose account exists.
  - One preview token for the whole course: any change in any classroom makes a preview (rounds, exception, move)
    stale; the administrator makes a new one.
  - Rounds preview lists the learners without a seat and confirms only the placed ones; the named exception is all
    or nothing ("VR 02 has 2 seats left. You selected 3 learners. ...").
  - An emptied classroom without a teacher goes back to Draft; a classroom with learners cannot go back to Draft
    (Pause new placements instead). Edit does not change the teacher (own screen).
  - Archived names stay used in the course. The history shows the last 20 changes.
  - "Manage classrooms" sits beside the Chapter 1 mapping on the Thinking Quest page (not on Tutor's course page).
  - Add teacher = links to WordPress users and Tutor instructors in a new tab (the form stays); no invitation, no e-mail.
  - Weekly time is plain text for people (day, HH:MM, "Kigali time"), no time-zone conversion; the overlap warning
    needs a day, a start and an end on both classrooms and never blocks. No meeting link on a classroom.
  - No notification in 0.16.0.
- Rollback: install the 0.15.0 zip. Schema stays 21; 0.15.0 ignores the three tables (they stay, with their rows);
  learners and teachers work as before (checked: `tests/Browser/v0160/rb0150_body.php`, 8 of 8).

### Activity corrections (0.15.0)

Brief (pasted, not in the repo) with the combined developer handoff Parts A and B (kept outside the repo; Part C
not started). Migration 20, schema 20. Setting off: Home, menus and page chrome exactly 0.14.2 (6 of 6 pages
identical); the activity screens change in both settings (20 lesson pages: the only difference is the new
activity strings in the page config).

- Content: `content/chapter-01/v4.php` = version 3 with five question texts changed (Activity 1 "where" label and
  follow-up, Activity 2 Predict prompt and Test question, Activity 3 follow-up). `v3.php` unchanged. Option ids, programs, the 750 mm
  start and stored answers unchanged. Migration `Migration020ActivitiesV4` (see Database schema above). Work
  sends `activity_versions` (older version 3-shape versions by id) beside `activity_content`, and review cards carry
  `content_version_id`, so a version 3 item or submission is drawn with its own questions
  (`App.prototype.act3Content`). No code compares `version_no` with 3.
- Robot marker: `assets/img/robot-marker.svg` (front facing up) or Settings > "Robot picture" (administrators only,
  Media Library, PNG or WebP, attachment id, Remove; audit `robot_picture_changed`). `Settings::robot_picture_url()`
  falls back to the drawing when none is set or the file is gone. `act3Marker()` draws it everywhere (image +
  white front pointer with a navy outline, rotated by the heading only). Teacher maps keep the old arrow.
- Blocks: "Blocks you'll use" above Practice (Drive and Turn both blue, a yellow "when started" hat).
- Practice: Activity 1 forward/reverse 100-600 mm, every try from START. Activity 3 distance 100-400 mm, Turn
  left / Drive forward / Turn right / Reset, trail with arrowheads (offset when retraced), the latest curved turn
  arrow per spot, numbered moves list, eight-point compass, position (north/south first, quadrant) and facing in
  a polite live region, Try it box; reduced motion shows the final picture at once. Activity 3 practice can
  reproduce the assessed program (the brief accepts this).
- Layout: Predict opens with the VEXcode VR instruction; Test my prediction and Check my understanding open with
  the shared launch panel ("Open Castle Crasher in VEXcode VR", one button, noopener). Activity 2 Check shows the
  east-facing start.
- Activity 2: matching is derived (`ActivityV3Rules` in PHP, `turnResults` in activity3.js, shared cases
  `tests/Unit/turn-cases.json`): Matched / Not matched / Waiting with text and icon, "N of 3" count; the old manual
  match answer is kept as stored and never used, a new one is ignored; `ActivityV3Validator` no longer requires
  it for turns (drive and grid still do). Prediction lock on the server (`WorkController::keep_turns`) and on the
  screen ("Your first prediction is kept so you can compare."): once any observation is saved the filled
  predictions and reasons stay; empty ones can still be filled; they open again when the teacher asks for changes
  on Predict. Teacher review shows the derived table.
- Missing work: `.tq-a3n` notice (amber, heading focused, count, list in learning order, one button per field,
  compact reminder, "Go to next missing answer", "Ready to submit" + "Return to Submit activity"); server 422
  fields use the same notice. Activities 1 and 3: Next never blocks, Submit checks everything. Activity 2: Next
  is never disabled.
- Submit and Home: with Home on (not in the demo), after the server's 200 the page goes to the menu's Home address
  + `tq_course`/`tq_chapter` with `location.replace`; sessionStorage `tq-submitted` {key, submission id, chapter}
  gives one message on Home, worded from the real statuses. Offline and sign-in problems keep their 0.14.2
  messages; other failures say "We couldn't send your activity. Please try again." and resend with the same
  request id. Home: "N of 3 submitted · N of 3 verified", SUBMITTED pill "Awaiting teacher", project card states
  (changes requested + step link `?tq_step=`, waiting, continue Activity N, Open My Project); Home refreshes on
  focus (30 s minimum).
- Choices (where the brief left one): Activity 2 reflection question unchanged (Part B keeps it); Activity 3
  observation labels unchanged; "changes requested" is not counted as submitted; the step link uses
  `?tq_step=`; the Compare sub-screen has no launch panel; diagonal compass names in English; Activity 1 examples
  separated by a gap; an empty Activity 2 Next with two things missing says "2 things to finish before you
  continue" (one missing: "One more step before you continue"); Activity 3 distance labels show only on segments
  of 90 px or more (the moves list always has the distance).
- Rollback: install the 0.14.2 zip. Schema stays 20 (0.14.2 does nothing at 20), version 4 stays the chapter's
  activity version (same shape), pins and answers are kept; under 0.14.2 version 3 items show the version 4
  wording and Activity 2 needs the manual match again for new submits (checked: `tests/Browser/t080/rb0142_body.php`,
  15 of 15).

### One font (0.14.2)

Brief (pasted, not in the repo). No migration (schema 19). Setting off = exactly 0.14.1 (20 of 20 pages identical).

- Font files: `assets/fonts/nunito-latin-wght-normal.woff2` and `nunito-latin-ext-wght-normal.woff2`, unchanged from
  the npm package `@fontsource-variable/nunito` 6.0.2 (OFL-1.1); licence text `assets/fonts/OFL-Nunito.txt` (.txt
  because the release zip drops *.md). Family name "TQ Nunito", weights 200-1000, `font-display: swap`, the
  package's unicode ranges. No request to Google or any other host.
- `assets/src/styles/fonts.css`: the two @font-face rules; `--tq-font: "TQ Nunito", Nunito, system-ui,
  -apple-system, "Segoe UI", Roboto, Arial, sans-serif` plus `--tutor-font-family-body`, `--tutor-font-family-heading`
  and `--tutor-toast-font` set to it, only under the shell's body classes `tq-ws-shell` (lesson shell, staff preview,
  teacher workspace, staff Tutor pages), `tq-ws-dash` (Home learner on a lesson page) and `tq-dash-learner` (learner
  Tutor pages, Student demo); and one rule `font-family: var(--tq-font) !important` on every element under those
  classes except program code (`code`, `pre`, `kbd`, `samp`, `.tq-ex__block`, `.tq-test-panel__output`), Tutor's
  icon font (`tutor-icon-*`, which uses !important itself), dashicons and the WordPress toolbar. Only the family
  changes.
- `Frontend\Fonts`: `enqueue()` (ChapterShortcode while the setting is on; TutorDashboard on staff, learner and
  demo pages), `inline()` when a page prints its styles inline (lesson page not recognised early enough, dashboard
  Home fallback) with `../../fonts/` made absolute, like the `../../img/` replacement.
- `dashboard.css`, `lesson-shell.css`, `staff.css` (shell only): their Nunito lists now read
  `var(--tq-font, <the same list>)`. `work.css` and `workspace.css` also load with the setting off, so their Inter,
  "Segoe UI" and system lists stay for the setting-off pages; inside the shell fonts.css overrides them.

### Class overview fixes (0.14.1)

Brief (pasted, not in the repo). No migration (schema 19). Only while "New Home dashboard" is on; setting off =
exactly 0.14.0 (20 of 20 pages identical).

- "Badges awarded" (Chapter progress): the overview response (`GET /chapters/{id}/teacher/overview`) gains
  `badges` = learners of the My learners roster (enrolled, not staff, `BadgeService::learners()`) with at least
  one active, not revoked, badge in the chapter (`BadgeRules::badged_count()`, via `BadgeService::badged_count()`).
  It is sent only while badges are on (`BadgeState::active()`); `review.js` draws a normal bar when `badges` is a
  number and keeps "Soon" otherwise. Denominator = the overview's learner count, as for the other bars.
- Ring "Eligible": when the chapter has an examination (`ExamState::active()` and `ExamService::exists()`),
  `meeting` = roster learners with `ProgressionRules::eligible()` (9 steps + 7 stages verified + a passed,
  released attempt; `ProgressionRules::eligible_count()` via `ExamService::eligible_count()`), the same rule as
  Progression in My learners and Progress reports. Without an examination (or below schema 18) `meeting` keeps
  the 0.9.0 count (all activities verified). "Activities verified" keeps its own count.
- Counting sends nothing and writes nothing. No new strings.

### Progress reports (0.14.0)

Brief (local, not in the repo): `briefs/0.13.0-exam-0.14.0-reports.txt`. Built in one step; where a choice was
open, the simplest option that keeps the rules was taken:

- On only when "New Home dashboard" is on AND schema 19 (`ReportService::active()`, `ReportState`); setting off =
  exactly 0.13.0 (REST 404; schema below 19: 503; guest 401; 20 of 20 setting-off pages identical). Menu
  "Progress reports" keeps its place and shows "Soon" while off.
- Who: reviewers of the chapter only (the My learners rule, `BadgeService::can_teach()`); a learner or an
  instructor of another course gets 403; an administrator without the review right too. Learners listed =
  the My learners roster (enrolled, not staff); any other learner id = 404. Staff preview and Student demo get
  no reports.
- List (#tq-t-reports): Verified N/18 (N/16 without an examination), Level-Up Challenge = best released total,
  else "Pending" while an attempt waits for marks, else "—"; Badges n/5; Progression; Report button. Search by
  name; sort by name (default) or "Verified (most first)".
- One report (#tq-t-report-N): display name only (no ids, no e-mail); "Chapter 1 · Progress report"; summary
  line (verified, challenge, badges, progression); table Section / Status / Evidence level:
  - status from the item state: verified = Verified, revise = Needs revision, clarify = Needs clarification,
    ready / replied = Waiting, in_progress / not started = Not started; the two written examination rows are
    Verified once any attempt is released, Waiting while one is submitted, Not started otherwise;
  - evidence level = the independence of the earliest active badge award on that project stage (reviews
    store no independence); "—" otherwise, activity rows always "—";
  - labels numbered ("Activity 1 · Predict", "Project stage N", "Level-Up Challenge · Written answer N").
- History: reviews (verified / clarify / revise / reopened) and badge awards and revokes, oldest first.
  Teacher notes: the latest non-empty review comment per section and the active badge explanations.
- Report summary: textarea, plain text, tags stripped, 0 to 2000 characters (over 2000 refused with 400
  `tq_invalid`, never cut), saved when leaving the box and with Save; last save wins (one row per learner,
  course and chapter, INSERT … ON DUPLICATE KEY UPDATE, time from `Tables::now()`); audit
  `report_summary_saved` (ids only); no notification.
- Print / Save PDF: `window.print()` with a print stylesheet (`assets/src/styles/reports.css`): only the
  report prints (its ancestors are marked `.tq-rp-path`, everything else hidden), white, A4 with 15 mm margins,
  buttons hidden, the summary printed as text, rows not split.
- Links: Report column in My learners, "Progress report" on the learner view.
- REST (namespace v1): GET `/chapters/{id}/reports`, GET `/chapters/{id}/reports/{learner}`, PUT
  `/chapters/{id}/reports/{learner}/summary`.
- Files: `Migration019ReportNotes`, `ReportNotesRepository`, `ReportRules` (pure), `ReportService`,
  `ReportState`, `ReportController`, `ReportStrings`, `assets/src/learner/reports.js`,
  `assets/src/styles/reports.css`; `AwardRepository::for_learner_chapter()` added.

### Chapter examination (0.13.0)

Brief (local, not in the repo): `briefs/0.13.0-exam-0.14.0-reports.txt`. Built in one step; where a choice was
open, the simplest option that keeps the rules was taken:

- On only when "New Home dashboard" is on AND schema 18 (`ExamService::active()`, `ExamState`); setting off =
  exactly 0.12.0 (REST 404; schema below 18: 503; guest 401; 20 of 20 setting-off pages identical).
- Questions: the newest STORED version of the chapter on the Private content page
  (`PrivateContentRepository::newest_stored_id()` / `stored_content()`), read on the server only; a file
  without 10 slots x 3 versions (`ExamContent::slots()`) = "Coming soon". Each attempt keeps its version
  (`private_version_id`); a newer upload changes only new attempts. Delete all private content is still
  refused while an attempt uses a stored version (the 0.10.0 `USED_BY` rule).
- The learner view of a question is built by `ExamContent::learner_question()` from a whitelist (q, kind,
  pts, stem, options, blocks); the correct option, reason, criteria and model answer (`TEACHER_KEYS`) are
  read only by `ExamContent::teacher_view()`, whose only caller is the marking screen
  (`ExamService::marking()`: reviewer of the course, not the learner themself). Teacher strings
  (`ExamStrings::teacher()`) reach the page only for users who may review the chapter.
- Lock: the 9 activity steps and 7 project stages verified (`ProgressionRules::practical_done()`); the page
  says how many are still to be verified. Begin (`POST /me/exam/begin`, request id checked) creates the
  attempt under a MySQL named lock per learner and chapter, or returns the open one (a draft, or a submitted
  attempt waiting for marks): one open attempt at a time. Versions: one random version per question
  (`variants`, 10 digits 0-2).
- Answers: option number or plain text up to 1500 characters, saved as a draft (2 s after a change, on
  leaving a field, Save draft, and when the page is left); leave and return keeps them; the intro shows first
  with "Continue your challenge". Submit needs every answer (422 `tq_unanswered` with the slots; the page lists
  them and moves focus to the first) and a confirmation; it marks the choice questions (`auto_points`) and
  locks the answers (409 afterwards). A second submit = 409.
- Teacher: bell item `exam_submitted` to the course instructors (link to the marking screen); ASSESSMENT >
  Examinations (#tq-t-exams): every enrolled learner with Locked / Ready / In progress / Waiting for marks /
  Released, waiting first (oldest first), attempts, Progression; Mark / Open links. Marking screen
  (#tq-t-exam-N): the choice answers with the learner's option, the correct option, the points and the reason;
  each written answer with the model answer, 3 criteria (select 0-5, default "–") and a comment (up to 1000
  characters); live final and "benchmark met / below". Save as draft keeps marks and comments unseen by the
  learner; Release needs 3 marks and a comment for each written answer (refused otherwise), asks for
  confirmation and is final (a second Release returns the same result; changing a released result = 409).
  Class overview: Examinations card, "Exams · N waiting" chip in Needs my attention, "Exams marked" bar,
  an Examination row on the learner view.
- Learner result: "waiting for marks" with their own answers read-only; after release the total, automatic
  and written parts, the teacher's comments, Correct / Not correct per choice question (never the correct
  option), marks per written answer; earlier attempts open read-only. Pass = 70 of 100. Below 70: Take Another
  Challenge (a new attempt with new random versions); after a pass no further attempt. "Go to Level 2" stays
  disabled ("Chapter 2 is being prepared"). Bell item `exam_released` to the learner.
- Progress: once the chapter has an examination, N of 18 (the two written items count as verified when any
  attempt is released, so a retry draft does not lower it); below schema 18 or setting off = N of 16 as in
  0.12.0. Eligibility "Ready for Chapter 2" = practical work verified + a passed released result: Home card
  and hero line, My learners Progression column, Examinations list. Chapter 2 is not opened.
- Home: Examination card states Coming soon / Locked / Ready / In progress (hero "Continue your challenge") /
  Waiting for marks / Passed or Result; the chapter home row opens #tq-exam. Menu: Examination (learner, only
  while on), Examinations (teacher, "Soon" while off).
- Student demo and staff preview: the intro with Begin disabled and a note; nothing is sent.
- REST (namespace v1): GET `/me/exam?chapter_id=`, POST `/me/exam/begin`, GET `/me/exam/attempts/{id}`, PUT
  `/me/exam/attempts/{id}/answers`, POST `/me/exam/attempts/{id}/submit`, GET `/chapters/{id}/exams`, GET
  `/chapters/{id}/exams/learners/{learner}`, GET `/exam-attempts/{id}`, POST `/exam-attempts/{id}/marks`.
  Audit `exam_begun`, `exam_submitted`, `exam_released` (ids only). E-mail copies off by default (Settings).

### Thinking badges and My learners (0.12.0)

Brief (local, not in the repo): `briefs/0.12.0-badges-my-learners.txt`. Built in one step; where a choice was
open, the simplest option that keeps the rules was taken:

- On only when "New Home dashboard" is on AND schema 17 (`BadgeService::active()`, `BadgeState`); setting off =
  exactly 0.11.0 (REST 404; schema below 17: 503; guest 401). Progress, gates and locks are not touched: a
  badge never opens or closes a step, project or exam.
- Five badges per chapter (`BadgeRules::KEYS`): Strategic Planner, Algorithm Architect, Evidence Detective,
  Problem Solver, Reflective Thinker. Simple SVG diamonds (`BadgeArt`, one colour each); 48 px in lists (grid,
  award panel, badge picker, Home hero), 96 px on My badges, 72 px on the celebration card; every diamond that
  stands alone has an accessible name ("Strategic Planner badge, earned 2 January 2027", "... not yet");
  decorative copies (grid column heads, history row) are hidden from screen readers.
- Table `tq_awards` (migration 17): learner, course, chapter, badge, independence, evidence (type, item id,
  stage key), explanation (<= 500), awarded_by/at, `request_id` (UNIQUE), `seen_at`, revoked_at/by/reason.
  One ACTIVE award per learner, chapter and badge, enforced in code (`AwardRepository::award()` under a MySQL
  named lock per learner/chapter/badge; a revoked award does not count). The same request id returns the first
  award once; an id reused by another teacher, learner or chapter is refused.
- Evidence: a VERIFIED project stage of that learner from the badge's list (planner stage 1/2/3, architect
  3/4/6, detective 5, solver 5/6, reflective 7); the award panel lists only those, and shows the stage
  read-only on the right (the review-by-task card). Independence: Independent / After guiding questions;
  "Direct assistance: needs more evidence" is a note, not an option. Explanation 20..500 characters, plain
  text, checked in the browser and on the server (over 500 refused with 400).
- Who: award, grid and My learners follow the review rule (course instructor, administrator with private
  access; an administrator's opening is logged); a learner or another course's instructor gets 403. Revoke
  needs a reason (<= 300) and is allowed to the awarding teacher or an administrator with private access
  (others 403; someone who cannot review the learner 404; already revoked 409).
- Teacher-only texts ("Look for", evidence list) live in `BadgeStrings::teacher()` and reach the page only
  for users who may review the chapter; learner payloads (`GET /me/badges`) carry id, badge, chapter,
  position, date, explanation and seen only.
- Teacher screens: ASSESSMENT > Thinking badges (#tq-t-badges): grid learners x badges (sticky learner
  column, the table scrolls in its own box on phones); an empty slot opens the award panel, an earned slot
  the details (who, when, independence, evidence, explanation) with Revoke when allowed. "Award a badge" on
  the learner view (#tq-learner-N) opens a badge picker. CLASSROOM > My learners (#tq-t-learners) replaces the
  dead "View class roster" link; the Class overview "Learners" card links there. Columns: name with initial,
  N of 16 steps verified, activities /3, stages /7, waiting steps (ready + replied), unread messages (only
  when messages are on), badges /5, last activity (latest saved place or submission). Search by name, sort by
  name (default) or waiting; a row opens the learner view. No marks, no e-mails.
- Learner: My badges (#tq-badges, menu item no longer "Soon"): the chapter's 5 slots ("You earned" + date +
  "Your teacher wrote", or "Not yet"), then "My history" for chapters 1..6 of the programme by position
  ("N of 5 earned" or "Not started"; started = any saved item in that chapter). Home hero: earned diamonds of
  the current chapter after the progress bar, linking to My badges. Celebration card ("You earned the X
  badge!", Great!, See my badges) for unseen awards, on Home (server-rendered) and on any chapter screen;
  the button marks them seen (`POST /me/badges/seen`); animation only without prefers-reduced-motion. No
  points, ranking or leaderboard anywhere.
- Notifications: `badge_awarded` to the learner on a new award only (title "You earned the X badge!", body the
  chapter title, link to My badges), not coalesced; e-mail copy checkbox off by default; revoke sends nothing;
  the migration sends nothing. Audit `badge_awarded` / `badge_revoked`, ids only.
- Staff preview and Student demo: My badges shows a read-only sample with 2 earned badges and sends no
  request; the preview Home shows 2 sample diamonds and no celebration.
- REST (namespace v1): GET `/chapters/{id}/badges`, GET `/chapters/{id}/learners`, POST
  `/learners/{id}/awards` (request_id idempotent; 201 new, 200 existing), POST `/awards/{id}/revoke`, GET
  `/me/badges`, POST `/me/badges/seen`.
- Learners in the grid and My learners: enrolled users of the course without its instructors, administrators
  and the current user (the 0.10.0 live-class rule).

### Messages and class discussions (0.11.0)

Brief (local, not in the repo): `briefs/0.11.0-messages-discussions.txt`. Built in one step; the simplest
option that keeps the rules was taken each time:

- On only when "New Home dashboard" is on AND schema 16 (`MessageService::active()`, `CommsState`); setting
  off = exactly 0.10.0 (REST 404; schema below 16: 503; guest 401).
- Our own tables, not Tutor's Q&A (`tq_threads`, `tq_messages`, `tq_thread_reads`, `tq_posts`,
  `tq_post_replies`). Tutor Q&A stays under Course tools for teachers; nothing is copied from it.
- One conversation per learner and context (UNIQUE key): an activity step (item + predict/test/check), a
  project stage (item), or a general one per course (REST only, no screen opens it yet).
- Who reads a conversation: its learner while enrolled, the course's instructors and administrators with
  private access (the review rule); an administrator's opening is logged (ids only). Anyone else 403; a
  missing conversation 404. Teacher inbox (`GET /me/threads?as=teacher`) 403 without a managed course.
- Plain text only (`wp_kses` with no tags), limits checked on the server in characters: message 2000, post
  2000, title 120, reply 1000. Each message carries a request id (8-40 letters, digits, hyphens): the same id
  returns the first message once; an id used in another conversation or by another sender is refused.
- Unread counts only messages from the other side; sending marks the conversation read for the sender.
  No counter for assessment comments.
- Notifications: `message_new` (teacher to learner "Your teacher replied"; learner to the course instructors
  and other teacher senders "New message from <name>"), `post_waiting` (instructors), `post_approved`
  (author), `post_reply` (author and earlier repliers). At most one unread item per person per conversation
  or post. The body names the work ("Activity 2 · Predict", "Project stage 3") or the post title, never the
  message text. Opening a conversation marks its bell items read. E-mail copies: four new checkboxes, off.
- Learner: "Ask your teacher" on each activity step and project stage (side panel, `role=dialog`,
  `aria-modal`, Esc, focus trap, focus back), step badge with the unread count; Messages screen (#tq-messages,
  #tq-msg-N) as a tree chapter > My activities / My project > work > step, unread first, excerpt, "Go to my
  work" (opens the exact step). Menu: Messages (was "Soon") with a count; Discussions (#tq-discussions)
  replaces the Tutor Q&A link in the learner menu and the lesson shell. Home hero line "You have N new
  messages" when N > 0.
- Teacher: COMMUNICATION > Messages (#tq-t-messages, #tq-t-msg-N): inbox of mapped courses, unread first,
  filters by learner and by activity/stage; chat on the left, the learner's work read-only on the right
  (only for conversations in the open chapter; others link to their chapter). "Message" on each step review
  opens the same side panel; the chat draft is separate from the review comment, and an unsent chat draft
  stops the review save with "Send or clear your message first." Discussions (#tq-t-discussions): Waiting /
  Published / Hidden tabs (arrow keys), Approve, Hide, Unhide, Hide reply; teachers' own posts are published
  at once. Class overview gets Messages and Discussions cards.
- Discussions: learners see the approved posts of courses they can read plus their own waiting post
  ("Waiting for your teacher"); replies only on approved posts (learner 403, teacher 409) and shown at once;
  hidden replies stay visible to teachers marked Hidden; newest 100 posts.
- Drafts live in memory only (never in the browser's storage); an open conversation is polled every 30 s
  while the tab is visible (no push).
- Staff preview and Student demo: learner screens are read-only with sample empty states and send no request.
- Audit: `message_sent`, `post_created`, `post_approve|hide|unhide`, `reply_hidden`, ids only.
- REST (namespace v1): GET `/me/threads`, GET `/me/comms`, GET `/me/comms/chapter/{id}`, POST `/threads`,
  GET `/threads/{id}` (pages of 50, `?before=`), POST `/threads/{id}/messages`, POST `/threads/{id}/read`,
  GET/POST `/courses/{id}/posts`, POST `/posts/{id}/replies`, POST `/posts/{id}/approve|hide|unhide`,
  POST `/replies/{id}/hide`.

### Live classes and notifications (0.10.0)

Owner decision 2026-12-31: live classes run on our own table. The teacher pastes a Google Meet link; we
never call Google's API and never use Tutor Pro's Google Meet create/delete code. Briefs (local, not in
the repo): `briefs/0.10.0-live-classes-step-a.txt`, `0.10.0-fast-track.txt`, `0.10.0-finish.txt`.

- On only when "New Home dashboard" is on AND schema 15 (`LiveService::active()`); setting off = exactly
  0.9.3 (no bell, no menu item, no routes: REST answers 404; schema below 15: 503).
- Migration 15: `tq_sessions` (one planned class; times in UTC; rows never deleted, a cancelled class keeps
  its row with status `cancelled`) and `tq_notifications` (one in-app notification for one user). Tutor
  Pro's notifications table is not used.
- Teacher screen `#tq-t-live` (Classroom group): course select (mapped, published chapters), Plan a live
  class form (title, date, start time in the site time zone, length 30/45/60/90/other 15-240 minutes, Meet
  link `https://meet.google.com/abc-defg-hij` only, optional note), Edit, Cancel class. Writes: course
  instructors and administrators with private access (same rule as reviews).
- Learner screen `#tq-live` and menu item Live Classes (replaces Tutor Pro's zoom / google-meet item while
  on); Home "Next class" card for 14 days ahead. Join: a link to the Meet URL, `target=_blank
  rel=noopener`, from 10 minutes before the start (`SessionRules::EARLY = 600`) until start + length;
  otherwise "Opens at HH:MM" (not focusable) or "Finished".
- Notifications: learners only (never teachers or administrators), at most one per user, type and class
  within the same minute; types planned, changed, cancelled, today. Bell in every slim bar (Home and Tutor
  pages, lesson shell, teacher workspace, Student demo): 20 per page, Show more, Mark all as read, Esc
  closes from anywhere and returns focus. While a lesson screen is open, the bell in the covered shell bar
  is out of the Tab order (`syncFocus()` in bell.js). E-mail copy per type, off by default
  (`Settings::notify_email()`), sent with `wp_mail()`; no learner text logged.
- Day-of reminder: one WP-Cron event per class (`tq_live_reminder`, arg: id) at 07:00 site time on the day
  (at once when planned on its own day); `reminded_at` is claimed atomically so it goes once; moving a
  class clears it.
- Tutor Calendar: `Integration\MeetMirror` writes a `tutor-google-meet` post (parent = course, Tutor Pro's
  four meta keys, our `_tq_session_id`) only while Pro's Google Meet add-on is on
  (`TutorAdapter::meet_addon_enabled()`); edit updates it; cancel (or the add-on switched off) deletes it
  with `wp_delete_post( id, true )`. No Google event id, no attendees.
  Checked by the owner's reviewer against Tutor Pro 4.2.5 source: the four meta keys, the JSON fields,
  post_parent = course and post_status publish match EventsModel and Tutor_Calendar::get_calendar_materials.
  0.11.0: the course builder filter touches only Pro's `google_meet_meetings` key.
- REST (namespace v1): GET/POST `/courses/{id}/sessions`, PUT `/sessions/{id}`, POST
  `/sessions/{id}/cancel`, GET `/me/notifications`, POST `/me/notifications/read`; every route has a
  permission callback; guest 401; anything else not allowed or missing 404.
- Live classes form controls, buttons and links use the page font (`font-family: inherit`), so a theme's
  button/link font does not leak in.

### Owner comments (0.9.3)

No migration (schema 14); nothing stored; setting off = exactly 0.9.2; no Tutor file edited; no learner
work, upload, review or saved place moved or deleted. Learners see only the new Courses page, the wider
content, the restyled Calendar / Discussions / Settings and the missing Notes item.

Who gets what (only while "New Home dashboard" is on):

| User kind | Who | Tutor dashboard in instructor view | Learner view or `?tq_demo=1` |
| --- | --- | --- | --- |
| Reviewer | has a landing: course instructor, or administrator with private access, with a published mapped chapter | staff shell, Class overview landing (as 0.9.1) | Student demo |
| Instructor | approved Tutor instructor, not a site admin, no mapped course | staff shell; Tutor's dashboard home shows the notice page | Student demo (Tutor's own switch only) |
| Learner and anyone else | everyone else | Tutor's own pages (as before) | learner chrome as before |

- Student demo (D1): staff get a "Student demo" button in the slim bar (chapter view and Tutor's
  instructor pages) instead of the Learner / Teacher switch. It opens the landing chapter's learner
  preview (0.8.4, read-only). On Tutor pages the demo is the learner chrome (navy menu, slim bar, kids
  look) and every menu link keeps `?tq_demo=1`; Tutor's own learner view also counts as demo for staff.
  Nothing is stored: a link that loses the flag simply shows the navy teacher shell again, never a light
  page. A one-line note sits under the slim bar ("Student demo: this is what a learner sees. Tutor's own
  pages still use your account." on Tutor pages, "Nothing you type is saved." on the chapter preview),
  and "Back to teacher view" returns to the landing; when Tutor's learner view is on, it first switches
  Tutor back to the instructor view (`tutor_switch_profile`). No Student demo button for the
  instructor kind (no chapter to preview).
- Notice page (D2): an instructor without a mapped course lands on Tutor's dashboard home, which
  shows "You are not assigned to a course yet ..." and "What happens next: once you are assigned,
  reload this page and your Class overview opens here." Class overview opens the notice; Activities,
  My projects and the Soon entries are disabled (no link, not in the Tab order, `aria-disabled`, left
  out of the phone bar, dimmed in the More list); Tutor's items (Courses, Announcements, Discussions,
  Profile, Settings, Log out) work. Once the instructor is assigned, the normal Class overview landing
  returns on the next load.
- Wording (D3, alternative): only the switch and the demo note changed; "My learners", the "Learner"
  column, "View learner", "Waiting for the learner" and the "Learners" card are unchanged.
- Restyle (D4): learner Calendar, Discussions (and Q&A), Account (Profile, Settings) and Courses get
  the body class `tq-dash-restyle` and our tokens (Nunito, teal buttons and links, light surface), for
  Home learners and the demo, light mode only (not in Tutor's dark or high-contrast modes).
- Courses (D5): Tutor's filters `tutor_enrolled_courses_page_tabs` (only "Enrolled Courses"; the tab
  bar is hidden; old tab URLs fall back to Enrolled through Tutor's own fallback; Wishlist and Quiz
  Attempts still open by their own URLs), `tutor_dashboard_course_card_template` (our card template
  `templates/tutor/dashboard/courses/course-card.php`) and, in the demo only,
  `tutor_dashboard_courses_list` (the landing course only). Card: cover (course picture; the castle
  picture only for a course with a Thinking Quest chapter; otherwise a plain navy cover with the
  initials), title, progress bar and "N% complete", "Start" (0%) or "Continue" to the first lesson.
  One card per row on phones, 2 from 768px, 3 from 1280px, 4 from 1920px. In the demo the card shows
  0% and opens the chapter preview.
- Widths (D6): Home learners, the demo and staff pages use the full width next to the menu with 32px
  padding (24px below 1280px, 16px below 700px): Home, Courses, Tutor pages, chapter home, Tool Vault,
  Class overview. Capped at 1600px: the review queue, the step review, the activity and the project
  screens. Home hero from 1600px: the 3:1 picture keeps its own 3:1 box (no crop), at the bottom right
  of the hero, at most as wide as leaves room for a 320px text column and a 68px gap; its left edge
  fades into the navy.
- Notes: Tutor Pro's learner "Notes" item is no longer shown (main menu and phone bar); its page still
  works by URL.


## Tests run

- 0.17.1, outside the repo unless named: `php -l` on every touched PHP file; unit tests 44 suites, 3108 checks (PHP 32
  suites 2421, JS 12 suites 687). Database flow (`tests/Browser/v0171/gen_flow0171.py`: flow0170 plus Phase AC
  before CA10; throwaway MariaDB) 1769 of 1769: acceptance rows 2 (one classroom, one learner: 1/25, 24 open seats,
  the teacher sees that one learner), 16 (cards by activity and the activity queues stay in the chosen classroom),
  18 (two siblings in different classrooms each see only their own) and 20 (enrolment ended with the switch on: seat
  freed, access gone, work kept, back through Unassigned), and the Turn off confirm page (the overview button has no
  confirm field; first click = redirect, nothing changed, no history row; the page text and both buttons; an
  instructor and an expired form are refused; the second click turns it off with one history row and no
  notification; already off = no form); CA10 then runs on the switch turned off this way. Browser (headless Edge):
  the 0.15.0 groups layout, practice, a2 (match table) and notice (missing work) at 1440 and 390 all pass;
  `tests/Browser/v0171/look0171.py` (the six places measured, the confirm page with the keyboard) 18 of 18 at 1440
  and 19 of 19 at 390. On this small PC Edge's GPU process stalls now and then (clicks and screenshots time out
  waiting for a frame while the page itself is stable), so look0171 runs with --disable-gpu, one width per run.
  Pictures in Downloads\tq-0.17.1-pictures (synthetic). Leak checks: 0 NEW.

- 0.17.0, outside the repo unless named: `php -l` on every touched PHP file; unit tests 44 suites, 3108 checks (PHP 32
  suites 2421, JS 12 suites 687). Database flow (`tests/Browser/v0170/gen_flow0170.py`: the whole 0.15.0 flow with
  the classroom-aware access layer, then the 0.17.0 phases; throwaway MariaDB) 1727 of 1727: the 0.15.0 flow
  unchanged below schema 22 (1521 checks), migrations 21 and 22 (twice, nothing else changed, no notification), check
  page and switch (rights, nonce, handler, history), two classrooms / two teachers / six placed learners: every list
  (28 routes per teacher) and every direct address (learner, cards, review, file, thread, send, read, start, exam
  learner, marking, report, report save, award, revoke) refused like a missing record, nothing written; messages,
  topics, live classes and notifications go only to the right classroom; teacher bar one / two / none and the
  choice; learner Home with and without a classroom; ClassroomInfo; Tutor redirects and menu; move (old teacher's
  saved links refused, unread notes marked read, work unchanged, one note each, a retried move sends nothing);
  teacher change and Needs teacher (join link hidden, placements stop, former teacher's attachment refused); 100
  learners: teacher overview 21 queries with the switch on, 17 off; switch off = 0.15.0 again. Rollback
  (`rb0160_body.php`, 0.16.0 code on the schema-22 database) 10 of 10. 0.16.0 flow on this code 128 of 130 (the 2
  differences are expected: target schema 22 and the reworded notice). Browser (`bro0170.py`, headless Edge,
  1440 / 1024 / 390, keyboard) 84 of 84; pictures in Downloads\tq-0.17.0-pictures (synthetic; the teacher pictures
  put the real bar into the mock teacher page, whose numbers are mock data).
- 0.16.0, outside the repo unless named: `php -l` on every touched PHP file; unit tests 44 suites, 3099 checks (PHP 32 suites 2412, JS 687; new
  `PlacementRulesTest` 69 checks: every row of the allocation table, 12 + 11, 76 + 24, 10/8/10/10, pause and
  catch-up, a late classroom, the 101st child, statuses, exceptions, names, weekly times; `MigratorReadyTest` for
  schema 21; JS 12 suites unchanged). Database flow (`tests/Browser/v0160/flow0160_body.php`, throwaway MariaDB)
  130 of 130: migration 21 (InnoDB, nothing changed, nobody placed, twice), rights and nonce, create rules, counts
  without staff / parent / pending, the handoff's table in the database to 100, child 101, one classroom 25 + 1,
  two PHP processes for seat 25 and at 4/0/0/0 (exactly one wins, the other is refused as stale, no duplicate
  history), stale preview, the same operation twice, a failure on the 3rd learner (database trigger: nothing
  saved, versions unchanged), three learners with two seats, already placed, another course, full then open move,
  archive refused then allowed, pause / resume, teacher removed / replaced / no longer teaching, enrolment ended,
  the screen and its forms. Overview with 110 enrolled / 100 placed: 25 queries. Rollback (0.15.0 code on the
  schema-21 database) 8 of 8. The 0.15.0 flow on this code: 1519 of 1522, the 3 differences are its
  "target schema 20" checks. Headless Edge (`tests/Browser/v0160/bro0160.py`, mock wp-admin frame) 70 of 70 at
  1440, 1024 and 390: no sideways scrolling, every field labelled, keyboard reaches every action with visible
  focus, stacked rows with text labels on phones. Leak checks: 0 new.
- 0.15.0, outside the repo unless named: `php -l` on the touched PHP files; unit tests 43 suites 3022 checks (PHP 31
  suites 2335, new `ActivityV3RulesTest` 53, `ContentV4Test` 11; JS 12 suites 687). Database flow
  (`tests/Browser/t080/flow0150.php`, throwaway MariaDB) 1522 of 1522: phase V4 = schema 19 with version 3 work,
  migration 20 twice, version 3 items open / save / submit with their own questions, new items on version 4,
  matching ignored for turns and kept for drive and grid, the prediction lock and its reopening, teacher cards,
  Robot picture (none, PNG, WebP, JPEG/SVG refused, deleted file, Remove, audit). Rollback: 0.14.2 code on the
  schema 20 database 15 of 15. Headless Edge (`tests/Browser/v0150/act0150.py`, real clicks and keys) 98 of 98 at
  1440 and 1024; 98 of 101 at 390 and 360 on the first run (3 phone-stacking checks used a wrong selector), then the
  fixed layout group 20 of 20 at 390 and 360; re-run practice group 28 of 28 at each width; after the last content
  change the Activity 2 group 18 of 18 at 1440 and 360 and the teacher group 4 of 4. Setting off: 20 lesson pages (only the
  activity-string block differs) and 6 Home / menu / chrome pages identical to 0.14.2. Leak checks 0 new.
- 0.14.2, outside the repo unless named: `php -l` on the touched PHP files; unit tests 41 suites 2847 checks
  (PHP 29 suites 2258, new `FontsTest` 32: files, @font-face values, scope, exclusions, inline copy, shell-only
  stylesheets; JS 12 suites 589). Headless Edge one-font check (`tests/Browser/v0142/font0142.py`) 103 jobs 721 of
  721 at 1440/1024/390 with a fake theme (Inter on body, h1-h6, button, input, select, textarea): learner Courses
  / Activities / Activity 1-3 / Stage 1 / Tool Vault / Examination (intro, locked, questions, waiting, result,
  failed) / My badges / Messages / Live Classes / Discussions; teacher Class overview / My learners / Live Classes /
  Activities / one review / My projects / Examinations / marking / Thinking badges / Messages / Progress reports /
  one report / its print; Student demo (examination and Tutor Home/Courses); learner Tutor Home and Courses; a staff
  Tutor page. Every visible text element and form control in TQ Nunito except the examination's code block
  (monospace, on purpose) and the fake WordPress toolbar; TQ Nunito loaded from the plugin's assets/fonts only;
  no new cut-off text, wrapped menu item or sideways scrolling compared with the same pages of 0.14.1. Keyboard
  237 of 237. Setting off compared with 0.14.1: 20 of 20 pages identical. Leak check: 0 new overlaps; the zip
  has no HTML, JSON or tests and holds the two woff2 files and the licence.
- 0.14.1, outside the repo unless named: `php -l` on the touched PHP files, `node --check` on `review.js`; unit
  tests 40 suites 2815 checks (PHP 28 suites 2226: `ExamRulesTest` +4 ring checks, `BadgeRulesTest` +3 badge
  count checks; JS 12 suites 589). DB flow (`tests/Browser/t080/flow0141.php`) 1459 of 1459: all of 0.14.0 plus
  phase OV (20 checks): a learner with everything verified and no examination, one waiting for marks, one
  released below 70 and one passed: only the last is eligible in My learners, Progress reports and the ring;
  "Badges awarded" = roster learners with an active badge; a revoked badge does not count, two badges count
  once, a non-learner's badge is not counted; no notification; schema 17: ring = old count, badges counted;
  schema 16: no badges value; setting off: 404. Headless Edge: 12 Class overview jobs 117 of 117 (ring and
  badge bar, badges off = "Soon", examination card and chip, Progress reports list; 1440/1024/390). Setting off
  compared with 0.14.0: 20 of 20 pages identical. Leak check: 0 new overlaps (chapter JSON 20 accepted, pilot 7
  accepted); the zip has no HTML, JSON or tests.
- 0.14.0, outside the repo unless named: `php -l` on all 143 plugin PHP files, `node --check` on all 17 asset JS
  files; unit tests 40 suites 2808 checks (PHP 28 suites 2219, new `ReportRulesTest` 50; JS 12 suites 589, new
  `reports.test.js` 29). DB flow (`tests/Browser/t080/flow0140.php`, throwaway MariaDB) 1439 of 1439 incl. all
  of 0.13.0, migration 19 run twice with no notification, the reports list and one report (status, evidence
  level, exam cells, history, notes), summary save / empty / 2000 accepted / 2001 refused / tags stripped,
  and security: a learner cannot read /reports or a report or save a summary (403), a guest 401, an instructor
  of another course 403, a learner outside the roster 404, no ids or e-mail in the report. Rollback: 0.13.0
  code (source and the extracted 0.13.0 release zip) on that schema-19 database 20 of 20 each (no fatal, no
  error logged, report rows untouched); forward again with 0.14.0 code 8 of 8. Setting off compared with
  0.13.0: 20 of 20 pages identical. Headless Edge: 0.14.0 page jobs 47 jobs 616 of 616 (the 0.13.0
  examination jobs, reports list, one report, a report waiting for marks, My learners Report link, learner
  view link, learner page without reports; 1440/1024/390); print preview 30 of 30 (3 widths, only the report
  printed, white, A4 PDF of 1-4 pages); real-keyboard check 237 of 237 (search, sort, Report buttons, summary
  save on leaving the box and with Save, focus kept, links; focus rings, contrast, reduced motion, no
  console errors). Leak check: 0 new overlaps (chapter JSON and pilot); the zip has no HTML, JSON or tests.
- 0.13.0, outside the repo unless named: `php -l` on all 136 plugin PHP files, `node --check` on all 16 asset JS
  files; unit tests 38 suites 2720 checks (PHP 27 suites 2160, new `ExamRulesTest` 74 on a synthetic private
  file; JS 11 suites 560, new `exam.test.js` 25). DB flow (`tests/Browser/t080/flow0130.php`, throwaway MariaDB)
  1361 of 1361 incl. migration 18 run twice with no notification, begin / answers / submit / marking / release /
  retry, and the leak and security checks: no correct option, reason, criteria or model answer in any learner
  answer (intro, questions, waiting, result, reviewed answers, earlier attempts, Home, roster), the marking
  screen has them, an instructor of another course gets no marking payload (403); learner A cannot read, save
  or submit B's attempt (404); Begin while locked 403; Begin with an open attempt returns it; answer after
  submit 409; second submit 409; submit with an unanswered slot 422; a learner cannot mark or release (403);
  marks outside 0-5, two marks or a missing comment refuse release; release twice = the same result and one
  notification; progress 16 -> 18; items, submissions, reviews, replies and awards untouched. Rollback: 0.12.0
  code (source and the extracted 0.12.0 release zip) on that schema-18 database 18 of 18 each (no fatal, no
  error logged, bell lists the exam items, exam rows untouched); forward again with 0.13.0 code 8 of 8. Setting
  off compared with 0.12.0: 20 of 20 pages identical. Headless Edge: 0.13.0 page jobs 30 jobs 387 of 387
  (intro, locked, questions with Save draft and Submit, leave and return, waiting, result with reviewed
  answers and an earlier attempt, retry, Student demo, teacher list, marking with draft and release, Class
  overview card and chip; 1440/1024/390); real-keyboard check 139 of 139 (Begin, radios by arrow keys, written
  answers, Save draft, Submit dialog with Esc and focus return, result toggle, earlier attempt, marking selects
  and Release dialog; focus rings, contrast, reduced motion, no console errors). Home rendered for a passed
  learner, a retry draft and a locked learner (no error, no sideways scrolling). Leak check: 0 new overlaps
  (chapter JSON and pilot); the zip has no HTML, JSON or tests.
- 0.12.0, outside the repo unless named: `php -l` on all 127 plugin PHP files, `node --check` on all 15 asset JS
  files; unit tests 36 suites 2610 checks (PHP 26 suites 2077, new `BadgeRulesTest` 65; JS 10 suites 533, new
  `badges.test.js` 30). DB flow (`tests/Browser/t080/flow0120.php`, throwaway MariaDB) 1235 of 1235 incl.
  migration 17 run twice with no notification, awards, idempotent request id, revoke, seen, My learners, and
  the security checks: learner A cannot read B's badges (403), a learner cannot award (403), another course's
  instructor cannot award (403), a duplicate award returns the first one with one notification, an explanation
  over 500 characters is refused, no teacher text in the learner payload; progress, items and reviews
  unchanged. Rollback: 0.11.0 code (source and the extracted 0.11.0 release zip) on that schema-17 database 18
  of 18 each (no fatal, no error logged, bell lists the badge item, awards untouched); forward again with
  0.12.0 code 8 of 8. Setting off compared with 0.11.0: 20 of 20 pages identical. Headless Edge: 0.12.0 page
  jobs 24 jobs 418 of 418 (learner My badges and the bell badge item, celebration, preview sample, teacher grid
  with award panel and revoke, My learners, "Award a badge" on the learner view, Class overview link, Home
  diamonds and celebration; 1440/1024/390); real-keyboard check 102 of 102 (bell, celebration with and without
  reduced motion, grid and award dialog by keyboard with focus trap and Esc, My learners, Home; focus rings,
  contrast, no console errors). Leak check: 0 new overlaps (chapter JSON and pilot); the zip has no HTML, JSON
  or tests.
- 0.11.0, outside the repo unless named: `php -l` on all 119 plugin PHP files, `node --check` on all 14 asset JS
  files; unit tests 34 suites 2507 checks (PHP 25 suites 2004, new `CommsRulesTest` 68; JS 9 suites 503, new
  `comms.test.js` 29). DB flow (`tests/Browser/t080/flow0110.php`, throwaway MariaDB) 1141 of 1141, both
  channels (messages and discussions) incl. migration 16 run twice, no notification at migration, request-id
  replay, coalescing, and the security checks: learner A cannot read learner B's conversation (403), a learner
  cannot open the teacher inbox (403), an instructor of another course cannot read (403), an administrator
  without private access cannot read (403), a waiting post is invisible to other learners, body limits on the
  server, the same request id stores one message; 0.9.0 reviews, replies, items and submissions unchanged.
  Rollback: 0.10.0 code on that schema-16 database 15 of 15 (no fatal, no error logged, bell lists the newer
  items, new tables untouched); forward again with 0.11.0 code 6 of 6. Setting off compared with 0.10.0: 20 of
  20 pages identical. Headless Edge: 0.11.0 page jobs 19 jobs 461 of 461 (learner Messages tree, step side
  panel, Discussions, teacher inbox with the work beside the chat, teacher Discussions tabs, step-review Message
  button and the unsent-draft guard, preview read-only, bell; 1440/1024/390); real-keyboard check 103 of 103
  (rows and composer by keyboard, dialog focus trap and Esc, post form, tabs with arrow keys/Home/End, bell,
  focus rings, contrast, reduced motion, no console errors). Leak check: 0 new overlaps (chapter JSON and pilot).
- 0.10.0, outside the repo unless named: `php -l` on all 134 PHP files, `node --check` on all 13 asset JS
  files, unit tests 31 suites 2385 checks (PHP 23 suites 1911, `LiveRulesTest` 85; JS 8 suites 474,
  `live.test.js` 37). DB flow (throwaway MariaDB) 1008 of 1008, leaving schema 15. Rollback: 0.9.3 code
  (source and the extracted 0.9.3 release zip) on that schema-15 database 14 of 14 each (no fatal, no error
  logged, Home without a live card, new tables untouched); forward again with 0.10.0 code 5 of 5. Setting off
  compared with 0.9.3: 20 of 20 pages identical. Headless Edge: 0.10.0 page jobs 13 jobs 429 of 429 (learner
  Live classes with Join open and "Opens at", teacher screen and form, Home Next class, bell; 1440/1024/390);
  real-keyboard check 90 of 90 (Join by Tab, off Join not focusable, bell Tab/Enter/Esc with focus back, the
  bell Tab reaches is the visible one, teacher form order and focus rings, contrast, no console errors);
  0.9.0 suite 246 of 246; 0.9.1 suite 1202 of 1202; 0.9.3 suite 1648 (3 cover pictures timed out under load,
  passed alone); preview 1278 of 1278; learner 1040 of 1040; Home and 0.7.1 jobs passed; lesson job
  l-act2-390 15 of 15 under Playwright (the Edge `--dump-dom` runner times out on it: runner limit);
  0.7.1 proj-1024 reports 67 of 68 as in every release since 0.8.0: the 68th line is the driver's INFO line
  (castle map widths), not a check; 0.8.2 menu check 2495 of 2542 with the same 47 FAIL lines as 0.9.3
  (identical text). Leak check of the zip: against the private chapter JSON 0 new overlaps (20 accepted),
  against the pilot HTML private fields 0 new (7 accepted).

- 0.9.3, outside the repo unless named: `php -l` on all 122 PHP files, `node --check` on all 18
  JS files, unit tests 29 suites 2228 checks (PHP 22 suites 1791, JS 7 suites 437; `MenuRulesTest` 155 with Notes hidden and the locked teacher menu, `ShellRulesTest` 207 with the user kinds, views and the demo flag, `TeacherShellTest` 71). 0.8.0 flow FLOWN on a local MariaDB with made-up data 883 of 883 (new: user kinds and views, login landing for the instructor kind, notice page and locked menu, Student demo on Tutor pages and the demo home, Courses filters and card).
  Rollback: 0.8.4 code on the schema-14 database 16 of 16; 0.9.0, 0.9.2 and 0.9.3 code 6 of 6 each. Setting off compared with 0.9.2: 20 of 20 pages identical. Lesson pages compared with 0.9.2: 22 pages, every learner page identical; the two staff preview pages differ only by the Student demo note and Back to teacher view.
  Learner dashboard compared with 0.9.2: Home identical; only Courses (cards) and the body class `tq-dash-restyle` on Calendar, Discussions and Account differ. Headless Edge: 0.9.3 suite 93 jobs 1648 of 1648 (notice page, Student demo pages, Courses cards at 390 to 2560, restyle, Home hero from 1600 to 2560 with long names: picture box 3:1, no crop, text at least 68px clear); staff shell
  suite 44 jobs 1202 of 1202; real-keyboard check 111 of 111 (disabled entries never focused, Student demo and Back to teacher view by keyboard, the switch posted before Back follows its link, phone More list, focus rings, text contrast 4.5:1 or more, no console errors); 0.9.0 suite 246 of 246; preview 1264 of 1264, learner 1040 of 1040, Home 45 jobs, lesson 31 jobs and 0.7.1 60 jobs all passed (5 jobs that timed out under machine load passed when rerun alone); 0.8.2 menu check 2495 of 2542, the 47 differences being the intended 0.9.3 changes (Home and Tutor page caps lifted, Nunito on restyled pages, slim bar matching the restyled page surface). Leak check of the zip contents:
  nothing new.

- 0.9.2, outside the repo unless named: `php -l` on all 120 PHP files, `node --check` on all 18 JS
  files, unit tests 29 suites 2029 checks (PHP 22 suites 1612, JS 7 suites 417; `MenuRulesTest` 134
  with Notes and Tutor statistics, `TeacherShellTest` 53). 0.8.0 flow 733 of 733 on a local MariaDB with
  made-up data (new: ?tq_tutor_home=1 for instructor and administrator, guard not set, other values,
  non-string value; logout clears the guard, with and without a user id; hooks registered; staff shell
  on the escape page with Tutor statistics current). Rollback: 0.8.4 code on the schema-14 database
  16 of 16; 0.9.0 code and 0.9.2 code 6 of 6 each. Headless Edge: staff shell suite 44 jobs 1202 of
  1202 (escape page at 1440, 1024 and 390 added); real-keyboard check 182 of 182 (no console errors on
  17 pages, Pro-like script runs and keeps its place in the content column at 1440 and 390, toggle with
  Enter and Space, aria-controls, chevron, focus rings on the toggle, buttons and tabs, text contrast
  4.5:1 or more on buttons and tabs); 0.9.0 teacher and learner suite 246 of 246; dashboard menu 2542 of 2542; staff preview 1278 of
  1278; lesson shell 1040 of 1040. Setting-off markup vs 0.9.0 20 of 20 identical; learner pages vs
  0.9.0 22 of 22 identical (inlined CSS/JS set aside). The Home, lesson and 0.7.1 browser suites were
  still running when 0.9.2 was committed (owner's choice); their results are in the release report. Leak check of the zip contents: nothing new.
- Correction: the 0.9.1 line below says "2114 checks"; the per-suite counts add up to 2014.

- 0.9.1, outside the repo unless named: `php -l` on all 120 PHP files, `node --check` on all 18 JS
  files, unit tests 29 suites 2114 checks (`ShellRulesTest` 67 with staff and login-target rules,
  `MenuRulesTest` 123 with the teacher groups and phone bar, `TeacherShellTest` 49 rewritten, new
  `staff.test.js` 23). 0.8.0 flow 719 of 719 on a local MariaDB with made-up data (new: login
  redirect for six kinds of user and four kinds of redirect_to, error, AJAX, interim, reauth, learner
  view, setting off, schema 13, no published chapter; dashboard redirect with loop guard, POST/HEAD,
  other pages, cron, logged out; staff shell body classes, templates and menu; REST and XML-RPC).
  Rollback: 0.8.4 code on the schema-14 database 16 of 16, forward 6 of 6. Headless Edge: new staff
  shell suite 41 jobs 1091 of 1091 (12 pages at 1440, 1024 and 390, short window 1366x700, stored
  closed menu); 0.9.0 teacher and learner suite 246 of 246; staff preview 1278 of 1278, lesson shell 1040 of 1040,
  dashboard menu 2542 of 2542 (the learner picture keeps the 0.8.1 rule), Home 618 of 618, lesson 231
  of 231; 0.7.1 suite with the setting off 60 jobs 1804 of 1808 (the 4 known INFO lines); learner
  menu scroll check 126 of 126 (dashboard and lesson shell at 1280x650, 1280x1000, 1440x900: logo
  stays, menu scrolls, last item reachable, current item visible, page does not move). Setting-off markup vs 0.9.0
  20 of 20 identical; learner pages vs 0.9.0 22 of 22 identical (inlined CSS/JS set
  aside). Leak check of the zip contents: nothing new.

- 0.9.0, outside the repo unless named: `php -l` on all 118 PHP files, `node --check` on all 16 JS
  files, unit tests 28 suites 1902 checks (new `StepRulesTest` 101: states, item status, decisions,
  replies, queue, overview; new `TeacherShellTest` 33: menu groups, Soon items, links;
  `MigratorReadyTest` 85; `review.test.js` 124). 0.8.0 flow 640 of 640 on a local MariaDB with made-up
  data (124 new: migration twice, legacy mapping, write-through, conflicts, replies, withdraw and
  resubmit rules, locked project and evidence, queue order, security for learner, other-course
  instructor and administrator without private access, schema 13 and setting off, audit without text,
  payload scan 0 hits, instructor menu, teacher page). Rollback: 0.8.4 code on the schema-14 database
  16 of 16, forward to 0.9.0 6 of 6. Headless Edge: new teacher and learner step suite 18 jobs 246 of
  246 (1440, 1024, 390). On the 0.9.0 code with the setting on at schema 13 (steps inactive): staff
  preview 1278 of 1278, lesson shell 1040 of 1040, dashboard menu 2542 of 2542, Home 618 of 618,
  lesson 231 of 231; 0.7.1 suite with the setting off 60 jobs 1804 of 1808 (the 4 known INFO lines).
  Setting-off markup vs 0.7.1 20 of 20 identical; schema-13 markup vs 0.8.4 17 of 17 identical (changed
  script and style files normalised); leak check: clean.

- 0.8.4, outside the repo unless named: `php -l` on all 108 PHP files, `node --check` on all 16 JS
  files, unit tests 26 suites 1706 checks (new `ShellRulesTest` 33: who gets the shell or the preview,
  teacher view, teacher hashes, in-page links; `MenuRulesTest` 84, 6 new for the preview menu); 0.8.0
  flow 516 of 516 on a local MariaDB with made-up data (31 new: preview shell for an instructor, an
  administrator without and with private access and a Modern staff account; note text; Home inside
  the page; switch rules; first name; two visits: no rows in places, progress or items and no user
  meta; position save refused; `?tq_view=teacher`; setting off; an enrolled staff member gets a
  record). Headless Edge: new staff preview suite 24 jobs 1278 of 1278 (1440 to 390; menu, Home panel, note,
  switch, activities, Tool Vault, project, phone bar, no PUT/POST, no localStorage); lesson shell suite
  on the 0.8.4 code 53 jobs 1040 of 1040; 0.8.2 dashboard menu suite 2542 of 2542; Home suite 45 jobs 618 of 618; 0.8.0
  lesson suite 31 jobs 231 of 231; 0.7.1 suite with the setting off 60 jobs 1804 of 1808 (the 4 known INFO lines as on 0.7.1; one timing miss at a 1000px resize passed 3 of 3 on rerun); setting-off markup vs 0.7.1 20 of 20
  identical; learner, Modern, setting-off, teacher and plain-page markup vs 0.8.3 16 of 16 identical
  (the teacher view differs only in its Learner link); leak check: clean.


- 0.8.3, outside the repo unless named: `php -l` on all 105 PHP files, `node --check` on all 16 JS
  files, unit tests 25 suites 1667 checks (`MenuRulesTest` 78, 13 new for the lesson menu: nothing
  current, Tool Vault `data-tq-nav`, leaving links, Explore new tab, Soon items, order, no Alpine,
  More controls a hidden menu list, Back to Site, logo, dashboard markup unchanged); 0.8.0 flow 485
  of 485 on a local MariaDB with made-up data. Headless Edge: new lesson shell suite 59 jobs 1064 of
  1064 (1440, 1366, 1280, 1171, 1024, 1023, 1000, 900, 768, 390; menu order and look, no item
  current, Tool Vault item, phone bar and More list with Escape and focus return, list not covering
  the save bar, save first, failed save then the link still works, Activity 2 place and trial tab,
  Activity 3 round trip, locks, redirect, no shell for Modern, teacher, preview and setting off);
  0.8.2 dashboard menu suite 2542 of 2542; Home suite 45 jobs 618 of 618; 0.8.0 lesson suite (no
  shell) 31 jobs 231 of 231; 0.7.1 suite with the setting off 1804 of 1808 (the 4 known INFO lines
  as on 0.7.1); setting-off markup vs 0.7.1 20 of 20 identical; role pages vs 0.8.2 17 of 17
  identical; activity and vault markup in the content column vs 0.8.2 20 of 20 identical; leak
  check: no new overlap.


- 0.8.2, outside the repo unless named: `php -l` on all 105 PHP files, `node --check` on all 16 JS
  files, unit tests 25 suites 1654 checks (new `MenuRulesTest` 65: order, URL sources, Live
  Classes detection, unknown items kept, Reviews/Billing hidden, Soon items without links,
  log-out nonce, initials, escaped markup); 0.8.0 flow 485 of 485 on a local MariaDB with made-up
  data (new phase: the three templates swapped only for Home learners on dashboard pages, Tutor's
  for 9 other kinds of user and the setting off, bar titles, menu order, account URLs, no
  profile card, no account-page or rewrite filters). Headless Edge with real key presses: menu
  suite 2542 checks (Home and 6 other pages incl. a Pro-like mock with a Zoom item, an unknown
  item and Reviews, and a free-Tutor mock; 1920 to 360 wide; bar height, border, background, title,
  name, initials disc, alignment, dark mode and high contrast; Soon items; account list; Tab order
  skipping Soon items; phone bar and "More" list incl. Tab order; Tutor content column identical
  with and without 0.8.2; Tutor's header and menu kept for Modern/teacher/administrator/unticked/
  setting off); Home suite 45 jobs 618 of 618; 0.7.1 suite with the setting off 60 jobs (4 known INFO lines as on 0.7.1); setting-off
  markup vs 0.7.1 20 of 20 identical; leak check: no new overlap.

- 0.8.1, outside the repo unless named: `php -l` on all 99 PHP files, `node --check` on all 16 JS
  files, unit tests 24 suites 1589 checks (`dashboard.test.js` 23: name split, CSS scope, picture),
  0.8.0 flow 425 of 425 on a local MariaDB with made-up data (new phase: body classes and
  stylesheet requests on Home and 8 other dashboard pages, none for 9 kinds of user without Home,
  setting off, dark logo, profile card order). Headless Edge with real key presses: menu suite
  1131 checks (menu on Home and 4 other pages at 1920 to 360 wide, keyboard order and focus ring,
  phone "More", Home width, hero size, cards, chips, links, Tutor content column identical with and
  without 0.8.1, no asset request for Modern/teacher/administrator/unticked/setting off, reduced
  motion, dark mode); Home suite (0.8.0 checks inside a mock of Tutor 4.2.5's sidebar) 45 jobs;
  0.7.1 suite with the setting off 60 jobs (4 known INFO lines as on 0.7.1); setting-off markup
  vs 0.7.1 20 of 20 identical; leak check: no new overlap.

- 0.8.0, outside the repo unless named: `php -l` on all 99 PHP files,
  `node --check` on all 16 JS files. Unit tests (in the repo): 24 suites, 1571 checks, all pass
  (new: `DashboardRulesTest` 81, `dashboard.test.js` 5; extended: `ResumeRulesTest` 66,
  `workspace.test.js` 100, `MigratorReadyTest` 76). REST and service flows on a throwaway local
  MariaDB with made-up people and courses: 0.8.0 flow 382 of 382 (the 247 checks of the 0.7.0 flow
  plus migration 13 twice, saved places and refusals, Tool Vault/Home places, locked activity 409,
  learner isolation, setting off returns every filter unchanged, who gets Home for 9 kinds of
  user, Kids/Modern saves (text-size change stores nothing, Modern lasts after a new login, back
  to Kids, reset, setting off), Quest and ordinary panels, submitted assignment, finished course,
  no lessons, long names, switching and remembering, forged and left courses, a made-up second
  chapter with 2 activities in the test database only, error state, Settings save and audit,
  query count: 10 queries for a learner with 11 courses, 10 with 10 courses (Quest + 9 ordinary), 8
  with 10 ordinary courses, 8 to switch; Activity 3 square and direction saved, Activity 3 place, Home's
  Continue opens `#tq-activity-3` and the lesson gets both back); 0.7.0 flow on the 0.8.0 code 247 of
  247; 0.6.0 flow 145 of 145;
  0.5.x flow at schema 10 193 of 193. Round trip 0.8.0 -> 0.7.1 -> 0.8.0: 4 of 4, 9 of 9, 7 of 7.
  Headless Edge: the 0.7.1 browser suite on the 0.8.0 code with the setting off (60 jobs) and the 0.6.0 browser suite (13 jobs): all checks pass; Home in a
  Tutor 4.2.5 dashboard mock with Tutor's own CSS and Kids mode at 1440, 1024 and 390 px (12 situations, 36 jobs): 501 of 501; lesson page for a Home
  learner (31 jobs): 231 of 231; Activity 3 round trip (square and direction -> "← Dashboard" -> Home ->
  Continue -> both still selected) at 1440, 1024 and 390 px: 12 of 12 each. Leak check against the private chapter JSON: 0 new overlaps.

- 0.7.1, outside the repo unless named: `php -l` on all 87 PHP files, `node --check` on all 14 JS
  files. Unit tests (in the repo): 22 suites, 1436 checks, all pass (new: `HomeSummaryTest` 66;
  extended: `workspace.test.js` 81). REST flows on a throwaway local MariaDB with made-up data:
  0.7.0 flow 247 of 247, 0.6.0 flow 145 of 145, 0.5.x flow at schema 10 193 of 193. Round trip
  0.7.1 -> 0.7.0 -> 0.7.1: 7 of 7, 9 of 9, 10 of 10. Headless Edge with a mock API and synthetic
  learners (plain page and mapped lesson; learner, preview, teacher, in progress, all done, long
  names and feedback, 200% zoom, resume, project, lessons, not ready): 60 jobs, no failures. They
  include the activity list switch at areas 951 and 950 (menu docked and drawer), and Activity 3
  step 3 with five block rows at page widths 390, 951, 1024, 1171, 1280, 1366 and 1440 on both page
  types (every menu, number and button inside the card, nothing cut off, no sideways scroll). The
  0.6.0 browser suite still passes (13 jobs). Focus box checked with real mouse, touch and keyboard
  input in headless Edge. Side-by-side screenshots with the reference kept outside the repo.
 `php -l` on all 83 PHP files, `node --check` on all 14
  JS files. Unit tests (in the repo): 21 suites, 1338 checks, all pass (new: `ResumeRulesTest` 46,
  `PrivateContentValidatorTest` 94 with made-up content only, `workspace.test.js` 49; extended:
  `AccessPolicyTest` 109, `MigratorReadyTest` 66). REST flows on a throwaway local MariaDB with
  made-up private content: 0.7.0 flow 247 of 247 (schema 11 behaves like 0.6.0, migration 12 and
  rerun, position saves and refusals, unpublished chapters refused on every route, uploads,
  expiry and purge, delete-all guards, audit without text); 0.6.0 flow 145 of 145; 0.5.x flow at
  schema 10 193 of 193. Round trip 0.7.0 -> 0.6.0 -> 0.7.0: 5 of 5, 14 of 14, 10 of 10. Headless
  Edge with a mock API and synthetic learners at 1440, 1024, 960 and 390 (plain page and mapped
  lesson; learner, preview, teacher, resume, not ready): all pass, no sideways scroll (also at
  1024 with the 220px menu: activity grid, project map, teacher page), 44px controls, nothing in
  browser storage; the 0.6.0 browser suite still passes with the workspace loaded. Screenshots
  at 1440, 1024 and 390 kept outside the repo.

- 0.6.0, outside the repo unless named: `php -l` on all 71 PHP files, `node --check` on all 12
  JS files. Unit tests (in the repo): 18 suites, 1120 checks, all pass (new: `ContentV3Test` 86,
  `ActivityVersionTest` 75, `ActivityV3ValidatorTest` 100, `activity3.test.js` 73). REST flow on a
  throwaway local MariaDB: 0.6.0 flow 145 of 145 (backfill and pins, versions incl. no draft /
  empty draft / submitted / revise requested / verified, locks incl. withdraw, every missing field,
  cross-shape refusal, teacher cards in both shapes, WebP, upload lock, delete tool guards and
  exact counts); 0.5.x flow at schema 10 on 0.6.0 code 193 of 193. Rollback: 0.5.1 code on the
  schema 11 database 14 of 14, back on 0.6.0 10 of 10. Mutation tests in a scratch copy caught.
  Headless Edge with a mock API and synthetic learners (390 inside a real 390 px frame): new
  learner screens 134 of 134 at 1440, 1024 and 390, preview 13, mixed versions 12, teacher 26 /
  26 / 28; older screens all pass (learner 144, preview 13, not ready 4, project 115 / 7 / 3 / 42,
  feedback 14 at 1280 and 390, teacher 78 at 1280, 1440 and 390 incl. the comment shown under
  Verified and picker counts after Verify, Ask to revise and Reopen). The 0.5.0 teacher suite
  was retired (replaced by the 0.5.1 suite). Paired V4 / new screenshots, 17 states at 1440,
  1024 and 390, kept outside the repo.

- 0.5.1, outside the repo unless named: `php -l` on all 64 PHP files, `node --check` on all 10
  JS files. Unit tests (in the repo): `review.test.js` 78 (was 30: filter match, guard, focus
  choice, next item); 14 suites, 769 checks, all exit 0. REST flow test on a throwaway local
  MariaDB: 193 of 193 (the 123 of 0.5.0 plus 70 new: for Activity 1, Activity 2 and Stage 1,
  before and after reviews, every filter across all pages lists only its status, totals match
  the counts and add up to All, waiting oldest first; Verify moves the oldest card to Verified
  and the next becomes first; Ask to revise and Reopen move cards to Revise requested). Headless
  Edge teacher suite with a mock API and synthetic learners: 74 of 74 at 1440, 1024, 390 and
  full width (Verify one card: confirmation in sight, next waiting card focused at once, counts
  at once; card still there at about 1.7 s, gone at 2 s, listed under Verified, focused card did
  not move; Ask to revise; Reopen; 4 s conflict; a wrong-status card from the server dropped;
  "All caught up" with the right Next button and no item switch; fresh open on Activity 1 /
  Waiting; filter guard after every action). The same driver fails against 0.5.0's `review.js`
  (the card stays under Waiting). Feedback 14/14, activity 144/144, preview 13/13, notready 4/4,
  project 115/7/3/42 unchanged.
- 0.5.0, outside the repo unless named: `php -l` on all PHP files, `node --check` on all 10 JS
  files. Unit tests (in the repo): new `ReviewRulesTest` 98 and `review.test.js` 30; updated
  `AccessPolicyTest` 91 (review rules) and `MigratorReadyTest` 46 (migrations 1-10,
  `review_ready`); the others unchanged; 14 suites, 721 checks, all exit 0. REST flow test with
  the real controllers, repositories, access classes and migrations on a throwaway local MariaDB
  (synthetic users: 25 learners on one course, 3 on another, a pending enrolment, 2 instructors,
  2 administrators, an instructor who is also a learner): 123 of 123 (401 / 404 / 503, private
  access logged, counts, oldest first, paging 20 + 3, search, filters, drafts never sent, verify
  then verify again 409, revise needs a comment 422, learner sees the comment without a reviewer
  id and resubmits as attempt 2 with history kept, two-teacher race 409, withdraw and old
  `lock_version` 409, reopen needs a comment and is audited, project unlocks after 3 verified,
  evidence download rules, unenrolled and self review refused, no UPDATE / DELETE on
  `tq_reviews`). Four deliberate breakages (looser lock check, no enrolment check, comment not
  required, comment in the audit log) were all caught. Headless Edge with a fake REST API:
  teacher dashboard 47 of 47 at 1440, 1024, 390 and full width; learner feedback box 14 of 14 at
  the same widths; 0.3.x activity suite 144 of 144 and 0.4.0 project suite all pass at 1280 (the
  0.4.0 preview check now expects no Teacher tab for an administrator without private access,
  decision 8). Three older layout checks fail at 800px on 0.4.0 and 0.5.0 alike (they assume
  wide or phone). Screenshots next to V1.5 (dashboard, review card, per-learner view, feedback
  boxes) match its layout and wording. One bug found and fixed by the browser test (per-learner
  title).
- 0.4.0, outside the repo unless named: `php -l` on all 59 PHP files, `node --check` on all 8 JS
  files. Unit tests (in the repo): new `ProjectRulesTest` 59, `StageValidatorTest` 72,
  `ContentV2Test` 45, `castle-map.test.js` 47; updated `ItemRulesTest` 57 (stage keys),
  `MigratorReadyTest` 35 (migrations 1-9, target 9, `project_ready`); the others unchanged
  (AccessPolicy 68, ContentFile 38, FileRules 49, ResponseValidator 40, ShortcodeNormalizer 29,
  route-math 20); all exit 0. REST flow test with WordPress stubbed and the real WorkController,
  FileController, AccessService, AccessPolicy, FileStore, ItemRepository / FileRepository SQL and
  the SettingsPage handler, synthetic files only: 98 of 98 (guest 401; other learner, missing,
  not enrolled 404; drafts before unlock 200; submit before unlock 409 `tq_project_locked` with
  the item and nothing stored, also with one activity draft / submitted / revision; after
  unlock submit, Edit response, resubmit revision 2; a verification taken back locks again;
  stage 3 / 4 / 5 submit rules; stage 6 without file 422 `file`, screenshot and `.txt` 415,
  `.vrpython` and `.vrblocks.txt` accepted; slots refused where no file belongs (422) and
  before migration 9 (503); experiment upload, replace, remove, stale lock 409; submit freezes
  only referenced slots; instructor and private-access administrator download frozen files
  (administrator logged), not unreferenced ones, and lose access after Edit response; SQL of
  `set_slot_file`, `submit` with slots, `set_activity_status`, `in_active_submission` /
  `in_any_submission`; the test tool on staging, refused on production, bad nonce, no
  capability, unknown user or action). Three deliberate breaks (no server unlock check, stage 6
  accepting screenshots, the test tool on production) each made the test fail.
  Plain test page in headless Edge with a new project driver at 1440, 1024 and 390: locked
  learner 115 of 115 (home card, project screen values, every stage, planner limits and
  messages, undo / edit / move / delete, map drawing and status, algorithm, experiments with
  their own file slot, remove, stage 6 type rule, drafts saved in the stage shape, sticky bar,
  no sideways scrolling, 44px controls, focus back to the project link), unlocked learner 42 of
  42 (submit checks in V1.5 order, submitted box and focus, Edit response, server lock message,
  Return to Chapter Overview), preview 7 of 7, schema not ready 3 of 3; nothing stored in the
  browser. Existing suites with the new scripts: learner 144 of 144 at 1280 and 1024, 143 at 390
  (the "sticky on a wide window" check does not apply there), preview 13, not ready 4, lesson
  suite 24 runs unchanged. Screenshots at 1440, 1024 and 390 next to V1.5's own screens
  rendered locally (scratchpad only): home card, project screen, stages 1, 3 (with steps), 4,
  5 (new and saved experiment) and 6; positions measured against V1.5 at 1440 match to the pixel
  except where 44px controls are taller.

- 0.3.7, outside the repo: plain test page in headless Edge: learner 144 of 144 at 1440 and 1024
  and 143 at 390 (the "sticky on a wide window" check does not apply there), with new Tool Vault
  checks: no "← Activities" and no header card; eyebrow text, capitals and colour; title 27px;
  one card holding the intro, the 3 tools (a list) and the button; card and tool card borders,
  radii and padding; icon, name, grey text, divider, "Try it:" / "Why?" in #075976; no "What it
  does" or "Why it works"; 3 side by side at 1440 and 1024, stacked at 390; turquoise button
  44px at the left of the card, opening a new tab; content below the top bar, centred, at most
  1140px; gradient background; title focused without a ring; Tool Vault tab current, Exam tab
  does nothing, Chapter 1 tab closes. Preview 13 of 13, not ready 4 of 4. The 0.3.4 lesson
  suite: 24 of 24 runs clean. Screenshots at 1440, 1024 and 390 next to V1.5's Tool Vault
  rendered locally (scratchpad only): same layout, sizes and colours. `php -l` on all PHP files,
  `node --check` on all JS files, unit tests and the 0.3.6 REST upload test (79 of 79) pass.
- 0.3.6, outside the repo: unit tests `FileRulesTest` (49: names, Safari `.txt`, paths, long and
  invalid names, PNG/JPEG signatures, renamed text and programs, NUL bytes, invalid UTF-8,
  empty, exactly 5 MB, 5 MB + 1 byte), `AccessPolicyTest` 68 (23 new file-download cases),
  `MigratorReadyTest` 26 (migration 8, `files_ready`). REST flow test with WordPress stubbed and
  the real FileController, FileStore, AccessService and AccessPolicy, synthetic files only:
  79 of 79 (allowed types incl. `.vrblocks.txt` / `.vrpython.txt` stored with the right name;
  gif, svg, php, txt and renamed files 415; 5 MB + 1 byte, PHP upload limit and post_max_size
  413; guest 401; other learner, missing item, not enrolled 404; before migration 8 503; old
  lock_version 409 conflict; upload or remove after submit or when verified 409 locked;
  replace and remove delete the draft file; deny files written; random stored names; download
  headers and bytes; instructor and private-access administrator only after submission and the
  administrator view logged; other learner and administrator without the permission 404;
  withdrawn submission file kept; SQL of `set_file` and of `submit` with and without schema 8).
  Plain test page in headless Edge (after lining the bar up with the cards): learner 131 of 131
  at 1440 and 1024 and 130 at 390 (the "sticky on a wide window" check does not apply there; in
  one of three 390 runs the scroll-padding check also read the bar height one frame before the
  ResizeObserver updated it) with new checks for the box, picker,
  wrong type and too big messages, upload, replace, download through the REST route, remove,
  locked after submit, nav row above the bar, sticky white bar with a shadow, bar edges lined up with the cards,
  bar not covering the end of the page, scroll padding; preview 13 of 13 (picker disabled with
  the note), not ready 4 of 4. The 0.3.4 lesson suite: 23 of 24 runs clean; the other one
  (preview, 1280, sidebar closed) is a 150 ms scroll-timing check that passed on 2 of 3 re-runs
  (home page, not touched by 0.3.6). Screenshots at 1440, 1024 and 390 next to V1.5 rendered
  locally (scratchpad only). `php -l` on all PHP files, `node --check` on all JS files.
- 0.3.5, outside the repo: plain test page with the real chapter home and a hostile test theme,
  driven in headless Edge: learner 105 of 105 checks (the 92 earlier ones updated for the new
  markup, plus: V1.5 header first with Back | Activity 1 | title and no Thinking Quest bar;
  screen starts right below a WordPress-like admin bar; header fully visible with the admin bar's
  z-index raised to 1000000, the staging case; header 920px; intro line, pill tag, hint without
  "Hint:", placeholder; idea rows with ✓; arrows hidden from screen readers; mission buttons;
  map shown from the start with the start line; route labels screen-reader only; map left and
  controls right; evidence note; status pill Draft and Awaiting teacher), administrator preview
  12 of 12 (V1.5 header, preview note below the row with a gap), not ready 4 of 4. Screenshots
  at 1440, 1024 and 390 next to V1.5 rendered locally (scratchpad only). The 0.3.4 lesson
  suite re-run: 28 of 28 runs with JavaScript pass (no-JS and other-lesson runs as designed).
  Learner run also at 1024 (105 of 105). `php -l` on all PHP files, `node --check` on all JS files, unit tests all
  pass.
- 0.3.4, outside the repo: Tutor 4.2.5 mock (its real CSS, markup, stand-ins for its Alpine
  handlers, fake admin bar, hostile test theme), with and without a stand-in theme rule
  (`transform` on Tutor's content column, which reproduces the staging failure with 0.3.3),
  learner and administrator, windows 1920 and 1366 with the sidebar open and closed, 1024, 900
  with the drawer and 390: 28 of 28 runs pass: bar in `<body>`, full window width, directly under
  the admin bar (no band), on top of the sidebar, contents centred (equal space left and right),
  page content at most 1160px and centred, preview banner, eyebrow, title and Ages pill visible
  below the bar, link target below the bar, sidebar and drawer below the bar, menu at 992px or
  less, controls 44px, no sideways scroll. Without JavaScript (bar left in the panel): page
  header visible, link target below the admin bar after the scroll-margin fix. Another lesson:
  Tutor's bar shown. Real Tutor, its JavaScript and the real theme were NOT part of this.

- 0.3.3, outside the repo: a mock of Tutor 4.2.5's learning area (its real
  `tutor-core.min.css` and `tutor-learning-area.min.css` from a local copy, its header / sidebar
  / lesson markup, stand-ins for its Alpine sidebar handlers, a fake admin bar, the hostile test
  theme) in headless Microsoft Edge, learner and administrator, windows 1600, 1366, 1280 and
  1024 with the sidebar open and closed, 900 and 780 with the drawer, and 390 (in an iframe):
  22 of 22 runs pass: Tutor's bar hidden, our bar under the admin bar (fixed above 760px, at
  the very top at 760px or less), full width, on top of the sidebar, page header 16px below the
  bar and fully visible on load, a link target lands below the bar, sidebar and drawer start
  below the bar and fit the window, the menu opens the drawer and it stays open, menu shown only
  at 992px or less, back button = course page, every bar control 44px, pill on one line, no
  sideways scroll. Two runs first failed "link target below the bar" (administrator, sidebar
  closed) and passed 4 of 4 when repeated; the probe showed the target 16px below the bar, so it
  was timing in the test. Another lesson in the same mock: Tutor's bar shown, our bar as in 0.3.2,
  no back button. 0.3.2 width rules on a normal page: 26 of 26. Functional: learner 92 of 92 (a
  first run in a new Edge profile failed 3 timing checks, the rerun passed), preview 10 of 10,
  schema-not-ready 4 of 4, 390px phone: no sideways scroll. `TutorAdapter::course_url()` with
  stubs: 4 of 4. Tutor's slide animation was switched off in the mock (headless Edge does not run
  it). Real Tutor, its JavaScript and a real theme were NOT part of this.

- 0.3.2, outside the repo: headless Microsoft Edge with the real home, work.js, a fake API and the
  hostile test theme, learner and administrator (Teacher tab), at panel widths 1200, 1000, 900,
  760 and 390 (390 in an iframe), and in a fake Tutor layout (fixed 320px sidebar, open and
  closed) at windows 1600, 1366, 1280 and 1024 (panels 1208/1528, 974/1294, 888/1208, 632/952):
  26 of 26 runs (13 per role) met every rule: top bar one row (two rows only at 390), pill on one line and
  inside the bar, brand text hidden only where the bar would not fit, tabs scroll only at
  760 (administrator), 632 and 390, robot and route never covered, side by side only at 1150px or
  more, progress labels at most 2 lines, no sideways page scroll, no control under 44px, on both
  the home and the activity screen. Functional checks: learner 92 of 92 (the old "two columns at
  a 1000px panel" check now expects stacking; lock-tab and brand-span checks added), preview 10
  of 10, schema-not-ready 4 of 4, 390px phone: no sideways scroll on home, activity and Tool
  Vault. Tutor LMS, a real theme and the real REST API were NOT part of this.

- `php -l` on every PHP file: no syntax errors (local PHP 8.3; code written for PHP 7.4).
- `php tests/Unit/AccessPolicyTest.php`: 44 of 44 checks passed, exit code 0 (0.3.0; 34 before).
- 0.3.1: `php tests/Unit/MigratorReadyTest.php` 19 of 19 (migrations 1-7 without gaps, target 7,
  `work_ready()` false for schema 0-5 / missing / junk and true for 6 and 7, migration 7's exact
  UPDATE, rerun with 0 rows is fine, a database error stops it); exit code 0.
- 0.3.1, outside the repo: the real home and work.js in headless Microsoft Edge with a fake API
  and a hostile test theme (capital headings, serif fonts, yellow links, list margins): learner
  90 of 90, preview 10 of 10, schema-not-ready 4 of 4. At 390 px (in an iframe): no sideways
  scroll on the home, activity and Tool Vault screens; every visible control at least 44 px; one
  column; top bar not sticky. Tutor LMS, a real theme and the real REST API were NOT part of this.
- 0.3.0: `php tests/Unit/ResponseValidatorTest.php` 40 of 40, `php tests/Unit/ItemRulesTest.php`
  39 of 39, `php tests/Unit/ContentFileTest.php` 38 of 38 (3 activities, 6 questions, 9 ideas,
  3 tools, every field filled), `node tests/Unit/route-math.test.js` 20 of 20; all exit code 0.
- 0.3.0 `node --check` on every JS file: OK.
- 0.3.0, outside the repo (not committed): the real `WorkController` with stubbed WordPress and an
  in-memory store, 27 of 27 (401, both 404 cases, conflict with the saved item, 422 field names,
  `request_id` replay, locked after submit, withdraw, revision 2, the test-panel probe).
- 0.3.0, outside the repo: the real chapter home and `work.js` in headless Microsoft Edge with a
  fake API, 70 of 70 (learner and preview: autosave timing, one request at a time, labels,
  route tool and result text, submit refused when empty, lock, edit/cancel/confirm, Escape
  order, focus return, conflict both ways, offline retry and close warning, session ended,
  different user not saved to, submitted elsewhere, Tool Vault, Activity 3 return, nothing in
  localStorage/IndexedDB, preview saves nothing). At 390 px (in an iframe): no sideways scroll,
  every visible button and field at least 44 px high. A WordPress theme, Tutor LMS and the real
  REST API were NOT part of this.
- 0.3.0 content check: every text in `content/chapter-01/v1.php` is in the brief word for word.
- `php tests/Unit/ShortcodeNormalizerTest.php`: 29 of 29 checks passed, exit code 0 (0.2.1, 0.2.2).
- 0.2.2: `node --check` on both JS files: OK.
- Class load check (all 25 classes and interfaces load without WordPress; migrations implement
  the interface).
- 0.2.1, outside the repo: WordPress 6.8 core `shortcodes.php` + `formatting.php` run with the
  normaliser in the the_content order (repair 9, wptexturize/wpautop 10, do_shortcode 11):
  U+00A0 after the tag printed the shortcode as text before the fix and rendered after it.

## Tests NOT RUN (need a WordPress staging site)

### Staging test (status)

Status: NOT RUN (0 of 27 steps done). The owner's single staging test; it replaces the separate NOT RUN lists
for 0.9.0 to 0.14.1 below (kept for reference). Written for 0.14.1: with 0.14.2 installed, step 3 shows 0.14.2
(schema 19), and the 0.14.2 one-font list below is run as well. Update the Status column (PASSED / FAILED, with
a screenshot for a failure) as each step is done, and the count above.

People: **You** (administrator), **Teacher** (instructor of the Thinking Quest course), **Learner A** (made-up,
enrolled) and **Learner B** (made-up, enrolled; steps 13 and 24). Use three browser windows so each stays signed
in. It follows Learner A from the first activity to the exam.

**A. Update (you)**

| Step | Check | Status |
|---|---|---|
| 1 | Hand check of `briefs\exam-answer-check.html` finished, every answer correct. | NOT RUN |
| 2 | Back up the staging database and files. | NOT RUN |
| 3 | Plugins > Update Now. The plugin shows 0.14.1 and Thinking Quest > Settings shows database schema 19. | NOT RUN |
| 4 | Thinking Quest > Private content: choose chapter 1 and the checked file, press "Check file", read the summary (10 questions, 30 versions, 100 marks), press "Confirm and store". It says "Stored as version N". | NOT RUN |
| 5 | Tutor LMS > Add-ons: switch on Google Meet. No Google account is needed. | NOT RUN |

**B. Activities and reviews**

| Step | Check | Status |
|---|---|---|
| 6 | Learner A: Home shows "of 18". Examination is locked and tells you what is left. | NOT RUN |
| 7 | Learner A: fill Activity 1, add one real file, submit. Activity 2 opens. | NOT RUN |
| 8 | Teacher: sign in. You land on Class overview. Activity 1 is waiting. | NOT RUN |
| 9 | Teacher: verify Predict, ask a question on Test, ask for an improvement on Check. | NOT RUN |
| 10 | Learner A: answer the question, improve Check, send again. Teacher verifies both. Learner A's progress goes up by 3. | NOT RUN |

**C. Messages, discussions, live class**

| Step | Check | Status |
|---|---|---|
| 11 | Learner A: "Ask your teacher" on Predict, send a question. Teacher gets the bell, answers. Learner A gets the bell. | NOT RUN |
| 12 | Learner A: write a post in Discussions. It says it waits for the teacher. | NOT RUN |
| 13 | Learner B cannot see the post. Teacher approves it. Now Learner B can see it. | NOT RUN |
| 14 | Teacher: plan a live class for today with a Meet link. Learner A gets the bell, sees "Next class" on Home and the class in Calendar. Cancel it: Learner A is told. | NOT RUN |

**D. Project and badge**

| Step | Check | Status |
|---|---|---|
| 15 | Learner A finishes Activities 2 and 3. Teacher verifies them. My Project opens. | NOT RUN |
| 16 | Learner A sends all 7 project stages. Teacher verifies them. | NOT RUN |
| 17 | Teacher: Thinking badges, give Strategic Planner with an explanation. Learner A sees the celebration once, the diamond on Home and the explanation in My badges. "Badges awarded" on Class overview shows 1. | NOT RUN |

**E. Examination**

| Step | Check | Status |
|---|---|---|
| 18 | Learner A: the exam is open. Begin, answer a few questions, leave, come back. The answers are still there. | NOT RUN |
| 19 | Learner A: answer most questions WRONG on purpose and submit. The page says it waits for the teacher and shows no score. | NOT RUN |
| 20 | Teacher: Examinations, mark the two written answers low, "Save as draft". Learner A still sees no score. Then "Release result". | NOT RUN |
| 21 | Learner A: sees a score below 70, the comments, and Correct / Not correct. The correct answers are NOT shown. Progress is 18 of 18. My learners still says "Not yet". | NOT RUN |
| 22 | Learner A: "Take Another Challenge". The questions are different. Answer correctly and submit. Teacher gives good marks and releases. | NOT RUN |
| 23 | Learner A passes. Home says "Ready for Chapter 2". The Eligible ring, My learners and Progress reports all count Learner A. Attempt 1 is still in "My earlier attempts". | NOT RUN |

**F. Reports and last checks**

| Step | Check | Status |
|---|---|---|
| 24 | Teacher: Progress reports, open Learner A, type a summary, reload: it is still there. "Print / Save PDF" prints only the report. Learner B has no Progress reports menu. | NOT RUN |
| 25 | Teacher: "Student demo" shows the learner view and nothing can be sent. | NOT RUN |
| 26 | Phone (a real one if you can): Learner A's Home, Activity 1 and the exam result are readable and nothing is cut off. | NOT RUN |
| 27 | You: switch "New Home dashboard" off. The old pages come back. Switch it on again: all the work is still there. | NOT RUN |

One font (0.14.2) — NOT RUN (owner, after the release; backup first):
1. Update Now; plugin 0.14.2; `tq_db_version` stays 19.
2. As a test learner: Home, Courses, an activity, Examination, My badges, Messages: menu, top bar, titles, cards,
   buttons and fields all in Nunito (browser tools > Computed > font-family starts with "TQ Nunito"); Network
   shows the font loaded from the plugin's assets/fonts and no request to fonts.googleapis.com.
3. As the instructor: Class overview, My learners, Examinations, Progress reports, one report and its print
   preview: all in Nunito; Tutor's icons still show.
4. The public site, the course builder and wp-admin look as before. Setting "New Home dashboard" OFF: pages as
   0.14.1.

Teachers see only their own classrooms (0.17.0) — NOT RUN (owner, after the release; backup first; made-up accounts only):
1. Update Now; plugin 0.17.0; `tq_db_version` = 22. Switch off: teachers and learners see exactly what they saw in 0.16.0.
2. Classrooms: VR 01 with made-up Teacher A (2 learners), VR 02 with made-up Teacher B (2 learners), one learner unassigned.
3. "Check and turn on": the page lists the unassigned learner and any instructor who leads nothing; confirm.
4. As Teacher A: Class overview, My learners, queue, Messages, Discussions, Live classes, badges, Examinations, reports
   and the bell show only VR 01 learners; the bar shows "VR 01 · time · 2 learners".
5. As Teacher A, paste a VR 02 learner's address (learner view, a message, a file link, an exam marking link): "not found".
6. As Teacher A, open Tutor's Students or Quiz Attempts: back on the Class overview with the short message.
7. Teacher B plans a live class: only VR 02 learners see it; a VR 02 learner's new topic is seen by Teacher B only.
8. As the unassigned learner: Home says "Your teacher and class time will appear here soon."; work opens as before.
9. Move a VR 01 learner to VR 02: Teacher A's old links now say not found; Teacher B sees the work at once; one
   notification each for the learner, Teacher A and Teacher B; no e-mail.
10. Change VR 01's teacher to made-up Teacher C: Teacher A loses VR 01, Teacher C sees it; set No teacher on VR 02:
    its live class has no Join link.
11. Give Teacher A a second classroom: "My classrooms" appears; choosing one narrows the lists.
12. Turn the switch off: everything is as in step 1.

Look fixes and Turn off confirm (0.17.1) — NOT RUN (owner, after the release; made-up accounts only):
1. Update Now; plugin 0.17.1; `tq_db_version` stays 22.
2. At 1440 and on a phone, as a made-up learner: the text under "Open VEXcode VR" has space above it; the arrows of
   "Open VEXcode VR" and "Official VEX activity" have a space before them; both practices: the maps do not touch
   Reset or "Position from START", and "Position from START" does not touch the compass.
3. Submit Activity 3 without ticking "I ran the program": the outline does not cover the "I"; the yellow help text
   has space on the left. Activity 2 Compare on a phone: "View test N" starts at the left edge.
4. Classrooms, switch on: click "Turn off": the confirm page opens and the switch is still on (reload the overview);
   "Keep it on" goes back; "Turn off" on the confirm page turns it off.

Classrooms (0.16.0) — NOT RUN (owner, after the release; backup first; made-up accounts only):
1. Update Now; plugin 0.16.0; `tq_db_version` = 21; Thinking Quest → Classrooms opens for an administrator only.
2. The counts: Enrolled learners = learners only (no teacher, administrator or parent); Assigned 0.
3. Create VR 01 to VR 04 with four made-up approved instructors, order 1 to 4, Ready for learners.
4. Assign: Preview next 6 → five to VR 01, one to VR 02; Confirm; a second Confirm says "already saved".
5. Preview next 6 more and Confirm: 5 / 5 / 2 / 0; the round text names VR 03.
6. In a second browser (another administrator) make a preview; confirm in the first one; confirm the second:
   refused, nothing saved; a new preview goes on correctly.
7. Exception: choose 3 learners for a classroom with 2 seats left (or fill one to 23 first): refused with the seats
   message; with 2 learners and a reason: placed.
8. Open roster → Preview move to another classroom → Confirm; the learner's work is still there.
9. Archive a classroom with learners: refused; remove them, archive: done; the history keeps the changes.
10. Pause a classroom: new placements skip it; Resume: it catches up first.
11. Change teacher (the list shows classrooms, learners and open reviews); set No teacher: "Needs teacher" warning.
12. Remove a made-up learner's enrolment in Tutor, reload Classrooms: the seat is free, their work is kept. As a
    teacher and a learner: everything looks exactly as in 0.15.0.

Activity corrections (0.15.0) — NOT RUN (owner, after the release; backup first; made-up accounts only):
1. Update Now; plugin 0.15.0; `tq_db_version` = 20.
2. A learner who started Activity 2 before the update: it opens with the same questions as before; save, submit.
3. New learner, Activity 1: "Blocks you'll use", Practice forward/reverse 100 and 600 mm, each try from START;
   submit: Home opens with one "... submitted!" message and "1 of 3 submitted".
4. Activity 2: three predictions, then each test; Compare shows Matched / Not matched / Waiting and the count;
   back on Predict the predictions are kept as text; submit.
5. Activity 3 Practice: 400, 400, right, 200 = "800 mm north and 200 mm east, in the northeast part of the map",
   facing East; Reset clears everything; the assessed answers are unchanged.
6. Activity 3 with the run box empty: Submit shows the notice; "Go to the checkbox"; tick; "Return to Submit
   activity"; submit: Home says all 3 submitted, "3 of 3 submitted · 0 of 3 verified", waiting; refresh: no
   second message.
7. Teacher: Activity 2 review shows the table; ask for changes on Predict; the learner's Home link opens that
   step and the predictions can be changed; resubmit.
8. Teacher verifies all three: the learner's Home shows "Your project is ready!" and Open My Project opens My Goal.
9. You: Settings > Robot picture: pick a square PNG, save: the robot shows it; Remove: the drawing is back. The
   teacher does not see the field.
10. Open VEXcode VR from a Test page: a new tab; back in the activity the draft and step are kept.
11. A phone: activities, practice compass, table and notice readable, no sideways scrolling.
12. Switch "New Home dashboard" off: Home and menus as 0.14.2, a submit stays on the activity; switch it on again.

The lists below (0.14.1 back to 0.8.0) are replaced by the staging test above for 0.9.0 to 0.14.1; kept for
reference.

Class overview fixes (0.14.1) — NOT RUN (owner, after the release; backup first; made-up accounts only):
1. Update Now; plugin 0.14.1; `tq_db_version` stays 19.
2. As the instructor, Class overview > Chapter progress: "Badges awarded" shows a number and a bar (no "Soon");
   it equals the learners in My learners with at least one badge. Revoke a test learner's only badge: the
   number drops by one.
3. With test learners in four states (everything verified and no challenge; waiting for marks; released below
   70; passed): the ring counts only the passed one, the same learners as "Eligible" in My learners and
   Progress reports.
4. Setting "New Home dashboard" OFF: pages as 0.14.0.

Progress reports (0.14.0) — NOT RUN (owner, after the release; backup first; Tutor 4.2.5 + Pro 4.2.5;
made-up accounts only; report PASSED / FAILED per line, with the 0.13.0 list if still open):
1. Take a database backup. If the 0.13.0 list has not been run: on Thinking Quest > Private content, upload
   the checked chapter file first and confirm "Stored as version N".
2. Update Now; plugin 0.14.0; `tq_db_version` = 19; table `tq_report_notes` exists; no notification appeared
   from the update.
3. Learner path (0.13.0 list steps 4-8): examination locked -> unlocked -> Begin -> draft -> leave and return
   -> Submit -> "waiting for marks"; teacher marks as draft -> Release; learner result and reviewed answers;
   retry after a result below 70; progress N of 18; eligibility "Ready for Chapter 2".
4. As the instructor: CLASSROOM > Progress reports lists every test learner with Verified N/18, the
   challenge (a total, "Pending" or "—"), Badges n/5, Progression; search and sort work.
5. Report opens one learner: name, "Chapter 1 · Progress report", the section table, history and teacher
   notes match what was reviewed and awarded.
6. Write a report summary, click outside the box: "Saved"; reload: still there. Paste more than 2000
   characters: refused with a message, nothing cut.
7. Print / Save PDF: the print preview shows only the report on white A4 pages, no menu or buttons, the
   summary as text.
8. My learners shows a Report link per learner; the learner view shows "Progress report".
9. Security: as a test learner, open the chapter page with #tq-t-reports: no report; a guest and an
   instructor of another course cannot read the reports (401/403).
10. Setting "New Home dashboard" OFF: pages exactly as 0.13.0 (Progress reports "Soon", no Report links); ON
    again: the saved summaries are still there.

Chapter examination (0.13.0) — NOT RUN (owner, after the release; backup first; Tutor 4.2.5 + Pro 4.2.5;
made-up accounts only; report PASSED / FAILED per line, with the 0.12.0 list if still open):
1. Take a database backup. On Thinking Quest > Private content, upload the checked chapter file (the one
   checked with `briefs/check-exam-answers.php`) and confirm it: "Stored as version N".
2. Update Now; plugin 0.13.0; `tq_db_version` = 18; tables `tq_exam_attempts` and `tq_exam_answers` exist; no
   notification appeared from the update.
3. Setting "New Home dashboard" OFF: learner and teacher pages exactly as 0.12.0 (Examination "Soon", progress
   N of 16).
4. Setting ON, as a test learner with open steps: Examination shows the lock and how many steps and stages
   are still to be verified; Home card "Locked". Verify all 9 steps and 7 stages as the instructor: the
   learner's Examination shows the intro and Begin; progress shows N of 18.
5. Begin: 10 questions; answer some, wait 3 s, leave the page and come back: "Continue your challenge" and the
   answers are still there. Submit with a gap: the missing questions are listed; answer all, Submit, confirm:
   "waiting for marks".
6. As the instructor: the bell shows the submission; Examinations lists the learner first as "Waiting for
   marks"; Mark opens the marking screen with the correct options and the written answers. Save as draft with
   some marks: the learner still sees "waiting". Release without all marks and comments: refused; with them:
   released, read-only.
7. As the learner: the bell shows "Your challenge result is ready"; the result shows the total, the teacher's
   comments and Correct / Not correct; "View reviewed answers" shows no correct option. View the page source:
   no correct options, reasons, criteria or model answers.
8. With a second test learner, answer wrongly and release below 70: "Take Another Challenge" starts attempt 2;
   attempt 1 stays under "My earlier attempts" and opens read-only; progress stays N of 18.
9. Eligibility: the passed learner's Home shows "Ready for Chapter 2"; My learners shows Progression
   "Eligible"; "Go to Level 2" is disabled with "Chapter 2 is being prepared".
10. Security: the second learner cannot open the first learner's attempt; a guest and an instructor of another
    course cannot open the Examinations list or the marking screen (401/403).
11. Student demo and staff preview: the intro with Begin disabled and the note; nothing is sent.
12. Setting OFF again: pages as 0.12.0; ON again: results are still there.

Thinking badges and My learners (0.12.0) — NOT RUN (owner, after the release; backup first; Tutor 4.2.5 +
Pro 4.2.5; made-up accounts only; report PASSED / FAILED per line, with the 0.11.0 list if still open):
1. Update Now; plugin 0.12.0; `tq_db_version` = 17; table `tq_awards` exists; no notification appeared from
   the update.
2. Setting "New Home dashboard" OFF: learner and teacher pages exactly as 0.11.0 (My badges "Soon", no
   Thinking badges or My learners menu items).
3. Setting ON, as the course instructor: ASSESSMENT > Thinking badges shows every enrolled test learner x 5
   badges; CLASSROOM > My learners lists them with progress, waiting, messages, badges and last activity;
   search and sort work; a row opens the learner view.
4. Verify a test learner's project Stage 1, then in Thinking badges press the learner's Strategic Planner
   slot: "Look for" shows; Stage 1 is listed and shown read-only on the right.
5. Pick Independent, write a 19-character explanation: refused; write 20+ characters, Award: the slot shows
   the diamond; press Award twice quickly on another badge: one award only.
6. As the learner: the bell shows "You earned the Strategic Planner badge!"; Home shows the diamond after
   the progress bar and the celebration card; Great! removes it and it does not come back after a reload.
7. Learner My badges: 1 of 5, "Your teacher wrote" with the explanation, "Not yet" for the others, My
   history chapters 1-6; no "Look for" text anywhere in the learner's page source.
8. Instructor: open the earned slot, Revoke without a reason: refused; with a reason: the slot is empty; the
   learner gets no new notification; a second instructor (not the awarder, not an admin) sees no Revoke.
9. Security: a second learner, a guest and an instructor of another course cannot open the grid or award
   (403/401); the learner view "Award a badge" button opens the picker; Class overview "Learners" card opens
   My learners.
10. Student demo and staff preview: My badges shows the read-only sample with 2 badges and nothing is sent;
    with the operating system's "reduce motion" on, the celebration card does not move.

Messages and discussions (0.11.0) — NOT RUN (owner, after the release; backup first; Tutor 4.2.5 + Pro 4.2.5;
made-up accounts only; report PASSED / FAILED per line, with the 0.10.0 list if still open):
1. Update Now; plugin 0.11.0; `tq_db_version` = 16; the five `tq_threads` ... `tq_post_replies` tables exist;
   no notification appeared from the update.
2. Setting "New Home dashboard" OFF: learner and teacher pages exactly as 0.10.0 (Messages "Soon", Discussions
   links to Tutor's Q&A, no new bell items).
3. Setting ON, as a test learner: Activity 1, Predict step: "Ask your teacher" opens the side panel; send a
   question. Esc closes it and focus returns to the button.
4. As the course instructor: the bell shows "New message from ..."; Messages menu count; the inbox lists the
   conversation first; opening it shows the learner's work on the right; reply.
5. As the learner: the bell shows "Your teacher replied"; Messages lists it unread; opening it clears the
   counts; "Go to my work" opens the Predict step.
6. Instructor: open a step review, press Message, type without sending, then press Verify: "Send or clear your
   message first." appears and nothing is saved; Clear, then Verify works.
7. Learner: Discussions, New post: "Waiting for your teacher"; a second test learner cannot see it.
8. Instructor: Discussions > Waiting: Approve; the author gets "Your post is now shared with your class";
   another learner replies; Hide reply and Hide post work; Tutor Q&A is still under Course tools.
9. Security: a second learner, a guest and an instructor of another course cannot open the first learner's
   conversation (403/401); posting a 2001-character message is refused.
10. Student demo and staff preview: Messages and Discussions show the read-only sample notes and nothing can
    be sent; Class overview shows the Messages and Discussions cards.

Live classes (0.10.0) — NOT RUN (owner, after the release; backup first; Tutor 4.2.5 + Pro 4.2.5;
made-up accounts only; report PASSED / FAILED per line, with the 0.9.3 list if still open):
1. Update Now; plugin 0.10.0; `tq_db_version` = 15; tables `tq_sessions` and `tq_notifications` exist.
2. Setting "New Home dashboard" OFF: learner and teacher pages exactly as 0.9.3; no bell, no Live Classes.
3. Setting ON, as the course instructor: Live classes screen; plan a class (title, date, time, length, Meet
   link). A wrong link is refused with a clear message.
4. As an enrolled test learner: the bell shows "New live class"; Home shows Next class; the Live classes
   screen shows "Opens at ..." until 10 minutes before the start.
5. Within the window: Join opens the Meet link in a new tab; after the end, "Finished".
6. Edit the time, then cancel: the learner gets "changed" and "cancelled"; the cancelled class stays in the
   teacher's list.
7. Google Meet add-on ON: the class appears in Tutor's Calendar; cancelling removes it. Add-on OFF: no
   `tutor-google-meet` post is created.
8. Class planned for today: one "Live class today" (WP Crontrol shows `tq_live_reminder`); no e-mail unless an
   e-mail type is ticked; another learner, a guest and a non-instructor cannot read or change it (404/401).

Owner comments (0.9.3) — NOT RUN (owner, after the release; backup first; Tutor 4.2.5 + Pro 4.2.5;
report PASSED / FAILED per line, with the 0.9.0 and 0.9.2 lists if still open):
1. Update Now; plugin 0.9.3; schema 14 unchanged.
2. Instructor with no course: notice page; Class overview, Activities and My projects disabled;
   Courses, Announcements and Profile work. Assign them, reload: normal Class overview.
3. Top bar shows "Student demo". Clicking it gives the demo note and "Back to teacher view". Courses in
   the demo shows navy learner chrome and big cards, with no Wishlist or Quiz Attempts tabs.
4. As the test learner: big course cards with Start/Continue; no Notes item; Calendar and Settings in
   our colours.
5. Wide screen (50% zoom): no empty band on Home, Courses, chapter page, Tool Vault and Class overview;
   the face and the castle are whole.
6. Activity 1 and the teacher review screens are capped.
7. Setting OFF: as 0.7.1.
8. Phone 390: Courses one card per row; notice page readable.

Staff dashboard completed (0.9.2) — NOT RUN (owner, after the release; backup first; Tutor 4.2.5 +
Pro 4.2.5; report PASSED / FAILED per line, with the 0.9.0 list if not yet sent):
1. Update Now; plugin 0.9.2; schema 14 unchanged.
2. Log out. Sign in at /wp-login.php as yourself with no redirect: you land on Class overview.
3. Open /dashboard/: Class overview again. Open /dashboard/?tq_tutor_home=1: Tutor's Home inside the
   navy shell, Tutor statistics visible.
4. Menu: Course tools folds and unfolds and remembers it after reload; Courses, Quiz Attempts,
   Assignments, Certificate, Analytics open inside the shell with our colours; the course builder
   opens in Tutor's own look.
5. Announcements, Discussions, Live Classes (or Soon) under Communication; Profile, Settings, Log out.
6. Shrink the window to about 700px tall: the menu scrolls, the rocket disappears, the current item
   is visible. Same on a learner account.
7. As the test learner: menu unchanged except Notes now sits after Tool Vault; Home and activities as
   before.
8. Second admin WITHOUT private access, or a teacher of another course: Tutor's normal dashboard,
   no redirect.
9. Turn the Home setting OFF: no redirects, Tutor's own dashboard for everyone. Turn it ON again.
10. Phone width 390: phone bar Class overview, Activities, Discussions, Courses, More.

Staff dashboard (0.9.1) — NOT RUN: WordPress staging with Tutor 4.2.5 (and Tutor Pro if present),
real devices, real keyboard and screen readers. Setting on, schema 14, made-up accounts only:
(1) the course instructor logs in on wp-login without redirect_to: lands on the Class overview;
(2) the same with redirect_to = wp-admin: wp-admin opens; (3) Tutor's pop-up/AJAX login on the
dashboard: lands on the Class overview, a second dashboard visit within 15 seconds shows Tutor's home
in our shell, after 15 seconds the Class overview again, never a loop; (4) Courses, Quiz Attempts,
Announcements, Discussions, Profile and Settings open with the navy menu and slim bar, Tutor's
buttons and forms still work (create course, quiz review, announcement add, Q&A reply, profile save);
(5) Course tools opens and closes, the choice stays after reload; (6) Switch to learner view gives
Tutor's learner dashboard as in 0.9.0, Tutor's own switch brings the instructor view back; (7) an
administrator without private access and a learner: unchanged; (8) a short window (about 700px high):
the menu scrolls, Log out reachable, current item visible; (9) phone 390: bar and More list work;
(10) dark mode and high contrast in Tutor: no restyle, menu readable; (11) setting off: exactly 0.9.0.

Teacher workspace and step reviews (0.9.0) — NOT RUN: WordPress staging with Tutor 4.2.5, real
devices, real keyboard and screen readers. Before: database backup. Update Now; plugin 0.9.0;
Settings shows schema 14; setting on. With made-up learner accounts only: (1) learner fills Activity 1
(one small file on Test) and submits: Home "0 of 16 verified", chips "Sent to teacher"; (2) teacher
(administrator with private access): Tutor dashboard shows "Thinking Quest", it opens the Class
overview; (3) Ready shows ONE row "Activity 1 · 3 steps ready"; (4) Verify Predict, ask a question on
Test, ask to improve Check; (5) learner sees Verified / question with reply box / "Please improve this
step" with only Check editable, replies and resubmits; (6) teacher: Replies 1 row (Test), Ready 1 row
(Check), verifies both, item Verified, tabs empty; (7) learner Home "3 of 16 verified", Activity 2 open,
project locked, typing in a stage shows the lock and saves nothing; (8) withdraw on Activity 1 refused;
(9) administrator without private access or another course's teacher: no menu item, teacher page
refused; (10) setting off: 0.7.1 teacher view and learner pages, Activity 1 still Verified, then on
again; (11) phone width 390: cards stack, queue is a list, bottom bar works.

Staff preview = learner view (0.8.4) — NOT RUN: WordPress staging with Tutor 4.2.5 and Tutor Pro,
real devices, real keyboard and screen readers. On staging, with the setting on, as an instructor
and as an administrator (with and without private access, one on a Modern account), not enrolled in
the course, on the mapped lesson: navy learner menu (no instructor items), slim bar, blue Preview
note on every screen, Home inside the page with Activities 2-3 Locked and the first name; type in an
activity, reload: nothing kept; no new rows in `tq_places` / `tq_progress` / `tq_items` and no new
user meta; Teacher opens today's teacher view and Learner comes back; Profile, Settings, Courses
open the staff member's own pages; Log out. With the setting off: the 0.7.1 preview.

One app shell on the lesson page (0.8.3) — NOT RUN: WordPress staging with Tutor 4.2.5 and Tutor Pro,
real devices, real keyboard and screen readers. On staging, as a Home learner on the mapped lesson:
navy menu and slim bar at 1024px and wider, phone bar below; every menu link saves first; switch the
network off, change a text, choose Home: the alert shows, choosing Home again leaves; Tool Vault item
opens this chapter's vault; More list with Escape; Course lessons list; Tutor's lesson header not
visible. As a Modern learner, a teacher (and teacher preview) and an administrator: the lesson page
as in 0.8.2.

Slim top bar and pilot menu (0.8.2) — NOT RUN: WordPress staging with Tutor 4.2.5 and Tutor Pro,
real devices, real keyboard and screen readers. On staging, as a Home learner: no bell, no avatar
menu; bar title on Home, Courses, Discussions and Calendar; menu order and Soon items; Log out
signs out without a "Do you really want to log out?" page; Profile and Settings open Tutor's
account pages and their back arrow returns to /dashboard/; phone bar and "More" list; dark mode
and high contrast. As a Modern learner, a teacher and an administrator: Tutor's header and menu
as before. Check the learner menu for Tutor Pro items not in the list (they should appear after
Discussions).

Home look closer to the pilot (0.8.1) — NOT RUN: WordPress staging with Tutor 4.2.5 (and Tutor Pro),
real devices, real keyboard and screen readers. On staging: navy menu on Home, Courses,
Discussions, Calendar and Settings for a Home learner; Tutor's own menu for a Modern learner, a
teacher and an administrator; logo with and without a dark-mode brand logo; profile card below
Home with Profile Completion on; phone bar and "More" list; Tutor Pro's notifications panel.

New Home dashboard (0.8.0) — NOT RUN: WordPress staging, real devices (phone, tablet, computer)
and screen readers. Staging list (take a database backup first):

- Back up the database. Install the 0.8.0 zip; check `tq_db_version` = 13 and that `tq_places`
  exists; with the setting off, the learner dashboard and the mapped lesson look exactly as in
  0.7.1.
- Settings: the Quest course shows "(always included)"; tick one ordinary test course; switch the
  setting on; the audit shows `home_dashboard_changed` and `home_courses_changed`.
- Test learner in the Quest course only (synthetic email): Tutor dashboard opens Home in Kids
  mode; Tutor's greeting hidden, hero greets once; Tool Vault in the menu after Courses (also in
  Tutor's phone menu); hero button, activity rows, locks, project card, exam card, Vault chips.
- Kids/Modern: change only the text size -> still Kids; choose Modern -> Tutor dashboard; log out
  and in -> still Modern; choose Kids -> Home; Reset -> Kids.
- Learner in the ticked ordinary course only: Home with the course card, Tutor's course progress,
  next lesson button, no Tool Vault item; finish a lesson, submit an assignment -> the button moves
  on; finish the course -> completion message.
- Learner in an unticked course only: Tutor's own dashboard, Modern (no Kids default).
- Learner with both: switch courses (no page reload), log out and in -> last course returns.
  `?tq_course=` with another course id -> own default.
- Administrator and instructor accounts enrolled as learners: Tutor's dashboard, no Kids default.
- Mapped lesson as a Home learner: no left menu, "← Dashboard" and "Course lessons"; Activity 2
  prediction 2 -> Tool Vault -> "Return to Activity 2" -> same page; "← Dashboard" -> Home ->
  Continue -> the same page; turn the network off, type, "← Dashboard" -> stays with the text and
  "Try again"; Back from Home returns to the activity, an empty lesson address goes to Home once.
- Activity 3: choose a square and a direction, leave and come back -> both kept.
- Tutor dark mode, high contrast and text size 150% on Home; a phone (picture: only the 800px file
  in the network panel), a tablet and a computer; keyboard and a screen reader on the selector.
- A page cache or CDN must not cache Home (`DONOTCACHEPAGE`, no-cache headers).
- Rollback rehearsal on staging only: install 0.7.1 -> learners see Tutor's dashboard and the
  0.7.1 lesson; work, reviews and places kept; install 0.8.0 again -> Home and saved places back.

Workspace reference look (0.7.1):

- Not tested on a real WordPress / Tutor LMS site, with a real keyboard on a real device, or with
  a screen reader.
- As a test learner on the mapped lesson at 1440, 1024 (220px menu open) and on a phone: top bar
  selector name, My chapter home, own feedback only, continue button, Tool Vault, My activities
  (list on the left at 1440, 3-column row at 1024 and on phones; lock reasons readable).
- Opening an activity with a mouse or a tap shows no focus box; with the keyboard it does.
- Staff preview: no feedback, no position saved.

Learner workspace (0.7.0):

- Not tested on a real WordPress / Tutor LMS site, with a real keyboard, or with a screen reader.
- After the update: `tq_db_version` = 12, Environment shows the upload limits and private
  content lines; chapters 2-6 appear disabled.
- As a test learner on the mapped lesson: menu at 1440 and 1024, drawer on a phone, Tutor's
  lessons overlay, resume after leaving and coming back (also closing the tab), Tool Vault,
  My activities, My project; preview as a teacher saves no position.
- As an administrator: Private content upload with a made-up file, confirm, cancel, a second
  version, expiry after 30 minutes, the typed delete-all on staging only.
- Teaching -> Review work opens the teacher page.

Activities redesign (0.6.0):

- After the update: `tq_db_version` = 11, Environment shows "database schema 11/11"; learners
  with started activities keep the old screen for those; a new test learner gets the new screens.
- As a test learner: all three activities from start to submit, the locks, Practice here, a WebP
  and a project file as evidence, withdraw and edit, two tabs (conflict), preview as a teacher.
- As the course instructor: version 2 and version 3 cards side by side; the phone item picker on
  a real phone; Verify / Ask to revise / Reopen on a version 3 card.
- A real upload through WordPress (the tests stub `is_uploaded_file`).
- The delete tool on a staging test learner (never on real learners).

Teacher dashboard fix (0.5.1):

- After the update, as the course instructor on Activity 1 with Waiting selected: Verify one
  learner; the confirmation shows about 2 seconds, the card leaves, focus is in the next
  learner's comment box, and Waiting / Verified counts, the left list and the tiles change
  without a reload; the learner appears under Verified. Same for Ask to revise and Reopen
  (Revise requested).
- Review the last waiting card of an item: "All caught up on this item" with the Next button;
  the item does not change by itself; Next opens the named item on Waiting.
- Leave the dashboard and open it again: first item with waiting work, on Waiting.
- Two browsers (two teachers) on the same card: the second sees the message about 4 seconds,
  then the card leaves Waiting.
- With a screen reader, the confirmation is read out.

Teacher dashboard (0.5.0):

- After the update: `tq_db_version` = 10, table `tq_reviews` exists, Environment shows
  "database schema 10/10".
- As the course instructor: the Teacher tab opens the dashboard; counts match the learners'
  work; filters, search and paging; Verify, Ask to revise (comment required), Reopen for
  revision; focus moves to the next card; evidence downloads; per-learner view.
- As a test learner: Ask to revise unlocks editing and shows the feedback box with the comment;
  resubmit appears as attempt 2 for the teacher; Verify shows "Your teacher reviewed your
  work!"; three verified activities unlock the project; verified stages count in n/7.
- Administrator with private access: dashboard opens, `private_reviews_viewed` in the audit
  log. Administrator without private access (not the instructor): no Teacher tab, REST 404.
- An instructor of another course gets 404; an unenrolled or pending learner is not listed.
- Two teachers on the same card: the second sees "can no longer be reviewed", nothing saved.
- Staging Test tools: "Submit all activities" for a test learner; hidden on production.
- Phone (390px) and Tutor's sidebar open / closed: no sideways scrolling.

Final Project (0.4.0):

- After the update: `tq_db_version` = 9, tables `tq_item_files` and `tq_submission_files`
  exist, Chapter 1 publishes content version 2, Environment shows "database schema 9/9".
- With the site set to staging (`WP_ENVIRONMENT_TYPE`), as an administrator: Settings → Test
  tools appears; with a test learner who submitted the three activities, "Mark activities
  verified" unlocks the project (green note, Submit enabled), "Set back to submitted" locks it
  again; both appear in the log with ids only. On a production site the box is absent.
- As an enrolled test learner on Chrome, Edge, Firefox and Safari (macOS and iPad), at 1440, 1024
  and 390px with the real theme: home card states, project list, each stage; drafts saved
  before unlock; Submit disabled until unlocked; stage 3 planner and map, stage 4 builder,
  stage 5 experiments with a file each, stage 6 upload (`.vrblocks`, `.vrpython`, Safari
  `.txt`; screenshot refused); submit, Edit response, Next.
- As the course instructor and an administrator with private access: download a submitted
  stage 6 file and a frozen experiment file; not before submission or after Edit response.
- Two tabs, lost connection and ended session on a stage (same messages as the activities).
- Screen readers: stage cards as a list, map described ("Castle pathway, n marked visits"), step
  buttons named "Edit step 2" etc.

Tool Vault like V1.5 (0.3.7):

- On staging with the real theme, learner and administrator, at 1440, 1024 and 390px: layout as
  in V1.5, the top bar unchanged, content below it; the button opens VEXcode VR in a new tab.
- Screen readers: the eyebrow is read in normal case, the tools as a list of 3, the button with
  "(opens in a new tab)".

Evidence file and save bar (0.3.6):

- On staging: Settings → Evidence files says "protected" (Apache) or explains the nginx rule;
  open the test URL of a stored file directly in a browser and confirm it is refused.
- Real uploads by an enrolled test learner on Chrome, Edge, Firefox and Safari (macOS and iPad):
  `.vrblocks` and `.vrpython` saved from VEXcode VR, Safari's `.vrblocks.txt`, a PNG and a JPG
  screenshot; replace, Remove, download; wrong type and too big messages.
- The server's PHP limits (`upload_max_filesize`, `post_max_size`) of at least 5 MB, or the
  smaller limit shown in Settings and used by the picker.
- Submit with a file, then withdraw and replace: the submitted file stays on disk.
- Instructor and administrator download once a Phase 3 teacher screen exists (only the REST
  route was tested); the audit log entry for an administrator view.
- Sticky save bar on the real theme and Tutor lesson page at 1440, 1024 and 390, on a phone
  with the on-screen keyboard open, and with a screen reader (picker label, status line).

Activity screen like V1.5 (0.3.5):

- On staging with the real theme and admin bar, learner and administrator, at 1440, 1024 and
  390px: the activity screen starts fully below the admin bar (header with "← Back", "Activity
  N", title fully visible), the admin bar stays usable, Tool Vault screen likewise below it.
- All 3 activities: layout as in V1.5, route map shown from the start, route stacks on phones,
  save bar pill and "Saved at" text update while typing, submit and edit-after-submit work as
  before, preview note placement.
- Screen readers (NVDA or VoiceOver): route controls still announce Block type / Direction /
  Amount; step arrows are not read.
- A phone with the admin bar in absolute mode (600px or less) after scrolling the page before
  opening an activity (the screen starts where the admin bar ends, or at the top if it is
  scrolled away).

Lesson bar in <body> (0.3.4):

- The mapped lesson on staging with the real theme, learner and administrator, at 1920, 1366
  and 390px, Tutor's sidebar open and closed: one navy bar across the whole window under the
  admin bar, no white band, preview banner, eyebrow, title and Ages pill visible, content
  centred, ← to the course page, ☰ opens the drawer (992px or less).
- To confirm the cause on staging (read-only, in the browser console on the 0.3.3 page): list
  the bar's ancestors whose transform, filter, will-change or contain is not "none".

Lesson top bar (0.3.3):

- The mapped lesson as a learner and as an administrator, sidebar open and closed (Tutor's «
  button), at a desktop and a laptop window: no white Tutor bar, no gap above our bar, page header
  fully visible on load, sidebar below our bar, ← opens the course page.
- A tablet / phone width: ☰ opens Tutor's course drawer, its × closes it, focus moves into the
  drawer and back.
- Another lesson of the course: Tutor's bar and back arrow as before.
- If Tutor's "show theme header" option is on in the learning area: our bar below the theme
  header (written from Tutor's CSS only).

Desktop layout fix (0.3.2):

- In the mapped lesson with Tutor's real sidebar open and closed, at a wide desktop and a laptop
  window: top bar on one row, brand text hidden only when needed, robot not covered, hero and
  progress stacked when the sidebar makes the panel narrow, no sideways scroll.
- Hover an Exam / Badges / Teacher tab: tooltip "Opening soon"; a screen reader reads the tab
  name and "Opening soon".
- A real phone (390px): two-row top bar, tabs scroll, drawing under the card.

Phase 2 fix (0.3.1):

- Update from 0.3.0: Environment shows "database schema 7/7"; the eyebrow reads "FOUNDATION
  PROGRAMME 2027 · CHAPTER 01"; a programme title changed by hand is left alone.
- The home matches V1.5 on a computer and at 390 px: top bar, header, two columns (one on a
  phone), badge strip with the learner's first name, rows, Phase 2 / 3 cards with disabled
  "Opening soon" buttons; no robot hero, no "Hi <name>", no Tool Vault card.
- Top bar sticky below Tutor's top bar (and the admin bar) while scrolling the mapped lesson; not
  sticky on a phone; tabs scroll sideways inside the bar on a phone.
- Teacher tab: shown to the course instructor and an administrator, not to a learner.
- Top bar on the activity and Tool Vault screens: Chapter 1 closes, Tool Vault opens, the verified
  count matches the home.
- Another Tutor lesson and the course sidebar look unchanged.

Phase 2 (0.3.0):

- P2.1: submit only Activity 1. Refresh, then sign in on another device: same state. Cancel an
  edit once, then confirm an edit and submit again. Both navigation bars work.
- P2.2: run a route, save, reload: the blocks are still there. Finish Activity 3 and return to
  the overview. Use only the keyboard. Check a 390 px phone screen.
- Two tabs on the same activity (conflict choices), a lost connection (retry, warning on close),
  and a session that ended (sign in in a new tab, Try again).
- A second learner cannot see or change the first learner's work (test panel: 404).
- Administrator preview saves nothing (no rows in `tq_items`). Another Tutor lesson looks
  unchanged.
- Update from 0.2.4: migrations 4-6 run once, `tq_db_version` = 6, version 1 published and linked;
  running again changes nothing. The SQL, the transactions and `INSERT IGNORE` were never run on
  MySQL/MariaDB (no database on the build machine).
- The activity screen above Tutor's learning area, the admin bar and the real theme (no theme CSS
  leaking in); assets on the mapped lesson when Tutor loads content by AJAX.
- Instructor / administrator / guest REST answers for the four new routes; `no-store` header.

Phase 1 and earlier:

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

Chapter examination (0.13.0):

- The examination reads the newest stored private version of the chapter; uploading a new version changes
  only attempts started afterwards.
- A learner who passed cannot start another attempt; a released result cannot be changed (an administrator
  would need to correct it in the database).
- "Go to Level 2" stays disabled until Chapter 2 exists.
- After a rollback to 0.12.0, examination bell items stay and open the chapter page only; attempts and marks
  stay in the two tables untouched.

Thinking badges and My learners (0.12.0):

- Evidence is limited to verified project stages (as in the brief's Evidence column); activity steps cannot
  be picked as evidence.
- My history counts badges per chapter position of the same programme; chapters 2-6 are placeholders, so they
  show "Not started" until they get content.
- "Last activity" is the latest saved place or submission in the open chapter; reading a page is not counted.
- After a rollback to 0.11.0, badge bell items stay and open the chapter page without My badges; awards stay
  in `tq_awards` untouched.

Messages and discussions (0.11.0):

- New messages arrive by polling (every 30 s while a conversation is open, the menu counts on page load);
  there is no push.
- The learner's work beside a teacher's conversation shows only for conversations in the chapter that is
  open; others show a link to their chapter.
- General (course-level) conversations exist in the REST API only; no screen starts one yet.
- After a rollback to 0.10.0, message and discussion bell items stay and open the chapter page only.

Live classes (0.10.0):

- After a rollback to 0.9.3, mirrored Google Meet posts stay in Tutor's Calendar until deleted there or
  cancelled after reinstalling 0.10.0.
- On a lesson screen the slim bar exists twice (the screen carries a copy over the chapter, as since
  0.8.3); only the visible bell is in the Tab order, but the rest of the covered bar is still reachable by
  Tab, as in 0.9.3.
- Notifications are polled (no push); a new one shows within the poll interval or on returning to the tab.

Owner comments (0.9.3):

- Not verifiable without the Tutor Pro source: the key of Pro's learner "Notes" item (hidden by key
  list or title, as in 0.9.2), Pro's own learner pages and Courses markup, and how real Tutor's kids CSS
  looks in the demo (checked against Tutor 4.2.5 free CSS on mock pages).
- The Student demo on Tutor pages uses the staff member's own Tutor account: anything saved on
  Tutor's own pages (profile, settings, discussions) is saved to that account. The note says so.
- An instructor without a course has no chapter to preview, so no Student demo button; Tutor's own
  switch still shows Tutor's learner pages in our learner chrome.
- Home hero from 1600px with a very long name or chapter line: the hero grows taller and the picture
  stays 3:1 at the bottom right, with navy above it.

Staff dashboard completed (0.9.2):

- Not verifiable without the Tutor Pro source: the key of Pro's learner "Notes" item (matched by key
  list or title), the markup and scripts of Pro pages (Assignments, Certificate, Analytics, Zoom,
  Google Meet, bundles; checked only on Pro-like mock pages), and Tutor's instructor Home statistics
  markup under the escape hatch (not restyled).
- In Tutor's dark and high-contrast modes the restyle is off by design; Tutor's own active tab there
  measures about 3.3:1 (dark) and 4.3:1 (high contrast) on the mock pages — Tutor's colours, not ours.
- The 0.9.0 "Thinking Quest" item was a Tutor dashboard rewrite slug; it is no longer added. The old
  slug is harmless and needs no flush.

Staff dashboard (0.9.1):

- The loop guard means a second visit to Tutor's dashboard home within 15 seconds shows Tutor's
  instructor home inside our shell (by design, so a redirect can never loop).
- Account pages (Profile, Settings) use Tutor's own layout without the dashboard sidebar; they get the
  light restyle only, not the navy menu.
- Tutor Pro "Notes" and other Pro items are listed under Course tools as Tutor names them; not checked
  with Tutor Pro on a real site.
- `TutorAdapter::discussions_url()` is no longer used by the menu (Discussions uses Tutor's own menu
  url).
- Menu links in the chapter view still leave without the unsent-comment check (as in 0.9.0).

Teacher workspace and step reviews (0.9.0):

- Differences from the pilot: Activities is the review queue (the pilot lists activity cards); the step
  review is one card per learner with three step boxes (the pilot uses a learner x step table); tab
  order Ready, Clarify, Revise, Replies; no mail icon and no Live class button; My learners,
  Examinations, Thinking badges, Messages and Progress reports are Soon; Examinations card shows "–".
- Discussions opens Tutor's Q&A page without a course filter. In the teacher workspace the menu links
  leave without the unsent-comment check.
- "Learners started" counts learners with at least one sent item or saved work.
- Rollback to 0.8.4: see Decisions (questions show as "clarify"; withdraw and locked stage drafts are
  allowed there). No data is lost.

Staff preview = learner view (0.8.4):

- Differences from the real learner page: the activity list shows no lock or status text (activities
  stay open, read-only, as in earlier previews) while the preview Home shows Activities 2-3 Locked;
  no save bar; the Learner/Teacher switch in the slim bar (instructor or administrator with private
  access); the blue Preview note; on phones the chapter picker is narrower because of the switch.
- Staff enrolled in the course are learners to Tutor's student view and get a real record (see
  Decisions). Do not enrol staff in learner courses.
- Rollback to 0.8.3: install the 0.8.3 zip; no data change (no migration, nothing stored).

One app shell on the lesson page (0.8.3):

- Compared with the 0.7.1 reference pictures: the menu holds the dashboard items (no My chapter, My
  activities, My project, Examination or local profile rows); the rocket picture shows at the bottom
  of the menu when the window is at least 900px tall; the slim bar has no Learner/Teacher switch;
  activity text renders slightly larger in the test pages (Tutor's Kids mode sizes), as in 0.8.2.
- The Tool Vault item is never shown as current on the lesson page until it is chosen (no item is
  current on an activity).
- Rollback to 0.8.2: install the 0.8.2 zip; no data change (no migration, nothing stored).

Slim top bar and pilot menu (0.8.2):

- Tutor Pro's source was not available: its live-class keys (`zoom`, `google-meet`) and any other
  learner items were not seen; unknown items are kept after Discussions.
- Home learners lose Tutor's "Become an Instructor" link and the Learner/Instructor switch from the
  avatar menu (staff are not Home learners, so they keep both).
- Tutor's screen-reader heading on Home still says Tutor's title; the visible bar says "My learning".
- My badges, Messages and Live Classes (without an add-on) are "Soon" until later releases.

Home look closer to the pilot (0.8.1):

- Tutor's Kids menu icons cannot take the text colour without losing their drawing (Explore would
  become a plain disc); they are shown in grey tones.
- At exactly 768px wide Tutor shows no menu at all; we keep the phone bar for Home learners only.
- The Settings page is not in Tutor's menu, so no item is current there (as in Tutor).
- Tutor Pro's notifications panel is not styled (source not available).
- The Tool Vault note is a fixed sentence ("Explore your robot blocks.") for every chapter.
- Rollback to 0.8.0: install the 0.8.0 zip; no data change (no migration, nothing stored).

New Home dashboard (0.8.0), differences from the plan and the pilot:

- Activity 2 trial tabs are 1-4 (the 4th is Compare), not 1-3; a bad position is 400, not 422.
- Home's panel comes from a POST REST route (`home/panel`) so the selector needs no reload.
- Not built from the pilot: messages, badges, live class and "learn at your own pace" cards; the
  exam card shows "Coming soon" (not "Locked"); the project heading is always "My project"; the
  start pill says "Ready". The same hero picture is used for every course.
- Tutor's dashboard column is narrower than the pilot's page, so on computers the hero picture
  is cropped more (the girl stays in view; the castle sits behind the text fade).
- Activities stay sequential (owner decision); the guide's "any order" rule is not used.
- Known limit: at most 3 activities per chapter (`ItemRules` fixes three activity keys); a chapter
  with more than 3 needs `ItemRules` changes first (a made-up 2-activity chapter works).
- The Kids default filter has no user id in Tutor 4.2.5, so it applies to the current user only.
- Tutor saves preferences only when its form posts at least one changed field; Tutor's form always
  posts theme and text size, so a Modern choice is stored. A custom form that posts only
  `learning_mood` equal to the site default would not reach our filter (Tutor returns early).
- A database error inside a provider (for example a missing table) does not throw in WordPress,
  so Home shows empty activity states rather than the error state.
- Rollback steps to 0.7.1: (1) back up the database; (2) install the 0.7.1 zip from the v0.7.1
  release (Plugins -> Add New -> Upload Plugin -> Replace current with uploaded); (3) do not lower
  `tq_db_version` (it stays 13; 0.7.1 ignores schema 13 and `tq_places`, round trip tested); (4) check a
  learner sees Tutor's dashboard and the 0.7.1 lesson with their work. To come back, install 0.8.0 again.
- Rolling back to 0.7.1: Tutor's dashboard returns for everyone; learners on our Kids default (no
  stored mood) go back to the site's learning mode; learners who chose Modern stay Modern.
  `tq_places`, `tq_home_course` and the two settings stay unused; nothing is deleted. Do not lower
  `tq_db_version` by hand.

Workspace reference look (0.7.1), remaining differences from the reference:

- My activities: status and lock text in the row is 12px instead of 11px and wraps; a sent
  activity keeps a small tick in the row (the reference hides badges there); the "Chapter 1 ·
  learner" line under the progress bar is left out (the name is in the top bar); the reference's
  message box below the activity is not shown (messages are "Opening soon").
- At 1024 and on phones each block row of Activity 3 step 3 uses two lines (as in 0.6.0).
- The activity list follows the area rule exactly: at window widths 951-960 (menu as a drawer)
  the list is on the left again; the row shows from 961 to 1170 and at 950 or less.
- Learner/Teacher switch and "Prototype" pill of the reference are not in the learner view.
- Rolling back to 0.7.0: no data change (no migration); the 0.7.0 look returns.

Learner workspace (0.7.0):

- Rolling back to 0.6.0: 0.6.0 lists the placeholder chapters 2-6 as ordinary (unmapped)
  chapters; positions and private content stay and are used again by 0.7.0.
- Private content is not encrypted in the database: backups contain it.
- Not built from the workspace reference: teacher area beyond Review work, exam, badges,
  messages, "Result released" / "Teacher verified" pills, project path heading.
- Before the exam release, review the exam questions whose answers are terms taught in the lessons.

Activities redesign (0.6.0) known risks:

- Rolling back to 0.5.1 after learners have started the new activities: 0.5.1 shows a version 3
  draft as an empty form and saving there replaces it (the item moves back to version 2 when
  0.6.0 returns); 0.5.1's teacher screen shows version 3 submissions with empty answers. Do not
  roll back once learners have started (RELEASE.md, Rolling back).
- Evidence shows the file name, not the picture; the longest drive accepted is 2000 mm.

Teacher dashboard fix (0.5.1) known risks:

- After cards leave, a page can show fewer than 20 cards until the teacher changes page or
  filter (the page reloads by itself only when it becomes empty).
- Counts for other items in the left list come from the last load (or the last review); work
  submitted meanwhile shows after the dashboard is opened again.

Teacher dashboard (0.5.0) known risks:

- Large courses: each item request reads every enrolled learner's row for that item and pages in
  PHP (fine for classes of tens to a few hundred; not tested with thousands).
- Learner names are WordPress display names; two learners with the same display name are told
  apart only by "View learner →".
- No notification is sent when work is reviewed (decision 10: later); learners see the comment
  the next time they open the item.
- A comment typed but not sent is lost on reload (kept in memory only, on purpose).
- Verified is final for learners; only the teacher can reopen.

Final Project (0.4.0) known risks:

- Controls are at least 44px tall (V1.5: 33-41px), so the step rows, file pickers and planner rows
  are a little taller than V1.5's, and a long step's text wraps beside its buttons.
- Stage 6 says "Upload your finished .vrblocks project." (V1.5 wording) but also accepts
  `.vrpython`.
- (0.4.0 only; 0.5.0 adds teacher review) Stages stayed "Not yet reviewed" after submitting and
  the project unlocked only through the staging test tool.
- Experiment files whose experiment was deleted without removing the file first, or files left
  behind when a learner never saves, are not cleaned up (no clean-up job, as in 0.3.6).
- The map is drawn in SVG from the saved steps; the VEXcode VR playground itself may differ
  slightly (V1.5 had the same drawing).

Tool Vault like V1.5 (0.3.7) known risks:

- The 1.5px tool card border is drawn as 1px on standard screens (the browser rounds it; V1.5
  looks the same).
- V1.5's "Try it:" / "Why?" lines use a line break inside one block (copied as such); with a very
  large text zoom they wrap like V1.5's.

Evidence file and save bar (0.3.6) known risks:

- Nginx ignores `.htaccess`: until the server is configured (or `TQ_PRIVATE_DIR` points outside
  the web root) someone who guessed a random 32-character name could fetch a file directly.
  Settings shows a warning when the check finds the folder open.
- A theme or security plugin that blocks REST uploads or strips the nonce would make uploads fail
  with "The file could not be saved".
- Project files are checked as UTF-8 text only; their inner format is not validated.
- Files of activities that are later deleted, and removed draft files whose deletion failed on
  disk, are not cleaned up yet (no clean-up job).

Activity screen like V1.5 (0.3.5) known risks:

- The screen's top is measured from the admin bar when it opens and on resize; if a theme changes
  the admin bar's height in another way while the screen is open, the gap is not updated until
  the next render or resize.
- Theme fonts: the screen asks for Inter, then the system font (as V1.5); without Inter it looks
  slightly different from V1.5.
- On phones the sticky save bar takes two rows (as in V1.5).

Lesson bar in <body> (0.3.4) known risks:

- The bar is moved by JavaScript after the page is drawn: for a moment it can show inside the
  panel first.
- A theme rule with `transform` or `filter` on `<html>` or `<body>` would still capture the
  fixed holder (rare). NOT VERIFIED with the real theme.
- With Tutor's sidebar open the bar's contents are centred on the window and the page content
  on the column beside the sidebar, so their edges do not line up at wide windows.
- Theme-header mode: the holder is placed before `.tutor-learning-page` and sticks at the top.
  NOT VERIFIED.

Lesson top bar (0.3.3) known risks:

- Tutor's theme-header mode (`.tutor-has-site-shell`) is handled from Tutor's CSS only: bar at
  `--tutor-site-header-offset`. NOT VERIFIED.
- The ☰ button has no `aria-expanded` (Tutor keeps the open state inside Alpine).
- On phones the drawer opens over our bar (it starts under the admin bar, as Tutor's does); it is
  closed with Tutor's own × in the drawer.
- A theme that puts `transform`, `filter` or `contain` on a Tutor wrapper would stop the fixed
  bar from spanning the window. NOT VERIFIED with a real theme.
- Tutor's Complete course / Retake buttons are not shown on the mapped lesson (approved).

Desktop layout fix (0.3.2) known risks:

- Container queries need a 2023 browser (Chrome/Edge 105+, Safari 16+, Firefox 110+). Older
  browsers get the one-column layout with the full brand text, and the tabs can scroll.
- The thresholds (1020/1160/1150/900/560/520px) were measured with the test theme's fallback
  font; a theme with a wider font may make the tabs scroll a little earlier (nothing breaks).
- A tooltip (`title`) does not appear on touch screens; the lock icon is the only visible sign
  there (screen readers still hear "Opening soon").

Phase 2 fix (0.3.1) known risks:

- Sticky top bar inside Tutor's learning area: an ancestor with `overflow` set would stop it from
  sticking, and the 64px offset assumes Tutor's top bar height. NOT VERIFIED.
- The mapped lesson shows two navy bars (Tutor's top bar, then ours).
- Fonts: V1.5 uses Inter; the panel uses the theme's font (no web font is loaded).
- The brand "✦ TANGNEST THINKING QUEST" is not translatable (a name).
- On Windows desktop browsers the phone-width tab row shows a classic scrollbar.

Phase 2 (0.3.0) known risks:

- Submit and withdraw use transactions; on a MyISAM table they are not atomic (WordPress creates
  InnoDB by default). NOT VERIFIED on the staging database.
- Without JavaScript the activity cards are only links to `#tq-activity-N`: the screen does not
  open and nothing can be saved.
- The full-screen activity screen (z-index 100100, `overflow: hidden` on `<html>` while open)
  over Tutor's learning area and the admin bar, and theme CSS leaking into it, are NOT VERIFIED.
- The save when the page closes uses `fetch` with `keepalive`, which browsers limit to about
  64 KB; a larger draft may not be saved at that moment (it is still saved by the 1.5 s timer and
  the close warning).
- The 0.2.4 Tutor class-name caveat still applies (sidebar and top bar look).
- Content text (activities, Tool Vault) is not translatable; only the interface is.
- Withdraw keeps the old submission row (with `withdrawn_at`); teacher screens (later phase) must
  show only the current one.
- Two tabs: the second save gets a conflict and asks; nothing is merged automatically.

Phase 1 and earlier:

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

Now: on staging, run the staging test at the top of "Tests NOT RUN" (27 steps, made-up accounts only; backup
first), the 0.14.2 one-font list, the 0.15.0 activity-corrections list (12 steps) and the 0.16.0 classrooms list
(12 steps), the 0.17.0 list (12 steps) and the 0.17.1 list (4 steps), writing PASSED / FAILED.

After the 0.13.0 release: on staging, take a database backup, upload the checked chapter file on the Private
content page, update, check `tq_db_version` = 18 (migration 18), run the 0.13.0 NOT RUN list (made-up accounts
only), then the 0.12.0 list if still open.

After the 0.12.0 release: on staging, take a database backup, update, check `tq_db_version` = 17
(migration 17), run the 0.12.0 NOT RUN list (made-up accounts only), then the 0.11.0 list if still open.

After the 0.11.0 release: on staging, take a database backup, update, check `tq_db_version` = 16
(migration 16), run the 0.11.0 NOT RUN list (made-up accounts only), then the 0.10.0 list if still open.

After the 0.10.0 release: on staging, take a database backup, update, check `tq_db_version` = 15
(migration 15), run the 0.10.0 NOT RUN list (made-up accounts only), then the 0.9.3 list if still open.

After the 0.9.3 release: on staging, take a database backup, update, check `tq_db_version` = 14 (no
migration), run the 0.9.3 NOT RUN list (made-up accounts only), then the 0.9.2 and 0.9.0 lists if
still open.

After the 0.9.2 release: on staging, take a database backup, update, check `tq_db_version` = 14 (no
migration), run the 0.9.2 NOT RUN list (it replaces the 0.9.1 list; made-up accounts only), then the
0.9.0 list.

After the 0.9.1 release: on staging, update, check `tq_db_version` = 14 (no migration), run the 0.9.1
NOT RUN list (made-up accounts only), then the 0.9.0 list.

After the 0.9.0 release: on staging, take a database backup, update, check `tq_db_version` = 14, run
the 0.9.0 NOT RUN list (made-up learner accounts only); then the 0.8.4 list.

After the 0.8.4 release: on staging, update, check `tq_db_version` = 13, run the 0.8.4 NOT RUN list
(setting off first, then on) with staff test accounts not enrolled in the course and made-up data
only; then the 0.8.3 list.

After the 0.8.3 release: on staging, update, check `tq_db_version` = 13, run the 0.8.3 NOT RUN list
(setting off first, then on) with test accounts (synthetic email addresses) and made-up data only;
then the 0.8.2 list.

After the 0.8.2 release: on staging, update, check `tq_db_version` = 13, run the 0.8.2 NOT RUN list
(setting off first, then on) with test accounts (synthetic email addresses) and made-up data only;
then the 0.8.1 list.

After the 0.8.1 release: on staging, update, check `tq_db_version` = 13, run the 0.8.1 NOT RUN list
(setting off first, then on) with test accounts (synthetic email addresses) and made-up data only;
then the 0.8.0 list.

After the 0.8.0 release: back up the staging database, update, check `tq_db_version` = 13, then
run the 0.8.0 staging list (setting off first, then on) with test accounts (synthetic email
addresses) and made-up data only; then the 0.7.1 and 0.7.0 lists.

After the 0.7.1 release: on staging, check `tq_db_version` = 12 and run the 0.7.1 NOT RUN list,
then the 0.7.0 list, with test accounts (synthetic email addresses) and made-up data only.

After the 0.7.0 release: on staging, check `tq_db_version` = 12 and run the 0.7.0 NOT RUN list
with test accounts (synthetic email addresses) and a made-up private content file only.

After the 0.6.0 release: on staging, check `tq_db_version` = 11 and run the 0.6.0 NOT RUN list
with test accounts (synthetic email addresses), then the 0.5.1 and 0.5.0 lists. Do not roll back
to 0.5.1 once test learners have started the new activities.

After the 0.5.1 release: on staging, check `tq_db_version` = 10 and run the 0.5.1 NOT RUN list
(it covers the staging bug), then the rest of the 0.5.0 list, with test accounts (an
instructor, an administrator with and without private access, two or three test learners with
synthetic email addresses).

After the 0.5.0 release: on staging, check `tq_db_version` = 10 and run the 0.5.0 NOT RUN list
with test accounts (an instructor, an administrator with and without private access, two or
three test learners with synthetic email addresses); then the 0.4.0 list.

After the 0.4.0 release: on staging (environment type staging), check `tq_db_version` = 9 and run
the 0.4.0 NOT RUN list with test accounts and synthetic files; then the 0.3.7 and 0.3.6 lists.

After the 0.3.7 release: run the 0.3.7 NOT RUN list (Tool Vault) next to the 0.3.6 one.

After the 0.3.6 release: check `tq_db_version` = 8 on staging, open Settings → Evidence files and
run the 0.3.6 NOT RUN list with synthetic test files and test accounts.

After the 0.3.5 release: update staging (Check for Updates, or upload the release zip) and run
the 0.3.5, 0.3.4, 0.3.3 and 0.3.2 NOT RUN lists with Tutor's sidebar open and closed. Before that (0.3.1): check
`tq_db_version` = 7, run the 0.3.1 NOT RUN list, open the mapped Chapter 1 lesson as an enrolled test learner and as an
administrator, and run the Phase 2 NOT RUN list (P2.1, P2.2, two tabs, lost connection, ended
session, second learner, preview, another lesson) with test accounts that use synthetic email
addresses. Do not start Phase 3 until Phase 2 is approved.
