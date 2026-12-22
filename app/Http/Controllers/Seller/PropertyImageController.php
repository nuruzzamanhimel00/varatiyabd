<?php

namespace App\Http\Controllers\Seller;

use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Property\ReorderPropertyImagesRequest;
use App\Http\Requests\Property\UploadPropertyImagesRequest;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\PropertyImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PropertyImageController extends Controller
{
    public function __construct(private readonly PropertyImageService $images) {}

    public function store(UploadPropertyImagesRequest $request, Property $property): RedirectResponse
    {
        /** @var list<UploadedFile> $files */
        $files = $request->file('images');

        foreach ($files as $file) {
            $this->images->store($property, $file);
        }

        return back()->with('success', __('properties.flash.images_added'));
    }

    public function destroy(Property $property, PropertyImage $image): RedirectResponse
    {
        Gate::authorize('manageImages', $property);
        abort_unless($image->property_id === $property->id, 404);

        $lockedStatuses = [PropertyStatus::Pending, PropertyStatus::Approved, PropertyStatus::Rented, PropertyStatus::Unavailable];

        if (in_array($property->status, $lockedStatuses, true) && $property->images()->count() <= 1) {
            throw ValidationException::withMessages(['images' => __('properties.images.keep_one')]);
        }

        $this->images->delete($image);

        return back()->with('success', __('properties.flash.image_deleted'));
    }

    public function reorder(ReorderPropertyImagesRequest $request, Property $property): RedirectResponse
    {
        $this->images->reorder($property, $request->orderedIds());

        return back();
    }

    public function cover(Property $property, PropertyImage $image): RedirectResponse
    {
        Gate::authorize('manageImages', $property);
        abort_unless($image->property_id === $property->id, 404);

        $this->images->makeCover($property, $image);

        return back()->with('success', __('properties.flash.cover_set'));
    }
}
