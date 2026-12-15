@extends('layouts.app')

@section('title', 'Kategori sampah')

@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <div class="dashboard-content">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <section class="content-card" style="padding:20px;margin-bottom:18px">
                <h1>Kelola kategori dan harga sampah</h1>
                <form method="POST" action="{{ route('admin.categories.store') }}" class="form-stack">
                    @csrf
                    <label>Nama kategori<input class="plain-input" type="text" name="name" required></label>
                    <label>Satuan<input class="plain-input" type="text" name="unit" value="kg" required></label>
                    <label>Harga per satuan<input class="plain-input" type="number" name="price_per_kg" min="1" step="0.01" required></label>
                    <button class="button button-green" type="submit">Tambah kategori</button>
                </form>
            </section>
            <section class="content-card">
                <div class="table-wrap"><table>
                    <thead><tr><th>KATEGORI</th><th>SATUAN</th><th>HARGA</th><th>STATUS</th><th>PERUBAHAN TERAKHIR</th><th>AKSI</th></tr></thead>
                    <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>{{ $category->name }}</td>
                            <td>{{ $category->unit }}</td>
                            <td>Rp {{ number_format((float) $category->price_per_kg, 2, ',', '.') }}</td>
                            <td>{{ $category->is_active ? 'Aktif' : 'Tidak aktif' }}</td>
                            <td>
                                @forelse ($category->priceHistories->sortByDesc('created_at')->take(3) as $history)
                                    <small class="table-sub">{{ $history->created_at->format('d M Y') }}: Rp {{ number_format((float) $history->old_price, 0, ',', '.') }} → Rp {{ number_format((float) $history->new_price, 0, ',', '.') }}</small>
                                @empty
                                    <small class="table-sub">Belum ada perubahan</small>
                                @endforelse
                            </td>
                            <td>
                                <details>
                                    <summary>Ubah</summary>
                                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="form-stack" style="min-width:220px;margin-top:10px">
                                        @csrf @method('PUT')
                                        <label>Nama<input class="plain-input" type="text" name="name" value="{{ $category->name }}" required></label>
                                        <label>Satuan<input class="plain-input" type="text" name="unit" value="{{ $category->unit }}" required></label>
                                        <label>Harga<input class="plain-input" type="number" name="price_per_kg" value="{{ $category->price_per_kg }}" min="1" step="0.01" required></label>
                                        <label><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif</label>
                                        <button class="button button-outline" type="submit">Simpan</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                @include('partials.pagination', ['paginator' => $categories])
            </section>
        </div>
    </main>
</div>
@endsection
