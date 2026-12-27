# Product search (KAN-373)

Search field, suggestions and results of the customer shop, in PostgreSQL. Code: `app/Modules/Catalog/Application/Search`. Defaults come from the wireframe CAT-W6. No login needed. The place comes in the header `X-Delivery-Location`, see [shop.md](shop.md).

| Endpoint | Answer |
|---|---|
| `GET /customer/v1/catalog/search?q=` | cards in `data`, pages in `meta`, everything else in `meta.details` |
| `GET /customer/v1/catalog/search/suggestions?q=` | up to 5 words, 1 category, 3 products |
| `GET /customer/v1/catalog/search/popular` | up to 8 words |

`q` has 2 to 80 letters or digits, else 400. Suggestions have their own limit of 60 a minute, so typing does not block the other pages.

## How words are found

`AnswerSearch` tries these in order. The next step comes only when the one before finds nothing in the whole catalog:

1. **Whole words** without their endings ("tomatoes" = "tomato"), also through the word list ("aloo" = potato). All words must fit the name, the brand or the product's own category.
2. **Starts of words** from 3 letters: "choc".
3. **Nearest spelling.** `pg_trgm` finds candidates, the number of wrong letters decides. One wrong letter in a word of 4 to 7 letters, or two from 8 letters, is fixed when exactly one word is that near. Else `did_you_mean` has up to 3 near words.

Suggestions start with step 2, and the last word may have any length.

| `outcome` | Meaning | Screen |
|---|---|---|
| `found` | | results |
| `corrected` | `searched_for` has the fixed words | "We found nothing for ..., so we searched for ..." |
| `did_you_mean` | not sure | no results, near words |
| `not_sold_here` | in our catalog, but nobody sells it at this place | "not sold near you" and similar products |
| `nothing` | | tips, popular words, categories |

- `meanings`: words of the list that brought products: "Showing products for aloo and potato".
- `size`: "atta 10 kg" shows that size on the card, and only products that have it. When nothing here has it, `found` is false and other sizes are shown.
- `more`: 4 to 12 other products, on page 1 without filters: fewer than 5 results, all sold out, or not sold here. Never next to medicines.
- Filters and counts are those of the category page plus `category` (slugs). The screen shows at most 8 of them as chips and hides filters under 5 results.

**Order "best match":** in stock, then fit, then can be ordered now, faster delivery, newest. Fit, best first (KAN-385):

1. The words are the product: "Onion", "Banana, robusta", "Lady finger (bhindi)". What comes after a comma only says which one, and brackets hold another name. Name products like this.
2. The words are in the name and in the category: "doodh" shows cow milk before a milk chocolate bar.
3. Only in the name, 4. with the brand, 5. only with the category. In 2 and 3 names that start with the words come first.

"Sold most here" comes with KAN-592. Customers are told how we sort, so change that text too.

## The index

- `catalog.product_search` has one row per active product, `catalog.search_words` its words. `RecordProductChange` writes them in the same transaction as the event `catalog.product_created/updated.v1`. A new name of a brand or category does it too. So search is never behind, and it does not need the queue.
- Price, stock, hidden brands and hidden categories are not in the index. They are checked with every search.
- `php artisan catalog:refresh-search` makes everything again. It runs every night at 03:45. **Run it once after the first migration.**

## Word lists

`config/catalog-search.php` has the starter list for popular words, the blocked words and the Hindi word list (`catalog.search_synonyms`). There is no staff screen. After a change run `php artisan catalog:refresh-search`, or wait for the night. Letters of Hindi or Kannada are not understood, only Hindi words in English letters.

## Popular words and counts

- `catalog.search_counts` counts searches, visitors and searches without a result per store and day, for 90 days. Only searches from a place where we deliver, page 1, without filters. Texts with 6 or more digits or over 40 letters are not saved.
- Nothing about the customer is saved in the database. To count each visitor once in 7 days, the cache keeps a keyed hash of store, words and IP address for that time. Many phones can share one IP address, so the number is rather too low.
- The web server must pass on the customer's IP address, and `TRUSTED_PROXIES` must name it, else all visitors count as one.
- Popular = searched by 20 or more visitors in 7 days and in stock here, filled up with the starter list. Kept for an hour.
- What customers miss: `select words, sum(searches) from catalog.search_counts where without_result > 0 group by words order by 2 desc`.

Tests: `tests/Feature/Catalog/Search*Test.php`, `tests/Unit/Catalog/SearchRulesTest.php`. Factories skip the events, so call `searchable()` after making products.
