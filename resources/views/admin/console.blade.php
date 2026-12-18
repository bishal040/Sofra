<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">অ্যাডমিন কনসোল</h1>
                <p class="text-sm text-tgtg-muted">মডারেশন কিউ, বিরোধ নিষ্পত্তি, ব্যবহারকারী ব্যবস্থাপনা, লাইভ নিয়মাবলি এবং অডিট লগ।</p>
            </div>
            <a href="{{ route('admin.analytics') }}" class="ui-btn-primary self-start sm:self-auto">প্ল্যাটফর্ম বিশ্লেষণ ও CSV</a>
        </div>
    </x-slot>

    <div x-data="{ tab: 'moderation' }" class="space-y-5">
        <div class="flex flex-wrap gap-2 border-b border-[#e3e8e8] pb-3">
            <button @click="tab='moderation'" type="button" :class="tab==='moderation' ? 'bg-tgtg-forest text-white' : 'bg-white border border-[#c8d0d0] text-[#3d4848] hover:bg-tgtg-cream'" class="px-4 py-2 rounded-lg text-sm font-semibold">মডারেশন ({{ $pendingFlags->count() }})</button>
            <button @click="tab='disputes'" type="button" :class="tab==='disputes' ? 'bg-tgtg-forest text-white' : 'bg-white border border-[#c8d0d0] text-[#3d4848] hover:bg-tgtg-cream'" class="px-4 py-2 rounded-lg text-sm font-semibold">বিরোধসমূহ ({{ $openDisputes->count() }})</button>
            <button @click="tab='incidents'" type="button" :class="tab==='incidents' ? 'bg-tgtg-forest text-white' : 'bg-white border border-[#c8d0d0] text-[#3d4848] hover:bg-tgtg-cream'" class="px-4 py-2 rounded-lg text-sm font-semibold">নিরাপত্তা ও অপব্যবহার ({{ $openIncidents->count() + $openAbuseFlags->count() + ($openUserReports ?? collect())->count() }})</button>
            <button @click="tab='users'" type="button" :class="tab==='users' ? 'bg-tgtg-forest text-white' : 'bg-white border border-[#c8d0d0] text-[#3d4848] hover:bg-tgtg-cream'" class="px-4 py-2 rounded-lg text-sm font-semibold">ব্যবহারকারী</button>
            <button @click="tab='config'" type="button" :class="tab==='config' ? 'bg-tgtg-forest text-white' : 'bg-white border border-[#c8d0d0] text-[#3d4848] hover:bg-tgtg-cream'" class="px-4 py-2 rounded-lg text-sm font-semibold">সিস্টেম কনফিগারেশন</button>
            <button @click="tab='audit'" type="button" :class="tab==='audit' ? 'bg-tgtg-forest text-white' : 'bg-white border border-[#c8d0d0] text-[#3d4848] hover:bg-tgtg-cream'" class="px-4 py-2 rounded-lg text-sm font-semibold">অডিট লগ</button>
        </div>

        <!-- (a) Moderation Queue -->
        <div x-show="tab==='moderation'" class="space-y-4">
            <form method="GET" action="{{ route('admin.console') }}" class="flex items-center gap-3">
                <select name="severity" onchange="this.form.submit()" class="ui-select w-48">
                    <option value="">সব তীব্রতা</option>
                    @foreach(['critical' => 'জরুরি', 'high' => 'উচ্চ', 'medium' => 'মাঝারি', 'low' => 'নিম্ন'] as $sev => $sevLabel)
                        <option value="{{ $sev }}" @selected(request('severity') === $sev)>{{ $sevLabel }}</option>
                    @endforeach
                </select>
            </form>

            @forelse($pendingFlags as $flag)
                <div class="ui-card ui-card-body space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="ui-badge-red uppercase">{{ $flag->severity->value }}</span>
                            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $flag->listing->title }}</h2>
                        </div>
                        <span class="text-sm text-tgtg-muted">দাতা: {{ $flag->listing->donor?->name }}</span>
                    </div>
                    <p class="text-base text-[#3d4848]">কার্যকর নিয়ম: <strong>{{ $flag->rule_triggered }}</strong> · {{ $flag->details }}</p>
                    <form method="POST" action="{{ route('admin.flags.review', $flag) }}" class="flex flex-col sm:flex-row flex-wrap gap-2.5">
                        @csrf
                        <input type="text" name="notes" placeholder="ঐচ্ছিক পর্যালোচনা নোট..." class="ui-input sm:flex-1">
                        <button name="decision" value="approve" class="ui-btn-primary">অনুমোদন করুন</button>
                        <button name="decision" value="remove_warn" class="ui-btn-dark">অপসারণ + সতর্কতা</button>
                        <button name="decision" value="remove_strike" class="ui-btn-danger">অপসারণ + স্ট্রাইক</button>
                    </form>
                </div>
            @empty
                <div class="ui-card p-10 text-center text-base text-tgtg-muted">মডারেশন কিউ খালি রয়েছে।</div>
            @endforelse
        </div>

        <!-- (c) Disputes -->
        <div x-show="tab==='disputes'" x-cloak class="space-y-4">
            @forelse($openDisputes as $d)
                <div class="ui-card ui-card-body space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">বিরোধ #{{ $d->id }} — {{ str_replace('_', ' ', $d->reason_category) }} (দাবি #{{ $d->claim_id }})</h2>
                        <span class="text-sm font-medium text-tgtg-muted">{{ $d->reporter->name }} বনাম {{ $d->respondent->name }}</span>
                    </div>
                    <p class="text-base text-[#3d4848]">{{ $d->description }}</p>
                    <form method="POST" action="{{ route('admin.disputes.resolve', $d) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                        @csrf
                        <select name="resolution" required class="ui-select">
                            <option value="favor_reporter">অভিযোগকারীর পক্ষে</option>
                            <option value="favor_respondent">অভিযুক্তের পক্ষে</option>
                            <option value="warn_both">উভয়কে সতর্ক করুন</option>
                        </select>
                        <select name="consequence" required class="ui-select">
                            <option value="strike">স্ট্রাইক প্রদান করুন</option>
                            <option value="point_deduction">পয়েন্ট কর্তন করুন</option>
                            <option value="none">কোনো শাস্তি নয়</option>
                        </select>
                        <input type="text" name="resolution_note" required placeholder="নিষ্পত্তির নোট..." class="ui-input">
                        <button type="submit" class="ui-btn-primary">বিরোধ নিষ্পত্তি করুন</button>
                    </form>
                </div>
            @empty
                <div class="ui-card p-10 text-center text-base text-tgtg-muted">কোনো অমীমাংসিত বিরোধ নেই।</div>
            @endforelse
        </div>

        <!-- Safety Incidents, Point Abuse & User Conduct Reports -->
        <div x-show="tab==='incidents'" x-cloak class="space-y-5">
            <div class="space-y-3">
                <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">খাদ্য নিরাপত্তা সংক্রান্ত ঘটনা</h2>
                @forelse($openIncidents as $inc)
                    <div class="ui-card ui-card-body flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-base font-bold text-tgtg-ink">{{ $inc->listing->title }} — {{ str_replace('_', ' ', $inc->reason_category) }}</p>
                            <p class="text-sm text-tgtg-muted">{{ $inc->description }} (দাতা: {{ $inc->donor->name }})</p>
                        </div>
                        <form method="POST" action="{{ route('admin.incidents.review', $inc) }}" class="flex gap-2.5 shrink-0">
                            @csrf
                            <button name="decision" value="confirm" class="ui-btn-danger">ঘটনা নিশ্চিত করুন</button>
                            <button name="decision" value="dismiss" class="ui-btn-secondary">খারিজ করুন</button>
                        </form>
                    </div>
                @empty
                    <p class="text-base text-tgtg-muted">খাদ্য নিরাপত্তা সংক্রান্ত কোনো অমীমাংসিত ঘটনা নেই।</p>
                @endforelse
            </div>

            <div class="space-y-3">
                <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">পয়েন্ট অপব্যবহার প্রতিরোধ ফ্ল্যাগ</h2>
                @forelse($openAbuseFlags as $af)
                    <div class="ui-card ui-card-body flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-base font-bold text-tgtg-ink">{{ $af->user->name }} — {{ $af->reason }}</p>
                            <p class="text-sm text-tgtg-muted">স্থগিতকৃত: {{ $af->transaction?->points }} পয়েন্ট</p>
                        </div>
                        <form method="POST" action="{{ route('admin.abuse.review', $af) }}" class="flex gap-2.5 shrink-0">
                            @csrf
                            <button name="decision" value="release" class="ui-btn-primary">পয়েন্ট ছাড়ুন</button>
                            <button name="decision" value="uphold" class="ui-btn-danger">বাতিল বহাল রাখুন</button>
                        </form>
                    </div>
                @empty
                    <p class="text-base text-tgtg-muted">কোনো অমীমাংসিত পয়েন্ট অপব্যবহার ফ্ল্যাগ নেই।</p>
                @endforelse
            </div>

            <div class="space-y-3">
                <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">ব্যবহারকারীর আচরণ সংক্রান্ত অভিযোগ</h2>
                @forelse($openUserReports ?? [] as $ur)
                    <div class="ui-card ui-card-body flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-base font-bold text-tgtg-ink">অভিযুক্ত: {{ $ur->reportedUser?->name }} — {{ $ur->reason }}</p>
                            <p class="text-sm text-tgtg-muted">{{ $ur->description }} (অভিযোগকারী: {{ $ur->reporter?->name }})</p>
                        </div>
                        <form method="POST" action="{{ route('admin.user_reports.review', $ur) }}" class="flex gap-2.5 shrink-0">
                            @csrf
                            <button name="status" value="resolved" class="ui-btn-primary">সমাধান করুন</button>
                            <button name="status" value="dismissed" class="ui-btn-secondary">খারিজ করুন</button>
                        </form>
                    </div>
                @empty
                    <p class="text-base text-tgtg-muted">ব্যবহারকারীর আচরণ সংক্রান্ত কোনো অমীমাংসিত অভিযোগ নেই।</p>
                @endforelse
            </div>
        </div>

        <!-- (b) User Management -->
        <div x-show="tab==='users'" x-cloak class="ui-card ui-card-body space-y-4">
            <form method="GET" action="{{ route('admin.console') }}" class="flex flex-col sm:flex-row gap-2.5">
                <input type="text" name="user_q" value="{{ request('user_q') }}" placeholder="নাম বা ইমেইল দিয়ে ব্যবহারকারী খুঁজুন..." class="ui-input flex-1">
                <button type="submit" class="ui-btn-dark">ব্যবহারকারী খুঁজুন</button>
            </form>

            <div class="divide-y divide-[#e3e8e8]">
                @foreach($users as $u)
                    <div class="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div>
                            <p class="text-base font-bold text-tgtg-ink">{{ $u->name }} <span class="text-sm font-normal text-tgtg-muted">({{ $u->email }} · {{ $u->role?->label() }})</span></p>
                            <p class="text-sm text-tgtg-muted mt-0.5">অবস্থা: <strong>{{ $u->status->label() }}</strong> · পয়েন্ট: {{ $u->total_points }} · সুনাম: {{ $u->reputation_score ?? 'অমূল্যায়িত' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.users.action', $u) }}" class="flex flex-col sm:flex-row flex-wrap gap-2">
                            @csrf
                            <select name="action" class="ui-select sm:w-44">
                                <option value="warn">সতর্ক করুন</option>
                                <option value="suspend">সাময়িক স্থগিত করুন</option>
                                <option value="ban">নিষিদ্ধ করুন</option>
                                <option value="reinstate">পুনর্বহাল করুন</option>
                                <option value="verify_org">এনজিও / ব্যবসা যাচাই করুন</option>
                            </select>
                            <input type="number" name="days" value="7" min="1" class="ui-input sm:w-24" title="স্থগিতের দিন সংখ্যা">
                            <input type="text" name="reason" required placeholder="কারণ..." class="ui-input sm:w-52">
                            <button type="submit" class="ui-btn-dark">প্রয়োগ করুন</button>
                        </form>
                    </div>
                @endforeach
            </div>
            {{ $users->links() }}
        </div>

        <!-- (d) System Config Editor -->
        <div x-show="tab==='config'" x-cloak>
            <form method="POST" action="{{ route('admin.config.update') }}" class="ui-card ui-card-body space-y-6">
                @csrf
                <div>
                    <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">র‍্যাঙ্কিং ওজন ও প্ল্যাটফর্ম সেটিংস</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($settings as $s)
                            <div class="p-4 rounded-lg bg-tgtg-cream border border-[#e3e8e8] space-y-1.5">
                                <label class="text-sm font-bold text-tgtg-ink block font-mono">{{ $s->key }}</label>
                                <p class="text-sm text-tgtg-muted">{{ $s->description }}</p>
                                <input type="text" name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="ui-input">
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">পয়েন্ট নিয়মাবলি</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($pointRules as $pr)
                            <div class="p-4 rounded-lg border border-[#e3e8e8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <span class="text-base font-semibold text-tgtg-ink">{{ $pr->name }}</span>
                                <div class="flex items-center gap-2.5">
                                    <input type="number" name="point_rules[{{ $pr->id }}][points]" value="{{ $pr->points }}" class="ui-input w-20" title="পয়েন্ট">
                                    <input type="number" name="point_rules[{{ $pr->id }}][daily_limit]" value="{{ $pr->daily_limit }}" class="ui-input w-24" title="দৈনিক সীমা">
                                    <label class="inline-flex items-center gap-1.5 text-sm font-medium"><input type="checkbox" name="point_rules[{{ $pr->id }}][active]" value="1" @checked($pr->active) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal"> সক্রিয়</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">স্তরের সীমারেখা</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        @foreach($levels as $lvl)
                            <div class="p-3.5 rounded-lg border border-[#e3e8e8] space-y-2">
                                <p class="text-base font-bold text-tgtg-ink">{{ $lvl->name }}</p>
                                <input type="number" name="levels[{{ $lvl->id }}][min_points]" value="{{ $lvl->min_points }}" class="ui-input" placeholder="ন্যূনতম পয়েন্ট">
                                <input type="number" name="levels[{{ $lvl->id }}][max_points]" value="{{ $lvl->max_points }}" class="ui-input" placeholder="সর্বোচ্চ (খালি = সীমাহীন)">
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="max-w-md">
                    <label class="ui-label">নিষিদ্ধ মডারেশন কীওয়ার্ড যোগ করুন</label>
                    <input type="text" name="new_keyword" placeholder="যেমন: এখনই কিনুন" class="ui-input">
                </div>

                <button type="submit" class="ui-btn-primary">সব কনফিগারেশন সংরক্ষণ করুন</button>
            </form>
        </div>

        <!-- (e) Audit Log -->
        <div x-show="tab==='audit'" x-cloak>
            <div class="md:hidden space-y-2.5">
                @forelse($auditLogs as $log)
                    <div class="ui-card p-4 space-y-1">
                        <div class="flex justify-between text-sm">
                            <span class="font-mono font-bold text-tgtg-ink">{{ $log->action_type }}</span>
                            <span class="text-tgtg-muted">{{ $log->logged_at->format('M d, H:i') }}</span>
                        </div>
                        <p class="text-sm text-[#3d4848]">অ্যাডমিন: {{ $log->admin?->name ?? 'সিস্টেম' }} · {{ $log->target_type ? class_basename($log->target_type).' #'.$log->target_id : '—' }}</p>
                        @if($log->notes)<p class="text-sm text-tgtg-muted">{{ $log->notes }}</p>@endif
                    </div>
                @empty
                    <div class="ui-card p-8 text-center text-base text-tgtg-muted">এখনো কোনো অডিট এন্ট্রি নেই।</div>
                @endforelse
            </div>

            <div class="hidden md:block ui-card overflow-hidden">
                <table class="min-w-full divide-y divide-[#e3e8e8] text-base">
                    <thead class="bg-tgtg-cream text-left text-sm font-semibold text-[#3d4848]">
                        <tr>
                            <th class="px-5 py-3.5">সময়</th>
                            <th class="px-5 py-3.5">সম্পাদনকারী</th>
                            <th class="px-5 py-3.5">কার্যক্রম</th>
                            <th class="px-5 py-3.5">লক্ষ্যবস্তু</th>
                            <th class="px-5 py-3.5">নোট</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e3e8e8]">
                        @forelse($auditLogs as $log)
                            <tr class="hover:bg-tgtg-cream/70">
                                <td class="px-5 py-3.5 text-sm text-tgtg-muted font-mono">{{ $log->logged_at->format('Y-m-d H:i:s') }}</td>
                                <td class="px-5 py-3.5 font-medium text-tgtg-ink">{{ $log->admin?->name ?? 'সিস্টেম' }}</td>
                                <td class="px-5 py-3.5 font-mono text-sm text-tgtg-ink">{{ $log->action_type }}</td>
                                <td class="px-5 py-3.5 text-sm text-[#3d4848]">{{ $log->target_type ? class_basename($log->target_type).' #'.$log->target_id : '—' }}</td>
                                <td class="px-5 py-3.5 text-sm text-[#3d4848]">{{ $log->notes }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-base text-tgtg-muted">এখনো কোনো অডিট এন্ট্রি নেই।</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
