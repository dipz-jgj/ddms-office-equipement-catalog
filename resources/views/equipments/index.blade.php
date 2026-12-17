<x-layouts.app title="Equipment catalog" page="equipment-list">
    <header class="page-header">
        <div>
            <p class="eyebrow">OFFICE EQUIPMENT CATALOG</p>
            <h1>Equipment</h1>
            <p class="muted">Browse the office equipment catalog.</p>
        </div>
        <div class="account-tools">
            <span class="account-label">{{ $user->name }} · {{ ucfirst($user->role) }}</span>
            @if ($user->role === 'admin')
                <a class="button button-primary" href="{{ route('equipments.create') }}">Add equipment</a>
            @endif
            <button id="logout-button" class="button button-secondary" type="button">Sign out</button>
        </div>
    </header>

    <section class="catalog-panel" aria-labelledby="catalog-heading">
        <div class="panel-heading">
            <div>
                <h2 id="catalog-heading">Catalog list</h2>
                <p class="muted">Equipment code, name, category, and status.</p>
            </div>
            <button id="retry-button" class="button button-secondary" type="button" hidden>Retry</button>
        </div>

        <p id="list-loading" class="state-message" role="status">Loading equipment…</p>
        <div id="list-error" class="state-message state-error" role="alert" hidden></div>
        <p id="list-success" class="state-message state-success" role="status" aria-live="polite" hidden></p>
        <p id="list-empty" class="state-message" hidden>No equipment has been added yet.</p>
        <ul id="equipment-list" class="equipment-list" data-role="{{ $user->role }}" aria-live="polite" hidden></ul>
    </section>
</x-layouts.app>
