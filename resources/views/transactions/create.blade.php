@extends('layouts.app')
@section('title', 'Ajukan setoran')
@section('body')
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">↻</span><span>Sampah<span class="brand-light">Kita</span></span></a>
        <div class="sidebar-label">MENU UTAMA</div><a class="side-link" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a><a class="side-link active" href="{{ route('transactions.create') }}"><span>＋</span> Setor sampah</a><a class="side-link" href="{{ route('balance.entries.index') }}"><span>◈</span> Riwayat saldo</a>
        <div class="sidebar-note"><span>♻</span><strong>Setiap langkahmu berarti.</strong><small>Terima kasih sudah ikut menjaga bumi.</small></div>
        <div class="sidebar-user"><div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ auth()->user()->name }}</strong><small>Nasabah</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
    </aside>
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('dashboard') }}">Dashboard /</a> Setor sampah</div><div class="top-user">Akun nasabah <div class="user-avatar small-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content form-page">
            <div class="welcome-row"><div><span class="eyebrow">SETOR DAN DAPATKAN MANFAAT</span><h1>Ajukan setoran sampah</h1><p>Isi detail sampah yang sudah kamu pilah.</p></div></div>
            <div class="submission-layout">
                <section class="content-card submission-card">
                    <form method="POST" action="{{ route('transactions.store') }}" class="form-stack" enctype="multipart/form-data">
                        @csrf
                        <div class="deposit-items">
                            <div class="card-heading">
                                <div><h2>Jenis sampah</h2><p>Tambahkan semua jenis yang ingin disetor.</p></div>
                                <button class="button button-outline" id="add-deposit-item" type="button">+ Tambah jenis</button>
                            </div>
                            <div id="deposit-items-list">
                                @php($oldItems = old('items', [['waste_category_id' => '', 'weight_kg' => '']]))
                                @foreach ($oldItems as $index => $oldItem)
                                    <div class="deposit-item" data-deposit-item>
                                        <label>Jenis sampah
                                            <select name="items[{{ $index }}][waste_category_id]" data-category required>
                                                <option value="">Pilih jenis sampah</option>
                                                @foreach ($categories as $category)
                                                    <option value="{{ $category->id }}" data-price="{{ $category->price_per_kg }}" @selected(($oldItem['waste_category_id'] ?? '') == $category->id)>{{ $category->name }} · Rp {{ number_format((float) $category->price_per_kg, 0, ',', '.') }}/kg</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        @error("items.$index.waste_category_id")<small class="field-error">{{ $message }}</small>@enderror
                                        <label>Perkiraan berat
                                            <div class="input-suffix"><input type="number" name="items[{{ $index }}][weight_kg]" value="{{ $oldItem['weight_kg'] ?? '' }}" min="0.01" max="10000" step="0.01" placeholder="Contoh: 2.5" data-weight required><span>kg</span></div>
                                        </label>
                                        @error("items.$index.weight_kg")<small class="field-error">{{ $message }}</small>@enderror
                                        <label>Foto sampah <span class="label-optional">(opsional, maks. 5 MB)</span>
                                            <input class="plain-input deposit-image-input" type="file" name="items[{{ $index }}][image]" accept="image/jpeg,image/png,image/webp" data-image>
                                        </label>
                                        @error("items.$index.image")<small class="field-error">{{ $message }}</small>@enderror
                                        <button class="cancel-link remove-deposit-item" type="button" @disabled(count($oldItems) === 1)>Hapus jenis</button>
                                    </div>
                                @endforeach
                            </div>
                            @error('items')<small class="field-error">{{ $message }}</small>@enderror
                        </div>
                        <label>Catatan <span class="label-optional">(opsional)</span><textarea name="notes" rows="3" maxlength="1000" placeholder="Tambahkan informasi kondisi atau detail sampah">{{ old('notes') }}</textarea></label>
                        @error('notes')<small class="field-error">{{ $message }}</small>@enderror
                        <div class="estimate-box"><span>Estimasi nilai setoran</span><strong id="estimate">Pilih jenis dan berat sampah</strong><small>Nilai final ditentukan setelah penimbangan dan verifikasi admin.</small></div>
                        <button class="button button-green button-full" type="submit">Kirim pengajuan <span>→</span></button>
                        <a class="cancel-link" href="{{ route('dashboard') }}">Batal, kembali ke dashboard</a>
                    </form>
                </section>
                <aside class="submission-aside"><div class="aside-illustration">♻</div><h3>Tips sebelum menyetor</h3><ul><li>Pisahkan sampah sesuai kategorinya.</li><li>Pastikan sampah dalam kondisi bersih dan kering.</li><li>Perkiraan berat akan dikonfirmasi admin.</li></ul><div class="price-note"><strong>Harga transparan</strong><p>Harga per kilogram ditampilkan saat kamu memilih jenis sampah.</p></div></aside>
            </div>
        </div>
    </main>
</div>
<script>
    const itemList = document.querySelector('#deposit-items-list');
    const addItemButton = document.querySelector('#add-deposit-item');
    const estimate = document.querySelector('#estimate');
    const itemTemplate = itemList.firstElementChild.cloneNode(true);
    const formatCurrency = value => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

    const updateEstimate = () => {
        let total = 0;
        let hasValidItem = false;

        itemList.querySelectorAll('[data-deposit-item]').forEach(item => {
            const category = item.querySelector('[data-category]');
            const weight = Number(item.querySelector('[data-weight]').value || 0);
            const price = Number(category.selectedOptions[0]?.dataset.price || 0);

            if (price > 0 && weight > 0) {
                total += price * weight;
                hasValidItem = true;
            }
        });

        estimate.textContent = hasValidItem ? formatCurrency(total) : 'Pilih jenis dan berat sampah';
    };

    const refreshItems = () => {
        const items = [...itemList.querySelectorAll('[data-deposit-item]')];
        const selectedCategories = items.map(item => item.querySelector('[data-category]').value);
        items.forEach((item, index) => {
            const category = item.querySelector('[data-category]');
            category.name = `items[${index}][waste_category_id]`;
            [...category.options].forEach(option => {
                option.disabled = option.value !== category.value
                    && option.value !== ''
                    && selectedCategories.includes(option.value);
            });
            item.querySelector('[data-weight]').name = `items[${index}][weight_kg]`;
            item.querySelector('[data-image]').name = `items[${index}][image]`;
            item.querySelector('.remove-deposit-item').disabled = items.length === 1;
        });
        addItemButton.disabled = items.length >= 20;
        updateEstimate();
    };

    addItemButton.addEventListener('click', () => {
        if (itemList.children.length >= 20) return;
        const item = itemTemplate.cloneNode(true);
        item.querySelectorAll('.field-error').forEach(error => error.remove());
        item.querySelector('[data-category]').value = '';
        item.querySelector('[data-weight]').value = '';
        item.querySelector('[data-image]').value = '';
        itemList.append(item);
        refreshItems();
    });

    itemList.addEventListener('click', event => {
        if (event.target.matches('.remove-deposit-item') && itemList.children.length > 1) {
            event.target.closest('[data-deposit-item]').remove();
            refreshItems();
        }
    });
    itemList.addEventListener('input', updateEstimate);
    itemList.addEventListener('change', updateEstimate);
    refreshItems();
</script>
@endsection
