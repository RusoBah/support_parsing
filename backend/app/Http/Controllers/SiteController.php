<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SiteController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:120']);

        return Site::with(['domain', 'owner'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->input('q').'%';
                $query->where('name', 'like', $term)->orWhere('url', 'like', $term);
            })->orderBy('name')->orderBy('id')->paginate(10);
    }

    public function show(Site $site)
    {
        return $site->load(['domain', 'owner']);
    }

    public function store(Request $request)
    {
        return response()->json($this->save($request, new Site), 201);
    }

    public function update(Request $request, Site $site)
    {
        return $this->save($request, $site);
    }

    private function save(Request $request, Site $site): Site
    {
        $required = $site->exists ? 'sometimes|required' : 'required';
        $data = $request->validate([
            'name' => $required.'|string|max:255',
            'url' => [...explode('|', $required), 'url:http,https', 'max:512', Rule::unique('sites')->ignore($site)],
            'domain' => $required.'|string|max:253|lowercase|regex:/^[a-z0-9.-]+\.[a-z]{2,}$/',
            'registrar' => 'nullable|string|max:255',
            'renew_on' => 'nullable|date_format:Y-m-d',
            'ssl_until' => 'nullable|date_format:Y-m-d',
            'owner_id' => 'nullable|integer|exists:users,id',
            'client' => 'nullable|string|max:255',
            'cms' => 'nullable|string|max:255',
            'stack' => 'nullable|string|max:255',
            'hosting' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:5000',
            'checks_enabled' => 'boolean',
            'interval_minutes' => 'integer|between:1,1440',
            'timeout_seconds' => 'integer|between:1,60',
            'expected_codes' => ['string', 'max:255', 'regex:/^[1-5]\d{2}(,[1-5]\d{2})*$/'],
            'crawl_enabled' => 'boolean',
            'page_limit' => 'integer|between:1,10000',
        ]);

        return DB::transaction(function () use ($data, $site) {
            $site->fill(array_intersect_key($data, array_flip($site->getFillable())));
            $name = $data['domain'] ?? $site->domain->name;
            $host = strtolower((string) parse_url($site->url, PHP_URL_HOST));
            if (! filter_var($name, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
                || ($host !== $name && ! str_ends_with($host, '.'.$name))
                || parse_url($site->url, PHP_URL_USER) !== null) {
                throw ValidationException::withMessages(['domain' => 'Укажите домен сайта без схемы и URL без логина.']);
            }

            $domain = Domain::firstOrCreate(['name' => $name]);
            if ($site->domain_id === $domain->id || $domain->wasRecentlyCreated) {
                $domain->update(array_intersect_key($data, array_flip(['registrar', 'renew_on'])));
            }
            $site->domain()->associate($domain);
            $site->save();

            return $site->refresh()->load(['domain', 'owner']);
        });
    }
}
