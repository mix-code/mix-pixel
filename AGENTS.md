<laravel-boost-guidelines>
=== .ai/database_conventions rules ===

# Database Conventions

These rules apply whenever an AI agent creates or changes database
schemas, migrations, models, validation, casts, API resources,
factories, seeders, or related application logic.

## 1. Review Existing Code First

Before making database changes:

1.  Read relevant feature documentation in `docs/`.
2.  Inspect the existing migrations, models, casts, enums, validation
    rules, resources, factories, and tests involved.
3.  Follow established project conventions and reuse existing enums or
    translation mechanisms where appropriate.
4.  Identify effects on existing records, API consumers, queries, forms,
    and related features.
5.  If requirements conflict with existing behavior or a safe migration
    path is unclear, ask before proceeding.
6.  Do not assume documentation is accurate when the implementation says
    otherwise; reconcile discrepancies deliberately.

## 2. Multilingual User-Facing Text

Any `VARCHAR`/string field whose value is displayed to users must store
translations as JSON, using language keys `ar` and `en`.

Use a JSON column in migrations:

``` php
$table->json('name');
$table->json('description')->nullable();
```

Example value:

``` json
{
    "ar": "اسم المنتج",
    "en": "Product name"
}
```

This applies to user-facing content such as names, titles, descriptions,
labels, and other display text.

### Exception: `username`, `users.name`

`username` is a single-language identifier. Keep it as a regular string
column; do not convert it to a translation JSON field.

### Implementation requirements

-   Inspect the project's existing translation/access conventions before
    implementing a new one.
-   Keep reads, writes, validation, forms, API resources, factories,
    seeders, and tests consistent with the project's established
    approach.
-   Validate the expected language keys and value types.
-   Do not convert technical identifiers, machine-readable values,
    secrets, hashes, or other non-display data to JSON merely because
    they are strings.
-   For existing columns, plan a safe data migration that preserves
    current values and supports rollback where practical. Do not change
    a populated column's type without considering existing data and
    application compatibility.
-   If it is unclear whether a field is user-facing, inspect its usage
    and ask when necessary.

## 3. Every Module Must Have `is_active`

Every module must include an `is_active` boolean column:

``` php
$table->boolean('is_active')->default(true);
```

-   Follow the project's existing naming and default-value conventions
    if they are explicitly established.
-   Consider how inactive records should behave in queries, admin
    interfaces, APIs, jobs, and business logic; adding the column alone
    may not implement the intended behavior.
-   Add or update tests for activation/deactivation and relevant access
    or visibility behavior.
-   When changing an existing table, account for existing rows and
    choose a safe default.

## 4. Fixed-Value Fields Must Use PHP Backed String Enums

Fields representing a defined set of possible values---such as status,
type, state, or a fixed category---must use a PHP backed enum with
string values.

The database column remains a string, not a database-native `ENUM`:

``` php
$table->string('status')->default(Enum::default()->value);
```

Define or reuse a PHP enum:

``` php
<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
```

Cast the field using the project's Laravel model conventions. For
example:

``` php
protected function casts(): array
{
    return [
        'status' => OrderStatus::class,
    ];
}
```

Rules:

-   Reuse an existing enum when it represents the same domain concept;
    do not create duplicate enums.
-   Store the enum's backed string value in the database.
-   Use enum cases rather than scattered raw strings in application
    logic.
-   Apply appropriate enum validation to incoming data, following
    existing project patterns.
-   Update factories, seeders, API resources, and tests to use the enum
    consistently.
-   Do not create an enum for genuinely free-form text or values that
    users can define without a fixed set.
-   Before adding or changing cases, inspect existing records and
    callers to avoid breaking persisted values or integrations.

## 5. Tests and Documentation

Every new feature or change affected by these conventions must include
or update automated Pest tests in the same change.

Test relevant behavior, including:

-   Translation values for `ar` and `en`.
-   Validation of malformed or missing translation data where
    applicable.
-   Enum casting, accepted values, and invalid values.
-   `is_active` defaults and the behavior of inactive records.
-   Data migration behavior when existing records are affected.
-   Related authorization, validation, and edge cases appropriate to the
    feature.

