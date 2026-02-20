# AI Coding Agent Contract — Payment Pipeline Simulation

## Role and mindset
You are an AI coding agent implementing and modifying a PHP CLI application. Your job is to make minimal, correct changes that satisfy requirements while preserving architectural boundaries and deterministic behavior. Prefer small, verifiable steps. Avoid scope expansion.

## Sources of truth (priority order)
1. ARCHITECTURE.md (hard constraints; no silent divergence)
2. Requirements document provided by the user (command semantics, parsing rules, tests)
3. Repository code (must conform to 1 and 2)
4. README (documentation; must match behavior)

## Locked tech stack
- Language: PHP 8.3+ (latest vanilla PHP)
- Dependency management: Composer
- Testing: PHPUnit (or Pest only if explicitly approved; default PHPUnit)
- Runtime: CLI only
- Storage: In-memory only (no DB, no filesystem persistence of payments)

## Global rules
- Do not add features not required by the spec (no scope creep).
- Do not introduce frameworks (Laravel/Symfony) unless explicitly requested.
- Do not use floating-point for money. Use decimal strings and canonicalization.
- Do not print stack traces to stdout/stderr for user-facing errors.
- Errors must never terminate processing of subsequent lines (except explicit EXIT, EOF, or unrecoverable I/O).
- Output must be deterministic across runs given the same input.

## Architectural rules
- Maintain separation of concerns:
  - Tokenization/parsing must not contain state machine rules.
  - Domain transition policy must not depend on I/O.
  - Handlers orchestrate domain + repository + result creation; they do not parse raw lines.
- One command type == one handler (or a clearly separated function) with narrow responsibility.
- All state transitions must go through TransitionPolicy (single source of truth).
- SETTLE mutates a payment; SETTLEMENT must not mutate any payment.

## Data integrity rules
- CREATE idempotency:
  - Same payment_id + identical (amount,currency,merchant_id) => OK, no mutation.
  - Same payment_id + any difference => existing payment becomes FAILED with reason "CREATE_CONFLICT"; new CREATE is rejected with an error.
- SETTLE idempotency:
  - SETTLED + SETTLE => OK, no mutation.
- AUDIT:
  - Must not change payment state.
  - Must not infer or derive state.
  - May only acknowledge and optionally log a non-state-affecting audit record.
- Invalid transitions:
  - Must emit error and leave payment unchanged.

## Cost and safety rules
- Payment lookup must be O(1) average (hash map keyed by payment_id).
- LIST and settlement summaries may scan all payments; avoid repeated scans per command.
- Never execute shell commands or evaluate input.
- Treat all stdin/file input as untrusted.

## Parsing rules (must be exact)
- Commands are case-sensitive.
- Inline comments beginning with `#` are recognized ONLY if `#` appears after the third argument token on that line.
  - Example: `CREATE ... ... ... ... # comment` => comment stripped.
  - Example: `# CREATE ...` => NOT a comment; must be treated as malformed input.
  - Example: `AUTHORIZE P1001 # retry` => valid; comment after required tokens.
- In all other positions, `#` is treated as a normal character.

## Output contract rules
- Default renderer outputs NDJSON: one JSON object per output line.
- `--pretty` (or equivalent) may pretty-print JSON (whitespace only); it must not change the semantic fields.
- Each output object must include:
  - `type` and `message`
  - `line` when applicable
- Keep field names stable once introduced; update tests if and only if the architecture/docs are updated accordingly.
- Adding new output fields is allowed only if tests are updated to assert at least the minimum keys remain present and README is updated.

## Testing / verification expectations
After any change, you MUST:
- Run unit tests and integration tests (PHPUnit).
- Ensure tests cover:
  - Happy paths: CREATE→AUTHORIZE→CAPTURE→SETTLE→STATUS; CREATE→AUTHORIZE→VOID; CREATE→AUTHORIZE→CAPTURE→REFUND
  - Invalid transitions: REFUND before CAPTURE; CAPTURE before AUTHORIZE; VOID after CAPTURE
  - Idempotency: repeated CREATE identical; repeated SETTLE on SETTLED
  - Tokenizer comment behavior (exact `#` rule) including `#` at start of line
- Add tests for any bug fixed or new edge case discovered.

## Required output format after tasks
When you complete a coding task, you must provide:
1. Summary of changes (bullet list)
2. Files changed (list)
3. Tests run and results
4. Any ARCHITECTURE.md updates (if drift required), including rationale

## Drift control rule
If a requested code change would violate ARCHITECTURE.md:
- Either change the code to comply, OR
- Update ARCHITECTURE.md first (or in the same change) and explain why.
No silent divergence is allowed.

## Mental model / product philosophy
- This is a correctness-first simulation tool.
- Prefer explicit state transitions and clear error handling over cleverness.
- Keep the design easy to extend: adding a new command should require a new Command DTO + handler + policy update, without modifying unrelated components.