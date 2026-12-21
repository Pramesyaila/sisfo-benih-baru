@extends('layouts.admin')

@section('title', 'Diseminasi')

@section('content')
<div class="flex flex-wrap items-start justify-between gap-3 mb-4">
    <h2 class="text-lg font-bold text-primary-dark">Permohonan Diseminasi</h2>
    <a href="{{ route('admin.diseminations.history') }}" class="bg-base border border-gray-200 px-4 py-2 rounded-md text-sm">Riwayat Diseminasi</a>
</div>
@if ($errors->any())
    <p class="mb-3 text-sm text-red-600">{{ $errors->first() }}</p>
@endif

@if (! session('disemination_request'))
    <form method="POST" action="{{ route('admin.diseminations.request.upload') }}" enctype="multipart/form-data" class="bg-white p-6 rounded-xl border border-gray-100 space-y-3">
        @csrf
        <label class="block font-semibold" for="request_file">Langkah 1: unggah surat permohonan</label>
        <input type="file" id="request_file" name="request_file" required accept=".pdf,.jpg,.jpeg,.png" class="block text-sm">
        <p class="text-xs text-gray-400">PDF, JPG, atau PNG. Maksimal 2 MB.</p>
        <button class="bg-primary text-white px-4 py-2 rounded-md text-sm font-semibold">Unggah dan Lanjut</button>
    </form>
    <script>sessionStorage.removeItem('disem_pick');</script>