Follow the project's existing Pest conventions. Use imported
`Pest\Laravel` functions instead of `$this->` methods whenever an
equivalent function exists. Reuse helpers from `tests/Pest.php`,
including `signIn()`, `apiSignIn()`, `signInAsAdmin()`, and
`apiSignInAsAdmin()`. Do not redundantly configure `RefreshDatabase` or
the base test case when `tests/Pest.php` already applies them globally.

For each new feature, create its own `docs/<feature_name>.md` file using
`snake_case`. For an existing feature, update its documentation and add
a `Changed in vX.Y.Z: ...` note under Notes without changing its
original Version added. Follow the project's version source; never guess
a version.

Run the targeted tests and then the full test suite. Report the actual
results and any failures; never claim success if tests were not run or
failed.

## 6. Completion Summary

When finishing work, summarize:

-   The relevant existing features and code reviewed.
-   The schema, models, enums, validation, and behavior changed.
-   The feature documentation added or updated.
-   The tests added or updated and the actual test results.
-   Any migration risks, compatibility concerns, or unresolved
    questions.

=== .ai/feature_docs rules ===

## Review Existing Features First (mandatory)

Before you write any code for a new feature or a change, you MUST study what already exists. Do this first, not after.

1. List the files in `docs/` and read every doc related to your task. Match by feature name, and also by the tables, models, routes, jobs, events or services your task will touch (use the "Files" and "What it touches" sections of each doc to find overlap).
2. Open the real code listed in those docs' "Files" sections. Docs can be outdated, so the code is the source of truth.
3. Reuse existing actions, services, models, traits, policies and conventions instead of creating duplicates. Follow the patterns the old features already use (naming, structure, validation, response format).
4. Identify what your change could break: shared tables, shared services, events with other listeners, routes, config. Check those callers before editing.
5. If an old feature's doc is missing or wrong, fix or create it as part of your change.
6. If the docs and code conflict, or the intent is unclear, ask the user before continuing.
7. In your final summary, state which existing features you reviewed and how they relate to the new work.

## Feature Documentation (mandatory)

Every time you add a new feature, you MUST create a documentation file for it in the `docs/` directory **in the same change**. A feature is not finished until its doc exists.

### File naming

- Location: `docs/` (create it if missing)
- Name: feature name in `snake_case` + `.md`
- Examples: `docs/user_login.md`, `docs/export_orders_csv.md`, `docs/email_notifications.md`

### Required template

```md
# <Feature Name>

- **Version added:** vX.Y.Z
- **Status:** active | deprecated | removed

## Summary
One to three sentences: what the feature does and why it exists.

## Input
What goes in, with type and meaning: route params, request fields / FormRequest rules,
artisan command arguments and options, dispatched job or event payloads, config and env values.

## Output
What comes out, with type and meaning: HTTP/JSON responses, views, redirects, files created,
database changes, emitted events, notifications, queued jobs.

## Flow
Numbered steps from input to output, e.g. Route -> Controller -> Action/Service -> Model -> Response.

## Files
Every file that belongs to the feature, with a one-line role.
- `app/Http/Controllers/...` - what it does
- `database/migrations/...` - what it does

## What it touches
Anything the feature reads or modifies outside its own files: database tables, queues, cache,
other models/services, external APIs, config, packages, permissions/policies.

## Tests
Every test file for the feature, with what it covers.
- `tests/Feature/...Test.php` - what it covers
- `tests/Unit/...Test.php` - what it covers

## Notes
Limitations, edge cases, gotchas. (Optional)
```

### Rules

1. One feature = one file. Never merge features into one doc.
2. **Version added** is the version the feature ships in. Take it from the project's version source (`CHANGELOG.md`, `composer.json`, or `config('app.version')` if present). If unclear, ask the user; do not guess.
3. Document what the code actually does, with real file paths.
4. When you change an existing feature, update its doc and add `Changed in vX.Y.Z: <what changed>` under Notes. Never change "Version added".
5. When you remove a feature, set Status to `removed` with the version. Do not delete the doc.
6. Before starting work, check `docs/` for docs of related features.
7. Do not report a task as done until the doc is written and its tests pass.

## Testing (mandatory)

Every new feature or change MUST ship with automated tests written with **Pest**, in the same change as the code and the doc.

