# Filament Mobile UX Guidelines

## 1. Purpose

This document defines the mandatory mobile UX, responsive table card, form input hygiene, and visual action hierarchy standards for all Filament panels, clusters, resources, tables, and forms in the NTA project.

Mobile layout rendering (`< 1024px`) is powered by `fadilandrian/filament-mobile-layout` (`MobileLayoutPlugin`) combined with native Filament v5 PHP APIs and lightweight Vite theme safeguards.

---

## 2. Core Principles

1. **Zero Custom Blade for Mobile Layouts:**
   - Never create custom `.blade.php` templates for mobile navigation, card tables, or upload progress bars.
   - Use `MobileLayoutPlugin`, native Filament `Table`/`Column`/`Section`/`TextInput` PHP methods, and shared Vite CSS rules in `resources/css/filament/*/theme.css`.
2. **Preserve Desktop Layout (`>= 1024px`):**
   - Mobile enhancements must never degrade or clutter desktop tables, sidebars, or action toolbars.
3. **Arabic (`ar` RTL) & English (`en` LTR) Parity:**
   - Every table card layout, badge, label, and progress counter must translate cleanly into both English and Arabic and render properly under `[dir="rtl"]`.

---

## 3. Panel Setup Standards

Every Filament `PanelProvider` serving field or office users (`MixCodePanelProvider`, `WorkspacePanelProvider`, and any future panels) must:

1. Register `MobileLayoutPlugin::make()` in `->plugins([...])`.
2. Include the accessible viewport render hook in `PanelsRenderHook::HEAD_START`:

```php
->renderHook(
    PanelsRenderHook::HEAD_START,
    fn (): HtmlString => new HtmlString('<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'),
)
```

- **Never** add `user-scalable=no` or disable pinch-to-zoom.
- Always pair safe-area insets (`viewport-fit=cover`) with `@media (pointer: coarse)` 44px minimum touch targets, `overscroll-behavior: contain` on modals/sheets, and `@media (prefers-reduced-motion: reduce)` in Vite CSS.

---

## 4. Mobile Table Card Standard (`< 1024px`)

Every Filament `Table` across resources, relation managers, and standalone cluster pages must explicitly configure structured mobile card slots so screens `< 1024px` display clean 3–5 datum cards instead of cramped horizontal tables:

| Slot / Modifier | Method | Required Role on Mobile Card |
|---|---|---|
| Primary card heading | `->mobileTitle()` | Customer name, site name, unit serial, sector code, IP, or employee name |
| Secondary header context | `->mobileSubtitle()` | Survey/CRM ID, service no., range, site code, or tool name |
| Single lifecycle/status pill | `->mobileBadge()` | Stage, status, warranty status, or primary count badge |
| Desktop-only detail columns | `->visibleFrom('lg')` | Secondary technical metrics, audit columns (`created_at`, `creator`), and overflow metadata |
| Numeric/ID/SLA alignment | `->extraCellAttributes(['class' => 'tabular-nums'])` | All IDs, phone numbers, IPs, serials, RF readings, counts, dates, and SLA timestamps |

> **Ordering Note:** Always place `->extraCellAttributes(['class' => 'tabular-nums'])` **before** `->mobileTitle()`, `->mobileSubtitle()`, or `->mobileBadge()` (or pass `merge: true`), because those macros append mobile slot classes using `extraCellAttributes(..., merge: true)`.

Example pattern:

```php
TextColumn::make('serial')
    ->label(trans('main.serial_number'))
    ->extraCellAttributes(['class' => 'tabular-nums'])
    ->mobileTitle()
    ->searchable()
    ->copyable(),

TextColumn::make('model')
    ->label(trans('main.equipment_model'))
    ->mobileSubtitle()
    ->placeholder('-'),

TextColumn::make('status')
    ->label(trans('main.status'))
    ->badge()
    ->mobileBadge(),

TextColumn::make('created_at')
    ->label(trans('main.created_at'))
    ->extraCellAttributes(['class' => 'tabular-nums'])
    ->dateTime()
    ->visibleFrom('lg'),
```

---

## 5. Action Color Discipline & Copy Hierarchy

Follow strict 3-color semantic action discipline across tables, `ActionGroup`s, and view/edit headers:

- **`primary`:** At most **1** main forward CTA upfront per stage/row (`Claim Survey`, `Submit Survey`, `Mark Feasible`, `Confirm OSP Entry`, `Assign Crew`, `Approve Report`).
- **`danger`:** Reserved **strictly** for destructive, rejection, or rework actions (`Mark Not Feasible`, `Reject Without Survey`, `Request Rework`, `Delete`).
- **`gray`:** All secondary/utility actions (`View`, `Wrong Coordinates`, `Return for Info`, `Add Crew Members`, `Edit`, `More Actions` `ActionGroup`).
- **Plain Active-Voice Labels:** Use crisp verb-noun labels without UI arrow characters (`→` / `←`) in buttons or group triggers.

---

## 6. Mobile Field Forms & Native Progress Counters

For field data-entry forms, modals, and repeaters (`SubmitSurvey`, `SubmitInstallation`, `SectorWeeklyReadings`, `SubmitInstallationReportForm`, etc.):

1. **Decimal / Numeric Keyboards:** Set `->inputMode('decimal')` on coordinates, dBm/SNR/capacity/throughput readings, heights, lengths, and speeds (use `->inputMode('numeric')` for whole integer counts).
2. **Code & Serial Hygiene:** Set `->extraInputAttributes(['spellcheck' => 'false', 'autocomplete' => 'off'])` on serial numbers, IPs, and GPS inputs; add `'autocapitalize' => 'characters'` on uppercase hardware serials (e.g., routers).
3. **Helpful Placeholders:** Use concrete format examples in `->placeholder(...)` (e.g., `'15.5850000'`, `'-58'`, `'10.1.x.x'`, `'W4NN0000000000'`) instead of repeating field labels.
4. **Native Photo Progress Counters:** On multi-photo capture sections, use Filament's native `Section::make(...)->description(fn (Get $get): string => trans('main.photos_progress', ['count' => ..., 'total' => ...]))` in PHP — never a custom Blade widget.

---

## 7. Verification Checklist

Before completing any new cluster, resource table, or field form:

1. Verify `->mobileTitle()`, `->mobileSubtitle()`, `->mobileBadge()`, `->visibleFrom('lg')`, and `tabular-nums` are configured on the table.
2. Verify numeric/serial form inputs have appropriate `->inputMode(...)` and `spellcheck`/`autocomplete` attributes.
3. Run Pest coverage checking both `en` (LTR) and `ar` (RTL) rendering alongside `php vendor/bin/pint --dirty --format agent`.
