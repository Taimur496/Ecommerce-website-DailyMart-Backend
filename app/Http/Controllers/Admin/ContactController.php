<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function PostContactDetails(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required',
            'message' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors()
            ], 422);
        }

        date_default_timezone_set("Asia/Dhaka");
        $contact_time = date("h:i:sa");
        $contact_date = date("d-m-Y");

        $result = Contact::create([
            'name' => $request->name,
            'email' => $request->email,
            'message' => $request->message,
            'contact_date' => $contact_date,
            'contact_time' => $contact_time
        ]);

        return response()->json([
            'status' => 200,
            'message' => 'Message submitted successfully.',
            'data' => $result
        ], 200);
    }
}
