# PHPStan Static Analysis Skill

**Skill Type**: opencode-project  
**Version**: 1.0.0  
**Last Updated**: 2026-01-30

## Activation Triggers

This skill MUST activate when:

- User requests to create a Git commit (any mention of "commit", "提交", "推送", "push")
- User explicitly asks for code quality check ("檢查程式碼", "check code quality", "run phpstan")
- After completing significant PHP file modifications (3+ files or 100+ lines changed)
- User mentions "static analysis", "type checking", "phpstan", "larastan"

## Skill Scope

This skill provides:

1. **PHPStan static analysis execution** for Laravel projects
2. **Integration with Laravel Pint** (code formatter)
3. **Error detection and correction guidance**
4. **Baseline management** for gradual improvement
5. **Pre-commit quality gate** enforcement

---

## Project Configuration

### Main Project (`/home/cptw/aitehub`)

- **Tool**: Larastan v3.6 (PHPStan for Laravel)
- **Level**: 8 (Maximum strictness)
- **Config**: `phpstan.neon`
- **Baseline**: `phpstan-baseline.neon` (currently empty - excellent!)
- **Paths**: `app/` directory
- **Parallel**: Enabled (auto-detect CPU cores)

### epub-reader Package (`/home/cptw/aitehub/epub-reader`)

- **Tool**: PHPStan (standalone)
- **Level**: 8
- **Config**: `epub-reader/.github/workflows/phpstan.yml` + `phpstan.neon.dist`
- **Paths**: `src/`, `config/`, `database/`
- **GitHub Actions**: Automated on PHP file changes

---

## Execution Order (MANDATORY)

When user requests a commit, you MUST follow this exact sequence:

```
1. Laravel Pint (Code Formatter)
   ↓
2. PHPStan (Static Analysis)
   ↓
3. Pest Tests (if applicable)
   ↓
4. Git Commit
```

**NEVER skip step 2 (PHPStan) when committing PHP files.**

---

## Command Reference

### Main Project Analysis

#### Analyze Specific Files (Recommended)

```bash
# Analyze only the files you modified
vendor/bin/phpstan analyse app/Path/To/YourFile.php --level=8

# Analyze multiple files
vendor/bin/phpstan analyse app/Services/ app/Models/User.php --level=8

# Analyze with memory limit (for large files)
vendor/bin/phpstan analyse app/Services/ --level=8 --memory-limit=1G
```

#### Full Project Analysis (Use Sparingly)

```bash
# Analyze entire app/ directory
vendor/bin/phpstan analyse --memory-limit=2G

# This can take 30-60 seconds on large projects
# Only use when specifically requested or after major refactoring
```

#### Baseline Management

```bash
# Generate baseline (record current errors to ignore)
vendor/bin/phpstan analyse --generate-baseline

# This creates/updates phpstan-baseline.neon
# Use when inheriting legacy code with many existing errors
```

### epub-reader Package Analysis

```bash
# Change to package directory
cd epub-reader

# Use composer scripts (preferred)
composer analyse              # Run PHPStan analysis
composer baseline             # Generate baseline
composer format               # Run Pint formatter
composer format-check         # Check format without fixing

# Or direct command
vendor/bin/phpstan analyse --memory-limit=2G
```

---

## Integration with Pint

**ALWAYS run Pint BEFORE PHPStan:**

```bash
# Step 1: Format code
vendor/bin/pint --dirty

# Step 2: Analyze code
vendor/bin/phpstan analyse app/YourFile.php --level=8
```

**Why this order?**

- Pint fixes formatting issues (spacing, line length, etc.)
- PHPStan focuses on type safety and logic errors
- Running Pint first reduces noise in PHPStan output

---

## Error Handling Strategy

### When PHPStan Reports Errors

#### 1. Categorize Errors

PHPStan errors fall into these categories:

**Type A: Missing Type Hints** (MUST FIX)

```php
// ❌ Before
public function process($data)
{
    return $data->value;
}

// ✅ After
public function process(object $data): mixed
{
    return $data->value;
}
```

**Type B: Undefined Properties** (MUST FIX)

```php
// ❌ Before
class User extends Model
{
    // PHPStan: Property User::$subscription not found
}

// ✅ Fix 1: Add @property PHPDoc
/**
 * @property-read Subscription|null $subscription
 */
class User extends Model
{
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }
}

// ✅ Fix 2: Use accessor (Laravel 11+)
use Illuminate\Database\Eloquent\Casts\Attribute;

protected function subscription(): Attribute
{
    return Attribute::make(
        get: fn () => $this->hasOne(Subscription::class)->first(),
    );
}
```

**Type C: Mixed Types** (SHOULD FIX)

```php
// ❌ Before
public function getData()
{
    return Cache::get('key');  // Returns mixed
}

// ✅ After
public function getData(): ?array
{
    /** @var array|null $data */
    $data = Cache::get('key');
    return $data;
}
```

**Type D: Overly Strict Checks** (BASELINE IF NEEDED)

