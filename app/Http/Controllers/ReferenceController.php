<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Division;
use App\Models\Upazila;
use App\Services\ReferenceData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Public cascading-select endpoints (JSON, no auth, throttled), all served
 * from the cached ReferenceData service.
 *
 * Contract: `{ "data": [ {id, slug, name_bn, name_en}, ... ] }`.
 * A missing or non-integer parent id is a 422 with `{message, errors}`; a
 * well-formed id that matches no row yields an empty list.
 */
class ReferenceController extends Controller
{
    public function __construct(private readonly ReferenceData $reference) {}

    public function divisions(): JsonResponse
    {
        return $this->respond($this->reference->divisions());
    }

    public function districts(Request $request): JsonResponse
    {
        $id = $this->parentId($request, 'division_id');

        if ($id instanceof JsonResponse) {
            return $id;
        }

        return $this->respond(Division::query()->whereKey($id)->exists() ? $this->reference->districts($id) : []);
    }

    public function cities(Request $request): JsonResponse
    {
        $id = $this->parentId($request, 'district_id');

        if ($id instanceof JsonResponse) {
            return $id;
        }

        return $this->respond(District::query()->whereKey($id)->exists() ? $this->reference->cities($id) : []);
    }

    public function upazilas(Request $request): JsonResponse
    {
        $id = $this->parentId($request, 'district_id');

        if ($id instanceof JsonResponse) {
            return $id;
        }

        return $this->respond(District::query()->whereKey($id)->exists() ? $this->reference->upazilas($id) : []);
    }

    public function areas(Request $request): JsonResponse
    {
        $id = $this->parentId($request, 'upazila_id');

        if ($id instanceof JsonResponse) {
            return $id;
        }

        return $this->respond(Upazila::query()->whereKey($id)->exists() ? $this->reference->areas($id) : []);
    }

    public function categories(): JsonResponse
    {
        return $this->respond($this->reference->categories());
    }

    /**
     * Validate the query parameter and return its value, or a 422 response.
     */
    private function parentId(Request $request, string $parameter): int|JsonResponse
    {
        $validator = Validator::make($request->query(), [
            $parameter => ['required', 'integer', 'min:1', 'max:4294967295'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        return (int) $validator->validated()[$parameter];
    }

    /**
     * @param  array<int, mixed>  $rows
     */
    private function respond(array $rows): JsonResponse
    {
        return response()->json(['data' => $rows]);
    }
}
