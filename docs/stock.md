# Stock (KAN-500, with KAN-528 to KAN-530)

The stock of our own stores: levels, the ledger, adjustments, stock counts and low stock. Code: `app/Modules/Inventory`. One piece = one pack of a pack size. Suppliers, purchase orders, goods receipts and batches (KAN-501) are in [purchasing.md](purchasing.md). Stock of vendors (KAN-502) uses the same ledger: [vendor-stock.md](vendor-stock.md). Orders, the shop and "Notify me" (KAN-503): [availability.md](availability.md).

## The numbers

| Number | Meaning |
|---|---|
| `on_hand` | pieces in the store, always the sum of the movements |
| `reserved` | of these, promised: an adjustment that waits for approval, a batch past its last day to sell, orders |
| `available` | `on_hand - reserved`; only this is sold and shown to customers |

- **Only `ChangeStock` writes them**, in one transaction with the movement and the event `inventory.stock_changed.v1` (the ticket's "stock.changed"). Lock the items first with `LockStock`; it always locks in the order of the ids, so two changes never wait for each other.
- Nothing goes below 0, and never below what is reserved: row lock, then a check in the code (409 `STOCK_NOT_AVAILABLE`), then a check of the database.
- `stock_movements` is append-only (trigger). A mistake gets a second movement.
- `inventory:check-ledger` runs every night and reports a difference between stock, ledger and batches. It never corrects one.
- One event has up to 100 changes. Without `movement_id` only `reserved` changed. `was_available` 0 and `available` above 0 = back in stock.
- Every piece belongs to a batch, and a movement has one batch: pieces out of two batches are two movements. Without a batch in the call, `ChangeStock` takes what ends first ([purchasing.md](purchasing.md)).
- The shop reads the stock through `Catalog\Contracts\StoreGoods\FindsStoreStock`. Its lists are cleared at once when something is sold out or back.
- `kept` = the store has this product in its range. "Stop keeping" needs 0 on hand; goods that come in switch it on again.
- A row with a `vendor_id` belongs to a vendor ([vendor-stock.md](vendor-stock.md)); with a `location_id` instead of a `store_id` it is on the vendor's own shelf. Everything here uses `StockItem::ours()`.

## When stock goes down (**not confirmed**)

Now: an order reserves pieces when it is placed, and they leave the stock **when they are packed**. Orders use the contracts of [availability.md](availability.md), which end in these calls:

| Moment | Call |
|---|---|
| order placed | `StockChange::reserve($item, 2)` |
| confirmed | nothing changes, the pieces stay reserved |
| packed | `StockChange::move($item, -2, $source, freed: 2)` |
| not paid in time, or cancelled before packing | `StockChange::free($item, 2)` |

If stock should go down when the order is confirmed, only `CommitReservation`, `PackReservation` and `ExpectedOnShelf` change: [how](availability.md#if-stock-should-go-down-at-confirmation-). Tables, ledger and endpoints stay.

## Adjustments

- `damaged`, `expired`, `missing` take out, `found` adds, `correction` (a typing mistake) does both and needs a note.
- `batch_id` = pieces of this batch, for example expired ones (409 `BATCH_NOT_ENOUGH`). Empty = what ends first.
- Value = buying cost of the store, else MRP, kept with the adjustment. **Above ₹2,000** (`INVENTORY_APPROVAL_ABOVE_PAISE`, not confirmed), or when nobody knows the value, it waits for somebody else. What it takes out is reserved meanwhile.
- Nobody decides about their own one, except a super admin (audit action `adjustment.approved_own`).
- `seen_on_hand` = the number on the screen; when it changed, 409 `STOCK_CHANGED` with the new one. `idempotency_key` = the same key again gives the same adjustment.
- Reversing makes a second movement, once. A large one needs the permission to approve.

## Stock counts

1. **Start**: whole store, categories, or up to 200 products. Lines = what the store keeps in that scope; a store without any stock item gets all active products. A product is in one open count of a store only, and a store has up to 5 open counts.
2. **Count**: several people at once, the later count of a line wins. The API never says how many are expected. `counted_at` is for phones without network: `expected` is worked out for that moment.
3. **Finish**: without differences it is done. Else it waits for the review; values are kept as of that day. Products nobody counted keep their stock.
4. **Approve** (somebody who did not count, or a super admin): the **difference** is added to the stock of now, all lines or none, so sales since the count stay right. Lines in `recount_line_ids` are left out and a new count starts for them. A line that would go below the reserved pieces blocks the approval (409 `COUNT_LINES_BLOCKED`).

## Low stock

At or below `reorder_level`, or nothing left to sell. Only active products that the store keeps. Suggested order = twice the level, minus available, minus on order. What is on order comes from the purchase orders that were sent.

## Endpoints, `/admin/v1/inventory`

| Endpoint | Permission `inventory.` |
|---|---|
| GET `stock`, `stock/{id}`, `stock/{id}/reserved` | `overview.view` |
| PUT `stock/{id}/reorder-level`, `stock/reorder-levels`; POST `stock/{id}/stop-keeping` | `overview.edit` |
| GET `low-stock` | `alerts.view` |
| GET `movements`, `movements/{id}` | `ledger.view` |
| GET `adjustments`, `adjustments/{id}` | `adjustments.view` |
| POST `adjustments`, `adjustments/{id}/reverse` | `adjustments.create` |
| POST `adjustments/{id}/approve`, `/reject` | `adjustments.approve` |
| GET `counts`, `counts/{id}`, `counts/{id}/lines` | `audits.view` |
| GET `counts/size`; POST `counts` | `audits.create` |
| PUT `counts/{id}/lines/{line}`; POST `counts/{id}/lines`, `/finish`, `/cancel` | `audits.edit` |
| POST `counts/{id}/approve`, `/reject` | `audits.approve` |

Store managers have all of them except the two `approve`. Adjustments and counts also open by number (`AD-000214`, `SC-000015`). A store outside the scope of the staff member is 404.

| Code | When |
|---|---|
| 409 `STOCK_NOT_AVAILABLE`, `STOCK_CHANGED` | with `on_hand`, `reserved`, `available` |
| 409 `STOCK_STILL_THERE` | stop keeping with pieces on hand |
| 409 `STOCK_LEVEL_VERSION_CONFLICT` | somebody else changed the level: `changed_by`, `stock_item_ids` |
| 409 `IDEMPOTENCY_KEY_REUSED` | the key belongs to another adjustment |
| 409 `ADJUSTMENT_ALREADY_DECIDED`, `COUNT_ALREADY_DECIDED` | with `status`, `decided_by`, `decided_at` |
| 409 `ADJUSTMENT_NOT_REVERSIBLE` | not saved, or reversed already |
| 403 `ADJUSTMENT_IS_YOURS`, `COUNT_IS_YOURS`, `ADJUSTMENT_NEEDS_APPROVER` | somebody else has to do it |
| 409 `COUNT_OVERLAPS`, `COUNT_LIMIT_REACHED`, `COUNT_IS_EMPTY` | the count can't start |
| 409 `COUNT_NOT_COUNTING`, `COUNT_NOTHING_COUNTED`, `COUNT_NOT_COMPLETE` | counting; `left` = not counted yet |
| 409 `COUNT_LINES_BLOCKED` | with `lines` |

Settings: `config/inventory.php`. Test helpers: `tests/Support/inventory.php`.
