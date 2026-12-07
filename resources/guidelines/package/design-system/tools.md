---
title: Tools
---
# Project guidelines - Tools

## Design system

The kit `@esoul-cz/ui` is a private package on the GitHub Packages npm registry. The Versions tables of the framework and package layers name no styling system; this section is the one for the kit.

### The kit package and its registry

- The project depends on `@esoul-cz/ui` and on nothing the kit depends on ([Design system](frontend.md#design-system)). Below version 1.0 the dependency is pinned to a minor (`~0.y`), because a minor may break; from 1.0 it follows SemVer (`^1`).
- **Taking a new version** is a pull request of its own: read the kit's `CHANGELOG.md` (every breaking change has a Migration note, and a removed polyfill names the browsers it drops), run `pnpm update @esoul-cz/ui`, then the checks below and a visual review of the stories.
- The committed `.npmrc` names the registry of the scope, and nothing else about the kit:

  ```ini
  @esoul-cz:registry=https://npm.pkg.github.com
  ```

- **No token is committed, and none is written into the project `.npmrc`.** pnpm ignores a project-level `_authToken` line that reads an environment variable (`${NODE_AUTH_TOKEN}`), because a repository-controlled file must not decide where a token goes, so such a line only fails to authenticate. `PNPM_CONFIG_NPMRC_AUTH_FILE=.npmrc` is not a workaround: it turns the protection off.
- `pnpm-workspace.yaml` lists the kit in `minimumReleaseAgeExclude` with a comment that names the reason (a package of the company's own, which the release-age rule is not meant for):

  ```yaml
  minimumReleaseAgeExclude:
    # eSoul's own packages: published by the company, so the third-party release-age rule does not apply
    - '@esoul-cz/*'
  ```

- **A developer's token** is a personal access token (classic) with `read:packages`. It is set at user level, outside the repository: a line in `~/.npmrc`, `//npm.pkg.github.com/:_authToken=<token>` (the value may be `${NODE_AUTH_TOKEN}` in that file), or `pnpm config set //npm.pkg.github.com/:_authToken <token>`, which writes pnpm's own `auth.ini`.
- **CI** binds the token as `NODE_AUTH_TOKEN` for `pnpm install` and gives it to pnpm at user level, for example with `pnpm config set //npm.pkg.github.com/:_authToken "$NODE_AUTH_TOKEN"`. The shared pipeline libraries bind the token once slice J1 lands ([deployment.md](deployment.md)); until then CI cannot install the kit. It is never echoed to a log.
- **An image build** mounts the token as a BuildKit secret file with the id `npmrc`, placed as the build user's `~/.npmrc` for the `pnpm install` step: never in a layer, a build argument or an `ENV`.

### Commands

```bash
pnpm storybook         # Storybook dev server: the project's stories and the kit's stories, with the project's tokens
pnpm storybook:build   # static Storybook build into storybook-static/ (read-only: writes only the ignored output)
pnpm stylelint         # stylelint with the kit preset (read-only)
pnpm eslint            # ESLint with the kit preset (read-only)
```

- `pnpm stylelint` and `pnpm eslint` are read-only and run with the other checks of the stack. `pnpm storybook:build` runs before a pull request that adds or changes a composite, a variant or a token, because the interaction and axe tests of [testing.md](testing.md#design-system-tests) run against its output. Those Playwright tests run locally, never in the project's CI; the pull request records the result.
- `pnpm stylelint --fix` is an autofix, a developer action like `eslint:fix` and `format`: review the diff, then rerun the read-only command.
- An agent runs `pnpm storybook` in the background and stops it when done, like the dev server.

### Storybook

- Configuration is in `.storybook/main.ts` and `.storybook/preview.ts`; `preview.ts` imports the project's global CSS entry ([CSS architecture](frontend.md#css-architecture)), so every story renders with the project's tokens and layers.
- `main.ts` loads the project's stories (`*.stories.ts` beside each composite) and the kit's stories from `@esoul-cz/ui/stories/*`, so kit components render with the project's tokens. Astro uses `@storybook-astro/framework`.
- Storybook is a development tool: a dev dependency, never part of the production build or image, and not published as a site.

### Stylelint

- `stylelint.config.mjs` extends the kit preset `@esoul-cz/ui/stylelint` and lists the files that declare custom properties in `referenceFiles`: `@esoul-cz/ui/css/contract.css` and the project's `tokens.css`. Without them the rule against unknown custom properties cannot tell a token from a typo.
- The preset enforces strict values, no hex colours, no `!important`, no ids, no unknown custom properties and a description on every disable. A disable is the exception of [Design-system exceptions](frontend.md#design-system-exceptions); the preset is not loosened per project.
- It covers the project's stylesheets and the `<style>` blocks of composites.

### ESLint presets

- `eslint.config.js` adds the preset of the stack after the project's own rules: `@esoul-cz/ui/eslint/vue` for Vue, `@esoul-cz/ui/eslint/astro` for Astro. They ban inline styles, `<style>` and `:style` outside the design system, and imports of `reka-ui` and of kit internals.
- A project does not widen the presets; a deviation is the exception of [Design-system exceptions](frontend.md#design-system-exceptions).

### Committed and generated files

| Path | Kind |
|---|---|
| `.npmrc` | committed: the scope's registry line only, never a token |
| `pnpm-workspace.yaml` | committed: `minimumReleaseAgeExclude` for `@esoul-cz/*` |
| `tokens.css` and the CSS entries (the global one and any section entry) | committed, written by hand from the design ([Design tokens](frontend.md#design-tokens)) |
| `.storybook/`, `stylelint.config.mjs`, `*.stories.ts` | committed |
| `docs/design-system/tokens.md`, `docs/design-system/components.md` | committed, updated with every token and component change |
| `storybook-static/` | build output: ignored, never edited and never committed |
| `node_modules/@esoul-cz/ui` | installed package: never edited; a change goes to the kit |

- Nothing is generated from the design: there is no export or sync step, and no committed file claims to be one.
