<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EngineClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RestaurantController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';

        $query = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->select('restaurants.id', 'restaurants.name', 'restaurants.cuisine_type', 'restaurants.avg_price',
                     'restaurants.halal_status', 'restaurants.is_active', 'restaurants.total_ratings',
                     'locations.city', 'locations.state');

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('restaurants.name', 'like', $like)->orWhere('locations.city', 'like', $like));
        }
        if ($status === 'active') {
            $query->where('restaurants.is_active', 1);
        } elseif ($status === 'inactive') {
            $query->where('restaurants.is_active', 0);
        }

        $restaurants = $query->orderBy('restaurants.name')->orderBy('restaurants.id')->paginate(15)->withQueryString();

        return view('admin.restaurants.index', compact('restaurants', 'q', 'status'));
    }

    public function create()
    {
        return view('admin.restaurants.form', $this->formData(null));
    }

    public function store(Request $request, EngineClient $engine): RedirectResponse
    {
        $data = $this->validated($request, null);

        DB::table('restaurants')->insert($this->row($data) + [
            'average_rating' => 0, 'total_ratings' => 0, 'is_active' => 1, 'created_at' => now(),
        ]);
        $engine->refresh();

        return redirect()->route('admin.restaurants.index')->with('status', 'Restaurant added.');
    }

    public function edit(int $id)
    {
        $restaurant = $this->find($id);

        return view('admin.restaurants.form', $this->formData($restaurant));
    }

    public function update(Request $request, EngineClient $engine, int $id): RedirectResponse
    {
        $this->find($id);
        $data = $this->validated($request, $id);

        DB::table('restaurants')->where('id', $id)->update($this->row($data));
        $engine->refresh();

        return redirect()->route('admin.restaurants.index')->with('status', 'Restaurant updated.');
    }

    /** Hide a restaurant from search and recommendations, or bring it back. Nothing is deleted. */
    public function toggle(EngineClient $engine, int $id): RedirectResponse
    {
        $restaurant = $this->find($id);
        DB::table('restaurants')->where('id', $id)->update([
            'is_active'  => $restaurant->is_active ? 0 : 1,
            'updated_at' => now(),
        ]);
        $engine->refresh();

        return back()->with('status', $restaurant->is_active ? 'Restaurant deactivated.' : 'Restaurant reactivated.');
    }

    // ---------------------------------------------------------------- helpers

    private function find(int $id)
    {
        $restaurant = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('restaurants.id', $id)
            ->select('restaurants.*', 'locations.city', 'locations.state')
            ->first();
        abort_if(! $restaurant, 404);

        return $restaurant;
    }

    private function formData($restaurant): array
    {
        return [
            'restaurant' => $restaurant,
            'cuisines'   => DB::table('restaurants')->distinct()->orderBy('cuisine_type')->pluck('cuisine_type')->all(),
            'states'     => DB::table('locations')->distinct()->orderBy('state')->pluck('state')->all(),
        ];
    }

    private function validated(Request $request, ?int $ignoreId): array
    {
        $form = $this->formData(null);

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:150'],
            'description'     => ['nullable', 'string', 'max:1000'],
            'cuisine_type'    => ['required', Rule::in($form['cuisines'])],
            'city'            => ['required', 'string', 'max:60'],
            'state'           => ['required', Rule::in($form['states'])],
            'address'         => ['required', 'string', 'max:255'],
            'avg_price'       => ['required', 'numeric', 'min:1', 'max:5000'],
            'halal_status'    => ['required', Rule::in(['halal_certified', 'not_halal', 'unknown'])],
            'halal_source'    => ['nullable', 'string', 'max:255', 'required_if:halal_status,halal_certified'],
            'operating_hours' => ['nullable', 'string', 'max:255'],
            'latitude'        => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'       => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'halal_source.required_if' => 'To mark a restaurant halal-certified, record where and when you checked it (for example: MYeHALAL, valid until 2027-03-31, checked 2026-12-15).',
        ]);

        $duplicate = DB::table('restaurants')
            ->join('locations', 'locations.id', '=', 'restaurants.location_id')
            ->where('restaurants.name', $data['name'])
            ->where('locations.city', $data['city'])
            ->when($ignoreId, fn ($q) => $q->where('restaurants.id', '<>', $ignoreId))
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['name' => 'A restaurant with this name already exists in that city.']);
        }

        return $data;
    }

    /** Turn the validated form into the columns of the restaurants table. */
    private function row(array $data): array
    {
        $category = DB::table('food_categories')->where('name', $data['cuisine_type'])->value('id')
            ?? DB::table('food_categories')->insertGetId([
                'name' => $data['cuisine_type'], 'created_at' => now(), 'updated_at' => now(),
            ]);

        $location = DB::table('locations')->where('city', $data['city'])->where('state', $data['state'])->value('id')
            ?? DB::table('locations')->insertGetId([
                'name' => $data['city'], 'city' => $data['city'], 'state' => $data['state'],
                'country' => 'Malaysia', 'created_at' => now(), 'updated_at' => now(),
            ]);

        $price = (float) $data['avg_price'];

        return [
            'name'            => trim($data['name']),
            'description'     => $data['description'] ?? null,
            'cuisine_type'    => $data['cuisine_type'],
            'category_id'     => $category,
            'location_id'     => $location,
            'address'         => $data['address'],
            'latitude'        => $data['latitude'] ?? null,
            'longitude'       => $data['longitude'] ?? null,
            'avg_price'       => $price,
            'price_range'     => $price <= 15 ? 'budget' : ($price <= 40 ? 'moderate' : 'expensive'),
            'halal_status'    => $data['halal_status'],
            'halal_source'    => $data['halal_source'] ?? null,
            'operating_hours' => $data['operating_hours'] ?? null,
            'updated_at'      => now(),
        ];
    }
}