<?php

namespace App\Core\Staff\Http\Controllers;

use App\Core\Staff\StaffModuleOptionsCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class StaffModuleOptionsController
{
    public function show(Request $request, string $area): View
    {
        $definition = StaffModuleOptionsCatalog::area($area);
        if ($definition === null) {
            abort(404);
        }

        $user = $request->user();
        abort_unless($user !== null && $user->can($definition['permission']), 403);

        return view('core.staff.module-options.show', [
            'area' => $area,
            'definition' => $definition,
        ]);
    }
}
