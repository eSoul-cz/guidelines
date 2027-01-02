# Changelog

All notable changes to `esoul-cz/guidelines` are recorded here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package uses [Semantic Versioning](https://semver.org/). A release is a pull request that changes only this file; the tag follows the merge.

## [Unreleased]

### Added

- `general/security-and-data.md` › Production access › Software installed at the customer's site: rules for software that runs where we have no operator and nobody can run commands. Its start MAY run migrations and add the application's own basic data, only as missing rows, both tested on a copy of a real installation before the release; changes of the customer's existing data take a prepared command after a verified backup, started by a person. An agent still never writes to production. `general/deployment.md` › The production start entrypoint and `framework/lsr/deployment.md` › Stack runtime point to it. Applications on our servers are unchanged. Skills affected: none.

### Changed

- `framework/laravel/deployment.md` › the variables of a deployed stack: a variable left out of the stack falls back to the local default of `.env.example` unless the image sets it itself with `ENV`. Skills affected: none.
- `general/deployment.md` › Environments and releases (owner's decision, 2026-12-13): production is always a new deployment, with its own manifest (`<name>-production`), its own stack on the production server and its own secrets with fresh values. A staging stack MUST NOT become production, neither by a change of its manifest nor as a copy; it keeps running as staging. The data production starts with comes from a deliberate import or migration step, never from the staging deployment. Staging and production are the two release environments; dev means local development.
- `general/workflow.md`, `profile/internal/workflow.md` › Branches: the branch lifecycle says the same: for the release `main` deploys a new production deployment, and the staging stack is never turned into production.
- `general/public-website.md` › Preview gate, `framework/astro/deployment.md` › Preview protection: the gate is switched off on the production deployment at launch; the staging stack keeps it.
- `framework/astro/tools.md` › Jenkins `Checks` stage and Playwright, `framework/astro/testing.md`, `general/testing.md` › Running tests (owner's decision, 2026-12-31: "I'm against running playwright in Jenkins."): Playwright never runs in Jenkins or another CI. The smoke and SEO specs stay required; the author runs `pnpm test:e2e` against the built `dist/` before the review, with the browsers installed locally. The Jenkins `Checks` stage keeps install, audit, lint, format, type check, unit tests, build and `pnpm verify`, and the `smoke` check of `astroPipeline` stays off. **What a project must do:** run `esoul-guidelines sync`, remove every Playwright run from its `Jenkinsfile` and run the specs locally. Skills affected: `esoul-quality-gates` (`references/gates.md` puts the Playwright smoke in the Jenkins `Checks` stage, and `SKILL.md` and `references/gates.md` expect the Playwright suite in CI), `esoul-testing` (run levels), `esoul-project-lifecycle` (new stack, audit), `esoul-workflow` (`references/web.md`), `esoul-website-launch` and `esoul-uat` (templates and references that put Playwright or axe in CI); all fixed in eSoul-cz/skills, branch `docs/playwright-local-only`.

## [0.10.0] - 2026-12-11

Guidelines for the eSoul template addons `design-system` and `tailwind-shadcn` ([ADR-0009](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/adr/0009-own-component-library.md), accepted 2026-12-11; [plan](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/plan/design-system.md)): the frontend styling system becomes a choice of two layers on styling-neutral framework and package layers. `package/design-system` holds the rules of the own component library, the default of the templates; the new `package/tailwind-shadcn` holds the Tailwind CSS and shadcn-vue rules that used to be part of `framework/laravel`, `framework/lsr`, `framework/astro`, `package/inertia-vue` and `package/laravel-inertia`, for existing projects and for new ones that still choose them.

**What a project must do.** A project that keeps Tailwind CSS and shadcn-vue adds `"package/tailwind-shadcn"` to `layers` in `esoul-guidelines.json` and runs `esoul-guidelines sync`; the `tailwind-shadcn` template addon does it (the template-update entry that records the addon). Until then the generated guidelines of such a project lack the Tailwind and shadcn-vue rules, and nothing else changes. A project on `package/design-system` changes nothing. A project has one styling layer: a config that lists `package/design-system` with `package/tailwind-shadcn` (or with `package/laravel-inertia-react`) is refused by `sync`, `check` and `init`.

Skills affected: `esoul-design-system` (new in [eSoul-cz/skills](https://github.com/eSoul-cz/skills): it points at the sections of `package/design-system` and covers a new project and a migration from `package/tailwind-shadcn`), `esoul-project-update` (the step that records the addon `tailwind-shadcn` in an existing project), `esoul-project-lifecycle` (`references/stacks/*.md` list the package layers and the styling layer of each framework: `package/design-system` by default, `package/tailwind-shadcn` where that addon is recorded), and the `vue` group of `layers.json`, which installs the `shadcn-vue` skill only for a project with `package/tailwind-shadcn`; no other skill restates a changed rule.

### Added

- `package/design-system` › `frontend.md`: components of the design system compose other design-system components (nesting is expected); a project's widgets (carousel, mega menu, cookie banner) are own components of the design system; the copied files are formatted by the project's formatter like any other file.

- Conditional blocks in guideline Markdown: `<!-- when: <layer> -->` … `<!-- /when -->` and `<!-- when: any: <layer>, <layer> -->` inside any section. `sync` keeps a block only when the project's `layers` contain the layer (at least one of them for `any:`) and removes the markers, so a rule for one framework no longer needs a label on every bullet. An unknown layer name, a nested or unclosed block, a stray closer, a malformed marker and a heading inside a block fail `sync`, `check` and the tests with the file and the line. Blocks are resolved in each source file before the layers merge. Syntax in the README, section "Conditional blocks". `package/tailwind-shadcn` uses it for its Laravel, LSR and Astro bullets (the labels are gone) and `package/design-system` for its Vue and Astro paths and sentences.
- `package/design-system`, the layer of the project's own copy of the eSoul kit (the foundation and components that the `design-system` template addon copies into the project; there is no package) and the project's own components, with three topics:
  - `frontend.md`: the sections Design system (replaces the sections of the same name of `package/inertia-vue` and `framework/lsr`: one entry point, the `App` prefix, component CSS in the component's own CSS file, a domain-independent design system, `reka-ui` and the kit's packages as ordinary project dependencies that only design-system components import, the project's ownership of the copied files with deviations recorded in `docs/design-system/components.md` and general improvements offered back to `app-templates`, accessibility ownership, project interactive components: native element, existing components, Reka UI, then the WAI-ARIA pattern), Design tokens (replaces the `@theme` text of `framework/astro`: `tokens.css` as the one token file with neutral defaults that the project edits in place, primitives against semantic values, `light-dark()`, `[data-theme]` and `[data-density]`, no literals), CSS architecture (the layer order of `design-system/layers.css`, one global CSS entry, the component CSS split by the bundler, optional section entries, no unlayered CSS, the class naming the component and `data-*` attributes naming its variants and states, `data-*` for variants of a thing against utility classes for general rules, the layout primitives as classes, the open project-owned list of token-only utilities), Pages and components (pages, layouts and application components write their own HTML with the layout primitives, which are classes with `data-*` options, and the project's utilities; the threshold at which markup becomes a component; scoped styles discouraged; the extension path in the project's copy; template changelog entries applied by `esoul-project-update`), Browser support (Baseline Widely without fallbacks, Newly only with a polyfill that has a deletion date or as an enhancement, Limited not used, native elements first), Design to component map (replaces the section of `framework/astro`: `docs/design-system/tokens.md` and `components.md`, the design source of each token, visual deviations recorded with the client's approval), Design-system exceptions (a described lint disable, a project exception with an ADR, a Filament panel keeps Tailwind) and a Responsive layout section (replaces the section of `framework/astro`; it also holds the rule that new UI works at the reference widths and in dark mode). There is no Tailwind CSS section: the Filament layer's section is the panel's alone.
  - `testing.md` › Design-system tests: the copied widgets carry their Playwright keyboard and axe specs (`pnpm test:a11y`), a project that changes a widget's behaviour re-runs its spec locally and records the result in the pull request, a project's own widget gets a spec of the same shape, a pure composition has none, a story for every component and variant (the catalogue, not a test), the visual review against the design at 390 and 1440 px.
  - Design-system entry: it re-exports each component from its own file (`export { default as AppDialog } from './ui/AppDialog/AppDialog.vue'`), not through a barrel, so a page loads only the CSS of the components it uses; the Astro entry and the entry of the Vue islands do the same.
  - `testing.md`, `tools.md`: the Playwright specs run locally with `pnpm test:a11y`, never in CI and never from a Jenkinsfile.
  - There is no separate token contract: the kit is a baseline that the project modifies in place. `tokens.css` is the one token file, it holds every token the components read with a neutral default, and the project edits those values to its design, adds its own tokens and removes none a component reads. The global CSS entry imports `design-system/layers.css`, then `tokens.css`; the stylelint `referenceFiles` lists only `tokens.css`; `docs/design-system/tokens.md` lists every token of `tokens.css`, and a token the design does not set keeps the neutral value ("neutral, not in the design"). Kit updates that add or change a token reach `tokens.css` as a merge by hand.
  - The kit is the baseline the project reshapes: where the design has its own version of a kit component (button, card, link, skip link, form fields), the project edits the kit component (status `edited` in `components.md`, the reason in its Deviations table) instead of keeping a duplicate own component; own components are for what the kit lacks.
  - Inside the design system (`components/ui/`, `design-system/`) a `style` attribute may set custom properties only, for per-instance values; elsewhere `design-system/no-inline-style` forbids any `style` attribute.
  - `frontend.md` › CSS architecture: no `:has()` anchored at the root (`html`, `body`, `:root`); state of the root comes from an attribute that script sets, because the browser re-evaluates a root-anchored `:has()` after every DOM change (the stylelint preset of the template refuses it).
  - `tools.md` › Design system: the dependencies (no registry, token, `.npmrc` scope line or `minimumReleaseAgeExclude` for the design system), the scripts `storybook`, `storybook:build`, `stylelint` and `test:a11y`, Storybook, the local stylelint configuration with `referenceFiles`, the local ESLint configuration module and plugin (rules prefixed `design-system/`), the updates from the template, and what is committed and what is generated.
  - The layer is detected from the foundation file `design-system/layers.css` in the CSS root of the stack (`resources/css`, `assets/css` or `src/styles`), not from a dependency; the addon also adds it to `esoul-guidelines.json`, and `init` keeps it in an existing config.
- `package/tailwind-shadcn`, the layer of the baseline styling system (Tailwind CSS 4, shadcn-vue) that the `tailwind-shadcn` template addon brings, with two topics:
  - `frontend.md`: Project structure and locality (the private primitives in `design-system/ui`), Design system (shadcn-vue primitives, with the `Ui` prefix and the `App` alias, `components.json` and `cn()`; Utility classes and tokens), Tailwind CSS (the rules for Laravel, LSR and Astro, each in a conditional block for its framework) and Frontend commands (the Prettier plugin of LSR).
  - `tools.md` › Versions: the Styling row.
  - The layer is detected from `components.json` in the project root, unless the design-system foundation file or `package/laravel-inertia-react` says the project has another styling system; the addon also adds it to `esoul-guidelines.json`, and `init` keeps it in an existing config. An Astro project has no `components.json`, so the addon adds the layer there.

### Changed

- `package/design-system` › `frontend.md` (decision 25): pages, layouts and application components are no longer composed only of components. They write their own HTML structure and use the design system's layout primitives and utilities as classes, with no inline style; the section is renamed `Pages and components` (anchor `#pages-and-components`, was `#pages-from-components`). The layout primitives (`app-stack`, `app-cluster`, `app-grid`, `app-center`, `app-sidebar`) are classes with `data-*` options (`data-gap`, `data-columns` on `app-grid`), not components. `data-*` styles the variants and states of the thing it sits on; a general rule that applies to any element is a utility class. The utilities in `utilities.css` are an open list the project owns: small, single-purpose, tokens only, no utility per spacing or colour value. A `<style>` block in a page is discouraged and `design-system/no-style-block` reports it as a warning, not an error (`tools.md`). A structure becomes a component when it has behaviour, CSS of its own, or is reused by pages for different content, even without styles; a structure used once stays in the page. A project on `package/design-system` rewrites its pages' use of `AppStack`, `AppCluster`, `AppGrid`, `AppCenter` and `AppSidebar` to the classes when it takes the matching template changelog entry.
- `package/design-system` › `frontend.md`, `tools.md` (decision 26): one directory per component. `ui/<Name>/` holds the Astro and the Vue form of a component together with the one `<Name>.css` that both import, the stories and the a11y spec; in an Astro project the Vue components are no longer in `ui/vue/<Name>/` (the island entry `ui/vue.ts` and the entry `ui/index.ts` keep their roles). Stories are named `<Name>.astro.stories.ts` and `<Name>.vue.stories.ts`. A component's CSS is `<Name>.css`, written like `AppButton.css`: the layer statement at the top, everything inside `@layer components`, every selector rooted at the component's class, so a component has no `<style>` block and no `:global()`; `design-system/no-style-block` is an error inside the design system and stays a warning outside it, and the new stylelint rule `design-system/component-scope` checks the selectors of `ui/**/<Name>.css`. The Scoped styles bullet of the Astro projects in CSS architecture is replaced by Scope by name, not by compiler.
- `package/design-system` › `frontend.md`, `testing.md`, `tools.md` (decision 27): stories of a project's own components are opt-in, decided once per project with the user and recorded in `docs/design-system/components.md`; the kit's components keep their stories. An own widget keeps its `<Name>.a11y.spec.ts` (keyboard and axe, written with `ui/a11y-harness.ts`) whatever the decision, and has at least the story that spec drives, because the harness opens a story of the built Storybook (`iframe.html?id=<story>`).
- `package/design-system` › `frontend.md`, `testing.md`: a component's CSS that styles another component's class (a parent adjusting a nested component) uses a selector one class stronger than that component's own rule, never source order and never `!important`; the rule against reaching into another component's classes excepts it. The a11y run scans each story as its own test, listed from `storybook-static/index.json`.
- The catalog lists `package/design-system` and `package/tailwind-shadcn` last, after `package/i18n`, in that order, because they replace or add to sections of the layers before them.
- The framework and package layers are styling-neutral: the Tailwind CSS and shadcn-vue rules moved to `package/tailwind-shadcn`, wording unchanged, each framework's rules in a conditional block where the layer serves several. Moved: `package/inertia-vue/frontend.md` › Design system (the `Ui` prefix and the `App` alias of private primitives, the shadcn-vue bullet; the neutral rules stay), › Utility classes and tokens (whole subsection, now in the layer's Design system), › Project structure and locality (the `design-system/ui` line of the tree); `framework/laravel/frontend.md` › Tailwind CSS (whole section); `framework/lsr/frontend.md` › Tailwind CSS (whole section), › Design system (the shadcn-vue bullet), › Frontend layout (the `assets/css/tailwind.css` and `components.json` rows), › Frontend commands (the Tailwind class-sorting plugin of Prettier); `framework/astro/frontend.md` › Design tokens (the `@theme` block, the plugin, no arbitrary values and the component classes; the tokens-defined-once and rem rules stay), › Responsive layout (not Tailwind's defaults); the Tailwind and shadcn-vue rows of the Versions tables of `framework/lsr`, `framework/astro` and `package/laravel-inertia`. A project exception that names a moved heading keeps its anchor in a project with `package/tailwind-shadcn` (the headings Tailwind CSS, Design system and Utility classes and tokens are in that layer); in a project with `package/design-system` the Design system section is replaced, as before, and Utility classes and tokens is not carried over: Tailwind utility classes are not used there (the classes of the project's own `utilities.css` are part of the design system). A project without either layer has neither.
- `package/filament/frontend.md` › Tailwind CSS is self-contained: the panel keeps Tailwind CSS whichever styling layer the project has, and the bullet states the theme's token rules itself (CSS-first, semantic colours, no hex and no arbitrary values; the Tailwind entry is `app.css` with `package/tailwind-shadcn`, the theme's own CSS otherwise) instead of pointing at the Tailwind section of `framework/laravel`.
- `framework/laravel/frontend.md` and `package/laravel-inertia/frontend.md` › Stack no longer name Tailwind CSS or shadcn-vue; the sentence on a Filament panel says its theme's CSS follows the Filament layer. `package/laravel-inertia-react` mirrors both (its Stack text and its Versions table) and carries the Tailwind CSS section itself, word for word the Laravel bullets of `package/tailwind-shadcn`: the `design-system` addon has no React variant, so a React project selects neither styling layer.
- `package/design-system` no longer replaces the Tailwind CSS sections of `framework/laravel` and `framework/lsr` (they no longer exist); it keeps its replaces of the neutral Design system section of `package/inertia-vue` and `framework/lsr` and of the Design tokens, Responsive layout and Design to component map sections of `framework/astro`. Its introduction says that the other layers name no styling system.
- `esoul-guidelines.json` is refused when it lists two of `package/design-system`, `package/tailwind-shadcn` and `package/laravel-inertia-react`.
- Review rules that recurred across a client's reviews ([#35](https://github.com/eSoul-cz/guidelines/issues/35)):
  - `general/workflow.md` › Pull requests: before the first review the description maps every case the issue names to its test, its evidence or `not covered: <reason>`, and attaches the evidence the issue asks for. `general/code-review.md` › What a reviewer checks against, item 1: a criterion is read as wide as its words, and a case missing from the map is a finding.
  - `general/testing.md` › Regression tests: the proof that the test fails without the fix is one line in the description, `reverted <change> → <test> fails`, written once and not repeated in every review round. A review-round fix still needs a test only when it fixes a bug.
  - Forms in `package/laravel-inertia-react/frontend.md` and `package/inertia-vue/frontend.md`: an edit submits only the changed fields, and a request's outcome comes only from its own callbacks, never from the form's shared error state. `framework/laravel/requests-and-validation.md` › Partial updates: the handler merges the sent fields onto the row it reads under the lock.
  - `framework/laravel/cqrs.md` › Writing commands: a check made before the lock (a policy, a state, a status) runs again under it, and a handler that locks rows of more than one kind keeps the module's one documented lock order. The same line in `framework/lsr/architecture.md` › Queries that stay correct on real data, with a pointer from `package/lsr-cqrs/cqrs.md` › Writing commands.
  - Not adopted: an idempotency key on every retryable create (a project ADR for creates with money or external side effects), and a test of the scope change between a bus check and the lock (policies stay the place of authorization, [#25](https://github.com/eSoul-cz/guidelines/issues/25)).
- A CMS site is published by its publisher, not by Jenkins, and one CMS publishes several sites in several languages ([ADR-0010](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/adr/0010-cms-publisher-worker.md), [ADR-0011](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/adr/0011-cms-multiple-sites.md), [ADR-0012](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/adr/0012-cms-content-translation.md)):
  - `framework/astro/deployment.md`: the heading *Site with a CMS: image to Komodo* is renamed **Site with a CMS: the publisher** (an exception recorded on the old heading moves to it). Jenkins builds and deploys only the publisher image (`astroPipeline` mode `publisher`); the publisher builds every publish and, at its start, every code deploy; no image carries a built `dist/`. The `FROM scratch` image is the new *Site with a CMS: Jenkins fallback* (`CMS_BUILD_TRIGGER=jenkins`, only with `DEPLOY_SCHEME=manual`). *Publish flow* is rewritten: the trigger, `DEPLOY_SCHEME=auto|manual`, what the editor sees, failures and rollback; `CMS_PUBLISH_TIMEOUT` defaults to 10 minutes, and only the fallback lists the build agent in `CMS_API_ALLOWED_IPS`. New sections *Incremental builds* (`PUBLISHER_INCREMENTAL`, the nightly full build, the compare guard), *The CMS API stays internal* (the project network, FastCGI, `nginx.refuse_cms_api`) and *Sites and their tokens* (one publisher stack per site, `CMS_SITE_<KEY>_*`). *Build arguments*: a publisher's come from its stack's `env`. *Reverse proxy and TLS*: `/cms-api/` is refused, and the manifest key `locales` gives each language its 404.
  - `framework/astro/content.md` › C: contract v2 and its invariants, publication by the publisher, and the subsections *Sites and site modes* (`CMS_SITE_MODE=shared|scoped`), *Shared blocks and the menu* and *Languages and fallback pages* (URLs, dictionaries and the build check, fallback pages with `lang`, notice and canonical, a 404 per language); *Routes and languages* points to them.
  - `framework/astro/seo.md`: the new section *Several languages* (`hreflang` only for real translations, `x-default`, fallback pages out of `hreflang`, the sitemap, `llms.txt` and Markdown, sitemap alternates, `llms.txt` by language); *Meta* and *Canonical and Open Graph* point to it.
  - `framework/astro/architecture.md`: the `C-headless` row is built by the publisher, the frontend repository holds it, a backend may publish several sites, and the forms resolve the site from `Origin` and answer in the page's language. `framework/astro/tools.md` › Versions: the delivery row.
  - `general/deployment.md` › How an application reaches production: a CMS publish runs in the site's publisher, without a pull request or a Jenkins build.
  - Skills affected: `esoul-project-lifecycle` (`references/stacks/astro.md`, the scaffold step names "the Dockerfile": a CMS frontend's is `publisher/Dockerfile`); no other skill restates a changed rule.
- A migration never seeds data, a seeder only adds what is missing, and any other change of existing data is a data command run by hand:
  - `framework/laravel/deployment.md` › Migrations and seeders: a migration moves or transforms existing data only as part of a schema change (renaming ENUM values, filling a column before it stops being nullable, splitting a column, rewriting stored values after a rename that the code requires). Each deliberate seeder (the data every environment needs, demo content, a one-off or project-specific seeder) is run by hand with `--class=`; a project MAY group them (for example under `ProductionSeeder`), nothing requires it. A seeder MUST be add-only: it never deletes, overwrites or modifies existing data, so it is idempotent without a run-once mechanism (no `seed_runs` table). New data for an existing environment is a new or extended add-only seeder, run the same way. A change of existing data outside a schema change is a data command, no longer a migration: deterministic, safe to rerun, logging what it changes (before and after, or counts), and for critical data with a built-in snapshot and restore.
  - `general/deployment.md` › The production start entrypoint: the new rule that a migration MUST NOT seed data; deliberate seeders MUST be add-only, each runs on its own, and grouping them is optional. `general/security-and-data.md` › Production access: a change of existing data outside a schema change is a reviewed data command run by hand, with the same requirements, never a migration or a seeder; the approved writes name the deliberate seeders and data commands.
  - Skills affected: `esoul-workflow` (`SKILL.md` said data corrections ship as reviewed migrations or commands: now data commands, outside a schema change).
- The language of an admin panel and the text the project adds to it (the CMS admin localisation, option (c) of [the assessment](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/plan/cms-admin-localisation.md)):
  - `package/i18n/architecture.md` › What is catalog copy: text the project adds to a panel is catalog copy also when only administrators see it (before: only when visitors or customers also see it). Filament's own interface stays on Filament's translation files, and a wording fix of it is an override in `lang/vendor/<namespace>/<locale>/`. › One locale authority: an admin panel takes its language from the signed-in user, not from the URL or the visitor's choice, independently of the content languages.
  - `package/filament/architecture.md` › Admin panels: the panel's language is the user's choice (`users.locale`), else `APP_LOCALE`, set by a panel middleware and changed from a language item in the user menu.
  - Skills affected: none restates a changed rule.

### Fixed

- Conditional blocks: a line of inline code in triple backticks (` ```example``` `) no longer opens a code fence in `sync`, `check` or the section split, so a block after it is resolved; a block may name a layer of a guideline source that the project did not select, which `check` (working from the committed copy) now accepts; `init` without interaction writes the detected layers in the catalog's order, so a layer that replaces a section of another (`package/design-system`) comes after it.
- `package/tailwind-shadcn/frontend.md`: the shadcn-vue primitives rules and the `cn()` rule are in a block for `package/inertia-vue`, so an Astro project no longer gets them.
- `package/i18n/frontend.md`: the references to *Design system*, *TypeScript* and *Composables with module-level state* name the frontend package's guidelines instead of linking to anchors. Those headings exist only where that package is installed; a project with `package/i18n` and no frontend package (laravel-cms) got broken links.

## [0.9.0] - 2026-12-01

Internationalisation guidelines for the eSoul template addon `i18n` ([ADR-0007](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/adr/0007-i18n-addon.md)): the new layer `package/i18n` holds the rules of the text catalog, and a flag in the Wayfinder CI note is renamed.

Skills affected: `esoul-project-lifecycle` (`references/stacks/laravel*.md` lists the package layers a Laravel project selects: add `package/i18n` where the `i18n` addon is applied), and the `i18n` group of `layers.json` in [eSoul-cz/skills](https://github.com/eSoul-cz/skills), which is detected by `package/i18n`; no other skill restates a changed rule.

### Added

- `package/i18n`, the layer of the text catalog, with the four topics of ADR-0007:
  - `architecture.md` › Internationalisation: the source and default language as the project's choice (recorded in `CONTEXT.md` and `lang/locales.json`, no rule assumes a language), what is catalog copy and what is not (database content stays in JSON columns, Filament's own interface stays on its files), keys (camelCase, group = the feature or page branch), one locale authority (Laravel's, set by the middleware; the frontend follows it), the three locale representations (`ll_CC`, BCP 47, URL segment), URLs per locale with the default locale unprefixed and `hreflang` alternates, framework and validation messages from the gettext domain `laravel` and the application's from the catalog, `Intl` for dates and numbers, and the translation driver (`native` default, `php` for threaded runtimes or a host without `ext-gettext`).
  - `frontend.md`: a section in Project structure and locality for `<js-root>/i18n/`, and the section Internationalisation: copy only through the facade (never `vue3-gettext` directly, never hard-coded text), literal keys or finite key maps, HTML only through `langHtmlText` and `v-html`, locale switching through the backend, generated files never edited or committed.
  - `testing.md` › Internationalisation: a feature's test renders at least one key in a non-source locale, against a fixture catalog and under the production driver; the behaviours that break quietly are pinned once; user-facing error text is still not asserted. Catalog completeness: the compile is the gate, not a test.
  - `tools.md` › Internationalisation: committed files and build output, `texts:cache:compile`, `translations:compile`, `translations:laravel:extract` and `texts:locale:add`, both compiles in CI and in the image, adding a locale, the PO round trip with Poedit or Weblate and what a Laravel upgrade changes.
  - The layer is not detected from Composer: the addon adds it, and `init` keeps it in an existing config.

### Changed

- The catalog lists `package/i18n` after the other package layers (it adds to the `package/inertia-vue` sections), so an interactive `init` writes it after `package/inertia-vue` and `package/laravel-inertia`.
- `package/laravel-inertia/tools.md` › Read-only verification: the CI note about generated Wayfinder modules names `PHP_ARTIFACTS_PREGENERATED=true` instead of `WAYFINDER_TYPES_PREGENERATED=true`. The flag now says that the PHP stage already generated every file a Vite plugin would call PHP for (Wayfinder, the text catalog). A project's pipeline sets the new name together with the template and the shared Jenkins libraries ([eSoul-cz/jenkins-libraries](https://github.com/eSoul-cz/jenkins-libraries) set both during the transition).

## [0.8.0] - 2026-11-28

Two engine layers, `package/mariadb` and `package/postgres`, hold what depends on the production database engine of a Laravel project, and `init` detects them from `DB_CONNECTION`. OTLP over HTTP/protobuf becomes the default transport, an instance that holds only invented data MAY seed demo accounts, a rollback is safe only while the previous release can read what the current one wrote, only a date-time the user enters is converted to an instant (a calendar date stays a `DATE`), a React module a lazy resolver loads default-exports its component, and the Laravel tools text is corrected. Layers changed: `general` (`deployment.md`, `security-and-data.md`), `framework/laravel` (architecture, deployment, requests-and-validation, testing, tools), `package/laravel-inertia-react`; new `package/mariadb` and `package/postgres`. **A minor release** (new layers; `init` detects them): templates and projects raise the constraint to `^0.8` (`composer require --dev esoul-cz/guidelines:^0.8 -W`); a Laravel project adds `package/mariadb` or `package/postgres` to `esoul-guidelines.json` or reruns `init`.

Skills affected: `esoul-project-lifecycle` (`references/stacks/laravel.md` lists the package layers a Laravel project selects: add the engine layer), `esoul-review` (`references/review-passes.md` repeats the MariaDB and MySQL migration pitfalls; read it against `package/mariadb`), `esoul-guidelines` (layer and detection list in `SKILL.md`: the engine layer from `DB_CONNECTION`). None changes behaviour.

### Fixed

- `framework/laravel/tools.md` › Known pitfalls links `architecture.md#persistence`, which exists (it linked a `#migrations` heading that does not) ([#29](https://github.com/eSoul-cz/guidelines/issues/29)). The LSR link to `architecture.md#migrations` resolves and stays.
- `framework/laravel/tools.md` › Where tools run: the first setup copies `.env.example` to `.env` before `composer install`, because `package:discover` boots the application and an application that needs a variable from `.env` fails there otherwise ([#28](https://github.com/eSoul-cz/guidelines/issues/28)).
- `framework/laravel/requests-and-validation.md` › Validation rules: only a date-time the user enters is converted to an instant; a calendar date or a time of day stays `DATE`/`TIME`, as `domain.md` › Time and dates already says ([#18](https://github.com/eSoul-cz/guidelines/issues/18)). No LSR file carries the sentence.
- `package/laravel-inertia-react/frontend.md` › Component files: any module a lazy resolver loads by its default export (not only an Inertia page module) default-exports its component; the function stays named ([#27](https://github.com/eSoul-cz/guidelines/issues/27)).
- `general/deployment.md` › Observability: OTLP over HTTP/protobuf (`:4318`) is the default, gRPC (`:4317`, needs the PHP `grpc` extension) is optional per project, and logs go to standard output and error, with OTLP logs optional ([#26](https://github.com/eSoul-cz/guidelines/issues/26)). No framework deployment text names gRPC.
- Demo accounts ([#24](https://github.com/eSoul-cz/guidelines/issues/24)): `general/security-and-data.md` › Sessions and accounts, `general/deployment.md` › The production start entrypoint and `framework/laravel/deployment.md` › Migrations and seeders: on an instance that holds only invented data a demo seeder MAY create demo accounts whose passwords come from the stack's secrets, never from code. Every other seeder still creates no account outside local development.
- `general/deployment.md` › Environments and releases › Rollback: a rollback is safe only while the previous release can read what the current one wrote; when it cannot, fix forward ([#31](https://github.com/eSoul-cz/guidelines/issues/31), closed as not planned beyond this sentence).

### Added

- Engine layers ([#30](https://github.com/eSoul-cz/guidelines/issues/30)): `package/mariadb` (MariaDB and MySQL) and `package/postgres` hold what depends on the production database engine of a Laravel project. `package/mariadb`: a `MariaDB and MySQL` section in `architecture.md` (names within 64 characters, a native `ENUM` for a column with more than two values), the limit in `testing.md` › Database in tests, and the strict-mode (`timestamp()` without `nullable()` or a default, error 1067) and `ONLY_FULL_GROUP_BY` pitfalls in `tools.md` › Known pitfalls. `package/postgres`: a `PostgreSQL` section in `architecture.md` (names within 63 bytes, which PostgreSQL truncates silently; `enum()` is a `varchar` with a `CHECK`) and the limit in `testing.md`.
- `init` detects the engine of a Laravel project from `DB_CONNECTION` in `.env.example` (`mariadb` or `mysql` adds `package/mariadb`, `pgsql` adds `package/postgres`, `sqlite` or no setting adds nothing; the last uncommented setting counts). The layer follows the framework layer in the config. `list` shows both.

### Changed

- `framework/laravel` keeps an engine-neutral rule under the same headings and points at the engine layer: `architecture.md` › Persistence (an enum column is mapped through a cast and constrained as the engine layer says; generated names stay within the production engine's identifier limit), `testing.md` › Database in tests (the identifier-length test checks the limit of the configured engine) and `tools.md` › Known pitfalls (the engine layer lists the traps). No heading was renamed or removed, so every project exception anchored on `framework/laravel/architecture.md#persistence`, `testing.md#database-in-tests` or `tools.md#known-pitfalls` still passes `check`.
- **Existing Laravel projects:** add the engine layer after `framework/laravel` in `esoul-guidelines.json` (`package/mariadb` for MariaDB or MySQL, `package/postgres` for PostgreSQL) or rerun `esoul-guidelines init`, then `sync`. Without it the rendered text no longer states the identifier limit, the enum storage or the MariaDB pitfalls. A project that keeps its own identifier-length test keeps working; the template's test reads the limit of `DB_CONNECTION`.

## [0.7.0] - 2026-11-28

A project can take guideline layers from repositories other than this package (guideline sources, [ADR-0006](https://github.com/eSoul-cz/esoul-infrastructure/blob/master/docs/adr/0006-guideline-sources.md)): a client's private house rules, rules for a private library, a third party's rules, or the guidelines of an external template addon. A source's layers are selected as `<source>:<layer>`, their text is copied into the project and committed, and `check` stays offline. The bundled layers do not change, and a project without sources renders the same output. **A minor release** (the next 0.x minor, because the lock schema and the layer and exception patterns change): templates and projects raise the constraint to `^0.7` (`composer require --dev esoul-cz/guidelines:^0.7 -W`) and the lock is rewritten as schema 2 on the next `sync`; commit it. Two things are new for the environment: `sync`, `update` and `source:add` run the `git` CLI (the PHAR and the Docker image need `git` for them, `check` needs neither), and the package requires `symfony/process` and `composer/semver`.

Skills affected: `esoul-guidelines`, `esoul-project-update`, `esoul-project-lifecycle` (sources, `update`, prefixed layer ids and exception rules, the `.esoul/guidelines/` copy; one issue in [eSoul-cz/skills](https://github.com/eSoul-cz/skills), released with this minor).

### Added

- Guideline sources ([#32](https://github.com/eSoul-cz/guidelines/issues/32)): `esoul-guidelines.json` gains `"sources": {"<name>": {"url": "...", "ref": "main"}}`. A source repository holds `guidelines/<group>/<name>/<topic>.md`, `guidelines/source.json` (`name`, `description`, `installer`, a Composer-style constraint on the installer version; unknown keys are an error) and a `CHANGELOG.md`. Layer ids and exception rules take the prefix (`acme:package/sso`, `acme:package/sso/auth.md#tokens`); the merge, the `<!-- from: ... -->` marker and `<!-- replace: ... -->` work as for bundled layers, and the rule that no exception waives a `security-and-data` rule applies to every source.
- Committed copy: `sync` copies the files of the selected source layers and `source.json` into `.esoul/guidelines/<source>/`. It fetches (with the `git` CLI and the developer's own credentials) only when the copy lacks a selected layer or the lock has no record of the source, at the locked commit, or at the head of `ref` for a source without a lock entry; a second `sync` without a config change runs no `git` command and writes no file. A copy edited by hand is refused unless `--force`.
- `esoul-guidelines source:add <url> [--ref=main]`: reads `source.json`, adds `sources.<name>`, offers the source's layers (none, and a printed list, without a terminal) and runs `sync`.
- `esoul-guidelines update [source...]`: moves each pin to the head of its `ref`, re-copies, re-renders and prints the lines the source's `CHANGELOG.md` gained since the old commit; no new commit changes nothing.
- `check` verifies the copies offline: it fails on a file under `.esoul/guidelines/` edited, added or deleted by hand (the message names the file), on a selected source layer missing from the copy, on a configured source missing from the lock, and on a `source.json` whose name or installer constraint does not hold. It never runs `git`.
- Errors that name the cause: a config key that differs from the `name` in `source.json`, two sources with the same name, an unknown `<source>:` prefix in `layers` or `exceptions`, an `installer` constraint that excludes the running installer (a development build satisfies every constraint), and a git failure (git's own message).
- `list` shows the layers of a source whose copy is present, with their prefix.
- Symlinks are never followed in a source: a fetched source that contains one is refused (its clone is removed), and a copy whose files, layer directories or parents (`.esoul/`, `.esoul/guidelines/`) are or lie behind a symlink is refused by `sync`, `check` and `list` without reading the target.
- README: "Guideline sources".

### Changed

- Lock `schema_version` 2: a `sources` object (`url`, `ref`, `commit` and the sha256 of each copied file per source; absent for a project without sources), and the blocks' `sources` keys carry the prefix for a source file. A lock of schema 1 is still read, `check` passes on it for a project without sources, and `sync` rewrites it as schema 2.
- The layer pattern, the exception rule pattern and the `<!-- replace: ... -->` layer list accept the `<source>:` prefix. A source name is lowercase `[a-z0-9][a-z0-9-]*`.
- `init` keeps `sources` and the prefixed layers of an existing config (the prefixed layers go after the stack layers).
- Dependencies: `symfony/process` (`^7.4 || ^8.0`) and `composer/semver` (`^3.4`).

Skills affected: see above.

## [0.6.2] - 2026-11-26

The pipelines leave out what a build's changed files cannot affect (`changeFilter`), and the framework-free core of a Laravel application MAY use the DTOs of `App\Application\Dto`, with the interfaces that core types implement living in `App\Domain`. Layers changed: `general` (`workflow.md`), `framework/laravel` (architecture, `cqrs.md`, deployment), `framework/lsr`, `framework/astro` (`deployment.md`). A patch release: `composer update esoul-cz/guidelines` and `sync`.

Skills affected: none that restate the changed rules (`esoul-jenkins-libraries`, which describes the `changeFilter` parameter, lives in the libraries' repository and is updated there; no skill restates the layer rules, a grep for `Application\Dto` and "application layer" in the skills finds nothing; `esoul-testing` still says "every push is a full build" in one line of advice).

### Changed

- Pipelines (`framework/laravel`, `framework/lsr`, `framework/astro`, `general`): a build runs what its change can affect (`changeFilter` of `laravelPipeline`, `lsrPipeline` and `astroPipeline`, on by default since 2026-11-26). A build that changes only documentation runs only the guidelines check, and a merge of such a change to a branch with a deploy rule builds and deploys nothing; a pull request of a Laravel or LSR application runs the checks of the side it touches; a merge that touches the application still runs every stage. A top-level path the pipeline does not know is named in the `Jenkinsfile` (`changeFilter.areas`) instead of switching the filter off. "Every push starts a full build" and "a merge to a branch with a deploy rule starts a deployment" are corrected accordingly.
- Architecture (`framework/laravel`): the framework-free core MAY use the DTOs of `App\Application\Dto` (plain data, so a calculator stays unit-tested without a database); every other part of `App\Application` (contracts, events) stays out of the core, and the layer-test table says so. An interface that core types implement (for example a translatable domain exception) lives in `App\Domain`; `App\Application\Contract` holds the ports to side effects. Fix B of "Fixing a layer-dependency violation" is now the DTO that builds itself from a model (`fromModel()`): the mapping moves to a `to<Dto>()` method on the model or to the query handler. `cqrs.md` › Constructing commands and queries says the layer rules come first for a static factory. Reason (owner, 2026-11-26): the ban on DTOs protected nothing the core's testability needs and made migrated projects list hundreds of files. A project's layer test changes with it (the template's `LayerRules.php`).

## [0.6.1] - 2026-11-26

An application that renders its pages on the server and has its own admin (Astro `B-admin`) MAY keep the redirects from an old site in the application, managed by the client in the admin, instead of a map in the host NGINX site; the redirect rules themselves stay. Layers changed: `general`, `framework/astro`. A patch release: `composer update esoul-cz/guidelines` and `sync`.

Skills affected: none.

### Changed

- Redirects from an old site (`general`, `framework/astro`): an application that renders its pages on the server and has its own admin (Astro `B-admin`) MAY keep the redirects in the application, managed by the client in the admin, instead of a map in the host NGINX site. The rules stay (301 or 410, canonical target, no chain or loop, the old slug redirects after a slug change); the initial list ships as a migration, and host redirects (`www`, an old domain) stay in the manifest. `framework/astro` › Server code describes the shape: one table, a middleware lookup only for requests that would end in 404, validation on save. A static site keeps the redirects in NGINX.

Skills affected: none.

## [0.6.0] - 2026-11-25

A Laravel + Inertia project on React gets its own layer, `package/laravel-inertia-react`, and the installer gets a targeted replace marker that a variant layer uses to swap another layer's text. Layers changed: `package/laravel-inertia-react` (new). A Vue project's rendered output does not change. A new minor: `composer require --dev esoul-cz/guidelines:^0.6 -W`; a React project then adds `package/laravel-inertia-react` after `package/laravel-inertia` in `esoul-guidelines.json` (or reruns `init`), drops an exception against `package/laravel-inertia/frontend.md#stack` and runs `sync`.

Skills affected: `esoul-guidelines` (only if it lists the layers or the detected packages).

### Added

- Layer `package/laravel-inertia-react` ([#19](https://github.com/eSoul-cz/guidelines/issues/19)): the React variant of `package/laravel-inertia` for a Laravel + Inertia project on React 19 with `@inertiajs/react` 3, TypeScript, shadcn/ui, `lucide-react` and Vitest with React Testing Library. It holds the React client rules under the section names of `package/inertia-vue` (project structure and locality, component architecture, hooks with module-level state, component files, TypeScript, Inertia data flow, forms, performance, frontend tests, design system, frontend commands), and replaces the Vue wording of `framework/laravel` and `package/laravel-inertia` (the architecture intro; frontend Stack, Inertia server side, Frontend commands; tools Versions, which also names React Testing Library, the React Hooks ESLint rules and `lucide-react`). `init` detects it when `package/laravel-inertia` is detected and `package.json` requires `@inertiajs/react`. A Vue project's rendered output does not change. A project that recorded an exception against `package/laravel-inertia/frontend.md#stack` because it uses React switches to the layer and drops the exception.
- Installer: a targeted replace marker `<!-- replace: <layer>[, <layer>...] -->` replaces only the named earlier layers' content of a section or intro, in its place, and keeps the other layers' content (README: Merge model). The plain `<!-- replace -->` is unchanged.

## [0.5.5] - 2026-11-25

The 0.5.3 seeder rule for staging and production is clarified on the owner's correction: any deliberate seeder (the production seeder, demo seeders) may be run there by hand, only the general random-data seeder stays local-only, and deliberate seeders avoid Faker; the LSR deployment section also says `app:install` drops indexes that `migrations.neon` does not declare. Layers changed: `general`, `framework/laravel`, `framework/lsr`. A patch release: `composer update esoul-cz/guidelines` and `sync`.

Skills affected: none (no skill restates the seeder rule or the index sentence).

### Changed

- Seeders in staging and production (`general`, `framework/laravel`): clarifies the 0.5.3 rule on the owner's correction. What may run there, by hand only, is any **deliberate** seeder, not general random data to fill the database: usually the production seeder (what every environment needs: idempotent, create-only, no account) and **demo seeders** (deliberate demo content). The list is not exhaustive; a project MAY define other environments and seeder sets. A deliberate seeder SHOULD NOT depend on Faker, because deployed images install no development dependencies, and it creates no account with credentials outside local development. What stays local-only, MUST NOT run in staging or production and refuses to run there is the **general** seeder, the `DatabaseSeeder`-style seeding of synthetic development data. 0.5.3 said a seeder that uses Faker or synthetic data is local-only, which would also have barred a deliberate demo seeder. The Laravel file now describes the production seeder, the demo seeder and `DatabaseSeeder` separately.
- Deployment (`framework/lsr`): `app:install` also drops indexes that `migrations.neon` does not declare, so every index is declared there; an index added by hand disappears on the next deployment.

## [0.5.4] - 2026-11-25

The command-construction rule of 0.5.3 is relaxed on the owner's correction: the constructor holds the promoted properties, a `to<Something>()` method on the source object is the recommended way to create a command from another object, and a public static factory method on the command is valid but not recommended. Layers changed: `framework/laravel`, `package/lsr-cqrs`. A patch release: `composer update esoul-cz/guidelines` and `sync`.

Skills affected: none.

### Changed

- Command construction (`framework/laravel`, `package/lsr-cqrs`): relaxes the v0.5.3 rule on the owner's correction. The constructor holds the promoted properties (SHOULD hold only them) and does not take another object; creating the command by passing the values to it directly is fine. Creating it from another object: the recommended way is a `to<Something>()` method on that other object (a form request's `toCommand()`, `toQuery()` or `to<Dto>()`); a public static factory method on the command (`fromOrder($order)`, also `fromRequest()`) is also valid, but not recommended. 0.5.3 said MUST and required a named static constructor for any other source; 0.5.2 said a `fromRequest()` factory SHOULD NOT be used. The example in the CQRS file is removed.

## [0.5.3] - 2026-11-25

The production start entrypoint and the monitored production deployment become rules, and the command-construction wording of 0.5.2 is corrected. Layers changed: `general`, `framework/laravel`, `framework/lsr`, `framework/astro`, `package/lsr-cqrs`. The owner decided one patch release for the corrections and the new rules: `composer update esoul-cz/guidelines` and `sync`; the constraint `^0.5` already allows it.

Skills affected: `esoul-workflow` (one Guardrails bullet pointing at the new rules; no other skill restated them).

### Fixed

- Command construction (`framework/laravel`, `package/lsr-cqrs`): the 0.5.2 mapping rule called building a DTO in the command's constructor "possible" and said a `fromRequest()` factory SHOULD NOT be used, which left the constructor's job open. A command's constructor now holds only its promoted properties and MUST NOT take another object to build itself from (the same for a query that has a constructor and for every DTO a request or handler hands over); building one from another object is a static named constructor on the command (`PlaceOrderCommand::fromCart($cart)`). A form request still maps itself with its public `toCommand()`, `toQuery()` or `to<Dto>()`, and the rule gives the reason: a command lives in `App\Domain\CQRS` and must not depend on a request of `App\Infrastructure`. A new "Constructing commands and queries" section in the CQRS file holds the rule with an example; Requests and validation links to it. The app templates' commands already followed it (no command constructor takes another object).
- Rollback (`framework/lsr`): "rolling back means redeploying an earlier image by its digest or Git tag" was stale since 0.5.1 and contradicted the scheme. The LSR file now points to Rollback in the deployment scheme (the pipeline's `previous-<stack>` image) and to Monitoring a deployment.

### Changed

- Production start (`general`, `framework/laravel`, `framework/lsr`, `framework/astro`): a new section "The production start entrypoint" in the deployment scheme holds the rules, and the framework files carry the stack detail and link to it. (1) The entrypoint SHOULD be quick: it starts the server promptly and runs heavy data tasks (recalculations, syncs, data cache warm-ups, imports) in the background (a one-shot Supervisor program or `&`), never before the server; migrations and the steps the application needs before serving (config and route caching, the storage link, the LSR `/prepare-runtime`) MAY stay in front. (2) Migrations run forward-only and non-destructively, and **a failing migration MUST NOT block the deployment**: the container starts and the failure is logged loudly. This reverses the LSR and Astro SSR rule "a failure exits the container instead of serving errors"; Laravel already behaved this way. (3) The entrypoint MUST NOT run any seeder; seeding is a deliberate act of a developer by hand in the container's terminal. (4) Only a specialised set of seeders (idempotent, create-only, what every environment needs: the production seeder, run by hand) MAY run in staging or production; a seeder that uses Faker or synthetic data is local-only, MUST NOT run there and refuses to. Laravel: the production seeder is its own class (`ProductionSeeder`), `DatabaseSeeder` is the local seeder. LSR: `app:install` seeds nothing and is never run with `--fresh`. Astro SSR: the run-once seeds are started with `pnpm seed`, not by the start.
- Monitoring a deployment (`general`): a new section. Every deployment to a real production environment MUST be monitored by the person who pushed or started it (health, the changed feature, logs and errors, the migration output), who is ready to roll back or ship a hotfix; for staging it is a SHOULD. Workflow › From issue to merge points to it.

## [0.5.2] - 2026-11-25

Three contradictions removed: the rollback is the named exception to "never by hand in Komodo", an enum field has one representation (the backing value), and a form request maps itself to a DTO. Layers changed: `general`, `framework/laravel`, `framework/astro`, `package/laravel-inertia`. A patch release: `composer update esoul-cz/guidelines` and `sync`.

Skills affected: none (no skill of eSoul-cz/skills restates the rollback, the enum representation or the request mapping; `esoul-review` only points at the unchanged Partial updates rule).

### Fixed

- Deployment (`general`): "never by hand in Komodo" and the Rollback bullet contradicted each other. The rollback is now the one named exception, written the same way in "How an application reaches production", in Rollback and in the list of what not to introduce: in an incident, devops (the people with Komodo access) set the stack's `image_tag` to `previous-<stack>` and deploy the stack in Komodo. Afterwards the hotfix issue records the rollback (when, which image, who), the stack goes back to the manifest's `image_tag` with the next deploy of the fix through Jenkins (an `apply` resets `image_tag` but is not a deploy, so the rolled-back containers keep running until that deploy), and until then nobody redeploys the stack by hand at `latest`, which still points at the broken image. Workflow › Hotfix and the Astro delivery path (`previous-<stack>` instead of "digest or Git tag") say the same and link to it. ([#16](https://github.com/eSoul-cz/guidelines/issues/16))
- Requests and validation (`framework/laravel`): an enum field had three representations (`enum()` in `passedValidation()`, "only scalars", and `type-of<EnumClass>`). It holds the backing value, validated with `Rule::enum()`, annotated `value-of<EnumClass>` (PHPStan has no `type-of<>`; `value-of<>` resolves to the backing type), and the mapping method turns it into the case with `EnumClass::from()`; `enum()` is no longer in the accessor list and one example shows the property, the rule and the mapping. ([#17](https://github.com/eSoul-cz/guidelines/issues/17))

### Changed

- Requests and validation (`framework/laravel`): one SHOULD for the mapping: a form request maps itself to a DTO through a public `to<Something>()` method (`toCommand()` generally, `toQuery()`, `to<Dto>()`) that builds it from the validated scalars, converting enums with `::from()`, dates per the time-zone rule and passing the "not sent" state in a partial update. Architecture and CQRS (`framework/laravel`) and Inertia frontend (`package/laravel-inertia`) link to it instead of describing the mapping. ([#17](https://github.com/eSoul-cz/guidelines/issues/17))

## [0.5.1] - 2026-11-25

Two rules corrected: a rollback deploys the image the pipeline recorded as `previous-<stack>`, and a form request transforms and merges only the fields the client sent. Layers changed: `general`, `framework/laravel`. A patch release: `composer update esoul-cz/guidelines` and `sync`.

Skills affected: none (no skill of eSoul-cz/skills restates the changed rules).

### Fixed

- Deployment (`general`): Rollback no longer takes "the digest the registry lists for the push before the current one" as the previous release: a build whose `Deploy` failed has pushed images that never ran, so that push could be the wrong one. The pipeline records what runs (`jenkins-libraries` 2026-11-25: after a successful `Deploy`, `deployed-<stack>` and `previous-<stack>` tags in the registry) and a rollback deploys `previous-<stack>`; images of a build whose `Deploy` failed are never recorded, and the old lookup remains only for deployments before the recording began. Workflow › Hotfix points to the same tag. ([#14](https://github.com/eSoul-cz/guidelines/issues/14))
- Requests and validation (`framework/laravel`): "Every property is transformed in `passedValidation()` and set with `merge()`" contradicted "Partial updates: not sent or cleared". Only the keys the client sent (`has()` / `array_key_exists`) are transformed and merged, and a sent `null` stays `null`, because every typed accessor fills a default for a missing or null key (`boolean()` gives `false`, `integer()` gives `0`, `string()` gives `''`); the rule has a short example. ([#15](https://github.com/eSoul-cz/guidelines/issues/15))

## [0.5.0] - 2026-11-24

Project exceptions (an accepted ADR lets a project deviate from a rule, validated by `check`), the `Context: Result` title shape, a hotfix path, a rollback rule and the pipelines' guidelines check are now guideline rules; below 1.0 every minor needs the constraint raised (`^0.5`).

Skills affected: `esoul-guidelines` (the update procedure for a 0.x minor, the CI check, project exceptions), `esoul-workflow` and `esoul-task-work` (title shape `Context: Result`, hotfix), `esoul-task-create` and `gitmoji-commit` (title shape `Context: Result`), `esoul-project-lifecycle` (numbers and pitfalls moved into the guidelines; retrofit conflicts become project exceptions).

### Changed

- Deployment (`framework/laravel`): the pull-request test build always uses the layer cache and pulls its base images first (`testDockerBuild: [pull: false]` switches the pull off). `testDockerBuild: [noCache: true]` is no longer offered: `jenkins-libraries` deprecated the key on 2026-11-23 and ignores it.
- Workflow (general and `profile/internal`): the title shape is `Context: Result` (for example `Cart: Recalculate shipping when the address changes`), and the pull request title states the same result in English. How the title is mapped into a commit standard stays skill procedure (`esoul-task-create`, `gitmoji-commit`).
- Tools (`framework/laravel`, `framework/lsr`): `esoul-guidelines check` is listed among the read-only checks (a "Guidelines" subsection), as the stage `Guidelines check` that the shared `laravelPipeline` and `lsrPipeline` now run by default for a project with `esoul-guidelines.lock`.
- Deployment (`framework/astro`): "Planned steps" became "Pipeline steps" and describes what exists: `astroPipeline` (static and image modes, the CMS callback, the `Guidelines check` stage), `deployStaticSite` with its live-site check and switch back, `rollbackStaticSite`, and the one release script of both paths. The intro no longer says there is no one-call Astro pipeline, `astroCmsPipeline` is not a step (the image path is `astroPipeline`), and the hashed `_astro` Target now concerns only a hook that copies by hand.
- Deployment (`framework/laravel`): the pipeline's static checks include `Guidelines check`, which needs no ADR and is not an `extraChecks` entry. Deployment (`framework/lsr`): the delivery path describes the `lsrPipeline` that exists (PHP checks `composer phpstan:ci`, `composer cs`, `composer test:parallel`, `composer audit --locked`; frontend checks `eslint`, `format:check`, `tsc`, `test`, `pnpm audit`, `build`; the guidelines check) instead of a planned one, and drops the Target and "planned" paragraphs that no longer held.
- Workflow (general and `profile/internal`): the commit standard is the developer's own; a convention recorded in `CONTEXT.md` is a recommendation, and the pull request title follows the author's standard. Adding a stage or check to the push build is not small administrative work (it needs an ADR, as the deployment rule says). Hotfix: the normal review with priority (any available reviewer; a bypass is the owner's decision only) and an incident note in the hotfix issue (what happened, impact, fix, follow-up; telling the client is the project lead's call).
- Dependencies (`general`): the Target paragraph of "Install hardening" no longer says the Laravel and LSR templates lack the `pnpm-workspace.yaml` settings and an unfiltered `pnpm audit`: they have both; what remains is the critical-only default of `laravelPipeline`, which projects replace with `nodeStaticChecks`.
- README (install and "Releases and updates"): below 1.0 every minor release needs the constraint raised, because `^0.4` stops before 0.5.0 and `composer update esoul-cz/guidelines` never leaves the range. The command is `composer require --dev esoul-cz/guidelines:^0.5 -W` (`composer global require esoul-cz/guidelines:^0.5` for a global install); a patch release needs only `composer update esoul-cz/guidelines` and `sync`.
- Deployment (`general`): "Environments and releases" gets a Rollback bullet: where the previous release is read (the Git tag of the previous `main` build, or the digest the registry lists before the current push; the build log does not print it), that devops or whoever has Komodo access redeploys it by setting the stack's image tag or digest, that the old Jenkins build is not rerun, and that a static site uses `rollbackStaticSite`. Workflow › Hotfix points to it.

### Added

- Domain (`general`): numbers, formulas and calculations come only from the client's materials or a recorded decision, never from memory or a guess; spreadsheet calculations are pinned with parity tests (moved from the `esoul-project-lifecycle` skill).
- Tools: a "Known pitfalls" section in `framework/laravel` (strict-mode `timestamp()` and `ONLY_FULL_GROUP_BY` on MariaDB/MySQL, PHPStan on an empty `app/`), a lock-file bullet in `framework/lsr`, a dev-toolbar bullet in the `framework/astro` Playwright section and a Wayfinder generation bullet in `package/laravel-inertia` (moved from the lifecycle skill's stack profiles; the other pitfalls were already guideline rules).
- Installer: project exceptions. `esoul-guidelines.json` takes `exceptions` (`rule`, `instead`, `adr`); a rule is `<layer>/<file>.md#<heading-anchor>` (the GitHub slug of an `##`/`###`/`####` heading of the source file). `sync` renders a "Project exception" marker with the ADR link under the overridden heading and a sentence in the index; `check` fails when the layer is not selected, the file or heading no longer exists, or the ADR file is missing, and refuses every rule of a `security-and-data.md`. `init` keeps the entries. README: a "Project exceptions" section with the principle (owner approval and an accepted ADR; migrations lenient, new projects strict), an Indcom-style example and why anchors were chosen over explicit ids. Renaming or removing a heading is now a breaking change for projects that except it, so the changelog names it.
- Documentation (`general`): a section "Project exceptions": a project deviates from a rule only with the owner's approval and an accepted ADR, lists it in `esoul-guidelines.json` (README: Project exceptions), the security and production-data rules cannot be excepted, a new project follows the rules closely and a migration is lenient.
- Workflow (`general`): a section "Hotfix": the issue is still created but MAY be written after the fix, the task MAY skip `Backlog` and the estimate, review and the green `Jenkins` check still apply (a bypass is the owner's decision), the dependency audit MAY be warn-only for the hotfix build (the pipeline key `audit: [warnOnly: true]`, set for that build only and removed afterwards; `laravelPipeline` and `lsrPipeline` have it next to `astroPipeline`), rollback redeploys the previous image, and a workaround gets a follow-up issue for the root cause.
- Workflow (`general`): a project MAY record the small-admin decision once in `CONTEXT.md` › Tasking convention (which kinds of admin work go without an issue); an agent then follows the record instead of asking each time.

## [0.4.0] - 2026-11-24

Gitmoji is a recommended commit format, not a required one, and the engineering rules of the skills' quality bar are now guideline rules.

Skills affected: `gitmoji-commit`, `esoul-workflow`, `esoul-tasking` and `esoul-freelo-task-authoring` (commit format and pull request title), `esoul-workflow` and `esoul-review` (quality-bar rules: server boundary, root cause, one source of truth, queries, schema, partial updates, comments).

### Changed

- Workflow (general and `profile/internal`): commit messages and the pull request title are required to be English and descriptive of what they do. A developer MAY use their own commit standard; an agent of a developer who has none uses the recommended Gitmoji format (`:emoji: [optional-context] Message`). The pull request title is the squash commit message; an English title of the same result for projects with Czech tracker titles stays. The `gitmoji-commit` skill writes the recommended format.

### Added

- Workflow: a section "Fixing a bug": name the root cause before changing code, a workaround only with a follow-up issue, a regression test that fails on the cause.
- Code review: a default Critical finding for a rule that only the interface enforces (every rule the interface shows is enforced and tested on the server), and a section "Default Major findings" for a visibility, scoping, eligibility or status rule that lives in more than one place.
- Architecture (`framework/laravel`): sections "Schema changes only in migrations" (no schema change in handlers, jobs or controllers) and "Queries that stay correct on real data" (unique tiebreaker and a decided `NULL` order on sorted and paginated lists, joins on mapping tables match at most one row, counts from affected rows).
- Architecture (`framework/lsr`): the section "Queries that stay correct on real data".
- Requests and validation (`framework/laravel`): a section "Partial updates: not sent or cleared".
- Frontend (`package/inertia-vue`): a composable with module-level state says so and its tests reset it.
- Documentation: a section "Code comments": a comment explains a non-obvious why briefly, a long rationale goes into the pull request or an ADR.

## [0.3.5] - 2026-11-24

Repairs for layer-dependency violations in the Laravel layer, and the classes Lunar stores by name in the Lunar layer.

Skills affected: `esoul-project-lifecycle` (Laravel and Lunar stack references: layer test and recorded exceptions).

### Added

- Architecture (`framework/laravel`): a section "Fixing a layer-dependency violation" with the three repairs for what the layer test reports: persistence or a framework call in the domain core moves into the CQRS layer as a collaborator of its handler (A), a DTO the domain logic works with moves to `App\Domain\ValueObjects\<Module>` (B), and a handler's other infrastructure is framework glue, a persistence helper in the CQRS layer or a side effect behind a contract in `App\Application\Contract` (C). An exception to the layer rule is recorded in the project part of the file and in the layer test.
- Architecture (`package/lunar`): a section "Classes Lunar stores by name": a class whose fully qualified name Lunar keeps in the database (attribute field types, morph-mapped models without an alias, anything registered by class name) is not moved or renamed without a data migration, and is a recorded exception to the layer rules where its location breaks them.

## [0.3.4] - 2026-11-23

The skills `final-pr-review` and `pre-pr-review` are one skill, `esoul-review`, and the title rule covers Czech projects.

Skills affected: `esoul-review` (new name), `esoul-workflow`, `esoul-tasking` and `esoul-freelo-task-authoring` (title language).

### Changed

- Code review and workflow (general and `profile/internal`): the skill that finishes a pull request and posts the CodeRabbit fallback review is `esoul-review`; `final-pr-review` and `pre-pr-review` are merged into it.
- Workflow (general and `profile/internal`): the shared title of an issue, its tracker task and its pull request is English in a new project; a project with Czech tracker titles keeps them, and its pull request title is an English commit-style title of the same result that links the issue.

## [0.3.3] - 2026-11-23

Issue-first with a named exception, a local folder for non-anonymised client material, a decision register under another name and a release checklist.

Skills affected: `esoul-workflow` and `esoul-tasking` (issue-first), `esoul-project-lifecycle` and `esoul-project-data` (`_reference/`, decision register of light projects).

### Changed

- Workflow: the exception to "every change starts from an issue or task" is small administrative work (dependency updates, a `Jenkinsfile` change and similar), only when the user decides so; an agent never assumes it and asks unless an issue or task exists. `profile/internal` keeps its relaxed tasking rule.
- Security and data: a gitignored local folder (by convention `_reference/`) MAY hold non-anonymised client material for the work on the project, never committed and never shared; the sentence about anonymised dumps kept in gitignored folders is worded so that both rules agree.
- Domain and documentation: a project MAY name another file (for example `docs/rozhodnuti.md`) as its decision register in `CONTEXT.md`, sources of truth, and it ranks like the plan's register.
- README: the release checklist (changelog entry with a `Skills affected:` line, annotated tag, GitHub release with the PHAR and its checksum).

## [0.3.2] - 2026-11-23

Rules the owner settled while reviewing the skills: anonymised samples of faulty data, exports of public data, what an agent may write by environment, the legacy severity names and the removal of committed PDFs.

### Changed

- Security and data: an anonymised sample of faulty records MAY go into an issue or task when needed to describe a problem, the original data never; the public data exception also covers exports of that public data, which need no anonymisation.
- Security and data: an agent MAY write to data in the local environment with the owner's approval (for example an approved data fix), MUST NOT write to production data and SHOULD NOT write to staging data. The two lines that said "MUST NOT write to real data" and named the "approved writes" are now one rule; the approved writes to production are the reviewed migrations and commands, deployed by Jenkins.
- Code review: projects and templates that still use the old severity names map Blocker to Critical, High to Major, Medium to Minor and Low to Nitpick.
- Documentation: a generated PDF that is already committed is removed from Git with `git rm --cached`; workflow.md links to the rule.
- README: the Docker way of installing the command in a repository without PHP names the `esoul-guidelines` image that eSoul-cz/ci-images#12 publishes.

## [0.3.1] - 2026-11-23

The installer for repositories without PHP: a PHAR on every release, and the fixes a repository without Composer needed.

### Added

- PHAR build: `composer build:phar` (`scripts/build-phar`, `box.json`) writes `build/esoul-guidelines.phar` and its `.sha256` with a pinned, checksum-verified humbug/box from a clean `--no-dev` install of the committed files. The PHAR bundles the installer and the guideline layers and reports the `git describe` of the checkout as its version (the release tag), which `sync` records in the lock as `package_version`. Each release attaches `esoul-guidelines.phar` and `esoul-guidelines.phar.sha256`.
- README: the three ways to install the command in a repository without PHP (`composer global`, the PHAR from the release, Docker).

### Fixed

- The bundled layers are found inside a PHAR: the layer scan used `glob()`, which does not support the `phar://` stream wrapper.
- The `AGENTS.md` block told every project to run `vendor/bin/esoul-guidelines sync`, which does not exist in a repository without Composer. It names `esoul-guidelines sync` and keeps the vendor path for Composer projects. Run `sync` after updating: until then `check` reports the block as outdated.
- `init`, `sync`, `check` and `list` are covered by a test in a project that has only a `package.json`.

## [0.3.0] - 2026-11-23

The Lunar layer, written from the first Lunar project, and the installer's Lunar detection.

### Added

- Layer `package/lunar` (detected from `lunarphp/lunar`): `architecture.md` (the Lunar exception to the framework-free core, versions and upgrades, extension points, process-wide state, calculation cost, money, tax, the admin panel, storefront and search), `testing.md` and `integrations.md`. `integrations.md` holds the rules for a shop's integrations: ports and fakes, idempotency keys, scheduled reads and reconciliation, jobs, payment gateways and webhooks. The outbox, carrier and ERP sections apply only where the project has such a system or ADR.

### Changed

- Installer: `init` adds `package/filament` whenever it detects `lunarphp/lunar`, because Lunar's admin is a Filament panel although a Lunar project never requires Filament directly.
- Laravel architecture: a package layer MAY allow the types of the domain model its package provides in the framework-free core.
- LSR: the `boltdb` queue and network guard `Target` notes are removed, because the template ships both.
- README: `package/lunar` exists and `init` detects it.

## [0.2.1] - 2026-11-23

Follow-ups from the V2 review of the app templates.

### Changed

- Derived data: the rule that a shared base test class fakes the recomputation of read models, search indexes, projections, feeds and sitemaps applies only when the project has derived data; the Laravel template ships neither the fake nor the `WithDerivedData` trait.
- LSR testing: the network guard is a DI HTTP client bound to a fake in tests plus a PHPUnit extension that fails http(s) stream requests to anything but localhost; raw sockets are covered by review.
- LSR: the `boltdb` jobs queue file lives in `/app/temp/queue/` (replacing the open path), and cache cleaning (`cache:clean`, the generated-cache cleanup of `/prepare-runtime`) leaves it alone.
- Astro: `B-admin` has the `astro-ssr` template (an ADR is still required; `D-static-api` has no template yet). The three templates are named (`laravel-cms`, `astro-cms-frontend` and the root `astro-cms`), a no-CMS site that needs forms starts its backend from `laravel-cms`, and the subdomain is the default of the CMS backend with a path as the documented exception.
- README: `package/lunar` will be written from the first Lunar project.

## [0.2.0] - 2026-11-22

The V1 review of every guideline layer: new layers and guidelines, tightened and corrected rules, and the installer decisions.

### Added

- Layer `package/laravel-inertia` (detected from `laravel/framework` and `inertiajs/inertia-laravel`): the Inertia, Wayfinder, design-system and tooling rules that used to sit in `framework/laravel`.
- Layer `package/filament` (detected from `filament/filament`): admin panels and theming.
- Layer `profile/internal` for internal repositories (guidelines, templates, libraries, infrastructure); `init` asks whether a repository is a client or an internal one and never detects it.
- `general/deployment.md`: the deployment scheme shared by every stack (how an application reaches production, stacks and manifests, environments and the branch lifecycle, local development, shared database, cache, search and object storage, reverse proxy, health endpoint, configuration and secrets, observability, backups, networks).
- `general/public-website.md`: content in the HTML, crawling and AI-readiness, the preview gate, redirects from an old site.
- `general/dependencies.md`: pnpm install hardening (release age, `allowBuilds`, audit with dated ignores) and how dependencies are added.
- `framework/astro/testing.md`, and Vitest in the Astro checks.

### Changed

- Finding severities are `Critical`, `Major`, `Minor` and `Nitpick`; findings close as `Resolved`, `Accepted` or `Deferred`, and an invalid finding closes as `Resolved` with its evidence.
- Tests may assert the text of internal (developer-facing) error messages; user-facing wording is still not asserted.
- Testing guidelines say how much to test: risk tiers with a per-surface floor, a unit-first decision order (a feature test only for what the real framework or database shows, folded into the surface's existing test), a matrix of variants as one test, derived data switched off in tests, concurrency covered by design instead of a test per locked handler, and a default test-stage budget of 10 minutes (a pull request adding more than 30 s of summed test time explains why).
- Mutation testing is a diagnostic, not a gate: no accepted-mutant bookkeeping in pull requests or reviews. A new push-build stage or check needs an accepted ADR and human approval, and production-engine checks run as `db-engine` tests in the scheduled job.
- The branch lifecycle: a project starts with `main` only; an optional `staging` branch follows the release when the client wants it. Only `main` pushes `latest`.
- Versions are named only in each stack's `tools.md`; script names are aligned across stacks (`eslint`, `eslint:fix`, `format:check`, `format`, `tsc`, `test`).
- PHPStan level 10 for LSR applications; LSR jobs are durable by default (`boltdb`), with the template change tracked as a target.
- Astro: one static delivery model (a `FROM scratch` image through Komodo, or `deployStaticSite`), a Laravel/Filament CMS by default, Vue islands, a monorepo with `frontend` and `backend` submodules, and a reCAPTCHA form that needs JavaScript and rejects a submission without a token.
- `package/mutation-testing` and `package/test-evidence` have a stack-neutral core with marked Laravel sections.
- Hard-wrapped lines are unwrapped in the general, framework and package guidelines; private standards-site pointers are removed.
- Installer README: sync after `composer update` through a consumer `post-update-cmd`, global install options (Composer now, Docker image and PHAR planned), SemVer releases through a changelog-only pull request, and the open questions answered.

## [0.1.1] - 2026-11-22

### Changed

- pnpm is described without corepack, and the `.npmrc` settings that pnpm 12 still reads are named.

## [0.1.0] - 2026-11-22

### Added

- First release: the layered guidelines for general, Laravel, LSR and Astro projects with the `esoul-guidelines` installer (`init`, `sync`, `check`) and drift detection.

[Unreleased]: https://github.com/eSoul-cz/guidelines/compare/v0.10.0...HEAD
[0.10.0]: https://github.com/eSoul-cz/guidelines/compare/v0.9.0...v0.10.0
[0.9.0]: https://github.com/eSoul-cz/guidelines/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/eSoul-cz/guidelines/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/eSoul-cz/guidelines/compare/v0.6.2...v0.7.0
[0.6.2]: https://github.com/eSoul-cz/guidelines/compare/v0.6.1...v0.6.2
[0.6.1]: https://github.com/eSoul-cz/guidelines/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/eSoul-cz/guidelines/compare/v0.5.5...v0.6.0
[0.5.5]: https://github.com/eSoul-cz/guidelines/compare/v0.5.4...v0.5.5
[0.5.4]: https://github.com/eSoul-cz/guidelines/compare/v0.5.3...v0.5.4
[0.5.3]: https://github.com/eSoul-cz/guidelines/compare/v0.5.2...v0.5.3
[0.5.2]: https://github.com/eSoul-cz/guidelines/compare/v0.5.1...v0.5.2
[0.5.1]: https://github.com/eSoul-cz/guidelines/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/eSoul-cz/guidelines/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/eSoul-cz/guidelines/compare/v0.3.5...v0.4.0
[0.3.5]: https://github.com/eSoul-cz/guidelines/compare/v0.3.4...v0.3.5
[0.3.4]: https://github.com/eSoul-cz/guidelines/compare/v0.3.3...v0.3.4
[0.3.3]: https://github.com/eSoul-cz/guidelines/compare/v0.3.2...v0.3.3
[0.3.2]: https://github.com/eSoul-cz/guidelines/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/eSoul-cz/guidelines/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/eSoul-cz/guidelines/compare/v0.2.1...v0.3.0
[0.2.1]: https://github.com/eSoul-cz/guidelines/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/eSoul-cz/guidelines/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/eSoul-cz/guidelines/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/eSoul-cz/guidelines/releases/tag/v0.1.0
