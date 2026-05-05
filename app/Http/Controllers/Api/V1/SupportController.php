<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ContactSupportRequest;
use App\Models\ContactMessage;
use App\Support\ApiResponse;

class SupportController extends Controller
{
    use ApiResponse;

    public function contact(ContactSupportRequest $request)
    {
        ContactMessage::create($request->validated());

        return $this->success(null, 'Message received', status: 201);
    }
}
