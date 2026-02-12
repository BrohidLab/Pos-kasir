<?php

namespace App\Http\Controllers;

use App\Helpers\FlashData;
use App\Imports\ProductImport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\SubProduct;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProductController extends Controller
{
    public function index()
    {
        $roleuser = userRoleName();
        if ($roleuser === 'Super Admin') {
            $product = SubProduct::join('products', 'products.id', '=', 'sub_products.product_id')->select('sub_products.*')->get();
        } else {
            $userStore = userStore();
            $stores = Store::where('name', $userStore)->first();
            $product = SubProduct::join('products', 'products.id', '=', 'sub_products.product_id')->where('store_id', $stores->id)->select('sub_products.*')->get();
        }

        return view('pages.product.index', compact('product'));
    }

    public function create()
    {
        $roleuser = userRoleName();
        if ($roleuser === 'Super Admin') {
            $supplier = Supplier::all();
            $brand = Brand::all();
            $store = Store::all();
            $category = Category::all();
        } else {
            $userStore = userStore();
            $stores = Store::where('name', $userStore)->first();
            $supplier = Supplier::where('store_id', $stores->id)->get();
            $brand = Brand::where('store_id', $stores->id)->get();
            $store = Store::where('id', $stores->id)->get();
            $category = Category::where('store_id', $stores->id)->get();
        }

        return view('pages.product.create', compact('supplier', 'brand', 'store', 'category'));
    }

    public function store(Request $request)
    {
        try {
            $generateNumber = 'CPD' . date('YmdHis');

            Product::create([
                'number' => $generateNumber,
                'name' => $request->name,
                'brand_id' => $request->brand_id,
                'category_id' => $request->category_id,
                'supplier_id' => $request->supplier_id,
                'size' => $request->size,
                'seri' => $request->seri,
                'satuan' => $request->satuan,
                'stock' => $request->stock,
                'stock_minimum' => $request->stock_minimum,
                'purchase_price' => $request->purchase_price,
                'selling_price' => $request->selling_price,
                'store_id' => $request->store_id,
                'user_id' => auth()->user()->id
            ]);

            FlashData::success_alert('Berhasil menambahkan produk baru');
            return redirect()->route('product.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function show($idProduct)
    {
        $product = SubProduct::join('products', 'products.id', '=', 'sub_products.product_id')->where('sub_products.id', $idProduct)->select('sub_products.*')->first();
        //  dd($product);
        $roleuser = userRoleName();
        if ($roleuser === 'Super Admin') {
            $supplier = Supplier::all();
            $brand = Brand::all();
            $store = Store::all();
            $category = Category::all();
        } else {
            $userStore = userStore();
            $stores = Store::where('name', $userStore)->first();
            $supplier = Supplier::where('store_id', $stores->id)->get();
            $brand = Brand::where('store_id', $stores->id)->get();
            $store = Store::where('id', $stores->id)->get();
            $category = Category::where('store_id', $stores->id)->get();
        }

        return view('pages.product.edit', compact('supplier', 'brand', 'store', 'category', 'product'));
    }

    public function searchProduct(Request $request)
    {
        $product = Product::where('supplier_id', $request->supplier)->where('number', 'LIKE', '%' . $request->product_code . '%')->get();

        return response()->json(['data' => $product]);
    }

    public function searchCategory(Request $request)
    {
        $data = Category::where('name', 'LIKE', '%' . $request->category_name . '%')->get();

        return response()->json(['data' => $data]);
    }

    public function update(Request $request, $idProduct)
    {
        try {

            $subPro = SubProduct::where('id', $idProduct)->first();
            // dd($idProduct);
            Product::where('id', $subPro->product_id)->update([
                'name' => $request->name,
                'brand_id' => $request->brand_id,
                'category_id' => $request->category_id,
                'supplier_id' => $request->supplier_id,
                'size' => $request->size,
                'seri' => $request->seri,
                'satuan' => $request->satuan,
                'stock_minimum' => $request->stock_minimum,
                'store_id' => $request->store_id,
            ]);

            SubProduct::where('id', $subPro->id)->update([
                'stock' => $request->stock,
                'purchase_price' => $request->purchase_price,
                'selling_price' => $request->selling_price,
            ]);

            FlashData::success_alert('Berhasil merubah data produk');
            return redirect()->route('product.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function delete(Request $request)
    {
        try {
            SubProduct::where('id', $request->idProduct)->delete();
            FlashData::success_alert('Berhasil menghapus data');
            return redirect()->route('product.index');
        } catch (Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->route('product.index');
        }
    }

    public function importProduct(Request $request)
{
    try {
        $request->validate(['file' => 'required|mimes:csv,xls,xlsx']);

        $file = $request->file('file');
        $nama_file = rand() . $file->getClientOriginalName();

        // Gunakan base_path untuk menuju direktori proyek, lalu menuju public_html
        $destinationPath = base_path('../public_html/import/product');  // Folder tujuan di public_html
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);  // Membuat folder jika belum ada
        }

        // Pindahkan file ke folder public_html
        $file->move($destinationPath, $nama_file);

        // Setelah file dipindahkan, lakukan impor menggunakan path yang benar
        $filePath = $destinationPath . '/' . $nama_file;
        Excel::import(new ProductImport, $filePath);

        FlashData::success_alert('Berhasil melakukan import product');
        return redirect()->route('product.index');
    } catch (\Throwable $th) {
        dd($th); // Untuk debugging error
        FlashData::danger_alert($th->getMessage());
        return redirect()->back();
    }
}

}
