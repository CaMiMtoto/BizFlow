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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public string $sku = '';

    public string $name = '';

    public ?string $description = null;

    public ?int $categoryId = null;

    public ?int $brandId = null;

    public ?int $baseUnitId = null;

    public ?string $manufacturerCode = null;

    public bool $trackInventory = true;

    public bool $allowNegativeStock = false;

    public string $reorderLevel = '0';

    public string $minimumStock = '0';

    public ?string $maximumStock = null;

    public bool $isActive = true;

    /** @var array<int, array<string, mixed>> */
    public array $barcodes = [];

    /** @var array<int, array<string, mixed>> */
    public array $conversions = [];

    /** @var array<int, array<string, mixed>> */
    public array $prices = [];

    public function mount(): void
    {
        $this->authorize(AppPermission::MANAGE_PRODUCTS);

        $productId = request()->route('product');

        if ($productId === null) {
            $this->barcodes = [$this->emptyBarcode()];
            $this->conversions = [$this->emptyConversion()];
            $this->prices = [$this->emptyPrice()];

            return;
        }

        $this->loadProduct((int) $productId);
    }

    /** @return Collection<int, ProductCategory> */
    #[Computed]
    public function categories(): Collection
    {
        return ProductCategory::query()->orderBy('name')->get(['id', 'name', 'is_active']);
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
    public function priceLists(): Collection
    {
        return PriceList::query()->orderBy('name')->get(['id', 'name', 'currency_code', 'is_active']);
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

    public function save(): void
    {
        $this->authorize(AppPermission::MANAGE_PRODUCTS);
        $this->resetValidation();
        $this->discardEmptyRows();
        $validated = $this->validate($this->rules());
        $unitIds = $this->validateProductDetails($validated);

        DB::transaction(function () use ($validated, $unitIds): void {
            $product = $this->productId === null
                ? new Product
                : Product::query()->findOrFail($this->productId);

            $product->fill([
                'name' => trim($validated['name']),
                'description' => $this->nullableText($validated['description']),
                'category_id' => $validated['categoryId'],
                'brand_id' => $validated['brandId'],
                'base_unit_id' => $validated['baseUnitId'],
                'manufacturer_code' => $this->nullableText($validated['manufacturerCode']),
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

        session()->flash('message', $this->productId === null
            ? __('Product created successfully.')
            : __('Product updated successfully.'));

        $this->redirectRoute('admin.catalog.products');
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'categoryId' => ['nullable', 'integer', Rule::exists('product_categories', 'id')],
            'brandId' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'baseUnitId' => ['required', 'integer', Rule::exists('unit_of_measures', 'id')],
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
            'barcodes.*.unit_id' => ['required', 'integer', Rule::exists('unit_of_measures', 'id')],
            'barcodes.*.is_primary' => ['nullable', 'boolean'],
            'conversions' => ['array'],
            'conversions.*.id' => ['nullable', 'integer'],
            'conversions.*.unit_id' => ['required', 'integer', Rule::exists('unit_of_measures', 'id')],
            'conversions.*.conversion_factor' => ['required', 'numeric', 'gt:0'],
            'conversions.*.is_purchase_unit' => ['nullable', 'boolean'],
            'conversions.*.is_sales_unit' => ['nullable', 'boolean'],
            'conversions.*.is_default_purchase_unit' => ['nullable', 'boolean'],
            'conversions.*.is_default_sales_unit' => ['nullable', 'boolean'],
            'conversions.*.is_active' => ['nullable', 'boolean'],
            'prices' => ['array'],
            'prices.*.id' => ['nullable', 'integer'],
            'prices.*.price_list_id' => ['required', 'integer', Rule::exists('price_lists', 'id')],
            'prices.*.unit_id' => ['required', 'integer', Rule::exists('unit_of_measures', 'id')],
            'prices.*.selling_price' => ['required', 'numeric', 'min:0'],
            'prices.*.minimum_selling_price' => ['nullable', 'numeric', 'min:0'],
            'prices.*.valid_from' => ['nullable', 'date'],
            'prices.*.valid_until' => ['nullable', 'date'],
        ];
    }

    /** @param array<string, mixed> $validated
     * @return list<int>
     */
    private function validateProductDetails(array $validated): array
    {
        $barcodes = array_map(fn (array $row): string => trim($row['barcode']), $this->barcodes);
        if (count(array_unique($barcodes)) !== count($barcodes)) {
            $this->addError('barcodes', __('A barcode may only be assigned once to this product.'));
        }

        if (count(array_filter($this->barcodes, fn (array $row): bool => (bool) ($row['is_primary'] ?? false))) > 1) {
            $this->addError('barcodes', __('Only one barcode can be primary.'));
        }

        foreach ($this->barcodes as $index => $row) {
            $duplicate = ProductBarcode::query()
                ->where('barcode', trim($row['barcode']))
                ->when(isset($row['id']), fn (Builder $query) => $query->whereKeyNot((int) $row['id']))
                ->exists();

            if ($duplicate) {
                $this->addError("barcodes.{$index}.barcode", __('This barcode is already assigned.'));
            }
        }

        $priceKeys = array_map(fn (array $row): string => $row['price_list_id'].'-'.$row['unit_id'], $this->prices);
        if (count(array_unique($priceKeys)) !== count($priceKeys)) {
            $this->addError('prices', __('Each price list and unit combination can only be entered once.'));
        }

        $conversionUnitIds = array_map(fn (array $row): int => (int) $row['unit_id'], $this->conversions);
        if (count(array_unique($conversionUnitIds)) !== count($conversionUnitIds)
            || in_array((int) $validated['baseUnitId'], $conversionUnitIds, true)) {
            $this->addError('conversions', __('Choose a different unit for each conversion; the base unit needs no conversion.'));
        }

        $unitIds = array_values(array_unique(array_merge([(int) $validated['baseUnitId']], $conversionUnitIds)));
        $unitTypes = UnitOfMeasure::query()->whereIn('id', $unitIds)->pluck('unit_type')->unique();
        if ($unitTypes->count() !== 1) {
            $this->addError('conversions', __('Product units must all use the same unit type.'));
        }

        foreach (array_merge($this->barcodes, $this->prices) as $row) {
            if (! in_array((int) $row['unit_id'], $unitIds, true)) {
                $this->addError('prices', __('Barcode and price units must be the base unit or a conversion unit.'));
                break;
            }
        }

        foreach ($this->prices as $index => $row) {
            if (($row['minimum_selling_price'] ?? '') !== ''
                && (float) $row['minimum_selling_price'] > (float) $row['selling_price']) {
                $this->addError("prices.{$index}.minimum_selling_price", __('Minimum selling price cannot exceed the selling price.'));
            }

            if (($row['valid_from'] ?? '') !== '' && ($row['valid_until'] ?? '') !== ''
                && strtotime($row['valid_until']) < strtotime($row['valid_from'])) {
                $this->addError("prices.{$index}.valid_until", __('The end date must be on or after the start date.'));
            }
        }

        if (count(array_filter($this->conversions, fn (array $row): bool => (bool) ($row['is_default_purchase_unit'] ?? false))) > 1
            || count(array_filter($this->conversions, fn (array $row): bool => (bool) ($row['is_default_sales_unit'] ?? false))) > 1) {
            $this->addError('conversions', __('Choose no more than one default purchase and sales unit.'));
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            throw ValidationException::withMessages($this->getErrorBag()->messages());
        }

        return $unitIds;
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
        $submittedIds = array_filter(array_map(fn (array $row): ?int => isset($row['id']) ? (int) $row['id'] : null, $this->prices));
        $product->prices()->whereNotIn('id', $submittedIds ?: [0])->delete();
        $keptIds = [];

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

    private function loadProduct(int $id): void
    {
        $product = Product::query()->with(['barcodes', 'unitConversions', 'prices'])->findOrFail($id);
        $this->productId = $product->id;
        $this->name = $product->name;
        $this->description = $product->description;
        $this->categoryId = $product->category_id;
        $this->brandId = $product->brand_id;
        $this->baseUnitId = $product->base_unit_id;
        $this->sku = $product->sku;
        $this->manufacturerCode = $product->manufacturer_code;
        $this->trackInventory = $product->track_inventory;
        $this->allowNegativeStock = $product->allow_negative_stock;
        $this->reorderLevel = (string) $product->reorder_level;
        $this->minimumStock = (string) $product->minimum_stock;
        $this->maximumStock = $product->maximum_stock === null ? null : (string) $product->maximum_stock;
        $this->isActive = $product->is_active;
        $this->barcodes = $product->barcodes->map(fn (ProductBarcode $barcode): array => [
            'id' => $barcode->id,
            'barcode' => $barcode->barcode,
            'unit_id' => $barcode->unit_id,
            'is_primary' => $barcode->is_primary,
        ])->all() ?: [$this->emptyBarcode()];
        $this->conversions = $product->unitConversions->map(fn (ProductUnitConversion $conversion): array => [
            'id' => $conversion->id,
            'unit_id' => $conversion->unit_id,
            'conversion_factor' => (string) $conversion->conversion_factor,
            'is_purchase_unit' => $conversion->is_purchase_unit,
            'is_sales_unit' => $conversion->is_sales_unit,
            'is_default_purchase_unit' => $conversion->is_default_purchase_unit,
            'is_default_sales_unit' => $conversion->is_default_sales_unit,
            'is_active' => $conversion->is_active,
        ])->all() ?: [$this->emptyConversion()];
        $this->prices = $product->prices->map(fn (ProductPrice $price): array => [
            'id' => $price->id,
            'price_list_id' => $price->price_list_id,
            'unit_id' => $price->unit_id,
            'selling_price' => (string) $price->selling_price,
            'minimum_selling_price' => $price->minimum_selling_price === null ? '' : (string) $price->minimum_selling_price,
            'valid_from' => $price->valid_from?->format('Y-m-d\TH:i') ?? '',
            'valid_until' => $price->valid_until?->format('Y-m-d\TH:i') ?? '',
        ])->all() ?: [$this->emptyPrice()];
    }

    private function discardEmptyRows(): void
    {
        $this->barcodes = array_values(array_filter(
            $this->barcodes,
            fn (array $row): bool => trim((string) ($row['barcode'] ?? '')) !== '',
        ));
        $this->conversions = array_values(array_filter(
            $this->conversions,
            fn (array $row): bool => ($row['unit_id'] ?? '') !== '' || ($row['conversion_factor'] ?? '') !== '',
        ));
        $this->prices = array_values(array_filter(
            $this->prices,
            fn (array $row): bool => ($row['price_list_id'] ?? '') !== '' || ($row['selling_price'] ?? '') !== '',
        ));
    }

    private function nullableText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** @return array{barcode: string, unit_id: string, is_primary: bool} */
    private function emptyBarcode(): array
    {
        return ['barcode' => '', 'unit_id' => '', 'is_primary' => false];
    }

    /** @return array{unit_id: string, conversion_factor: string, is_purchase_unit: bool, is_sales_unit: bool, is_default_purchase_unit: bool, is_default_sales_unit: bool, is_active: bool} */
    private function emptyConversion(): array
    {
        return [
            'unit_id' => '',
            'conversion_factor' => '',
            'is_purchase_unit' => false,
            'is_sales_unit' => false,
            'is_default_purchase_unit' => false,
            'is_default_sales_unit' => false,
            'is_active' => true,
        ];
    }

    /** @return array{price_list_id: string, unit_id: string, selling_price: string, minimum_selling_price: string, valid_from: string, valid_until: string} */
    private function emptyPrice(): array
    {
        return [
            'price_list_id' => '',
            'unit_id' => '',
            'selling_price' => '',
            'minimum_selling_price' => '',
            'valid_from' => '',
            'valid_until' => '',
        ];
    }
};
?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.dashboard') }}" icon="home" wire:navigate>{{ __('Admin') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item href="{{ route('admin.catalog.products') }}" wire:navigate>{{ __('Products') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $productId === null ? __('Add Product') : __('Edit Product') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div>
        <flux:heading size="xl" level="2">{{ $productId === null ? __('Add Product') : __('Edit Product') }}</flux:heading>
        <flux:text size="lg" variant="subtle">{{ __('Set up product details, units, barcodes and prices.') }}</flux:text>
    </div>

    <form wire:submit="save" class="space-y-6">
        <flux:card class="space-y-4">
            <flux:heading>{{ __('Product Information') }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>{{ __('Product name') }} *</flux:label>
                    <flux:input wire:model="name" />
                    <flux:error name="name" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('SKU') }}</flux:label>
                    <flux:input :value="$productId ? $sku : __('Generated automatically when saved')" disabled />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Category') }}</flux:label>
                    <flux:select wire:model="categoryId">
                        <option value="">{{ __('Uncategorized') }}</option>
                        @foreach ($this->categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}{{ $category->is_active ? '' : ' — '.__('Inactive') }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="categoryId" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Brand') }}</flux:label>
                    <flux:select wire:model="brandId">
                        <option value="">{{ __('No brand') }}</option>
                        @foreach ($this->brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->name }}{{ $brand->is_active ? '' : ' — '.__('Inactive') }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="brandId" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Base unit') }} *</flux:label>
                    <flux:select wire:model="baseUnitId">
                        <option value="">{{ __('Select a unit') }}</option>
                        @foreach ($this->units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->abbreviation }}){{ $unit->is_active ? '' : ' — '.__('Inactive') }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="baseUnitId" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Manufacturer code') }}</flux:label>
                    <flux:input wire:model="manufacturerCode" />
                    <flux:error name="manufacturerCode" />
                </flux:field>
                <flux:field class="sm:col-span-2">
                    <flux:label>{{ __('Description') }}</flux:label>
                    <flux:textarea wire:model="description" rows="2" />
                    <flux:error name="description" />
                </flux:field>
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading>{{ __('Inventory Settings') }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:checkbox wire:model="trackInventory" :label="__('Track inventory')" />
                <flux:checkbox wire:model="allowNegativeStock" :label="__('Allow negative stock')" />
                <flux:field>
                    <flux:label>{{ __('Reorder level') }}</flux:label>
                    <flux:input wire:model="reorderLevel" type="number" min="0" step="0.000001" />
                    <flux:error name="reorderLevel" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Minimum stock') }}</flux:label>
                    <flux:input wire:model="minimumStock" type="number" min="0" step="0.000001" />
                    <flux:error name="minimumStock" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Maximum stock') }}</flux:label>
                    <flux:input wire:model="maximumStock" type="number" min="0" step="0.000001" />
                    <flux:error name="maximumStock" />
                </flux:field>
                <flux:checkbox wire:model="isActive" :label="__('Active')" />
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <flux:heading>{{ __('Barcodes') }}</flux:heading>
                    <flux:text size="sm" variant="subtle">{{ __('Assign barcodes to product units. One barcode can be primary.') }}</flux:text>
                </div>
                <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addBarcode">{{ __('Add barcode') }}</flux:button>
            </div>
            @foreach ($barcodes as $index => $barcode)
                <div wire:key="barcode-{{ $index }}" class="grid items-end gap-3 rounded-lg border p-3 sm:grid-cols-[1fr_1fr_auto_auto]">
                    <flux:field>
                        <flux:label>{{ __('Barcode') }}</flux:label>
                        <flux:input wire:model="barcodes.{{ $index }}.barcode" />
                        <flux:error name="barcodes.{{ $index }}.barcode" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Unit') }}</flux:label>
                        <flux:select wire:model="barcodes.{{ $index }}.unit_id">
                            <option value="">{{ __('Select unit') }}</option>
                            @foreach ($this->units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="barcodes.{{ $index }}.unit_id" />
                    </flux:field>
                    <flux:checkbox wire:model="barcodes.{{ $index }}.is_primary" :label="__('Primary')" />
                    <flux:button type="button" variant="ghost" icon="trash" wire:click="removeBarcode({{ $index }})" aria-label="{{ __('Remove barcode') }}" />
                </div>
            @endforeach
            <flux:error name="barcodes" />
        </flux:card>

        <flux:card class="space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <flux:heading>{{ __('Unit Conversions') }}</flux:heading>
                    <flux:text size="sm" variant="subtle">{{ __('Conversion factor means one selected unit equals this many base units.') }}</flux:text>
                </div>
                <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addConversion">{{ __('Add conversion') }}</flux:button>
            </div>
            @foreach ($conversions as $index => $conversion)
                <div wire:key="conversion-{{ $index }}" class="space-y-3 rounded-lg border p-3">
                    <div class="grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]">
                        <flux:field>
                            <flux:label>{{ __('Alternative unit') }}</flux:label>
                            <flux:select wire:model="conversions.{{ $index }}.unit_id">
                                <option value="">{{ __('Select unit') }}</option>
                                @foreach ($this->units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                                @endforeach
                            </flux:select>
                            <flux:error name="conversions.{{ $index }}.unit_id" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('Base units per selected unit') }}</flux:label>
                            <flux:input wire:model="conversions.{{ $index }}.conversion_factor" type="number" min="0" step="0.0000000001" />
                            <flux:error name="conversions.{{ $index }}.conversion_factor" />
                        </flux:field>
                        <flux:button type="button" variant="ghost" icon="trash" wire:click="removeConversion({{ $index }})" aria-label="{{ __('Remove conversion') }}" />
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <flux:checkbox wire:model="conversions.{{ $index }}.is_purchase_unit" :label="__('Purchase unit')" />
                        <flux:checkbox wire:model="conversions.{{ $index }}.is_sales_unit" :label="__('Sales unit')" />
                        <flux:checkbox wire:model="conversions.{{ $index }}.is_default_purchase_unit" :label="__('Default purchase')" />
                        <flux:checkbox wire:model="conversions.{{ $index }}.is_default_sales_unit" :label="__('Default sales')" />
                        <flux:checkbox wire:model="conversions.{{ $index }}.is_active" :label="__('Active')" />
                    </div>
                </div>
            @endforeach
            <flux:error name="conversions" />
        </flux:card>

        <flux:card class="space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <flux:heading>{{ __('Prices') }}</flux:heading>
                    <flux:text size="sm" variant="subtle">{{ __('Set retail, wholesale, or other prices by price list and unit.') }}</flux:text>
                </div>
                <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addPrice">{{ __('Add price') }}</flux:button>
            </div>
            @foreach ($prices as $index => $price)
                <div wire:key="price-{{ $index }}" class="grid gap-3 rounded-lg border p-3 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>{{ __('Price list') }}</flux:label>
                        <flux:select wire:model="prices.{{ $index }}.price_list_id">
                            <option value="">{{ __('Select price list') }}</option>
                            @foreach ($this->priceLists as $priceList)
                                <option value="{{ $priceList->id }}">{{ $priceList->name }} ({{ $priceList->currency_code }}){{ $priceList->is_active ? '' : ' — '.__('Inactive') }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="prices.{{ $index }}.price_list_id" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Unit') }}</flux:label>
                        <flux:select wire:model="prices.{{ $index }}.unit_id">
                            <option value="">{{ __('Select unit') }}</option>
                            @foreach ($this->units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="prices.{{ $index }}.unit_id" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Selling price') }}</flux:label>
                        <flux:input wire:model="prices.{{ $index }}.selling_price" type="number" min="0" step="0.0001" />
                        <flux:error name="prices.{{ $index }}.selling_price" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Minimum selling price') }}</flux:label>
                        <flux:input wire:model="prices.{{ $index }}.minimum_selling_price" type="number" min="0" step="0.0001" />
                        <flux:error name="prices.{{ $index }}.minimum_selling_price" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Valid from') }}</flux:label>
                        <flux:input wire:model="prices.{{ $index }}.valid_from" type="datetime-local" />
                        <flux:error name="prices.{{ $index }}.valid_from" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Valid until') }}</flux:label>
                        <flux:input wire:model="prices.{{ $index }}.valid_until" type="datetime-local" />
                        <flux:error name="prices.{{ $index }}.valid_until" />
                    </flux:field>
                    <div class="sm:col-span-2">
                        <flux:button type="button" size="sm" variant="ghost" icon="trash" wire:click="removePrice({{ $index }})">{{ __('Remove price') }}</flux:button>
                    </div>
                </div>
            @endforeach
            <flux:error name="prices" />
        </flux:card>

        <div class="flex flex-wrap justify-end gap-2">
            <flux:button variant="ghost" :href="route('admin.catalog.products')" wire:navigate>{{ __('Cancel') }}</flux:button>
            <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $productId === null ? __('Create Product') : __('Save Changes') }}</span>
                <span wire:loading wire:target="save">{{ __('Saving...') }}</span>
            </flux:button>
        </div>
    </form>
</div>
