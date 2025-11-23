<!-- resources/views/admin/items.blade.php -->
@extends('layouts.app')

@section('title', 'Stok Barang')

@section('content')
<div class="flex min-h-screen">
    <!-- Sidebar -->
    <div class="w-64 bg-blue-900 text-white">
        <div class="p-6">
            <h1 class="text-xl font-bold">DASHBOARD</h1>
        </div>
        <nav class="mt-6">
            <a href="{{ route('admin.dashboard') }}" 
                class="block px-6 py-3 hover:bg-blue-800">
                DASHBOARD
            </a>
            <a href="{{ route('admin.items') }}" 
                class="block px-6 py-3 bg-blue-800">
                Stok Barang
            </a>
            <a href="{{ route('admin.borrowings') }}" 
                class="block px-6 py-3 hover:bg-blue-800">
                Transaksi
            </a>
            <form action="{{ route('admin.logout') }}" method="POST" class="mt-6">
                @csrf
                <button type="submit" class="w-full text-left px-6 py-3 hover:bg-blue-800">
                    Log Out
                </button>
            </form>
        </nav>
    </div>

    <!-- MAIN CONTENT -->
    <div class="flex-1 bg-gray-100 p-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold">Stok Barang</h2>
            <button onclick="openAddModal()" 
                class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                + Tambah Barang
            </button>
        </div>

        <!-- Alerts -->
        @if(session('success'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
                {{ session('error') }}
            </div>
        @endif

        <!-- Items Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left">Nama Barang</th>
                        <th class="px-6 py-3 text-left">Total Stok</th>
                        <th class="px-6 py-3 text-left">Stok Tersedia</th>
                        <th class="px-6 py-3 text-left">Stok Tidak Tersedia</th>
                        <th class="px-6 py-3 text-left">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr class="border-b hover:bg-gray-50">
                        <td class="px-6 py-4">{{ $item->name }}</td>
                        <td class="px-6 py-4">{{ $item->total_stock }}</td>
                        <td class="px-6 py-4">{{ $item->available_stock }}</td>
                        <td class="px-6 py-4">{{ $item->unavailable_stock }}</td>
                        <td class="px-6 py-4 flex gap-2">
                            <button 
                                onclick="openEditModal({{ $item->id }}, '{{ addslashes($item->name) }}', {{ $item->total_stock }})"
                                class="bg-yellow-500 text-white px-4 py-1 rounded text-sm hover:bg-yellow-600">
                                Edit
                            </button>

                            <form id="deleteForm-{{ $item->id }}" 
                                  action="{{ route('admin.items.delete', $item->id) }}" 
                                  method="POST"
                                  onsubmit="return confirmDelete(event, '{{ addslashes($item->name) }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" 
                                    class="bg-red-600 text-white px-4 py-1 rounded text-sm hover:bg-red-700">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-6 py-4">Belum ada barang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- ADD ITEM MODAL -->
        <div id="addModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
            <div class="bg-white p-6 rounded-lg w-96">
                <h3 class="text-xl font-bold mb-4">Tambah Barang</h3>

                <form action="{{ route('admin.items.store') }}" method="POST">
                    @csrf

                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-2">Nama Barang</label>
                        <input 
                            type="text"
                            list="itemList"
                            name="name"
                            id="add_name"
                            class="w-full px-4 py-2 border rounded focus:border-blue-500"
                            required
                            oninput="checkItemExists()">

                        <datalist id="itemList">
                            @foreach($items as $item)
                                <option value="{{ $item->name }}">
                            @endforeach
                        </datalist>
                    </div>

                    <!-- Stok lama muncul jika barang sudah ada -->
                    <div id="existingStockBox" class="hidden mb-4 p-3 bg-gray-100 border rounded">
                        <p class="text-sm text-gray-700">
                            Barang sudah ada dalam stok.
                        </p>
                        <p class="text-sm font-bold mt-1">
                            Total Stok Lama: 
                            <span id="existingStock" class="text-blue-600"></span>
                        </p>
                    </div>

                    <!-- Input stok awal (jika barang baru) -->
                    <div id="newStockBox" class="mb-4">
                        <label class="block text-sm font-semibold mb-2">Jumlah Stok</label>
                        <input 
                            type="number"
                            name="stock"
                            id="add_stock"
                            min="0"
                            class="w-full px-4 py-2 border rounded focus:border-blue-500"
                            required>
                    </div>

                    <div class="flex gap-2">
                        <button type="button" onclick="closeAddModal()" 
                            class="flex-1 px-4 py-2 border rounded hover:bg-gray-100">
                            Batal
                        </button>
                        <button type="submit"
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- EDIT MODAL -->
        <div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
            <div class="bg-white p-6 rounded-lg w-96">
                <h3 class="text-xl font-bold mb-4">Edit Barang</h3>

                <form id="editForm" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-2">Nama Barang</label>
                        <input 
                            type="text"
                            id="edit_name"
                            name="name"
                            class="w-full px-4 py-2 border rounded"
                            required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-2">Total Stok</label>
                        <input 
                            type="number"
                            id="edit_total_stock"
                            name="total_stock"
                            min="0"
                            class="w-full px-4 py-2 border rounded"
                            required>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold mb-2">Tambah Stok (opsional)</label>
                        <input 
                            type="number"
                            id="edit_add_stock"
                            name="add_stock"
                            min="0"
                            class="w-full px-4 py-2 border rounded"
                            placeholder="contoh: 5">
                    </div>

                    <div class="flex gap-2">
                        <button type="button" onclick="closeEditModal()" 
                            class="flex-1 px-4 py-2 border rounded hover:bg-gray-100">
                            Batal
                        </button>
                        <button type="submit"
                            class="flex-1 px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
    const items = @json($items);

    function openAddModal() {
        document.getElementById('addModal').classList.remove('hidden');
    }

    function closeAddModal() {
        document.getElementById('addModal').classList.add('hidden');
    }

    /* Cek apakah barang sudah ada */
    function checkItemExists() {
        const name = document.getElementById('add_name').value.trim();
        const existing = items.find(item => item.name.toLowerCase() === name.toLowerCase());

        if (existing) {
            // barang ada
            document.getElementById('existingStockBox').classList.remove('hidden');
            document.getElementById('existingStock').innerText = existing.total_stock;

            document.getElementById('newStockBox').querySelector('label').innerText = "Tambah Stok";
            document.getElementById('add_stock').setAttribute('placeholder', 'contoh: 5');

        } else {
            // barang baru
            document.getElementById('existingStockBox').classList.add('hidden');

            document.getElementById('newStockBox').querySelector('label').innerText = "Jumlah Stok";
            document.getElementById('add_stock').setAttribute('placeholder', '');
        }
    }

    function openEditModal(id, name, totalStock) {
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_total_stock').value = totalStock;
        document.getElementById('edit_add_stock').value = "";

        document.getElementById('editForm').action = `/admin/items/${id}/edit`;
        document.getElementById('editModal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    function confirmDelete(event, itemName) {
        event.preventDefault();
        if (confirm(`Yakin ingin menghapus barang "${itemName}"?`)) {
            event.target.submit();
        }
    }
</script>
@endsection
