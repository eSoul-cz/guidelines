---
title: Architecture
---
# Project guidelines - Architecture

## Admin panels

An admin panel built on Filament is a separate user interface: the frontend rules of the Inertia pages do not apply to it.

- Its panel provider is `App\Domain\Providers\Filament\AdminPanelProvider`, listed in `bootstrap/providers.php`. Like every provider it holds wiring only, never a business rule.
- Filament resources MAY be used for plain CRUD: maintaining data that carries no business rule beyond validation.
- A custom action that performs a business operation dispatches the corresponding command ([cqrs.md](cqrs.md)) instead of reimplementing it.
- The panel's language is the signed-in user's choice (`users.locale`), else the application's locale (`APP_LOCALE`). A middleware of the panel sets it before the panel renders, because the panel does not run in the `web` group, and a language item in the panel's user menu changes it. It is independent of the content languages the panel edits. Filament's own interface follows it from Filament's translation files; text the project adds to the panel follows it too and, where the project has the text catalog (`package/i18n`), is catalog copy.
