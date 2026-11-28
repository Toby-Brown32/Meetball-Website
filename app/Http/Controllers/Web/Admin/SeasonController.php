<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Season\CreateSeasonAction;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Web\Admin\SeasonController\PostStoreRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeasonController extends BaseWebController
{
    public function create(): View
    {
        return view('admin.new_season');
    }

    public function store(PostStoreRequest $request): RedirectResponse
    {
        CreateSeasonAction::run(
            name: $request->seasonName(),
            startDate: $request->startDate(),
            endDate: $request->endDate(),
        );

        return redirect()->back()->with('success', 'Season created successfully');
    }
}
