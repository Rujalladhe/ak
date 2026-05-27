<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $r): JsonResponse
    {
        $q = Client::query();
        if ($s = $r->string('search')) $q->whereRaw(['$or' => [
            ['name'    => ['$regex' => preg_quote($s, '/'), '$options' => 'i']],
            ['company' => ['$regex' => preg_quote($s, '/'), '$options' => 'i']],
            ['email'   => ['$regex' => preg_quote($s, '/'), '$options' => 'i']],
        ]]);
        return response()->json($q->orderBy('name')->paginate((int) $r->input('per_page', 20)));
    }

    public function store(Request $r): JsonResponse
    {
        $data = $r->validate([
            'name'    => 'required|string|max:200',
            'company' => 'nullable|string|max:200',
            'contact_person' => 'nullable|string|max:200',
            'email'   => 'nullable|email',
            'mobile'  => 'nullable|string|max:20',
            'gstin'   => ['nullable', 'string', 'size:15', 'regex:' . config('gst.gstin_regex')],
            'pan'     => ['nullable', 'string', 'size:10', 'regex:' . config('gst.pan_regex')],
            'billing_address'  => 'nullable|array',
            'shipping_address' => 'nullable|array',
            'notes'   => 'nullable|string',
            'tags'    => 'nullable|array',
        ]);
        return response()->json(Client::create($data), 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Client::query()->findOrFail($id));
    }

    public function update(Request $r, string $id): JsonResponse
    {
        $c = Client::query()->findOrFail($id);
        $c->fill($r->only(['name', 'company', 'contact_person', 'email', 'mobile', 'gstin', 'pan',
                          'billing_address', 'shipping_address', 'notes', 'tags']));
        $c->save();
        return response()->json($c);
    }

    public function destroy(string $id): JsonResponse
    {
        Client::query()->findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }
}
