<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Application\ProductRequests\CountRequestStatuses;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Builder;

/** GET /vendor/v1/catalog/product-requests: what this vendor asked for, newest first. */
final class ListVendorRequests
{
    public function __construct(
        private readonly ImageFiles $files,
        private readonly CountRequestStatuses $counts,
    ) {}

    public function __invoke(VendorShop $shop, VendorRequestFilters $filters): VendorRequestPage
    {
        $page = VendorProductRequest::query()->with(['photos', 'sizes', 'product', 'next'])
            ->where('vendor_id', $shop->id)
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(fn (Builder $any) => $this->search($any, (string) $filters->search)))
            ->orderByDesc('sent_at')->orderByDesc('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        /** @var list<VendorProductRequest> $requests */
        $requests = array_values($page->items());

        return new VendorRequestPage(
            $page->setCollection(collect($requests)->map(fn (VendorProductRequest $request): VendorRequestRow => new VendorRequestRow(
                $request, ($photo = $request->photos->first()) === null ? null : $this->files->privateUrl($photo->storage_key)))),
            ($this->counts)($shop->id),
        );
    }

    /**
     * Part of the product or brand name, the number (NP-000214), or the start of a barcode.
     *
     * @param  Builder<VendorProductRequest>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $term = addcslashes(mb_strtolower($search), '%_\\');
        $query->whereRaw('lower(name) like ?', ["%{$term}%"])
            ->orWhereRaw('lower(brand_name) like ?', ["%{$term}%"])
            ->orWhereIn('id', VendorProductRequestSize::query()->select('request_id')->where('barcode', 'like', "{$term}%"));

        if (preg_match('/\Anp-0*(\d{1,9})\z/i', $search, $number) === 1) {
            $query->orWhere('number', (int) $number[1]);
        }
    }
}
