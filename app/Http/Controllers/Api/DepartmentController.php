<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $columns = ['id', 'code', 'name'];
        if ($request->user()) {
            $columns[] = 'is_delinquent';
        }

        return response()->json(
            Department::query()->orderBy('code')->get($columns)
        );
    }
}
