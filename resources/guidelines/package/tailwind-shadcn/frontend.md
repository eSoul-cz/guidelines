---
title: Frontend
---
# Project guidelines - Frontend

The styling system of a project with this layer is Tailwind CSS with shadcn-vue. It is the layer of a project that has the `tailwind-shadcn` template addon: the baseline the templates had before the own component kit (the `design-system` addon), kept for projects that started on it and for new ones that still choose it. Every rule that does not depend on the styling system stays in the framework and package layers. A project has this layer or `package/design-system`, never both. The Tailwind theme of a Filament admin panel is in `package/filament`.

A rule that depends on the framework appears only for the project's own framework (Laravel with `package/inertia-vue`, LSR or Astro). The shadcn-vue rules hold for the Vue frontends only; an Astro project has no shadcn-vue.

## Project structure and locality

- In the Vue frontends the private shadcn-vue and vendor-like primitives live in `<js-root>/design-system/ui`, below the public entry point `design-system/index.ts`. The template of an LSR project ships `design-system/ui` together with the entrypoint and `pages`.

## Design system

<!-- when: package/inertia-vue -->
### shadcn-vue primitives

- The project's shared UI components are shadcn-vue based.
- Private primitives in `design-system/ui` are imported only inside the design system, with the `Ui` prefix (`Button as UiButton`). Application code MUST NOT import a `Ui` primitive.
- An unchanged primitive MAY be exported with an `App` alias (`export { Button as AppButton } from './ui/button'`). A dedicated `App` component is created only when it narrows the API, sets application-wide variants or composes primitives; a component that only forwards everything is not created.
- **shadcn-vue** primitives (built on Reka UI) are added with its CLI into `@/design-system/ui`; `components.json` aliases point there and `cn()` comes from `@/utils/classes`. Private primitives change only for upstream sync, accessibility, security, correctness or a deliberate design-system-wide change.
<!-- /when -->
<!-- when: framework/lsr -->
- shadcn-vue is the component system: style `new-york`, CSS variables enabled, components generated into `assets/js/design-system/ui` through the `components.json` aliases. `components.json` sets the icon library to `lucide`, but the template installs no icon package; add it with the first component that needs icons. Generated components become application code: review accessibility, imports and tokens when adding or updating one.
<!-- /when -->

### Utility classes and tokens

- A colour that carries domain meaning (a status, a category) is a named semantic token with light and dark values, and one application component owns the mapping from the domain value to it. Pages never apply raw palette classes or borrow an unrelated token.
- Utility classes live primarily in design-system components. Outside them, utilities are for route-level layout, responsive placement and genuinely local presentation; repeated class groups are a signal of a missing component, variant or token.
- Consumers never override a design-system component's internals with classes; add a variant, size or slot to the public component, or place it with a surrounding layout element.
<!-- when: package/inertia-vue -->
- Use `cn()` from `@/utils/classes` for conditional classes.
<!-- /when -->
- Prefer `gap` over sibling margins.

## Tailwind CSS

<!-- when: framework/laravel -->
- Tailwind CSS, configured CSS-first in `resources/css/app.css` (the version is in [tools.md](tools.md#versions)); no JavaScript Tailwind configuration and no deprecated utilities of earlier majors.
- Colours, type, spacing and radii come from the semantic design tokens declared in `app.css` (`@theme`), which mirror the project's design source. Use semantic colours (`bg-background`, `text-foreground`, `text-muted-foreground`, `border-border`); no hex values and no arbitrary values where a token or a standard utility exists.
- New UI works at the application's responsive breakpoints and, when the project supports dark mode, in dark mode.
- Global CSS is limited to tokens, base styles and genuinely global behaviour.
<!-- /when -->
<!-- when: framework/lsr -->
- Tailwind CSS runs through `@tailwindcss/vite`; there is no `tailwind.config.js`. Tokens (colours, radii, fonts, spacing) are CSS variables defined once in the Tailwind entry and mapped with `@theme`.
- Colours and spacing come from the tokens; no arbitrary hex values or magic sizes in templates.
- The Tailwind entry and design tokens are `assets/css/tailwind.css`; shadcn-vue is configured in `components.json` (style, aliases, icon library).
<!-- /when -->
<!-- when: framework/astro -->
- Tokens are defined once, in `src/styles/global.css`, in a plain **`@theme`** block. They live only there: no `@theme inline`, no `:root` layer of raw values and no `--color-*: initial` resets of Tailwind's defaults.
- Tailwind runs through the `@tailwindcss/vite` plugin; there is no `tailwind.config.js` and no legacy `@astrojs/tailwind` integration.
- **No arbitrary values** for anything a token expresses (`text-[15px]`, `bg-[#1E5B48]`, `rounded-[12px]`). Tailwind cannot block them, so review does. If the design needs a value without a token, add the token.
- Markup repeated many times per page (rows, list items, icons) uses component classes in `@layer components` instead of long utility strings, to keep the HTML small.
- Breakpoints are not Tailwind's defaults.
<!-- /when -->

## Frontend commands

<!-- when: framework/lsr -->
- Prettier also uses the Tailwind class-sorting plugin.
<!-- /when -->
