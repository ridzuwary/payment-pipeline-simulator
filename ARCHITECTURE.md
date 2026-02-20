# Payment Pipeline Simulation — Architecture

## System overview
This system is a single-process command-line application (PHP) that reads line-oriented commands from stdin and/or a file, applies a payment domain state machine, and emits deterministic, machine-parsable output. The application models payment lifecycle transitions, enforces idempotency rules, rejects invalid transitions, and continues processing after errors.

State is in-memory only for the duration of a single run. There is no persistence across runs.

## Problem statement
Build a production-quality internal CLI tool that simulates a simplified payment processing pipeline with explicit state transitions, robust parsing (including a specific inline comment rule), deterministic outputs, and meaningful tests.

## Non-goals
- No persistence across runs (no DB, no filesystem storage of payments).
- No concurrency/multi-process coordination.
- No networking/service APIs (CLI only).
- No real payment gateway integration.
- No partial-balance ledger accounting (refund may accept an amount but system does not track remaining refundable balance beyond storing metadata).

## Users and scale assumptions
- Primary users: engineers/reviewers running interactive sessions or processing command files.
- Input size: thousands of commands per run.
- Payments per run: up to tens of thousands (bounded by available memory).
- Performance target: O(1) average lookup per payment ID; no repeated full scans for core operations.

## High-level architecture

text```

[stdin/file]
|
v
LineReader -> LineTokenizer(comment rule) -> CommandParser -> Command DTO
|
v
CommandDispatcher (maps command name -> handler)
|
v
Handlers (Application Layer) -----> PaymentRepository (InMemory map)
|                                      |
v                                      v
Domain Model (Payment, Money, State, TransitionPolicy, ReviewDecider)
|
v
Renderer (NDJSON; optional pretty JSON)
|
v
stdout

```

### Architectural principles
- Parsing must be decoupled from domain rules.
- Domain rules must be centralized (transition policy + idempotency behavior).
- Application layer orchestrates domain + repository + rendering; it does not embed parsing rules.
- Output must be deterministic and stable.

## Core components and responsibilities

### Input
- **LineReader**
  - Reads commands from either a file argument or stdin (interactive).
  - Produces raw lines with line numbers for error reporting.
- **LineTokenizer**
  - Splits a line into tokens while applying the inline comment rule:
    - Treat `#` as comment delimiter ONLY if it appears after the third argument token on that line.
    - Otherwise `#` is a normal character.
  - Outputs an array of tokens (no comment content) or a tokenization error.
- **CommandParser**
  - Converts token arrays into typed Command DTOs:
    - CREATE, AUTHORIZE, CAPTURE, VOID, REFUND, SETTLE, SETTLEMENT, STATUS, LIST, AUDIT, EXIT
  - Validates command arity and basic argument formats (e.g., decimal string, currency format).
  - Does NOT validate state transitions (domain responsibility).

### Application
- **CommandDispatcher**
  - Pure mapping from command type to a handler.
  - No business logic.
- **Handlers** (one per command)
  - Orchestrate:
    - Load payment from repository (if applicable)
    - Invoke domain logic / transition policy
    - Persist updated payment back to repository
    - Return a structured Result for rendering
  - Must ensure:
    - Invalid domain transitions do not mutate stored state.
    - Idempotent commands return OK without changes.

### Domain
- **Payment (Aggregate)**
  - Fields (conceptual):
    - `paymentId` (string)
    - `money` (Money: amount+currency)
    - `merchantId` (string)
    - `state` (PaymentState enum)
    - `voidReasonCode` (nullable string)
    - `refundAmount` (nullable Money or string amount; metadata only)
    - `createdAtIndex` (monotonic integer for deterministic LIST ordering if needed)
    - `auditTrail[]` (optional: records of accepted commands; must not infer state)
  - All state changes happen via explicit methods that consult TransitionPolicy.
- **PaymentState (Enum)**
  - INITIATED, AUTHORIZED, PRE_SETTLEMENT_REVIEW, CAPTURED, SETTLED, VOIDED, REFUNDED, FAILED
- **Money (Value Object)**
  - Stores amount as decimal string with fixed scale and a currency code.
  - No floats.
  - Normalizes amounts for comparisons (e.g., canonical string).
- **TransitionPolicy**
  - Defines valid transitions and rejection reasons:
    - AUTHORIZE: INITIATED -> AUTHORIZED or PRE_SETTLEMENT_REVIEW (via ReviewDecider)
    - CAPTURE: AUTHORIZED|PRE_SETTLEMENT_REVIEW -> CAPTURED
    - VOID: INITIATED|AUTHORIZED -> VOIDED (optional reason_code stored)
    - REFUND: CAPTURED -> REFUNDED (optional amount stored)
    - SETTLE: CAPTURED -> SETTLED; SETTLED is idempotent
    - CREATE conflict rule: see Data integrity rules
  - Ensures rejected transitions have no side effects.