```php
// Sometimes PHPStan is too strict for Laravel magic
// Example: Dynamic properties from macros, facades, etc.
// → Add to baseline if fixing breaks Laravel conventions
```

#### 2. Fixing Workflow

```bash
# 1. Run PHPStan on your changes
vendor/bin/phpstan analyse app/Services/NewService.php --level=8

# 2. If errors found:
#    - Read error messages carefully
#    - Fix Type A and B errors (required)
#    - Fix Type C errors (recommended)
#    - For Type D, consider baseline

# 3. Re-run after fixes
vendor/bin/phpstan analyse app/Services/NewService.php --level=8

# 4. Repeat until clean
```

#### 3. When to Use Baseline

**Use baseline when:**

- Inheriting legacy code with 100+ errors
- PHPStan conflicts with Laravel magic (rare)
- Error is a false positive (very rare at Level 8)

**DO NOT use baseline to:**

- Skip fixing your own new code
- Avoid learning proper type safety
- Hide real bugs

```bash
# Generate baseline (records current errors)
vendor/bin/phpstan analyse --generate-baseline

# This updates phpstan-baseline.neon
# New code must still pass PHPStan checks
```

---

## Common PHPStan Errors & Solutions

### Error: "Parameter #1 $user of method expects User, mixed given"

**Cause**: Method expects specific type but receives mixed

**Solution**: Add type hint or assert type

```php
// ❌ Before
public function updateUser($user)
{
    $this->service->update($user);  // $user is mixed
}

// ✅ After
public function updateUser(User $user): void
{
    $this->service->update($user);
}
```

### Error: "Method returns void but should return Model"

**Cause**: Return type mismatch

**Solution**: Fix return type

```php
// ❌ Before
public function createUser(array $data): void
{
    return User::create($data);  // Actually returns User
}

// ✅ After
public function createUser(array $data): User
{
    return User::create($data);
}
```

### Error: "Property Model::$fillable type has no value type specified"

**Cause**: Array property without type specification

**Solution**: Add PHPDoc

```php
// ❌ Before
protected $fillable = ['name', 'email'];

// ✅ After
/** @var array<int, string> */
protected $fillable = ['name', 'email'];
```

### Error: "Call to an undefined method Builder::yourScope()"

**Cause**: Query scopes not recognized

**Solution**: Add @method PHPDoc

```php
/**
 * @method static Builder active()
 * @method static Builder whereRole(string $role)
 */
class User extends Model
{
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
```

---

## Pre-Commit Checklist

When user requests a Git commit, execute this checklist:

### Step 1: Identify Changed PHP Files

```bash
# List modified PHP files
git status --short | grep "\.php$"

# Example output:
#  M app/Services/EbookService.php
#  M app/Models/Product.php
# ?? app/Console/Commands/NewCommand.php
```

### Step 2: Run Pint on Changed Files

```bash
# Format only modified files (fast)
vendor/bin/pint --dirty

# Verify formatting passed
# Pint will auto-fix issues
```

### Step 3: Run PHPStan on Changed Files

```bash
# Analyze each modified file
vendor/bin/phpstan analyse \
  app/Services/EbookService.php \
  app/Models/Product.php \
  app/Console/Commands/NewCommand.php \
  --level=8

# Expected output if clean:
# [OK] No errors
```

### Step 4: Handle Errors (if any)

**If PHPStan reports errors:**

1. **DO NOT proceed with commit**
2. **Fix errors** using guidance above
3. **Re-run PHPStan** until clean
4. **Re-run Pint** (in case fixes affected formatting)
5. **Proceed to commit**

**If errors cannot be fixed immediately:**

1. **Inform user** about the errors
2. **Offer solutions**:
   - Fix errors now (recommended)
   - Add to baseline (if justified)
   - Skip commit and fix later (least preferred)
3. **Wait for user decision**

### Step 5: Proceed to Commit (if clean)

```bash
# All checks passed - safe to commit
git add .
git commit -m "feat: your commit message"
```

---

## Performance Optimization

### Analyze Only Changed Files

**DO** (Fast - 1-5 seconds):

```bash
vendor/bin/phpstan analyse app/Services/NewService.php --level=8
```

**DON'T** (Slow - 30-60 seconds):

```bash
vendor/bin/phpstan analyse --memory-limit=2G
```

### Use Parallel Processing

PHPStan automatically uses all CPU cores when `parallel.maximumNumberOfProcesses: 0` is set in `phpstan.neon`.

**Current config**: ✅ Enabled in main project

### Cache Results

PHPStan caches results in `build/phpstan/` (configurable).

**DO NOT** clear cache unless:

- Config changed
- Upgrading PHPStan version
- Experiencing stale results

---

## Reporting to User

### When Analysis Passes

**Concise format:**

```
✅ PHPStan analysis passed (Level 8)
   Analyzed: app/Services/EbookService.php, app/Models/Product.php
   Errors: 0
```

### When Errors Found

**Detailed format:**

