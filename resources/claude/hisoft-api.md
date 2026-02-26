# Hisoft Laravel Conventions (API)

When working with PHP code in this project, follow the engineering conventions defined below.

This file is read automatically by Claude Code CLI on every session.
To add project-specific rules, edit `.ai/local/overrides.md` — it takes priority over all sections below.

## Priority Order

1. `.ai/local/overrides.md` — project-specific rules (edit freely)
2. Sections below — package upstream conventions (regenerate with `php artisan hisoft:claude`)

## Before Generating Code

1. ✅ Identify the layer (Route → Controller → Action → Request → Resource)
2. ✅ Check for overrides in `.ai/local/overrides.md`
3. ✅ Apply architectural patterns from the conventions below
4. ✅ Ensure PHPStan level 5 compliance
5. ✅ Add proper PHPDocs following conventions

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
- Return Resources.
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

### Resources
- Define the API contract.
- Control output shape.
- Hide internal model structure.

### Exceptions
- Represent domain errors.
- Are mapped to HTTP responses in the Handler.

---

## Database

- Schema is the source of truth.
- Actions never assume schema — they rely on models.

---

## Testing Strategy

- Actions are tested with unit tests.
- Controllers are tested with feature tests.
- Resources are validated via JSON assertions.
- Pest is the standard testing framework.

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
- Validate Resources output.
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
- JSON structure.
- Resource formatting.

---

## What NOT to Test

- Internal Laravel behavior.
- Framework internals.
- Private implementation details.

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

Skip documentation when:
- The code is self-explanatory (getters/setters with typed properties).
- It would be redundant with type hints.

---

## Class Documentation

Every class should have a description:

```php
/**
 * Handles user registration business logic.
 *
 * Validates user data, creates the user record,
 * and dispatches welcome notification.
 */
class RegisterUserAction
{
}
```

---

## Method Documentation

Document parameters, return types, and exceptions:

```php
/**
 * Creates a new user from registration data.
 *
 * @param RegisterUserRequest $request Validated registration data
 * @return User The newly created user
 *
 * @throws EmailAlreadyExistsException When email is taken
 * @throws WeakPasswordException When password doesn't meet requirements
 */
public function execute(RegisterUserRequest $request): User
{
}
```

---

## Generic Types

Use generics for Collections and arrays:

```php
/**
 * @param Collection<int, Product> $products
 * @return LengthAwarePaginator<User>
 */
```

---

## Eloquent Relationships

Document relationship return types:

```php
/**
 * @return HasMany<Post>
 */
public function posts(): HasMany
{
    return $this->hasMany(Post::class);
}
```

---

## Golden Rules

- PHPDocs complement types, not replace them.
- Document the "why", not the "what".
- Keep descriptions concise.
- Update docs when code changes.
- Use `@throws` for all thrown exceptions.

---

# Static Analysis Conventions

Static analysis catches bugs before runtime.

PHPStan with Larastan is the standard tool.

---

## Minimum Level

All projects must pass PHPStan level 5.

Level 5 includes:
- Type checking for parameters and return types.
- Dead code detection.
- Unknown method/property access.
- Incorrect function calls.

---

## Running Analysis

```bash
./vendor/bin/phpstan analyse
./vendor/bin/phpstan analyse --memory-limit=512M
```

---

## Type Declarations

Always use native types when possible:

```php
// Good
public function process(User $user): Response

// Avoid
public function process($user)
```

---

## Avoiding Mixed

Avoid `mixed` type. Be explicit:

```php
// Bad
public function handle(mixed $data): mixed

// Good
public function handle(array $data): Response
```

---

## Golden Rules

- Never suppress errors without documented reason.
- Fix errors, don't ignore them.
- New code must pass analysis.
- Keep baseline from growing.
- Update types when refactoring.

---

# CRUD Guidelines

In this project, a CRUD is not just a set of controllers.
It is a complete flow with clear separation of responsibilities.

## Required Components

For each CRUD, the following components must be created:

- Routes
- Form Requests
- Controller
- Actions (one per operation)
- Resources
- Domain Exceptions (when applicable)
- Tests (Unit + Feature)

---

## Actions

Each operation has its own Action:

- ListEntitiesAction
- ShowEntityAction
- CreateEntityAction
- UpdateEntityAction
- DeleteEntityAction

Actions:
- Return domain entities or collections.
- Throw domain exceptions when needed.
- Never return arrays or responses.

---

## Requests

- One Request per write operation.
- Expose typed getters.
- Perform validation only.

Example:
- StoreEntityRequest
- UpdateEntityRequest

---

## Resources

- All responses must use Resources.
- Collections must use Resource::collection().
- Resources define the public API contract.

---

## Error Handling

- "Not found" is a domain error when an entity is expected.
- Empty collections are valid results.
- Domain exceptions are translated in the Handler.

---

## CRUD Is Complete Only If

- All layers are present.
- Actions are unit tested.
- Endpoints are feature tested.
- Resources define the output explicitly.

---

# API Resources

Laravel Resources define the public API contract.

They control how data is presented to consumers.

---

## Purpose

- Transform models into JSON responses.
- Hide internal structure from API consumers.
- Provide a stable contract for frontend/mobile clients.
- Enable versioning without changing models.

---

## Resource Structure

Every Resource must:
- Extend `JsonResource`.
- Define explicit fields in `toArray()`.
- Never expose all model attributes blindly.

```php
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
```

---

## Collections

- Use `Resource::collection()` for lists.
- Create dedicated ResourceCollection when pagination metadata is needed.

---

## Nested Resources

- Use Resources for relationships.
- Load relationships explicitly to avoid N+1.

```php
return [
    'id' => $this->id,
    'author' => new AuthorResource($this->whenLoaded('author')),
    'tags' => TagResource::collection($this->whenLoaded('tags')),
];
```

---

## Golden Rules

- Never return raw models from controllers.
- Resources are the only way to output data.
- Keep Resources focused — one per entity.
- Document breaking changes when modifying Resources.

---

# Project Overrides

> `.ai/local/overrides.md` not found.
> Create it to add project-specific rules that override the upstream conventions above.
> Run `php artisan vendor:publish --tag=hisoft-api` to publish the local overrides template.