1. **Feature tests** (`tests/Feature/`): cover the feature end to end through its real entry points: HTTP routes, artisan commands, jobs, events, Livewire/Inertia components. Test the success path, validation failures, authorization (allowed and forbidden users), and edge cases.
2. **Unit tests** (`tests/Unit/`): cover isolated logic such as actions, services, helpers, value objects, enums and model methods/scopes. Unit tests must not need HTTP.
3. Use the project's Pest style: `describe('...')`, `it('...')` / `test('...')`, `expect()` assertions, datasets for repeated cases, and `beforeEach` for shared setup. Follow how existing tests in `tests/` are written.
4. **Never use `$this->` in tests.** Use Pest's function API from `Pest\Laravel` and import each one with a `use function` statement at the top of the test file:
   - `artisan()` not `$this->artisan()`
   - `get()`, `post()`, `put()`, `patch()`, `delete()` not `$this->get()` etc.
   - `getJson()`, `postJson()`, `putJson()`, `patchJson()`, `deleteJson()` not `$this->getJson()` etc.
   - `actingAs()`, `assertDatabaseHas()`, `assertDatabaseMissing()`, `assertDatabaseCount()`, `assertModelExists()`, `assertModelMissing()`, `assertSoftDeleted()`, `freezeTime()`, `travel()`, `withoutExceptionHandling()`, `mock()`/`partialMock()`, and so on.

   Example:
   ```php
   use function Pest\Laravel\assertDatabaseHas;
   use function Pest\Laravel\postJson;

   it('creates an order', function () {
       apiSignIn();

       postJson('/api/orders', ['name' => 'Test'])->assertCreated();

       assertDatabaseHas('orders', ['name' => 'Test']);
   });
   ```
   If a `Pest\Laravel` function exists for what you need, use it. Do not fall back to `$this->`.
5. **Use the existing helpers in `tests/Pest.php`** instead of creating users or authenticating by hand:
   - `signIn($user = null)`: web login as the given user, or a new factory user.
   - `apiSignIn($user = null)`: Sanctum login with all abilities.
   - `signInAsAdmin($user = null)`: web login as an admin (`UsersTypes::Admin`).
   - `apiSignInAsAdmin($user = null)`: Sanctum login as an admin.

   `tests/Pest.php` already extends `Tests\TestCase` and applies `RefreshDatabase` to all tests, so do not add `uses(...)` or `RefreshDatabase` again in test files. If you need a new shared helper, add it to `tests/Pest.php` in the same style, with a docblock.
6. Use model factories for data. Use fakes for external effects: `Queue::fake()`, `Event::fake()`, `Mail::fake()`, `Notification::fake()`, `Storage::fake()`, `Http::fake()`.
7. Name test files after the feature, e.g. `ExportOrdersCsvTest.php`, and keep them matching the snake_case doc name.
8. When you change an existing feature, update its tests and add tests for the new behaviour. Never delete or weaken a test to make it pass; fix the code or ask the user.
9. When fixing a bug, first add a failing test that reproduces it, then fix it.
10. Run the tests before finishing: the new ones with `php artisan test --filter=<Name>` (or `./vendor/bin/pest --filter=<Name>`), then the full suite to check nothing else broke. Do not report the task as done if any test fails.
11. List the test files in the feature doc's "Tests" section.
12. In your final summary, say which tests you added or changed and the result of the run.

=== .ai/filament_general_components rules ===

# Filament Development Guidelines

## 1. Purpose

This document defines the development standards for Filament resources in the NTA project.

Resources may be registered directly under `Dashboard/Resources` or organized inside a Filament cluster under `Dashboard/Clusters`.

Both structures must follow the same conventions for shared fields, forms, tables, pages, translations, validation, authorization, and data handling.

### Core principles

- Reuse existing general components instead of duplicating configuration.
- Follow the established resource directory and namespace conventions.
- Keep form schemas, table configuration, page lifecycle hooks, and resource registration separate.
- Use Arabic and English translations consistently.
- Preserve existing project conventions unless a deliberate improvement is justified.
- Inspect related resources, models, policies, and existing implementations before changing behavior.

## 2. Project structure

### Standalone resources

