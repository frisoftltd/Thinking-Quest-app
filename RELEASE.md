# Release process — Tangnest Thinking Quest

Sites update this plugin from GitHub Releases of `frisoftltd/Thinking-Quest-app`.
The updater (`src/Update/GitHubUpdater.php`) reads the latest **full** release and
uses only the `tangnest-thinking-quest.zip` file attached to it.

## Releasing a new version

1. Bump the version in **both** places in `tangnest-thinking-quest.php`:
   - the header line `* Version: X.Y.Z`
   - `define( 'TQ_VERSION', 'X.Y.Z' );`
2. Add a row to the history table below.
3. Commit and push to `main`.
4. Publish a full release (not a draft, not a pre-release) with the tag `vX.Y.Z`:

   ```
   gh release create vX.Y.Z --title "vX.Y.Z" --notes "What changed." --latest
   ```

   The release notes are shown as the changelog in WordPress (View details).
5. The **Build release zip** workflow (`.github/workflows/release.yml`) runs on publish:
   - fails if the tag does not match the header Version and `TQ_VERSION`;
   - copies the plugin into `tangnest-thinking-quest/`, leaving out `.git`, `.github`,
     `node_modules`, `tests`, `reference`, Markdown files, HTML files, `.gitignore`,
     `.gitkeep`, `composer.json` and `composer.lock`;
   - if `composer.json` exists, runs `composer install --no-dev` and fails when
     `vendor/autoload.php` is missing from the zip;
   - attaches `tangnest-thinking-quest.zip` to the release.
6. Check it worked: `gh run watch`, then `gh release view vX.Y.Z` must list
   `tangnest-thinking-quest.zip`.

Never commit or release HTML lesson files, exam answers, passwords, `.env` files or learner data.

## Updating sites

- **First install is manual**: download `tangnest-thinking-quest.zip` from a release and upload it
  in Plugins → Add New → Upload Plugin. After that, updates arrive through WordPress.
- Sites check GitHub about twice a day (answer cached 6 hours). To check now, click
  **Check for Updates** on the plugin's row in Plugins.
- After an update, OPcache is reset if the server allows it.

## If no update is offered

- The release must be a **full** release: `/releases/latest` ignores drafts and pre-releases.
- The zip must be attached. Until it is, no update is offered and the answer is not cached.
- The tag must be higher than the installed version (`v0.2.0` > `0.1.0`).
- If GitHub could not be reached, the plugin waits 15 minutes before asking again and writes
  the reason to the PHP error log, prefixed `[Tangnest Thinking Quest]`. Clicking
  Check for Updates skips the wait.

## History

