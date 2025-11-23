@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="flex min-h-screen">
    <!-- Sidebar -->
    <div class="w-64 bg-blue-900 text-white">
        <div class="p-6">
            <h1 class="text-xl font-bold">DASHBOARD</h1>
        </div>
        <nav class="mt-6">
            <a href="{{ route('admin.dashboard') }}" class="block px-6 py-3 bg-blue-800 hover:bg-blue-700">DASHBOARD</a>
            <a href="{{ route('admin.items') }}" class="block px-6 py-3 hover:bg-blue-800">Stok Barang</a>
            <a href="{{ route('admin.borrowings') }}" class="block px-6 py-3 hover:bg-blue-800">Transaksi</a>
            <form action="{{ route('admin.logout') }}" method="POST" class="mt-6">
                @csrf
                <button type="submit" class="w-full text-left px-6 py-3 hover:bg-blue-800">Log Out</button>
            </form>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="flex-1 bg-gray-100 p-8">
        <h2 class="text-2xl font-bold mb-6">Total Transaksi:</h2>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <!-- Total Barang -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-gray-600 text-sm mb-2">Total Items</h3>
                <p class="text-3xl font-bold">{{ $totalItems }}</p>
            </div>

            <!-- Stock Akan Habis -->
            <div class="bg-yellow-400 rounded-lg shadow p-6">
                <h3 class="text-gray-600 text-sm mb-2">Stock Akan Habis (&lt;20)</h3>
                @if($lowStockItems->isEmpty())
                    <p class="text-gray-500 text-sm">Tidak ada</p>
                @else
                    <ul class="text-sm text-gray-700 list-disc ml-4">
                        @foreach($lowStockItems as $name)
                            <li>{{ $name }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <!-- Stock Tidak Tersedia -->
            <div class="bg-red-400 rounded-lg shadow p-6">
                <h3 class="text-gray-600 text-sm mb-2">Stock Tidak Tersedia</h3>
                @if($outOfStockItems->isEmpty())
                    <p class="text-gray-500 text-sm">Tidak ada</p>
                @else
                    <ul class="text-sm text-gray-700 list-disc ml-4">
                        @foreach($outOfStockItems as $name)
                            <li>{{ $name }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <!-- Stock Paling Banyak -->
            <div class="bg-green-400 rounded-lg shadow p-6">
                <h3 class="text-gray-600 text-sm mb-2">Stock Paling Banyak</h3>
                @if($mostStockItem)
                    <p class="text-gray-700 text-base">{{ $mostStockItem->name }}</p>
                    <p class="text-sm text-gray-600">Stok: {{ $mostStockItem->available_stock }}</p>
                @else
                    <p class="text-gray-500 text-sm">Tidak ada data</p>
                @endif
            </div>
        </div>

        <!-- Chart -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h3 class="font-bold text-lg mb-4">Barang Paling Banyak Diminati</h3>
            <div class="mx-auto" style="width: 350px;">
                <canvas id="chartCanvas"></canvas>
            </div>
        </div>

        <!-- ===== SECTION BARU: REKAP PER FUNGSI ===== -->
        <div class="bg-white rounded-lg shadow p-6">
            <!-- Header dengan Filter -->
            <div class="flex flex-wrap items-center justify-between mb-6 gap-4">
                <h3 class="font-bold text-lg">Rekap Barang Per Fungsi</h3>
                
                <!-- Filter Form -->
                <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap gap-2">
                    <!-- Filter Tahun -->
                    <select name="year" class="px-3 py-2 border rounded-lg text-sm" onchange="this.form.submit()">
                        <option value="all">Semua Tahun</option>
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" {{ $year == $yr ? 'selected' : '' }}>
                                {{ $yr }}
                            </option>
                        @endforeach
                    </select>

                    <!-- Filter Bulan -->
                    <select name="month" class="px-3 py-2 border rounded-lg text-sm" onchange="this.form.submit()">
                        <option value="all">Semua Bulan</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ DateTime::createFromFormat('!m', $m)->format('F') }}
                            </option>
                        @endfor
                    </select>

                    <!-- Filter Fungsi -->
                    <select name="function" class="px-3 py-2 border rounded-lg text-sm" onchange="this.form.submit()">
                        <option value="all">Semua Fungsi</option>
                        @foreach($availableFunctions as $func)
                            <option value="{{ $func }}" {{ $selectedFunction == $func ? 'selected' : '' }}>
                                {{ $func }}
                            </option>
                        @endforeach
                    </select>

                    <!-- Reset Button -->
                    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 bg-gray-500 text-white rounded-lg text-sm hover:bg-gray-600">
                        Reset
                    </a>
                </form>
            </div>

            <!-- Rekap Data -->
            @if($rekapData->isEmpty())
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-center text-gray-600">
                    Tidak ada data transaksi untuk periode yang dipilih.
                </div>
            @else
                @foreach($rekapData as $fungsi => $items)
                    <div class="mb-6 border rounded-lg p-4 bg-gray-50">
                        <!-- Header Fungsi -->
                        <div class="flex justify-between items-center mb-4 pb-3 border-b">
                            <h4 class="text-base font-bold text-blue-700">
                                Fungsi: {{ $fungsi }}
                            </h4>
                            <span class="px-3 py-1 bg-blue-600 text-white rounded-full text-sm font-semibold">
                                {{ $totalTransaksiPerFungsi[$fungsi] ?? 0 }} transaksi
                            </span>
                        </div>
                        
                        <!-- Tabel Barang -->
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white rounded-lg overflow-hidden">
                                <thead class="bg-gray-200">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-sm font-semibold text-gray-700" style="width: 60px;">No</th>
                                        <th class="px-4 py-2 text-left text-sm font-semibold text-gray-700">Nama Barang</th>
                                        <th class="px-4 py-2 text-right text-sm font-semibold text-gray-700" style="width: 150px;">Total Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $totalQty = 0; @endphp
                                    @foreach($items as $index => $data)
                                        <tr class="border-b hover:bg-gray-50">
                                            <td class="px-4 py-2 text-sm">{{ $index + 1 }}</td>
                                            <td class="px-4 py-2 text-sm">{{ $data->item->name ?? 'Barang tidak ditemukan' }}</td>
                                            <td class="px-4 py-2 text-sm text-right font-semibold">{{ $data->total_jumlah }}</td>
                                        </tr>
                                        @php $totalQty += $data->total_jumlah; @endphp
                                    @endforeach
                                    <!-- Total Row -->
                                    <tr class="bg-gray-100 font-bold">
                                        <td colspan="2" class="px-4 py-3 text-right text-sm">Total</td>
                                        <td class="px-4 py-3 text-right text-base text-blue-700">{{ $totalQty }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
        <!-- ===== END SECTION REKAP PER FUNGSI ===== -->

    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('chartCanvas').getContext('2d');
    const topItems = @json($topBorrowedItems).slice(0, 5); 

    const labels = topItems.map(item => item.item.name);
    const data = topItems.map(item => item.total_borrowed);
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Dipinjam',
                data: data,
                backgroundColor: [
                    '#6366f1',
                    '#f87171',
                    '#34d399',
                    '#fbbf24',
                    '#60a5fa',
                    '#a78bfa'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { 
                    display: true, 
                    position: 'right'
                },
            }
        }
    });
</script>
@endsection