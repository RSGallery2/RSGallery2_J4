# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

RSGallery2 (RSG2) is a gallery component for Joomla! (J4/J5 line, PHP 8.1+). This repository is the J4/J5 code line; since 2026-10-29 new development for Joomla 6 happens in the separate repository `RSGallery2_J6`. Changes here are maintenance/fixes for the J5 version.

There is no automated test suite. The code is tested by installing the built zip in a Joomla site.

## Build, clean and package folders

`.buildPHP`, `.cleanPHP` and `.packages` are **symlinks** to `../RSGallery2_J4_Dev/...`. They are git-ignored. Their batch files call the separate PHP project `d:\Entwickl\2026\_gitHub\buildExtension` with a `*.tsk` task file. Paths inside a `.tsk` file are relative to `buildExtension/src`, so `../../RSGallery2_J4/src` means this repo's `src/`.

### `.buildPHP`: building installable zips

Use the **`/build` skill** (`.claude/skills/build/SKILL.md`). It holds the targets, version flags, zip naming and the checks before and after a build. Facts that matter outside a build:

- Component, modules and plugins are built separately. The package build (`pkg_rsgallery2`) is **not in scope yet**.
- A build **writes into `src/`**: it changes the version, `<creationDate>` and copyright year in the manifest. For the component, it also copies `src/rsgallery2.xml` over the admin copy (see Conventions).
- Zips go to `.packages/`, which also holds old builds.

### `.cleanPHP`: code maintenance over `src/` (`doFileTasksCmd.php`)

These batches run bulk file tasks, and many of them **rewrite files in `src/` directly**. Variants named `*_log` or with `/isLogOnly=true` only report.

- `exchangeAll_actCopyrightYearLines`: sets the current year in the copyright lines (`php xml ts`)
- `updateAll_fileHeaders`: normalizes file doc headers (package, subpackage, copyright, license, author). `_direct` variants target a single subfolder.
- `exchangeAll_sinceInFiles_local_RSG2`: fills `@since` tags with a version (`/VersionId=`)
- `formatAll_ini_Lines`: formats language `.ini` files and removes duplicate keys
- `encloseAll_jexec_Lines`: normalizes the `defined('_JEXEC')` guard lines
- `createNamespace_log`: compares the namespaces with the expected `Rsgallery2\Component\Rsgallery2\...` (log only)
- `indicateAll_MissingPreFuncCommentInFiles` / `indicateAll_NoDocInPreCommentInFiles_*`: report missing doc comments
- `_phpcs.bat`, `_phpcbf.bat`, `_phpstan.bat`: PHP_CodeSniffer, beautifier and PHPStan from the global Composer install. They use the Joomla core `ruleset.xml` from `d:\Entwickl\2025\_gitHub\joomla-cms`; there is no 2026 checkout. The default search path is `RSGallery2_J4\src`, except in `_phpstan.bat`, which defaults to `e:\wamp64\www\joomla5x`. Argument 1 overrides the path and argument 2 overrides the ruleset. Do not scan the repo root, because it also contains `joomla/` and `vendor/`.

`readme.txt` there notes that the RSG2 adaptation is still a ToDo. Check a task's `srcRoot` before you run it.

## Tooling: Rector (Joomla upgrade refactoring)

`composer.json` only pulls dev tools (`rector/rector`, `joomla-projects/jrector`, `joomla-projects/typehints`).

- `_require_composer.bat`: installs those tools (`composer require --dev ...`)
- `rector_dry.bat`: `vendor\bin\rector --dry-run` (preview changes)
- `rector.bat`: `vendor\bin\rector` (apply changes to `src/`)
- `phpPath.bat`: adds a local WAMP PHP to `PATH`

`rector.php` refactors only `src/`. It uses `joomla/` (see below) as read-only autoload paths for type inference. The active rule sets are PHP 8.1 level, early return, and the Joomla 5 and Joomla 6 rules. The J3/J4 migration rules are commented out. Recent commits are mostly results of these rules (for example `Factory::getDbo()` → `Factory::getContainer()->get(DatabaseInterface::class)`, `getQuery(true)` → `createQuery()`).