| Version | Date       | Notes                                       |
|---------|------------|---------------------------------------------|
| 0.1.0   | 2026-12-22 | First release: minimal plugin with GitHub updater. |
| 0.1.1   | 2026-12-22 | Updater test release; workflow uses actions/checkout@v5. |
| 0.2.0   | 2026-12-23 | Phase 1: database and migrations, Tutor LMS adapter, Chapter 1 course mapping, permissions and access checks, REST API, completion guard, test panel. |
| 0.2.1   | 2026-12-23 | Fix: shortcode shown as text in Tutor lessons (non-breaking space / curly quotes); "Add Thinking Quest Chapter" button in both course builders; optional auto-show in the mapped lesson. |
| 0.2.2   | 2026-12-23 | Mapped lesson fills the content area (no tabs, card frame or Mark as Complete); readable chapter title; editor button placement fix, diagnostics and second hook. |
| 0.2.3   | 2026-12-23 | Chapter lesson: 24px space beside the panel (16px on phones), 32px panel padding (20px on phones), border-box, rounded corners; text no longer cut on the left. |
| 0.2.4   | 2026-12-23 | Learner look for the chapter: hero with drawn scene, greeting by name, "Your quest" cards (plain text, Opening soon); Tutor course sidebar and top bar restyled on the chapter lesson only. |
| 0.3.0   | 2026-12-23 | Phase 2: three activities, Tool Vault, saved drafts and submissions. Migrations 4-6 (schema 6): `tq_content_versions`, `tq_chapters.published_version_id`, Chapter 1 content version 1 imported and published, `tq_items`, `tq_submissions`. |
| 0.3.1   | 2026-12-23 | Phase 2 fix: chapter home in the V1.5 layout (top bar, header, hero and progress, badge strip, activity rows, project and exam cards); activities shown only when the database schema is at least 6; migration 7 (schema 7) renames the default programme to "Foundation Programme 2027"; setting renamed "Show test panel". |
| 0.3.2   | 2026-12-23 | Desktop layout fix: top bar and chapter home sized by the panel's own width (container queries, so Tutor's sidebar is taken into account); one-row top bar with lock icons ("Opening soon" as tooltip and screen-reader text), brand text hidden first, then tabs scroll; hero card about 60% with the drawing never covered (strip under the card below 900px); hero and progress side by side only from 1150px. No database change. |
| 0.3.3   | 2026-12-23 | Mapped lesson: Tutor's top bar is hidden and our bar takes its place, full width under the admin bar and above Tutor's sidebar, with a ← back button (course page) and, at 992px or less, a ☰ course-menu button that opens Tutor's drawer; no gap above the bar; content offset, scroll-margin and sidebar top use the bar's measured height. Other lessons unchanged. No database change. |
| 0.3.4   | 2026-12-23 | Fix for 0.3.3 on staging (bar stuck inside the content column): the mapped lesson's bar is moved to `<body>` by JavaScript, so a theme rule on a wrapper can no longer capture it; one navy bar across the full window under the admin bar, contents centred in 1160px (back and menu at the left); content and sidebar pushed down by the bar's real height, no white band; page content centred at most 1160px. No database change. |
| 0.3.5   | 2026-12-24 | Activity screens look like V1.5: V1.5 header alone (← Back, Activity N, title; Tool Vault keeps the Thinking Quest bar), small V1.5 buttons with a faded locked Next, heading without a card, mission card, idea rows with a check, a card per question (pill, bold question, hint, placeholder), route with the map on the left from the start and controls on the right (stacks on phones), evidence note, save bar with a status pill and "Submit for teacher review". The screen now starts below the WordPress admin bar, so it is no longer hidden under it. Saving, submit, lock and preview logic unchanged. No database change. |
| 0.3.6   | 2026-12-24 | Phase 2 fix: real evidence file upload in the V1.5 "📎 Evidence" box (VEXcode VR `.vrblocks` / `.vrpython`, also Safari's `.txt` copies, and `.png` / `.jpg` screenshots; max 5 MB; one file per activity, replace or remove until submitted; type, contents and size checked on the server); files kept in a protected folder (`tq-private`, or `TQ_PRIVATE_DIR`) under random names and sent only through an authenticated REST route to the learner, and after submission to the course instructor and administrators with private access (logged); Settings checks the folder protection. Save bar sticky at the bottom, lined up with the cards, white with a shadow, 44px buttons; Activities/Next row moved above it. Migration 8 (schema 8): `tq_files`, `file_id` on items and submissions. |
| 0.3.7   | 2026-12-24 | Phase 2 fix: the Tool Vault screen is an exact copy of V1.5's: no "← Activities" buttons or header card; eyebrow "MY CODING TOOLS · CHAPTER 1" and the title; one white card with the intro, the 3 tools side by side (icon, name, grey text, divider, "Try it:" / "Why?"; stacked on phones) and the turquoise "Open official VEXcode VR ↗" button; V1.5 width (1140px), sizes, colours and background. Top bar unchanged. Screen titles no longer show a focus ring when a screen opens. No database change. |
| 0.4.0   | 2026-12-24 | Final Project (Castle Explorer): home card (locked / unlocked), project screen with the 7 stage cards and progress panel, and the seven V1.5 stage screens: text stages, stage 2 evidence file, stage 3 route planner with the castle map, stage 4 algorithm builder, stage 5 experiments with an optional file each, stage 6 required final project file (.vrblocks / .vrpython). Drafts always save; submitting needs all 3 activities verified, checked on the server. Staging-only Settings test tool marks a learner's activities verified or back (audited). Migration 9 (schema 9): Chapter 1 content version 2, tables `tq_item_files` and `tq_submission_files`. |
| 0.5.0   | 2026-12-24 | Phase 3 Teacher dashboard: the course instructor (and administrators with private access, logged) reviews by item: item list with waiting / verified / not started counts, every enrolled learner's card (answers, route, stage work, evidence files, history), filters, name search, oldest waiting first, 20 per page; Verify (comment optional), Ask to revise (comment required), Reopen for revision (comment required, audited); per-learner view. Learners see the V1.5 feedback box with the teacher's comment and earlier comments; Revise unlocks editing, verified activities unlock the project. Staging Test tools: "Submit all activities". Migration 10 (schema 10): table `tq_reviews` (append-only history). |
| 0.5.1   | 2026-12-24 | Phase 3 fix: a reviewed card leaves a filter it no longer matches (bug on staging: a verified learner stayed under "Waiting for review (0)"). Counts, item list and tiles update at once; the card shows its confirmation ("… Moved to Verified.") for about 2 seconds (4 for a conflict), then leaves and appears only under its new filter; focus moves at once to the next waiting card (oldest first); "All caught up on this item" with a button for the next item with waiting work (never switches by itself); each fresh open starts on the first item with waiting work, on Waiting; every filter only lists cards with its status (checked in the browser). No database change; review rules and routes unchanged. |
| 0.6.0   | 2026-12-26 | Activities redesign (Castle Crasher V4 layout): Activity 1 Drive forward and reverse, Activity 2 Turn left and right, Activity 3 Drive, turn and drive again, each in 3 steps (Predict, Test my prediction, Check my understanding) with tabs, Practice here, a sidebar with real statuses, locks (a later activity opens after the previous one is submitted, revise requested or verified; work already started stays open), required answers checked on the server, optional evidence (WebP added). Started work keeps its old version and layout; old submissions always show with their own version. Teacher cards show both versions; the phone item picker shows short options with the full title and counts under it. Settings: delete a learner's activity work (staging test tool, audited, counts only). Migration 11 (schema 11): `tq_items.content_version_id`, `tq_chapters.activity_version_id`, Chapter 1 content version 3. Do not roll back to 0.5.1 once learners have started the new activities (see Rolling back). |
| 0.7.0   | 2026-12-26 | Learner workspace: menu (220px sidebar, drawer at 960px or narrower; Examination, My badges and Messages shown as Opening soon; Teaching -> Review work), Tool Vault with seven prompts (nothing saved), My activities and the "Activity N of 3" row with progress and locks, resume where the learner left off (position only, never text; not in preview), chapters 2-6 as unpublished placeholders refused by the server, Private content page for administrators (256 KB JSON upload, confirm or cancel, append-only versions, expired pending uploads deleted, typed "Delete all private content" refused while in use). Migration 12 (schema 12). Database backups contain uploaded private content (not encrypted). Not tested on a real WordPress/Tutor site, with a real keyboard or a screen reader. |
| 0.7.1   | 2026-12-27 | Workspace reference look (no migration, schema 12): top bar with "Chapter 1 · Castle Explorer" (display name from `content/chapter-01/home.php`), new My chapter home (hero with continue button, chapter progress, learning path, own teacher feedback only, badges and next chapter as Opening soon), Tool Vault restyled (practice boxes kept), My activities opens the next activity (otherwise the last one used) with the reference layout: activity list on the left when the activity area is wider than 950px, a 3-column row at 950px or less (status and lock text 12px). Activity heading focus box only for keyboard users. Not tested on a real WordPress/Tutor site, with a real keyboard or a screen reader. |
| 0.9.0   | 2026-12-29 | Teacher workspace and step-by-step reviews (migration 14, schema 14: `tq_reviews.step`, table `tq_replies`, index on `tq_items`; runs on the first page load after Update Now; used only while "New Home dashboard" is on, otherwise exactly 0.7.1; no Tutor file edited). Teachers get a "Thinking Quest" item in Tutor's instructor menu and a workspace on the lesson page: Class overview (cards, Needs my attention with Ready / Clarify / Revise / Replies, oldest first, Chapter progress ring), Activities and My projects queues, and a review per step (Predict, Test, Check; each stage) with Verify, Ask a question and Ask to improve. Learners see a chip per step, the teacher's words exactly as typed, and can reply to a question (plain text, up to 2000 characters, several times). Only steps to improve can change; withdraw is refused after a decision. Home counts 16 items (exam items Coming soon). Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.9.1   | 2026-12-29 | Staff dashboard (no migration, schema 14; only while "New Home dashboard" is on, otherwise exactly 0.9.0; learner pages unchanged; no Tutor file edited). Teachers (course instructors and administrators with private access) land on the Class overview after logging in, unless the login asked for another page such as wp-admin. Tutor's instructor pages and the chapter view share one grouped navy menu: Classroom, Assessment, Communication, a collapsible Course tools group with Tutor's instructor items, and Account with Switch to learner view; slim bar with the page title; light restyle of Courses, Quiz Attempts, Announcements, Discussions and the account pages in Tutor's colours. In Tutor's learner view nothing changes. The menu list scrolls in short windows (learner and teacher). Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.10.0  | 2026-12-31 | Live classes and notifications (migration 15, schema 15: tables `tq_sessions` and `tq_notifications`; runs on the first page load after Update Now; used only while "New Home dashboard" is on, otherwise exactly 0.9.3; no Tutor file edited; Google is never called). A teacher plans a class on a new Live classes screen (title, date, time in the site time zone, length, a pasted Google Meet link, optional note), can edit or cancel it, and enrolled learners get an in-app notification (bell in every slim bar; e-mail copy off by default). Learners see Live classes (menu item and screen) and a Next class card on Home; Join opens the Meet link in a new tab from 10 minutes before the start until the end. A day-of reminder goes once (WP-Cron, 07:00 site time). With Tutor Pro's Google Meet add-on on, each class is mirrored as a Google Meet post so Tutor's Calendar lists it; cancelling removes it. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.11.0  | 2027-01-01 | Private messages and class discussions (migration 16, schema 16: tables `tq_threads`, `tq_messages`, `tq_thread_reads`, `tq_posts`, `tq_post_replies`; runs on the first page load after Update Now; sends no notification; used only while "New Home dashboard" is on, otherwise exactly 0.10.0; no Tutor file edited; Tutor's Q&A is not used or changed). Learners press "Ask your teacher" on any activity step or project stage to talk privately with their teachers in a side panel; a Messages screen lists their conversations by chapter, activities or project, and work item, unread first, with "Go to my work". Teachers get a Messages inbox (filters by learner and activity; the learner's work read-only beside the chat) and a "Message" button on each step review; an unsent chat message blocks the review save until it is sent or cleared. A new Discussions screen replaces the Tutor Q&A link for learners: class posts wait for a teacher (Waiting / Published / Hidden), replies show at once, teachers can hide posts and replies. New bell items and menu counts (unread messages; waiting posts for teachers); Class overview cards. E-mail copies per type, off by default. Reading or writing never changes, verifies or unlocks work. Staff preview and Student demo are read-only. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.12.0  | 2027-01-01 | Thinking badges and My learners (migration 17, schema 17: table `tq_awards`; runs on the first page load after Update Now; sends no notification; used only while "New Home dashboard" is on, otherwise exactly 0.11.0; no Tutor file edited). Teachers award five thinking badges per chapter (Strategic Planner, Algorithm Architect, Evidence Detective, Problem Solver, Reflective Thinker) on a learner's verified project stage, with Independent / After guiding questions and an explanation of 20-500 characters; a teacher-only "Look for" help; one active award per learner, chapter and badge; revoke needs a reason. New teacher screens: Thinking badges (learners x badges grid with the award panel and the work read-only beside it) and My learners (progress, activities, stages, waiting steps, unread messages, badges, last activity; search and sort), plus "Award a badge" on the learner view. Learners get My badges (5 slots, "Your teacher wrote", history of chapters 1-6), earned diamonds on Home and a celebration card for new badges (still under reduced motion). Bell item for a new badge; e-mail copy off by default; revoke sends nothing. Badges never change progress, gates or locks; no points or ranking. Staff preview and Student demo show a read-only sample. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.13.0  | 2027-01-01 | Chapter examination, the "Level-Up Challenge" (migration 18, schema 18: tables `tq_exam_attempts` and `tq_exam_answers`; runs on the first page load after Update Now; sends no notification; used only while "New Home dashboard" is on, otherwise exactly 0.12.0; no Tutor file edited). The questions come from the newest stored version on the Private content page (upload the checked chapter file there first; without it the examination shows "Coming soon"); each attempt keeps the version it started with. It unlocks when the 9 activity steps and 7 project stages are verified. 10 questions, one of three versions per question picked at Begin; 8 choice questions are marked automatically, 2 written answers are marked by the teacher (3 criteria, 0-5 each, and a comment). Answers save as a draft (every 2 s, on leaving a field, Save draft) and can be left and continued; Submit needs every answer and locks them. Teachers get a bell item, an Examinations list (waiting first), a marking screen (Save as draft, Release result) and an Examinations card, "Exams · N waiting" chip and "Exams marked" bar on the Class overview. The learner sees "waiting for marks", then the result (pass = 70/100): Correct / Not correct per choice question, marks and comments per written answer, earlier attempts read-only, Take Another Challenge after a result below 70. Progress counts 18 items once the chapter has an examination (the 2 written items count when a result is released). "Ready for Chapter 2" = verified practical work + a passed result (Home, My learners Progression column, Examinations list); Chapter 2 is not opened. The correct options, reasons, criteria and model answers reach only the marking screen. Menu: Examination (learner), Examinations (teacher). E-mail copies off by default. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.14.0  | 2027-01-01 | Progress reports (migration 19, schema 19: table `tq_report_notes`; runs on the first page load after Update Now; sends no notification; used only while "New Home dashboard" is on, otherwise exactly 0.13.0; no Tutor file edited). Teachers who may review the chapter get CLASSROOM > Progress reports: every enrolled learner with Verified N/18, the Level-Up Challenge (best released total, Pending or —), Badges n/5, Progression and a Report button; search and sort by name (or most verified). One report per learner (name only): "Chapter 1 · Progress report", a summary line, a Section / Status / Evidence level table (Verified, Needs revision, Needs clarification, Waiting, Not started), the history of reviews and badge awards, teacher notes (latest review comment per section and badge explanations) and a "Report summary" box (up to 2000 characters, saved when leaving the box and with Save). Print / Save PDF prints only the report (A4, white). Links: a Report column in My learners and "Progress report" on the learner view. Learners cannot open reports (403). Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.14.1  | 2027-01-01 | Class overview fixes (no migration, schema 19; only while "New Home dashboard" is on, otherwise exactly 0.14.0; no Tutor file edited). In "Chapter progress", "Badges awarded" is now a normal bar: learners of My learners with at least one active (not revoked) badge in the chapter / learners ("Soon" only while badges are off). The "Eligible" ring counts learners who are ready for the next chapter (9 activity steps + 7 project stages verified + a passed, released Level-Up Challenge) when the chapter has an examination, so it agrees with Progression in My learners and Progress reports; without an examination it keeps the old count. Not tested on a real WordPress/Tutor site. |
| 0.14.2  | 2027-01-01 | One font (no migration, schema 19; only while "New Home dashboard" is on, otherwise exactly 0.14.1; no Tutor file edited). Every Thinking Quest screen in our shell (learner and teacher workspace, Home, Courses and the other learner Tutor pages, staff Tutor pages, Student demo, staff preview, the printed report) now uses Nunito for all text: menu, top bar, titles, cards, tables, chips, buttons, form fields, dialogs, the bell list and the phone bar. Nunito ships with the plugin (assets/fonts, variable weights 200-1000, licence OFL-1.1 in assets/fonts/OFL-Nunito.txt), so it no longer depends on Tutor, Google or the visitor's computer; no font request leaves the site. It wins over the site theme's fonts; program code keeps monospace, and icon fonts and the WordPress toolbar are unchanged. Sizes, weights and colours are unchanged. Outside the shell (public site, course builder, wp-admin, setting off) nothing changes. Not tested on a real WordPress/Tutor site. |
| 0.15.0  | 2027-01-01 | Activity corrections for Chapter 1 (migration 20, schema 20: content version 4 imported, new learners start on it; items already started on version 3 keep version 3 and its questions; runs on the first page load after Update Now; sends no notification; no Tutor file edited). One robot marker everywhere (the plugin's drawing, or a "Robot picture" an administrator picks from the Media Library: PNG or WebP, square, front facing up) with a white front pointer. "Blocks you'll use" shows blue Drive and Turn blocks on all three activities. Activity 1 practice: forward or reverse, 100 to 600 mm, each try from START. Activity 3 practice: distance 100 to 400 mm, Turn left / Drive / Turn right / Reset, route with arrows, moves list, eight-point compass, position and facing in words, Try it box. Test my prediction and Check my understanding open with one VEXcode VR launch panel; version 4 rewords some Test questions. Activity 2 compares each prediction with what the learner saw (Matched / Not matched / Waiting, with a count) instead of the manual match question; predictions stay as first saved once an observation is recorded, unless the teacher asks for changes on Predict. Missing work: a large notice lists what to finish, each button goes to the field; Next never blocks in Activities 1 and 3. With "New Home dashboard" on, a confirmed submit returns the learner to Home with one message; the Home project card says what to do next (changes requested, waiting for the teacher, continue, or Open My Project). Failed submits stay on the activity and resend with the same request. Setting off: Home, menus and page chrome exactly 0.14.2 (the activity screens change in both settings). Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.16.0  | 2027-01-02 | Classrooms and placements (migration 21, schema 21: three new tables; nobody is placed by the update; sends no notification; no Tutor file edited). New administrator screen Thinking Quest → Classrooms (and a "Manage classrooms" button beside the Chapter 1 mapping): course selector, Enrolled learners / Assigned / Unassigned / Open seats (learners only), Needs teacher warning, round text, list with filters and a learner search, Create, Edit, roster, Assign in rounds of 5 with a preview then Confirm, a named exception with a reason, Move (preview, confirm), Remove, Change teacher (with workload and open reviews), Pause new placements, Resume and Archive (empty classrooms only). Maximum 25 learners per classroom everywhere. Every change is saved whole or not at all, and a repeated request has one effect. When an enrolment ends, the seat is freed and the work is kept. Nothing changes for teachers or learners in this version: every course instructor still sees the whole course. Not tested on a real WordPress/Tutor site. |
| 0.17.0  | 2027-01-02 | Teachers see only their own classrooms (migration 22, schema 22: `classroom_id` on live classes and discussion topics, table `tq_class_access`; existing classes and topics stay whole-course; sends no notification; no Tutor file edited). Per course switch on Thinking Quest → Classrooms, off by default (off = 0.15.0 screens and access). Turning it on shows a check page first (learners without a classroom, classrooms without a teacher, instructors who will see nobody); it can be turned off again. With it on, a teacher (who is not an administrator with private-record access) sees only the learners of the classrooms they lead on every Thinking Quest screen, count, inbox, file, notification, badge, examination, report, live class and discussion; another learner's address answers like a missing one. "My classrooms" in the teacher top bar (one classroom: name, time, number of learners; none: "You have no assigned classroom yet."). Live classes and topics can belong to one classroom (no MeetMirror copy for classroom classes). Moves and teacher changes take effect at once, keep all work, and send one in-app notification per person concerned. Join links are hidden while a classroom needs a teacher. Learners see "Your class" on Home. Tutor's own learner pages (students, quiz attempts, assignments, Q&A, analytics) redirect to the Class overview for these teachers; Tutor's AJAX and REST are not limited (see HANDOFF.md). Rollback to 0.16.0: instructors see the whole course again. Not tested on a real WordPress/Tutor site. |
| 0.17.1  | 2027-01-02 | Look fixes and a Turn off confirm page (no migration, schema 22; no answer, question text, access rule or stored data changed; no Tutor file edited). Activity screens (work.css only): space under the launch button before "Choose the Castle Crasher playground", a space before the arrow of "Open VEXcode VR" and "Official VEX activity", space between the Activity 3 practice map and Reset and between the compass and "Position from START", space between the Activity 1 practice map and "Position from START", the run checkbox outline no longer covers the "I" of "I ran the program" and its yellow help text has left padding, and on a phone "View test N" lines up with the left edge of the match table (a general paragraph reset outranked the old spacing rules). Classrooms screen: "Turn off" for "Teachers see only their own classrooms" now opens a confirm page (every instructor sees all learners again; classroom topics and live classes, with their join links, become visible to the whole course) with "Turn off" and "Keep it on"; administrators only, same nonce and checks; the first click changes nothing. Rollback: install the 0.17.0 zip (Turn off is one click again). |
| 0.9.3   | 2026-12-31 | Owner comments (no migration, schema 14; only while "New Home dashboard" is on, otherwise exactly 0.9.2; no Tutor file edited; nothing stored). Staff get a "Student demo" button instead of the Learner / Teacher switch, with a one-line note and "Back to teacher view". An instructor without a course sees a notice page, with Activities and My projects disabled. Learner Courses page: big course cards with Start / Continue, Enrolled list only. Learner Calendar, Discussions and Settings in our colours (light mode). Pages use the full width next to the menu; review, activity and project screens are capped at 1600px; the Home picture is never cropped on wide screens. Tutor Pro's Notes item is hidden. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.9.2   | 2026-12-29 | Staff dashboard completed (no migration, schema 14; only while "New Home dashboard" is on, otherwise exactly 0.9.0; no Tutor file edited). "Tutor statistics" at the end of Course tools opens Tutor's instructor Home once inside the staff shell (`/dashboard/?tq_tutor_home=1`, no redirect). Logging out clears the landing guard, so the next login lands on the Class overview at once. Tutor Pro's learner "Notes" item moves right after Tool Vault; without it learner pages are unchanged. Tabs on the restyled Tutor pages use our light teal, keeping text contrast at 4.5:1 or more; Tutor's focus rings stay. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.8.4   | 2026-12-29 | Staff preview shows the learner view (no migration, schema 13; nothing new stored; setting off is still exactly 0.7.1; no Tutor file edited). A teacher or administrator who is not enrolled sees the mapped lesson as a learner does: the 0.8.3 navy learner menu and slim bar, a blue note "Preview: this is what a learner sees. Nothing you type is saved." under the bar on every screen, and the learner Home inside the page (empty progress, their first name). Activities, Tool Vault and the project stay read-only. A Learner/Teacher switch opens today's teacher view. Nothing is saved for the preview user. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.8.3   | 2026-12-28 | One app shell on the lesson page for Home learners (no migration, schema 13; nothing new stored; setting off is still exactly 0.7.1; no Tutor file edited). The mapped lesson shows the same navy 220px menu as the dashboard (at 1024px and wider; a phone bar with a More list below 1024px) and a slim bar with the chapter title, Course lessons, the chapter picker, the first name and an initials disc. Menu links save first; if saving fails the learner sees the alert and choosing the link again leaves. The Tool Vault item opens this chapter's Tool Vault. Activities and Tool Vault look as in 0.8.2. Modern learners, teachers (and teacher preview), administrators and learners without Home keep the 0.8.2 lesson page. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.8.2   | 2026-12-28 | Slim top bar and pilot menu for Home learners (no migration, schema 13; setting off is still exactly 0.7.1; no Tutor file edited). For learners who get Home, Tutor's dashboard header (bell, notifications panel, avatar menu) is replaced by a slim 64px bar with the page title, the first name and an initials disc, and the menu follows the pilot: Home, Courses, Tool Vault, My badges and Messages (marked Soon), Live Classes (a Tutor Pro Zoom or Google Meet page if there is one, else Soon), Calendar, Discussions, other Tutor items, Explore Courses, then Profile, Settings and Log out; the phone bar and its More list hold the same items. Reviews and Billing are not in the menu (their pages still work). Tutor's profile completion card is no longer shown to these learners. Account pages keep Tutor's look. Modern learners, teachers, administrators and learners without Home keep Tutor's header and menu. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.8.1   | 2026-12-27 | Home look closer to the pilot (no migration, schema 13; setting off is still exactly 0.7.1). For learners who get Home, every page of Tutor's learner dashboard has a navy 220px menu (turquoise current item, Explore Courses as the last item, Tutor's dark-mode brand logo or the site name in two lines, an original rocket picture when the window is at least 900px tall, navy phone bar and "More" list, 2px turquoise focus ring, no menu transitions with reduced motion, same menu in dark mode). Home only: 1350px page on a dotted light blue background, Tutor's profile card below Home, pilot hero size, "Chapter N · name" eyebrow, lesson title in the activities card, pilot card colours and headings, filled tool chips, outlined panel links with a chevron, book icon before the course picker. Modern learners, teachers, administrators and learners without Home get no new file. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |
| 0.8.0   | 2026-12-27 | Home dashboard and saved places (migration 13, schema 13: `tq_places`). New setting "New Home dashboard", OFF by default: until an administrator turns it on nothing changes for anyone. When on, learners in listed courses (Thinking Quest courses always, other courses ticked in Settings) get a Home page in Tutor's learner dashboard in Kids mode: course selector, Quest panel (chapter progress, sequential activities, project, exam, Tool Vault) or ordinary course panel (Tutor's course progress, next unfinished item, topics), error state; Tool Vault menu item; Kids/Modern choice kept as Tutor stores it. Lesson page for those learners: "← Dashboard" (saves first) and "Course lessons", each activity reopens at its own saved place (Activity 2 prediction page and trial tab), Tool Vault return link. Not tested on a real WordPress/Tutor site, on real devices or with a screen reader. |