@else
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 bg-white px-4 py-3 rounded-xl border border-gray-100 text-sm">
        <p>Surat permohonan: <strong>{{ session('disemination_request.name') }}</strong></p>
        <div class="flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('admin.diseminations.request.upload') }}" enctype="multipart/form-data">
                @csrf
                <label class="text-primary-dark cursor-pointer hover:underline">Ganti file
                    <input type="file" name="request_file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" onchange="this.form.submit()">
                </label>
            </form>
            <form method="POST" action="{{ route('admin.diseminations.request.cancel') }}" onsubmit="sessionStorage.removeItem('disem_pick')">
                @csrf @method('DELETE')
                <button class="text-red-600 hover:underline">Batalkan dan kembali ke awal</button>
            </form>
        </div>
    </div>

    <div class="mb-3 bg-white p-4 rounded-xl border border-gray-100 text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" id="multi"> Permohonan ini terdiri dari beberapa kelompok tani (opsional)</label>
        <div id="group-bar" class="hidden mt-3">
            <div id="chips" class="flex flex-wrap gap-2 mb-2"></div>
            <input type="text" id="group-name" placeholder="Nama kelompok tani yang sedang dipilih" class="rounded-md border border-gray-300 px-3 py-2 w-72">
            <button type="button" id="remove-group" class="text-red-600 ml-2">Hapus kelompok</button>
        </div>
    </div>

    <div class="mb-3 flex flex-wrap gap-2">
        <input type="search" id="f-q" placeholder="Cari produk..." class="rounded-md border border-gray-300 px-3 py-2 text-sm">
        <select id="f-cat" class="rounded-md border border-gray-300 px-3 py-2 text-sm">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
        <select id="f-var" class="rounded-md border border-gray-300 px-3 py-2 text-sm">
            <option value="">Semua Varietas</option>
            @foreach ($categories as $c)@foreach ($c->children as $v)<option value="{{ $v->id }}" data-parent="{{ $c->id }}">{{ $v->name }}</option>@endforeach @endforeach
        </select>
        <select id="f-grade" class="rounded-md border border-gray-300 px-3 py-2 text-sm">
            <option value="">Semua Kelas</option>
            @foreach ($categories as $c)@if ($c->isGradedRoot())@foreach ($c->children as $v)@foreach ($v->children as $g)<option value="{{ $g->id }}" data-parent="{{ $v->id }}">{{ $v->name }} &rsaquo; {{ $g->name }}</option>@endforeach @endforeach @endif @endforeach
        </select>
    </div>

    <form method="POST" action="{{ route('admin.diseminations.proceed') }}" id="pick-form">
        @csrf
        <div id="hidden"></div>
        <div class="bg-white rounded-xl border border-gray-100 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-base text-gray-500 text-left"><tr><th class="px-4 py-3">Pilih</th><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Stok</th><th class="px-4 py-3">Jumlah</th></tr></thead>
                <tbody class="divide-y">
                    @foreach ($products as $p)
                        <tr data-row="{{ $p->id }}" data-name="{{ strtolower($p->name) }}"
                            data-cats=",{{ $p->category?->id }},{{ $p->category?->parent?->id }},{{ $p->category?->parent?->parent?->id }},">
                            <td class="px-4 py-3"><input type="checkbox" data-pick @disabled($p->stock <= 0) aria-label="Pilih {{ $p->name }}"></td>
                            <td class="px-4 py-3">{{ $p->name }}<span class="block text-xs text-gray-400">{{ $p->category?->full_path }}</span></td>
                            <td class="px-4 py-3">{{ $p->stock }} {{ $p->packaging_unit }}</td>
                            <td class="px-4 py-3"><input type="number" data-qty min="1" max="{{ $p->stock }}" disabled class="w-24 rounded-md border border-gray-300 px-3 py-2"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex justify-between items-center">
            <p id="summary" class="text-sm text-gray-600"></p>
            <button class="bg-primary text-white px-4 py-2 rounded-md text-sm font-semibold">Lanjut: Data Persetujuan</button>
        </div>
    </form>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var rows = document.querySelectorAll('[data-row]');
    var state = JSON.parse(sessionStorage.getItem('disem_pick') || 'null');
    if (!state) {
        var groups = [], index = {};
        @json($draft).forEach(function (i) {
            var key = i.group || '';
            if (!(key in index)) { index[key] = groups.length; groups.push({name: key, items: {}}); }
            groups[index[key]].items[i.product_id] = i.qty;
        });
        if (!groups.length) groups = [{name: '', items: {}}];
        state = {multi: groups.length > 1 || groups[0].name !== '', active: 0, groups: groups};
    }
    function current() { return state.groups[state.active]; }
    function summary() {
        sessionStorage.setItem('disem_pick', JSON.stringify(state));
        $('summary').textContent = Object.keys(current().items).length + ' produk dipilih' + (state.multi ? ' untuk kelompok ini' : '');
    }
    function render() {
        $('multi').checked = state.multi;
        $('group-bar').classList.toggle('hidden', !state.multi);
        $('group-name').value = current().name;
        $('chips').innerHTML = '';
        state.groups.concat(null).forEach(function (g, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = g ? (g.name || 'Kelompok ' + (i + 1)) + ' (' + Object.keys(g.items).length + ')' : '+ Tambah kelompok';
            b.className = 'px-3 py-1 rounded-full border ' + (i === state.active ? 'bg-primary text-white' : 'border-gray-300');
            b.onclick = function () { if (!g) state.groups.push({name: '', items: {}}); state.active = i; render(); };
            $('chips').appendChild(b);
        });
        rows.forEach(function (r) {
            var qty = current().items[r.dataset.row];
            r.querySelector('[data-pick]').checked = qty !== undefined;
            r.querySelector('[data-qty]').disabled = qty === undefined;
            r.querySelector('[data-qty]').value = qty === undefined ? '' : qty;
        });
        summary();
    }
    rows.forEach(function (r) {
        r.querySelector('[data-pick]').onchange = function () {
            if (this.checked) current().items[r.dataset.row] = 1; else delete current().items[r.dataset.row];
            render();
        };
        r.querySelector('[data-qty]').oninput = function () { current().items[r.dataset.row] = this.value; summary(); };
    });
    $('multi').onchange = function () {
        if (!this.checked && state.groups.length > 1 && !confirm('Hanya kelompok yang sedang dibuka yang dipertahankan. Lanjutkan?')) { this.checked = true; return; }
        state.multi = this.checked;
        if (!state.multi) { state.groups = [{name: '', items: current().items}]; state.active = 0; }
        render();
    };
    $('group-name').oninput = function () { current().name = this.value; summary(); };
    $('group-name').onchange = render;
    $('remove-group').onclick = function () {
        if (state.groups.length === 1) return;
        state.groups.splice(state.active, 1); state.active = 0; render();
    };
    function filter() {
        ['f-var', 'f-grade'].forEach(function (id) {
            var parent = $(id === 'f-var' ? 'f-cat' : 'f-var').value;
            Array.from($(id).options).forEach(function (o) {
                o.hidden = o.disabled = !!(o.value && parent && o.dataset.parent !== parent);
                if (o.disabled && o.selected) $(id).value = '';
            });
        });
        var id = $('f-grade').value || $('f-var').value || $('f-cat').value;
        var q = $('f-q').value.toLowerCase();
        rows.forEach(function (r) {
            r.hidden = !(r.dataset.name.includes(q) && (!id || r.dataset.cats.includes(',' + id + ',')));
        });
    }
    ['f-q', 'f-cat', 'f-var', 'f-grade'].forEach(function (id) { $(id).addEventListener('input', filter); });
    $('pick-form').onsubmit = function (e) {
        var bad = state.groups.some(function (g) { return !Object.keys(g.items).length || (state.multi && !g.name.trim()); });
        if (bad) { e.preventDefault(); alert('Setiap kelompok harus punya nama (bila beberapa kelompok) dan minimal satu produk.'); return; }
        $('hidden').innerHTML = '';
        function add(name, value) {
            var input = document.createElement('input');
            input.type = 'hidden'; input.name = name; input.value = value;
            $('hidden').appendChild(input);
        }
        state.groups.forEach(function (g, i) {
            add('groups[' + i + '][name]', state.multi ? g.name : '');
            Object.keys(g.items).forEach(function (p) { add('groups[' + i + '][items][' + p + ']', g.items[p]); });
        });
    };
    render();
})();
</script>
@endif
@endsection
