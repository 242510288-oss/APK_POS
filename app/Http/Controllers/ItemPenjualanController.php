<?php

namespace App\Http\Controllers;

use App\Models\ItemPenjualan;
use App\Models\Penjualan;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ItemPenjualanController extends Controller
{
    /**
     * STORE
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:produk,id',
            'quantity'   => 'required|integer|min:1'
        ]);

        try {

            DB::transaction(function () use ($request) {

                $sale = Penjualan::where('user_id', Auth::id())
                    ->where('status', 'OPEN')
                    ->firstOrFail();

                // LOCK PRODUK
                $product = Produk::lockForUpdate()
                    ->findOrFail($request->product_id);

                /**
                 * CEK STOK
                 */
                if ($product->stok < $request->quantity) {
                    throw new \Exception('Stok produk tidak mencukupi');
                }

                /**
                 * KURANGI STOK
                 */
                $product->decrement('stok', $request->quantity);

                /**
                 * CEK ITEM SUDAH ADA?
                 */
                $item = ItemPenjualan::where('penjualan_id', $sale->id)
                    ->where('produk_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                if ($item) {

                    // UPDATE QTY
                    $item->kuantitas += $request->quantity;

                } else {

                    // CREATE ITEM BARU
                    $item = new ItemPenjualan([
                        'penjualan_id' => $sale->id,
                        'produk_id'    => $product->id,
                        'kuantitas'    => $request->quantity,
                        'harga_satuan' => $product->harga_jual,
                    ]);
                }

                /**
                 * SUBTOTAL
                 */
                $item->subtotal =
                    $item->kuantitas * $item->harga_satuan;

                $item->save();

                /**
                 * UPDATE TOTAL
                 */
                $sale->update([
                    'total_pembayaran' =>
                        $sale->itemPenjualan()->sum('subtotal')
                ]);
            });

            return back()->with('success', 'Produk berhasil ditambahkan');

        } catch (\Exception $e) {

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * UPDATE QTY
     */
    public function update(Request $request, ItemPenjualan $itempenjualan)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        try {

            DB::transaction(function () use ($request, $itempenjualan) {

                $produk = $itempenjualan->produk()
                    ->lockForUpdate()
                    ->first();

                $qtyLama = $itempenjualan->kuantitas;
                $qtyBaru = $request->quantity;

                $selisih = $qtyBaru - $qtyLama;

                /**
                 * JIKA QTY BERTAMBAH
                 */
                if ($selisih > 0) {

                    if ($produk->stok < $selisih) {
                        throw new \Exception('Stok tidak mencukupi');
                    }

                    $produk->decrement('stok', $selisih);
                }

                /**
                 * JIKA QTY BERKURANG
                 */
                if ($selisih < 0) {
                    $produk->increment('stok', abs($selisih));
                }

                /**
                 * UPDATE ITEM
                 */
                $itempenjualan->update([
                    'kuantitas' => $qtyBaru,
                    'subtotal'  =>
                        $qtyBaru * $itempenjualan->harga_satuan
                ]);

                /**
                 * UPDATE TOTAL
                 */
                $penjualan = $itempenjualan->penjualan;

                $penjualan->update([
                    'total_pembayaran' =>
                        $penjualan->itemPenjualan()->sum('subtotal')
                ]);
            });

            return back()->with('success', 'Item berhasil diupdate');

        } catch (\Exception $e) {

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * DELETE ITEM
     */
    public function destroy(ItemPenjualan $itempenjualan)
    {
        $this->authorize('delete', $itempenjualan);
        DB::transaction(function () use ($itempenjualan) {

            $produk = $itempenjualan->produk;
            $sale   = $itempenjualan->penjualan;

            /**
             * KEMBALIKAN STOK
             */
            $produk->increment(
                'stok',
                $itempenjualan->kuantitas
            );

            /**
             * HAPUS ITEM
             */
            $itempenjualan->delete();

            /**
             * UPDATE TOTAL
             */
            $sale->update([
                'total_pembayaran' =>
                    $sale->itemPenjualan()->sum('subtotal')
            ]);
        });

        return back()->with('success', 'Item dihapus');
    }
}