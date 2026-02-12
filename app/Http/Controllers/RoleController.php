<?php

namespace App\Http\Controllers;

use App\Helpers\FlashData;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::all();

        return view('pages.roles.index', compact('roles'));
    }

    public function create()
    {
        return view('pages.roles.create');
    }

    public function store(Request $request)
    {
        try {
            Role::create($request->all());

            FlashData::success_alert('Berhasil menambah data peran');
            return redirect()->route('roles.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function edit($idRole)
    {
        $role = Role::where('id', $idRole)->first();
        if (!$role) {
            FlashData::danger_alert('Data role tidak ditemukan');
            return redirect()->route('roles.index');
        }

        return view('pages.roles.edit', compact('role'));
    }


    public function prosesEdit(Request $request, $idRole)
    {
        try {
            $role = Role::where('id', $idRole)->first();
            if (!$role) {
                FlashData::danger_alert('Data role tidak ditemukan');
                return redirect()->route('roles.index');
            }

            Role::where('id', $role->id)->update([
                'name' => $request->name
            ]);

            FlashData::success_alert('Berhasil mengubah data peran');
            return redirect()->route('roles.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }
}