```text
app/Filament/Dashboard/Resources/
└── StaticPages/
    ├── Pages/
    │   ├── CreateStaticPage.php
    │   ├── EditStaticPage.php
    │   └── ListStaticPages.php
    ├── RelationManagers/
    ├── Schemas/
    │   └── StaticPageForm.php
    ├── Tables/
    │   └── StaticPagesTable.php
    ├── Widgets/
    └── StaticPageResource.php
```

Use this structure for resources that are registered directly under the dashboard rather than inside a cluster.

### Clustered resources

```text
app/Filament/Dashboard/Clusters/
└── Location/
    └── Resources/
        └── Cities/
            ├── Pages/
            │   ├── CreateCity.php
            │   ├── EditCity.php
            │   └── ListCities.php
            ├── Schemas/
            │   └── CityForm.php
            ├── Tables/
            │   └── CitiesTable.php
            └── CityResource.php
```

Use this structure when a resource belongs to a logical Filament cluster, such as `LocationCluster`.

### Shared components

```text
app/Filament/GeneralFields/
├── GeneralCharacterCounterInput.php
├── GeneralCharacterCounterTextarea.php
├── GeneralCreatorSection.php
├── GeneralIsActive.php
├── GeneralRichEditor.php
└── TranslationSection.php
```

These components are shared across standalone and clustered resources. Never duplicate them inside individual resource directories merely because a resource belongs to a cluster.

## 3. Cluster and resource conventions

### 3.1 When to use a cluster

Use a cluster to group related resources into a meaningful navigation category.

Examples include:

- Location: countries, cities, and other geographical entities.
- Other domain groups: use the existing project clusters where applicable.

Do not create a new cluster solely to organize files. A cluster is also a Filament navigation and resource-registration concept.

### 3.2 Clustered resource namespaces

Every class must follow its actual directory and namespace.

For a city resource:

```php
namespace App\Filament\Dashboard\Clusters\Location\Resources\Cities;
```

For its form schema:

```php
namespace App\Filament\Dashboard\Clusters\Location\Resources\Cities\Schemas;
```

For its table:

```php
namespace App\Filament\Dashboard\Clusters\Location\Resources\Cities\Tables;
```

For its pages:

```php
namespace App\Filament\Dashboard\Clusters\Location\Resources\Cities\Pages;
```

Do not use standalone resource namespaces for clustered resources or vice versa.

### 3.3 Register the cluster

A clustered resource must declare its cluster class.

```php
use App\Filament\Dashboard\Clusters\Location\LocationCluster;

class CityResource extends Resource
{
    protected static ?string $model = City::class;

    protected static ?string $cluster = LocationCluster::class;
}
```

Follow the existing project's Filament version and property conventions.

A standalone resource should not be assigned to a cluster unless it is intentionally being moved into one.

### 3.4 Resource pages must reference the correct resource

Each page must point to its own resource class.

```php
class CreateCity extends CreateRecord
{
    protected static string $resource = CityResource::class;
}
```

Use the same convention for edit and list pages. Do not accidentally reference a similarly named resource in another directory.

### 3.5 Resource-to-cluster relationships

Before creating or moving a resource:

1. Check whether an appropriate cluster already exists.
2. Confirm that the resource belongs to that cluster conceptually.
3. Place the resource under the correct directory.
4. Update its namespace and all relevant imports.
5. Register the cluster on the resource.
6. Verify that its navigation, URLs, permissions, and pages still work.

Do not assume that moving a resource's PHP files alone is sufficient.

## 4. General components

Import shared components from `App\Filament\GeneralFields`.

```php
use App\Filament\GeneralFields\GeneralCharacterCounterInput;
use App\Filament\GeneralFields\GeneralCharacterCounterTextarea;
use App\Filament\GeneralFields\GeneralCreatorSection;
use App\Filament\GeneralFields\GeneralIsActive;
use App\Filament\GeneralFields\GeneralRichEditor;
use App\Filament\GeneralFields\TranslationSection;
```

These imports are the same for standalone and clustered resources.

### 4.1 GeneralCharacterCounterInput

Use for short text fields such as names, titles, and section headings.

```php
GeneralCharacterCounterInput::make('name')
    ->required();
```

Current defaults:

- Character-counter-enabled text input.
- Translated label and placeholder using `main.{field_name}`.
- Maximum length of 100 characters.

Pass the actual field name explicitly when it differs from `name`.

### 4.2 GeneralCharacterCounterTextarea

Use for multiline plain text.

```php
GeneralCharacterCounterTextarea::make('description')
    ->required();
```

Current defaults:

- Translated label and placeholder.
- Five rows.
- Maximum length of 1,000 characters.

Use a rich editor instead when formatted content is required.

### 4.3 GeneralIsActive

Use for the standard boolean active/inactive field.

```php
GeneralIsActive::make();
```

Current defaults:

- Field name: `is_active`.
- Translated label.
- Success and danger colors.
- Check and cross icons.
- Default value: `true`.

Use the shared toggle instead of duplicating its configuration. Confirm that its default matches the resource's business rules.

### 4.4 GeneralRichEditor

Use for formatted text and rich content.

```php
GeneralRichEditor::make('description')
    ->required();
```

Current defaults:

- Translated label and placeholder.
- Text-color toolbar support.
- Primary and secondary text colors.
- File attachments disabled.

Do not assume that disabling attachments makes rich-text HTML safe. Follow the application's content-sanitization and rendering rules.

### 4.5 TranslationSection

Use for multilingual fields.

```php
TranslationSection::make([
    GeneralCharacterCounterInput::make('name')
        ->required(),

    GeneralCharacterCounterTextarea::make('description'),
]);
```

The component wraps fields in `TranslatableTabs`.

Rules:

- Use it for translated content in both standalone and clustered resources.
- Use the actual field names, without manually adding locale suffixes unless the schema requires them.
- Verify that the model and plugin agree on the stored data structure.
- Test create, edit, and persistence for both Arabic and English.
- Handle legacy records separately when their format differs from the expected structure.

### 4.6 GeneralCreatorSection

Use for creator and timestamp metadata.

```php
GeneralCreatorSection::make();
```

It currently displays the creator's name, creation date, and update date, with a link to the user edit page when possible.

Rules:

- Reuse the shared section instead of rebuilding it in each resource.
- Ensure the model has the expected creator relationship and `creator_id`.
- Set trusted creator information on the server.
- Verify access to the linked user resource.
- Use it on edit/view operations as intended by the shared component.

Because this component currently links to the standalone `UserResource`, verify that this link remains valid and authorized when used by a clustered resource. Do not assume the linked resource must belong to the same cluster.

## 5. Choosing the right field

| Requirement | Preferred component |
|---|---|
| Short text | `GeneralCharacterCounterInput` |
| Multiline plain text | `GeneralCharacterCounterTextarea` |
| Formatted content | `GeneralRichEditor` |
| Translated content | `TranslationSection` |
| Active/inactive status | `GeneralIsActive` |
| Creator and timestamps | `GeneralCreatorSection` |
| Relationships and selections | Native Filament relationship fields or `Select` |
| Repeated items | `Repeater` |
| Multiple structured content types | `Builder` |
| File or image upload | Appropriate Filament upload component |

Use shared components when their existing behavior matches the requirement. A resource's location does not change the component-selection rules.

## 6. Form schemas

Place form configuration in a dedicated `Schemas` class.

Example for a standalone resource:

```php
namespace App\Filament\Dashboard\Resources\Examples\Schemas;
```

Example for a clustered resource:

```php
namespace App\Filament\Dashboard\Clusters\Location\Resources\Cities\Schemas;
```

Both should expose a configuration method following the established pattern:

```php
public static function configure(Schema $schema): Schema
{
    return $schema
        ->components([
            // Resource-specific form components.
        ]);
}
```

The resource delegates to its schema:

```php
public static function form(Schema $schema): Schema
{
    return CityForm::configure($schema);
}
```

Adjust the class name to match the resource.

### Form rules

1. Group related fields into meaningful sections.
2. Reuse general components.
3. Use translation keys for labels and headings.
4. Add validation appropriate to the actual data and business rules.
5. Use `columnSpanFull()` when a component should span the full available width.
6. Use `Repeater` for repeated items and `Builder` for different block types.
7. Keep complex business operations outside the schema configuration.
8. Remove unused imports and obsolete commented-out code.
9. Avoid copying fields from an unrelated resource simply because the layout looks similar.
10. All `Select::make()` if not a relation or searchable must have `->native(false)`
11. All Components should `->placeholder()` like the `->label()` only if the component have this method
12. On Big Forms use `Tabs` Component

