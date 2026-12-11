# Plan: Persist Job Application Tags

**Date:** 2026-12-11
**Status:** Approved — ready for implementation
**Scope:** Service layer only (`app/Services/JobApplicationService.php`). No web form changes.

## Problem

The `tags` field is validated by `StoreJobApplication` / `UpdateJobApplication`, but
`JobApplicationService::create()` and `update()` never save it — validated tags are
silently dropped. The model relations (`JobApplication::tags()`, `User::tags()`), the
`Tag` model (with `Tag::namesFrom()`), the migrations, and validation-only tests all
already exist. This task closes the loop: **validated tags → persisted, per-user tags.**

## Design decisions (locked)

1. **Parsing:** `Tag::namesFrom(?string)` already splits on `,`, trims, lowercases,
   drops empties, and dedupes (first-occurrence order). Reuse it — do not re-implement.
2. **Persistence:** For each parsed name, `firstOrCreate(['name' => $name])` scoped
   through `$owner->tags()` so tags are unique **per user** (`tags` has a
   `unique(user_id, name)` index). Then `$application->tags()->sync($tagIds)`.
3. **Owner:** `create()` uses `$user`; `update()` uses `$application->user`
   (`job_applications.user_id` is non-nullable and always resolves).
4. **Do NOT add `tags` to `JobApplication::$fillable`.** `tags` is not a column — it's
   a relation. Pull it out of validated data with `unset($data['tags'])` before
   mass assignment so it can never be mistaken for a fillable attribute.
5. **Update semantics — sync only when the `tags` key is present.** The web edit form
   has no tags input and never submits `tags`; `Validator::validated()` excludes absent
   keys (framework `Validator.php:698`). So:
   - `array_key_exists('tags', $data)` **false** → leave existing tags untouched.
   - key present with `''` or `null` → `sync([])` detaches all (intentional clear).
   - key present with values → sync replaces the set.
   `sync()` detaches orphans but never deletes tag rows (no `delete()` anywhere).
6. **Transaction:** wrap application write + tag sync in `DB::transaction(...)` so a
   failure partway through can't leave an application with a half-written tag set.
7. **Static analysis:** Larastan level 5, no baseline. `$data['tags']` is `mixed`; narrow
   with `is_string(...) ? ... : null` before passing to `Tag::namesFrom(?string)`.

## Files touched

| File | Change |
| --- | --- |
| `app/Services/JobApplicationService.php` | Transaction + tag sync in `create()`/`update()`; private `syncTags()` helper. |
| `tests/Feature/JobApplicationTest.php` | 4 new persistence tests (web). |
| `tests/Feature/Api/JobApplicationApiTest.php` | 2 new persistence tests (API). |

## Tasks (TDD — red, then green)

### Task 1 — Red: write failing persistence tests

**Web (`tests/Feature/JobApplicationTest.php`), near existing tag tests (~line 124):**

1. `it('persists normalized tags when storing', ...)`
   - POST `applications.store` with `'tags' => 'Laravel, remote, laravel'`.
   - Assert redirect + `$application->tags->pluck('name')->all()` === `['laravel','remote']`
     (relation is `orderBy('name')`).
   - `assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'laravel'])` and `'remote'`.
   - `assertDatabaseHas('job_application_tag', ['job_application_id' => $application->id, 'tag_id' => <laravel id>])`.

2. `it('replaces tags when updating with a tags value', ...)`
   - Create application with `['php']`, `['laravel','remote']` via factory + `tags()->attach` (or create through store).
   - PUT `applications.update` with `'tags' => 'remote, golang'`.
   - Assert tags are now `['golang','remote']` and `php` is detached (no pivot row).

3. `it('leaves tags untouched when the update omits tags', ...)`
   - Create application with `['php']`.
   - PUT `applications.update` **without** a `tags` key (only `role_title`/`status`).
   - Assert tags still `['php']` (guards the web edit form not wiping tags).

4. `it('clears tags when updating with an empty tags string', ...)`
   - Create application with `['php']`.
   - PUT `applications.update` with `'tags' => ''`.
   - Assert `tags()` is empty and the pivot row is gone; tag row still exists (detached, not deleted).

**API (`tests/Feature/Api/JobApplicationApiTest.php`), near existing API tag tests (~line 183):**

5. `it('persists tags when storing through the api', ...)`
   - `postJson(route('api.v1.applications.store'), [... 'tags' => 'laravel, remote'])` → `assertCreated()`.
   - Resource does not expose tags, so assert via DB:
     `assertDatabaseHas('tags', [...])` + pivot `assertDatabaseHas('job_application_tag', [...])`.

6. `it('replaces tags when updating through the api', ...)`
   - Create application with a tag; `putJson(route('api.v1.applications.update', $application), [... 'tags' => 'golang'])` → `assertOk()`.
   - Assert via DB that the new tag is attached and the old one is not.

**Run:** `php artisan test --compact tests/Feature/JobApplicationTest.php tests/Feature/Api/JobApplicationApiTest.php`
→ Expect the 6 new tests to **FAIL** (tags currently dropped). Confirm before implementing.

### Task 2 — Green: implement service persistence

Edit `app/Services/JobApplicationService.php`:

- `create(User $user, array $data): JobApplication`
  - Wrap in `DB::transaction`:
    - `$tags = $data['tags'] ?? null;` then `unset($data['tags']);`
    - `$application = JobApplication::create($data);` (with `user_id` as currently done)
    - `$this->syncTags($application, $user, $tags);`
    - `return $application;`
- `update(JobApplication $application, array $data): JobApplication`
  - Wrap in `DB::transaction`:
    - `$tags = null; $hasTags = array_key_exists('tags', $data);`
      `if ($hasTags) { $tags = $data['tags']; unset($data['tags']); }`
    - `$application->update($data);`
    - `if ($hasTags) { $this->syncTags($application, $application->user, $tags); }`
    - `return $application;`
- Private helper:
  ```php
  private function syncTags(JobApplication $application, User $owner, mixed $tags): void
  {
      $names = Tag::namesFrom(is_string($tags) ? $tags : null);

      $ids = [];
      foreach ($names as $name) {
          $ids[] = $owner->tags()->firstOrCreate(['name' => $name])->id;
      }

      $application->tags()->sync($ids);
  }
  ```
- Add `use App\Models\Tag;` and `use Illuminate\Support\Facades\DB;` as needed.
- Preserve existing behavior: user scoping/authorization, return type, and the
  application write that already happens. Only add the transaction + tag sync.

**Run:** the 6 tests → now **PASS**.

### Task 3 — Verify & finalize

1. `php artisan test --compact` (full suite; expect all green, no regressions).
2. `vendor/bin/pint --dirty --format agent` (fix formatting on changed files).
3. `phpstan analyse --memory-limit=1G --no-progress` (level 5, no baseline — must be clean).
4. Confirm `git diff` only touches the service + the two test files (+ this plan doc).

## Out of scope

- Adding a tags input to `resources/views/applications/_form.blade.php`.
- Exposing tags on `JobApplicationResource`.
- Deleting orphaned tags (detach only, per decision 5).