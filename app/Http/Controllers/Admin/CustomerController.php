<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->query('q');
        $search = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        $customers = User::query()->where('role', UserRole::User->value);

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

            $customers->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return view('admin.customers.index', [
            'customers' => $customers->latest()->orderByDesc('id')
                ->paginate(15, ['id', 'name', 'email', 'created_at'])
                ->appends($search === '' ? [] : ['q' => $search]),
            'search' => $search,
        ]);
    }

    public function show(Request $request, User $customer): View
    {
        abort_unless($customer->isUser(), 404);

        return view('admin.customers.show', [
            'customer' => $customer,
            'listUrl' => route('admin.customers.index', $request->only(['q', 'page'])),
        ]);
    }
}
