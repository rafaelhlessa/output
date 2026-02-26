# Hisoft Laravel Conventions (Inertia)

When working with this Inertia project, follow the engineering conventions defined below.

This file is read automatically by Claude Code CLI on every session.
To add project-specific rules, edit `.ai/local/overrides.md` — it takes priority over all sections below.

## Priority Order

1. `.ai/local/overrides.md` — project-specific rules (edit freely)
2. Sections below — package upstream conventions (regenerate with `php artisan hisoft:claude`)

## Before Generating Code

1. ✅ Identify the layer (backend PHP or frontend Vue/React)
2. ✅ Check for overrides in `.ai/local/overrides.md`
3. ✅ Apply architectural patterns from the conventions below
4. ✅ Ensure PHPStan level 5 compliance for PHP
5. ✅ Add proper PHPDocs for PHP code
6. ✅ Use proper TypeScript typing for frontend code

**Never skip consulting the convention sections below.** They contain the detailed patterns, examples, and rules that must be followed.

---

# Engineering Conventions

These conventions define how Laravel projects are structured and how business
logic is implemented.

They are designed to ensure consistency, scalability, testability, and effective
AI-assisted development.

---

## Architectural Principles

- Controllers are thin.
- All business logic lives in Actions (Use Cases).
- Actions never return HTTP responses.
- Actions may throw domain exceptions.
- HTTP translation happens in the global Exception Handler.
- Requests validate and normalize input.
- Requests expose typed getters.
- All API responses use Laravel Resources.
- Models represent persistence, not behavior orchestration.
- Method names, database columns, tables, and variables are named in English.

---

## Layer Responsibilities

### Routes
- Define HTTP entry points.
- Do not contain logic.

### Controllers
- Receive Requests.
- Call Actions.
- Return Inertia responses.
- Never contain business rules.

### Requests
- Validate input.
- Normalize data.
- Expose typed getters.
- Do not contain business logic.

### DTOs and Value Objects (Recommendation)
- Recommended when the project already uses DTOs/VOs.
- If the project does not use DTOs, keep using Requests + typed getters.
- Consider introducing DTOs when:
  - input/output is complex,
  - data is reused across Actions,
  - or validation/transformation grows too much inside the Request.

### Actions (Use Cases)
- Contain business rules.
- Orchestrate models, services, and repositories.
- Return domain objects or collections.
- Throw domain exceptions when rules are violated.
- Do not know anything about HTTP.

### Exceptions
- Represent domain errors.
- Are mapped to HTTP responses in the Handler.

---

## Database

- Schema is the source of truth.
- Actions never assume schema — they rely on models.

---

## Golden Rules

- No business logic in Controllers.
- No HTTP concerns in Actions.
- Avoid plain arrays; use a defined contract.
- No silent failures — domain errors use exceptions.

---

# Exception Handling

Exceptions represent domain-level failures.

They are not implementation details.
They are part of the business language.

---

## Domain Exceptions

Domain exceptions:
- Extend from a base DomainException.
- Represent invalid states or missing entities.
- Are thrown inside Actions.

Examples:
- UserNotFoundException
- InvalidCpfException
- EntityAlreadyExistsException

---

## When to Throw Exceptions

Throw an exception when:
- A required entity does not exist.
- A business rule is violated.
- Continuing the flow would produce an invalid state.

Do NOT throw exceptions when:
- Returning empty collections.
- Handling optional data.

---

## HTTP Translation

- Actions never return HTTP responses.
- Controllers never catch domain exceptions.
- Exception mapping happens in the global Handler.

Example mapping:
- UserNotFoundException → 404
- BusinessRuleViolationException → 422

---

## Rule

If the system cannot continue correctly,
the Action must throw a domain exception.

---

# Testing Strategy

Testing is part of the architecture.

Tests validate behavior, not implementation details.

---

## Testing Layers

### Unit Tests
- Target Actions.
- Validate business rules.
- Assert exceptions.
- Use the database when needed.

### Feature Tests
- Target HTTP endpoints.
- Validate status codes.
- Validate Inertia responses.
- Validate validation errors.

---

## Tools

- Pest is the testing framework.
- RefreshDatabase is used by default.
- PostgreSQL is used in testing.

---

## What to Test

### Actions
- Successful execution.
- Domain rule violations.
- Exception throwing.

### Controllers / Endpoints
- HTTP status codes.
- Inertia component name.
- Props structure.

---

## Golden Rule

If business logic exists,
it must be covered by an Action test.

---

# PHPDoc Conventions

PHPDocs are essential for code understanding.

They help developers and AI assistants understand intent.

---

## When to Document

Always document:
- Public methods in classes.
- Complex private methods.
- Method parameters and return types.
- Thrown exceptions.
- Class purpose.

---

## Method Documentation

```php
/**
 * Creates a new user from registration data.
 *
 * @param RegisterUserRequest $request Validated registration data
 * @return User The newly created user
 *
 * @throws EmailAlreadyExistsException When email is taken
 */
public function execute(RegisterUserRequest $request): User
{
}
```

---

## Golden Rules

- PHPDocs complement types, not replace them.
- Document the "why", not the "what".
- Use `@throws` for all thrown exceptions.

---

# Static Analysis Conventions

PHPStan with Larastan is the standard tool.

All projects must pass PHPStan level 5.

---

## Running Analysis

```bash
./vendor/bin/phpstan analyse
./vendor/bin/phpstan analyse --memory-limit=512M
```

---

## Golden Rules

- Never suppress errors without documented reason.
- Fix errors, don't ignore them.
- New code must pass analysis.

---

# Inertia Pages Conventions

Pages are the entry points for Inertia applications.

They connect Laravel routes to frontend components.