## Database migrations

The plugin stores its schema number in the option `tq_db_version`. On every load (Update Now does
not run the activation hook) and on activation, `src/Install/Migrator.php` runs the numbered
migrations that are missing, under a lock. Every migration can run twice without changing anything.
Add a new migration as the next number in `Migrator::migrations()`; never edit a released one.

## Rolling back

Install the previous release zip (Plugins → Add New → Upload Plugin → Replace current with uploaded).
Tables and options added by a newer version stay in the database and are ignored by the older one.

From 0.3.0 back to 0.2.4: install the 0.2.4 zip. `tq_content_versions`, `tq_items`,
`tq_submissions` and the `published_version_id` column stay in place, unused: 0.2.4 never reads
them, its migrations stop at 3 and `tq_db_version` (6) is already higher, so nothing runs and
nothing is deleted. Learner drafts and submissions are kept and appear again when 0.3.0 is
installed again. Do not lower `tq_db_version` by hand.

From 0.3.1 back to 0.3.0 (or 0.2.4): install that zip. `tq_db_version` (7) is higher than their
last migration, so nothing runs and nothing is deleted. The programme title stays "Foundation
Programme 2027" (0.3.0 does not show it to learners; the settings screen does not show it
either). Learner work is unchanged. Do not lower `tq_db_version` by hand.

