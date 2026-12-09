---
title: Frontend
---
# Project guidelines - Frontend

The design system of a project with this layer is the project's own copy of the eSoul **kit**, plus the project's own components, written in plain modern CSS. The kit is the foundation (CSS layers, the token file `tokens.css`, polyfill loader, lint configuration) and the components that the `design-system` template addon copies into the project; it is not a package, and the project owns and edits what was copied. The application's user interface uses no Tailwind CSS and no shadcn-vue. The framework and package layers do not name a styling system; the styling rules are the sections of this layer (Design system, Design tokens, CSS architecture, Pages and components), and the global CSS entry is the one named in [CSS architecture](#css-architecture). A project has this layer or `package/tailwind-shadcn`, never both. A deliberate deviation from the design, and a deliberate deviation of a copied component from the template's version, is recorded in `docs/design-system/` ([Design to component map](#design-to-component-map)), not in `README.md`. The addon has no React variant: a project with `package/laravel-inertia-react` does not select this layer. A Filament admin panel is outside it ([Design-system exceptions](#design-system-exceptions)).

## Project structure and locality

<!-- when: framework/laravel -->
- `resources/js/design-system/` holds the entry point `index.ts`, the polyfill loader `polyfills.ts` and `ui/`, which has one directory per component, the kit's and the project's own: `ui/<Name>/` holds `<Name>.vue`, `<Name>.css` (imported by the component), `<Name>.vue.stories.ts` and, for a widget, `<Name>.a11y.spec.ts`; `lint/` holds the ESLint plugin and configuration and the stylelint preset. The foundation CSS (`layers.css`) is in `resources/css/design-system/`.
<!-- /when -->
<!-- when: framework/lsr -->
- `assets/js/design-system/` holds the entry point `index.ts`, the polyfill loader `polyfills.ts` and `ui/`, which has one directory per component, the kit's and the project's own: `ui/<Name>/` holds `<Name>.vue`, `<Name>.css` (imported by the component), `<Name>.vue.stories.ts` and, for a widget, `<Name>.a11y.spec.ts`; `lint/` holds the ESLint plugin and configuration and the stylelint preset. The foundation CSS (`layers.css`) is in `assets/css/design-system/`.
<!-- /when -->
<!-- when: framework/astro -->
- `src/components/ui/` holds the entry point `index.ts`, the island entry, the polyfill loader `polyfills.ts` and one directory per component, the kit's and the project's own: `<Name>/` holds `<Name>.astro` and/or `<Name>.vue` (a component with both forms keeps both in the one directory, and both import the one `<Name>.css`), `<Name>.astro.stories.ts` and/or `<Name>.vue.stories.ts` and, for a widget, `<Name>.a11y.spec.ts`; `lint/` holds the ESLint plugin and configuration and the stylelint preset. The Vue components that islands use are in the same directories, not in a directory of their own. The foundation CSS (`layers.css`) is in `src/styles/design-system/`.
<!-- /when -->
- The entry point is the only module that pages, layouts and application components import design-system code from; it re-exports each component from its own file.

## Design system

<!-- replace: package/inertia-vue, framework/lsr -->

The design system is the project's own code, in two parts: the **kit**, the foundation and the components that the `design-system` template addon copied into the project, and the project's **own components**. There is no package to depend on: the copied files are the project's code, edited and formatted like any other file of its repository (by the project's formatter, see the Tools rule of the stack), and a fix or a new component of the template arrives as a template changelog entry that `esoul-project-update` applies ([Pages and components](#pages-and-components), [tools.md](tools.md#updates-from-the-template)).

<!-- when: any: framework/laravel, framework/lsr -->
- **One entry point.** Pages, layouts and application components import UI only from the project's design-system entry, `@/design-system` (`<js-root>/design-system/index.ts`). The entry re-exports each component from its own file (`export { default as AppDialog } from './ui/AppDialog/AppDialog.vue'`, with the types a page needs: `export type { AppMenuItem } from './ui/AppMenu/types'`; never through a barrel of all components), so a page loads only the CSS of the components it uses.
<!-- /when -->
<!-- when: framework/astro -->
- **One entry point.** Pages, layouts and application components import UI only from the project's design-system entry, `src/components/ui/index.ts`, which re-exports each `.astro` component from its own file; the Vue components of islands are re-exported the same way by the island entry `src/components/ui/vue.ts`.
<!-- /when -->
- **The `App` prefix** names every public component, the kit's and the project's own. Two components never share a name at the entry point.
- **An own component** is added when no component of the design system covers the need; own components are for what the kit lacks. Where the design has its own version of a component the kit has (a button, a card, a link, a skip link, a form field), the project edits the kit component to the design (status `edited` in `docs/design-system/components.md`, the reason in its Deviations table) and does not keep a second, duplicate component beside it. It has the same files as a kit component (component, CSS file and, for a widget, its spec; a story only where the project opted in, below) and composes other components of the design system, the kit's and the project's own: nesting is expected, a larger component is built from smaller ones. It may also use native elements or be built on `reka-ui` ([Project interactive components](#project-interactive-components)). A widget the project needs (a carousel, a mega menu, a cookie banner) is such an own component, in the design system like the others. A component that only forwards everything to another is not created.
- **Component CSS lives in `<Name>.css` next to the component**, which the component imports (`import './AppButton.css';` in the Astro frontmatter or in the Vue `<script setup>`). A design-system component, Astro or Vue, has no `<style>` block: `design-system/no-style-block` is an error inside the design system and a warning outside it. The file is written like `AppButton.css` and its rules follow [CSS architecture](#css-architecture). Pages, layouts and application components have none of their own: a rule they need belongs in a component, a layout primitive or a utility ([Pages and components](#pages-and-components)). A component builds on other components and native elements and reads only tokens.
- **Stories of own components are opt-in.** The kit's components keep their stories. Whether the project's own components get stories is decided once per project, with the user, and recorded in `docs/design-system/components.md`; without them an own component is seen where a page uses it. An own widget needs at least the story its `<Name>.a11y.spec.ts` drives, whatever the decision: the spec opens the component through the built Storybook (`ui/a11y-harness.ts`, `iframe.html?id=<story>`) and has no other way to render it ([testing.md](testing.md#design-system-tests)).
- **The design system is domain-independent.** Its modules MUST NOT import pages, application components, models, payload contracts, generated route modules or Inertia, and contain no domain names, rules, routes or copy.
- **Packages.** `reka-ui`, `@floating-ui/dom` and the polyfill packages are ordinary dependencies of the project, added by the addon, and a design-system component MAY import them. Nothing outside the design system imports them, and a polyfill is loaded only through `polyfills.ts` ([Browser support](#browser-support)).
- **The project owns the kit's files and reshapes them.** The kit is the baseline: it edits a copied component, its CSS or the foundation in place when its design needs it, including a component whose design differs from the kit's (button, card, link, skip link, form fields); it does not add a duplicate own component for it. A deliberate deviation from the template's version is recorded on the component's row in `docs/design-system/components.md` (what differs and why), so that a later update of the template can be merged against it and the deviation is not undone. An improvement that is general, not specific to the project, is offered back to `app-templates`.
- **No second component library and no second styling system.**
- A new visual pattern starts in its page branch as markup in the page or as an application component with no styles of its own; once it needs CSS of its own and its domain-independent contract is clear, it moves into the design system as an own component.
<!-- when: any: framework/laravel, framework/lsr -->
  How they are imported is in the Single-file components section of the Vue rules.
<!-- /when -->
<!-- when: framework/astro -->
  They are imported by name, never as a whole namespace.
<!-- /when -->

### Accessibility ownership

- The design system's components, the kit's and the project's own, own keyboard interaction, focus management, visible focus, ARIA relations and the disabled, loading, invalid, empty, success and failure states of reusable controls. Application code never rebuilds them.
- The consuming page provides labels, descriptions, errors, headings and alternative content.
- Colour is never the only carrier of a state. Buttons are for actions, links for navigation. Decorative icons are hidden from assistive technology; icon-only controls have an accessible name.

### Project interactive components

A project MAY define any component its design needs, including a fully interactive one with its own keyboard control, focus management and ARIA. It reaches for the means in this order:

1. **A native element** where one covers the need: `<dialog>`, `<details>` and `<summary>`, `<select>`, the `popover` attribute and invoker commands ([Browser support](#browser-support)). The browser then supplies the keyboard, focus and role behaviour.
2. **Existing components of the design system** where they fit. A component that only composes components or native elements gets their keyboard, focus and ARIA behaviour and adds none of its own.
3. **Reka UI** (`reka-ui`) where it has a primitive for the widget. The primitive supplies the keyboard map, the focus management and the roles of the pattern; the component adds the rest of the list below. Reka UI is a Vue library, so in an Astro project such a component is a Vue island.
4. **Otherwise the component implements the WAI-ARIA Authoring Practices pattern of its widget itself**, named in the component's doc comment.

A component of step 3 or 4 is a **widget**: it owns all of the following, and where Reka UI supplies an item it checks that the component kept it:

- **The keyboard map of the pattern** (Tab, arrows, Home and End, Escape, Enter and Space, type-ahead where the pattern has it); an action reachable by pointer is reachable by keyboard.
- **Focus management**: where focus goes when the widget opens or activates, how it is contained when the pattern is modal, where it returns when the widget closes, and the pattern's way of moving focus inside (roving tabindex or `aria-activedescendant`).
- **Roles, states and properties** the pattern lists, kept in step with the component's state (`aria-expanded`, `aria-selected`, `aria-controls` and the like).
- **An accessible name**: the component's API requires a visible label, `aria-labelledby` or `aria-label`; a component without one does not render.
- **Visible focus** from the `--focus-ring` token, on every focusable part.
- **Disabled, invalid and loading states** exposed to assistive technology (`disabled` or `aria-disabled`, `aria-invalid`, `aria-busy`) and styled through `data-state` ([CSS architecture](#css-architecture)); a disabled control never takes focus by accident.
- **Reduced motion**: motion is off or reduced under `prefers-reduced-motion: reduce`.
- **No colour-only state**: a state also shows as text, an icon, a shape or an attribute-driven change other than colour.

A widget the design system already has is not rebuilt. A widget carries a keyboard and axe spec ([testing.md](testing.md#design-system-tests)); a component of steps 1 and 2 needs no test of its own for keyboard or accessibility behaviour.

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
- **Names say the role, not the value.** `tokens.css` is the one token file and holds every token the components read, each with a neutral default from the kit (`--surface`, `--text`, `--accent`, `--border`, `--focus-ring`, `--space-*`, `--radius-*`, `--step-*`, and the rest of that file). The kit is a baseline, so the project edits those values in place to its design; it MUST NOT rename a token a component reads, MUST NOT remove one, and MUST NOT leave one the project uses at its neutral default by accident. There is no second file with the kit's defaults to override. A token the design needs and `tokens.css` lacks is added there, and every token change is recorded in `docs/design-system/tokens.md`.
- `tokens.css` holds two kinds of values: **primitives** (the palette and the scales, named by scale position: `--green-600`) and **semantic values** (named by role and set from the primitives). Components read only semantic tokens; a primitive is referenced only inside `tokens.css`.
- A project's own semantic token exists only for a role of the design that no token of the kit covers; it is added to `tokens.css` and follows the same naming. A colour that carries domain meaning (a status, a category) is such a token with light and dark values, and one design-system component or application component owns the mapping from the domain value to it. Pages never apply a raw colour or borrow an unrelated token.
- A **component token** (`--button-padding-inline`) exists only where the design needs one component to differ from the rest. It is overridden in `tokens.css` and has a semantic default in the component's CSS.
- **Colour mode** uses `light-dark()` and `color-scheme`; a value is not written twice for two modes. Other theme axes use `[data-theme]` and `[data-density]` on the root element or on the container they apply to, and override tokens in `@layer tokens`.
- **No literals outside `tokens.css`**: no hex, `rgb()`, `hsl()` or other colour literals and no `px` sizes in component CSS. Sizes are in `rem`. Type sizes MAY be fluid (`clamp()`) between the design's mobile (390 px) and desktop (1440 px) values, so they need no breakpoint rules.
- Every token is recorded in `docs/design-system/tokens.md` with its design source ([Design to component map](#design-to-component-map)).

## CSS architecture

<!-- when: framework/laravel -->
- **One global CSS entry**, `resources/css/app.css`, imports, in this order: `./design-system/layers.css`, then the project's `tokens.css`. It contains nothing else: no component CSS and no rule of its own.
<!-- /when -->
<!-- when: framework/lsr -->
- **One global CSS entry**, `assets/css/app.css`, imports, in this order: `./design-system/layers.css`, then the project's `tokens.css`. It contains nothing else: no component CSS and no rule of its own.
<!-- /when -->
<!-- when: framework/astro -->
- **One global CSS entry**, `src/styles/global.css`, imports, in this order: `./design-system/layers.css`, then the project's `tokens.css`. It contains nothing else: no component CSS and no rule of its own.
<!-- /when -->
- **The layer order is the foundation's**: `design-system/layers.css` holds the statement `@layer reset, tokens, base, layout, components, utilities;` and then the reset, the base styles, the layout primitives (`layout.css`) and the utilities (`utilities.css`). A project MUST NOT change or reorder the statement. The first `@layer` statement fixes the order for every stylesheet loaded after it, so the global entry comes first and a chunk after it only writes blocks: project tokens in `@layer tokens`, component rules in `@layer components`. A component's CSS file repeats the statement unchanged at its top, as `AppButton.css` does.
- **The bundler splits the component CSS.** Each component has its CSS file beside it and imports it. Vite (Inertia lazy pages) and Astro (per page) then load a component's CSS only on the pages that use the component. A project never imports a component's stylesheet from a CSS entry, never lists component CSS in a CSS entry and never moves a component's rules into one.
- **A section entry is optional.** A section with a page shell of its own (a login-only or an admin area) MAY have its own CSS entry, beside the global one, which starts with the same two imports (`layers.css`, `tokens.css`) and then holds only what the section needs globally. The section's shell includes it instead of the global entry, so the layer order is fixed there too. A section entry is not a way to restyle components.
- **No unlayered CSS.** An unlayered rule beats every layer and so every component.
- Selectors stay small: no ids, no `!important`, no selector that reaches into another component's internal elements or classes (except a component's own CSS adjusting a component it nests, below), no `::v-deep` and no `:global()` (a component's CSS is scoped by its class, below). Specificity is never raised to win against another rule, and the layer order decides; the one exception is the extra class of a parent adjusting a nested component (below).
- **No `:has()` anchored at the root.** A selector whose `:has()` sits on `html`, `body` or `:root` (`html:has(dialog:modal)`, `body:has(.menu-open) .banner`) makes the browser re-evaluate it after every change of the DOM: in a measured site two of them were over 90 % of the selector matching time of a page. State of the root comes from an attribute that script sets (`html[data-scroll-lock]`, `html[data-menu-open]`), and the CSS selects on the attribute. A `:has()` on a component's own element (`.app-field:has(:disabled)`) is fine. The stylelint preset refuses the root case.
- **The class names the component; `data-*` attributes name its variants and states.** The component is `.app-button`; its variant, size and state are `data-variant`, `data-size` and `data-state`, selected as `.app-button[data-variant='danger']`. Every component does the same for the variants and states it exposes. There are no modifier classes (`.app-button--danger`) and no class strings built from props.
- **`data-*` for variants of the thing, a utility class for a general rule.** A `data-*` attribute styles a variant or a state of the element it sits on, a component or a layout primitive (`data-variant`, `data-size`, `data-gap`, `data-columns`): each rule spells out its variation and is coupled to that thing. A rule that applies to any element (visually hidden, no wrap, balanced text, alignment) is a utility class, a modifier written once.
- **Layout primitives are classes.** `layout.css` holds `app-stack`, `app-cluster`, `app-grid`, `app-center` and `app-sidebar`, used directly in markup (`<ul class="app-grid" data-columns="2 4">`); there are no components for them. Their options are `data-*` attributes (`data-gap`, `data-columns` and the like): `data-columns` on `app-grid` is a fixed responsive column count (`"1 2 3"`: one column, two from the medium breakpoint, three from the large one), and an `app-grid` without it fills by a minimum column width. A component of the design system uses the same classes for its own layout.
- **Utilities.** `utilities.css` holds the utility classes of the design system. The list is open and the project owns it: it is small, and every utility is a single-purpose class named for what it does and reads only tokens. It is not a second Tailwind: there is no utility per spacing or colour value, and no utility-class framework is installed. A utility is added when a general rule is needed in more than one place; a rule that belongs to one thing is that thing's `data-*` variant.
- Prefer logical properties (`margin-inline`, `padding-block`, `inset-inline-start`) and container queries or the layout primitives over viewport rules.
- Stylelint (the project's `stylelint.config.mjs`, with `stylelint-declaration-strict-value`) enforces what a tool can check: strict values, no hex, no `!important`, no ids, no unknown custom properties, described disables. What the configuration cannot see, review reads.
- **Scope by name, not by compiler.** A component's CSS file is global CSS inside `@layer components`, and every selector of it contains the component's root class (`.app-button` in `AppButton.css`; parts as `.app-button__icon`, states as `data-*` or ARIA attributes), so nothing leaks and neither `<style scoped>` nor `:global()` is needed. Only `@keyframes`, `@font-face` and `@property` stand outside a class, and keyframe names carry the component's name. A component's CSS that styles a class of another component it nests (a parent adjusting a nested component) uses a selector one class stronger than that component's own rule: `.app-ticket-fan__intro .app-section-heading__title` against `.app-section-heading__title`. It never relies on source order, because the order of the CSS across component files in a production build is not stable, and never on `!important`. The stylelint rule `design-system/component-scope` enforces the scope for `ui/**/<Name>.css` ([tools.md](tools.md#stylelint)).

## Pages and components

- **Pages, layouts and application components write their own HTML structure.** They are not bound to the component model: they use semantic elements (`h1` to `h6`, `p`, `ul`, `ol`, `a`, `table` and the like) whose look comes from the base layer of `layers.css`, the layout primitives and the utilities of the design system as classes, and the components of the design-system entry.
- **Arrangement and spacing are the layout primitives' classes and `data-*` options**: `<section class="app-stack" data-gap="lg">`, `<ul class="app-grid" data-columns="1 2 3">`. A general rule that no primitive covers is a utility class from `utilities.css`. A class used for appearance that the design system does not offer is not written in a page: the rule belongs in a component, a layout primitive or a utility.
- **No inline style.** A page, a layout and an application component contain no `style` attribute, `:style` or other binding of CSS values; tokens are the only values, and they are read in the design system's CSS.
- **Scoped styles are discouraged.** A `<style>` block in a page, a layout or an application component is a sign that the rule belongs in a component, a layout primitive or a utility. It is allowed, with a reason a reviewer accepts, and the lint reports it as a warning, not an error. Its rules read tokens only and follow [CSS architecture](#css-architecture).
- **When markup becomes a component.** A structure used once stays in the page's HTML. It becomes a component of the design system, or an application component where it carries domain content, when it has behaviour, when it has CSS of its own, or when pages reuse the same structure for different content: then it is a light reusable component even without styles or behaviour of its own, and it composes classes and other components.
- **The extension path.** When a design needs something the design system does not give, in this order:
  1. use an existing component variant, size or slot, a layout primitive option or a utility;
  2. when the need is a variant or a slot of a component, add it in the project's copy of that component, with its story and, where the component is a widget, its spec ([testing.md](testing.md#design-system-tests)); a deviation from the template's version is recorded in `docs/design-system/components.md` ([Design system](#design-system)), and a general improvement is offered back to `app-templates`;
  3. when the need is a pattern no component covers (not a kit component whose design differs: that is step 2), write an own component from existing components, native elements or Reka UI ([Project interactive components](#project-interactive-components)).
- **Fixes and new components of the template** arrive as template changelog entries that `esoul-project-update` applies with a 3-way merge in a pull request of their own; the project may decline an entry with a reason ([tools.md](tools.md#updates-from-the-template)).
- **Never** inline styles, `:style`, overrides of a component's internals from outside, `!important`, a utility class that is a value of its own (a spacing or a colour) or a copy of a component in a page, however small the change; one-off CSS is the discouraged exception above. A repeated structure is a missing component, a repeated rule a missing variant, utility or token.
- The `design-system/` ESLint rules enforce what a tool can check: no `style` attribute outside the design system and, inside it (`components/ui/`, `design-system/`), none that sets more than custom properties for per-instance values, no `:style` outside the design system, a `<style>` block an error inside it and a warning outside it, no import of `reka-ui`, `@floating-ui/*` or a polyfill package outside it, and no deep import into it (outside code imports only the entry, `polyfills.ts` and the island entry). Review reads the rest.

## Browser support

- **The base is Baseline Widely available.** Such a feature is used without a fallback, a prefix or a feature query.
- **Baseline Newly available** is used only in one of two ways: with a polyfill that has a deletion date, loaded through `polyfills.ts` (each entry has `removeAfter`), or as an enhancement whose absence loses neither content nor function. A polyfill is never imported anywhere else. One the loader lacks is added to the loader with its `removeAfter` date and offered back to `app-templates`; the entry is removed when the date passes.
- **Limited availability is not used.**
- A feature's status is checked (MDN or web-features) before it is used. A feature that the loader already covers needs no check.
- **Native elements first.** Use `<dialog>`, `<select>`, `<details>` and `<summary>`, date, time and range inputs, the `popover` attribute and invoker commands (`command` and `commandfor`) where they cover the need. The kit's widgets that need more (combobox, menu, date picker) are built on Reka UI, and a project component MAY be as well.
- A component that needs behaviour a native element and the existing components lack uses Reka UI or implements the WAI-ARIA pattern of its widget itself ([Project interactive components](#project-interactive-components)).

## Responsive layout

<!-- replace: framework/astro -->

- Build mobile-first. The design's two frames (390 and 1440 px) are the reference widths, and the layout holds between them and beyond 1440 px.
- Arrange with the layout primitives and container queries. A viewport breakpoint, where a component needs one, uses a width listed in the token inventory, written the same in every file, because custom properties cannot be used in media queries.
- New UI works at the design's reference widths and, when the project supports dark mode, in dark mode (`light-dark()`).

## Design to component map

<!-- replace: framework/astro -->

The design file is read through the Pencil MCP and never modified by the implementation. No tool exports or synchronises it: the tokens and the components are written by hand from what the design shows, a person reviews them, and drift is found by rereading the changed frames and comparing by meaning.

- **Two documents hold the map**, in `docs/design-system/`: `tokens.md`, the token inventory, and `components.md`, the component map. Both are updated in the pull request that adds, renames or changes a token or a component.
- `tokens.md` lists every token of `tokens.css` with its value or values, its role and its **design source** (the design variable or node it comes from). A token the design does not set keeps the kit's neutral value, and its row says "neutral, not in the design"; a new token without a design source is not added.
- `components.md` holds the component map, a table with the columns `Pencil component › variant`, `Component`, `Props / variant` and `Status`. The status is `template` (the copy as the `design-system` addon shipped it), `edited` (the copy was changed; the reason is a row of the Deviations table) or `own` (a project's own component, not from the template). The Deviations table has the columns `Component`, `What differs from the template`, `Reason` and `Client approval`. The map also names the story that shows each component that has one and records the project's decision on stories of its own components ([Design system](#design-system)).
- Frames used only as design aids (brand manual, export templates) are not built.
- **Every kit component and variant has a story** in the project's Storybook (stories of own components are opt-in, [Design system](#design-system)); the stories replace a dev-only preview page, and no story is part of a production build.
- Checking against the design is done with screenshots next to the design frame at 1440 and 390 px, not by eye ([testing.md](testing.md#design-system-tests)).
- **A visual deviation from the design** is recorded in `tokens.md` or `components.md` on the row it concerns, with the reason and the client's approval. It is not a project exception.
- The procedure that carries this out is the skill `esoul-design-system`.

## Design-system exceptions

- **A deviation in one place** is a lint disable (`stylelint-disable`, `eslint-disable`) scoped to the line or the rule, with a **description** that says why (`-- the design needs X here`). A disable without a description is a defect, and the reviewer reads every description. A file-wide or rule-less disable is not used.
- **A project-wide deviation** is a project exception with an accepted ADR, recorded in `esoul-guidelines.json` (the project exceptions of the general documentation rules). The cases: a Newly feature without a polyfill that is not a harmless enhancement, a second component library, a disabled lint rule, or a deviation from another rule of this layer. A change of a copied component is not such a deviation: it is recorded in `docs/design-system/components.md` ([Design system](#design-system)).
- A missing capability of the design system is not a reason for an exception: the project builds the component itself ([Project interactive components](#project-interactive-components)).
- **A Filament admin panel keeps Tailwind CSS** (a Laravel project) and its own theme build. It is a separate user interface and outside this layer: its rules are the ones of the Filament and Laravel layers, and nothing of the design system is used in it. The theme is a separate Tailwind build with its own CSS entry (the theme file Filament generates), which declares the theme's tokens; the application's global CSS entry is the design system's and is not that file. The Tailwind rules of the Filament layer apply to the theme and to nothing else.
