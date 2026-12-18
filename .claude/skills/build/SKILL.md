---
name: build
description: Build installable RSGallery2 zips (component, a module, a plugin, or all of them) with the .buildPHP batches, including the duplicate-file check before the build.
argument-hint: "[target|all] [-d|-s|-f|-r|-m]"
disable-model-invocation: true
---

# Build an RSGallery2 extension zip

Arguments: `$ARGUMENTS`. Argument 1 is the target (default `component`). Argument 2 is the version mode (default `-d`).

## Background

- Each batch in `.buildPHP` runs `pushd ..\..\buildExtension\src` and calls `buildExtensionCmd.php -f ../../RSGallery2_J4_Dev\.buildPHP\<name>.tsk <option file>`. PHP is taken from `e:\wamp64\bin\php\php8.4.5\` if that exists, otherwise from `PATH`.
- The `.tsk` file sets `/type` (component, module or plugin), `/srcRoot`, `/buildDir` (`.packages`), `/name` and `/mani:isUpdateActCopyrightYear=true`. It may also set `/prefixZipName=`.
- The build reads and updates the manifest `<srcRoot>/<extension>.xml`. For the component it then copies `src/rsgallery2.xml` over `src/administrator/components/com_rsgallery2/rsgallery2.xml`. It does **not** sync `install_rsg2.php`.
- `build__develop.bat`, `build__step.bat`, `build__fix.bat` and `build__release.bat` are wrappers for `build.bat -d|-s|-f|-r` (component only). The other batches take the flag directly.
- Not targets of this skill:
  - `build_rector.bat` builds the component from the separate checkout `../RSGallery2_J4_rector/src` with the zip prefix `rector`.
  - `doApplyOld2New/` contains older or experimental task variants.
  - These have no build batch: `mod_rsg2_galleries`, `mod_rsg2_image`, `mod_rsg2_images` and the content plugins `rsg2_galleries`, `rsg2_image`, `rsg2_images`, `rsg2_latest_*` and `rsg2_random_images`.
- `.buildPHP/README.md` documents the flags and options.

## 1. Resolve the target

| Target | Batch | Manifest that the build changes |
|---|---|---|
| `component` | `build.bat` | `src/rsgallery2.xml` (then copied to the admin folder) |
| `mod_rsg2_gallery` | `build_mod_rsg2_gallery.bat` | `src/modules/mod_rsg2_gallery/mod_rsg2_gallery.xml` |
| `mod_rsg2_slideshow` | `build_mod_rsg2_slideshow.bat` | `src/modules/mod_rsg2_slideshow/mod_rsg2_slideshow.xml` |
| `mod_rsg2_slidepage` | `build_mod_rsg2_slidepage.bat` | `src/modules/mod_rsg2_slidepage/mod_rsg2_slidepage.xml` |
| `mod_rsg2_dashboard` | `build_mod_rsg2_dashboard.bat` | `src/administrator/components/com_rsgallery2/modules/mod_rsg2_dashboard/mod_rsg2_dashboard.xml` (administrator module, also shipped in the component zip) |
| `plg_console` | `build_plg_rsg2_console.bat` | `src/plugins/console/rsg2_console/rsg2_console.xml` |
| `plg_gallery` | `build_plg_rsg2_gallery.bat` | `src/plugins/content/rsg2_gallery/rsg2_gallery.xml` |
| `plg_webservice` | `build_plg_rsg2_webservice.bat` | `src/plugins/webservices/rsgallery2/rsgallery2.xml` |
| `all` | each of the eight batches above, in this order, with the same flag | all eight manifests |

The component zip contains the administrator module `mod_rsg2_dashboard` (component folder `modules/`), and `install_rsg2.php` installs it. Its **separate** build is only needed for installing the module on its own. A change to the module therefore needs a **component** build as well.

With `all`, each extension keeps its **own** version, so the flag raises every version separately. For example, `-s` raises the component from `5.3.3` to `5.3.3.1` and `mod_rsg2_gallery` from `5.0.0.10` to `5.0.0.11`. For `all`:
- Run the checks in step 2 **once** before the first batch.
- For `-f`, `-r` and `-m`, ask **once**, showing a table of all eight extensions with their current and expected new versions.
- Run step 3 and step 4.1 for each batch in turn. If a batch fails, or produces no new zip, **stop** and do not run the remaining batches. Report which builds have already finished.
- Run steps 4.2 and 4.3 once at the end. The summary is a table with one row per extension: target, old version → new version, and the zip name.

**The package build (`pkg_rsgallery2`, `build_package.bat`) is not in scope yet.** If the user asks for it, say so and do not run it.

If the target is unknown or has no batch, stop and say so. Do not create new batch or task files without asking.

Version mode (source: `.buildPHP/README.md`). The option files are in `buildExtension/src/options_version_tsk/`. The version format is `major.minor.patch.build`.

| Flag | Name | Change, for example from `5.3.3.2` | Option file | Typical use |
|---|---|---|---|---|
| `-d` | develop | no change (`5.3.3.2`) | `build_develop.opt` (empty) | rebuild for local testing |
| `-s` | step | `0.0.0.x` +1 → `5.3.3.3` | `build_step.opt` (`/isIncreaseBuild`) | developer step: reinstall with a different version ID |
| `-f` | fix | `0.0.x.0` +1, build reset → `5.3.4` | `build_fix.opt` (`/isBuildFix`) | bug-fix release |
| `-r` | release | `0.x.0.0` +1, lower parts reset → `5.4.0` | `build_release.opt` (`/isBuildRelease`) | feature release |
| `-m` | major | `x.0.0.0` +1, lower parts reset → `6.0.0` | `build_major.opt` (`/isIncreaseMajor`) | incompatible release |

The examples show the expected result. After the build, report the version the manifest really contains (step 4.2).

**For `-f`, `-r` and `-m`, show the current version and the expected new version, and ask the user for confirmation before you continue.** `-d` and `-s` need no confirmation.

Every mode, `-d` included, also updates `<creationDate>` and the copyright year in the manifest. A task file can prevent the date change with `/isDoNotUpdateCreationDate=true`, but none of the current `.tsk` files set it.

## 2. Checks before the build

1. Compare the duplicated files, ignoring line endings (LF/CRLF):
   - `diff --strip-trailing-cr src/rsgallery2.xml src/administrator/components/com_rsgallery2/rsgallery2.xml`
   - `diff --strip-trailing-cr src/install_rsg2.php src/administrator/components/com_rsgallery2/install_rsg2.php`

   If both pairs match, say nothing about them. If either pair differs, **stop**. Show the diff and ask which side is correct. For the component, the build overwrites the admin manifest with `src/rsgallery2.xml`. Do not compare them again after the build.
2. Run `git status --short src/`. Mention uncommitted changes, but they do not block the build.
3. Component only: read the current `<version>` in `src/rsgallery2.xml` and the topmost `<version>` in `src/administrator/components/com_rsgallery2/changelog.xml`. If the changelog has no entry for the version being built, warn the user (informational).
4. Note the newest file in `.packages/`, for example with `ls -t .packages | head -1`.
5. Component with `-f`, `-r` or `-m` only: the SQL update file for the expected new version must exist **before** the build, because the zip ships the whole `sql` folder (see "SQL update files" in `CLAUDE.md`). It is `src/administrator/components/com_rsgallery2/sql/updates/mysql/<major.minor.patch>.sql`, e.g. `5.3.5.sql`. If it already exists (prepared for a DB change), keep it as it is. Otherwise create it as an **empty** file. Mention this in the confirmation question from step 1.

## 3. Run the build

The batches use relative paths (`pushd ..\..\buildExtension\src`), so they **must** run with `.buildPHP` as the working directory. Use PowerShell:

```powershell
cmd /c 'cd /d d:\Entwickl\2026\_gitHub\RSGallery2_J4_Dev\.buildPHP && .\<batch> <mode>'
```

For example: `cmd /c 'cd /d d:\Entwickl\2026\_gitHub\RSGallery2_J4_Dev\.buildPHP && .\build.bat -s'`. Keep both the `cd /d` inside `cmd` and the `.\` prefix:
- `cmd` does not reliably take over the PowerShell location, for example after `Push-Location`.
- `cmd` does not search the current folder for programs here (`NoDefaultCurrentDirectoryInExePath`), so `build.bat` without `.\` fails with "Der Befehl "build.bat" ist entweder falsch geschrieben oder konnte nicht gefunden werden".

A component build takes only a few seconds; use a timeout of about 5 minutes. If the PHP output shows an error or `exit build...`, stop and report the relevant output lines.

## 4. Checks after the build

1. Name the new zip in `.packages/` (newer than the one noted in step 2.4) and its size. The name follows `<name>[.<prefix>].<version>_<yyyymmdd>.zip`, for example `rsgallery2.5.3.3_20261216.zip`. A second build on the same day may get a `.01` suffix. If no new zip appeared, report that the build failed.
2. Show `git diff` of the changed manifest(s), which contain the version, creation date and copyright year. Check that the new version matches the expected result from the version-mode table. If it doesn't, point out the difference. For a component `-f`/`-r`/`-m` build, also check that the SQL update file from step 2.5 matches the real version; if not, report it and ask before renaming it and rebuilding.
3. Summarize: the target, the old version → the new version, the zip file name, and the files changed or added in `src/` (including a new SQL update file).

Do **not** commit and do not revert the manifest changes. Leave that to the user.
