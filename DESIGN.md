---
name: Registrasi UD-UPKP
description: Shared institutional interface for public, participant, and administrator workflows
colors:
  primary: "#0b2545"
  secondary: "#163a63"
  gold: "#c8a24a"
  background: "#f5f7fa"
  ink: "#172033"
  surface: "#ffffff"
  status-background: "#eaf0f6"
  muted: "#4c5d72"
  border: "#d5dce5"
  control-border: "#8492a4"
  placeholder: "#586779"
  danger: "#b42332"
  gold-light: "#e4ca87"
  gold-ink: "#8a691e"
typography:
  body:
    fontFamily: 'Inter, system-ui, -apple-system, "Segoe UI", sans-serif'
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
rounded:
  control: "8px"
  md: "0.75rem"
  lg: "1rem"
spacing:
  sm: "0.5rem"
  md: "1rem"
  lg: "1.5rem"
  xl: "3rem"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.surface}"
    rounded: "{rounded.control}"
    padding: "0.375rem 0.75rem"
    height: "44px"
---

# Design System: Registrasi UD-UPKP

## Overview

The organizing idea is a clear registration service desk: calm, official, and focused on completing administrative work. Participants work through documents and personal records on office computers and phones; light content surfaces and persistent, readable labels support that work.

This file captures the implemented interface after the approved all-page audit remediation on 2026-09-06. Shared semantic primitives live in resources/css/app.scss; participant and administrator layouts use scoped rules in participant.scss and interface.scss. Buttons have 8px corners and a 44px minimum height across surfaces. Bootstrap 5 and Laravel Blade remain the implementation system.

The user-supplied reference at https://bkdd-udupkp.vercel.app/ was inspected in a browser and in its local source. It uses white navigation, institutional branding, navy and gold, restrained sans-serif controls, and a photographic public hero. Reuse its visual relationship to BKDD while retaining this application's registration purpose. A photographic hero is optional for the public page and has no role inside forms.

## Colors

Current institutional navy is the primary action and heading color; blue supports secondary content and gold provides emphasis. White panels sit on a light blue-gray background. Preserve the established palette identity during refactoring rather than copying the reference's different hex values wholesale.

The reference source uses navy #1e3a5f and #0f1729, gold #f59e0b, and semantic OKLCH neutrals. These are reference observations, not active local tokens.

Use dark text on light surfaces. Gold is not a body-text color on white. Verify final composited colors for text, placeholders, focus, errors, and disabled controls. Hero supporting text is opaque white on solid navy or blue. Shared error text uses the danger token. Target 4.5:1 for normal text and 3:1 for large text; convey statuses with labels as well as color.

## Typography

The current stack names Inter but does not load a font file in the inspected JavaScript or Blade layout; system fallback may render instead. Keep one sans-serif family and avoid introducing a network font requirement for the local demo.

Use fixed rem heading sizes in participant and administrator screens, balanced headings, and prose lines around 65–75 characters. Current public display headings inherit Bootstrap sizing. Replace repeated uppercase tracked section kickers with ordinary headings where they duplicate information.

## Elevation

Cards use flat surfaces with one border and no decorative shadows. Hero and authentication panels use solid colors. Background grids, ornamental rings, and side-stripe callouts have been removed. Bootstrap shadow utilities may still be used by navigation; the Sass default remains available for framework overlays.

Refactor toward flat white surfaces separated by spacing or one border. Avoid border-plus-wide-shadow decoration. Reserve elevation for overlays or a necessary sticky action boundary. Existing sticky navigation and form actions need a documented stacking scale and focus visibility checks.

## Components

### Navigation

Use the supplied Kabupaten Sorong emblem at public/images/logo-kabupaten-sorong.png in all three navigation layouts. Preserve its original proportions and colors with object-fit: contain, explicit intrinsic dimensions, and descriptive alt text. Display at 46 × 48px on desktop and 36 × 38px on phones. The same original asset serves as favicon and offline-page identity.

Public screens retain their navy Bootstrap navbar. Participant screens now use resources/views/layouts/participant.blade.php with white navigation, navy labels, and active destination underlines. The reference uses a white navigation bar and a compact institutional logo. Participant navigation exposes Dasbor, Profil, Registrasi, and logout. Administrator pages use layouts/admin.blade.php: a persistent desktop side navigation and a collapsible mobile menu, with active-page state and logout on every screen. Task links prioritize applications, reports, and account support before service configuration. Preserve named routes and Bootstrap collapse semantics.

### Buttons and forms

Use the existing primary and outline variants consistently. Current fields have a navy-tinted border and a global 3px navy focus outline with a white separating ring. Keep labels visible, errors adjacent to inputs, and successful save/submission feedback distinct. Account errors reopen only the affected participant/action disclosure, retain safe input, and never retain temporary passwords. Background autosave checks validity silently; explicit saves may report validation. Preserve autosave, upload restrictions, CSRF, and conditional fields.

### Panels and status

Current radii are 12px and 16px. Keep these as the maximum panel range. Use readable status text, restrained tint, and full borders where necessary. Public period availability uses the canonical active period with scheduled, open, closed, and empty states. Administrator dashboard groups links into participant service and configuration lists.

Participant dashboard prioritizes profile readiness, next registration action, notifications, and history. Use an actual ordered sequence only where order carries workflow meaning. Keep administrator data tables dense enough for review, with horizontal overflow contained within table regions on small screens.

### Motion and responsive behavior

Existing global reduced-motion handling must remain. Use short state transitions, informed by the reference's 160ms and 220ms durations, with no page-load choreography. Ensure content is visible without animation. Actions use layer 1010, participant navigation 1020, and the keyboard skip link 1100. Pagination uses the shared Bootstrap 5 template, with 44px links and wrapping. Stack form columns on phones, allow action rows to wrap, and check sticky controls do not conceal focused fields.

## Do's and Don'ts

- Do preserve Indonesian terminology, application routes, validation, privacy boundaries, and workflow states.
- Do use the reference for identity and hierarchy; verify assets before any later copy.
- Do test navigation, keyboard focus, errors, empty states, long labels, and mobile layouts after UI changes.
- Do not import learning, simulation, statistics, or registration dates from the reference.
- Do not treat this baseline capture as an accessibility audit or a completed UI refactor.
