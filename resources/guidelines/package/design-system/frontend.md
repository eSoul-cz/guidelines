---
title: Frontend
---
# Project guidelines - Frontend

The design system of a project with this layer is the kit `@esoul-cz/ui` plus the project's own composites, written in plain modern CSS; the application's user interface uses no Tailwind CSS and no shadcn-vue. The framework and package layers do not name a styling system; the styling rules are the sections of this layer (Design system, Design tokens, CSS architecture, Pages from components), and the global CSS entry is the one named in [CSS architecture](#css-architecture). A project has this layer or `package/tailwind-shadcn`, never both. A deliberate deviation from the design is recorded in `docs/design-system/` ([Design to component map](#design-to-component-map)), not in `README.md`. The kit has no React entry: a project with `package/laravel-inertia-react` does not select this layer. A Filament admin panel is outside it ([Design-system exceptions](#design-system-exceptions)).

## Project structure and locality

<!-- when: any: framework/laravel, framework/lsr -->
- `<js-root>/design-system/` holds the entry point `index.ts` and the project's composites; it has no `ui/` directory, because there are no vendored primitives.
<!-- /when -->
<!-- when: framework/astro -->
- `src/components/ui/` holds the entry point `index.ts` and the project's composites; it has no vendored primitives.
<!-- /when -->
- The entry point is the only module that re-exports kit components, so the kit's import paths appear in one file.

## Design system

<!-- replace: package/inertia-vue, framework/lsr -->

The design system has two parts: the kit `@esoul-cz/ui`, a versioned package, and the project's **composites**, components that compose kit components for the project.

<!-- when: any: framework/laravel, framework/lsr -->
- **One entry point.** Pages, layouts and application components import UI only from the project's design-system entry, `@/design-system` (`<js-root>/design-system/index.ts`). The entry re-exports the kit's `App*` components, each from its own entry (`export { AppDialog } from '@esoul-cz/ui/vue/AppDialog'`, never from the `@esoul-cz/ui/vue` barrel, so a page loads only the CSS of the components it uses), and exports the project's composites.
<!-- /when -->
<!-- when: framework/astro -->
- **One entry point.** Pages, layouts and application components import UI only from the project's design-system entry, `src/components/ui/index.ts`. The entry re-exports the kit's `App*` components (`@esoul-cz/ui/astro/<Name>.astro`) and exports the project's composites.
<!-- /when -->
- **The `App` prefix** names every public component, the kit's and the project's. A composite takes an `App` name that the kit does not export, so two components never share a name at the entry point.
- **A composite** exists when it narrows a kit component's API, sets an application-wide variant, composes kit components into a domain-independent pattern or needs CSS of its own. A component that only forwards everything to a kit component is not created: the entry re-exports the kit component.
- **A composite is the only place in the project that has a `<style>` block**; its rules follow [CSS architecture](#css-architecture). A composite builds on kit components and native elements and reads only tokens.
- **The design system is domain-independent.** Its modules MUST NOT import pages, application components, models, payload contracts, generated route modules or Inertia, and contain no domain names, rules, routes or copy.
<!-- when: any: framework/laravel, framework/lsr -->
- **Kit paths.** A project imports from the kit only its public entry points: `@esoul-cz/ui/vue/<Name>` (one per component; the design-system entry imports these, not the barrel), `@esoul-cz/ui/vue`, `@esoul-cz/ui/css/*`, `@esoul-cz/ui/polyfills` and the lint presets and stories named in [tools.md](tools.md#design-system). A project MUST NOT import `reka-ui`, a path inside the kit's source, or a package the kit depends on (`@floating-ui/dom`, a polyfill), and MUST NOT depend on them in its `package.json`.
<!-- /when -->
<!-- when: framework/astro -->
- **Kit paths.** A project imports from the kit only its public entry points: `@esoul-cz/ui/astro/<Name>.astro`, `@esoul-cz/ui/css/*`, `@esoul-cz/ui/polyfills` and the lint presets and stories named in [tools.md](tools.md#design-system). A project MUST NOT import `reka-ui`, a path inside the kit's source, or a package the kit depends on (`@floating-ui/dom`, a polyfill), and MUST NOT depend on them in its `package.json`.
<!-- /when -->
- **A kit component is never copied, patched or forked into the project.** A change a project needs goes through the extension path ([Pages from components](#pages-from-components)).
- **No second component library and no second styling system.**
- A new visual pattern starts in its page branch as an application component with no styles of its own; once it needs CSS of its own it becomes a composite, and once its domain-independent contract is clear and real reuse justifies it, it is promoted to the design system.
- Icons come from the project's icon package.
<!-- when: any: framework/laravel, framework/lsr -->
  How they are imported is in the Single-file components section of the Vue rules.
<!-- /when -->
<!-- when: framework/astro -->
  They are imported by name, never as a whole namespace.
<!-- /when -->

### Accessibility ownership

- The kit and the project's components own keyboard interaction, focus management, visible focus, ARIA relations and the disabled, loading, invalid, empty, success and failure states of reusable controls: the kit for its widgets, the project's component for any behaviour it adds ([Project interactive components](#project-interactive-components)). Application code never rebuilds them.
- The consuming page provides labels, descriptions, errors, headings and alternative content.
- Colour is never the only carrier of a state. Buttons are for actions, links for navigation. Decorative icons are hidden from assistive technology; icon-only controls have an accessible name.

### Project interactive components

A project MAY define any component its design needs, including a fully interactive one with its own keyboard control, focus management and ARIA. It reaches for the means in this order:

1. **A native element** where one covers the need: `<dialog>`, `<details>` and `<summary>`, `<select>`, the `popover` attribute and invoker commands ([Browser support](#browser-support)). The browser then supplies the keyboard, focus and role behaviour.
2. **Kit components** where they fit. A component that only composes kit components or native elements gets their keyboard, focus and ARIA behaviour and adds none of its own.
3. **Otherwise the component implements the WAI-ARIA Authoring Practices pattern of its widget**, named in the component's story or doc comment, and owns all of the following:
   - **The keyboard map of the pattern** (Tab, arrows, Home and End, Escape, Enter and Space, type-ahead where the pattern has it); an action reachable by pointer is reachable by keyboard.
   - **Focus management**: where focus goes when the widget opens or activates, how it is contained when the pattern is modal, where it returns when the widget closes, and the pattern's way of moving focus inside (roving tabindex or `aria-activedescendant`).
   - **Roles, states and properties** the pattern lists, kept in step with the component's state (`aria-expanded`, `aria-selected`, `aria-controls` and the like).
   - **An accessible name**: the component's API requires a visible label, `aria-labelledby` or `aria-label`; a component without one does not render.
   - **Visible focus** from the `--focus-ring` token, on every focusable part.
   - **Disabled, invalid and loading states** exposed to assistive technology (`disabled` or `aria-disabled`, `aria-invalid`, `aria-busy`) and styled through `data-state` ([CSS architecture](#css-architecture)); a disabled control never takes focus by accident.
   - **Reduced motion**: motion is off or reduced under `prefers-reduced-motion: reduce`.
   - **No colour-only state**: a state also shows as text, an icon, a shape or an attribute-driven change other than colour.
4. A project component never imports `reka-ui` or a package the kit depends on ([Design system](#design-system)); a pattern is written with native elements and the project's own code. A widget that several projects need is requested in the kit, and replaces the project's component once released.

The project tests such a component like any code that does something ([testing.md](testing.md#design-system-tests)); a component of steps 1 and 2 needs no test of its own for keyboard or accessibility behaviour.

## Design tokens

<!-- replace: framework/astro -->

- Tokens come from the design and are defined once, in the project's `tokens.css`
<!-- when: framework/laravel -->
  (`resources/css/tokens.css`).
<!-- /when -->
<!-- when: framework/lsr -->
  (`assets/css/tokens.css`).
<!-- /when -->
<!-- when: framework/astro -->
  (`src/styles/tokens.css`).
<!-- /when -->
  A value the design uses and no token expresses becomes a token. When a design variable changes, the token changes in the same pull request.
- **Names say the role, not the value.** The semantic tokens the kit reads are declared, with neutral defaults, in `@esoul-cz/ui/css/contract.css` (`--surface`, `--text`, `--accent`, `--border`, `--focus-ring`, `--space-*`, `--radius-*`, `--step-*`, and the rest of that file). `tokens.css` gives each of them the project's value; it MUST NOT rename them and MUST NOT leave one the project uses at its default by accident.
- `tokens.css` holds two kinds of values: **primitives** (the palette and the scales, named by scale position: `--green-600`) and **semantic values** (named by role and set from the primitives). Composites and kit components read only semantic tokens; a primitive is referenced only inside `tokens.css`.
- A project semantic token that the kit does not read exists only for a role of the design that has no contract token; it follows the same naming. A colour that carries domain meaning (a status, a category) is such a token with light and dark values, and one composite or application component owns the mapping from the domain value to it. Pages never apply a raw colour or borrow an unrelated token.
- A **component token** (`--button-padding-inline`) exists only where the design needs one component to differ from the rest. It is overridden in `tokens.css` and has a semantic default in the kit.
- **Colour mode** uses `light-dark()` and `color-scheme`; a value is not written twice for two modes. Other theme axes use `[data-theme]` and `[data-density]` on the root element or on the container they apply to, and override tokens in `@layer tokens`.
- **No literals outside `tokens.css`**: no hex, `rgb()`, `hsl()` or other colour literals and no `px` sizes in composite CSS. Sizes are in `rem`. Type sizes MAY be fluid (`clamp()`) between the design's mobile (390 px) and desktop (1440 px) values, so they need no breakpoint rules.
- Every token is recorded in `docs/design-system/tokens.md` with its design source ([Design to component map](#design-to-component-map)).

## CSS architecture

<!-- when: framework/laravel -->
- **One global CSS entry**, `resources/css/app.css`, imports, in this order: `@esoul-cz/ui/css/layers.css`, `@esoul-cz/ui/css/contract.css`, then the project's `tokens.css`. It contains nothing else: no component CSS and no rule of its own.
<!-- /when -->
<!-- when: framework/lsr -->
- **One global CSS entry**, `assets/css/app.css`, imports, in this order: `@esoul-cz/ui/css/layers.css`, `@esoul-cz/ui/css/contract.css`, then the project's `tokens.css`. It contains nothing else: no component CSS and no rule of its own.
<!-- /when -->
<!-- when: framework/astro -->
- **One global CSS entry**, `src/styles/global.css`, imports, in this order: `@esoul-cz/ui/css/layers.css`, `@esoul-cz/ui/css/contract.css`, then the project's `tokens.css`. It contains nothing else: no component CSS and no rule of its own.
<!-- /when -->
- **The layer order is the kit's**: `layers.css` holds the statement `@layer reset, tokens, base, layout, components, utilities;` and then the reset, the base styles, the layout primitives and the utilities. A project MUST NOT redeclare or reorder the statement. The first `@layer` statement fixes the order for every stylesheet loaded after it, so the global entry comes first and every chunk below only writes blocks: project tokens in `@layer tokens`, composite rules in `@layer components`.
- **The bundler splits the component CSS.** The kit ships each component's CSS beside the component, and the component imports it; a project composite's `<style>` is split the same way. Vite (Inertia lazy pages) and Astro (per page) then load a component's CSS only on the pages that use the component. A project never imports a component's stylesheet by hand, never lists component CSS in a CSS entry and never moves a composite's rules into one.
- **A section entry is optional.** A section with a page shell of its own (a login-only or an admin area) MAY have its own CSS entry, beside the global one, which starts with the same three imports (`layers.css`, `contract.css`, `tokens.css`) and then holds only what the section needs globally. The section's shell includes it instead of the global entry, so the layer order is fixed there too. A section entry is not a way to restyle components.
- **No unlayered CSS.** An unlayered rule beats every layer and so every kit component.
- Selectors stay small: no ids, no `!important`, no selector that reaches into a kit component's internal elements or classes, no `::v-deep`, and `:global()` only under a scoped parent selector. Specificity is never raised to win against another rule; the layer order decides.
- **The class names the component; `data-*` attributes name its variants and states.** The component is `.app-button`; its variant, size and state are `data-variant`, `data-size` and `data-state`, selected as `.app-button[data-variant='danger']`. A composite does the same for the variants and states it exposes. There are no modifier classes (`.app-button--danger`) and no class strings built from props.
- **Utilities.** The utilities layer holds only the kit's small listed utilities. No utility-class framework is installed and no utility class appears in a page, a layout or an application component.
- Prefer logical properties (`margin-inline`, `padding-block`, `inset-inline-start`) and container queries or the layout primitives over viewport rules.
- Stylelint (the kit's preset) enforces what a tool can check: strict values, no hex, no `!important`, no ids, no unknown custom properties, described disables. What the preset cannot see, review reads.
<!-- when: framework/astro -->
- A composite's scoped styles follow the Scoped styles rules, inside `@layer components`; a stylesheet shared by several composites is in `src/styles/` and is imported by those composites, not by a CSS entry.
<!-- /when -->

## Pages from components

- **Pages and layouts are composed only of components.** A page, a layout and an application component contain components from the design-system entry, the layout primitives (`AppStack`, `AppCluster`, `AppGrid`, `AppSidebar`, `AppCenter`) and semantic content elements (`h1` to `h6`, `p`, `ul`, `ol`, `a`, `table` and the like) whose look comes from the kit's base layer.
- They MUST NOT contain a `<style>` block, a `style` attribute, `:style` or any other binding of CSS values, a utility class, or a class used for appearance. Arrangement and spacing are the layout primitives' props.
- **The extension path.** When a design needs something the kit components do not give, in this order:
  1. use an existing variant, size or slot of the kit component;
  2. when the need is general, add a variant or a slot to the kit (a pull request in the kit's repository, released and taken in with a version bump), and use it after the bump;
  3. when the need is the project's own, write a project composite from kit components.
- **Never** one-off CSS, inline styles, `:style`, utility classes, overrides of a kit component's internals, `!important` or a copy of a kit component in a page, however small the change. A repeated arrangement is a missing component, variant or token.
- The ESLint presets of the kit enforce the bans that a tool can check: no inline styles, no `<style>` or `:style` outside the design system, no `reka-ui` and no kit-internal imports. Review reads the rest.

## Browser support

- **The base is Baseline Widely available.** Such a feature is used without a fallback, a prefix or a feature query.
- **Baseline Newly available** is used only in one of two ways: with a polyfill that has a deletion date, loaded through `@esoul-cz/ui/polyfills`, or as an enhancement whose absence loses neither content nor function. A project never adds a polyfill of its own and never imports one directly; a needed polyfill is added to the kit's loader with a deletion date, and is removed there when the date passes.
- **Limited availability is not used.**
- A feature's status is checked (MDN or web-features) before it is used. A feature that the kit's loader already covers needs no check.
- **Native elements first.** Use `<dialog>`, `<select>`, `<details>` and `<summary>`, date, time and range inputs, the `popover` attribute and invoker commands (`command` and `commandfor`) where they cover the need. The kit builds the widgets that need more (combobox, menu, date picker) on Reka UI; a project never does, and never imports `reka-ui`.
- A component that needs behaviour a native element and the kit lack implements the WAI-ARIA pattern of its widget itself ([Project interactive components](#project-interactive-components)); a widget several projects need is requested in the kit.

## Responsive layout

<!-- replace: framework/astro -->

- Build mobile-first. The design's two frames (390 and 1440 px) are the reference widths, and the layout holds between them and beyond 1440 px.
- Arrange with the layout primitives and container queries. A viewport breakpoint, where a composite needs one, uses a width listed in the token inventory, written the same in every file, because custom properties cannot be used in media queries.
- New UI works at the design's reference widths and, when the project supports dark mode, in dark mode (`light-dark()`).

## Design to component map

<!-- replace: framework/astro -->

The design file is read through the Pencil MCP and never modified by the implementation. No tool exports or synchronises it: the tokens and the components are written by hand from what the design shows, a person reviews them, and drift is found by rereading the changed frames and comparing by meaning.

- **Two documents hold the map**, in `docs/design-system/`: `tokens.md`, the token inventory, and `components.md`, the component map. Both are updated in the pull request that adds, renames or changes a token or a component.
- `tokens.md` lists every token with its value or values, its role, whether it fills a contract token, and its **design source** (the design variable or node it comes from). A token without a design source is not added.
- `components.md` maps each design node to a kit component and its variant or slot, or to a project composite, and names the story that shows it.
- Frames used only as design aids (brand manual, export templates) are not built.
- **Every component and variant has a story** in the project's Storybook; the stories replace a dev-only preview page, and no story is part of a production build.
- Checking against the design is done with screenshots next to the design frame at 1440 and 390 px, not by eye ([testing.md](testing.md#design-system-tests)).
- **A visual deviation from the design** is recorded in `tokens.md` or `components.md` on the row it concerns, with the reason and the client's approval. It is not a project exception.
- The procedure that carries this out is the skill `esoul-design-system`.

## Design-system exceptions

- **A deviation in one place** is a lint disable (`stylelint-disable`, `eslint-disable`) scoped to the line or the rule, with a **description** that says why (`-- the design needs X here`). A disable without a description is a defect, and the reviewer reads every description. A file-wide or rule-less disable is not used.
- **A project-wide deviation** is a project exception with an accepted ADR, recorded in `esoul-guidelines.json` (the project exceptions of the general documentation rules). The cases: a polyfill the project adds, a Newly feature without a polyfill that is not a harmless enhancement, a second component library, a disabled preset rule, or a deviation from another rule of this layer.
- A missing capability of the kit is not a reason for an exception: the project builds the component itself ([Project interactive components](#project-interactive-components)) or requests it in the kit.
- **A Filament admin panel keeps Tailwind CSS** (a Laravel project) and its own theme build. It is a separate user interface and outside this layer: its rules are the ones of the Filament and Laravel layers, and nothing of the kit is used in it. The theme is a separate Tailwind build with its own CSS entry (the theme file Filament generates), which declares the theme's tokens; the application's global CSS entry is the kit's and is not that file. The Tailwind rules of the Filament layer apply to the theme and to nothing else.
