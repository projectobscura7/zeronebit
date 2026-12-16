<?php

namespace App\Filament\Pages;

use App\Models\AutomationRule;
use App\Models\SchedulerSetting;
use App\Services\Automation\SchedulerService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Automation extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationGroup = 'AI Studio';
    protected static ?int $navigationSort = 3;
    protected static ?string $title = 'Automation';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.automation';

    public string $activeTab = 'jobs';
    public array $jobStatus = [];
    public array $queueCounts = [];
    public array $runLogs = [];
    public array $schedulerSettings = [];
    public array $rules = [];
    public array $ruleForm = ['name' => '', 'trigger_event' => 'product.created', 'conditions' => '', 'actions' => '', 'enabled' => true];
    public ?int $editingRuleId = null;
    public bool $showRuleForm = false;
    public bool $loading = false;

    // Schedule time properties
    public string $scanTime = '02:00';
    public string $generateTime = '02:30';
    public string $refreshTime = '03:00';
    public int $refreshDay = 0;
    public array $dayOptions = [];


    public function mount(): void
    {
        $this->dayOptions = [
            0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday',
            4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday',
        ];
        $this->refreshJobs();
        $this->loadRules();
    }

    // ─── Tabs ──────────────────────────────────────────────────────────────

    public function setTab(string $tab): void { $this->activeTab = $tab; }

    // ─── Jobs Tab ──────────────────────────────────────────────────────────

    public function refreshJobs(): void
    {
        $scheduler = app(SchedulerService::class);
        $this->jobStatus = $scheduler->getStatus();
        $this->queueCounts = $scheduler->getQueueCounts();
        $this->runLogs = $scheduler->getRunLog();

        $s = SchedulerSetting::get();
        $this->schedulerSettings = [
            'scan_enabled' => $s->scan_enabled,
            'generate_enabled' => $s->generate_enabled,
            'refresh_enabled' => $s->refresh_enabled,
            'batch_cap' => $s->batch_cap,
            'refresh_months' => $s->refresh_months,
        ];
        $this->scanTime = $s->scan_time ?? '02:00';
        $this->generateTime = $s->generate_time ?? '02:30';
        $this->refreshTime = $s->refresh_time ?? '03:00';
        $this->refreshDay = (int) ($s->refresh_day ?? 0);
    }

    public function toggleJob(string $job): void
    {
        $s = SchedulerSetting::get();
        $field = "{$job}_enabled";
        $s->update([$field => !$s->$field]);
        $this->refreshJobs();
        Notification::make()->title(ucfirst($job) . ' ' . ($s->$field ? 'enabled' : 'disabled'))->success()->send();
    }

    public function saveSchedulerSettings(): void
    {
        SchedulerSetting::get()->update($this->schedulerSettings);
        Notification::make()->title('Settings saved')->success()->send();
        $this->refreshJobs();
    }

    public function saveScheduleTimes(): void
    {
        SchedulerSetting::get()->update([
            'scan_time' => $this->scanTime,
            'generate_time' => $this->generateTime,
            'refresh_time' => $this->refreshTime,
            'refresh_day' => $this->refreshDay,
        ]);
        Notification::make()->title('Schedule times updated')->success()->send();
        $this->refreshJobs();
    }

    // Manual triggers — run synchronously
    public function runScan(): void
    {
        $this->loading = true;
        $result = app(SchedulerService::class)->runDailyScan(true);
        $this->loading = false;
        $this->refreshJobs();
        Notification::make()
            ->title('Scan complete')
            ->body("Scanned {$result['scanned']}, queued {$result['queued_seo']} SEO")
            ->success()
            ->send();
    }

    public function runGenerate(): void
    {
        $this->loading = true;
        $result = app(SchedulerService::class)->runDailyGenerate(true);
        $this->loading = false;
        $this->refreshJobs();
        Notification::make()
            ->title('Generate complete')
            ->body("Generated SEO for {$result['generated']} products")
            ->success()
            ->send();
    }

    public function runRefresh(): void
    {
        $this->loading = true;
        $result = app(SchedulerService::class)->runWeeklyRefresh(true);
        $this->loading = false;
        $this->refreshJobs();
        Notification::make()
            ->title('Refresh complete')
            ->body("Processed {$result['processed']} products")
            ->success()
            ->send();
    }

    // ─── Rules Tab ──────────────────────────────────────────────────────────

    public function loadRules(): void
    {
        $this->rules = AutomationRule::orderBy('created_at')->get()->toArray();
    }

    public function createRule(): void
    {
        $this->editingRuleId = null;
        $this->ruleForm = ['name' => '', 'trigger_event' => 'product.created', 'conditions' => '', 'actions' => '', 'enabled' => true];
        $this->showRuleForm = true;
    }

    public function editRule(int $id): void
    {
        $rule = AutomationRule::find($id);
        if (!$rule) return;
        $this->editingRuleId = $id;
        $this->ruleForm = [
            'name' => $rule->name, 'trigger_event' => $rule->trigger_event,
            'conditions' => is_string($rule->conditions) ? $rule->conditions : json_encode($rule->conditions),
            'actions' => is_string($rule->actions) ? $rule->actions : json_encode($rule->actions),
            'enabled' => (bool) $rule->enabled,
        ];
        $this->showRuleForm = true;
    }

    public function saveRule(): void
    {
        $data = [
            'name' => $this->ruleForm['name'],
            'trigger_event' => $this->ruleForm['trigger_event'],
            'conditions' => $this->ruleForm['conditions'] ?: null,
            'actions' => $this->ruleForm['actions'] ?: null,
            'enabled' => (bool) ($this->ruleForm['enabled'] ?? true),
        ];

        if ($this->editingRuleId) {
            AutomationRule::where('id', $this->editingRuleId)->update($data);
        } else {
            $data['created_at'] = now();
            $data['updated_at'] = now();
            AutomationRule::insert($data);
        }

        Notification::make()->title('Rule saved')->success()->send();
        $this->showRuleForm = false;
        $this->loadRules();
    }

    public function toggleRule(int $id): void
    {
        $rule = AutomationRule::find($id);
        if ($rule) {
            $rule->update(['enabled' => !$rule->enabled]);
            $this->loadRules();
        }
    }

    public function deleteRule(int $id): void
    {
        AutomationRule::destroy($id);
        $this->loadRules();
        Notification::make()->title('Rule deleted')->success()->send();
    }

    public function getTriggerOptions(): array
    {
        return [
            'product.created' => 'When new product is created',
            'product.content_generated' => 'When AI content is generated',
            'schedule.daily' => 'Daily schedule',
            'schedule.weekly' => 'Weekly schedule',
        ];
    }

    public function getActionOptions(): array
    {
        return [
            'generate_content' => 'Generate AI Content',
            'generate_seo' => 'Generate SEO Meta',
            'full_pipeline' => 'Full Pipeline (Content + Publish)',
        ];
    }
}
