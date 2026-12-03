<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRedirectRequest;
use App\Http\Requests\Admin\UpdateRedirectRequest;
use App\Models\Redirect;
use App\Services\Seo\RedirectService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RedirectController extends Controller
{
    public function __construct(
        private readonly RedirectService $redirectService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Redirect::class);

        $redirects = Redirect::query()
            ->latest('id')
            ->paginate(20);

        return view('admin.redirects.index', [
            'redirects' => $redirects,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Redirect::class);

        return view('admin.redirects.form', [
            'redirect' => new Redirect(['status_code' => 301, 'is_active' => true]),
        ]);
    }

    public function store(StoreRedirectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Redirect::class);

        $user = $request->user();
        abort_if($user === null, 403);

        $this->redirectService->save($request->validated(), $user);

        return redirect()
            ->route('admin.redirects.index')
            ->with('status', 'URL redirect created.');
    }

    public function edit(Redirect $redirect): View
    {
        Gate::authorize('update', $redirect);

        return view('admin.redirects.form', [
            'redirect' => $redirect,
        ]);
    }

    public function update(UpdateRedirectRequest $request, Redirect $redirect): RedirectResponse
    {
        Gate::authorize('update', $redirect);

        $user = $request->user();
        abort_if($user === null, 403);

        $this->redirectService->save($request->validated(), $user, $redirect);

        return redirect()
            ->route('admin.redirects.index')
            ->with('status', 'URL redirect updated.');
    }

    public function destroy(Request $request, Redirect $redirect): RedirectResponse
    {
        Gate::authorize('delete', $redirect);

        $user = $request->user();
        abort_if($user === null, 403);

        $this->redirectService->delete($redirect, $user);

        return redirect()
            ->route('admin.redirects.index')
            ->with('status', 'URL redirect deleted.');
    }
}
