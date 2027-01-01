# SchuWeb Birthday

Joomla site module that lists the upcoming birthdays of the site's users. Birthdates come from an
"integration" (Kunena, Community Builder or JomSocial). A "connection" decides what the name links to:
nothing, the profile, a Kunena thread created on the birthday, or a greeting e-mail sent once.
Element `mod_sw_kbirthday` (legacy name, see issues #59/#63), namespace `SchuWeb\Module\Birthday`.
Latest release 3.1.2 (2024, J4 + J5). Work in progress: **4.0.0** = Joomla 5 + 6 only (J4 dropped, Kunena 6.4 doesn't
support it), bug fixes and modernisation; tracking issue #86.

## Repository layout

```
src/mod_sw_kbirthday/
  mod_sw_kbirthday.xml        module manifest (options, languages, update server, changelog URL)
  install.script.php          legacy InstallerScript (old-version migrations)
  install.sql / uninstall.sql tables, no schema update folder yet
  services/provider.php       DI: ModuleDispatcherFactory + HelperFactory
  src/Dispatcher/Dispatcher.php   checks the integration, picks the helpers, fills $res for the layout
  src/Helper/BirthdayHelper.php   abstract: SQL for the birthdays, days/age/date strings, "once per day" cache
  src/Helper/{Default,Profil,Kunena,Mail}Helper.php   one per "connection" option (getUserLink)
  src/Helper/Integration/{Kunena,Comprofiler,Jomsocial}Helper.php   one per "integration" option
  tmpl/default.php, kunena_bottom*.php   layouts
  language/<tag>/            en-GB is the source of truth
  media/mod_sw_kbirthday/    css + image
builder.xml       Phing build (zip)
update/update.xml Joomla update feed (served via https://birthdaymoduleupdate.schultschik.de -> raw GitHub main)
changelog.xml     Joomla changelog feed (via https://birthdaymodulechangelog.schultschik.de)
dev/              setup-dev-container.sh, fixture.sh + fixture[-cb].sql / cleanup[-cb].sql (test data)
```

Helpers are created by name from the options: `getHelper(<connection>.'Helper')` and
`getHelper('Integration\\'.<integration>.'Helper')`, so option values must match class names.
Tables: `#__schuweb_birthday` (once-per-day cache), `#__schuweb_birthday_message` (user -> Kunena topic),
`#__sw_kbirthday` (who got the greeting e-mail this year).

## Compatibility rules (target: J5.4 + J6, PHP 8.1 – 8.5)

Same rules as SchuWeb Sitemap (`~/Git/SchuWeb-Sitemap/CLAUDE.md`):
- Only APIs that exist in all supported Joomla versions without the b/c plugin: no `Factory::getDbo()`,
  no `CMSObject`, no `J*` aliases, prefer `$app->getIdentity()` / `$app->getInput()`.
  Use `createQuery()` instead of the deprecated `getQuery(true)` (exists in every J5/J6).
- Kunena: 6.4 (J5.4.10+), 7.x (J6); Community Builder 2.12 (J5 + J6). Since 6.4 Kunena objects no longer extend `CMSObject`
  (`getError()` / `getErrors()` are gone, see #67). Check the Kunena source in the dev sites:
  `<webroot>/libraries/kunena/src/`.
- Explicit nullable types, no dynamic properties.
- Installed sites update in place: a change of stored data (option names/values, tables) needs its migration
  in the same commit (install script or SQL update file).
- Joomla core source per version: `~/projects/schuweb-extensions/birthday/container/dev/j{5,6}/html/libraries/src/`.
- Code style: PSR-12, 4 spaces, docblock header (`@version sw.build.version`, copyright, GPL-3.0-or-later,
  author) and `\defined('_JEXEC') or die;` in every PHP file.

## Build placeholders

`sw.build.version` and `sw.build.date` are replaced by Phing. **Never replace them in the source.**
`__BUMP_VERSION__` goes into `@since` of new code and is replaced with the release version before a release
(the code still has some `_BUMP_VERSION_` with one underscore: same meaning, fix when touched).

## Dev environment (podman)

Folder: `~/projects/schuweb-extensions/birthday/` (`git/` = this repo, `container/dev/` = the stack,
`packages/` = build output). Compose file `container/dev/podman-compose.yml`, project name `birthday-dev`.
Rootless podman, keep-id mapping (same as sitemap-dev, needs the AppArmor override described there).
Containers are not always running: ask before starting them. `podman-compose up -d` / `down` in `container/dev`.
Its ports (433xx) collide with no other local stack (port register: `~/projects/schuweb-extensions/README.md`).

| Joomla | PHP | Kunena | CB | Web | MariaDB (host) | Xdebug | Web root |
|--------|-----|--------|----|-----|----------------|--------|----------|
| 5.4 | 8.3 | 6.4.19 | 2.12.0 | http://localhost:43310 | 43311 | 9014 | `container/dev/j5/html` |
| 6.2 | 8.4 | 7.1.2  | 2.12.0 | http://localhost:43320 | 43321 | 9015 | `container/dev/j6/html` |

(43300/9013 were the J4 site, removed on 2026-12-20; the port block stays reserved.)

- Backend login `admin` / `jdevadminpw1` (dev only). DB `jdevdb`, `jdev` / `jdevpw`, prefix `jos_`:
  `mariadb -h127.0.0.1 -P43321 -ujdev -pjdevpw jdevdb`. Debug mode + maximum error reporting are on.
- The repo is mounted at `/KBirthday`; `modules/mod_sw_kbirthday`, `media/mod_sw_kbirthday` and the
  language files are symlinks into it, so edits are live. Re-create with
  `podman-compose exec -T --user www-data php-j6 /KBirthday/dev/setup-dev-container.sh` (also discover-installs
  the module the first time).
- Packages for installs (Joomla, Kunena, CB) are in `~/projects/schuweb-extensions/downloads/`, mounted
  read-only at `/downloads`. The Joomla CLI installer unpacks next to the zip, so copy it to `tmp/` first:
  `cp /downloads/x.zip tmp/ && php cli/joomla.php extension:install --path=tmp/x.zip`.
- Community Builder: install `pkg_communitybuilder_2.12.0_inner.zip` (the real Joomla package from
  `extensions/packages/` inside the CB web installer zip; the original comes from the NAS share
  `software/Joomla Extensions/CommunityBuilder`). JomSocial (commercial): not installed, test copy requested.

### Test data

`dev/fixture.sh [-c] [5|6]` (from the host, needs the running stack) applies `dev/fixture.sql` after
`dev/cleanup.sql`; `-c` only removes it. Where CB is installed it also applies `dev/fixture-cb.sql`
(creates the CB date field `cb_birthday` once, CB profiles with the same birthdates, module 9003). Ids 9000-9099. Birthdays are relative to today: re-apply on another day.
- Users 9001-9009 with Kunena birthdates: today, tomorrow, +2 (HTML in the name), +3 (hidden via `hideuser`),
  +5, +20, yesterday, 29 Feb, none (Kunena default `1000-01-01`); 9010/9011 have the date of a profile save as birthdate (Kunena stores that for an empty field), 9012 has no registration date;
  9000 is the bot for forum threads.
- Kunena section 9000 / category 9001 for the thread connection.
- Modules on `sidebar-right`: 9000 Kunena/default (published), 9001 Kunena/forum thread (unpublished,
  creates a topic on page view), 9002 once per day (unpublished), 9003 CB integration + profile links (published).

## Branches & release

Same workflow as SchuWeb Sitemap: a branch per change off `main` (`feature/…`, `fix/…`), PR, then
fast-forward into `main` (`git push origin <branch>:main`), no GitHub merge buttons, signed commits.
`master` is legacy, leave it alone. Release: changelog.xml block on top, update/update.xml block per Joomla major,
tag `X.Y.Z`, zip on the GitHub release, archive the zip in `~/Dokumente/SchuWebExt/releases/mod_sw_kbirthday/`.

Build until the repo has its own tooling (issue "QA + build tooling"):
`~/Git/SchuWeb-Sitemap/dev/build.sh X.Y.Z ~/projects/schuweb-extensions/birthday/git`
→ `~/projects/schuweb-extensions/birthday/packages/SchuWeb_Birthday_Module/`.
