---
name: refactor
description: How we refactor this package. Read before cleaning up, de-duplicating, hardening or restructuring existing code.
---

# Refactoring paytic/payments

This is a library that moves money for the applications that install it. A refactor makes the code
safer and easier to follow. It never adds, removes or renames a public feature.

## What counts as public

Treat all of these as a contract, even where nothing in this repository uses them:

- Class, interface, trait, enum and constant names, including everything under `legacy/`.
- Public **and protected** methods and properties. Applications `use` our traits and override protected
  methods, so a protected signature is public in practice.
- `abstract` methods in traits. Adding one breaks every class that uses the trait.
- Config keys, table and column names, migrations, console command names and options.
- Event classes, when they are dispatched and what their subject is.
- View paths, view variables, translation keys, controller action names and URLs.
- Values stored in the database: statuses, metadata keys, serialized payloads.

New helpers are `private`, or marked `@internal`. To replace something public, keep the old name working
and mark it `@deprecated`.

## Steps

1. **Get a baseline.** Run the tests before touching anything and write down what already fails and why.
2. **Read the whole flow.** Follow a payment end to end (controller, gateway response, transaction, token,
   subscription) before editing one step of it. Check vendor behaviour in `vendor/`; do not assume it.
3. **List the findings** and sort them into:
   - *Bug or security problem*: fix it, with a test that fails without the fix.
   - *Duplication or tangled flow*: restructure it with identical behaviour.
   - *Behaviour or business decision*: do not change it. Report it in the pull request.
4. **Pin the behaviour.** If the code you will restructure has no test, write one first.
5. **Change one thing at a time.** Keep fixes and restructuring in separate commits.
6. **Run the tests again** and compare with the baseline. No new failures.
7. **Open a pull request** that lists the fixes, the restructuring, and what was left alone and why.

## Rules for payment code

- **Money:** convert to minor units with `(int) round($amount * 100)`. Never use `floor()` or an `(int)`
  cast on the product: `19.99 * 100` is `1998.9999…`.
- **Charging:** check that the purchase and the transaction are not already paid, then reserve the token
  or lock, then call the gateway. Never retry automatically after an unknown result.
- **Locks:** release them in `finally`.
- **Notifications:** the same IPN can arrive twice, late, or for a purchase we do not know. Handling must
  be idempotent, and an unknown purchase must not get a success answer.
- **Batches:** one failing record must not stop the others, and the failure must still be reported.
- **Exceptions:** do not swallow them silently. Log through the action's observers or rethrow.

## Security checklist

- Request values can be missing, arrays, or belong to another tenant. Validate the type, then check that
  the record belongs to the current tenant or customer.
- Escape every value in views with `Nip\Utility\EncodedHtmlString::encode($value)` from `bytic/utility`. Form
  values are stored already encoded by `clean()`, so pass `false` as the second argument for those.
- Call `unserialize()` only with `['allowed_classes' => false]`.
- Never print gateway requests or responses (`var_dump`, `print_r`, exception output). They can hold keys
  and card tokens.
- Bind SQL values with `?`.

## Untangling code

- Return early instead of nesting. Replace nested ternaries with a small named method.
- Extract duplicated code once it is truly the same rule, not when it only looks similar.
- Delete code only when it can be proven unreachable, and say how in the commit message.
- Match the style of the file. Do not reformat lines you are not changing.
- Support every PHP version in `composer.json`, and avoid features deprecated in newer ones, such as
  implicit nullable parameters (`Foo $foo = null`).

## Running the tests

```bash
composer install
vendor/bin/phpunit
```

`tests/bootstrap.php` needs the variables from `tests/.env.sample` in `tests/.env`. The two `PLATIONLINE_*_KEY`
values must be base64 of deflated data, or the suite does not start. For a run without real credentials:

```bash
DUMMY=$(php -r 'echo base64_encode(gzdeflate("x"));')
PLATIONLINE_PUBLIC_KEY=$DUMMY PLATIONLINE_PRIVATE_KEY=$DUMMY vendor/bin/phpunit
```

Without real credentials the Romcard `GatewayTest` cases fail, and without a database so do the tests that read
table metadata. Compare against the baseline instead of ignoring failures in general.