## Joomla reference installation: `joomla/`

`joomla/` holds a complete **Joomla 5.4.12** installation. It is git-ignored and is a reference only: never edit it. Look things up there instead of guessing class names, namespaces, method signatures or deprecations:

- `joomla/libraries/src/`: the CMS core, namespace `Joomla\CMS\...`. For example, `MVC/` has the base controllers, models and views, and `Factory.php`, `Table/` and `Form/` are there too.
- `joomla/libraries/vendor/joomla/<package>/src/`: the framework packages, namespace `Joomla\<Package>\...`. Examples are `Joomla\Database\DatabaseInterface`, `Joomla\DI`, `Joomla\Registry`, `Joomla\Event`, `Joomla\Input` and `Joomla\Filesystem`.
- `joomla/plugins/behaviour/compat/src/classmap/classmap.php` (and `extensions.classmap.php`): legacy class aliases (old name → namespaced class) and the version in which each alias is removed. Check them when you replace deprecated classes. Code must not rely on the compat plugins (`behaviour/compat`, `compat6`) being enabled.
- Core extensions (`joomla/administrator/components/com_content`, `joomla/components/com_content`, `joomla/api/components/...`, `joomla/plugins/...`, `joomla/modules/...`) are the reference patterns for how a J5 component is structured. They show `services/provider.php`, the router, API controllers, the webservices plugin, fields and so on.
- `joomla/layouts/joomla/...`: core layouts used through `LayoutHelper::render()`.
- `joomla/media/system/joomla.asset.json` and the `joomla.asset.json` files of other core extensions: the names of the web assets that RSG2 assets can depend on.
- In the code, `@deprecated` tags show what to avoid, because this code line has to keep working toward Joomla 6.

## Layout of `src/`

`src/` mirrors the Joomla site root and is what gets packaged:

- `administrator/components/com_rsgallery2/`: backend plus the **component manifest `rsgallery2.xml`** (version, file lists, SQL, namespace `Rsgallery2\Component\Rsgallery2`, PSR-4 path `src`), `changelog.xml`, `config.xml`, `access.xml`, `sql/` (install, uninstall, `updates/mysql/<version>.sql`), and `install_rsg2.php` (install script). Both of these also exist in the `src/` root; see Conventions.
- `components/com_rsgallery2/`: site (frontend).
- `api/components/com_rsgallery2/`: Joomla Web Services API controllers. The routes are registered by `plugins/webservices/rsgallery2`.
- `media/com_rsgallery2/`: CSS/JS/images, registered through `joomla.asset.json` (Web Asset Manager). JS is split into `backend/`, `site/` and `lib/`.
- `modules/mod_rsg2_*` and `plugins/content/rsg2_*`: optional display modules and content plugins (galleries, images, slideshow, latest/random).
- `administrator/components/com_rsgallery2/modules/mod_rsg2_dashboard`: **one** administrator module for the RSG2 dashboard (position `cpanel-rsgallery2`). Its parameter `type` (`statistics`, `latest_galleries`, `latest_images`) selects the sub layout `tmpl/default_<type>.php`. Add new dashboard content as another type, not as another module. The module is shipped inside the component (manifest `<folder>modules</folder>`). `install_rsg2.php` installs or updates it in `postflight` (`installAdminModules()`, with a new `Installer` instance) and uninstalls it with the component. Its own `install_mod.php` places one instance per type on the dashboard: on first install, and on update only when no instance exists at all. The dashboard is reached by the icon behind "RSGallery2" in the admin menu (manifest `<menu><params><dashboard>`). The tile block comes from `presets/rsgallery2.xml` through `addDashboardMenu()` in `install_rsg2.php`.
- `plugins/console/rsg2_console`: CLI commands. The command classes are in the admin `src/CliCommand/` (config get/set/reset, gallery and image lists).
- `package/pkg_rsgallery2.xml` + `install_pkg.php`: package manifest that bundles the component and selected extensions. Package building is not in scope yet.

Each part follows standard Joomla 4+ MVC: `src/{Controller,Model,View,Table,Field,Helper,Service,Extension}`, `tmpl/<view>/` for view templates, `forms/` for form XML, and `services/provider.php` for DI. Admin and site share the namespace root (`...\Administrator\...` and `...\Site\...`).

