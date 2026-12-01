<?php

namespace App\Http\Controllers\Api;

use App\Actions\FindOrCreateCustomer;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IntakeLeadRequest;
use App\Models\Lead;
use App\Models\LeadSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class IntakeLeadController extends Controller
{
    public function __invoke(IntakeLeadRequest $request, FindOrCreateCustomer $findOrCreateCustomer): JsonResponse
    {
        $source = $request->attributes->get('leadSource');
        abort_unless($source instanceof LeadSource, 401);

        $lead = DB::transaction(function () use ($request, $findOrCreateCustomer, $source) {
            ['customer' => $customer] = $findOrCreateCustomer->handle($request->customerDetails());

            $lead = new Lead([
                'product' => $request->string('product')->value(),
                'notes' => $request->filled('notes') ? $request->string('notes')->value() : null,
                'source' => $source->name,
                'received_at' => now(),
            ]);
            $lead->customer()->associate($customer);
            $lead->status = LeadStatus::New;
            $lead->save();

            return $lead;
        });

        return response()->json([
            'data' => [
                'id' => $lead->id,
                'status' => $lead->status->value,
                'received_at' => $lead->received_at->toIso8601String(),
            ],
        ], 201);
    }
}
