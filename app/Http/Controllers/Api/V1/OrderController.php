<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Actions\Order\CreateOrderAction;
use App\Actions\Order\UpdateOrderStatusAction;
use App\Actions\Order\CancelOrderAction;
use App\Repositories\OrderRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function __construct(
        private OrderRepository $orderRepository,
        private CreateOrderAction $createOrderAction,
        private UpdateOrderStatusAction $updateOrderStatusAction,
        private CancelOrderAction $cancelOrderAction
    ) {}

    /**
     * Get all orders
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);
        $user = auth()->user();

        if ($user->isCustomer()) {
            $orders = $this->orderRepository->getByUser($user->id, $perPage);
        } elseif ($user->isVendor()) {
            $orders = $this->orderRepository->getByVendor($user->id, $perPage);
        } else {
            // Admin gets all orders
            $orders = $this->orderRepository->paginate($perPage);
        }

        return response()->json([
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Create a new order
     */
    public function store(CreateOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->createOrderAction->execute(
                auth()->user(),
                $request->validated()
            );

            return response()->json([
                'message' => 'Order created successfully',
                'data' => new OrderResource($order),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create order',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get a single order
     */
    public function show(int $id): JsonResponse
    {
        $order = $this->orderRepository->findWithRelations($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $user = auth()->user();

        // Check authorization
        if ($user->isCustomer() && $order->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($user->isVendor()) {
            $hasVendorProduct = $order->items->some(function($item) use ($user) {
                return $item->productVariant->product->vendor_id === $user->id;
            });

            if (!$hasVendorProduct) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
        }

        return response()->json([
            'data' => new OrderResource($order),
        ]);
    }

    /**
     * Update order status
     */
    public function updateStatus(UpdateOrderStatusRequest $request, int $id): JsonResponse
    {
        $order = $this->orderRepository->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        try {
            $order = $this->updateOrderStatusAction->execute(
                $order,
                $request->status,
                $request->notes
            );

            return response()->json([
                'message' => 'Order status updated successfully',
                'data' => new OrderResource($order),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update order status',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cancel an order
     */
    public function cancel(Request $request, int $id): JsonResponse
{
    // Validate the incoming request
    $request->validate([
        'reason' => 'nullable|string|max:1000',
    ]);
    
    $order = $this->orderRepository->find($id);

    if (!$order) {
        return response()->json(['message' => 'Order not found'], 404);
    }

    // Customers can only cancel their own orders
    if (auth()->user()->isCustomer() && $order->user_id !== auth()->id()) {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    try {
        $order = $this->cancelOrderAction->execute(
            $order,
            $request->input('reason')
        );

        return response()->json([
            'message' => 'Order cancelled successfully',
            'data' => new OrderResource($order),
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Failed to cancel order',
            'error' => $e->getMessage(),
        ], 422);
    }
}

    /**
     * Download order invoice
     */
    public function invoice(int $id): mixed
    {
        $order = $this->orderRepository->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Check authorization
        if (auth()->user()->isCustomer() && $order->user_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $filename = "invoices/{$order->order_number}.pdf";

        if (!Storage::exists($filename)) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }

        return Storage::download($filename);
    }
}