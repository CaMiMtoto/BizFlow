<?php

use App\Constants\AppPermission;
use App\Models\Brand;
use App\Models\PriceList;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductCategory;
use App\Models\ProductPrice;
use App\Models\ProductUnitConversion;
use App\Models\UnitOfMeasure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Locked]
    public string $tab = 'products';

    public string $search = '';

    public string $statusFilter = '';

    public int $perPage = 10;

    public bool $editing = false;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public bool $formMode = false;

    public string $name = '';

    public string $code = '';

    public ?string $description = null;

    public bool $isActive = true;

    public ?int $parentId = null;

    public string $abbreviation = '';

    public string $unitType = '';

    public int $decimalPlaces = 0;

    public ?int $categoryId = null;

    public ?int $brandId = null;

    public ?int $baseUnitId = null;

    #[Locked]
    public string $sku = '';

    public ?string $manufacturerCode = null;

    public bool $trackInventory = true;

    public bool $allowNegativeStock = false;

    public string $reorderLevel = '0';

    public string $minimumStock = '0';

    public ?string $maximumStock = null;

    public string $currencyCode = 'RWF';

    public bool $isDefault = false;

    /** @var array<int, array<string, mixed>> */
    public array $barcodes = [];

    /** @var array<int, array<string, mixed>> */
    public array $conversions = [];

    /** @var array<int, array<string, mixed>> */
    public array $prices = [];

    #[Locked]
    public ?int $deletingId = null;

    public string $deletingName = '';

    public string $successMessage = '';

    public function mount(): void
    {
        $this->authorize(AppPermission::VIEW_PRODUCTS);

        $this->formMode = request()->routeIs('admin.products.create', 'admin.products.edit');

        if ($this->formMode) {
            $this->authorize(AppPermission::MANAGE_PRODUCTS);
            $this->tab = 'products';

            $productId = request()->route('product');
            if ($productId !== null) {
                $this->editing = true;
                $this->editingId = (int) $productId;
                $this->loadProduct($this->editingId);
            } else {
                $this->barcodes = [$this->emptyBarcode()];
                $this->conversions = [$this->emptyConversion()];
                $this->prices = [$this->emptyPrice()];
            }

            return;
        }

        $this->tab = match (request()->route()->getName()) {
            'admin.catalog.products' => 'products',
            'admin.catalog.categories' => 'categories',
            'admin.catalog.brands' => 'brands',
            'admin.catalog.units' => 'units',
            'admin.catalog.price-lists' => 'price-lists',
            default => 'products',
        };
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, ProductCategory>|LengthAwarePaginator<int, Brand>|LengthAwarePaginator<int, UnitOfMeasure>|LengthAwarePaginator<int, PriceList>|LengthAwarePaginator<int, Product>
     */
    #[Computed]
    public function items(): LengthAwarePaginator
    {
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        return match ($this->tab) {
            'categories' => ProductCategory::query()
                ->with('parent')
                ->withCount('products')
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('code', 'like', '%'.$this->search.'%')))
                ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === 'active'))
                ->orderBy('name')->paginate($perPage),
            'brands' => Brand::query()
                ->withCount('products')
                ->when($this->search !== '', fn (Builder $query) => $query->where('name', 'like', '%'.$this->search.'%'))
                ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === 'active'))
                ->orderBy('name')->paginate($perPage),
            'units' => UnitOfMeasure::query()
                ->withCount('products')
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('abbreviation', 'like', '%'.$this->search.'%')
                    ->orWhere('unit_type', 'like', '%'.$this->search.'%')))
                ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === 'active'))
                ->orderBy('name')->paginate($perPage),
            'price-lists' => PriceList::query()
                ->withCount('productPrices')
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('code', 'like', '%'.$this->search.'%')
                    ->orWhere('currency_code', 'like', '%'.$this->search.'%')))
                ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === 'active'))
                ->orderByDesc('is_default')->orderBy('name')->paginate($perPage),
            default => Product::query()
                ->with(['category', 'brand', 'baseUnit', 'barcodes.unit', 'unitConversions.unit', 'prices.priceList', 'prices.unit'])
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('sku', 'like', '%'.$this->search.'%')
                    ->orWhere('manufacturer_code', 'like', '%'.$this->search.'%')
                    ->orWhereHas('barcodes', fn (Builder $barcodes) => $barcodes->where('barcode', 'like', '%'.$this->search.'%'))))
                ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === 'active'))
                ->orderBy('name')->paginate($perPage),
        };
    }

    /** @return Collection<int, ProductCategory> */
    #[Computed]
    public function categories(): Collection
    {
        return ProductCategory::query()->orderBy('name')->get(['id', 'name', 'parent_id', 'is_active']);
    }

    /** @return Collection<int, Brand> */
    #[Computed]
    public function brands(): Collection
    {
        return Brand::query()->orderBy('name')->get(['id', 'name', 'is_active']);
    }

    /** @return Collection<int, UnitOfMeasure> */
    #[Computed]
    public function units(): Collection
    {
        return UnitOfMeasure::query()->orderBy('name')->get(['id', 'name', 'abbreviation', 'unit_type', 'is_active']);
    }

    /** @return Collection<int, PriceList> */
    #[Computed]
    public function activePriceLists(): Collection
    {
        return PriceList::query()->orderBy('name')->get(['id', 'name', 'currency_code', 'is_active']);
    }

    public function createItem(): void
    {
        $this->authorize(AppPermission::MANAGE_PRODUCTS);

        if ($this->tab === 'products') {
            $this->redirectRoute('admin.products.create');

            return;
        }

        $this->resetForm();
        $this->editing = false;

        $this->modal('catalog-item-modal')->show();
    }

    public function editItem(int $id): void
    {
        $this->authorize(AppPermission::MANAGE_PRODUCTS);

        if ($this->tab === 'products') {
            $this->redirectRoute('admin.products.edit', ['product' => $id]);

            return;
        }

        $this->resetForm();
        $this->editing = true;
        $this->editingId = $id;

        match ($this->tab) {
            'categories' => $this->loadCategory($id),
            'brands' => $this->loadBrand($id),
            'units' => $this->loadUnit($id),
            'price-lists' => $this->loadPriceList($id),
            default => $this->loadProduct($id),
        };

        $this->resetValidation();
        $this->modal('catalog-item-modal')->show();
    }

    public function saveItem(): void
    {
        $this->authorize(AppPermission::MANAGE_PRODUCTS);
        abort_unless(in_array($this->tab, ['products', 'categories', 'brands', 'units', 'price-lists'], true), 404);
        $this->normalizeOptionalFields();

        if ($this->tab === 'products') {
            $this->barcodes = array_values(array_filter($this->barcodes, fn (array $row): bool => trim((string) ($row['barcode'] ?? '')) !== ''));
            $this->conversions = array_values(array_filter($this->conversions, fn (array $row): bool => ($row['unit_id'] ?? '') !== '' && ($row['conversion_factor'] ?? '') !== ''));
            $this->prices = array_values(array_filter($this->prices, fn (array $row): bool => ($row['price_list_id'] ?? '') !== '' && ($row['selling_price'] ?? '') !== ''));
        }

        $validated = $this->validate($this->rulesForCurrentTab());
        if (! $this->saveCurrentItem($validated)) {
            return;
        }

        $itemName = match ($this->tab) {
            'categories' => __('Category'),
            'brands' => __('Brand'),
            'units' => __('Unit'),
            'price-lists' => __('Price list'),
            default => __('Product'),
        };
        $this->successMessage = $itemName.($this->editing ? __(' updated successfully.') : __(' created successfully.'));
        session()->flash('message', $this->successMessage);

        if ($this->formMode) {
            $this->redirectRoute('admin.catalog.products');

            return;
        }

        $this->modal('catalog-item-modal')->close();
        $this->resetForm();
    }

    public function addBarcode(): void
    {
        $this->barcodes[] = $this->emptyBarcode();
    }

    public function removeBarcode(int $index): void
    {
        unset($this->barcodes[$index]);
        $this->barcodes = array_values($this->barcodes);
    }

    public function addConversion(): void
    {
        $this->conversions[] = $this->emptyConversion();
    }

    public function removeConversion(int $index): void
    {
        unset($this->conversions[$index]);
        $this->conversions = array_values($this->conversions);
    }

    public function addPrice(): void
    {
        $this->prices[] = $this->emptyPrice();
    }

    public function removePrice(int $index): void
    {
        unset($this->prices[$index]);
        $this->prices = array_values($this->prices);
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize(AppPermission::MANAGE_PRODUCTS);
        $item = $this->findCurrentItem($id);
        $this->deletingId = $id;
        $this->deletingName = $this->itemName($item);
        $this->resetValidation();
        $this->modal('delete-catalog-item')->show();
    }

    public function deleteItem(): void
    {
        $this->authorize(AppPermission::MANAGE_PRODUCTS);
        $item = $this->findCurrentItem($this->deletingId);

        try {
            $item->delete();
        } catch (QueryException) {
            $this->addError('delete', __('This record is in use and cannot be deleted. Deactivate it instead.'));

            return;
        }

        $this->deletingId = null;
        $this->deletingName = '';
        $this->successMessage = __('Record deleted successfully.');
        session()->flash('message', $this->successMessage);
        $this->modal('delete-catalog-item')->close();
    }

    /** @return array<string, mixed> */
    protected function rulesForCurrentTab(): array
    {
        return match ($this->tab) {
            'categories' => [
                'name' => ['required', 'string', 'max:150'],
                'code' => ['required', 'string', 'max:50', Rule::unique('product_categories', 'code')->ignore($this->editingId)],
                'description' => ['nullable', 'string'],
                'parentId' => ['nullable', 'integer', Rule::exists('product_categories', 'id')],
                'isActive' => ['required', 'boolean'],
            ],
            'brands' => [
                'name' => ['required', 'string', 'max:150', Rule::unique('brands', 'name')->ignore($this->editingId)],
                'description' => ['nullable', 'string'],
                'isActive' => ['required', 'boolean'],
            ],
            'units' => [
                'name' => ['required', 'string', 'max:100', Rule::unique('unit_of_measures', 'name')->ignore($this->editingId)],
                'abbreviation' => ['required', 'string', 'max:20', Rule::unique('unit_of_measures', 'abbreviation')->ignore($this->editingId)],
                'unitType' => ['required', 'string', 'max:30'],
                'decimalPlaces' => ['required', 'integer', 'between:0,6'],
                'isActive' => ['required', 'boolean'],
            ],
            'price-lists' => [
                'name' => ['required', 'string', 'max:191'],
                'code' => ['required', 'string', 'max:50', Rule::unique('price_lists', 'code')->ignore($this->editingId)],
                'description' => ['nullable', 'string'],
                'currencyCode' => ['required', 'string', 'size:3'],
                'isDefault' => ['required', 'boolean'],
                'isActive' => ['required', 'boolean'],
            ],
            default => [
                'name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
                'categoryId' => ['nullable', 'integer', 'exists:product_categories,id'],
                'brandId' => ['nullable', 'integer', 'exists:brands,id'],
                'baseUnitId' => ['required', 'integer', 'exists:unit_of_measures,id'],
                'manufacturerCode' => ['nullable', 'string', 'max:100'],
                'trackInventory' => ['required', 'boolean'],
                'allowNegativeStock' => ['required', 'boolean'],
                'reorderLevel' => ['required', 'numeric', 'min:0'],
                'minimumStock' => ['required', 'numeric', 'min:0'],
                'maximumStock' => ['nullable', 'numeric', 'gte:minimumStock'],
                'isActive' => ['required', 'boolean'],
                'barcodes' => ['array'],
                'barcodes.*.id' => ['nullable', 'integer'],
                'barcodes.*.barcode' => ['required', 'string', 'max:100'],
                'barcodes.*.unit_id' => ['required', 'integer', 'exists:unit_of_measures,id'],
                'barcodes.*.is_primary' => ['nullable', 'boolean'],
                'conversions' => ['array'],
                'conversions.*.id' => ['nullable', 'integer'],
                'conversions.*.unit_id' => ['required', 'integer', 'exists:unit_of_measures,id'],
                'conversions.*.conversion_factor' => ['required', 'numeric', 'gt:0'],
                'conversions.*.is_purchase_unit' => ['nullable', 'boolean'],
                'conversions.*.is_sales_unit' => ['nullable', 'boolean'],
                'conversions.*.is_default_purchase_unit' => ['nullable', 'boolean'],
                'conversions.*.is_default_sales_unit' => ['nullable', 'boolean'],
                'conversions.*.is_active' => ['nullable', 'boolean'],
                'prices' => ['array'],
                'prices.*.id' => ['nullable', 'integer'],
                'prices.*.price_list_id' => ['required', 'integer', 'exists:price_lists,id'],
                'prices.*.unit_id' => ['required', 'integer', 'exists:unit_of_measures,id'],
                'prices.*.selling_price' => ['required', 'numeric', 'min:0'],
                'prices.*.minimum_selling_price' => ['nullable', 'numeric', 'min:0', 'lte:prices.*.selling_price'],
                'prices.*.valid_from' => ['nullable', 'date'],
                'prices.*.valid_until' => ['nullable', 'date', 'after_or_equal:prices.*.valid_from'],
            ],
        };
    }

    /** @param array<string, mixed> $validated */
    private function saveCurrentItem(array $validated): bool
    {
        if ($this->tab === 'categories' && $this->parentId !== null) {
            $ancestorId = $this->parentId;
            $visited = [];

            while ($ancestorId !== null && ! in_array($ancestorId, $visited, true)) {
                if ($ancestorId === $this->editingId) {
                    $this->addError('parentId', __('A category cannot be its own parent or descendant.'));

                    return false;
                }

                $visited[] = $ancestorId;
                $parentId = ProductCategory::query()->whereKey($ancestorId)->value('parent_id');
                $ancestorId = $parentId === null ? null : (int) $parentId;
            }
        }

        if ($this->tab === 'price-lists' && $this->isDefault) {
            DB::transaction(function () use ($validated): void {
                PriceList::query()->where('is_default', true)->where('id', '!=', $this->editingId ?? 0)->update(['is_default' => false]);
                $this->persistSimpleItem($validated);
            });

            return true;
        }

        if ($this->tab !== 'products') {
            $this->persistSimpleItem($validated);

            return true;
        }

        $primaryBarcodes = array_filter($this->barcodes, fn (array $barcode): bool => (bool) ($barcode['is_primary'] ?? false));

        if (count($primaryBarcodes) > 1) {
            $this->addError('barcodes', __('Only one barcode can be primary.'));

            return false;
        }

        $barcodeValues = array_map(fn (array $row): string => trim($row['barcode']), $this->barcodes);

        if (count(array_unique($barcodeValues)) !== count($barcodeValues)) {
            $this->addError('barcodes', __('A barcode may only be assigned once to this product.'));

            return false;
        }

        foreach ($this->barcodes as $index => $barcode) {
            $duplicate = ProductBarcode::query()
                ->where('barcode', trim($barcode['barcode']))
                ->when(isset($barcode['id']), fn (Builder $query) => $query->whereKeyNot((int) $barcode['id']))
                ->exists();

            if ($duplicate) {
                $this->addError("barcodes.{$index}.barcode", __('This barcode is already assigned to another product.'));

                return false;
            }
        }

        $priceKeys = array_map(fn (array $price): string => $price['price_list_id'].'-'.$price['unit_id'], $this->prices);

        if (count(array_unique($priceKeys)) !== count($priceKeys)) {
            $this->addError('prices', __('Each price list and unit combination can only be entered once per product.'));

            return false;
        }

        $conversionUnitIds = array_map(fn (array $row): int => (int) $row['unit_id'], $this->conversions);

        if (count(array_unique($conversionUnitIds)) !== count($conversionUnitIds)
            || in_array((int) $validated['baseUnitId'], $conversionUnitIds, true)) {
            $this->addError('conversions', __('Choose a different unit for each conversion; the base unit does not need a conversion.'));

            return false;
        }

        $unitIds = array_values(array_unique(array_merge([(int) $validated['baseUnitId']], $conversionUnitIds)));
        $unitTypes = UnitOfMeasure::query()->whereIn('id', $unitIds)->pluck('unit_type')->unique();

        if ($unitTypes->count() !== 1) {
            $this->addError('conversions', __('Product units must all use the same unit type.'));

            return false;
        }

        foreach (array_merge($this->barcodes, $this->prices) as $row) {
            if (! in_array((int) $row['unit_id'], $unitIds, true)) {
                $this->addError('prices', __('Barcode and price units must be the base unit or a configured conversion unit.'));

                return false;
            }
        }

        if (count(array_filter($this->conversions, fn (array $row): bool => (bool) ($row['is_default_purchase_unit'] ?? false))) > 1
            || count(array_filter($this->conversions, fn (array $row): bool => (bool) ($row['is_default_sales_unit'] ?? false))) > 1) {
            $this->addError('conversions', __('Choose no more than one default purchase and sales unit.'));

            return false;
        }

        DB::transaction(function () use ($validated, $unitIds): void {
            $product = $this->editingId === null ? new Product : Product::query()->findOrFail($this->editingId);
            $product->fill([
                'name' => $validated['name'],
                'description' => $validated['description'],
                'category_id' => $validated['categoryId'],
                'brand_id' => $validated['brandId'],
                'base_unit_id' => $validated['baseUnitId'],
                'manufacturer_code' => $validated['manufacturerCode'],
                'track_inventory' => $validated['trackInventory'],
                'allow_negative_stock' => $validated['allowNegativeStock'],
                'reorder_level' => $validated['reorderLevel'],
                'minimum_stock' => $validated['minimumStock'],
                'maximum_stock' => $validated['maximumStock'],
                'is_active' => $validated['isActive'],
            ]);

            if (! $product->exists) {
                $product->sku = 'PRD-'.Str::ulid();
            }

            $product->save();
            $this->syncBarcodes($product);
            $this->syncConversions($product);
            $this->syncPrices($product, $unitIds);
        });

        return true;
    }

    /** @param array<string, mixed> $validated */
    private function persistSimpleItem(array $validated): void
    {
        $model = match ($this->tab) {
            'categories' => ProductCategory::class,
            'brands' => Brand::class,
            'units' => UnitOfMeasure::class,
            'price-lists' => PriceList::class,
            default => Product::class,
        };

        $item = $this->editingId === null ? new $model : $model::query()->findOrFail($this->editingId);
        $attributes = match ($this->tab) {
            'categories' => ['name' => $validated['name'], 'code' => $validated['code'], 'parent_id' => $validated['parentId'], 'description' => $validated['description'], 'is_active' => $validated['isActive']],
            'brands' => ['name' => $validated['name'], 'description' => $validated['description'], 'is_active' => $validated['isActive']],
            'units' => ['name' => $validated['name'], 'abbreviation' => $validated['abbreviation'], 'unit_type' => $validated['unitType'], 'decimal_places' => $validated['decimalPlaces'], 'is_active' => $validated['isActive']],
            'price-lists' => ['name' => $validated['name'], 'code' => $validated['code'], 'description' => $validated['description'], 'currency_code' => strtoupper($validated['currencyCode']), 'is_default' => $validated['isDefault'], 'is_active' => $validated['isActive']],
            default => [],
        };

        $item->fill($attributes)->save();
    }

    private function syncBarcodes(Product $product): void
    {
        $existing = $product->barcodes()->get()->keyBy('id');
        $keptIds = [];

        foreach ($this->barcodes as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : null;
            if ($id !== null && ! $existing->has($id)) {
                abort(403);
            }

            $barcode = $id === null ? new ProductBarcode : $existing->get($id);
            $barcode->fill([
                'unit_id' => (int) $row['unit_id'],
                'barcode' => trim($row['barcode']),
                'is_primary' => (bool) ($row['is_primary'] ?? false),
            ]);
            $product->barcodes()->save($barcode);
            $keptIds[] = $barcode->id;
        }

        $product->barcodes()->whereNotIn('id', $keptIds ?: [0])->delete();
    }

    private function syncConversions(Product $product): void
    {
        $existing = $product->unitConversions()->get()->keyBy('id');
        $keptIds = [];

        foreach ($this->conversions as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : null;
            if ($id !== null && ! $existing->has($id)) {
                abort(403);
            }

            $conversion = $id === null ? new ProductUnitConversion : $existing->get($id);
            $conversion->fill([
                'unit_id' => (int) $row['unit_id'],
                'conversion_factor' => $row['conversion_factor'],
                'is_purchase_unit' => (bool) ($row['is_purchase_unit'] ?? false) || (bool) ($row['is_default_purchase_unit'] ?? false),
                'is_sales_unit' => (bool) ($row['is_sales_unit'] ?? false) || (bool) ($row['is_default_sales_unit'] ?? false),
                'is_default_purchase_unit' => (bool) ($row['is_default_purchase_unit'] ?? false),
                'is_default_sales_unit' => (bool) ($row['is_default_sales_unit'] ?? false),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ]);
            $product->unitConversions()->save($conversion);
            $keptIds[] = $conversion->id;
        }

        $product->unitConversions()->whereNotIn('id', $keptIds ?: [0])->delete();
    }

    /** @param list<int> $unitIds */
    private function syncPrices(Product $product, array $unitIds): void
    {
        $existing = $product->prices()->get()->keyBy('id');
        $keptIds = [];
        $submittedIds = array_filter(array_map(fn (array $row): ?int => isset($row['id']) ? (int) $row['id'] : null, $this->prices));
        $product->prices()->whereNotIn('id', $submittedIds ?: [0])->delete();

        foreach ($this->prices as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : null;
            if ($id !== null && ! $existing->has($id)) {
                abort(403);
            }

            if (! in_array((int) $row['unit_id'], $unitIds, true)) {
                throw new \LogicException('Product prices must use a configured product unit.');
            }

            $price = $id === null ? new ProductPrice : $existing->get($id);
            $price->fill([
                'price_list_id' => (int) $row['price_list_id'],
                'unit_id' => (int) $row['unit_id'],
                'selling_price' => $row['selling_price'],
                'minimum_selling_price' => $row['minimum_selling_price'] ?: null,
                'valid_from' => $row['valid_from'] ?: null,
                'valid_until' => $row['valid_until'] ?: null,
            ]);
            $product->prices()->save($price);
            $keptIds[] = $price->id;
        }

        $product->prices()->whereNotIn('id', $keptIds ?: [0])->delete();
    }

    private function loadCategory(int $id): void
    {
        $item = ProductCategory::query()->findOrFail($id);
        $this->name = $item->name;
        $this->code = $item->code;
        $this->parentId = $item->parent_id;
        $this->description = $item->description;
        $this->isActive = $item->is_active;
    }

    private function loadBrand(int $id): void
    {
        $item = Brand::query()->findOrFail($id);
        $this->name = $item->name;
        $this->description = $item->description;
        $this->isActive = $item->is_active;
    }

    private function loadUnit(int $id): void
    {
        $item = UnitOfMeasure::query()->findOrFail($id);
        $this->name = $item->name;
        $this->abbreviation = $item->abbreviation;
        $this->unitType = $item->unit_type;
        $this->decimalPlaces = $item->decimal_places;
        $this->isActive = $item->is_active;
    }

    private function loadPriceList(int $id): void
    {
        $item = PriceList::query()->findOrFail($id);
        $this->name = $item->name;
        $this->code = $item->code;
        $this->description = $item->description;
        $this->currencyCode = $item->currency_code;
        $this->isDefault = $item->is_default;
        $this->isActive = $item->is_active;
    }

    private function loadProduct(int $id): void
    {
        $item = Product::query()->with(['barcodes', 'unitConversions', 'prices'])->findOrFail($id);
        $this->name = $item->name;
        $this->description = $item->description;
        $this->categoryId = $item->category_id;
        $this->brandId = $item->brand_id;
        $this->baseUnitId = $item->base_unit_id;
        $this->sku = $item->sku;
        $this->manufacturerCode = $item->manufacturer_code;
        $this->trackInventory = $item->track_inventory;
        $this->allowNegativeStock = $item->allow_negative_stock;
        $this->reorderLevel = (string) $item->reorder_level;
        $this->minimumStock = (string) $item->minimum_stock;
        $this->maximumStock = $item->maximum_stock === null ? null : (string) $item->maximum_stock;
        $this->isActive = $item->is_active;
        $this->barcodes = $item->barcodes->map(fn (ProductBarcode $barcode): array => [
            'id' => $barcode->id, 'barcode' => $barcode->barcode, 'unit_id' => $barcode->unit_id, 'is_primary' => $barcode->is_primary,
        ])->all() ?: [$this->emptyBarcode()];
        $this->conversions = $item->unitConversions->map(fn (ProductUnitConversion $conversion): array => [
            'id' => $conversion->id, 'unit_id' => $conversion->unit_id, 'conversion_factor' => (string) $conversion->conversion_factor,
            'is_purchase_unit' => $conversion->is_purchase_unit, 'is_sales_unit' => $conversion->is_sales_unit,
            'is_default_purchase_unit' => $conversion->is_default_purchase_unit, 'is_default_sales_unit' => $conversion->is_default_sales_unit,
            'is_active' => $conversion->is_active,
        ])->all() ?: [$this->emptyConversion()];
        $this->prices = $item->prices->map(fn (ProductPrice $price): array => [
            'id' => $price->id, 'price_list_id' => $price->price_list_id, 'unit_id' => $price->unit_id,
            'selling_price' => (string) $price->selling_price, 'minimum_selling_price' => $price->minimum_selling_price === null ? '' : (string) $price->minimum_selling_price,
            'valid_from' => $price->valid_from?->format('Y-m-d\TH:i'), 'valid_until' => $price->valid_until?->format('Y-m-d\TH:i'),
        ])->all() ?: [$this->emptyPrice()];
    }

    private function findCurrentItem(?int $id): ProductCategory|Brand|UnitOfMeasure|PriceList|Product
    {
        abort_if($id === null, 404);

        return match ($this->tab) {
            'categories' => ProductCategory::query()->findOrFail($id),
            'brands' => Brand::query()->findOrFail($id),
            'units' => UnitOfMeasure::query()->findOrFail($id),
            'price-lists' => PriceList::query()->findOrFail($id),
            default => Product::query()->findOrFail($id),
        };
    }

    private function itemName(ProductCategory|Brand|UnitOfMeasure|PriceList|Product $item): string
    {
        return $item->name;
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingId', 'name', 'code', 'sku', 'description', 'parentId', 'abbreviation', 'unitType',
            'decimalPlaces', 'categoryId', 'brandId', 'baseUnitId', 'manufacturerCode', 'trackInventory',
            'allowNegativeStock', 'reorderLevel', 'minimumStock', 'maximumStock', 'currencyCode',
            'isDefault', 'barcodes', 'conversions', 'prices',
        ]);
        $this->editing = false;
        $this->isActive = true;
        $this->trackInventory = true;
        $this->reorderLevel = '0';
        $this->minimumStock = '0';
        $this->currencyCode = 'RWF';
        $this->decimalPlaces = 0;
        $this->allowNegativeStock = false;
        $this->resetValidation();
    }

    private function normalizeOptionalFields(): void
    {
        foreach (['code', 'abbreviation', 'unitType'] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        foreach (['description', 'manufacturerCode', 'maximumStock'] as $field) {
            if ($this->{$field} !== null) {
                $this->{$field} = trim($this->{$field});

                if ($this->{$field} === '') {
                    $this->{$field} = null;
                }
            }
        }
    }

    /**
     * @return array{barcode: string, unit_id: string, is_primary: bool}
     */
    private function emptyBarcode(): array
    {
        return ['barcode' => '', 'unit_id' => '', 'is_primary' => false];
    }

    /**
     * @return array{unit_id: string, conversion_factor: string, is_purchase_unit: bool, is_sales_unit: bool, is_default_purchase_unit: bool, is_default_sales_unit: bool, is_active: bool}
     */
    private function emptyConversion(): array
    {
        return [
            'unit_id' => '', 'conversion_factor' => '', 'is_purchase_unit' => false, 'is_sales_unit' => false,
            'is_default_purchase_unit' => false, 'is_default_sales_unit' => false, 'is_active' => true,
        ];
    }

    /**
     * @return array{price_list_id: string, unit_id: string, selling_price: string, minimum_selling_price: string, valid_from: string, valid_until: string}
     */
    private function emptyPrice(): array
    {
        return ['price_list_id' => '', 'unit_id' => '', 'selling_price' => '', 'minimum_selling_price' => '', 'valid_from' => '', 'valid_until' => ''];
    }
};
?>

