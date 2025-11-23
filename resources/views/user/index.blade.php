@extends('layouts.app')

@section('title', 'Pilih Barang - Store GS')

@section('content')
<div class="min-h-screen bg-gray-50">
    <div class="bg-red-600 text-white py-6 px-4">
        <div class="container mx-auto flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold">Selamat Datang di STORE GS</h1>
                <p class="text-sm mt-1">
                    <span class="font-semibold">{{ session('borrower_name') }}</span> - 
                    <span>{{ session('borrower_function') }}</span>
                </p>
                <p class="text-sm mt-2">Silahkan pilih barang yang akan diambil</p>
            </div>
            <a href="{{ route('user.reset') }}" 
               class="bg-white text-red-600 px-4 py-2 rounded hover:bg-gray-100">
               Ganti User
            </a>
        </div>
    </div>

    <div class="container mx-auto px-4 py-8 max-w-4xl">
        <!-- Form Pilih Barang -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Tambah Barang ke Keranjang</h2>
            
            <div class="space-y-4">
                <!-- Dropdown Pilih Barang -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Barang</label>
                    <select id="itemSelect" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 text-base">
                        <option value="">-- Pilih Barang --</option>
                        @foreach($items as $item)
                        <option value="{{ $item->id }}" 
                                data-stock="{{ $item->available_stock }}"
                                data-name="{{ $item->name }}">
                            {{ $item->name }} (Stok: {{ $item->available_stock }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Info Stok -->
                <div id="stockInfo" class="hidden bg-blue-50 border border-blue-200 rounded-lg p-3">
                    <p class="text-sm text-blue-800">
                        <span class="font-semibold">Stok Tersedia:</span> 
                        <span id="availableStock" class="font-bold text-lg">0</span>
                    </p>
                </div>

                <!-- Input Jumlah -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Jumlah</label>
                    <div class="flex items-center gap-3">
                        <button id="btnDecrease" 
                                class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center hover:bg-gray-300 text-xl font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            -
                        </button>
                        <input type="number" id="qtyInput" value="1" min="1" 
                               class="w-24 text-center border border-gray-300 rounded-lg py-3 text-lg font-semibold focus:ring-2 focus:ring-red-500 focus:border-red-500">
                        <button id="btnIncrease" 
                                class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center hover:bg-gray-300 text-xl font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            +
                        </button>
                    </div>
                </div>

                <!-- Tombol Tambah -->
                <button id="btnAddToCart" 
                        class="w-full bg-red-600 text-white py-3 rounded-lg font-semibold hover:bg-red-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    Tambah ke Keranjang
                </button>
            </div>
        </div>

        <!-- List Barang di Keranjang -->
                <button onclick="goToCart()" 
                        id="btnCheckout"
                        class="w-full bg-green-600 text-white py-3 rounded-lg font-semibold hover:bg-green-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                    Lanjut ke Checkout
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const currentUser = "{{ session('borrower_name', 'guest') }}_{{ session('borrower_function', 'guest') }}";
let cart = [];

function getCartKey() {
    return 'cart_' + currentUser;
}

// Elements
const itemSelect = document.getElementById('itemSelect');
const qtyInput = document.getElementById('qtyInput');
const btnDecrease = document.getElementById('btnDecrease');
const btnIncrease = document.getElementById('btnIncrease');
const btnAddToCart = document.getElementById('btnAddToCart');
const stockInfo = document.getElementById('stockInfo');
const availableStock = document.getElementById('availableStock');
const cartList = document.getElementById('cartList');
const totalItems = document.getElementById('totalItems');
const btnCheckout = document.getElementById('btnCheckout');

let maxStock = 0;

// Event: Pilih barang dari dropdown
itemSelect.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    
    if (this.value) {
        maxStock = parseInt(selectedOption.dataset.stock);
        availableStock.textContent = maxStock;
        stockInfo.classList.remove('hidden');
        qtyInput.value = 1;
        qtyInput.max = maxStock;
        btnAddToCart.disabled = false;
        updateQuantityButtons();
    } else {
        stockInfo.classList.add('hidden');
        btnAddToCart.disabled = true;
        qtyInput.value = 1;
    }
});

