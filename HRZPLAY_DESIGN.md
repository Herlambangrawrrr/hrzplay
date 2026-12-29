---
name: HRZPLAY
version: 1.1
status: draft
source: resources/css/storefront.css
last-audited: 2026-12-27
colors:
  brand:
    primary: "#35B9D6"
    primary-bright: "#62D4EB"
  background:
    page: "#151A20"
    surface: "#1D242C"
    surface-raised: "#252F39"
    deep: "#111A22"
    footer: "#0D141B"
  text:
    primary: "#E8EDF2"
    secondary: "#8295A5"
  semantic:
    success: "#48C99A"
typography:
  family: "Plus Jakarta Sans"
  css-token: "--font-sans"
  weights: [400, 500, 600, 700, 800, 900]
  body-line-height: 1.65
radii:
  small: "7px"
  medium: "12px"
  large: "17px"
shadows:
  soft: "0 12px 35px rgba(0, 0, 0, .16)"
  card: "0 18px 45px rgba(0, 0, 0, .20)"
---

# HRZPLAY Design System

This document is the working visual and interaction reference for the HRZPLAY storefront. It is derived from the supplied `resources/css/storefront.css`, audited on 27 December 2026. When this document and an older, broad CSS rule disagree, prefer the page-scoped storefront component styles and update this document when an intentional design decision changes.

## 1. Brand & Style

HRZPLAY is a dark, modern game top-up and digital-goods storefront. Its visual identity is built around **Graphite × Ice Blue**: a deep graphite foundation, cool neutral text, steel-grey supporting information, and ice-blue accents for actions and emphasis.

The interface should feel game-oriented and technically confident without becoming visually noisy. Use restrained radial glows, layered dark surfaces, subtle borders, and occasional geometric/orbit details to add depth. Keep content and product information more prominent than decoration.

### Brand principles

- **Clear first:** users should quickly understand what a service or game offers, whether it is available, and what action comes next.
- **Accent with purpose:** ice blue indicates primary actions, active states, links, and key information. It should not be used for every border or every line of text.
- **Dark surfaces with separation:** distinguish page background, cards, and elevated panels using small shifts in tone, thin borders, and restrained shadows.
- **Game imagery has a role:** use promotional artwork for featured/homepage presentation and square application icons for compact game-catalog cards. Do not interchange these assets without a reason.
- **Honest commerce UX:** availability, payment, delivery, and support statements must reflect features that are actually operational.

## 2. Colors

### Core palette

| Token | Value | Intended use |
|---|---|---|
| `graphite` | `#151A20` | Main page background and deepest branded canvas |
| `surface` | `#1D242C` | Standard cards and panels |
| `surface-light` | `#252F39` | Raised surface and subtle component contrast |
| `off-white` | `#E8EDF2` | Primary text and high-priority content |
| `ice-blue` | `#35B9D6` | Primary accent, links, active controls, focus |
| `steel-grey` | `#8295A5` | Secondary text, metadata, inactive labels |

### Supporting surface colors already used

These are supporting page/component colors found in the stylesheet, not replacements for the core palette:

- `#111A22`, `#121B23`, `#141E27`, and `#192630` for deep page and navigation surfaces.
- `#202A34`, `#202C36`, and `#1B252E` for raised panels and card gradients.
- `#0D141B` for the footer's deepest background.
- `#62D4EB` for a brighter hover or emphasis accent.
- `#48C99A` for the available/success state only. Green is semantic, not a second brand accent.

### Color behavior

- Keep the default page canvas dark and neutral. Avoid large blocks of saturated blue.
- Use ice blue on primary buttons with dark text for legibility.
- Secondary actions should remain neutral or outlined; reserve the bright fill for the most important action in a view.
- Use muted grey for explanatory copy and metadata, but preserve readable contrast.
- Separate cards from the page with a subtle border before adding a strong shadow.
- Use semantic status colors only where the status meaning is clear. Do not imply availability with color alone; include a text label.

### Existing border tokens

- Default border: `rgba(232, 237, 242, .09)`
- Hover/accent border: `rgba(53, 185, 214, .42)`
- Navigation/divider borders commonly use white or steel-grey at low opacity (`.075`–`.18`).

## 3. Typography

### Font family

**Plus Jakarta Sans** is the canonical HRZPLAY font. The supplied stylesheet imports weights 400, 500, 600, 700, 800, and 900 and applies Plus Jakarta Sans to the global `body`. The normalization update introduces the shared CSS token `--font-sans: 'Plus Jakarta Sans', sans-serif;` and routes every explicit `font-family` declaration through `var(--font-sans)`.

Use the same family for headings, body copy, buttons, navigation, form controls, cards, and page-specific storefront UI. Use weight and size to establish hierarchy rather than introducing another typeface.

