<?php

namespace App\Http\Controllers;

use App\Helpers\FlashData;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\Store;
use App\Models\User;
use App\Models\UserPermission;
use App\Models\UserStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpParser\Node\Stmt\TryCatch;
use Throwable;

class UserController extends Controller
{
    public function index()
    {
        $data = User::query();
        $data->select('users.*', 'roles.name as role_name', 'stores.name as store_name');
        $data->join('role_users', 'role_users.user_id', '=', 'users.id');
        $data->join('roles', 'roles.id', '=', 'role_users.role_id');
        $data->leftjoin('user_stores', 'user_stores.user_id', '=', 'users.id');
        $data->leftjoin('stores', 'stores.id', '=', 'user_stores.store_id');
        $users = $data->get();

        return view('pages.users.index', compact('users'));
    }

    public function create()
    {
        $store = Store::all();
        $roles = Role::all();

        return view('pages.users.create', compact('roles', 'store'));
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make(request()->all(), [
                'name' => 'required',
                'username' => 'required|unique:users',
                'password' => 'required|confirmed|min:6',
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors()->toJson(), 400);
            }

            $input['id'] = generateUuid();
            $input['name'] = request()->name;
            $input['username'] = request()->username;
            $input['password'] = bcrypt(request()->password);
            User::create($input);
            $users = User::where('name', request()->name)->first();
            // error_log($users);
            // dd($users);
            RoleUser::create([
                'user_id' => $users->id,
                'role_id' => request()->role_id
            ]);
            UserStore::create([
                'user_id' => $users->id,
                'store_id' => request()->store_id
            ]);

            FlashData::success_alert('Berhasil menambahkan data users');
            return redirect()->route('users.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function edit($userId)
    {
        $user = User::where('id', $userId)->first();
        if (!$user) {
            FlashData::danger_alert('Data User tidak ditemukan');
            return redirect()->back();
        }
        $userStore = UserStore::where('user_id', $user->id)->first();
        $userRole = RoleUser::where('user_id', $user->id)->first();
        $roles = Role::all();
        $store = Store::all();


        return view('pages.users.edit', compact('user', 'roles', 'store',  'userStore', 'userRole'));
    }

    public function updateUser(Request $request, $idUser)
    {
        try {
            $user = User::where('id', $idUser)->first();
            if ($request->password != '') {
                if ($request->password != $request->password_confirmation) {
                    FlashData::danger_alert('Password & Konfirmasi password tidak sama');
                    return redirect()->back();
                }
                User::where('id', $user->id)->update([
                    'name' => $request->name,
                    'username' =>  $request->username,
                    'password' => bcrypt(request()->password)
                    
                ]);

                
            } else {
                User::where('id', $user->id)->update([
                    'name' => $request->name,
                    'username' =>  $request->username,
                ]);

                
            }
            RoleUser::where('user_id', $user->id)->update([
                    'role_id' => $request->role_id,
                ]);
                UserStore::where('user_id', $user->id)->update([
                    'store_id' => $request->store_id
                ]);

            FlashData::success_alert('Berhasil mengubah data user');
            return redirect()->route('users.index');
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function aksesUser($idUser)
    {
        $permissionGroup = Permission::query();
        $permissionGroup->select('group', DB::raw('GROUP_CONCAT(id) as ids'));
        $permissionGroup->orderBy(DB::raw('MIN(id)'), 'ASC'); // Menggunakan MIN(id) atau MAX(id)
        $permissionGroup->groupBy('group');
        $groups = $permissionGroup->get();
        $user = User::where('id', $idUser)->first();


        return view('pages.users.hak akses.index', compact('groups', 'user'));
    }

    public function savePermission(Request $request)
    {
        try {
            $permission = $request->permission;
            if ($permission === null) {
                FlashData::danger_alert('Silahkan pilih akses user');
                return redirect()->back();
            }
            UserPermission::where('user_id', $request->user_id)->delete();
            foreach ($permission as $items) {
                UserPermission::create([
                    'user_id' => $request->user_id,
                    'permission_id' => $items
                ]);
            }

            FlashData::success_alert('Berhasil menambahkan akses pada user ini');
            return redirect()->route('users.akses_user', $request->user_id);
        } catch (\Throwable $th) {
            FlashData::danger_alert($th->getMessage());
            return redirect()->back();
        }
    }

    public function delete(Request $request)
    {
        try {
            $user = User::where('id', $request->idUser)->first();

            RoleUser::where('user_id', $user->id)->delete();
            UserPermission::where('user_id', $user->id)->delete();
            UserStore::where('user_id', $user->id)->delete();
            User::where('id', $request->idUser)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus.'
            ]);
        } catch (Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 500); // Send error response with 500 status code
        }
    }
}
