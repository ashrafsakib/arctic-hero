<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $invoiceNumber }} · {{ $booking->booking_code }} | {{ config('company.name', 'Arctic Hero') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f1f1ef] text-[#171714] antialiased">
    <div class="ah-page">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            {{-- Screen-only Action Toolbar --}}
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
                <a class="text-sm font-semibold text-slate-800 underline decoration-yellow-600 underline-offset-4" href="{{ $backUrl }}">← Back to booking</a>
                <button type="button" class="ah-btn ah-btn-primary text-xs" onclick="window.print()">Print / Save PDF</button>
            </div>

            <article class="border border-slate-300 bg-white p-6 sm:p-10 shadow-sm print:border-0 print:p-0 print:shadow-none">
                {{-- Invoice Header --}}
                <header class="flex flex-wrap items-start justify-between gap-6 border-b-2 border-slate-900 pb-6">
                    <div>
                        <p class="font-mono text-xs font-bold uppercase tracking-widest text-yellow-700">Official Trip Receipt &amp; VAT Invoice</p>
                        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">{{ $companySettings['name'] ?? config('company.name', 'Arctic Hero') }}</h1>
                        <p class="mt-1 text-xs text-slate-600">{{ $companySettings['service_area'] ?? 'Oulu, Finland' }}</p>
                        <p class="mt-0.5 font-mono text-xs text-slate-600">
                            Business ID: {{ $companySettings['number'] ?? config('company.number') }} · VAT: {{ $companySettings['vat_number'] ?? config('company.vat_number') }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ $companySettings['email'] ?? config('company.email') }} · {{ $companySettings['phone'] ?? config('company.phone') }}</p>
                    </div>

                    <div class="text-left sm:text-right">
                        <p class="font-mono text-sm font-bold text-slate-900">{{ $invoiceNumber }}</p>
                        <p class="mt-1 text-xs text-slate-600">Booking ref: <strong class="font-mono text-slate-900">{{ $booking->booking_code }}</strong></p>
                        <p class="mt-0.5 text-xs text-slate-600">Issued: {{ now()->format('M j, Y') }}</p>
                        <div class="mt-2">
                            <x-ui.status-badge :status="$booking->payment_status === 'paid' ? 'completed' : ($booking->payment_status === 'refunded' ? 'cancelled' : 'pending')" :dot="false">
                                Payment: {{ \Illuminate\Support\Str::headline($booking->payment_status) }}
                            </x-ui.status-badge>
                        </div>
                    </div>
                </header>

                {{-- Passenger & Trip Metadata --}}
                <section class="mt-6 grid gap-6 border-b border-slate-200 pb-6 sm:grid-cols-2 text-sm">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Billed to</h2>
                        <p class="mt-1.5 font-semibold text-slate-900">{{ $booking->customer?->name }}</p>
                        <p class="text-xs text-slate-600">{{ $booking->customer?->email }}</p>
                        @if ($booking->customer?->phone)
                            <p class="text-xs text-slate-600">{{ $booking->customer->phone }}</p>
                        @endif
                    </div>

                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Journey details</h2>
                        <p class="mt-1.5 text-xs text-slate-700"><strong>Date:</strong> {{ $booking->booking_date->format('l, M j, Y') }} at {{ substr((string) $booking->booking_time, 0, 5) }}</p>
                        <p class="mt-0.5 text-xs text-slate-700"><strong>Vehicle class:</strong> {{ $booking->vehicleType?->name }} ({{ $booking->passengers }} pax, {{ $booking->luggage_count }} bags)</p>
                        @if ($booking->driver)
                            <p class="mt-0.5 text-xs text-slate-700"><strong>Driver:</strong> {{ $booking->driver->name }} @if ($booking->vehicle) · {{ $booking->vehicle->registration_number }} @endif</p>
                        @endif
                    </div>

                    <div class="sm:col-span-2 grid gap-3 sm:grid-cols-2 bg-slate-50 p-4 border border-slate-200 text-xs">
                        <div>
                            <span class="block text-slate-500">Pickup address</span>
                            <strong class="mt-0.5 block text-slate-900">{{ $booking->pickup_address }}</strong>
                        </div>
                        <div>
                            <span class="block text-slate-500">Destination address</span>
                            <strong class="mt-0.5 block text-slate-900">{{ $booking->destination_address }}</strong>
                        </div>
                    </div>
                </section>

                {{-- Fare & VAT Line Items --}}
                <section class="mt-6">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-300 text-left text-xs uppercase tracking-wider text-slate-500">
                                <th class="py-2 font-semibold">Description</th>
                                <th class="py-2 text-right font-semibold">Amount (EUR)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td class="py-3 text-slate-800">Base pickup fare ({{ $booking->vehicleType?->name }})</td>
                                <td class="py-3 text-right font-mono text-slate-900">€{{ number_format((float) $booking->base_fare, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="py-3 text-slate-800">Distance charge @if ($booking->distance_km) ({{ number_format((float) $booking->distance_km, 1) }} km) @endif</td>
                                <td class="py-3 text-right font-mono text-slate-900">€{{ number_format((float) $booking->distance_fare, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="py-3 text-slate-800">Journey time charge @if ($booking->estimated_duration_minutes) ({{ $booking->estimated_duration_minutes }} min) @endif</td>
                                <td class="py-3 text-right font-mono text-slate-900">€{{ number_format((float) $booking->time_fare, 2) }}</td>
                            </tr>
                            @if ((float) $booking->extra_charge > 0)
                                <tr>
                                    <td class="py-3 text-slate-800">Seasonal / time-of-day surcharge</td>
                                    <td class="py-3 text-right font-mono text-slate-900">€{{ number_format((float) $booking->extra_charge, 2) }}</td>
                                </tr>
                            @endif
                            @if ((float) $booking->discount_amount > 0)
                                <tr class="bg-emerald-50/70">
                                    <td class="py-3 font-medium text-emerald-900">Promo discount ({{ $booking->promo_code }})</td>
                                    <td class="py-3 text-right font-mono font-semibold text-emerald-900">−€{{ number_format((float) $booking->discount_amount, 2) }}</td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot class="border-t-2 border-slate-900">
                            <tr>
                                <td class="pt-4 text-xs text-slate-600">Net subtotal (excl. VAT)</td>
                                <td class="pt-4 text-right font-mono text-xs text-slate-700">€{{ number_format($netAmount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="py-1 text-xs text-slate-600">Finnish passenger transport VAT ({{ $vatRatePercent }}%)</td>
                                <td class="py-1 text-right font-mono text-xs text-slate-700">€{{ number_format($vatAmount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="pt-2 text-base font-bold text-slate-900">Total payable (incl. VAT)</td>
                                <td class="pt-2 text-right font-mono text-lg font-bold text-slate-900">€{{ number_format((float) $booking->total_fare, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </section>

                <footer class="mt-8 border-t border-slate-200 pt-5 text-xs text-slate-500">
                    <p>Payment method: <strong>{{ \Illuminate\Support\Str::headline($booking->payment_method) }}</strong>@if ($booking->paid_at) · Paid on {{ $booking->paid_at->format('M j, Y H:i') }} @endif</p>
                    <p class="mt-1">Thank you for travelling with Arctic Hero in Oulu, Finland.</p>
                </footer>
            </article>
        </div>
    </div>
</body>
</html>
