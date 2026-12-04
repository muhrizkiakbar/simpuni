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
        $roles = $this->manageableRoles($request);
        $users = $this->userService->users($request)->whereIn('type_user', $roles)->cursorPaginate(10)->withQueryString();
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
        $roles = $this->manageableRoles($request);

        $validated = $request->validate([
            'type_user' => ['required', 'string', Rule::in(User::ROLES)],
            'instansi' => 'required|string|max:255',
            'posisi' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
        ]);

        abort_unless(in_array($validated['type_user'], $roles, true), 403, 'Tidak dapat mengelola role akun tersebut.');

        $user = $this->userService->create($request);

        return $this->render_json(UserOutput::class, "format", $user);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {
        $roles = $this->manageableRoles($request);
        $target = User::findOrFail(decrypt($id));
        abort_unless(in_array($target->type_user, $roles, true), 403, 'Tidak dapat mengelola role akun tersebut.');

        return $this->render_json(UserOutput::class, "format", $target);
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
        $roles = $this->manageableRoles($request);
        $target = User::findOrFail(decrypt($id));
        abort_unless(in_array($target->type_user, $roles, true), 403, 'Tidak dapat mengelola role akun tersebut.');

        $validated = $request->validate([
            'state' => 'nullable|string|max:15',
            'type_user' => ['nullable', 'string', Rule::in(User::ROLES)],
            'instansi' => 'nullable|string|max:255',
            'posisi' => 'nullable|string|max:255',
            'username' => ['nullable', 'string', Rule::unique('users', 'username')->ignore($target->id)],
            'name' => 'nullable|string|max:255',
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($target->id)],
            'password' => 'nullable|min:8',
        ]);

        if (isset($validated['type_user'])) {
            abort_unless(in_array($validated['type_user'], $roles, true), 403, 'Tidak dapat mengelola role akun tersebut.');
        }

        $user = $this->userService->update($id, $request);

        return $this->render_json(UserOutput::class, "format", $user);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $roles = $this->manageableRoles($request);
        $target = User::findOrFail(decrypt($id));
        abort_unless(in_array($target->type_user, $roles, true), 403, 'Tidak dapat mengelola role akun tersebut.');

        $user = $this->userService->delete($id);
        return $this->render_json(UserOutput::class, "format", $user);
    }

    public function users_count(Request $request)
    {
        $roles = $this->manageableRoles($request);
        $users_count = $this->userService->users($request)->whereIn('type_user', $roles)->count();
        return response()->json(
            [
                'params' => $request->all(),
                'result_count' => $users_count,
            ]
        );
    }

    private function manageableRoles(Request $request): array
    {
        $actor = $request->user();
        abort_unless($actor && in_array($actor->type_user, User::ADMIN_ROLES, true), 403);

        return $actor->type_user === 'superadmin'
            ? User::ROLES
            : array_values(array_diff(User::ROLES, User::ADMIN_ROLES));
    }
}
