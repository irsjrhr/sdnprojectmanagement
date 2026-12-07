# Pattern Fitur View Async (Standar Modul Master)

Pattern ini digunakan sebagai standar untuk seluruh fitur list/tabel asynchronous di **SDN Project Management** (mengacu pada implementasi di `Master\UsersController`, `RoleController`, `PermissionController`, `PermissionModuleController`, dan `DashboardController`).

---

## 1. Struktur File per Menu
- **Controller**: `app/Http/Controllers/{Module}/{Menu}Controller.php` (`index()` + `indexAsync(Request $request)`)
- **View Shell**: `resources/views/{module}/{menu}/index.blade.php`
- **View Async Partial**: `resources/views/{module}/{menu}/index_async.blade.php`

---

## 2. Pola Route (`routes/web.php`)
```php
Route::get('/{menu}', [{Menu}Controller::class, 'index'])->name('{menu}');
Route::get('/{menu}/async', [{Menu}Controller::class, 'indexAsync'])->name('{menu}.async');
```

---

## 3. Pola Controller (`index` & `indexAsync`)
```php
public function index(): View
{
    // Hanya load data dropdown filter / modal (opsional)
    return view('{module}.{menu}.index');
}

public function indexAsync(Request $request): View
{
    $search = trim((string) $request->query('search', ''));
    $perPage = (int) $request->query('per_page', 10);
    $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

    $items = collect();
    $dbError = null;

    try {
        $query = Model::query()->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $items = $query->paginate($perPage)->withQueryString();
    } catch (\Throwable $e) {
        $dbError = 'Gagal memuat data: ' . $e->getMessage();
    }

    return view('{module}.{menu}.index_async', compact('items', 'dbError'));
}
```

---

## 4. Pola View Shell (`index.blade.php`)
1. **Form Filter Berbasis Tombol Submit**:
   ```html
   <form id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
       <input type="text" class="form-control fs-7" id="filterSearch" placeholder="Cari...">
       <select class="form-select fs-7" id="filterPerPage" style="width: 110px;">
           <option value="10">10 / hal</option>
           <option value="25">25 / hal</option>
           <option value="50">50 / hal</option>
           <option value="100">100 / hal</option>
       </select>
       <button type="submit" class="btn btn-outline-primary fs-7 fw-semibold">
           <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
       </button>
       <button type="button" class="btn btn-light border fs-7" id="btnResetFilter" title="Reset Filter">
           <i class="fa-solid fa-rotate-left"></i>
       </button>
   </form>
   ```
2. **Kontainer Async + Loading Overlay + Event Delegation**:
   ```javascript
   function showAsyncLoading() {
       const $container = $('#asyncTableContainer');
       $container.addClass('position-relative');
       if (!$container.find('.async-loading-overlay').length) {
           $container.append(
               '<div class="async-loading-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded-4" style="background: rgba(255,255,255,0.7); backdrop-filter: blur(1px); z-index: 10;">' +
                   '<div class="bg-white border shadow-sm rounded-3 px-3 py-2 d-flex align-items-center gap-2 fs-7 fw-semibold text-primary">' +
                       '<span class="spinner-border spinner-border-sm" role="status"></span>' +
                       '<span>Memuat data...</span>' +
                   '</div>' +
               '</div>'
           );
       }
   }

   function loadDataAsync(pageUrl) {
       const url = pageUrl || "{{ route('{module}.{menu}.async') }}";
       const params = pageUrl ? {} : {
           search: $('#filterSearch').val() || '',
           per_page: $('#filterPerPage').val() || 10
       };

       showAsyncLoading();

       $.ajax({
           url: url,
           method: 'GET',
           data: params,
           success: function (html) {
               $('#asyncTableContainer').html(html);
           },
           error: function () {
               $('#asyncTableContainer').html('<div class="alert alert-danger fs-7 rounded-3">Gagal memuat data.</div>');
           }
       });
   }

   $('#filterForm').on('submit', function (e) {
       e.preventDefault();
       loadDataAsync();
   });

   $('#btnResetFilter').on('click', function () {
       $('#filterSearch').val('');
       $('#filterPerPage').val('10');
       loadDataAsync();
   });

   $(document).on('click', '#asyncTableContainer .pagination a', function (e) {
       e.preventDefault();
       const href = $(this).attr('href');
       if (href) loadDataAsync(href);
   });
   ```

---

## 5. Pola View Partial (`index_async.blade.php`)
- Tampilkan `$dbError` jika tidak kosong.
- Render tabel Bootstrap 5 (`@forelse ($items as $item) ... @empty ... @endforelse`).
- Gunakan `{{ $items->links('pagination::bootstrap-5') }}` di footer card saat `$items instanceof \Illuminate\Pagination\LengthAwarePaginator && $items->total() > 0`.
- Seluruh aksi tombol di dalam baris tabel (Edit/Detail) wajib memakai **event delegation** (`$(document).on('click', '.btn-edit-...', ...)`) pada `index.blade.php`.
