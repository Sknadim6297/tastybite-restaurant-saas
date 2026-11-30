@php
    $inventoryRoute = request()->route()->getName();
    $inventoryTabs = [];

    if (str_starts_with($inventoryRoute, 'restaurant.inventory.items.')
        || str_starts_with($inventoryRoute, 'restaurant.inventory.categories.')
        || str_starts_with($inventoryRoute, 'restaurant.inventory.units.')) {
        $activeInventoryTab = match (true) {
            str_starts_with($inventoryRoute, 'restaurant.inventory.categories.') => 'categories',
            default => 'items',
        };
        $inventoryTabs = [
            ['key' => 'items', 'label' => 'Item Master', 'href' => route('restaurant.inventory.items.index')],
            ['key' => 'categories', 'label' => 'Item Categories', 'href' => route('restaurant.inventory.categories.index')],
        ];
        $inventoryTabLabel = 'Item master';
    } elseif (str_starts_with($inventoryRoute, 'restaurant.inventory.stock.')) {
        $activeInventoryTab = request()->routeIs('restaurant.inventory.stock.overview') ? 'overview' : request()->query('kind', 'opening');
        $inventoryTabs = [
            ['key' => 'overview', 'label' => 'Stock Overview', 'href' => route('restaurant.inventory.stock.overview')],
            ['key' => 'opening', 'label' => 'Opening Stock', 'href' => route('restaurant.inventory.stock.create', ['kind' => 'opening'])],
            ['key' => 'adjustment', 'label' => 'Adjustments', 'href' => route('restaurant.inventory.stock.create', ['kind' => 'adjustment'])],
        ];
        $inventoryTabLabel = 'Stock management';
    } elseif (str_starts_with($inventoryRoute, 'restaurant.inventory.counts.')
        || str_starts_with($inventoryRoute, 'restaurant.inventory.wastage.')
        || $inventoryRoute === 'restaurant.inventory.batches'
        || str_starts_with($inventoryRoute, 'restaurant.inventory.recipes.')
        || str_starts_with($inventoryRoute, 'restaurant.inventory.vendor-mappings.')
        || in_array($inventoryRoute, ['restaurant.inventory.ledger', 'restaurant.inventory.reports', 'restaurant.inventory.settings'], true)) {
        $activeInventoryTab = match (true) {
            $inventoryRoute === 'restaurant.inventory.ledger' => 'ledger',
            $inventoryRoute === 'restaurant.inventory.settings' => 'settings',
            str_starts_with($inventoryRoute, 'restaurant.inventory.recipes.') => 'recipes',
            str_starts_with($inventoryRoute, 'restaurant.inventory.counts.') => 'counts',
            str_starts_with($inventoryRoute, 'restaurant.inventory.wastage.') => 'wastage',
            $inventoryRoute === 'restaurant.inventory.batches' => 'expiry',
            str_starts_with($inventoryRoute, 'restaurant.inventory.vendor-mappings.') => 'mapping',
            default => 'reports',
        };
        $inventoryTabs = [
            ['key' => 'ledger', 'label' => 'Stock History', 'href' => route('restaurant.inventory.ledger')],
            ['key' => 'reports', 'label' => 'Reports', 'href' => route('restaurant.inventory.reports', request()->only(['report', 'date_from', 'date_to', 'item_id', 'category_id', 'movement_type', 'vendor_id']))],
            ['key' => 'counts', 'label' => 'Stock Counts', 'href' => route('restaurant.inventory.counts.index')],
            ['key' => 'wastage', 'label' => 'Wastage', 'href' => route('restaurant.inventory.wastage.index')],
            ['key' => 'expiry', 'label' => 'Batches', 'href' => route('restaurant.inventory.batches')],
            ['key' => 'recipes', 'label' => 'Recipes', 'href' => route('restaurant.inventory.recipes.index')],
            ['key' => 'mapping', 'label' => 'Vendor Mapping', 'href' => route('restaurant.inventory.vendor-mappings.index')],
            ['key' => 'settings', 'label' => 'Settings', 'href' => route('restaurant.inventory.settings')],
        ];
        $inventoryTabLabel = 'Inventory reports';
    }
@endphp

@if($inventoryTabs)
    <nav class="inventory-workspace-tabs" role="tablist" aria-label="{{ $inventoryTabLabel }}">
        @foreach($inventoryTabs as $tab)
            <a
                id="inventory-tab-{{ $tab['key'] }}"
                href="{{ $tab['href'] }}"
                role="tab"
                aria-selected="{{ $activeInventoryTab === $tab['key'] ? 'true' : 'false' }}"
                aria-current="{{ $activeInventoryTab === $tab['key'] ? 'page' : 'false' }}"
                tabindex="{{ $activeInventoryTab === $tab['key'] ? '0' : '-1' }}"
                @class(['is-active' => $activeInventoryTab === $tab['key']])
            >{{ $tab['label'] }}</a>
        @endforeach
    </nav>
@endif