From 0.3.2 back to 0.3.1: install the 0.3.1 zip. 0.3.2 changes only the look (PHP markup, CSS,
JS); no database or option change, nothing to undo.

From 0.3.3 back to 0.3.2: install the 0.3.2 zip. Only the look changes (CSS, markup, JS);
Tutor's own top bar comes back on the chapter lesson.

From 0.3.4 back to 0.3.3: install the 0.3.3 zip (its known staging problem returns). Only the
look changes; no database or option change.

From 0.3.5 back to 0.3.4: install the 0.3.4 zip. Only the activity screen's look and wording
change (CSS, markup, JS, strings); no database or option change. Learner work is unchanged.

From 0.3.6 back to 0.3.5: install the 0.3.5 zip. Migration 8 (schema 8) added the `tq_files`
table and the `file_id` columns on `tq_items` and `tq_submissions`; they stay in place, unused:
0.3.5's migrations stop at 7 and `tq_db_version` (8) is already higher, so nothing runs and
nothing is deleted. Uploaded evidence files stay in the protected folder (`tq-private` in
uploads, or `TQ_PRIVATE_DIR`) and appear again when 0.3.6 is installed again. Learners cannot
see or download their files under 0.3.5. Do not lower `tq_db_version` by hand.

From 0.3.7 back to 0.3.6: install the 0.3.6 zip. Only the Tool Vault screen's look and wording
change (CSS, markup, JS, strings) and the title's focus ring; no database or option change.

