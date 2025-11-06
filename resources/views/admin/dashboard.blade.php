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
                <h3 class="text-gray-600 text-sm mb-2">Total Barang</h3>
                <p class="text-3xl font-bold">{{ $totalItems }}</p>
            </div>

            <!-- Stock Akan Habis -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-gray-600 text-sm mb-2">Stock Akan Habis (&lt;10)</h3>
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
            <div class="bg-white rounded-lg shadow p-6">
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
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-gray-600 text-sm mb-2">Stock Paling Banyak</h3>
                @if($mostStockItem)
                    <p class="font-bold text-lg">{{ $mostStockItem->name }}</p>
                    <p class="text-sm text-gray-600">Stok: {{ $mostStockItem->available_stock }}</p>
                @else
                    <p class="text-gray-500 text-sm">Tidak ada data</p>
                @endif
            </div>
        </div>

        <!-- Chart -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h3 class="font-bold text-lg mb-4">Barang Paling Banyak Diminati</h3>
            <canvas id="chartCanvas" width="800" height="300"></canvas>
        </div>

        <!-- Recent Transactions -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-bold text-lg mb-4">Transaksi Terakhir</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left py-2">Nama</th>
                            <th class="text-left py-2">Fungsi</th>
                            <th class="text-left py-2">Barang</th>
                            <th class="text-left py-2">Jumlah</th>
                            <th class="text-left py-2">Status</th>
                            <th class="text-left py-2">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBorrowings as $borrowing)
                        <tr class="border-b">
                            <td class="py-3">{{ $borrowing->borrower_name }}</td>
                            <td class="py-3">{{ $borrowing->function }}</td>
                            <td class="py-3">{{ $borrowing->item->name }}</td>
                            <td class="py-3">{{ $borrowing->quantity }}</td>
                            <td class="py-3">
                                <span class="px-2 py-1 rounded text-sm {{ $borrowing->status === 'requested' ? 'bg-yellow-200 text-yellow-800' : 'bg-green-200 text-green-800' }}">
                                    {{ $borrowing->status }}
                                </span>
                            </td>
                            <td class="py-3">{{ $borrowing->borrowed_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('chartCanvas').getContext('2d');
    const topItems = @json($topBorrowedItems);

    const labels = topItems.map(item => item.item.name);
    const data = topItems.map(item => item.total_borrowed);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Dipinjam',
                data: data,
                backgroundColor: '#6366f1'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Barang Paling Banyak Dipinjam' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });
</script>
@endsection
