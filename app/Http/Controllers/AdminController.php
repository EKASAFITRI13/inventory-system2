<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Borrowing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard()
    {
        // 🔹 Total jenis barang
        $totalItems = Item::count();

        // 🔹 Barang dengan stok akan habis (< 10)
        $lowStockItems = Item::where('available_stock', '<', 10)
            ->where('available_stock', '>', 0)
            ->pluck('name');

        // 🔹 Barang dengan stok tidak tersedia (0)
        $outOfStockItems = Item::where('available_stock', '=', 0)
            ->pluck('name');

        // 🔹 Barang dengan stok paling banyak
        $mostStockItem = Item::orderByDesc('available_stock')->first();

        // 🔹 Transaksi terakhir
        $recentBorrowings = Borrowing::with('item')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        // 🔹 Data untuk grafik "barang paling banyak dipinjam"
        $topBorrowedItems = Borrowing::select('item_id', DB::raw('SUM(quantity) as total_borrowed'))
            ->groupBy('item_id')
            ->orderByDesc('total_borrowed')
            ->with('item')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact(
            'totalItems',
            'lowStockItems',
            'outOfStockItems',
            'mostStockItem',
            'recentBorrowings',
            'topBorrowedItems'
        ));
    }

    public function items()
    {
        $items = Item::all();
        return view('admin.items', compact('items'));
    }

    public function storeItem(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'stock' => 'required|integer|min:0'
        ]);

        Item::create([
            'name' => $request->name,
            'stock' => $request->stock,
            'total_stock' => $request->stock,
            'available_stock' => $request->stock,
            'unavailable_stock' => 0,
            'most_borrowed' => 0
        ]);

        return back()->with('success', 'Barang berhasil ditambahkan!');
    }

    public function updateStock(Request $request, $id)
    {
        $request->validate([
            'stock' => 'required|integer|min:0'
        ]);

        $item = Item::findOrFail($id);
        $addedStock = $request->stock;

        $item->stock += $addedStock;
        $item->total_stock += $addedStock;
        $item->available_stock += $addedStock;
        $item->save();

        return back()->with('success', 'Stok berhasil ditambahkan!');
    }

    public function deleteItem($id)
    {
        $item = Item::findOrFail($id);

        // 🔹 Cegah hapus barang yang sedang dipinjam
        if ($item->unavailable_stock > 0) {
            return back()->with('error', 'Barang tidak bisa dihapus karena masih ada yang dipinjam!');
        }

        $item->delete();
        return back()->with('success', 'Barang berhasil dihapus!');
    }

    public function borrowings()
    {
        $borrowings = Borrowing::with('item')->orderBy('created_at', 'desc')->get();
        return view('admin.borrowings', compact('borrowings'));
    }

    public function returnItem($id)
    {
        $borrowing = Borrowing::findOrFail($id);

        if ($borrowing->status === 'konfirmasi') {
            return back()->with('error', 'Barang sudah diambil!');
        }

        DB::beginTransaction();
        try {
            $borrowing->status = 'konfirmasi';
            $borrowing->returned_at = now();
            $borrowing->save();

            $item = $borrowing->item;
            $item->save();

            DB::commit();
            return back()->with('success', 'Barang sudah diambil!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}
