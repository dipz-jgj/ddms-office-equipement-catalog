<x-layouts.app :title="$equipment ? 'Edit equipment' : 'Add equipment'" page="equipment-form">
    <section class="form-panel" aria-labelledby="page-title">
        <a class="back-link" href="{{ route('equipments.index') }}">← Back to equipment</a>
        <p class="eyebrow">OFFICE EQUIPMENT CATALOG</p>
        <h1 id="page-title">{{ $equipment ? 'Edit equipment' : 'Add equipment' }}</h1>
        <p class="muted">All fields are required.</p>

        <form id="equipment-form" class="form-stack" data-equipment-id="{{ $equipment?->id ?? '' }}" novalidate>
            <label for="code">Equipment code <span aria-hidden="true">*</span></label>
            <input id="code" name="code" type="text" maxlength="255" required aria-describedby="code-error"
                   value="{{ $equipment?->code ?? '' }}">
            <p id="code-error" class="field-error" role="alert" hidden></p>

            <label for="name">Equipment name <span aria-hidden="true">*</span></label>
            <input id="name" name="name" type="text" maxlength="255" required aria-describedby="name-error"
                   value="{{ $equipment?->name ?? '' }}">
            <p id="name-error" class="field-error" role="alert" hidden></p>

            <label for="category_id">Category <span aria-hidden="true">*</span></label>
            <select id="category_id" name="category_id" required aria-describedby="category_id-error">
                <option value="">Choose a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($equipment?->category_id == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <p id="category_id-error" class="field-error" role="alert" hidden></p>

            <label for="status">Status <span aria-hidden="true">*</span></label>
            <select id="status" name="status" required aria-describedby="status-error">
                <option value="">Choose a status</option>
                <option value="active" @selected(($equipment?->status ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($equipment?->status ?? '') === 'inactive')>Inactive</option>
            </select>
            <p id="status-error" class="field-error" role="alert" hidden></p>

            <p id="form-feedback" class="feedback" role="status" aria-live="polite" hidden></p>
            <button id="form-submit" class="button button-primary" type="submit">
                {{ $equipment ? 'Save changes' : 'Create equipment' }}
            </button>
        </form>
    </section>
</x-layouts.app>