// Event: Decrease quantity
btnDecrease.addEventListener('click', function() {
    let qty = parseInt(qtyInput.value);
    if (qty > 1) {
        qtyInput.value = qty - 1;
        updateQuantityButtons();
    }
});

// Event: Increase quantity
btnIncrease.addEventListener('click', function() {
    let qty = parseInt(qtyInput.value);
    if (qty < maxStock) {
        qtyInput.value = qty + 1;
        updateQuantityButtons();
    } else {
        showToast('Stok tidak mencukupi!', 'error');
    }
});

// Event: Input quantity manual
qtyInput.addEventListener('input', function() {
    let qty = parseInt(this.value);
    if (qty > maxStock) {
        this.value = maxStock;
        showToast('Jumlah melebihi stok tersedia!', 'error');
    }
    if (qty < 1) {
        this.value = 1;
    }
    updateQuantityButtons();
});

// Update state tombol +/-
function updateQuantityButtons() {
    const qty = parseInt(qtyInput.value);
    btnDecrease.disabled = qty <= 1;
    btnIncrease.disabled = qty >= maxStock;
}

// Event: Tambah ke keranjang
btnAddToCart.addEventListener('click', function() {
    const itemId = parseInt(itemSelect.value);
    const itemName = itemSelect.options[itemSelect.selectedIndex].dataset.name;
    const qty = parseInt(qtyInput.value);
    
    if (!itemId || qty < 1) {
        showToast('Pilih barang dan jumlah dengan benar!', 'error');
        return;
    }
    
    // Cek apakah barang sudah ada di keranjang
    const existingItem = cart.find(item => item.id === itemId);
    
    if (existingItem) {
        existingItem.quantity += qty;
        showToast('Jumlah barang diperbarui!', 'success');
    } else {
        cart.push({ id: itemId, name: itemName, quantity: qty });
        showToast('Barang ditambahkan ke keranjang!', 'success');
    }
    
    // Reset form
    itemSelect.value = '';
    qtyInput.value = 1;
    stockInfo.classList.add('hidden');
    btnAddToCart.disabled = true;
    
    // Update tampilan
    saveCart();
    renderCart();
});

// Render cart list
function renderCart() {
    if (cart.length === 0) {
        cartList.innerHTML = '<p class="text-gray-500 text-center py-8">Keranjang masih kosong</p>';
        btnCheckout.disabled = true;
        totalItems.textContent = '0';
        return;
    }
    
    let html = '';
    let total = 0;
    
    cart.forEach((item, index) => {
        total += item.quantity;
        html += `
            <div class="flex items-center justify-between bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="flex-1">
                    <h3 class="font-semibold text-gray-800">${item.name}</h3>
                    <p class="text-sm text-gray-600">Jumlah: <span class="font-bold">${item.quantity}</span></p>
                </div>
                <button onclick="removeFromCart(${index})" 
                        class="text-red-600 hover:text-red-800 hover:bg-red-50 p-2 rounded transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </div>
        `;
    });
    
    cartList.innerHTML = html;
    totalItems.textContent = total;
    btnCheckout.disabled = false;
}

// Remove item from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    saveCart();
    renderCart();
    showToast('Barang dihapus dari keranjang', 'success');
}

// Save cart to localStorage
function saveCart() {
    localStorage.setItem(getCartKey(), JSON.stringify(cart));
}

// Load cart from localStorage
function loadCart() {
    const cartData = localStorage.getItem(getCartKey());
    if (cartData) {
        cart = JSON.parse(cartData);
        renderCart();
    }
}

// Go to checkout
function goToCart() {
    if (cart.length === 0) {
        showToast('Keranjang masih kosong!', 'error');
        return;
    }
    window.location.href = '{{ route('user.cart') }}';
}

// Toast notification
function showToast(message, type = 'success') {
    document.querySelectorAll('.toast-notification').forEach(t => t.remove());

    const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
    const toast = document.createElement('div');
    toast.className = `toast-notification fixed top-5 right-5 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-fade-in-down`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Initialize
loadCart();
btnAddToCart.disabled = true;
</script>

<style>
@keyframes fade-in-down {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in-down {
    animation: fade-in-down 0.3s ease-out;
}
</style>
@endsection