### Filament partial rendering (Required)

- Always consider Filament's partial-rendering APIs when configuring reactive fields using `live()`.
- Prefer partial rendering over full-schema re-rendering whenever possible.
- Use `partiallyRenderAfterStateUpdated()` when only the current field needs to be re-rendered.
- Use `partiallyRenderComponentsAfterStateUpdated([...])` when specific dependent components need to be re-rendered.
- Use `skipRenderAfterStateUpdated()` when no server-side re-render is required.
- Choose the appropriate rendering strategy based on the field dependencies. Do not combine these methods blindly.
- Never default to a full form re-render when a targeted partial render is sufficient.
- Consult the documentation for the project's installed Filament version before using reactive or rendering APIs.

## 7. Resource classes

Keep resource classes focused on registration and resource-level configuration.

They should define the appropriate:

- Model.
- Navigation settings.
- Singular and plural labels.
- Form and table delegates.
- Search configuration.
- Relationship managers.
- Query customization.
- Resource page routes.
- Cluster registration, when applicable.

Example:

```php
public static function form(Schema $schema): Schema
{
    return CityForm::configure($schema);
}

public static function table(Table $table): Table
{
    return CitiesTable::configure($table);
}
```

Do not blindly copy model names, enum cases, relationship names, scopes, or route definitions from another resource.

## 8. Pages and record lifecycle

Keep create, edit, and list behavior in the appropriate page classes.

### Creating records

Use `mutateFormDataBeforeCreate()` for simple create-specific transformations.

```php
protected function mutateFormDataBeforeCreate(array $data): array
{
    $data['creator_id'] = auth()->id();

    return $data;
}
```

This pattern is appropriate for both `CreateCity` and `CreateStaticPage`, provided the relevant model uses `creator_id`.

### Editing records

Use `mutateFormDataBeforeSave()` for transformations required when saving existing records.

Use `mutateFormDataBeforeFill()` when the stored data must be normalized before populating the form.

Rules:

- Derive trusted audit fields on the server.
- Do not overwrite fields unnecessarily.
- Keep create-only behavior out of edit hooks unless required.
- Preserve compatibility with existing records.
- Keep resource-specific data transformations out of shared UI components.
- Move complex operations to appropriate services when reuse or testing warrants it.

## 9. Tables

Place table configuration in a dedicated `Tables` class.

Example namespaces:

```php
App\Filament\Dashboard\Resources\StaticPages\Tables
```

```php
App\Filament\Dashboard\Clusters\Location\Resources\Cities\Tables
```

Both follow the same table conventions.

```php
public static function configure(Table $table): Table
{
    return $table
        ->columns([
            // Resource-specific columns.
        ])
        ->filters([
            // Resource-specific filters.
        ])
        ->recordActions([
            // Record actions.
        ])
        ->toolbarActions([
            // Bulk actions.
        ]);
}
```

Rules:

- Use searchable columns when useful.
- Add sorting only when supported by the underlying query.
- Use boolean icon columns for standard boolean fields.
- Use `TernaryFilter` for boolean filtering.
- Use `TrashedFilter` when the model supports soft deletion and the resource exposes trashed records.
- Add record and bulk actions only when appropriate.
- Configure export actions and exporters where needed.
- Verify action permissions and record eligibility.
- Do not expose force deletion merely because another resource has it.

### Record eligibility and authorization

A resource can restrict bulk selection based on a record condition:

```php
->checkIfRecordIsSelectableUsing(
    fn (Model $record): bool => $record->type->isGeneral()
);
```

This is a resource-specific example from the static-pages implementation.

Hiding an action or preventing record selection is not sufficient authorization. Protect sensitive operations through the applicable policies, permissions, and server-side rules.

## 10. Relationship managers

Use a `RelationManager` when users need to manage related records within an owner's resource page.

Rules:

- Verify the relationship exists on the owner model.
- Use the actual relationship method name.
- Restrict visibility when the relationship only applies to certain owner records.
- Configure create, edit, delete, and bulk actions appropriately.
- Validate uploaded files, file types, sizes, disks, and media collections.
- Use the shared components where applicable.
- Keep relationship-specific behavior inside the relation manager.

A relationship manager does not need to be placed inside the owner's cluster to reuse the same general components.

## 11. Builder, repeater, and uploads

### Builder

Use `Builder` when a record can contain several types of structured content blocks.

- Give each block a stable, descriptive name.
- Define the schema for each block explicitly.
- Reuse translated fields where appropriate.
- Ensure frontend rendering supports each block type.
- Consider compatibility before changing stored block names or structure.

### Repeater

Use `Repeater` for multiple items with the same structure.

- Define item fields explicitly.
- Configure minimum and maximum items when needed.
- Use collapsed items for long forms.
- Enable reordering when display order matters.
- Validate nested data and verify persistence.

### File uploads

- Configure accepted file types and size limits.
- Specify the intended disk and directory.
- Use image-specific features only for image fields.
- Use Media Library collections when required by the model.
- Verify access controls, storage permissions, and cleanup behavior.
- Ensure backend validation agrees with the displayed helper text.

Do not treat a standard `FileUpload` and `SpatieMediaLibraryFileUpload` as interchangeable.

## 12. Translations and multilingual data

- Use translation keys for all user-facing text.
- Reuse the appropriate translation namespace.
- Add missing keys to the correct language files.
- Use `TranslationSection` for translated model content.
- Verify the stored structure, model casts, validation, and frontend rendering.
- Keep database identifiers stable across languages.
- Do not assume that a translated label makes the stored field multilingual.

Follow the project's established conventions for Arabic and English JSON-backed content.

## 13. Shared component maintenance

Before changing anything under `GeneralFields/`:

1. Inspect usages across standalone and clustered resources.
2. Determine whether the change should affect every resource.
3. Preserve the public `make()` API unless a deliberate migration is required.
4. Avoid putting cluster-specific business logic into shared fields.
5. Test create, edit, and persistence behavior.
6. Check translations, validation, and form-state hydration.
7. Update the guideline when shared behavior changes.

If a requirement is unique to one resource, configure the native component locally instead of unnecessarily expanding a shared abstraction.

## 14. Final review checklist

### Resource organization

- [ ] The resource belongs in the correct standalone directory or cluster.
- [ ] Namespaces and imports match the directory structure.
- [ ] Clustered resources register the correct cluster class.
- [ ] Pages reference the correct resource class.
- [ ] Navigation and routes work as expected.

### Forms and data

- [ ] General components have been reused where appropriate.
- [ ] Required fields and validation are correct.
- [ ] Arabic and English values save and restore correctly.
- [ ] Creator and audit fields are assigned safely.
- [ ] Builder and repeater data persist correctly.
- [ ] Uploads use the correct disk, path, collection, and restrictions.
- [ ] Existing records remain compatible with the form.

### Tables and operations

- [ ] Columns, filters, search, and sorting work.
- [ ] Record and bulk actions are appropriate.
- [ ] Delete, restore, and force-delete behavior is correct.
- [ ] Authorization is enforced on the server.
- [ ] Related resources and shared links remain accessible.
- [ ] Exporters and widgets work where applicable.

### Quality

- [ ] User-facing text uses translation keys.
- [ ] Unused imports and obsolete code are removed.
- [ ] No unnecessary abstractions or duplicated components were introduced.
- [ ] Relevant automated tests and manual create/edit checks pass.

## 15. Final rule

**Follow one consistent Filament standard across the entire project, regardless of whether a resource is standalone or clustered.**

The directory structure and cluster registration differ; the principles for shared components, form schemas, tables, page lifecycle, translations, validation, authorization, and maintainability remain the same.

=== .ai/filament_mobile_ux rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php vendor/bin/testbench route:list`). Use `php vendor/bin/testbench list` to discover available commands and `php vendor/bin/testbench [command] --help` to check parameters.
- Inspect routes with `php vendor/bin/testbench route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php vendor/bin/testbench config:show app.name`, `php vendor/bin/testbench config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php vendor/bin/testbench tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php vendor/bin/testbench tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

</laravel-boost-guidelines>
