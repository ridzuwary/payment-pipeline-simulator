# Payment Pipeline Simulation CLI

A deterministic PHP CLI app that simulates payment state transitions in-memory and emits NDJSON.

## Requirements

- PHP 8.3+
- Composer

## Install

```bash
composer install
```

## Run

Interactive stdin:

```bash
composer app
```

File input:

```bash
php bin/payment-sim commands.txt
```

Pretty JSON output:

```bash
php bin/payment-sim --pretty commands.txt
```

Show help:

```bash
php bin/payment-sim --help
php bin/payment-sim -h
```

Usage:

```text
php bin/payment-sim [--pretty] [--help|-h] [file]
```

## Output contract

Each processed command emits one JSON object with at least:

- `type`
- `message`
- `line`

Default output is NDJSON (one JSON object per line). With `--pretty`, the same fields are emitted with pretty-print whitespace.

Stable minimum keys by output type:

- `error`: `type`, `line`, `reason`, `message`
- `status`: `type`, `line`, `message`, `payment_id`, `state`, `amount`, `currency`, `merchant_id`
- `list`: `type`, `line`, `message`, `items`, `count`
- `help`: `type`, `line`, `message`, `usage`, `commands`

## Supported commands

- `HELP`
- `CREATE <payment_id> <amount> <currency> <merchant_id>`
- `AUTHORIZE <payment_id>`
- `CAPTURE <payment_id>`
- `VOID <payment_id> [reason_code]`
- `REFUND <payment_id> [amount]`
- `SETTLE <payment_id>`
- `SETTLEMENT <batch_id>`
- `STATUS <payment_id>`
- `LIST`
- `AUDIT <payment_id>`
- `EXIT`

## Inline `#` comment rule

Tokenizer behavior is intentionally strict and deterministic:

- `#` is treated as an inline comment delimiter only when either:
  - the `#` occurs after the third whitespace-delimited token (including the command token), or
  - the `#` occurs after the minimum required tokens for the detected command.
- Otherwise `#` is a normal character.
- A leading `#` does **not** mark a comment line.

Examples:

- `CREATE P1001 10.00 MYR M01 # test` => comment stripped.
- `AUTHORIZE P1001 # retry` => comment stripped.
- `# CREATE P1002 10.00 MYR M01` => malformed command.

## PRE_SETTLEMENT_REVIEW decision rule

After `AUTHORIZE`, state is chosen by config:

- `PRE_SETTLEMENT_REVIEW` if `amount >= REVIEW_AMOUNT_THRESHOLD`, or
- `PRE_SETTLEMENT_REVIEW` if `merchant_id` is in `REVIEW_MERCHANTS`, or
- `AUTHORIZED` otherwise.

Environment variables:

- `REVIEW_AMOUNT_THRESHOLD` (default `1000.00`)
- `REVIEW_MERCHANTS` (comma-separated list, default empty)
- Currencies: any 3-letter code is accepted (no allowlist).

Money rules:

- Amounts must be positive decimal values (zero is rejected).
- Amounts are normalized to 2 decimal places.

## Determinism notes

- State is in-memory only for a single run.
- For identical input and environment, NDJSON output is deterministic.
- `LIST` returns payments in insertion order.
- Blank lines are treated as invalid input and emit one `error` line.

## Refund behavior

`REFUND <payment_id> [amount]` stores optional refund amount as metadata only. No ledger or remaining balance accounting is performed.

## Run tests

```bash
composer test
```
