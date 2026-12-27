<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** What the search did with the words. Customers are told. */
enum SearchOutcome: string
{
    case Found = 'found';
    /** Nothing fits the words as typed; the results are for searched_for. */
    case Corrected = 'corrected';
    /** Nothing fits; did_you_mean has near words with results here. */
    case DidYouMean = 'did_you_mean';
    /** We have it, but nobody sells it at this place. */
    case NotSoldHere = 'not_sold_here';
    case Nothing = 'nothing';
}
