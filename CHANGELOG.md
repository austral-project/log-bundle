# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

### Changed

- List of the errors: the columns of the class and of the message have the size `col--wrap` (design-bundle), their long values without spaces no longer widen the list; needs the design-bundle of this change
- List of the errors: the statuses have a color (`ErrorLogAdmin::statusChoices()`, `status` of a choice of `ChoicesColumn` of list-bundle, rendered by `Austral:SelectStatus` of design-bundle): new `error`, in progress `warning`, resolved `success`, ignored and archived `neutral`; needs the list-bundle and design-bundle of this change
- Page of an error: the back button to the list is in the place of the picto of the headband (`backUrl` of `Austral:Headband`, design-bundle), no longer in its actions

First version of `austral/log-bundle`: the errors of the site, recorded in the database and grouped.

### Added

- Journal of the submissions refused by the antispam protection of form-bundle (`austral.form.antispam.rejected`), apart from the errors: entity `AntispamRejection` (table `austral_log_antispam_rejection`, interface, repository, skeleton, `austral.entity_manager.antispam_rejection`), one line by form, layer, masked IP and day with its counter, written by `Record\AntispamRejectionRecorder` on the connection `austral.log.connection`. It never breaks the form: a failure is logged. Loaded only when form-bundle is enabled and the entity exists; needs the form-bundle of this change.
- Configuration `austral_log.antispam`: `enabled`, `retention_days`, `layers`, `excluded_forms`; `austral_log.entities.antispam_rejection`.
- `austral:log:purge` also deletes the antispam rejections older than `austral_log.antispam.retention_days` days (`Purge\AntispamRejectionPurger`); `--days` and `--status` are for the errors only.
- Module `log/antispam` of the admin (`Bridge\Admin\AntispamRejectionAdmin`): list, filters, search, deletions, export; check of its table on the configuration page (only when it cannot be read).
- `ErrorLog` and `ErrorOccurrence` entities (mapped superclasses), their interfaces, their repositories and the `App\Entity\Austral\LogBundle\` skeletons (tables `austral_log_error` and `austral_log_error_occurrence`).
- `ErrorStatus` enum: `new`, `in_progress`, `resolved`, `ignored`, `archived`; a resolved or archived error that comes back goes back to `new`.
- `Monolog\ErrorLogHandler`, added to MonologBundle by the extension (`prepend()`): records from the level `austral_log.level`, from every channel; the 4xx are ignored, except the codes listed in `austral_log.capture_client_errors`.
- `Fingerprint\FingerprintGenerator`: the occurrences are grouped by class, file from the root of the project, line and message without its values.
- `Context\Sanitizer` and `Context\ContextCollector`: context of each occurrence (URL, method, route, user id, headers, environment, versions, trace without the arguments), sensitive values masked, also in the route parameters of the path (`/password/reset/{token}`) and in the parameters of the URLs found in the headers, the context and the extra (`Referer`...).
- `Record\ErrorRecordFactory` and `Record\ErrorRecorder` (`austral.log.recorder`): writes with plain SQL on a second connection (`austral.log.connection`, built by `LogConnectionPass` like the connection `austral_log.connection`), out of the transaction of the application; keeps the last `austral_log.occurrences_limit` occurrences; never throws, and stops trying after a failure until reset.
- `Status\StatusManager` (`austral.log.status_manager`): changes the status of one or several errors, saves the date of the change and dispatches `austral.log.status_changed` (`ErrorStatusChangedEvent`); `ErrorLog::changeStatus()`.
- A regression (resolved or archived error that comes back) also sets the date of the change of status.
- `EntityManager\ErrorLogEntityManager` (`austral.entity_manager.error_log`).
- `austral:log:purge` command and `Purge\ErrorPurger` (`austral.log.purger`): deletes the errors resolved or archived for more than `austral_log.purge.after_days` days, with their occurrences, by batches; `--days`, `--status`, `--dry-run`; dispatches `austral.log.purged` (`ErrorsPurgedEvent`). The new, in progress and ignored errors are never purged.
- `austral:log:report` command and `Report\ErrorReporter` (`austral.log.reporter`), defined when `austral_log.report.enabled` is true (needs symfony/mailer and twig/twig): email report of the new errors and of the regressions since the last report, at most one by period (`hourly`, `daily`, `weekly`), nothing when there is nothing new; `--force`, `--dry-run`. HTML and text templates `@AustralLog/email/report.html.twig` and `report.txt.twig`. The errors are marked as reported (`ErrorLog::$notifiedAt`, column `notified_at`) once the email is sent.
- Bridge with admin-bundle (`src/Bridge/Admin/`, loaded only when admin-bundle is enabled): module `log/errors` with the list of the errors (filters, the levels shown as they are, search, export), the page of an error with its last occurrences (action `show`, template `@AustralLog/admin/error.html.twig`), the changes of status through the `StatusManager` (action `status`, POST + CSRF), delete and delete all; checks of the configuration page (`ConfigurationCheckListener`); tile `warning` (`pictoTile`, an illustration of design-bundle), description of the category of the configuration page (`configuration.descriptions.log`); translations `austral.en.yaml` / `austral.fr.yaml`.
- The occurrences of an error are deleted with it by the ORM too (`cascade: ['remove']`), on the databases without cascade of the foreign keys.
- Configuration `austral_log`: `enabled`, `level`, `capture_client_errors`, `connection`, `occurrences_limit`, `purge` (`after_days`, `statuses`), `report` (`enabled`, `frequency`, `recipients`, `from`, `subject`, `limit`), `entities`.
- Tests of the configuration, of the container, of the fingerprints, of the masking, of the factory, of the recorder, of the handler, of the statuses, of the purge, of the report and of the module of the admin (functional tests) on SQLite.
- Page of an error in the admin (`@AustralLog/admin/error.html.twig`) with the components of design-bundle and the generic classes of the show pages of admin-bundle: `Austral:Headband` (class of the exception, status and level, link back and buttons of the statuses), the message and the last occurrences in cards (trace in `<details>`, context), the details of the error in the column on the right (`.austral-admin-aside`)
- Structure recommended by Symfony: `config/`, `templates/` and `translations/` at the root of the package (`AustralLogBundle::getPath()`); the Twig namespace `@AustralLog` and the paths of the templates do not change
### Changed

- **BREAKING** Every PHP file is in strict mode (`declare(strict_types=1)`): a scalar of the wrong type given to a method of the bundle (an `int` for a `string`, a numeric string for an `int`…) throws a `TypeError` instead of being converted
- `ErrorLogAdmin` uses `Austral\Contracts\Action\Action` (list-bundle: `Austral\ListBundle\Action\Action` moved to austral/contracts); needs the admin-bundle and list-bundle of this change

