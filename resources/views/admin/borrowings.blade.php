@extends('layouts.app')

@section('title', 'Transaksi Peminjaman')

@section('content')
<div class="flex min-h-screen">
    <!-- Sidebar -->
    <div class="w-64 bg-blue-900 text-white">
        <div class="p-6">
            <h1 class="text-xl font-bold">DASHBOARD</h1>
        </div>
        <nav class="mt-6">
            <a href="{{ route('admin.dashboard') }}" class="block px-6 py-3 hover:bg-blue-800">
                DASHBOARD
            </a>
            <a href="{{ route('admin.items') }}" class="block px-6 py-3 hover:bg-blue-800">
                Stok Barang
            </a>
            <a href="{{ route('admin.borrowings') }}" class="block px-6 py-3 bg-blue-800">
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

    <!-- Main Content -->
    <div class="flex-1 bg-gray-100 p-8">
        <h2 class="text-2xl font-bold mb-6">Riwayat Transaksi</h2>

        <!-- Search & Filter -->
        <div class="mb-6 flex flex-wrap gap-4">
            <input type="text" id="searchInput" placeholder="Cari nama atau barang..."
                class="flex-1 px-4 py-2 border rounded focus:outline-none focus:border-blue-500">

            <!-- Filter Fungsi -->
            <select id="functionFilter" class="px-4 py-2 border rounded focus:outline-none focus:border-blue-500">
                <option value="">Semua Fungsi</option>
                @foreach($functions as $func)
                    <option value="{{ $func }}">{{ $func }}</option>
                @endforeach
            </select>

            <!-- Filter Status -->
            <select id="statusFilter" class="px-4 py-2 border rounded focus:outline-none focus:border-blue-500">
                <option value="">Semua Status</option>
                <option value="requested">Requested</option>
                <option value="confirmed">Confirmed</option>
                <option value="cancelled">Cancelled</option>
                <option value="returned">Returned</option>
            </select>

            <button onclick="resetFilters()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Reset Filter
            </button>
        </div>

        <!-- 🆕 Bulk Actions Bar -->
        <div id="bulkActionsBar" class="hidden bg-white rounded-lg shadow-lg p-4 mb-6">
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="selectAll" class="w-5 h-5 cursor-pointer">
                    <label for="selectAll" class="font-medium">Pilih Semua</label>
                </div>
                <div class="h-6 w-px bg-gray-300"></div>
                <span class="text-blue-600 font-semibold">
                    <span id="selectedCount">0</span> item terpilih
                </span>
                <div class="ml-auto flex gap-3">
                    <button onclick="bulkConfirm()" 
                        class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Konfirmasi Terpilih
                    </button>
                    <button onclick="bulkCancel()" 
                        class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Batalkan Terpilih
                    </button>
                    <button onclick="clearSelection()" 
                        class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Bersihkan
                    </button>
                </div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-center px-4 py-3 w-12">
                            <input type="checkbox" id="selectAllHeader" class="w-5 h-5 cursor-pointer">
                        </th>
                        <th class="text-left px-6 py-3">ID</th>
                        <th class="text-left px-6 py-3">Nama Peminjam</th>
                        <th class="text-left px-6 py-3">Fungsi</th>
                        <th class="text-left px-6 py-3">Barang</th>
                        <th class="text-left px-6 py-3">Jumlah</th>
                        <th class="text-left px-6 py-3">Status</th>
                        <th class="text-left px-6 py-3">Tanggal Request</th>
                        <th class="text-left px-6 py-3">Tanggal Diambil</th>
                        <th class="text-left px-6 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody id="borrowingTable">
                    @forelse($borrowings as $borrowing)
                    <tr class="border-b hover:bg-gray-50 borrowing-row" 
                        data-id="{{ $borrowing->id }}"
                        data-name="{{ $borrowing->borrower_name }}" 
                        data-item="{{ $borrowing->item->name }}"
                        data-function="{{ $borrowing->function }}"
                        data-status="{{ $borrowing->status }}">
                        
                        <!-- 🆕 Checkbox Column -->
                        <td class="text-center px-4 py-4">
                            @if($borrowing->status === 'requested')
                            <input type="checkbox" 
                                class="transaction-checkbox w-5 h-5 cursor-pointer" 
                                value="{{ $borrowing->id }}"
                                onchange="handleCheckbox()">
                            @endif
                        </td>

                        <td class="px-6 py-4">{{ $borrowing->id }}</td>
                        <td class="px-6 py-4">{{ $borrowing->borrower_name }}</td>
                        <td class="px-6 py-4">{{ $borrowing->function }}</td>
                        <td class="px-6 py-4">{{ $borrowing->item->name }}</td>
                        <td class="px-6 py-4">{{ $borrowing->quantity }}</td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded text-sm font-semibold
                                @if($borrowing->status === 'requested') bg-yellow-200 text-yellow-800
                                @elseif($borrowing->status === 'confirmed' || $borrowing->status === 'konfirmasi') bg-green-200 text-green-800
                                @elseif($borrowing->status === 'cancelled') bg-red-200 text-red-800
                                @elseif($borrowing->status === 'returned') bg-blue-200 text-blue-800
                                @else bg-gray-200 text-gray-800
                                @endif">
                                {{ $borrowing->status === 'konfirmasi' ? 'Confirmed' : ucfirst($borrowing->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            {{ $borrowing->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-6 py-4">
                            {{ $borrowing->confirmed_at ? $borrowing->confirmed_at->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td class="px-6 py-4">
                            @if($borrowing->status === 'requested')
                            <div class="flex gap-2">
                                <button onclick="confirmSingle({{ $borrowing->id }}, '{{ $borrowing->borrower_name }}', '{{ $borrowing->item->name }}', {{ $borrowing->quantity }})"
                                    class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700"
                                    title="Konfirmasi">
                                    Konfirmasi
                                </button>
                                <button onclick="cancelSingle({{ $borrowing->id }}, '{{ $borrowing->borrower_name }}', '{{ $borrowing->item->name }}', {{ $borrowing->quantity }})"
                                    class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700"
                                    title="Batalkan">
                                    Cancel
                                </button>
                            </div>
                            @elseif($borrowing->status === 'confirmed')
                            <form action="{{ route('admin.borrowings.return', $borrowing->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" 
                                    class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700"
                                    onclick="return confirm('Konfirmasi pengembalian barang?')">
                                    Return
                                </button>
                            </form>
                            @else
                            <span class="text-gray-400 text-sm">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-8 text-gray-500">
                            Tidak ada data transaksi
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 🆕 Modal Konfirmasi -->
<div id="confirmModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="bg-green-600 text-white px-6 py-4 rounded-t-lg flex items-center gap-2">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            <h3 class="text-lg font-semibold">Konfirmasi Transaksi</h3>
        </div>
        <div class="p-6" id="confirmModalBody"></div>
        <div class="px-6 py-4 bg-gray-50 rounded-b-lg flex justify-end gap-3">
            <button onclick="closeModal()" 
                class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Batal
            </button>
            <button onclick="executeConfirm()" 
                class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Ya, Konfirmasi
            </button>
        </div>
    </div>
</div>

<!-- 🆕 Modal Pembatalan -->
<div id="cancelModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="bg-red-600 text-white px-6 py-4 rounded-t-lg flex items-center gap-2">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
            <h3 class="text-lg font-semibold">Batalkan Transaksi</h3>
        </div>
        <div class="p-6" id="cancelModalBody"></div>
        <div class="px-6 py-4 bg-gray-50 rounded-b-lg flex justify-end gap-3">
            <button onclick="closeModal()" 
                class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Tidak
            </button>
            <button onclick="executeCancel()" 
                class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                Ya, Batalkan
            </button>
        </div>
    </div>
</div>

<!-- 🆕 Toast Container -->
<div id="toastContainer" class="fixed bottom-6 right-6 z-50 space-y-3"></div>

@endsection

@section('scripts')
<script>
// ========================================
// VARIABLES
// ========================================
let selectedIds = new Set();
let currentAction = null;
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

// ========================================
// CHECKBOX HANDLING
// ========================================
function handleCheckbox() {
    selectedIds.clear();
    document.querySelectorAll('.transaction-checkbox:checked').forEach(cb => {
        selectedIds.add(parseInt(cb.value));
    });
    updateUI();
}

function updateUI() {
    const count = selectedIds.size;
    document.getElementById('selectedCount').textContent = count;
    document.getElementById('bulkActionsBar').classList.toggle('hidden', count === 0);
    
    const checkboxes = document.querySelectorAll('.transaction-checkbox');
    const checkedCount = document.querySelectorAll('.transaction-checkbox:checked').length;
    const selectAll = document.getElementById('selectAll');
    const selectAllHeader = document.getElementById('selectAllHeader');
    
    if (checkboxes.length === 0) {
        selectAll.checked = false;
        selectAllHeader.checked = false;
        selectAll.indeterminate = false;
        selectAllHeader.indeterminate = false;
        return;
    }
    
    if (checkedCount === 0) {
        selectAll.checked = false;
        selectAllHeader.checked = false;
        selectAll.indeterminate = false;
        selectAllHeader.indeterminate = false;
    } else if (checkedCount === checkboxes.length) {
        selectAll.checked = true;
        selectAllHeader.checked = true;
        selectAll.indeterminate = false;
        selectAllHeader.indeterminate = false;
    } else {
        selectAll.checked = false;
        selectAllHeader.checked = false;
        selectAll.indeterminate = true;
        selectAllHeader.indeterminate = true;
    }
}

document.getElementById('selectAll')?.addEventListener('change', function() {
    toggleSelectAll(this.checked);
});

document.getElementById('selectAllHeader')?.addEventListener('change', function() {
    toggleSelectAll(this.checked);
});

function toggleSelectAll(checked) {
    document.querySelectorAll('.transaction-checkbox').forEach(cb => {
        cb.checked = checked;
    });
    handleCheckbox();
}

function clearSelection() {
    selectedIds.clear();
    document.querySelectorAll('.transaction-checkbox').forEach(cb => {
        cb.checked = false;
    });
    updateUI();
}

// ========================================
// SINGLE ACTIONS
// ========================================
function confirmSingle(id, nama, barang, jumlah) {
    currentAction = { type: 'confirm', ids: [id] };
    document.getElementById('confirmModalBody').innerHTML = `
        <p class="mb-4">Apakah Anda yakin ingin mengkonfirmasi peminjaman ini?</p>
        <div class="bg-blue-50 border border-blue-200 rounded p-4 space-y-2">
            <p><strong>ID:</strong> ${id}</p>
            <p><strong>Peminjam:</strong> ${nama}</p>
            <p><strong>Barang:</strong> ${barang}</p>
            <p><strong>Jumlah:</strong> ${jumlah}</p>
        </div>
    `;
    document.getElementById('confirmModal').classList.remove('hidden');
}

function cancelSingle(id, nama, barang, jumlah) {
    currentAction = { type: 'cancel', ids: [id] };
    document.getElementById('cancelModalBody').innerHTML = `
        <p class="mb-2">Apakah Anda yakin ingin membatalkan peminjaman ini?</p>
        <p class="text-red-600 font-semibold mb-4">Stock akan dikembalikan ke database.</p>
        <div class="bg-yellow-50 border border-yellow-200 rounded p-4 space-y-2">
            <p><strong>ID:</strong> ${id}</p>
            <p><strong>Peminjam:</strong> ${nama}</p>
            <p><strong>Barang:</strong> ${barang}</p>
            <p><strong>Jumlah:</strong> ${jumlah}</p>
        </div>
    `;
    document.getElementById('cancelModal').classList.remove('hidden');
}

// ========================================
// BULK ACTIONS
// ========================================
function bulkConfirm() {
    if (selectedIds.size === 0) return;
    
    currentAction = { type: 'confirm', ids: Array.from(selectedIds) };
    document.getElementById('confirmModalBody').innerHTML = `
        <p class="mb-4">Apakah Anda yakin ingin mengkonfirmasi <strong class="text-blue-600">${selectedIds.size} transaksi</strong> yang dipilih?</p>
        <div class="bg-blue-50 border border-blue-200 rounded p-4">
            <p class="text-sm">Stock akan dikurangi untuk setiap transaksi yang dikonfirmasi.</p>
        </div>
    `;
    document.getElementById('confirmModal').classList.remove('hidden');
}

function bulkCancel() {
    if (selectedIds.size === 0) return;
    
    currentAction = { type: 'cancel', ids: Array.from(selectedIds) };
    document.getElementById('cancelModalBody').innerHTML = `
        <p class="mb-4">Apakah Anda yakin ingin membatalkan <strong class="text-red-600">${selectedIds.size} transaksi</strong> yang dipilih?</p>
        <div class="bg-yellow-50 border border-yellow-200 rounded p-4">
            <p class="text-sm font-semibold text-red-600">Stock akan dikembalikan ke database.</p>
        </div>
    `;
    document.getElementById('cancelModal').classList.remove('hidden');
}

// ========================================
// EXECUTE ACTIONS
// ========================================
async function executeConfirm() {
    if (!currentAction) return;
    
    try {
        const isBulk = currentAction.ids.length > 1;
        const url = isBulk 
            ? '{{ route("admin.borrowings.bulk-confirm") }}'
            : `/admin/borrowings/${currentAction.ids[0]}/confirm`;
        
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(isBulk ? { ids: currentAction.ids } : {})
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showToast(data.message, 'error');
        }
        
        closeModal();
        currentAction = null;
        
    } catch (error) {
        console.error('Error:', error);
        showToast('Terjadi kesalahan saat memproses permintaan', 'error');
        closeModal();
    }
}

async function executeCancel() {
    if (!currentAction) return;
    
    try {
        const isBulk = currentAction.ids.length > 1;
        const url = isBulk 
            ? '{{ route("admin.borrowings.bulk-cancel") }}'
            : `/admin/borrowings/${currentAction.ids[0]}/cancel`;
        
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(isBulk ? { ids: currentAction.ids } : {})
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showToast(data.message, 'error');
        }
        
        closeModal();
        currentAction = null;
        
    } catch (error) {
        console.error('Error:', error);
        showToast('Terjadi kesalahan saat memproses permintaan', 'error');
        closeModal();
    }
}

function closeModal() {
    document.getElementById('confirmModal').classList.add('hidden');
    document.getElementById('cancelModal').classList.add('hidden');
    currentAction = null;
}

// ========================================
// TOAST NOTIFICATION
// ========================================
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    
    const bgColor = type === 'success' ? 'bg-green-600' : 'bg-red-600';
    const icon = type === 'success' 
        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>'
        : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>';
    
    toast.className = `${bgColor} text-white px-6 py-4 rounded-lg shadow-lg flex items-center gap-3 min-w-80 transform transition-all duration-300 translate-x-0 opacity-100`;
    toast.innerHTML = `
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            ${icon}
        </svg>
        <span>${message}</span>
    `;
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ========================================
// FILTER & SEARCH
// ========================================
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const functionFilter = document.getElementById('functionFilter');
const rows = document.querySelectorAll('.borrowing-row');

function filterTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value.toLowerCase();
    const functionValue = functionFilter.value.toLowerCase();

    rows.forEach(row => {
        const name = row.getAttribute('data-name').toLowerCase();
        const item = row.getAttribute('data-item').toLowerCase();
        const status = row.getAttribute('data-status').toLowerCase();
        const func = row.getAttribute('data-function').toLowerCase();

        const matchSearch = name.includes(searchTerm) || item.includes(searchTerm);
        const matchStatus = !statusValue || status === statusValue;
        const matchFunction = !functionValue || func === functionValue;

        if (matchSearch && matchStatus && matchFunction) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function resetFilters() {
    searchInput.value = '';
    statusFilter.value = '';
    functionFilter.value = '';
    filterTable();
}

searchInput.addEventListener('input', filterTable);
statusFilter.addEventListener('change', filterTable);
functionFilter.addEventListener('change', filterTable);

// ========================================
// ALERT AUTO DISMISS
// ========================================
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('[role="alert"]');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 3000);
    });
});
</script>
@endsection