From 0.4.0 back to 0.3.7: install the 0.3.7 zip. Migration 9 (schema 9) added the tables
`tq_item_files` and `tq_submission_files`, content version 2 of Chapter 1 and its publication;
they stay in place: 0.3.7's migrations stop at 8 and `tq_db_version` (9) is already higher, so
nothing runs and nothing is deleted. 0.3.7 shows the activities from content version 2 as before
(the project section is ignored) and the project card says "Opening soon"; stage drafts,
submissions and experiment files stay in the database and the protected folder and appear again
when 0.4.0 is installed again. 0.3.7 counts every item of a learner, so a learner who has
submitted project stages may see higher "submitted" / "verified" numbers on the chapter home until
0.4.0 is installed again (display only). Do not lower `tq_db_version` by hand.

From 0.5.0 back to 0.4.0: install the 0.4.0 zip. Migration 10 (schema 10) added the `tq_reviews`
table; it stays in place, unused: 0.4.0 never reads it, its migrations stop at 9 and
`tq_db_version` (10) is already higher, so nothing runs and nothing is deleted. Item statuses set by
reviews (verified, revision) are kept and 0.4.0 shows them with its own banners, without the
teacher's comment; the comments reappear when 0.5.0 is installed again. 0.4.0 has no teacher
screen. Do not lower `tq_db_version` by hand.

