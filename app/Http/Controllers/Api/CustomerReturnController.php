<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Orders\OrderReturnService;
use Illuminate\Http\Request;

class CustomerReturnController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'data' => $request->user()->orderReturns()->with('items.orderItem')->latest()->paginate(15),
        ]);
    }

    public function store(Request $request, int $orderId, OrderReturnService $returns)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:65535'],
            'items.*.reason' => ['nullable', 'string', 'max:250'],
        ]);
        $order = $request->user()->orders()->findOrFail($orderId);
        $return = $returns->request($order, (int) $request->user()->id, $data['items'], $data['reason']);
        return response()->json(['data' => $return], 201);
    }

    public function show(Request $request, int $id)
    {
        $return = $request->user()->orderReturns()->with('items.orderItem', 'order')->findOrFail($id);
        return response()->json(['data' => $return]);
    }
}
