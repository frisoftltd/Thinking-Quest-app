# Handoff — Tangnest Thinking Quest

## Version

- Released: 0.2.0 (Phase 1). Previous: 0.1.1 (updater).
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

## Tests run

- `php -l` on every PHP file: no syntax errors (local PHP 8.3; code written for PHP 7.4).
- `php tests/Unit/AccessPolicyTest.php`: 34 of 34 checks passed, exit code 0.
- Class load check (all 22 classes and interfaces load without WordPress; migrations implement
  the interface).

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

## Next action

Update staging to 0.2.0 (Check for Updates, or upload the release zip), copy the Environment box from the
Thinking Quest screen, map Chapter 1, switch on the test panel, and run the NOT RUN list with
test accounts that use synthetic email addresses.
