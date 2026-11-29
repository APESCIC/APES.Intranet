<?php

namespace Modules\Agreements\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Agreements\Models\Agreement;

final class MyAgreementsController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $agreements = Agreement::query()
            ->where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->paginate(25);

        return view('agreements::mine', [
            'agreements' => $agreements,
        ]);
    }
}
