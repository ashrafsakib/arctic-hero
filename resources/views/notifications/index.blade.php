<x-app-layout>
    <div
        class="ah-page"
        x-data="ahNotificationCenter(@js($notifications), @js($preferences))"
    >
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Customer updates · Phase 2"
                title="Notification center &amp; reminders"
                subtitle="Track driver assignments, upcoming Oulu pickup reminders, and ML winter route advisories in one place."
                :breadcrumbs="[
                    ['label' => 'Dashboard', 'url' => route('dashboard')],
                    ['label' => 'Notifications'],
                ]"
            >
                <x-slot:actions>
                    <button
                        type="button"
                        class="ah-btn ah-btn-secondary text-xs"
                        x-show="unreadCount > 0"
                        @click="markAllRead()"
                    >
                        Mark all read (<span x-text="unreadCount"></span>)
                    </button>
                    <a class="ah-btn ah-btn-primary text-xs" href="{{ route('booking.create') }}">Book a ride ↗</a>
                </x-slot:actions>
            </x-ui.page-header>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.55fr)_minmax(290px,0.85fr)]">
                {{-- Notification Feed --}}
                <x-ui.card eyebrow="Inbox" title="Ride alerts &amp; advisories" flush>
                    <x-slot:actions>
                        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter notifications">
                            <template x-for="tab in filterTabs" :key="tab.key">
                                <button
                                    type="button"
                                    class="border px-2.5 py-1 text-xs font-semibold"
                                    :class="activeFilter === tab.key ? 'border-slate-900 bg-slate-900 text-yellow-300' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-900'"
                                    :aria-pressed="(activeFilter === tab.key).toString()"
                                    @click="activeFilter = tab.key"
                                    x-text="tab.label"
                                ></button>
                            </template>
                        </div>
                    </x-slot:actions>

                    <ul class="divide-y divide-slate-200" x-show="filteredNotifications.length > 0">
                        <template x-for="item in filteredNotifications" :key="item.id">
                            <li
                                class="p-5 transition"
                                :class="item.read ? 'bg-white' : 'bg-[#fffef2] border-l-4 border-yellow-500'"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="ah-badge" :class="categoryBadgeClass(item.category)" x-text="categoryLabel(item.category)"></span>
                                            <span x-show="item.booking_code" class="font-mono text-xs font-semibold text-slate-600" x-text="item.booking_code"></span>
                                            <span x-show="!item.read" class="ah-badge ah-badge-warning">Unread</span>
                                        </div>
                                        <h3 class="mt-2 text-sm font-bold text-slate-900" x-text="item.title"></h3>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-600" x-text="item.body"></p>

                                        <div class="mt-3 flex flex-wrap items-center gap-4 text-xs">
                                            <a
                                                class="font-bold text-slate-900 underline decoration-yellow-600 underline-offset-4"
                                                :href="item.action_url"
                                                x-text="item.action_label + ' →'"
                                            ></a>
                                            <button
                                                type="button"
                                                class="font-semibold text-slate-600 underline underline-offset-4 hover:text-slate-950"
                                                @click="toggleRead(item.id)"
                                                x-text="item.read ? 'Mark unread' : 'Mark read'"
                                            ></button>
                                            <button
                                                type="button"
                                                class="font-semibold text-red-700 hover:text-red-950"
                                                @click="dismiss(item.id)"
                                            >
                                                Dismiss
                                            </button>
                                        </div>
                                    </div>

                                    <time class="whitespace-nowrap font-mono text-xs text-slate-500" x-text="item.created_at"></time>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <div x-show="filteredNotifications.length === 0" class="p-8">
                        <x-ui.empty-state
                            mark="N"
                            title="All caught up"
                            message="There are no notifications matching this filter right now."
                        >
                            <x-slot:actions>
                                <button type="button" class="ah-btn ah-btn-secondary text-xs" @click="activeFilter = 'all'">Show all alerts</button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    </div>
                </x-ui.card>

                {{-- Reminder & Alert Preferences Card --}}
                <aside class="space-y-5">
                    <x-ui.card eyebrow="Reminder settings" title="Booking &amp; safety alerts" subtitle="Control when Arctic Hero notifies you before Oulu pickups.">
                        <form class="space-y-4" @submit.prevent="savePreferences()">
                            <label class="flex items-start gap-3 text-sm text-slate-800 cursor-pointer">
                                <input type="checkbox" class="mt-1 border-slate-400 text-slate-900 focus:ring-yellow-500" x-model="preferences.email_confirmations">
                                <span><strong class="block">Booking confirmations</strong><span class="text-xs text-slate-500">Immediate status updates when your ride is confirmed or updated.</span></span>
                            </label>

                            <label class="flex items-start gap-3 text-sm text-slate-800 cursor-pointer">
                                <input type="checkbox" class="mt-1 border-slate-400 text-slate-900 focus:ring-yellow-500" x-model="preferences.driver_assigned_alert">
                                <span><strong class="block">Driver &amp; vehicle assignment</strong><span class="text-xs text-slate-500">Driver name, vehicle plate, and arrival ETA when dispatched.</span></span>
                            </label>

                            <label class="flex items-start gap-3 text-sm text-slate-800 cursor-pointer">
                                <input type="checkbox" class="mt-1 border-slate-400 text-slate-900 focus:ring-yellow-500" x-model="preferences.reminder_24h">
                                <span><strong class="block">24-hour trip reminder</strong><span class="text-xs text-slate-500">Day-before summary for airport transfers and multi-stop tours.</span></span>
                            </label>

                            <label class="flex items-start gap-3 text-sm text-slate-800 cursor-pointer">
                                <input type="checkbox" class="mt-1 border-slate-400 text-slate-900 focus:ring-yellow-500" x-model="preferences.reminder_1h">
                                <span><strong class="block">1-hour departure alert</strong><span class="text-xs text-slate-500">Final pickup countdown before your driver departs.</span></span>
                            </label>

                            <label class="flex items-start gap-3 text-sm text-slate-800 cursor-pointer">
                                <input type="checkbox" class="mt-1 border-slate-400 text-slate-900 focus:ring-yellow-500" x-model="preferences.winter_route_advisories">
                                <span><strong class="block">Winter safe-routing advisories</strong><span class="text-xs text-slate-500">Indicative snow, wind, or elevated-risk corridor notices.</span></span>
                            </label>

                            <label class="block border-t border-slate-200 pt-3 text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Preferred channel
                                <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model="preferences.preferred_channel">
                                    <option value="email_and_in_app">Email + In-app inbox</option>
                                    <option value="in_app_only">In-app inbox only</option>
                                    <option value="email_and_sms">Email + SMS (when enabled)</option>
                                </select>
                            </label>

                            <button type="submit" class="ah-btn ah-btn-primary w-full text-xs">
                                Save notification preferences
                            </button>
                        </form>
                    </x-ui.card>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
