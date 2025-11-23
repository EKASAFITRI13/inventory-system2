<?php
// app/Http/Controllers/AdminController.php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Borrowing;
use App\Mail\LowStockNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
    /**
     * Cek dan kirim notifikasi jika stok <= 20
     */
    private function checkAndNotifyLowStock(Item $item)
    {
        // Cek apakah stok tersedia <= 20
        if ($item->available_stock <= 20 && $item->available_stock > 0) {
            // Cek apakah email sudah pernah dikirim dalam 24 jam terakhir
            // (untuk menghindari spam email)
            $cacheKey = 'low_stock_notified_' . $item->id;
            
            if (!cache()->has($cacheKey)) {
                try {
                    // Ambil email admin dari config atau env
                    $adminEmail = config('mail.admin_email', env('ADMIN_EMAIL', 'admin@example.com'));
                    
                    // Kirim email
                    Mail::to($adminEmail)->send(new LowStockNotification($item));
                    
                    // Simpan ke cache selama 24 jam
                    cache()->put($cacheKey, true, now()->addHours(24));
                    
                    Log::info("Low stock notification sent for item: {$item->name}");
                } catch (\Exception $e) {
                    Log::error("Failed to send low stock notification: " . $e->getMessage());
                }
            }
        }
    }

    /* =============================
       DASHBOARD (UPDATED)
       ============================= */
    public function dashboard(Request $request)
    {
        // Data yang sudah ada
        $totalItems = Item::count();

        $lowStockItems = Item::where('available_stock', '<', 10)
            ->where('available_stock', '>', 0)
            ->pluck('name');

        $outOfStockItems = Item::where('available_stock', '=', 0)
            ->pluck('name');

        $mostStockItem = Item::orderByDesc('available_stock')->first();

        $topBorrowedItems = Borrowing::select('item_id', DB::raw('SUM(quantity) as total_borrowed'))
            ->groupBy('item_id')
            ->orderByDesc('total_borrowed')
            ->with('item')
            ->take(10)
            ->get();

        // ====== TAMBAHAN BARU: REKAP PER FUNGSI ======
        
        // Filter periode
        $year = $request->input('year', date('Y'));
        $month = $request->input('month', 'all');
        $selectedFunction = $request->input('function', 'all');

        // Query rekap per fungsi dan barang
        $rekapQuery = Borrowing::select(
                'function',
                'item_id',
                DB::raw('SUM(quantity) as total_jumlah')
            )
            ->with('item')
            ->where('status', 'confirmed');

        if ($year && $year != 'all') {
            $rekapQuery->whereYear('confirmed_at', $year);
        }

        if ($month && $month != 'all') {
            $rekapQuery->whereMonth('confirmed_at', $month);
        }

        if ($selectedFunction && $selectedFunction != 'all') {
            $rekapQuery->where('function', $selectedFunction);
        }

        $rekapData = $rekapQuery
            ->groupBy('function', 'item_id')
            ->orderBy('function')
            ->get()
            ->groupBy('function');

        $totalTransaksiPerFungsi = Borrowing::select('function', DB::raw('COUNT(*) as total'))
            ->where('status', 'confirmed')
            ->when($year && $year != 'all', function($q) use ($year) {
                $q->whereYear('confirmed_at', $year);
            })
            ->when($month && $month != 'all', function($q) use ($month) {
                $q->whereMonth('confirmed_at', $month);
            })
            ->groupBy('function')
            ->pluck('total', 'function');

        $availableFunctions = Borrowing::select('function')
            ->distinct()
            ->whereNotNull('function')
            ->pluck('function');

        $availableYears = Borrowing::selectRaw('YEAR(confirmed_at) as year')
            ->whereNotNull('confirmed_at')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        return view('admin.dashboard', compact(
            'totalItems',
            'lowStockItems',
            'outOfStockItems',
            'mostStockItem',
            'topBorrowedItems',
            'rekapData',
            'totalTransaksiPerFungsi',
            'availableFunctions',
            'availableYears',
            'year',
            'month',
            'selectedFunction'
        ));
    }

    /* Halaman Item */
    public function items()
    {
        $items = Item::orderBy('name', 'asc')->get();
        return view('admin.items', compact('items'));
    }

    /* Tambah Item Baru / Tambah stok */
    public function storeItem(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'stock' => 'required|integer|min:0'
        ]);

        $name = trim($request->name);
        $addStock = (int) $request->stock;

        $existingItem = Item::where('name', $name)->first();

        if ($existingItem) {
            $existingItem->total_stock += $addStock;
            $existingItem->available_stock += $addStock;

            if (isset($existingItem->stock)) {
                $existingItem->stock = $existingItem->total_stock;
            }

            $existingItem->save();
            
            // Cek stok setelah update
            $this->checkAndNotifyLowStock($existingItem);
            
            return back()->with('success', 'Barang sudah ada — stok berhasil ditambahkan!');
        }

        $item = Item::create([
            'name' => $name,
            'total_stock' => $addStock,
            'available_stock' => $addStock,
            'unavailable_stock' => 0,
            'most_borrowed' => 0,
            'stock' => $addStock
        ]);

        // Cek stok untuk item baru
        $this->checkAndNotifyLowStock($item);

        return back()->with('success', 'Barang baru berhasil ditambahkan!');
    }

    /* Update Item */
    public function updateItem(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:items,name,' . $id,
            'total_stock' => 'required|integer|min:0',
            'add_stock' => 'nullable|integer|min:0'
        ]);

        $item = Item::findOrFail($id);

        $item->name = $request->name;

        $unavailable = $item->unavailable_stock;
        $newTotal = (int)$request->total_stock;

        $add = (int)($request->add_stock ?? 0);
        if ($add > 0) {
            $newTotal += $add;
        }

        $item->total_stock = $newTotal;
        $item->available_stock = max(0, $newTotal - $unavailable);

        if (isset($item->stock)) {
            $item->stock = $item->total_stock;
        }

        $item->save();

        // Cek stok setelah update
        $this->checkAndNotifyLowStock($item);

        return redirect()->route('admin.items')->with('success', 'Item berhasil diperbarui!');
    }

    /* Hapus Item */
    public function deleteItem($id)
    {
        $item = Item::findOrFail($id);

        if ($item->unavailable_stock > 0) {
            return back()->with('error', 'Tidak bisa hapus barang yang masih dipinjam!');
        }

        $item->delete();
        return back()->with('success', 'Barang berhasil dihapus!');
    }

    /* Riwayat Peminjaman */
    public function borrowings(Request $request)
    {
        $query = Borrowing::with('item');

        if ($request->function != '') {
            $query->where('function', $request->function);
        }

        if ($request->status != '') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('borrower_name', 'like', "%{$search}%")
                  ->orWhereHas('item', function($sub) use ($search) {
                      $sub->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $borrowings = $query->orderBy('created_at', 'desc')->get();
        $functions = Borrowing::select('function')->distinct()->pluck('function');

        if ($request->ajax()) {
            return response()->json(['success' => true, 'data' => $borrowings]);
        }

        return view('admin.borrowings', compact('borrowings', 'functions'));
    }

    /* =============================
       KONFIRMASI PEMINJAMAN
       (NO STOCK CHANGE)
       ============================= */
    public function confirmBorrowing($id)
    {
        try {
            DB::beginTransaction();

            $borrow = Borrowing::with('item')->findOrFail($id);

            if ($borrow->status !== 'requested') {
                return response()->json([
                    'success' => false,
                    'message' => 'Peminjaman tidak bisa dikonfirmasi!'
                ], 400);
            }

            $borrow->update([
                'status' => 'confirmed',
                'confirmed_at' => now()
            ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Peminjaman berhasil dikonfirmasi!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /* =============================
       BATAL PEMINJAMAN
       (STOCK DIKEMBALIKAN + CEK NOTIFIKASI)
       ============================= */
    public function cancelBorrowing($id)
    {
        try {
            DB::beginTransaction();

            $borrow = Borrowing::with('item')->findOrFail($id);

            if ($borrow->status !== 'requested') {
                return response()->json([
                    'success' => false,
                    'message' => 'Peminjaman tidak bisa dibatalkan!'
                ], 400);
            }

            $item = $borrow->item;

            // Kembalikan stok
            $item->available_stock += $borrow->quantity;
            $item->unavailable_stock -= $borrow->quantity;
            if ($item->unavailable_stock < 0) $item->unavailable_stock = 0;
            $item->save();

            // Cek stok setelah dikembalikan
            $this->checkAndNotifyLowStock($item);

            // Update status
            $borrow->update([
                'status' => 'cancelled',
                'cancelled_at' => now()
            ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Peminjaman berhasil dibatalkan!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /* BULK CONFIRM (NO STOCK CHANGE) */
    public function bulkConfirm(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:borrowings,id'
        ]);

        try {
            DB::beginTransaction();

            $borrowings = Borrowing::whereIn('id', $request->ids)
                ->where('status', 'requested')
                ->get();

            foreach ($borrowings as $b) {
                $b->update([
                    'status' => 'confirmed',
                    'confirmed_at' => now()
                ]);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => count($borrowings) . ' peminjaman dikonfirmasi!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /* BULK CANCEL (STOCK BACK + CEK NOTIFIKASI) */
    public function bulkCancel(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:borrowings,id'
        ]);

        try {
            DB::beginTransaction();

            $borrowings = Borrowing::with('item')
                ->whereIn('id', $request->ids)
                ->where('status', 'requested')
                ->get();

            foreach ($borrowings as $b) {
                $item = $b->item;

                $item->available_stock += $b->quantity;
                $item->unavailable_stock -= $b->quantity;
                if ($item->unavailable_stock < 0) $item->unavailable_stock = 0;
                $item->save();

                // Cek stok setelah dikembalikan
                $this->checkAndNotifyLowStock($item);

                $b->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now()
                ]);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => count($borrowings) . ' peminjaman dibatalkan!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}