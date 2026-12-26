<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\SimulatedPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            $request->user()->orders()->with('items.offer.product')->latest('id')->limit(50)->get(),
        );
    }

    public function store(PlaceOrderRequest $request, OrderService $orders): JsonResponse
    {
        $order = $orders->place($request->user(), $request->quantities(), (int) $request->validated('total_cents'));

        return $this->details($order)->response()->setStatusCode(201);
    }

    public function show(Request $request, string $number): OrderResource
    {
        return $this->details($this->find($request, $number));
    }

    public function pay(Request $request, string $number, OrderService $orders): OrderResource
    {
        $order = $this->find($request, $number);
        $data = $request->validate([
            'method' => [Rule::requiredIf($order->dueCents() > 0), Rule::in(SimulatedPayment::ids())],
        ]);

        return $this->details($orders->pay($order, $data['method'] ?? null));
    }

    /** Looks only among the user's own orders, so another person's order is simply not found. */
    private function find(Request $request, string $number): Order
    {
        return $request->user()->orders()->where('number', $number)->firstOrFail();
    }

    private function details(Order $order): OrderResource
    {
        return new OrderResource($order->load('items.keys', 'items.offer.product'));
    }
}
