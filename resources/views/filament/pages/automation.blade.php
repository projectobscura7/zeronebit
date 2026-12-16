<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/filament/automation-dashboard.css') }}">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">Automation</h1>
            <p class="text-sm text-gray-400 mt-1">Scheduled jobs and event-driven rules for AI content automation</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-2 mb-6">
        <button wire:click="setTab('jobs')" class="lab-tab {{ $activeTab==='jobs'?'active':'' }}">Scheduled Jobs</button>
        <button wire:click="setTab('rules')" class="lab-tab {{ $activeTab==='rules'?'active':'' }}">Event Rules</button>
    </div>

    @if($activeTab === 'jobs')
        {{-- Job Status Cards (clickable toggle) --}}
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
            @foreach(['scan'=>'Daily Scan','generate'=>'SEO Generate','refresh'=>'Weekly Refresh'] as $job => $label)
                <div class="auto-card" style="cursor:pointer" wire:click="toggleJob('{{ $job }}')">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
                        <div style="display:flex;align-items:center;gap:10px">
                            <span style="width:10px;height:10px;border-radius:50%;background:{{ $jobStatus[$job]['enabled'] ? '#00ff9d' : 'rgba(255,255,255,0.15)' }};box-shadow:0 0 8px {{ $jobStatus[$job]['enabled'] ? 'rgba(0,255,157,0.4)' : 'transparent' }}"></span>
                            <span style="font-weight:700;color:#fff;font-size:.88rem">{{ $label }}</span>
                        </div>
                        <span class="auto-pill {{ $jobStatus[$job]['enabled'] ? 'auto-pill-on' : 'auto-pill-off' }}">{{ $jobStatus[$job]['enabled'] ? 'ACTIVE' : 'PAUSED' }}</span>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:6px">
                        <div style="display:flex;justify-content:space-between;font-size:.75rem">
                            <span style="color:rgba(255,255,255,0.35)">Last run</span>
                            <span style="color:rgba(255,255,255,0.55)">{{ $jobStatus[$job]['last_run'] }}</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.75rem">
                            <span style="color:rgba(255,255,255,0.35)">Next run</span>
                            <span style="color:rgba(255,255,255,0.55)">{{ $jobStatus[$job]['next_run'] }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Queue + Schedule — side by side --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px">
            {{-- Queue Overview --}}
            <div class="auto-card" style="display:flex;flex-direction:column">
                <h3 style="font-size:.88rem;font-weight:700;color:#fff;margin:0 0 16px;display:flex;align-items:center;gap:8px">
                    <span style="width:8px;height:8px;border-radius:50%;background:#667eea"></span> Pipeline Queue
                </h3>
                <div style="display:flex;flex-direction:column;gap:0;flex:1">
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.04)">
                        <div style="display:flex;align-items:center;gap:8px">
                            <span style="font-size:.75rem;color:#f59e0b;font-weight:600">●</span>
                            <span style="font-size:.82rem;color:rgba(255,255,255,0.6)">SEO Pending</span>
                        </div>
                        <span style="font-size:1.1rem;font-weight:800;color:#f59e0b">{{ $queueCounts['pending_seo'] }}</span>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.04)">
                        <div style="display:flex;align-items:center;gap:8px">
                            <span style="font-size:.75rem;color:#667eea;font-weight:600">●</span>
                            <span style="font-size:.82rem;color:rgba(255,255,255,0.6)">Refresh Pending</span>
                        </div>
                        <span style="font-size:1.1rem;font-weight:800;color:#667eea">{{ $queueCounts['pending_refresh'] }}</span>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;margin-top:auto">
                        <span style="font-size:.82rem;font-weight:600;color:#fff">Total queued</span>
                        <span style="font-size:1.1rem;font-weight:800;color:#fff">{{ $queueCounts['total'] }}</span>
                    </div>
                </div>
                <div style="margin-top:12px;display:flex;align-items:center;gap:8px">
                    <span style="font-size:.7rem;color:rgba(255,255,255,0.3)">Batch size</span>
                    <input type="number" wire:model="schedulerSettings.batch_cap" min="1" max="50" class="auto-input" style="width:56px;padding:4px 8px;font-size:.75rem;text-align:center">
                    <button wire:click="saveSchedulerSettings" class="auto-btn auto-btn-primary" style="margin-left:auto;padding:5px 14px;font-size:.72rem">Apply</button>
                </div>
            </div>

            {{-- Schedule Times --}}
            <div class="auto-card" style="display:flex;flex-direction:column">
                <h3 style="font-size:.88rem;font-weight:700;color:#fff;margin:0 0 16px;display:flex;align-items:center;gap:8px">
                    <span style="width:8px;height:8px;border-radius:50%;background:#00ff9d"></span> Schedule
                </h3>
                <div style="display:flex;flex-direction:column;gap:12px;flex:1">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <span style="font-size:.78rem;color:rgba(255,255,255,0.5)">Daily Scan</span>
                        <input type="time" wire:model.live="scanTime" class="auto-input" style="width:120px;padding:6px 10px;font-size:.78rem">
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <span style="font-size:.78rem;color:rgba(255,255,255,0.5)">SEO Generate</span>
                        <input type="time" wire:model.live="generateTime" class="auto-input" style="width:120px;padding:6px 10px;font-size:.78rem">
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                        <span style="font-size:.78rem;color:rgba(255,255,255,0.5);flex-shrink:0">Weekly Refresh</span>
                        <select wire:model.live="refreshDay" class="auto-select" style="width:100px;padding:6px 8px;font-size:.72rem">
                            @foreach($dayOptions as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="time" wire:model.live="refreshTime" class="auto-input" style="width:100px;padding:6px 8px;font-size:.78rem">
                    </div>
                </div>
                <button wire:click="saveScheduleTimes" class="auto-btn auto-btn-primary" style="margin-top:12px;padding:5px 14px;font-size:.72rem;align-self:flex-end">Save Times</button>
            </div>
        </div>

        {{-- Manual Triggers --}}
        <div class="flex gap-3 mb-6">
            <button wire:click="runScan" class="auto-btn auto-btn-primary">Run Scan</button>
            <button wire:click="runGenerate" class="auto-btn auto-btn-primary">Run Generate</button>
            <button wire:click="runRefresh" class="auto-btn auto-btn-primary">Run Refresh</button>
            <span class="text-xs text-gray-500 self-center">Jobs are dispatched to queue. Ensure <code class="text-amber-400">php artisan queue:work</code> is running.</span>
        </div>

        {{-- Run Log --}}
        <div class="auto-card" style="padding:0;overflow:hidden">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 20px 14px">
                <h3 style="font-size:.9rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px">
                    <span style="width:8px;height:8px;border-radius:50%;background:#a78bfa"></span> Recent Runs
                </h3>
                <span style="font-size:.7rem;color:rgba(255,255,255,0.25)">{{ count($runLogs) }} entries</span>
            </div>
            @if(empty($runLogs))
                <div style="padding:32px 20px;text-align:center">
                    <div style="font-size:2rem;margin-bottom:8px;opacity:.15">⚡</div>
                    <p style="font-size:.82rem;color:rgba(255,255,255,0.3)">No runs recorded yet</p>
                    <p style="font-size:.72rem;color:rgba(255,255,255,0.15);margin-top:4px">Trigger a manual scan or wait for the scheduler</p>
                </div>
            @else
                <div style="overflow-x:auto">
                    <table style="width:100%;border-collapse:collapse;font-size:.8rem">
                        <thead>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.05)">
                                <th style="text-align:left;padding:10px 20px;font-size:.68rem;font-weight:700;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">Job</th>
                                <th style="text-align:left;padding:10px 12px;font-size:.68rem;font-weight:700;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">Status</th>
                                <th style="text-align:left;padding:10px 12px;font-size:.68rem;font-weight:700;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">Processed</th>
                                <th style="text-align:right;padding:10px 20px;font-size:.68rem;font-weight:700;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:.05em">When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($runLogs as $log)
                                @php
                                    $status = $log->status ?? 'success';
                                    $statusDot = match($status){'success'=>'#10b981','failed'=>'#ef4444','partial'=>'#f59e0b',default=>'rgba(255,255,255,0.3)'};
                                    $jobColor = match($log->job){'scan'=>'#667eea','generate'=>'#00ff9d','refresh'=>'#a78bfa',default=>'rgba(255,255,255,0.4)'};
                                @endphp
                                <tr style="border-bottom:1px solid rgba(255,255,255,0.02);transition:background .15s" onmouseover="this.style.background='rgba(255,255,255,0.015)'" onmouseout="this.style.background='transparent'">
                                    <td style="padding:12px 20px">
                                        <div style="display:flex;align-items:center;gap:8px">
                                            <span style="width:6px;height:6px;border-radius:50%;background:{{ $jobColor }}"></span>
                                            <span style="font-weight:600;color:#fff;text-transform:capitalize">{{ $log->job }}</span>
                                        </div>
                                    </td>
                                    <td style="padding:12px">
                                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:.72rem;color:rgba(255,255,255,0.5)">
                                            <span style="width:5px;height:5px;border-radius:50%;background:{{ $statusDot }}"></span>
                                            {{ $log->message ?? ucfirst($status) }}
                                        </span>
                                    </td>
                                    <td style="padding:12px">
                                        <span style="font-weight:700;color:{{ $status === 'success' ? '#10b981' : ($status === 'failed' ? '#ef4444' : '#f59e0b') }}">{{ $log->processed }}</span>
                                    </td>
                                    <td style="padding:12px 20px;text-align:right">
                                        <span style="font-size:.72rem;color:rgba(255,255,255,0.3)">{{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if($activeTab === 'rules')
        <button wire:click="createRule" class="auto-btn auto-btn-primary mb-4">+ New Rule</button>

        @if($showRuleForm)
            <div class="auto-card mb-4">
                <h3 class="text-sm font-semibold text-white mb-3">{{ $editingRuleId ? 'Edit' : 'New' }} Rule</h3>
                <div class="space-y-3">
                    <input type="text" wire:model="ruleForm.name" class="auto-input" placeholder="Rule name">
                    <select wire:model="ruleForm.trigger_event" class="auto-select">
                        @foreach($this->getTriggerOptions() as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2" style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px">
                        <div>
                            <label class="text-xs text-gray-500 block mb-1">Conditions (JSON key:value)</label>
                            <input type="text" wire:model="ruleForm.conditions" class="auto-input" placeholder='{"type":"camera","min_rating":4}'>
                        </div>
                        <div>
                            <label class="text-xs text-gray-500 block mb-1">Actions</label>
                            <select wire:model="ruleForm.actions" class="auto-select" multiple style="min-height:60px;font-size:.8rem">
                                @foreach($this->getActionOptions() as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="auto-toggle"><input type="checkbox" wire:model="ruleForm.enabled"> Enabled</label>
                    <div class="flex gap-2"><button wire:click="saveRule" class="auto-btn auto-btn-primary">Save</button><button wire:click="$set('showRuleForm',false)" class="auto-btn auto-btn-ghost">Cancel</button></div>
                </div>
            </div>
        @endif

        <div class="auto-card">
            <h3 class="text-sm font-semibold text-white mb-3">Rules ({{ count($rules) }})</h3>
            @if(empty($rules))
                <p class="text-sm text-gray-500 italic">No rules. Create one to automate content flows.</p>
            @else
                <div class="space-y-2">
                    @foreach($rules as $rule)
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/[0.04]">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <strong class="text-white text-sm">{{ $rule['name'] }}</strong>
                                    <span class="auto-pill {{ $rule['enabled'] ? 'auto-pill-on' : 'auto-pill-off' }}">{{ $rule['enabled'] ? 'ON' : 'OFF' }}</span>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    Trigger: {{ $rule['trigger_event'] }}
                                    @if(!empty($rule['actions']))
                                        | Actions: {{ is_array($rule['actions']) ? implode(', ', $rule['actions']) : $rule['actions'] }}
                                    @endif
                                    @if(!empty($rule['last_triggered_at']))
                                        | Last: {{ \Carbon\Carbon::parse($rule['last_triggered_at'])->diffForHumans() }}
                                    @endif
                                </div>
                            </div>
                            <button wire:click="toggleRule({{ $rule['id'] }})" class="auto-btn auto-btn-ghost" style="padding:4px 10px;font-size:.65rem">{{ $rule['enabled'] ? 'Disable' : 'Enable' }}</button>
                            <button wire:click="editRule({{ $rule['id'] }})" class="auto-btn auto-btn-ghost" style="padding:4px 10px;font-size:.65rem">Edit</button>
                            <button wire:click="deleteRule({{ $rule['id'] }})" class="auto-btn auto-btn-ghost" style="padding:4px 10px;font-size:.65rem;color:#f87171">Delete</button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