### Hierarchy guidance

The current site uses responsive, component-specific sizing rather than a single strict type scale. For new components, follow these practical ranges:

| Role | Typical size | Weight |
|---|---:|---:|
| Large page/hero heading | 36–61px | 800–900 |
| Section heading | 23–32px | 700–800 |
| Card title | 12–16px | 700–800 |
| Body / explanatory copy | 12–14px | 400–600 |
| Labels / metadata | 8–11px | 600–800 |

Use tight negative letter spacing for large headings and compact labels only when it improves the visual hierarchy. Body copy should retain comfortable line-height; the global body line-height is 1.65, while editorial copy may use a more spacious line-height.

### Font normalization

The uploaded stylesheet contained explicit **Manrope** and **DM Sans** declarations in newsroom and footer components, while only Plus Jakarta Sans was imported. The companion normalized stylesheet replaces those declarations with `var(--font-sans)` and adds the canonical token to `:root`. This intentionally keeps all existing font sizes, weights, line-heights, and component layouts unchanged. The normalized file is a prepared replacement; apply it to the Laravel project and review the storefront in the browser before treating the change as deployed.

## 4. Layout & Spacing

### Page frame and navigation

- The shared storefront topbar is sticky and approximately 70px high.
- Desktop navigation uses an off-canvas sidebar/drawer. The sidebar's base width token is 248px; the opened desktop drawer can expand to approximately 320px.
- At widths of 960px and below, the layout switches to the five-item mobile bottom navigation pattern; the sidebar can expand into a drawer when opened.
- Keep the main content `min-width: 0` and prevent horizontal overflow, especially in navigation, catalog grids, and long game names.
- Main content should remain comfortably centered with consistent horizontal gutters.

### Content widths already in use

- General container: up to 1160px.
- Newsroom listing: up to 1240px.
- Footer: approximately 1200–1260px depending on the refinement block.
- Editorial article: up to 1440px.

These are current page-specific widths, not a unified global container token. New pages should normally follow the general storefront width unless the content type justifies a wider editorial layout.

### Spacing rhythm

The current stylesheet uses generous vertical spacing for major sections and tighter spacing within cards and controls. Preserve that contrast: clear space between page sections, compact metadata groups, and consistent internal card padding. Prefer responsive `clamp()` values for major page gutters and hero spacing rather than adding many narrow viewport exceptions.

### Responsive behavior

The stylesheet contains several page-specific breakpoints, including 1100px, 1050px, 1000px, 980px, 960px, 900px, 860px, 760px, 700px, 680px, 620px, 600px, 520px, 420px, 390px, 380px, and 360px. Do not assume every page uses the same breakpoint.

For new work, reuse the nearest existing page breakpoint and avoid creating a new one unless the component genuinely needs it. Keep the mobile navigation switch at 960px because that is an established structural behavior, not merely a visual adjustment.

### Game catalog layout

The latest `.catalog-page` styles define the intended game-catalog treatment:

- Four columns on wide screens.
- Three columns at 1050px and below.
- Two columns at 760px and below, retained on very small screens.
- Square game application icons inside a dedicated, softly illuminated icon stage.
- A compact search field, rounded filter chips, clear availability labels, and consistent card heights.

The homepage featured-game area uses promotional artwork instead of these app icons. Preserve this asset distinction.

## 5. Elevation & Depth

Use depth sparingly. The established system relies on:

- Soft radial gradients or faint blue ambient glows behind hero sections.
- Slightly lighter dark gradients on cards and panels.
- Thin, low-opacity borders to define edges.
- Soft shadows for cards, navigation, and floating panels.
- Occasional geometric rings or grid details as background decoration.

Avoid heavy, stacked shadows on every element. A primary card should be distinguishable at rest; hover should refine its border, lift, or shadow rather than radically changing its appearance.

## 6. Shapes

### Global radius tokens

| Token | Value | Use |
|---|---:|---|
| `radius-sm` | 7px | Compact controls and small elements |
| `radius-md` | 12px | Standard controls, panels, and surfaces |
| `radius-lg` | 17px | Prominent panels and larger containers |

The latest catalog cards use a 14px radius, the catalog icon stage uses 10px, and filter chips use a full pill radius. These are component-specific choices within the same rounded visual language.

Prefer the shared radius tokens for new components. Avoid mixing sharp 3–5px corners with pill-shaped corners in the same component group unless there is a clear functional distinction.

## 7. Motion & Micro-interaction

Motion should be short, subtle, and purposeful. Existing component transitions are commonly around 0.18–0.35 seconds.

