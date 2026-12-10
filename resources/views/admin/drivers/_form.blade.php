<div class="grid gap-5 sm:grid-cols-2">
    <label class="text-sm font-medium text-slate-700">
        Full name <span class="text-red-700">*</span>
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            type="text"
            name="name"
            value="{{ old('name', $driver['name']) }}"
            required
            maxlength="255"
            placeholder="Mikko Virtanen"
        >
    </label>

    <label class="text-sm font-medium text-slate-700">
        Driver code <span class="text-red-700">*</span>
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 font-mono text-sm uppercase focus:border-yellow-600 focus:ring-yellow-500"
            type="text"
            name="code"
            value="{{ old('code', $driver['code']) }}"
            required
            maxlength="40"
            placeholder="DRV-105"
        >
    </label>

    <label class="text-sm font-medium text-slate-700">
        Email address <span class="text-red-700">*</span>
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            type="email"
            name="email"
            value="{{ old('email', $driver['email']) }}"
            required
            maxlength="255"
            placeholder="driver@arctichero.fi"
        >
    </label>

    <label class="text-sm font-medium text-slate-700">
        Phone number <span class="text-red-700">*</span>
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            type="tel"
            name="phone"
            value="{{ old('phone', $driver['phone']) }}"
            required
            maxlength="40"
            placeholder="+358 40 555 0199"
        >
    </label>

    <label class="text-sm font-medium text-slate-700">
        Taxi license number <span class="text-red-700">*</span>
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 font-mono text-sm uppercase focus:border-yellow-600 focus:ring-yellow-500"
            type="text"
            name="license_number"
            value="{{ old('license_number', $driver['license_number']) }}"
            required
            maxlength="80"
            placeholder="FI-OUL-88412"
        >
    </label>

    <label class="text-sm font-medium text-slate-700">
        License expiry date <span class="text-red-700">*</span>
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            type="date"
            name="license_expires_at"
            value="{{ old('license_expires_at', $driver['license_expires_at']) }}"
            required
        >
    </label>

    <label class="text-sm font-medium text-slate-700">
        Shift status <span class="text-red-700">*</span>
        <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" name="status" required>
            @foreach (['on_duty' => 'On duty', 'available' => 'Available', 'off_duty' => 'Off duty', 'inactive' => 'Inactive'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $driver['status']) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <label class="text-sm font-medium text-slate-700">
        Primary vehicle pairing
        <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" name="assigned_vehicle">
            <option value="">Unassigned</option>
            @foreach ($vehicles as $vehicle)
                @php($label = "{$vehicle->name} ({$vehicle->registration_number})")
                <option value="{{ $label }}" @selected(old('assigned_vehicle', $driver['assigned_vehicle']) === $label)>
                    {{ $label }}
                </option>
            @endforeach
            @if ($vehicles->isEmpty())
                <option value="Arctic Sedan 01 (ABC-123)" @selected(old('assigned_vehicle', $driver['assigned_vehicle']) === 'Arctic Sedan 01 (ABC-123)')>Arctic Sedan 01 (ABC-123)</option>
                <option value="Polar Van 04 (XYZ-456)" @selected(old('assigned_vehicle', $driver['assigned_vehicle']) === 'Polar Van 04 (XYZ-456)')>Polar Van 04 (XYZ-456)</option>
                <option value="Aurora Electric 02 (EV-202)" @selected(old('assigned_vehicle', $driver['assigned_vehicle']) === 'Aurora Electric 02 (EV-202)')>Aurora Electric 02 (EV-202)</option>
            @endif
        </select>
    </label>

    <label class="text-sm font-medium text-slate-700">
        Operating zone
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            type="text"
            name="shift_zone"
            value="{{ old('shift_zone', $driver['shift_zone'] ?? '') }}"
            placeholder="Oulu Airport & City Centre"
        >
    </label>

    <label class="text-sm font-medium text-slate-700">
        Languages spoken
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            type="text"
            name="languages"
            value="{{ old('languages', $driver['languages'] ?? '') }}"
            placeholder="Finnish, English, Swedish"
        >
    </label>

    <label class="text-sm font-medium text-slate-700 sm:col-span-2">
        Emergency contact
        <input
            class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            type="text"
            name="emergency_contact"
            value="{{ old('emergency_contact', $driver['emergency_contact'] ?? '') }}"
            placeholder="Contact name · +358 40 000 0000"
        >
    </label>

    <label class="text-sm font-medium text-slate-700 sm:col-span-2">
        Operational &amp; safety notes
        <textarea
            class="mt-1 block w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
            name="notes"
            rows="3"
            placeholder="Winter driving certifications, VIP/airport preferences, or shift restrictions"
        >{{ old('notes', $driver['notes'] ?? '') }}</textarea>
    </label>
</div>
