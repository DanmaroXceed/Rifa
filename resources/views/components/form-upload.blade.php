<form action="{{ route($route) }}" method="POST" enctype="multipart/form-data" class="upload-form"
      data-tipo="{{ $tipo ?? $lista ?? 'datos' }}">
    @csrf
    <div class="form-group-file">
        <input type="file" name="{{ $id }}" id="{{ $id }}" class="file-input" accept=".csv" required>
        <label for="{{ $id }}" class="menu-button file-select-button">
            <span>{{ $label }}</span>
        </label>
        <button type="submit" class="menu-button upload-button" style="display: none;">
            <i class="bi bi-upload"></i>
        </button>
        @isset($lista)
            <button type="button" class="menu-button ver-lista-button" data-lista="{{ $lista }}"
                    title="Ver lista de {{ $tipo ?? $lista }}" aria-label="Ver lista de {{ $tipo ?? $lista }}" aria-expanded="false">
                <i class="bi bi-card-list"></i>
            </button>
        @endisset
    </div>
</form>
