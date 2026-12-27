# Fees, commission and cash on delivery (KAN-442, with KAN-473 to KAN-475)

Settings that staff change on the screens of KAN-446. Code: `app/Modules/Pricing` (`Application/Fees`, `Commission`, `Cod`, `Settings`). All money is integer paise **with GST**. Not here: coupons ([coupons.md](coupons.md)) and the bill ([quotes.md](quotes.md)).

## The settings

| Setting | Table | First value (**not confirmed**) | Place |
|---|---|---|---|
| Delivery fee | `pricing.fee_configs`, kind `delivery` | ₹25, from ₹99 ₹15, free from ₹199 | all cities, city, store |
| Small cart and handling fee | `pricing.fee_configs`, kind `charges` | ₹20 below ₹99, and ₹5 | all cities, city, store |
| Commission | `pricing.commission_rates` | 12% | default, vendor |
| Cash on delivery | `pricing.cod_settings` | on, up to ₹2,000 to pay | default, city |

The migration adds the first values. **To change one, use the API or the screen**, not a new migration. The GST percents (18 and 18, also not confirmed) are `PRICING_FEES_GST_PERCENT` and `PRICING_COMMISSION_GST_PERCENT`.

## Which one counts

- **Fees:** own fees of the store, else of the city, else the default (`Domain\Settings\FeeBook`). The whole set counts, single values are never mixed. The two kinds are separate: a city can have its own delivery fee and the default handling fee. Where only vendors deliver, the city decides.
- **Commission:** the vendor's own rate, else the default. An own rate stays when the default changes, also when both are the same.
- **Cash:** the city's own setting, else the default.

## What the values mean

- Delivery: 1 to 5 steps `slabs`; the last step that does not start above the item total counts. The first starts at 0. `free_from_paise` is above the last step; null = never free.
- Item total = selling prices with GST, before a coupon and before fees.
- Small cart: item totals **below** the limit. A fee that is off keeps its amounts, so always send them.
- Commission: of the selling price with GST x delivered quantity, after the vendor's price cut; our coupons and the fees are not part of it. GST comes on top.
- Cash limit: the whole bill, with fees and after a coupon. Exactly the limit is fine.

## Endpoints, `/admin/v1/pricing`

| Method and path | Permission |
|---|---|
| `GET /fees?scope_type=&scope_id=`, `/fees/places`, `/fees/history?kind=` | `pricing.fees.view` |
| `PUT /fees/delivery`, `/fees/charges`, `POST /fees/remove-own` | `pricing.fees.edit` |
| `GET /cod`, `/cod/history` | `pricing.fees.view` |
| `PUT /cod/default`, `/cod/cities/{city_id}`, `POST /cod/cities/{city_id}/remove` | `pricing.fees.edit` |
| `GET /commission`, `/commission/vendor-rates`, `/commission/vendor-rates/{vendor_id}`, `/commission/history` | `finance.commission.view` |
| `PUT /commission/default`, `/commission/vendor-rates/{vendor_id}`, `POST /commission/vendor-rates/{vendor_id}/remove` | `finance.commission.edit` |

The default needs the scope "All cities" (403). City heads change their city and its stores, staff of one store only that store; other places are a 404. Commission needs "All cities" also for reading.

## Every change

In one transaction: the setting, a line in `pricing.setting_history` (append-only, a database trigger refuses changes) and an entry in the audit log with the staff member and the note. `before` and `after` in the history are what counted **there**, own or not, so the first own rate of a vendor reads "12% to 8%". Saving the same values again writes nothing.

`version`: send the one you loaded, 0 when the place or vendor has nothing of its own. It is one more than the number of changes so far, so it never repeats, also after removing and adding again.

After the commit the cache is cleared (`SettingsCache`, Redis), so new bills use the new values at once. If clearing fails, an old value lasts 60 seconds at most.

A new commission counts for orders placed from now on, **without notice** (not confirmed). The owner gets an SMS and an email, one queued job per vendor (`TellVendorAboutRate`, queue `default`). The note never goes to the vendor.

## Error codes (all 409)

| Code | When |
|---|---|
| `SETTING_VERSION_CONFLICT` | somebody else was faster; `changed_by` says who |
| `COMMISSION_RATE_EXISTS` | version 0, but the vendor has its own rate |
| `COD_NEEDS_ONLINE_PAYMENT` | cash would go off where online payment is not live: nobody could order |

## For later modules

- **Bill (KAN-444):** other modules take the fees from the bill, `Pricing\Contracts\Quotes\QuotePrices` ([quotes.md](quotes.md)). Inside Pricing, `Application\Fees\FindFees` reads them from the cache.
- **KAN-85 (checkout):** `Pricing\Contracts\Cod\FindsCashOnDelivery`, on the payment step and again when the order is placed.
- **KAN-86 (orders):** `Pricing\Contracts\Commission\FindsCommissionRates`. Copy the rate to the order line when the order is placed; a later change never touches old orders.
- **KAN-87 (payments):** bind `Payments\Contracts\ChecksOnlinePayments`. Until then the answer is no, so cash can't be switched off.
