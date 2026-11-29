# Session 13 — Review Center (REVISED)

> The most important screen: where the customer sees the value. Builds on the
> Session 11 logic (line decisions, observer, bulk approve). Revised from the old
> plan so that (1) approval no longer claims to "add stock", (2) each flagged line
> shows its **evidence**, (3) item confirmation happens **before** price, (4) every
> decision carries a **reason** into `invoice_events`, and (5) actions are
> **role-based**. These changes map directly to Dr. Qasem's feedback: documented
> decisions, a clear audit trail, and "higher price ≠ fraud → needs review".

---

## Prerequisite

Session 11 Parts A + B must be done: `InvoiceLineObserver`, the `confirmMatch` →
re-validate fix, reason-logged approve/hold/reject, and `approve-all-matched`.
This session is the UI over those services. **No business logic in the page or
controller** — call the services.

---

## Prompt — Review Center

```
Read CLAUDE.md. Inertia page, RTL Arabic. This is where the customer sees value.
All actions call existing Session 11 services; the page holds NO business logic.
ui should be modern , clean , human , and professional
use /impeccable
TASK: Invoices/Review.tsx — split view.

LEFT (40%): invoice image with zoom/pan (the original evidence).

RIGHT (60%):
  Header: vendor, invoice#, date.
    - If total overcharge > 0: BIG badge "Needs Review: ₪X over contract" (amber,
      loudest element). NOT the word "fraud".
    - If all prices match: green "All prices match".
    - "Approve All Matched" button (finance/procurement only; disabled otherwise).
  Lines table — each row:
    - number + raw_item_text (as the vendor wrote it)
    - matched item:
        confirmed  -> item name
        unconfirmed (review_needed/not_found) -> inline searchable dropdown;
          selecting calls confirm-match (saves alias AND re-runs price validation).
          The row CANNOT be approved until the item is confirmed.
    - qty + UOM (show the base-UOM conversion inline, e.g. "60 carton = 720 bottle")
    - Billed | Contract:
        price_mismatch -> RED "₪19.50 -> ₪18.00 (+₪1.50)" at 1.2x font
        matched        -> green
        no_contract    -> billed + "No contract"
    - status badge
    - [Approve] [Hold] [Reject] (optimistic update + toast)
        * exception lines (price_mismatch/no_contract) require a reason -> open a
          small reason input before confirming; reason is sent to the service and
          stored in invoice_events.
        * buttons disabled for users without finance/procurement role.

  EVIDENCE panel (expand on a flagged row): contract id + validity dates, the tier
  hit (min_qty -> agreed_price), the UOM factor used, and the match method +
  confidence. This is the "documented decision" the supervisor asked for.

Keyboard shortcuts: A approve, H hold, R reject, J/K next/prev line, ? hints.
(A/H/R on an exception line focuses the reason input instead of firing blind.)

After all lines resolved: "All Done" summary —
  "X approved for payment / Y held / Z rejected".
  Do NOT say "stock added" — stock comes from the separate warehouse receiving
  step. Instead show receiving status per line (not_received/partial/complete)
  and a link to the Receive-goods screen + a link to inventory.

Variance is the visually loudest element on the screen.
```

**Accept:**

- a reviewer confirms an unmatched item → price re-validates automatically
- an exception line cannot be approved without a reason (stored in events)
- approve/hold/reject respect roles
- summary says "approved for payment", never "stock added"
- the evidence panel shows contract, tier, UOM factor, and match confidence
- a 10-line invoice's matched lines approve in under 60s

```bash

```

---

## The reviewer's path (per line)

```
1. Item known?   no  -> confirm item (dropdown) -> alias saved -> price re-validates
                 yes -> continue
2. Price result? matched     -> Approve (one click, or bulk)
                 mismatch     -> see evidence -> Approve w/ reason | Hold | Reject
                 no_contract  -> Approve as spot-buy w/ reason | Hold
3. Decision logged (actor + reason + from/to status) in invoice_events.
4. Observer re-derives the invoice status.
```

Receiving (warehouse) and payment happen **after** this screen, not on it.

---

## Why this screen wins the defense

- **Checker ≠ decider:** the system flags, the human decides — visibly.
- **Documented decisions:** every approve/hold/reject has a reason in the audit log.
- **Evidence, not a verdict:** the reviewer sees contract + tier + conversion, so
  the decision is defensible (not "the AI said so").
- **Needs review, not fraud:** the language matches the supervisor's point that a
  higher-than-contract price is a review item, not an accusation.
- **It learns:** each confirmed item becomes an alias, so the queue shrinks over
  time — a concrete answer to "what makes this smart?"