<div class="space-y-6">
    @if ($formMode)
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home"
                                   wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item href="{{ route('admin.catalog.products') }}"
                                   wire:navigate>{{ __('Products') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $editing ? __('Edit Product') : __('Add Product') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>
    @else
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home"
                                   wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Product Catalog') }}</flux:breadcrumbs.item>
            @if ($tab !== 'products')
                <flux:breadcrumbs.item>{{ match ($tab) {'categories' => __('Categories'), 'brands' => __('Brands'), 'units' => __('Units of Measure'), 'price-lists' => __('Price Lists'), default => __('Products')} }}</flux:breadcrumbs.item>
            @endif
        </flux:breadcrumbs>
    @endif

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <flux:heading size="xl"
                          level="2">{{ $formMode ? ($editing ? __('Edit Product') : __('Add Product')) : match ($tab) {'categories' => __('Categories'), 'brands' => __('Brands'), 'units' => __('Units of Measure'), 'price-lists' => __('Price Lists'), default => __('Products')} }}</flux:heading>
            <flux:text size="lg"
                       variant="subtle">{{ $formMode ? __('Manage product information, units, barcodes and pricing.') : match ($tab) {'categories' => __('Organize products into categories.'), 'brands' => __('Manage product brands.'), 'units' => __('Define reusable units of measure.'), 'price-lists' => __('Manage retail, wholesale and other price lists.'), default => __('Manage products, barcodes, unit conversions and pricing.')} }}</flux:text>
        </div>
        @if (! $formMode)
            @can('Manage Products')
                <flux:button icon="plus" wire:click="createItem" variant="primary"
                             size="sm">{{ __('Add :item', ['item' => match ($tab) {'categories' => __('Category'), 'brands' => __('Brand'), 'units' => __('Unit'), 'price-lists' => __('Price List'), default => __('Product')}]) }}</flux:button>
            @endcan
        @endif
    </div>

    @if (! empty($successMessage) || session()->has('message'))
        <div
            class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200">{{ $successMessage ?: session('message') }}</div>
    @endif

    @unless ($formMode)
        <flux:card>
            <div class="flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-center sm:justify-between">
                <flux:input class="sm:max-w-md"
                            placeholder="{{ __('Search :items...', ['items' => match ($tab) {'categories' => __('categories'), 'brands' => __('brands'), 'units' => __('units'), 'price-lists' => __('price lists'), default => __('products, SKUs or barcodes')}]) }}"
                            icon="magnifying-glass" wire:model.live.debounce.300ms="search"/>
                @if ($tab !== 'products')
                    <flux:select class="sm:max-w-48" wire:model.live="statusFilter">
                        <option value="">{{ __('All statuses') }}</option>
                        <option value="active">{{ __('Active') }}</option>
                        <option value="inactive">{{ __('Inactive') }}</option>
                    </flux:select>
                @else
                    <flux:select class="sm:max-w-48" wire:model.live="statusFilter">
                        <option value="">{{ __('All statuses') }}</option>
                        <option value="active">{{ __('Active') }}</option>
                        <option value="inactive">{{ __('Inactive') }}</option>
                    </flux:select>
                @endif
            </div>

            <div class="overflow-x-auto">
                @if ($tab === 'categories')
                    <flux:table :paginate="$this->items">
                        <flux:table.columns>
                            <flux:table.column>{{ __('Code') }}</flux:table.column>
                            <flux:table.column>{{ __('Category') }}</flux:table.column>
                            <flux:table.column>{{ __('Parent') }}</flux:table.column>
                            <flux:table.column>{{ __('Products') }}</flux:table.column>
                            <flux:table.column>{{ __('Status') }}</flux:table.column>
                            <flux:table.column>{{ __('Actions') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>@forelse ($this->items as $item)
                                <flux:table.row :key="$item->id">
                                    <flux:table.cell>{{ $item->code }}</flux:table.cell>
                                    <flux:table.cell class="font-medium">{{ $item->name }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->parent?->name ?? '—' }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->products_count }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge
                                            :color="$item->is_active ? 'green' : 'zinc'">{{ $item->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">@can('Manage Products')
                                            <flux:button variant="ghost" size="xs" icon="pencil"
                                                         wire:click="editItem({{ $item->id }})"/>
                                            <flux:button variant="ghost" size="xs" icon="trash"
                                                         wire:click="confirmDelete({{ $item->id }})"/>
                                        @endcan</flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="6"
                                                     class="py-8 text-center">{{ __('No categories found.') }}</flux:table.cell>
                                </flux:table.row>
                            @endforelse</flux:table.rows>
                    </flux:table>
                @elseif ($tab === 'brands')
                    <flux:table :paginate="$this->items">
                        <flux:table.columns>
                            <flux:table.column>{{ __('Brand') }}</flux:table.column>
                            <flux:table.column>{{ __('Description') }}</flux:table.column>
                            <flux:table.column>{{ __('Products') }}</flux:table.column>
                            <flux:table.column>{{ __('Status') }}</flux:table.column>
                            <flux:table.column>{{ __('Actions') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>@forelse ($this->items as $item)
                                <flux:table.row :key="$item->id">
                                    <flux:table.cell class="font-medium">{{ $item->name }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->description ?: '—' }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->products_count }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge
                                            :color="$item->is_active ? 'green' : 'zinc'">{{ $item->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">@can('Manage Products')
                                            <flux:button variant="ghost" size="xs" icon="pencil"
                                                         wire:click="editItem({{ $item->id }})"/>
                                            <flux:button variant="ghost" size="xs" icon="trash"
                                                         wire:click="confirmDelete({{ $item->id }})"/>
                                        @endcan</flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5"
                                                     class="py-8 text-center">{{ __('No brands found.') }}</flux:table.cell>
                                </flux:table.row>
                            @endforelse</flux:table.rows>
                    </flux:table>
                @elseif ($tab === 'units')
                    <flux:table :paginate="$this->items">
                        <flux:table.columns>
                            <flux:table.column>{{ __('Unit') }}</flux:table.column>
                            <flux:table.column>{{ __('Abbreviation') }}</flux:table.column>
                            <flux:table.column>{{ __('Type') }}</flux:table.column>
                            <flux:table.column>{{ __('Decimals') }}</flux:table.column>
                            <flux:table.column>{{ __('Products') }}</flux:table.column>
                            <flux:table.column>{{ __('Status') }}</flux:table.column>
                            <flux:table.column>{{ __('Actions') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>@forelse ($this->items as $item)
                                <flux:table.row :key="$item->id">
                                    <flux:table.cell class="font-medium">{{ $item->name }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->abbreviation }}</flux:table.cell>
                                    <flux:table.cell>{{ ucfirst($item->unit_type) }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->decimal_places }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->products_count }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge
                                            :color="$item->is_active ? 'green' : 'zinc'">{{ $item->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">@can('Manage Products')
                                            <flux:button variant="ghost" size="xs" icon="pencil"
                                                         wire:click="editItem({{ $item->id }})"/>
                                            <flux:button variant="ghost" size="xs" icon="trash"
                                                         wire:click="confirmDelete({{ $item->id }})"/>
                                        @endcan</flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="7"
                                                     class="py-8 text-center">{{ __('No units found.') }}</flux:table.cell>
                                </flux:table.row>
                            @endforelse</flux:table.rows>
                    </flux:table>
                @elseif ($tab === 'price-lists')
                    <flux:table :paginate="$this->items">
                        <flux:table.columns>
                            <flux:table.column>{{ __('Price List') }}</flux:table.column>
                            <flux:table.column>{{ __('Code') }}</flux:table.column>
                            <flux:table.column>{{ __('Currency') }}</flux:table.column>
                            <flux:table.column>{{ __('Product Prices') }}</flux:table.column>
                            <flux:table.column>{{ __('Default') }}</flux:table.column>
                            <flux:table.column>{{ __('Status') }}</flux:table.column>
                            <flux:table.column>{{ __('Actions') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>@forelse ($this->items as $item)
                                <flux:table.row :key="$item->id">
                                    <flux:table.cell class="font-medium">{{ $item->name }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->code }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->currency_code }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->product_prices_count }}</flux:table.cell>
                                    <flux:table.cell>@if ($item->is_default)
                                            <flux:badge color="blue">{{ __('Default') }}</flux:badge>
                                        @else
                                            —
                                        @endif</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge
                                            :color="$item->is_active ? 'green' : 'zinc'">{{ $item->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">@can('Manage Products')
                                            <flux:button variant="ghost" size="xs" icon="pencil"
                                                         wire:click="editItem({{ $item->id }})"/>
                                            <flux:button variant="ghost" size="xs" icon="trash"
                                                         wire:click="confirmDelete({{ $item->id }})"/>
                                        @endcan</flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="7"
                                                     class="py-8 text-center">{{ __('No price lists found.') }}</flux:table.cell>
                                </flux:table.row>
                            @endforelse</flux:table.rows>
                    </flux:table>
                @else
                    <flux:table :paginate="$this->items">
                        <flux:table.columns>
                            <flux:table.column>{{ __('SKU / Barcode') }}</flux:table.column>
                            <flux:table.column>{{ __('Product') }}</flux:table.column>
                            <flux:table.column>{{ __('Category / Brand') }}</flux:table.column>
                            <flux:table.column>{{ __('Base Unit') }}</flux:table.column>
                            <flux:table.column>{{ __('Retail / Wholesale') }}</flux:table.column>
                            <flux:table.column>{{ __('Inventory') }}</flux:table.column>
                            <flux:table.column>{{ __('Status') }}</flux:table.column>
                            <flux:table.column>{{ __('Actions') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>@forelse ($this->items as $item)
                                <flux:table.row :key="$item->id">
                                    <flux:table.cell>
                                        <div
                                            class="font-mono text-sm">{{ $item->sku }}</div>@if ($item->barcodes->isNotEmpty())
                                            <div
                                                class="text-xs text-zinc-500">{{ $item->barcodes->pluck('barcode')->join(', ') }}</div>
                                        @endif</flux:table.cell>
                                    <flux:table.cell class="font-medium">{{ $item->name }}</flux:table.cell>
                                    <flux:table.cell>
                                        <div>{{ $item->category?->name ?? '—' }}</div>
                                        <div class="text-sm text-zinc-500">{{ $item->brand?->name ?? '—' }}</div>
                                    </flux:table.cell>
                                    <flux:table.cell>{{ $item->baseUnit->abbreviation }}</flux:table.cell>
                                    <flux:table.cell>@foreach ($item->prices->take(2) as $price)
                                            <div>{{ $price->priceList->name }}
                                                : {{ $price->unit->abbreviation }} {{ number_format((float) $price->selling_price, 2) }}</div>
                                        @endforeach@if ($item->prices->isEmpty())
                                            —
                                        @endif</flux:table.cell>
                                    <flux:table.cell>{{ $item->track_inventory ? __('Tracked') : __('Not tracked') }}
                                        <div class="text-xs text-zinc-500">{{ __('Reorder') }}
                                            : {{ $item->reorder_level }}</div>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge
                                            :color="$item->is_active ? 'green' : 'zinc'">{{ $item->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">@can('Manage Products')
                                            <flux:button variant="ghost" size="xs" icon="pencil"
                                                         :href="route('admin.products.edit', ['product' => $item->id])"
                                                         wire:navigate/>
                                            <flux:button variant="ghost" size="xs" icon="trash"
                                                         wire:click="confirmDelete({{ $item->id }})"/>
                                        @endcan</flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="8"
                                                     class="py-8 text-center">{{ __('No products found.') }}</flux:table.cell>
                                </flux:table.row>
                            @endforelse</flux:table.rows>
                    </flux:table>
                @endif
            </div>
        </flux:card>
    @endunless

    @if ($formMode)
        <div
            class="mx-auto w-full max-w-5xl rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            @else
                <flux:modal name="catalog-item-modal" class="w-full max-w-5xl" @close="resetForm">
                    @endif
                    <form wire:submit="saveItem" class="space-y-6">
                        @if (! $formMode)
                            <div>
                                <flux:heading
                                    size="lg">{{ $editing ? __('Edit :item', ['item' => match ($tab) {'categories' => __('Category'), 'brands' => __('Brand'), 'units' => __('Unit'), 'price-lists' => __('Price List'), default => __('Product')}]) : __('Create :item', ['item' => match ($tab) {'categories' => __('Category'), 'brands' => __('Brand'), 'units' => __('Unit'), 'price-lists' => __('Price List'), default => __('Product')}]) }}</flux:heading>
                            </div>
                        @endif
                        @if (in_array($tab, ['categories', 'brands', 'price-lists'], true))
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <flux:field>
                                    <flux:label>{{ __('Name') }} *</flux:label>
                                    <flux:input wire:model="name"/>
                                    <flux:error name="name"/>
                                </flux:field>
                                @if (in_array($tab, ['categories', 'price-lists'], true))
                                    <flux:field>
                                        <flux:label>{{ __('Code') }} *</flux:label>
                                        <flux:input wire:model="code"/>
                                        <flux:error name="code"/>
                                    </flux:field>
                                @endif
                                @if ($tab === 'categories')
                                    <flux:field>
                                        <flux:label>{{ __('Parent category') }}</flux:label>
                                        <flux:select wire:model="parentId">
                                            <option
                                                value="">{{ __('None') }}</option>@foreach ($this->categories->where('id', '!=', $editingId) as $category)
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach</flux:select>
                                        <flux:error name="parentId"/>
                                    </flux:field>
                                @endif
                                @if ($tab === 'price-lists')
                                    <flux:field>
                                        <flux:label>{{ __('Currency code') }} *</flux:label>
                                        <flux:input wire:model="currencyCode" maxlength="3"/>
                                        <flux:error name="currencyCode"/>
                                    </flux:field>
                                @endif
                                <flux:field class="sm:col-span-2">
                                    <flux:label>{{ __('Description') }}</flux:label>
                                    <flux:textarea wire:model="description" rows="2"/>
                                    <flux:error name="description"/>
                                </flux:field>
                                @if ($tab === 'price-lists')
                                    <flux:field>
                                        <flux:checkbox wire:model="isDefault" :label="__('Default price list')"/>
                                        <flux:error name="isDefault"/>
                                    </flux:field>
                                @endif
                                <flux:field>
                                    <flux:checkbox wire:model="isActive" :label="__('Active')"/>
                                    <flux:error name="isActive"/>
                                </flux:field>
                            </div>
                        @elseif ($tab === 'units')
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <flux:field>
                                    <flux:label>{{ __('Unit name') }} *</flux:label>
                                    <flux:input wire:model="name"/>
                                    <flux:error name="name"/>
                                </flux:field>
                                <flux:field>
                                    <flux:label>{{ __('Abbreviation') }} *</flux:label>
                                    <flux:input wire:model="abbreviation"/>
                                    <flux:error name="abbreviation"/>
                                </flux:field>
                                <flux:field>
                                    <flux:label>{{ __('Unit type') }} *</flux:label>
                                    <flux:input wire:model="unitType"
                                                placeholder="{{ __('e.g. quantity, weight, volume') }}"/>
                                    <flux:error name="unitType"/>
                                </flux:field>
                                <flux:field>
                                    <flux:label>{{ __('Decimal places') }}</flux:label>
                                    <flux:input wire:model="decimalPlaces" type="number" min="0" max="6"/>
                                    <flux:error name="decimalPlaces"/>
                                </flux:field>
                                <flux:field>
                                    <flux:checkbox wire:model="isActive" :label="__('Active')"/>
                                </flux:field>
                            </div>
                        @else
                            <div class="space-y-5">
                                <section class="space-y-3">
                                    <flux:heading>{{ __('Product Information') }}</flux:heading>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <flux:field>
                                            <flux:label>{{ __('Product name') }} *</flux:label>
                                            <flux:input wire:model="name"/>
                                            <flux:error name="name"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('SKU') }}</flux:label>
                                            <flux:input
                                                :value="$editing ? $sku : __('Generated automatically when saved')"
                                                disabled/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('Category') }}</flux:label>
                                            <flux:select wire:model="categoryId">
                                                <option
                                                    value="">{{ __('Uncategorized') }}</option>@foreach ($this->categories as $category)
                                                    <option
                                                        value="{{ $category->id }}">{{ $category->name }}{{ $category->is_active ? '' : ' — '.__('Inactive') }}</option>
                                                @endforeach</flux:select>
                                            <flux:error name="categoryId"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('Brand') }}</flux:label>
                                            <flux:select wire:model="brandId">
                                                <option
                                                    value="">{{ __('No brand') }}</option>@foreach ($this->brands as $brand)
                                                    <option
                                                        value="{{ $brand->id }}">{{ $brand->name }}{{ $brand->is_active ? '' : ' — '.__('Inactive') }}</option>
                                                @endforeach</flux:select>
                                            <flux:error name="brandId"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('Base unit') }} *</flux:label>
                                            <flux:select wire:model="baseUnitId">
                                                <option
                                                    value="">{{ __('Select a unit') }}</option>@foreach ($this->units as $unit)
                                                    <option value="{{ $unit->id }}">{{ $unit->name }}
                                                        ({{ $unit->abbreviation }}
                                                        ){{ $unit->is_active ? '' : ' — '.__('Inactive') }}</option>
                                                @endforeach</flux:select>
                                            <flux:error name="baseUnitId"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('Manufacturer code') }}</flux:label>
                                            <flux:input wire:model="manufacturerCode"/>
                                            <flux:error name="manufacturerCode"/>
                                        </flux:field>
                                        <flux:field class="sm:col-span-2">
                                            <flux:label>{{ __('Description') }}</flux:label>
                                            <flux:textarea wire:model="description" rows="2"/>
                                            <flux:error name="description"/>
                                        </flux:field>
                                    </div>
                                </section>
                                <section class="space-y-3">
                                    <flux:heading>{{ __('Inventory Settings') }}</flux:heading>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <flux:field>
                                            <flux:checkbox wire:model="trackInventory" :label="__('Track inventory')"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:checkbox wire:model="allowNegativeStock"
                                                           :label="__('Allow negative stock')"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('Reorder level') }}</flux:label>
                                            <flux:input wire:model="reorderLevel" type="number" min="0"
                                                        step="0.000001"/>
                                            <flux:error name="reorderLevel"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('Minimum stock') }}</flux:label>
                                            <flux:input wire:model="minimumStock" type="number" min="0"
                                                        step="0.000001"/>
                                            <flux:error name="minimumStock"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:label>{{ __('Maximum stock') }}</flux:label>
                                            <flux:input wire:model="maximumStock" type="number" min="0"
                                                        step="0.000001"/>
                                            <flux:error name="maximumStock"/>
                                        </flux:field>
                                        <flux:field>
                                            <flux:checkbox wire:model="isActive" :label="__('Active')"/>
                                        </flux:field>
                                    </div>
                                </section>
                                <section class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <flux:heading>{{ __('Barcodes') }}</flux:heading>
                                            <flux:text size="sm"
                                                       variant="subtle">{{ __('Assign a barcode to a product unit. At most one may be primary.') }}</flux:text>
                                        </div>
                                        <flux:button type="button" size="sm" variant="ghost" icon="plus"
                                                     wire:click="addBarcode">{{ __('Add barcode') }}</flux:button>
                                    </div>
                                    @foreach ($barcodes as $index => $barcode)
                                        <div
                                            class="grid grid-cols-1 items-end gap-3 rounded-lg border p-3 sm:grid-cols-[1fr_1fr_auto_auto]">
                                            <flux:field>
                                                <flux:label>{{ __('Barcode') }}</flux:label>
                                                <flux:input wire:model="barcodes.{{ $index }}.barcode"/>
                                                <flux:error name="barcodes.{{ $index }}.barcode"/>
                                            </flux:field>
                                            <flux:field>
                                                <flux:label>{{ __('Unit') }}</flux:label>
                                                <flux:select wire:model="barcodes.{{ $index }}.unit_id">
                                                    <option
                                                        value="">{{ __('Select unit') }}</option>@foreach ($this->units as $unit)
                                                        <option value="{{ $unit->id }}">{{ $unit->name }}
                                                            ({{ $unit->abbreviation }})
                                                        </option>
                                                    @endforeach</flux:select>
                                                <flux:error name="barcodes.{{ $index }}.unit_id"/>
                                            </flux:field>
                                            <flux:checkbox wire:model="barcodes.{{ $index }}.is_primary"
                                                           :label="__('Primary')"/>
                                            <flux:button type="button" variant="ghost" icon="trash"
                                                         wire:click="removeBarcode({{ $index }})"
                                                         aria-label="{{ __('Remove barcode') }}"/>
                                        </div>
                                    @endforeach
                                    <flux:error name="barcodes"/>
                                </section>
                                <section class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <flux:heading>{{ __('Unit Conversions') }}</flux:heading>
                                            <flux:text size="sm"
                                                       variant="subtle">{{ __('Conversion factor means one selected unit equals this many base units.') }}</flux:text>
                                        </div>
                                        <flux:button type="button" size="sm" variant="ghost" icon="plus"
                                                     wire:click="addConversion">{{ __('Add conversion') }}</flux:button>
                                    </div>
                                    @foreach ($conversions as $index => $conversion)
                                        <div class="space-y-3 rounded-lg border p-3">
                                            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                                <flux:field>
                                                    <flux:label>{{ __('Alternative unit') }}</flux:label>
                                                    <flux:select wire:model="conversions.{{ $index }}.unit_id">
                                                        <option
                                                            value="">{{ __('Select unit') }}</option>@foreach ($this->units as $unit)
                                                            <option value="{{ $unit->id }}">{{ $unit->name }}
                                                                ({{ $unit->abbreviation }})
                                                            </option>
                                                        @endforeach</flux:select>
                                                    <flux:error name="conversions.{{ $index }}.unit_id"/>
                                                </flux:field>
                                                <flux:field>
                                                    <flux:label>{{ __('Base units per selected unit') }}</flux:label>
                                                    <flux:input wire:model="conversions.{{ $index }}.conversion_factor"
                                                                type="number" min="0" step="0.0000000001"/>
                                                    <flux:error name="conversions.{{ $index }}.conversion_factor"/>
                                                </flux:field>
                                                <flux:button type="button" variant="ghost" icon="trash"
                                                             wire:click="removeConversion({{ $index }})"
                                                             aria-label="{{ __('Remove conversion') }}"/>
                                            </div>
                                            <div class="flex flex-wrap gap-4">
                                                <flux:checkbox wire:model="conversions.{{ $index }}.is_purchase_unit"
                                                               :label="__('Purchase unit')"/>
                                                <flux:checkbox wire:model="conversions.{{ $index }}.is_sales_unit"
                                                               :label="__('Sales unit')"/>
                                                <flux:checkbox
                                                    wire:model="conversions.{{ $index }}.is_default_purchase_unit"
                                                    :label="__('Default purchase')"/>
                                                <flux:checkbox
                                                    wire:model="conversions.{{ $index }}.is_default_sales_unit"
                                                    :label="__('Default sales')"/>
                                                <flux:checkbox wire:model="conversions.{{ $index }}.is_active"
                                                               :label="__('Active')"/>
                                            </div>
                                        </div>
                                    @endforeach
                                    <flux:error name="conversions"/>
                                </section>
                                <section class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <flux:heading>{{ __('Retail & Wholesale Prices') }}</flux:heading>
                                            <flux:text size="sm"
                                                       variant="subtle">{{ __('Add one price per price list and unit. Price list names can be Retail, Wholesale, or your own.') }}</flux:text>
                                        </div>
                                        <flux:button type="button" size="sm" variant="ghost" icon="plus"
                                                     wire:click="addPrice">{{ __('Add price') }}</flux:button>
                                    </div>
                                    @foreach ($prices as $index => $price)
                                        <div class="grid grid-cols-1 gap-3 rounded-lg border p-3 sm:grid-cols-2">
                                            <flux:field>
                                                <flux:label>{{ __('Price list') }}</flux:label>
                                                <flux:select wire:model="prices.{{ $index }}.price_list_id">
                                                    <option
                                                        value="">{{ __('Select list') }}</option>@foreach ($this->activePriceLists as $list)
                                                        <option value="{{ $list->id }}">{{ $list->name }}
                                                            ({{ $list->currency_code }})
                                                        </option>
                                                    @endforeach</flux:select>
                                                <flux:error name="prices.{{ $index }}.price_list_id"/>
                                            </flux:field>
                                            <flux:field>
                                                <flux:label>{{ __('Unit') }}</flux:label>
                                                <flux:select wire:model="prices.{{ $index }}.unit_id">
                                                    <option
                                                        value="">{{ __('Select unit') }}</option>@foreach ($this->units as $unit)
                                                        <option value="{{ $unit->id }}">{{ $unit->name }}
                                                            ({{ $unit->abbreviation }})
                                                        </option>
                                                    @endforeach</flux:select>
                                                <flux:error name="prices.{{ $index }}.unit_id"/>
                                            </flux:field>
                                            <flux:field>
                                                <flux:label>{{ __('Selling price') }}</flux:label>
                                                <flux:input wire:model="prices.{{ $index }}.selling_price" type="number"
                                                            min="0" step="0.0001"/>
                                                <flux:error name="prices.{{ $index }}.selling_price"/>
                                            </flux:field>
                                            <flux:field>
                                                <flux:label>{{ __('Minimum selling price') }}</flux:label>
                                                <flux:input wire:model="prices.{{ $index }}.minimum_selling_price"
                                                            type="number" min="0" step="0.0001"/>
                                                <flux:error name="prices.{{ $index }}.minimum_selling_price"/>
                                            </flux:field>
                                            <flux:field>
                                                <flux:label>{{ __('Valid from') }}</flux:label>
                                                <flux:input wire:model="prices.{{ $index }}.valid_from"
                                                            type="datetime-local"/>
                                            </flux:field>
                                            <flux:field>
                                                <flux:label>{{ __('Valid until') }}</flux:label>
                                                <flux:input wire:model="prices.{{ $index }}.valid_until"
                                                            type="datetime-local"/>
                                                <flux:error name="prices.{{ $index }}.valid_until"/>
                                            </flux:field>
                                            <div class="sm:col-span-2">
                                                <flux:button type="button" variant="ghost" size="sm" icon="trash"
                                                             wire:click="removePrice({{ $index }})">{{ __('Remove price') }}</flux:button>
                                            </div>
                                        </div>
                                    @endforeach
                                    <flux:error name="prices"/>
                                </section>
                            </div>
                        @endif
                        <div class="flex gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <flux:spacer/>
                            @if ($formMode)
                                <flux:button variant="ghost" :href="route('admin.catalog.products')"
                                             wire:navigate>{{ __('Cancel') }}</flux:button>
                            @else
                                <flux:modal.close>
                                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                                </flux:modal.close>
                            @endif
                            <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled"
                                         wire:target="saveItem"><span wire:loading.remove
                                                                      wire:target="saveItem">{{ $editing ? __('Save changes') : __('Create') }}</span><span
                                    wire:loading wire:target="saveItem">{{ __('Saving...') }}</span></flux:button>
                        </div>
                    </form>
                @if ($formMode)
        </div>
        @else
            </flux:modal>
    @endif

    @unless ($formMode)
        <flux:modal name="delete-catalog-item" class="md:min-w-[28rem]">
            <form wire:submit="deleteItem" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Delete Record') }}</flux:heading>
                    <flux:text
                        class="mt-2">{{ __('Delete :name? Records in use cannot be deleted.', ['name' => $deletingName]) }}</flux:text>
                    <flux:error name="delete"/>
                </div>
                <div class="flex gap-2">
                    <flux:spacer/>
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="danger">{{ __('Delete') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endunless
</div>
