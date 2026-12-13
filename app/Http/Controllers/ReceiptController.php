<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function customerShow(Request $request, Booking $booking): View
    {
        abort_unless((int) $booking->customer_id === (int) $request->user()->id, 403);

        return $this->renderReceipt($booking, route('bookings.show', $booking));
    }

    public function adminShow(Booking $booking): View
    {
        return $this->renderReceipt($booking, route('admin.bookings.show', $booking));
    }

    private function renderReceipt(Booking $booking, string $backUrl): View
    {
        $booking->load(['customer', 'vehicleType', 'driver', 'vehicle', 'promoCode']);
        $invoiceNumber = $booking->ensureInvoiceNumber();

        // Finnish passenger transport VAT rate is 10% (included in gross taxi fare)
        $grossTotal = (float) $booking->total_fare;
        $vatRate = 0.10;
        $netAmount = round($grossTotal / (1 + $vatRate), 2);
        $vatAmount = round($grossTotal - $netAmount, 2);

        return view('booking.receipt', [
            'booking' => $booking,
            'invoiceNumber' => $invoiceNumber,
            'netAmount' => $netAmount,
            'vatAmount' => $vatAmount,
            'vatRatePercent' => 10,
            'backUrl' => $backUrl,
        ]);
    }
}