From 0.5.1 back to 0.5.0: install the 0.5.0 zip. 0.5.1 has no migration (schema stays 10) and
changes no data; reviews, comments and statuses are kept. 0.5.0 brings back the staging bug: a
reviewed card stays in place under the filter it no longer matches until the list is reloaded.

From 0.6.0 back to 0.5.1: **not advised once learners have started the new activities.** Install
the 0.5.1 zip only if 0.6.0 must be removed before any learner has opened the redesigned
activities. Migration 11 (schema 11) added `tq_items.content_version_id`,
`tq_chapters.activity_version_id` and content version 3 of Chapter 1; they stay in place, unused:
0.5.1's migrations stop at 10 and `tq_db_version` (11) is already higher, so nothing runs and
nothing is deleted. `published_version_id` stays at version 2, so 0.5.1 opens normally (checked by
the rollback test). Two known issues after going back:
1. 0.5.1's activity screen shows a version 3 draft as an empty version 2 form. If the learner then
   types and saves there, the version 2 text replaces the version 3 draft, and when 0.6.0 is
   installed again that item moves back to version 2 (its version 3 draft is lost).
2. 0.5.1's teacher screen does not show version 3 answers properly: a card submitted with the new
   activities appears with empty version 2 answers. The submissions themselves are kept and show
   correctly again under 0.6.0.
