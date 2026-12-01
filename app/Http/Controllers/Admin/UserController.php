<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Outputs\Admin\UserOutput;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $userService;

    public function __construct()
    {
        $this->userService = new UserService();
    }

    //
    public function index(Request $request)
    {
        $users = $this->userService->users($request)->cursorPaginate(10);
        return $this->render_json_array(UserOutput::class, "format", $users);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor && in_array($actor->type_user, User::ADMIN_ROLES, true), 403);

        $request->validate([
            'type_user' => ['required', 'string', Rule::in(User::ROLES)],
            'instansi' => 'required|string|max:255',
            'posisi' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
        ]);

        if ($actor->type_user === 'admin') {
            abort_unless(
                in_array($request->input('type_user'), ['pelapor', 'petugas', 'konsultan'], true),
                403,
                'Admin hanya dapat membuat akun pelapor, petugas, atau konsultan.'
            );
        }

        $user = $this->userService->create($request);

        return $this->render_json(UserOutput::class, "format", $user);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        return $this->render_json(UserOutput::class, "format", User::find(decrypt($id)));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $target = User::findOrFail(decrypt($id));
        if ($request->user()->type_user !== 'superadmin') {
            abort_if($target->type_user === 'superadmin' || $request->input('type_user') === 'superadmin', 403);
        }

        $request->validate([
            'state' => 'nullable|string|max:15',
            'type_user' => ['nullable', 'string', Rule::in(User::ROLES)],
            'instansi' => 'nullable|string|max:255',
            'posisi' => 'nullable|string|max:255',
            'username' => 'nullable|string|unique:users,username',
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'nullable|min:8',
        ]);

        $user = $this->userService->update($id, $request);

        return $this->render_json(UserOutput::class, "format", $user);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $target = User::findOrFail(decrypt($id));
        abort_if($request->user()->type_user !== 'superadmin' && $target->type_user === 'superadmin', 403);

        $user = $this->userService->delete($id);
        return $this->render_json(UserOutput::class, "format", $user);
    }

    public function users_count(Request $request)
    {
        $users_count = $this->userService->users($request)->count();
        return response()->json(
            [
                'params' => $request->all(),
                'result_count' => $users_count,
            ]
        );
    }
}
