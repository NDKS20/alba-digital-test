<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BookmarkService;
use App\Models\Bookmark;
use App\Helpers\HasPermissionRestrictions;
use App\Helpers\Error;

class BookmarkController extends Controller
{
    use HasPermissionRestrictions;

    const PERMISSIONS = [
        'index' => ['read-bookmark'],
        'show' => ['read-bookmark'],
        'store' => ['create-bookmark'],
        'update' => ['update-bookmark'],
        'destroy' => ['delete-bookmark'],
    ];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        return $this->respond(BookmarkService::getAllByRequest($request));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return $this->respond(BookmarkService::get($id));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = Bookmark::validate($request->all());

        if ($data instanceof Error) {
            return $this->respondError($data);
        }

        $model = BookmarkService::store($data);

        if ($model instanceof Error) {
            return $this->respondError($model);
        }

        return $this->respondWithMessage($model, 'Data bookmark berhasil ditambahkan', 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $data = Bookmark::validateUpdate($id, $request->all());

        if ($data instanceof Error) {
            return $this->respondError($data);
        }

        $model = BookmarkService::update($id, $data);

        if ($model instanceof Error) {
            return $this->respondError($model);
        }

        return $this->respondWithMessage($model, 'Data bookmark berhasil diubah', 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $result = BookmarkService::delete($id);

        if ($result instanceof Error) {
            return $this->respondError($result);
        }

        return $this->respondWithMessage($result, 'Data bookmark berhasil dihapus', 200);
    }
}
