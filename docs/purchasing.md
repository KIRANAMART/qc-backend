# Suppliers, purchase orders, goods receipts and batches (KAN-501, with KAN-531 to KAN-533)

How goods come into our own stores. Code: `app/Modules/Inventory`. Stock itself: [stock.md](stock.md). Not here: goods of vendors ([vendor-stock.md](vendor-stock.md)), and who receives them in our stores (open).

Rules marked "(not confirmed)" are defaults of the wireframes (KAN-497). Each is one number in `config/inventory.php` or one class.

## Suppliers

- One GSTIN is one supplier (409 `SUPPLIER_EXISTS`). Without GSTIN its orders have no GST. The check digit is checked.
- FSSAI is needed for food, a drug licence for medicines. An ended licence is only a warning (not confirmed).
- A supplier delivers in cities. Staff see suppliers of their cities; staff of a city change only their own cities of a shared supplier. Staff of single stores can only look.
- Switched off = no new order goes out. Deleting works only without any order.

## Purchase orders

```
draft -> sent -> partly_received -> closed
            \-> closed        \-> partly_received (another part)
            \-> cancelled (nothing came yet)
```

- `PurchaseOrderStatus::next()` is the only list of steps. Only a draft can be changed or deleted; to change a sent one, cancel and copy it.
- `PlanLines` says what may be on an order: active products, medicines only from a supplier that sells them, and **the price with GST not above the MRP**. Prices are per piece without GST; GST is rounded once per line. A draft is checked again when it is sent.
- **Above ₹25,000 with GST** (`INVENTORY_PO_APPROVAL_ABOVE_PAISE`, not confirmed) somebody with `purchase-orders.approve` sends it. Others ask (`ask-for-approval`); `send-back` returns it with a reason.
- `send` with `by: email` sends the PDF to the supplier inside the transaction: when the mail service refuses it, the order stays a draft (502 `PURCHASE_ORDER_EMAIL_FAILED`). `by: myself` = staff sent it, for example in WhatsApp.
- The PDF comes from our own small writer (`Infrastructure/Pdf`), without a package: Latin letters only, others become "?". Set `COMPANY_LEGAL_NAME` and `COMPANY_GSTIN` for its head.

## Goods receipts

1. **Start** from a sent order. One order has one open receipt; whoever starts it again gets the same one (200).
2. **Count** each product: `came`, `refused` with a reason, and what we keep by batch. Every line is saved by itself and can be sent again. Counting screens get no prices.
3. **Invoice**: number and date. An invoice of a supplier comes in once (409 `INVOICE_EXISTS`). A total that differs by more than ₹1 is a hint, nothing stops.
4. **Finish** (`FinishReceipt`), all or nothing: batches, one ledger line for each batch, stock, received pieces and status of the order, buying cost. If pieces are missing, `rest_comes_later` says whether the order waits (`partly_received`) or closes. It can't be undone; afterwards use an adjustment.

- Up to 10% more than ordered can be kept (not confirmed).
- A best before date is needed for food, medicines and everything with a shelf life; medicines also need the batch number. Loose goods get their date from the shelf life. Without a number on the pack, the number of the receipt is used.
- Goods past their last day to sell have to be refused.
- The buying cost of the store becomes the price of this order **with GST** (not confirmed, ask the CA). A lower MRP on the packs lowers the price of the store, like old packs after a higher MRP ([pricing.md](pricing.md)). A higher one changes nothing: the catalog has to change first.
- Order of locks: order, receipt, stock items, prices.

## Batches

