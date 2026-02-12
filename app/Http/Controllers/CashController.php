<?php

namespace App\Http\Controllers;

use App\Helpers\FlashData;
use App\Models\BalanceStores;
use App\Models\Cash;
use App\Models\CashFlow;
use App\Models\PurchaseOrder;
use App\Models\SaleDebtPayment;
use App\Models\Sales;
use App\Models\Store;
use App\Models\SubProduct;
use Illuminate\Http\Request;
use Throwable;

class CashController extends Controller
{
    public function index()
    {
        $roleUser = userRoleName();

        $storeId = request('store');
        $start_date = request('start_date');
        $end_date = request('end_date');

        $store = Store::all();
        $cashIn = [];
        $saleCount = 0;
        $totalPiutang = 0;
        $totalPiutangPaid = 0;
        $totalOrderTempo = 0;
        $totalOrderCash = 0;
        $totalOrderPaidTempo = 0;
        $totalOrderRemainingTempo = 0;
        $countIn = 0;
        $cashModal = [];
        $countModal = 0;
        $cashOperasional = [];
        $countOperasional = 0;
        $balanceStore = [];
        $totalAssets = 0;
        $nominalProduct = 0;

        if ($storeId) {
            if ($roleUser === 'Super Admin') {
                $cashIn = Cash::with('store', 'user')
                    ->where('type_cash', 1)
                    ->where('store_id', $storeId)
                    ->whereBetween('tgl', [$start_date, $end_date])
                    ->get();
            } else {
                $userStore = userStore();
                $stores = Store::where('name', $userStore)->first();
                $cashIn = Cash::with('store', 'user')
                    ->where('type_cash', 1)
                    ->where('store_id', $stores->id)
                    ->whereBetween('tgl', [$start_date, $end_date])
                    ->get();
                $storeId = $stores->id;
            }


            $saleCount = Sales::where('payment_method', 1)
                ->where('store_id', $storeId)
                ->whereBetween('created_at', [$start_date, $end_date])
                ->sum('grand_total');
            $totalPiutang = SaleDebtPayment::join('sales', 'sales.id', '=', 'sale_debt_payments.sale_id')
                ->where('sale_debt_payments.status', 1)
                ->where('sales.store_id', $storeId)
                ->whereBetween('sale_debt_payments.created_at', [$start_date, $end_date])
                ->sum('remaining');
            $totalPiutangPaid = SaleDebtPayment::join('sales', 'sales.id', '=', 'sale_debt_payments.sale_id')
                ->where('sales.store_id', $storeId)
                ->whereBetween('sale_debt_payments.created_at', [$start_date, $end_date])
                ->sum('paid');
            $totalOrderCash = PurchaseOrder::where('payment_method', 'cash')
                ->where('store_id', $storeId)
                ->whereBetween('created_at', [$start_date, $end_date])
                ->sum('grand_total');
            $totalOrderTempo = PurchaseOrder::where('payment_method', 'tempo')
                ->where('store_id', $storeId)
                ->whereBetween('created_at', [$start_date, $end_date])
                ->sum('grand_total');
            $totalOrderRemainingTempo = PurchaseOrder::where('payment_method', 'tempo')
                ->where('store_id', $storeId)
                ->whereBetween('created_at', [$start_date, $end_date])
                ->sum('remaining');
            $totalOrderPaidTempo = PurchaseOrder::where('payment_method', 'tempo')
                ->where('store_id', $storeId)
                ->whereBetween('created_at', [$start_date, $end_date])
                ->sum('paid');
            $countIn = Cash::with('store', 'user')
                ->where('type_cash', 1)
                ->where('store_id', $storeId)
                ->whereBetween('tgl', [$start_date, $end_date])
                ->sum('amount');
            $cashModal = Cash::with('store', 'user')
                ->where('type_cash', 2)
                ->where('store_id', $storeId)
                ->where('type_cash_out', 1)
                ->whereBetween('tgl', [$start_date, $end_date])
                ->get();
            $countModal = Cash::with('store', 'user')
                ->where('type_cash', 2)
                ->where('type_cash_out', 1)
                ->where('store_id', $storeId)
                ->whereBetween('tgl', [$start_date, $end_date])
                ->sum('amount');
            $cashOperasional = Cash::with('store', 'user')
                ->where('type_cash', 2)
                ->where('type_cash_out', 2)
                ->where('store_id', $storeId)
                ->whereBetween('tgl', [$start_date, $end_date])
                ->get();
            $countOperasional = Cash::with('store', 'user')
                ->where('type_cash', 2)
                ->where('type_cash_out', 2)
                ->where('store_id', $storeId)
                ->whereBetween('tgl', [$start_date, $end_date])
                ->sum('amount');
            $balanceStore = BalanceStores::where('store_id', $storeId)->first();

            //total assets penjabaran
            //===========================//
            $product = SubProduct::join('products', 'products.id', '=', 'sub_products.product_id')
                ->where('products.store_id', $storeId)
                ->get();

            $nominalProduct = 0;

            foreach ($product as $items) {
                $nominalProduct += $items->selling_price * $items->stock;
            }


            //rumus asset adalah total nominal barang + nominal piutang customer + balance store - hutang
            $totalAssets = $nominalProduct  + $balanceStore->grand_total - $totalOrderRemainingTempo;
        }

        // } else {
        //     $storeName = userStore();
        //     $store = Store::where('name', $storeName)->first();
        //     $cashIn = Cash::with('store', 'user')
        //         ->where('store_id', $store->id)
        //         ->where('type_cash', 1)
        //         ->get();
        //     $countIn = Cash::with('store', 'user')
        //         ->where('store_id', $store->id)
        //         ->where('type_cash', 1)
        //         ->sum('amount');
        //     $cashModal = Cash::with('store', 'user')
        //         ->where('store_id', $store->id)
        //         ->where('type_cash', 2)
        //         ->where('type_cash_out', 1)
        //         ->get();

        //     $countModal = Cash::with('store', 'user')
        //         ->where('store_id', $store->id)
        //         ->where('type_cash', 2)
        //         ->where('type_cash_out', 1)
        //         ->sum('amount');
        //     $cashOperasional = Cash::with('store', 'user')
        //         ->where('store_id', $store->id)
        //         ->where('type_cash', 2)
        //         ->where('type_cash_out', 2)
        //         ->get();
        //     $countOperasional = Cash::with('store', 'user')
        //         ->where('store_id', $store->id)
        //         ->where('type_cash', 2)
        //         ->where('type_cash_out', 2)
        //         ->sum('amount');
        // }


        return view('pages.cash.index', compact('cashIn', 'cashModal', 'cashOperasional', 'countModal', 'countOperasional', 'countIn', 'store', 'saleCount', 'totalPiutang', 'totalOrderCash', 'totalOrderTempo', 'totalPiutangPaid', 'totalOrderPaidTempo', 'totalOrderRemainingTempo', 'balanceStore', 'totalAssets', 'nominalProduct'));
    }

