# Changelog

## [2.3.0] - 2026-12-12
### Added
- Clear repeated CPFs. While the same CPF is stored in more than one account,
  the form refuses it for every one of them ("CPF already exists"), so none of
  these people can save their profile, and nothing could be done about it from
  this plugin. The conversion page now has **Repeated CPFs** next to each CPF
  input field: it lists the accounts (CPF masked) and, after confirmation,
  clears the CPF from all of them. The accounts are kept; each person types the
  CPF again and the form accepts it only for the first one. A value corrected
  in the meantime is kept, and a "user updated" event is triggered for each
  account.
  - CLI `cli/clear_duplicates.php --field=<shortname> [--execute]`.

## [2.2.2] - 2026-12-12
### Changed
- A new CPF input field starts with two buttons: **Convert an existing field**
  (opens the conversion page) and **Create a new CPF input field** (shows the
  rest of the form). Creating a second field when the CPF is already stored in
  a text field would keep it in two places. Editing an existing field is not
  affected. Without JavaScript, the buttons are shown above the whole form.
- The notice that linked to the conversion page from the bottom of
  Site administration > Users > User profile fields was removed (the
  conversion page is reached from the new field form, or directly).
- Brazilian Portuguese: the type is called "Campo de CPF" everywhere (the
  plugin name already was), instead of "CPF input".

## [2.2.1] - 2026-12-12
### Changed
- The conversion page only applies a change sent by POST (the Moodle
  confirmation buttons already use POST), so the session key never needs to
  travel in a URL.
- The "Switch back to text" confirmation says that values changed or deleted
  by other plugins after the conversion are not brought back.
- The simulation counts every account that shares a CPF with another account
  as repeated (before, the oldest account was counted as valid).

## [2.2.0] - 2026-12-12
### Added
- Convert an existing profile field to CPF input in place, and back to text.
  Moodle does not let the type of an existing field be changed, so sites that
  already store CPFs in a text field had to create a new field and migrate the
  data. The field now keeps its id, short name, settings and stored values;
  only the type changes and CPF validation is turned on. The text settings are
  saved and restored when switching back (with a maximum length of at least 14,
  so a CPF typed with dots and dash is not cut off).
  - Page `user/profile/field/brcpf/convert.php` (site administrators), linked
    from Site administration > Users > User profile fields, with a simulation
    that counts valid, invalid, repeated and empty values before converting.
  - CLI `cli/convert_field.php --field=<shortname> [--to=brcpf|text] [--execute]`.
- Brazilian Portuguese strings for the new texts.
### Changed
- `$plugin->supported` now goes up to Moodle 5.3 (tested on 5.0 and 5.3).

## [2.1.2] - 2026-12-12
### Fixed
- CPF validation no longer pads the value with leading zeros. Values without
  exactly 11 digits are now rejected. Before, inputs such as `191`, `0191` or a
  CPF missing its last two digits could be accepted (and stored) when the padded
  value happened to be a valid CPF.
- A non-empty value without any digit (for example `abc`) is now rejected
  instead of being saved as an empty CPF.
- The input asks mobile browsers for the numeric keyboard (`inputmode="numeric"`).
### Removed
- `edit_field_set_data()`, which Moodle never called (the parent class has no
  such method); the input mask already formats the stored digits.
### Changed
- CPF normalization and validation moved to `\profilefield_brcpf\cpf`, so other
  code can use exactly the same rules as the form.
### Added
- PHPUnit tests for the field validation (`tests/field_test.php`).

## [2.1.1] - 2026-08-28
### Fixed
- `cli/migrate_cpf.php --dry-run` now correctly counts records that would
  be updated separately from records that would be created, matching the
  summary shown by a real (non-dry-run) execution.

## [2.1.0] - 2026-08-28
### Added
- CLI scripts `cli/check_cpf_migration.php` (read-only diagnostic) and
  `cli/migrate_cpf.php` to migrate CPF data from a legacy profile field
  into a `brcpf` field, normalizing values to digits only.
- README section (English and Portuguese) documenting how to use the
  migration CLI scripts.

## [2.0.1] - 2026-08-28
### Changed
- Renamed plugin component from `profilefield_cpf` to `profilefield_brcpf`.
### Fixed
- Removed extra whitespace in a privacy metadata language string.
- Fixed remaining Moodle coding style (phpcs) violations.

## [2.0.0] - 2026-05-04
### Added
- GPL license headers and full PHPDoc across all PHP files.
- Privacy API implementation (`classes/privacy/provider.php`, null
  provider, required since Moodle 4.5).
- `privacy:metadata` language strings (en, pt_br).
- `$plugin->supported` compatibility matrix for Moodle 4.5 through 5.2.
- `display_data()` to show the formatted CPF (`XXX.XXX.XXX-XX`) on the
  profile page.
- `edit_field_set_data()` to pre-format the value when opening the edit
  form.
### Changed
- Corrected `@package` from `cpf_text`/`cpf` to `profilefield_cpf`.
- Renamed helper methods to snake_case (`normalizecpf` -> `normalize_cpf`,
  etc).
- Renamed `is_unique()` to `cpf_is_unique()` to avoid clashing with the
  base class's public method.
### Fixed
- CPF validation order: the format is now validated before the uniqueness
  check (previously uniqueness was checked first).

## [Legacy] - 2014 - 2026-02-11
- Original plugin `profilefield_cpf`, compatible with Moodle 2.2+, later
  updated for Moodle 4.5+ compatibility (PHP 8 warnings, deprecated APIs).
- Forked from [moodle-profilefield_cpf](https://github.com/willianmano/moodle-profilefield_cpf).