Statuses, reviews, comments and files are kept. Do not lower `tq_db_version` by hand.

From 0.10.0 back to 0.9.3: install the 0.9.3 zip. 0.9.3 ignores schema 15 (its migrations stop at
14) and the two new tables; classes and notifications stay in them untouched and come back when 0.10.0 is
installed again. Mirrored Google Meet posts stay in Tutor's Calendar until deleted there or 0.10.0 cancels them.

From 0.14.2 back to 0.14.1: install the 0.14.1 zip. There is no schema change; the shell uses the mixed fonts of
0.14.1 again (Nunito in the menu and top bar, Inter or a system font elsewhere, the theme's heading font).

From 0.14.1 back to 0.14.0: install the 0.14.0 zip. There is no schema change; the Class overview shows
"Badges awarded" as "Soon" again and the ring counts learners with all activities verified, as in 0.14.0.

From 0.14.0 back to 0.13.0: install the 0.13.0 zip. 0.13.0 ignores schema 19 (its migrations stop at
18) and the new `tq_report_notes` table; report summaries stay in it untouched and come back when 0.14.0 is
installed again. The Progress reports menu item shows "Soon" again and the Report links disappear, as in
0.13.0. Do not lower `tq_db_version` by hand.

From 0.13.0 back to 0.12.0: install the 0.12.0 zip. 0.12.0 ignores schema 18 (its migrations stop at
17) and the two new tables; attempts, answers, marks and comments stay in them untouched and come back when
0.13.0 is installed again. Examination bell items stay in the bell; under 0.12.0 their links open the chapter
page without the examination. Progress counts 16 items again; the chapter menu's Examination and the teacher
Examinations item show "Soon" and the dashboard menu has no Examination item, as in 0.12.0. 0.12.0 also refuses to delete a stored private version
that an attempt uses. Do not lower `tq_db_version` by hand.

From 0.12.0 back to 0.11.0: install the 0.11.0 zip. 0.11.0 ignores schema 17 (its migrations stop at
16) and the new `tq_awards` table; awards stay in it untouched and come back when 0.12.0 is installed again.
Badge bell items stay in the bell; under 0.11.0 their links open the chapter page without My badges. My
badges shows "Soon" again and the Thinking badges and My learners items disappear, as in 0.11.0. Do not lower
`tq_db_version` by hand.

From 0.11.0 back to 0.10.0: install the 0.10.0 zip. 0.10.0 ignores schema 16 (its migrations stop at
15) and the five new tables; conversations, posts and replies stay in them untouched and come back when 0.11.0
is installed again. Bell items about messages and discussions stay in the bell; under 0.10.0 their links open
the chapter page without the conversation. The Messages menu item shows "Soon" again and Discussions links to
Tutor's Q&A, as in 0.10.0. Do not lower `tq_db_version` by hand.

From 0.9.3 back to 0.9.2: install the 0.9.2 zip. 0.9.3 has no migration (schema stays 14) and stores
nothing (the Student demo is a link flag only), so nothing runs and nothing is deleted.

From 0.9.2 back to 0.9.1 or 0.9.0: install that zip. 0.9.2 has no migration (schema stays 14) and
stores only the Course tools choice in the browser and a 15-second landing transient per user, so
nothing runs and nothing is deleted. The 0.9.0 "Thinking Quest" menu item's old rewrite slug is
harmless (no flush needed).

From 0.9.1 back to 0.9.0: install the 0.9.0 zip. 0.9.1 has no migration (schema stays 14); it
stores only the Course tools open/closed choice in the browser (localStorage `tq-ts-tools`) and a
15-second landing transient per user, so nothing runs and nothing is deleted; the 0.9.0 teacher
workspace and Tutor's own instructor dashboard return.

From 0.9.0 back to 0.8.4: install the 0.8.4 zip. Migration 14 (schema 14) added the
`tq_reviews.step` column, the `tq_replies` table and an index on `tq_items`; they stay in place: 0.8.4's
migrations stop at 13 and `tq_db_version` (14) is already higher, so nothing runs and nothing is
deleted (checked with 0.8.4 code on a schema-14 database). Known effects under 0.8.4: a teacher's
question shows as the raw word "clarify" in the teacher history and with an empty label in the
learner's earlier comments (0.9.0 shows "Question"); 0.8.4 allows withdraw after step decisions and
stage drafts while the project is locked; its reviews are item-level (step ''). No data is lost:
installing 0.9.0 again shows the steps (an item 0.8.4 verified reads as all steps verified; a whole
resubmission keeps verified steps) and the replies. Do not lower `tq_db_version` by hand.

From 0.8.4 back to 0.8.3: install the 0.8.3 zip. 0.8.4 has no migration (schema stays 13) and stores
nothing new, so nothing runs and nothing is deleted; the 0.8.3 staff preview returns.
Do not lower `tq_db_version` by hand.

From 0.8.3 back to 0.8.2: install the 0.8.2 zip. 0.8.3 has no migration (schema stays 13) and stores
nothing new, so nothing runs and nothing is deleted; the 0.8.2 lesson page ("← Dashboard") returns.
Do not lower `tq_db_version` by hand.

From 0.8.2 back to 0.8.1: install the 0.8.1 zip. 0.8.2 has no migration (schema stays 13) and stores
nothing new, so nothing runs and nothing is deleted; Tutor's header and the 0.8.1 menu return.
Do not lower `tq_db_version` by hand.

From 0.8.1 back to 0.8.0: install the 0.8.0 zip. 0.8.1 has no migration (schema stays 13) and stores
nothing new, so nothing runs and nothing is deleted; the 0.8.0 Home look and Tutor's own menu return.
Do not lower `tq_db_version` by hand.

From 0.8.0 back to 0.7.1: back up the database, then install the 0.7.1 zip. Migration 13 (schema 13)
added `tq_places`; it stays in place: 0.7.1's migrations stop at 12 and do nothing on a newer database
(checked by the round-trip test 0.8.0 -> 0.7.1 -> 0.8.0). Learners see Tutor's dashboard and the
0.7.1 lesson again; work, reviews, positions, private content and saved places are kept; learners who
chose Modern stay Modern, the others follow the site's learning mode. Installing 0.8.0 again brings
Home and the saved places back. Do not lower `tq_db_version` by hand.

From 0.7.1 back to 0.7.0: install the 0.7.0 zip. 0.7.1 has no migration (schema stays 12), so
nothing runs and nothing is deleted (checked by the round-trip test 0.7.1 -> 0.7.0 -> 0.7.1). Work,
reviews, positions and private content are kept; the 0.7.0 home, top bar and "Activity N of 3" row
return. Do not lower `tq_db_version` by hand.

From 0.7.0 back to 0.6.0: install the 0.6.0 zip. Migration 12 (schema 12) added the resume
columns on `tq_progress`, `tq_chapters.status`, the placeholder chapters 2-6 and the
`tq_private_content` table; they stay in place: 0.6.0's migrations stop at 11 and `tq_db_version`
(12) is already higher, so nothing runs and nothing is deleted (checked by the round-trip test).
Known effect: 0.6.0 does not know chapter status, so it lists the placeholder chapters 2-6 as
ordinary chapters (unmapped, no content; opening their work gives 404). Activity and project work,
positions and private content are kept and used again when 0.7.0 is installed again. Uploaded
private content is not encrypted: database backups contain it, so keep backups as private as the
file. The `tq_purge_private_pending` cron event may stay scheduled under 0.6.0 and does nothing
there. Do not lower `tq_db_version` by hand.