- **PreSettlementReviewDecider**
  - Deterministic, config-driven decision:
    - Route to PRE_SETTLEMENT_REVIEW if:
      - amount >= `REVIEW_AMOUNT_THRESHOLD` OR
      - merchantId is in `REVIEW_MERCHANTS`
    - Otherwise stay AUTHORIZED
  - Configurable without source edits.

### State management
- **PaymentRepository (Interface)**
  - `get(paymentId): ?Payment`
  - `save(payment: Payment): void`
  - `all(): iterable<Payment>` (for LIST and settlement summaries)
- **InMemoryPaymentRepository**
  - Backed by associative array keyed by payment ID.
  - Optional additional structure for deterministic ordering (e.g., insertion index).

### Output
- **Renderer**
  - Default: NDJSON (one JSON object per output line).
  - Pretty option: JSON pretty print controlled by CLI flag (pretty affects whitespace only, not semantics).
- **Result envelope (contract)**
  - Every emitted line is a JSON object with at minimum:
    - `type`: "ok" | "error" | "status" | "list" | "settlement" | "audit" | "exit"
    - `line`: input line number (when applicable)
    - `message`: human-readable summary (stable wording preferred)
    - Optional structured fields: `payment_id`, `state`, `amount`, `currency`, `merchant_id`, `reason`, etc.

## Data model (conceptual)
- Payment:
  - payment_id (string, unique within run)
  - amount (decimal string, canonicalized)
  - currency (3-letter uppercase string)
  - merchant_id (string)
  - state (enum)
  - void_reason_code (nullable string)
  - refund_amount (nullable decimal string; metadata)
  - audit_log (optional list of timestamps/commands; must not mutate state)

## Execution flows

### Main loop (file or stdin)
1. Read line with line number.
2. Tokenize with comment rule.
3. Parse into Command DTO or emit parse error result.
4. Dispatch to handler.
5. Handler loads payment(s), applies domain logic, saves if mutated.
6. Render Result as NDJSON (pretty optional).
7. Continue until EXIT command, EOF, or user interrupts (Ctrl-C).

### CREATE flow
- If payment_id not found:
  - Create Payment with INITIATED state.
  - Save and return ok.
- If payment exists and (amount,currency,merchant_id) exactly match:
  - Return ok (idempotent), no state change.
- If payment exists and any attribute differs:
  - Mark existing payment as FAILED with reason "CREATE_CONFLICT" (domain-visible metadata).
  - Save mutated existing payment.
  - Reject new CREATE with error result.

### AUTHORIZE flow
- Require INITIATED.
- Transition to AUTHORIZED or PRE_SETTLEMENT_REVIEW based on ReviewDecider.

### SETTLEMENT vs SETTLE
- SETTLE mutates one payment state CAPTURED->SETTLED (SETTLED is idempotent).
- SETTLEMENT(batch_id) records batch processing in-memory (optional) and may output a summary of currently SETTLED payments.
- SETTLEMENT must not mutate any payment state.

### AUDIT
- Always accepted syntactically.
- Must not change payment state or infer state.
- May emit fixed acknowledgement and optionally record an audit entry that does not affect state.

## Failure modes and safeguards
- Malformed input line:
  - Emit `type:error` with `reason: "PARSE_ERROR"` and continue.
- Unknown command:
  - Emit `type:error` with `reason: "UNKNOWN_COMMAND"` and continue.
- Invalid arguments:
  - Emit `type:error` with `reason: "INVALID_ARGUMENTS"` and continue.
- Invalid state transition:
  - Emit `type:error` with `reason: "INVALID_TRANSITION"` and continue.
  - Payment remains unchanged.
- Unexpected internal exception:
  - Catch at top-level boundary.
  - Emit `type:error` with `reason: "INTERNAL_ERROR"` and a generic message.
  - Do not print stack traces.
  - Continue if safe; if not safe (e.g., input stream failure), exit with non-zero code.

## Cost-control mechanisms
- In-memory hash map for payments (O(1) avg lookups).
- Avoid repeated full scans except where required (LIST, settlement summaries).
- Stable ordering should be achieved without sorting when possible (store insertion index).

## Security and compliance assumptions
- Local CLI tool; no secrets required by default.
- If config uses environment variables, do not log full environment values.
- Do not execute shell commands based on input.
- Treat all input as untrusted; never eval.

## MVP scope
Included:
- All commands and semantics as specified.
- In-memory repository.
- NDJSON output with `--pretty` option.
- Configurable review decider: threshold + merchant list.
- Tests covering specified happy paths, invalid transitions, idempotency, and tokenizer comment behavior.

Deferred (explicitly out of scope unless requested):
- Persistence across runs.
- Concurrency support.
- Metrics/exporters.
- Rich refund balance accounting.

## Open questions / risks
- Exact formatting contract for NDJSON fields: must be chosen and then kept stable (tests will lock it).
- Deterministic ordering for LIST: must be defined (recommend insertion order).
- Canonicalization rules for decimal amounts (scale, trailing zeros) must be consistent across parsing, equality, and printing.

