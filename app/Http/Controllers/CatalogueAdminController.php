<?php

namespace App\Http\Controllers;

use App\CatalogueEditor;
use App\Models\Variant;
use App\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogueAdminController extends Controller
{
    public function index(Request $request, StaffAccess $access): RedirectResponse
    {
        $staff = $request->user('staff');
        $access->require($staff, 'catalogue.view');
        $access->require($staff, 'stock.view');

        return redirect('/admin/variants');
    }

    public function image(Request $request, StaffAccess $access, string $name): StreamedResponse
    {
        $access->require($request->user('staff'), 'catalogue.view');
        abort_unless(Variant::where('image', $name)->exists(), 404);

        return Storage::disk('local')->response('catalogue/'.$name, null, ['Content-Type' => 'image/webp']);
    }

    public function change(Request $request, string $operation, CatalogueEditor $editor): array
    {
        return $editor->change($request, $operation);
    }
}