---

## Directory Structure

```
resources/js/
  Pages/
    Auth/
      Login.vue
      Register.vue
    Users/
      Index.vue
      Show.vue
      Create.vue
      Edit.vue
    Dashboard.vue
```

---

## Naming Conventions

- Use PascalCase for page components.
- Mirror Laravel resource naming (Index, Show, Create, Edit).
- Group by domain/feature, not by action.

---

## Page Component Structure

```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

interface Props {
  users: App.Data.UserData[]
  filters: {
    search: string
  }
}

const props = defineProps<Props>()
</script>

<template>
  <Head title="Users" />

  <AuthenticatedLayout>
    <template #header>
      <h2>Users</h2>
    </template>

    <!-- Page content -->
  </AuthenticatedLayout>
</template>
```

---

## Controller to Page

```php
class UserController extends Controller
{
    public function index(ListUsersAction $action): Response
    {
        return Inertia::render('Users/Index', [
            'users' => UserData::collect($action->execute()),
            'filters' => request()->only(['search', 'status']),
        ]);
    }
}
```

---

## Golden Rules

- One page component per route.
- Pages receive data, components are reusable.
- Keep pages thin, extract logic to composables.
- Type all props from Laravel.
- Use layouts for shared UI.

---

# Inertia Forms Conventions

Forms connect frontend input to Laravel validation.

Use `useForm` for all form handling.

---

## Basic Form Usage

```vue
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

const form = useForm({
  name: '',
  email: '',
  password: '',
})

function submit() {
  form.post(route('users.store'), {
    onSuccess: () => form.reset(),
  })
}
</script>

<template>
  <form @submit.prevent="submit">
    <input v-model="form.name" type="text" />
    <span v-if="form.errors.name">{{ form.errors.name }}</span>

    <button type="submit" :disabled="form.processing">
      Create
    </button>
  </form>
</template>
```

---

## Form State

- `form.errors` — validation errors from Laravel
- `form.processing` — request in progress
- `form.isDirty` — form has unsaved changes
- `form.wasSuccessful` — last request succeeded

---

## HTTP Methods

```javascript
form.post(route('users.store'))
form.put(route('users.update', user.id))
form.patch(route('users.update', user.id))
form.delete(route('users.destroy', user.id))
```

---

## Typed Forms

```typescript
interface CreateUserForm {
  name: string
  email: string
  password: string
}

const form = useForm<CreateUserForm>({
  name: '',
  email: '',
  password: '',
})
```

---

## Golden Rules

- Always use `useForm` for form submissions.
- Disable submit button while `form.processing`.
- Show validation errors inline.
- Reset form on success when appropriate.
- Type form data in TypeScript.

---

# Inertia Props Conventions

Props are how Laravel sends data to pages.

---

## Basic Props

```php
return Inertia::render('Users/Show', [
    'user' => UserData::from($user),
    'canEdit' => $request->user()->can('update', $user),
]);
```

```vue
<script setup lang="ts">
interface Props {
  user: App.Data.UserData
  canEdit: boolean
}

const props = defineProps<Props>()
</script>
```

---

## Shared Data

```php
// app/Http/Middleware/HandleInertiaRequests.php
public function share(Request $request): array
{
    return array_merge(parent::share($request), [
        'auth' => [
            'user' => $request->user()
                ? UserData::from($request->user())
                : null,
        ],
        'flash' => [
            'success' => $request->session()->get('success'),
            'error' => $request->session()->get('error'),
        ],
    ]);
}
```

---

## Lazy Props

```php
return Inertia::render('Users/Show', [
    'user' => UserData::from($user),
    'activity' => Inertia::lazy(fn () =>
        ActivityData::collect($user->activity()->latest()->take(10)->get())
    ),
]);
```

---

## Golden Rules

- Use DTOs/Data objects for props.
- Lazy load expensive computations.
- Share only essential global data.
- Type all props in TypeScript.
- Use partial reloads for updates.

---

# Inertia Components Conventions

Components are reusable UI building blocks.

Pages use components, components don't know about pages.

---

## Component vs Page

**Pages:** receive props from Laravel, know about routes, define layout, one per route.

**Components:** receive props from parents, don't know about routes, reusable anywhere, many per page.

---

## Basic Component

```vue
<script setup lang="ts">
interface Props {
  label: string
  type?: 'button' | 'submit' | 'reset'
  variant?: 'primary' | 'secondary' | 'danger'
  disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  type: 'button',
  variant: 'primary',
  disabled: false,
})

const emit = defineEmits<{
  click: [event: MouseEvent]
}>()
</script>

<template>
  <button
    :type="props.type"
    :disabled="props.disabled"
    @click="emit('click', $event)"
  >
    <slot />
  </button>
</template>
```

---

## Events

```typescript
const emit = defineEmits<{
  close: []
  select: [id: number]
  update: [field: string, value: unknown]
}>()
```

---

## Composables

Extract reusable logic into `composables/`:

```typescript
// composables/useSearch.ts
export function useSearch(initialValue = '') {
  const search = ref(initialValue)

  const debouncedSearch = debounce((value: string) => {
    router.get(route(route().current()!), { search: value }, { preserveState: true })
  }, 300)

  return { search, updateSearch: (v: string) => { search.value = v; debouncedSearch(v) } }
}
```

---

## Golden Rules

- Components don't fetch data.
- Type all props and events.
- Use composables for shared logic.
- Keep components focused.
- Prefer composition over inheritance.

---

# Project Overrides

> `.ai/local/overrides.md` not found.
> Create it to add project-specific rules that override the upstream conventions above.
> Run `php artisan vendor:publish --tag=hisoft-inertia` to publish the local overrides template.