```
❌ PHPStan found 3 error(s) in 2 file(s):

app/Services/EbookService.php:
  Line 42: Parameter #1 $user expects User, mixed given
  Line 58: Method process() has no return type specified

app/Models/Product.php:
  Line 15: Property Product::$ebook not found

Recommended fixes:
1. app/Services/EbookService.php:42 - Add type hint: function process(User $user)
2. app/Services/EbookService.php:58 - Add return type: function process(): void
3. app/Models/Product.php:15 - Add @property PHPDoc or define relationship

Run: vendor/bin/phpstan analyse <file> --level=8
After fixing, re-run analysis before committing.
```

---

## Integration with Git-Master Skill

When both skills are active:

**Git-Master handles**:

- Commit message generation
- Atomic commits
- Rebase/squash operations

**PHPStan-Check handles**:

- Code quality verification
- Type safety enforcement
- Pre-commit validation

**Collaboration flow**:

```
User: "請幫我 commit"

1. Git-Master: Analyzes changes, drafts commit message
2. PHPStan-Check: Runs quality checks (Pint + PHPStan)
3. If checks pass → Git-Master: Creates commit
4. If checks fail → PHPStan-Check: Reports errors, waits for fixes
```

---

## Skill Activation Examples

### Example 1: Simple Commit Request

**User**: "請幫我 commit 剛剛的修改"

**Skill Actions**:

1. ✅ Identify changed files: `git status --short | grep "\.php$"`
2. ✅ Run Pint: `vendor/bin/pint --dirty`
3. ✅ Run PHPStan: `vendor/bin/phpstan analyse <files> --level=8`
4. ✅ If clean → Proceed to commit
5. ❌ If errors → Report and wait

### Example 2: Explicit Quality Check

**User**: "檢查一下程式碼品質"

**Skill Actions**:

1. ✅ Run full analysis: `vendor/bin/phpstan analyse --memory-limit=2G`
2. ✅ Report results
3. ✅ Offer to fix errors if found

### Example 3: Package Development

**User**: "我在 epub-reader 裡新增了 Service，幫我檢查"

**Skill Actions**:

1. ✅ Change directory: `cd epub-reader`
2. ✅ Run package analysis: `composer analyse`
3. ✅ Report results

---

## Error Prevention Best Practices

### Always Add Type Hints

```php
// ✅ Good
public function process(User $user, array $data): bool
{
    return $user->update($data);
}

// ❌ Bad
public function process($user, $data)
{
    return $user->update($data);
}
```

### Use PHPDoc for Complex Types

```php
/**
 * @param array<string, mixed> $config
 * @return Collection<int, User>
 */
public function getUsers(array $config): Collection
{
    return User::query()
        ->where($config)
        ->get();
}
```

### Avoid Mixed Types

```php
// ✅ Good
public function getValue(): ?string
{
    return Cache::get('key');
}

// ❌ Bad (returns mixed)
public function getValue()
{
    return Cache::get('key');
}
```

### Document Laravel Magic

```php
/**
 * @property-read string $full_name
 * @property-read Collection<int, Order> $orders
 * @method static Builder active()
 */
class User extends Model
{
    // PHPStan now understands these
}
```

---

## Troubleshooting

### "Class not found" Errors

**Cause**: PHPStan can't resolve autoloading

**Solution**:

```bash
# Regenerate autoloader
composer dump-autoload

# Re-run analysis
vendor/bin/phpstan analyse
```

### Out of Memory Errors

**Cause**: Large codebase, insufficient memory

**Solution**:

```bash
# Increase memory limit
vendor/bin/phpstan analyse --memory-limit=4G

# Or analyze smaller chunks
vendor/bin/phpstan analyse app/Services/ --memory-limit=1G
vendor/bin/phpstan analyse app/Models/ --memory-limit=1G
```

### False Positives

**Cause**: PHPStan doesn't understand Laravel magic

**Solution**:

1. Check if using latest Larastan version
2. Add PHPDoc annotations
3. If persistent, add to baseline

---

## Version Compatibility

### Main Project

- PHP: 8.4
- Larastan: 3.6
- PHPStan Level: 8

### epub-reader Package

- PHP: 8.2+
- PHPStan: Latest
- PHPStan Level: 8

**Both configurations use Level 8** - the highest strictness level.  
**DO NOT lower the level** without explicit user permission.

---

## Summary

This skill ensures:

1. ✅ **Every commit** is type-safe (Level 8)
2. ✅ **Code formatting** is consistent (Pint)
3. ✅ **Type hints** are complete
4. ✅ **Laravel magic** is documented
5. ✅ **Technical debt** is minimized

**Key Philosophy**: "Prevention is better than cure"  
**Result**: Fewer bugs, better IDE support, easier refactoring

---

**Skill Activation Reminder**:  
Whenever user mentions "commit", "提交", "推送", "check code", or "程式碼品質",  
this skill should activate and enforce the quality gate.

**No exceptions** - quality first, always.