- A batch = pieces of one product in one store with the same number, date, MRP and cost. `stock_items.on_hand` = sum of its batches; `inventory:check-ledger` checks it.
- **First expired, first out**: `StockBatch::firstOut()` is the only order. Pieces without a date go last. `Contracts\Batches\PlansPicking` tells the packer which batches to take (KAN-86, KAN-503).
- **Last day to sell** (`SellUntil`, not confirmed) = best before minus 30% of the shelf life, at most 45 days. When the catalog corrects the shelf life, a job moves it.
- After that day the pieces are `blocked`: still on hand, not for sale. `inventory:block-expired` does it at 00:05 Indian time, and every change of a date does it at once. Pieces that are promised to orders are not taken away. Staff take blocked pieces off the shelf with an adjustment `expired` and the `batch_id`.
- Stock from before batches, and pieces found in a count, are in one batch without number and date per product (tab `no_date`). `PATCH batches/{id}` gives dates, also to a part of the pieces: that part becomes a batch of its own. No movement, but an audit entry with the reason.
- **Near-expiry report** = `GET batches`: `soon` (last day to sell within `days`, default 7), `take_off`, `no_date`, `all`, each with batches, pieces and value at cost. `batches/by-store` has one row per store.

## Endpoints, `/admin/v1/inventory`

| Endpoint | Permission `inventory.` |
|---|---|
| GET `suppliers`, `suppliers/{id}` | `suppliers.view` |
| POST `suppliers`; PUT `suppliers/{id}`, POST `/switch-off`, `/switch-on`; DELETE `suppliers/{id}` | `suppliers.create`; `.edit`; `.delete` |
| GET `purchase-orders`, `purchase-orders/{id}`, `/pdf` | `purchase-orders.view` |
| POST `purchase-orders`, `/{id}/copy`; GET `purchase-orders/products` | `purchase-orders.create` |
| PUT `purchase-orders/{id}`; POST `/ask-for-approval`, `/send`, `/cancel`, `/close` | `purchase-orders.edit` |
| POST `purchase-orders/{id}/send-back`, and `/send` above the limit | `purchase-orders.approve` |
| DELETE `purchase-orders/{id}` | `purchase-orders.delete` |
| GET `goods-receipts/expected`, `goods-receipts`, `goods-receipts/{id}` | `inward.view` |
| POST `goods-receipts`, `/{id}/finish`, `/{id}/throw-away`; PUT `/{id}/invoice`, `/{id}/lines/{line}` | `inward.create` |
| GET `batches`, `batches/by-store`, `stock/{id}/batches` | `batches.view` |
| PATCH `batches/{id}` | `batches.edit` |

Orders and receipts also open by number (`PO-000046`, `GR-000037`). Outside the scope = 404.

| Code | When |
|---|---|
| 409 `SUPPLIER_EXISTS`, `SUPPLIER_VERSION_CONFLICT`, `SUPPLIER_HAS_ORDERS`; 403 `SUPPLIER_NEEDS_CITY_SCOPE` | suppliers |
| 409 `PURCHASE_ORDER_VERSION_CONFLICT`, `_NOT_DRAFT`, `_WRONG_STATUS`, `_NOT_WAITING`, `_NEEDS_NO_APPROVAL` | with `status` |
| 409 `PURCHASE_ORDER_NOT_READY` | with `problems` (field, message) |
| 403 `PURCHASE_ORDER_NEEDS_APPROVAL` | with `approval_above_paise` |
| 409 `PURCHASE_ORDER_BEING_COUNTED` | with `receipt` |
| 502 `PURCHASE_ORDER_EMAIL_FAILED` | still a draft |
| 409 `RECEIPT_NOT_COUNTING`, `INVOICE_EXISTS`, `RECEIPT_NEEDS_INVOICE`, `RECEIPT_IS_EMPTY` | receipts |
| 409 `RECEIPT_NOT_COMPLETE`, `RECEIPT_DATES_TOO_CLOSE` | with `line_ids` |
| 409 `RECEIPT_REST_OPEN` | with `missing_pieces`; send `rest_comes_later` |
| 409 `BATCH_NOT_ENOUGH`, `BATCH_VERSION_CONFLICT` | batches |

Test helpers: `tests/Support/purchasing.php`.
