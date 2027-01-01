# Browser harness (Windows)

Headless Microsoft Edge checks on synthetic local pages. The pages are built by rendering the real
plugin classes with WordPress and Tutor replaced by small stand-ins; nothing touches a WordPress site.
Not shipped: the release zip leaves out `tests/`.

## What is here, and what is not

- Runners, job lists, page builders, drivers and mocks of the 0.7.1 to 0.14.2 suites, the keyboard
  checks, the menu suite, the picture script, the DB flow and rollback tests (`t080/`), and the
  setting-off comparison.
- All learner names, notes, feedback and class data are made up (`synthetic-…@example.test`, "Bring
  your robot map", …). The chapter text comes from the plugin's own `content/` folder.
- NOT included and never to be added: the pilot HTML, the private chapter JSON, exam answers, model
  answers, teacher guidance. Nothing in this folder had to be replaced: a scan against the private
  chapter JSON and the pilot's private fields found 0 overlaps when the folder was added. The two
  leak tools (`v070/leakcheck.py`, `v0100/tools/leakpilot.py`) contain no private text; they read the
  private files from the git-ignored `briefs/` folder of a local checkout and print only file, line
  and field kind.
- Machine paths are placeholders (`@@WORK_…@@`, `@@PLUGIN_…@@`); `setup.py` fills them in.

## Requirements

- Windows 10/11 with Microsoft Edge, Git Bash, PowerShell 5.1.
- PHP 8.0+ CLI with mysqli, on PATH.
- Python 3.10+: `pip install -r tests/Browser/requirements.txt` (Playwright drives the installed Edge;
  no `playwright install` needed).
- MariaDB (10.6 or newer) installed; only its binaries are used. The throwaway server listens on
  127.0.0.1:33950, user root without a password, data in the work folder.
- About 1.5 GB of free memory per suite. Run one suite at a time.

## Set up

```
git worktree add ..\tq-prev v0.10.0          (previous release: setting-off comparison, rollback)
python tests\Browser\setup.py --prev ..\tq-prev
```

`setup.py` copies this folder to `%TEMP%\tq-browser` (change with `--work`), fills the placeholders in
(plugin = this checkout, or `--plugin`), downloads Tutor LMS 4.2.5 (free) from wordpress.org for its
CSS (or `--tutor <folder>`), copies the previous release to `<work>\prev`, and creates the database
folder with `mariadb-install-db`. Generated pages go to `<work>\harness`, never into the repository.
Run setup again after changing anything in `tests/Browser`.

## Run (Git Bash; W = the work folder, e.g. `W=$(cygpath "$TEMP")/tq-browser`)

Each command prints one total line; results go to `$W/v0100/results/<suite>.txt` (failing checks are
`FAIL` lines). Suites stop below 1500 MB available memory; `MINMB=800 bash …` lowers that.

```
R=$W/v0100/run-browser-0100.sh
bash $R db-start        # throwaway MariaDB on 127.0.0.1:33950
bash $R flow            # DB flow test of the checkout (creates database tq070), "1008 of 1008"
bash $R db-stop
bash $R regen           # 0.10.0 pages (starts and stops its own MariaDB; needs flow first)
bash $R pages           # 0.10.0 page jobs, 13 jobs at 1440/1024/390
bash $R kb              # real-keyboard checks
bash $R off             # setting off: 20 pages of the checkout vs <work>\prev
bash $R proj            # 0.7.1 job proj-1024 (+ every result line in proj-full.txt)
bash $R lesson          # lesson job l-act2-390
bash $R menu            # 0.8.2 menu suite (or menu-subset)
```

0.11.0 (messages and class discussions; `<work>\prev` = 0.10.0):

```
R11=$W/v0110/run-browser-0110.sh
bash $R11 db-start
bash $R11 flow          # DB flow incl. migration 16, messages, discussions, security, "1141 of 1141"
bash $R11 rollback      # 0.10.0 on the schema-16 database, then this checkout again (15 + 6 checks)
bash $R11 db-stop
bash $R11 regen         # 0.11.0 pages (no database needed)
bash $R11 pages         # 19 jobs at 1440/1024/390
bash $R11 kb            # real-keyboard checks
bash $R11 off           # setting off: 20 pages of the checkout vs <work>\prev
bash $R11 pictures <output folder>
```

0.12.0 (thinking badges and My learners; `<work>\prev` = 0.11.0):

```
R12=$W/v0120/run-browser-0120.sh
bash $R12 db-start
bash $R12 flow          # DB flow incl. migration 17, awards, revoke, seen, My learners, security
bash $R12 rollback      # 0.11.0 on the schema-17 database, then this checkout again (18 + 8 checks)
bash $R12 regen         # 0.12.0 pages (the two Home pages need the database left by flow)
bash $R12 db-stop
bash $R12 pages         # 24 jobs at 1440/1024/390
bash $R12 kb            # real-keyboard checks
bash $R12 off           # setting off: 20 pages of the checkout vs <work>\prev
bash $R12 pictures <output folder>
```

0.13.0 (examination; `<work>\prev` = 0.12.0; the exam routes in the pages are `harness/mockexam.js`, made-up
questions only; the DB flow stores the synthetic `tests/Unit/private-fixture.php` as the checked file):

```
R13=$W/v0130/run-browser-0130.sh
bash $R13 db-start
bash $R13 flow          # DB flow incl. migration 18, begin/answers/submit/marking/release/retry, leaks, security
bash $R13 rollback      # 0.12.0 on the schema-18 database, then this checkout again (18 + 8 checks)
bash $R13 regen         # 0.13.0 pages (the three Home pages need the database left by flow)
bash $R13 db-stop
bash $R13 pages         # 30 jobs at 1440/1024/390
bash $R13 kb            # real-keyboard checks
bash $R13 off           # setting off: 20 pages of the checkout vs <work>\prev
bash $R13 pictures <output folder>
```

0.14.0 (progress reports; `<work>\prev` = 0.13.0; the report routes in the pages are `harness/mockreports.js`,
made-up learners only):

```
R14=$W/v0140/run-browser-0140.sh
bash $R14 db-start
bash $R14 flow          # DB flow incl. migration 19, reports list, one report, report summary, security + all of 0.13.0
bash $R14 rollback      # 0.13.0 on the schema-19 database, then this checkout again (20 + 8 checks)
bash $R14 regen         # 0.14.0 pages (the three Home pages need the database left by flow)
bash $R14 db-stop
bash $R14 pages         # 47 jobs at 1440/1024/390
bash $R14 print         # print preview of one report (print media, A4 PDF)
bash $R14 kb            # real-keyboard checks
bash $R14 off           # setting off: 20 pages of the checkout vs <work>\prev
bash $R14 pictures <output folder>
```

0.14.1 (Class overview fixes; `<work>\prev` = 0.14.0; the overview additions in the pages come from
`harness/mockov0141.js`, made-up data only):

```
R141=$W/v0141/run-browser-0141.sh
bash $R141 db-start
bash $R141 flow          # DB flow: all of 0.14.0 + phase OV (ring = eligible learners, Badges awarded, revoked badges)
bash $R141 regen         # 0.14.1 pages (the three Home pages need the database left by flow)
bash $R141 db-stop
bash $R141 pages         # 12 Class overview jobs at 1440/1024/390
bash $R141 off           # setting off: 20 pages of the checkout vs <work>\prev
```

0.14.2 (one font; `<work>\prev` = 0.14.1; every page gets a fake theme with Inter on body, headings and
form controls; made-up data only):

```
R142=$W/v0142/run-browser-0142.sh
bash $R142 db-start      # the Home / Courses / Student demo / staff pages need the flow database
bash $R142 pages         # 0.14.2 pages and the same pages of <work>\prev
bash $R142 db-stop
bash $R142 font          # 103 jobs at 1440/1024/390: TQ Nunito everywhere (code apart), loaded from the plugin,
                         # no new cut-off text, wrapped menu item or sideways scrolling vs <work>\prev
bash $R142 kb            # real-keyboard checks
bash $R142 off           # setting off: 20 pages of the checkout vs <work>\prev
bash $R142 pictures <output folder>
```

Older suites (pages first, then the jobs; MariaDB running for the generators that render Home):

```
bash $R db-start
bash $W/v090/gen090.sh;  cd $W/v090 && python -u ../v083/runpw083.py jobs090.txt        # 0.9.0
cd $W/v093 && python pages093.py
cd $W/v091 && python -u ../v083/runpw083.py jobs091.txt                                  # 0.9.1
cd $W/v093 && python -u ../v083/runpw083.py jobs093.txt                                  # 0.9.3
bash $W/v084/gen084.sh;  cd $W/v084 && python -u ../v083/runpw083.py jobs-preview.txt   # preview
                         cd $W/v084 && python -u ../v083/runpw083.py jobs-learner.txt   # learner
cd $W/t080 && python $W/v082/pages082.py                                                 # menu + Home pages
powershell -NoProfile -ExecutionPolicy Bypass -File "$(cygpath -w $W/v080/run080.ps1)" -Jobs "$(cygpath -w $W/v082/jobs-home082.txt)"   # Home
bash $W/v083/gen080.sh
powershell -NoProfile -ExecutionPolicy Bypass -File "$(cygpath -w $W/v080/run080.ps1)" -Jobs "$(cygpath -w $W/v080/jobs-lesson.txt)"    # lesson
cd $W && D=drive071.js bash $W/v071/gen.sh
powershell -NoProfile -ExecutionPolicy Bypass -File "$(cygpath -w $W/v071/run071.ps1)" -Jobs "$(cygpath -w $W/v071/jobs-071.txt)"       # 0.7.1
bash $R db-stop
```

Rollback (previous release code on the database left by `flow`): `cd $W/t080 && php rb093.php $W/prev`
(written for 0.9.3 over schema 15; newer releases add their own `rb…php`).

Pictures: `cd $W/v0100 && python pictures0100.py <output folder>` (MariaDB running).

## Known quirks

- 0.7.1 `proj-1024` reports 67 of 68: the 68th line is the driver's INFO line (castle map widths),
  not a check.
- 0.8.2 menu suite: 2495 of 2542 since 0.9.3; the 47 FAIL lines are 0.9.3's intended changes.
- The Edge `--dump-dom` runner (`run080.ps1`, `run071.ps1`) can time out on a slow machine; the same
  job under Playwright: `python -u ../v083/runpw083.py <jobs file> <job name>`.
- Low memory gives "Target crashed" or timeouts; rerun the job alone.