    public function create()
    {
        $roleUser = userRoleName();
        if ($roleUser === 'Super Admin') {

            $stores = Store::all();
        } else {
            $stores = null;
        }
        return view('pages.cash.create', compact('stores'));
    }

    public function store(Request $request)
    {
        try {
            $roleUser = userRoleName();
            if ($roleUser === 'Super Admin') {
                $cash = Cash::create([
                    'id' => generateUuid(),
                    'number' => 'CH' . date('YmdHis'),
                    'amount' => $request->amount,
                    'note' => $request->note,
                    'type_cash' => $request->type_cash,
                    'type_cash_out' => $request->type_cash_out,
                    'user_id' => auth()->user()->id,
                    'store_id' => $request->store_id,
                    'tgl' => $request->tgl,
                ]);
                CashFlow::create([
                    'number' => 'CSF-' . date('YmdHis'),
                    'type_cash' => $request->type_cash,
                    'type_cash_out' => $request->type_cash_out,
                    'amount' => $request->amount,
                    'cash_id' => $cash->id,
                    'note' => 'Arus Kas : ' . $request->note,
                    'store_id' => $request->store_id
                ]);
            } else {
                $storeUser = userStore();
                $store = Store::where('name', $storeUser)->first();
                $cash  = Cash::create([
                    'id' => generateUuid(),
                    'number' => 'CH' . date('YmdHis'),
                    'amount' => $request->amount,
                    'note' => $request->note,
                    'type_cash' => $request->type_cash,
                    'type_cash_out' => $request->type_cash_out ?? null,
                    'user_id' => auth()->user()->id,
                    'store_id' => $store->id,
                    'tgl' => $request->tgl
                ]);
                CashFlow::create([
                    'number' => 'CSF-' . date('YmdHis'),
                    'type_cash' => $request->type_cash,
                    'type_cash_out' => $request->type_cash_out,
                    'cash_id' => $cash->id,
                    'amount' => $request->amount,
                    'note' => 'Arus Kas : ' . $request->note,
                    'store_id' => $store->id
                ]);
            }
            FlashData::success_alert('Berhasil menambahkan data arus kas');
            return redirect()->route('cash.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function show($cashId)
    {
        $cash = Cash::where('id', $cashId)->first();
        $roleUser = userRoleName();
        if ($roleUser === 'Super Admin') {
            $stores = Store::all();
        } else {
            $stores = null;
        }
        return view('pages.cash.edit', compact('stores', 'cash'));
    }

    public function update(Request $request, $cashId)
    {
        try {
            $roleUser = userRoleName();
            if ($roleUser === 'Super Admin') {
                $cash = Cash::where('id', $cashId)->update([
                    'amount' => $request->amount,
                    'note' => $request->note,
                    'type_cash' => $request->type_cash,
                    'type_cash_out' => $request->type_cash_out ?? null,
                    'store_id' => $request->store_id,
                    'tgl' => $request->tgl
                ]);
                CashFlow::where('cash_id', $cashId)->update([
                    'type_cash' => $request->type_cash,
                    'type_cash_out' => $request->type_cash_out,
                    'amount' => $request->amount,
                    'note' => 'Arus Kas : ' . $request->note,
                    'store_id' => $request->store_id
                ]);
            } else {
                Cash::where('id', $cashId)->update([
                    'amount' => $request->amount,
                    'note' => $request->note,
                    'type_cash' => $request->type_cash,
                    'tgl' => $request->tgl,
                    'type_cash_out' => $request->type_cash_out ?? null,
                ]);
                CashFlow::where('cash_id', $cashId)->update([
                    'type_cash' => $request->type_cash,
                    'type_cash_out' => $request->type_cash_out,
                    'amount' => $request->amount,
                    'note' => 'Arus Kas : ' . $request->note,
                ]);
            }
            FlashData::success_alert('Berhasil merubah data arus kas');
            return redirect()->route('cash.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function delete(Request $request)
    {
        try {
            Cash::where('id', $request->idCash)->delete();
            CashFlow::where('cash_id', $request->idCash)->delete();
            FlashData::success_alert('Berhasil menghapus data');
            return response()->json(['message' => 'Data deleted successfully'], 200);
        } catch (Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }
}
