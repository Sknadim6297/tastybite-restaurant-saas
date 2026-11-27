@extends('layouts.restaurant-admin')

@section('title', 'Kitchen Masters')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen locations</span>
            <h1>Kitchen masters</h1>
            <p>Each kitchen is linked to a dedicated inventory location for Main Store material issues.</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('restaurant.kitchen-inventory.kitchens.create') }}">Add kitchen</a>
        </div>
    </div>

    <section class="panel-card">
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Inventory location</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kitchens as $kitchen)
                        <tr>
                            <td>{{ $kitchen->name }}</td>
                            <td>{{ $kitchen->code }}</td>
                            <td>{{ $kitchen->location?->name }} <span class="muted">({{ $kitchen->location?->code }})</span></td>
                            <td><span class="status-pill status-{{ $kitchen->status }}">{{ str($kitchen->status)->title() }}</span></td>
                            <td class="table-actions">
                                <a href="{{ route('restaurant.kitchen-inventory.kitchens.edit', $kitchen) }}">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <h3>No kitchens yet</h3>
                                    <p>Create a kitchen master to allocate Main Store stock.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($kitchens->hasPages())
            <div class="page-tools pagination-tools">{{ $kitchens->links() }}</div>
        @endif
    </section>
@endsection