### Domain concepts that span files

- **Data**: the main tables are `#__rsg2_galleries` (a Joomla nested-set tree, `lft`/`rgt`, root node) and `#__rsg2_images`, plus `#__rsg2_comments`, `#__rsg2_acl` and others (see `sql/install.mysql.utf8.sql`). Configuration lives in the component params (`ComponentHelper::getParams('com_rsgallery2')`). It does **not** live in `#__rsgallery2_config`, which is the legacy J3x config table.
- **Image files**: they are stored under `images/rsgallery2/<galleryId>/<size>/<file>`, for example `.../2/600/x.jpg`, `.../2/thumbs/x.jpg` and the original. Path building is in `Helper/PathHelper.php`, `ImageReference*` and the site `ImagePathsData` / `ImagePathsJ3xData`.
- **"J3x" suffix**: everything named `*J3x` / `*j3x` (models, views, layouts, fields, `MaintenanceJ3x`, `ConfigJ3x`) is either legacy compatibility (J3x-style site displays such as root galleries, image wall and slide page) or migration of old RSG2 J3x data. The J3x data is in the `#__rsgallery2_*` tables and the old `images/rsgallery` folder. The non-J3x variants are the new J4-style displays.
- **Upload**: the admin `UploadController` plus the `media/.../js/backend` upload JS create image records and resized copies. The API has matching endpoints (`ReserveimgidController`, `UploadimgfileController`, `RecreateSizesController`).
- **Maintenance**: the admin `Maint*` / `Maintenance*` controllers and models handle DB consolidation, image regeneration, cleanup and J3x transfer.

## Conventions

- Indentation (`.editorconfig`): PHP and XML use 4 spaces; JS, CSS and JSON use 2 spaces; other files use tabs. Line endings are LF.
- Every user-facing change gets an `<item>` in the `changelog.xml` of the affected extension, under the topmost (upcoming) `<changelog>` version. The sections are `fix`, `change`, `addition`, `note` and so on. The component uses `administrator/components/com_rsgallery2/changelog.xml`. Each module and plugin has its own `changelog.xml` next to its manifest, and the manifest points to it with `<changelogurl>` (raw GitHub URL on `master`), which Joomla's extension manager shows. The upcoming version is the next fix version (e.g. `5.0.1` while the builds are at `5.0.0.x`).
- **Duplicated files that must stay identical.** Two files exist twice:
  - `src/rsgallery2.xml` ↔ `src/administrator/components/com_rsgallery2/rsgallery2.xml` (component manifest)
  - `src/install_rsg2.php` ↔ `src/administrator/components/com_rsgallery2/install_rsg2.php` (install script)

  `src/rsgallery2.xml` is the **master copy**. The component build updates it and copies it over the admin copy, so a change made only in the admin copy is lost at the next build. Edit the `src/` root copy, or edit both copies. `install_rsg2.php` is not synced by the build, so keep both copies equal by hand. Compare each pair **before a build**, ignoring line endings (`diff --strip-trailing-cr ...`), and report only a difference. `src/rsgallery2.formatted.xml` is not a synced copy.
- The version, creation date and copyright year in the manifests are normally changed by the build (`/build` skill), not by hand.
- **SQL update files** `src/administrator/components/com_rsgallery2/sql/updates/mysql/<major.minor.patch>.sql` (e.g. `5.2.0.sql`): Joomla tracks the schema version by these names. Each `-f`, `-r` or `-m` component build needs one; the `/build` skill creates it (empty). When the DB structure in `sql/install.mysql.utf8.sql` changes, put the matching `ALTER`/`CREATE` statements into the file of the **next fix version** (e.g. `5.3.5.sql` while at `5.3.4.x`), creating it if needed.
- Language strings live in `language/en-GB/*.ini` per extension part, with the `COM_RSGALLERY2_` prefix.

- Before any changes discuss your ideas and wait for confirmation.

Roadmap

1. [ ] dashbouard for the component
1. [ ] check deprecations (for J6)
2. [ ] Upgrade functions to php 8.4 style