- Cards may lift slightly on hover (around 3–4px) and gain a clearer accent border.
- Icons or directional arrows may move a few pixels to reinforce an available action.
- Buttons may brighten or lift slightly; avoid large scale changes.
- Inputs should show a clear focus border and a restrained outer ring.
- Drawer transitions should feel smooth without delaying access to navigation.
- Honor `prefers-reduced-motion`; disable or greatly reduce non-essential transitions and animations.

Do not use animation to communicate essential information, and do not make hover the only way to discover an action.

## 8. Voice & Content Strategy

Use natural, concise Indonesian for the storefront. Copy should sound like a clear service interface, not an exaggerated advertisement.

- State what the user can do and what information they need to provide.
- Make game, package, payment, and delivery status explicit.
- Use familiar wording and avoid unnecessary technical terms.
- Do not claim instant, automatic, or always-available processing unless the workflow genuinely supports it.
- Keep button labels action-oriented and short.
- Prefer specific empty-state guidance over generic promotional messages.

## 9. Components

### Primary button

- Ice-blue fill (`#35B9D6`) with dark text.
- Medium rounded corners, clear label, and a restrained hover response.
- Use for the primary action only.

### Secondary button / link

- Neutral or transparent surface with a subtle border.
- Ice-blue text or hover treatment where appropriate.
- Keep lower visual emphasis than the primary action.

### Inputs and search

- Dark raised surface with a subtle steel-grey border.
- Off-white input text and muted placeholder.
- Ice-blue focus border and a low-opacity focus ring.
- Keep input text readable and allow the input to shrink inside flex layouts.

### Cards

- Dark gradient surface, subtle border, and moderate radius.
- Use a consistent internal padding and aligned card footer when cards are in a grid.
- Hover may lift the card and strengthen the border; do not make the resting card too flat or the hover state too dramatic.

### Game catalog card

- Show the square application icon in its own stage; do not substitute homepage artwork.
- Present the game name as the primary card label and category/type as supporting metadata.
- Keep availability text visible and pair it with a small status marker.
- Maintain equal card structure even when game names or descriptions wrap.

### Sidebar and topbar

- Navigation surfaces use deeper blue-graphite shades than the page canvas.
- The topbar remains compact, sticky, and visually translucent.
- Active navigation should be easy to identify without turning every menu item bright blue.
- Account access stays in the topbar rather than taking space inside the mobile navigation list.

### Editorial/news cards and article page

- News listing uses a more editorial masthead and structured card grid while retaining the same core palette.
- Article cover imagery uses a 16:9 presentation.
- Reading content needs more line-height and less visual ornament than catalog cards.
- View counts and share actions are secondary engagement controls, not primary calls to action.

### Footer

- Use the official HRZPLAY logo asset when available; do not recreate or approximate the logo with text or a CSS mark.
- Keep the footer on the darkest surface, with clear brand identity, business/contact details, navigation, social links, and a compact bottom row.
- Use the same canonical font as the rest of the site.

## 10. Do's and Don'ts

### Do

- Do use the core Graphite × Ice Blue palette consistently.
- Do keep Plus Jakarta Sans as the default typeface across the storefront.
- Do maintain the distinction between homepage promotional artwork and catalog application icons.
- Do use consistent card radii, subdued borders, restrained shadows, and clear focus states.
- Do make status and next steps explicit.
- Do preserve responsive layouts and reduced-motion support.

### Don't

- Don't introduce extra accent colors for decoration.
- Don't load or reference new font families without updating this design system and loading them deliberately.
- Don't use the catalog app icon in a homepage hero when promotional artwork is intended.
- Don't hide availability or important checkout information in hover-only states.
- Don't claim a payment or delivery capability that is not implemented and tested.
- Don't add one-off breakpoints or duplicate component rules when an existing pattern can be reused.

## 11. Implementation Notes & Known Inconsistencies

This stylesheet has grown in stages and contains older broad selectors alongside newer page-scoped refinements. In particular:

1. Catalog styles appear in several earlier blocks; the final `.catalog-page` block at the end of the file is the most specific and latest catalog treatment. Prefer its scoped selectors for catalog changes.
2. Newsroom and footer styles define local typography choices that differ from the global import. Consolidate these around Plus Jakarta Sans unless a multi-font identity is intentionally adopted.
3. Core tokens exist in `:root`, but many components still use hard-coded color values and local custom properties. When touching a component, prefer the existing root tokens or add a named token instead of introducing another near-duplicate color.
4. The file contains multiple responsive breakpoints. Reuse existing page breakpoints and avoid expanding the breakpoint set without a concrete layout need.
5. Some legacy landing-page selectors and newer storefront-scoped selectors coexist. Before changing a broad selector such as `.hero`, `.catalog-card`, or `.footer`, verify which view uses it and whether a later scoped rule overrides it.

This is a v1 baseline, not a claim that every part of the current CSS is already fully normalized. Update the tokens and component guidance when a deliberate design decision is implemented in the code.
