<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, BookingService $bookingService)
    {
        $date = $request->query('date', Carbon::today('Asia/Jakarta')->format('Y-m-d'));
        try {
            $date = Carbon::parse($date, 'Asia/Jakarta')->format('Y-m-d');
        } catch (\Throwable) {
            $date = Carbon::today('Asia/Jakarta')->format('Y-m-d');
        }

        $board = $bookingService->getDailySlotBoard($date);
        $settings = Setting::pluck('value', 'key');

        return view('home', compact('board', 'settings', 'date'));
    }

    public function slotsJson(Request $request, BookingService $bookingService): JsonResponse
    {
        $request->validate(['date' => 'required|date']);
        $date = Carbon::parse($request->query('date'), 'Asia/Jakarta')->format('Y-m-d');

        return response()->json($bookingService->getDailySlotBoard($date));
    }
}
