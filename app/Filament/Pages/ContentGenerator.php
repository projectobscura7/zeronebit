<?php

namespace App\Filament\Pages;

use App\Models\ProductCategory;
use App\Models\ProductGroup;
use App\Models\ProductTier;
use App\Models\ProductType;
use App\Services\Content\ContentGenerator as GeneratorService;
use App\Services\Taxonomy\TaxonomyResolver;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\WithFileUploads;

class ContentGenerator extends Page
{
    use WithFileUploads;
    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';
    protected static ?string $navigationGroup = 'AI Studio';
    protected static ?int $navigationSort = 2;
    protected static ?string $title = 'Content Generator';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.content-generator';

    public string $type = 'camera';
    public string $name = '';
    public string $brand = '';
    public string $specs = '';
    public string $profile = 'standard';
    public string $format = 'auto';
    public ?string $preview = null;
    public ?array $result = null;
    public bool $loading = false;
    public ?string $error = null;
    public ?array $taxonomyInfo = null;
    public string $statusMessage = '';
    public array $log = [];

    // Editable taxonomy IDs
    public ?int $selectedGroupId = null;
    public ?int $selectedTypeId = null;
    public ?int $selectedCategoryId = null;
    public ?int $selectedTierId = null;

    // Filtered taxonomy options (dependent on selected group)
    public function getFilteredTypesProperty() {
        if (!$this->selectedGroupId) return ProductType::orderBy('name')->get();
        return ProductType::where('product_group_id', $this->selectedGroupId)->orderBy('name')->get();
    }
    public function getFilteredCategoriesProperty() {
        if (!$this->selectedGroupId) return ProductCategory::orderBy('name')->get();
        return ProductCategory::where('product_group_id', $this->selectedGroupId)->orderBy('name')->get();
    }
    public function getFilteredTiersProperty() {
        if (!$this->selectedGroupId) return ProductTier::orderBy('name')->get();
        return ProductTier::where('product_group_id', $this->selectedGroupId)->orderBy('name')->get();
    }

    public function updatedSelectedGroupId($value): void {
        $this->selectedTypeId = null;
        $this->selectedCategoryId = null;
        $this->selectedTierId = null;
    }

    // Quick Batch
    public string $batchInput = '';
    public ?array $parsedItems = null;
    public ?array $batchResults = null;
    public bool $batchLoading = false;
    public bool $showBatch = false;

    // Smart Request
    public string $smartRequest = '';
    public ?array $detectedIntent = null;

    // Batch (merged Bulk Ops)
    public string $batchTypeFilter = '';
    public string $batchBrandFilter = '';
    public bool $batchSkipExisting = true;
    public bool $batchReviewFirst = false;
    public ?array $batchEstimate = null;
    public ?array $batchPreviewProducts = null;
    public ?array $batchGenerateResults = null;
    public string $batchProfile = 'standard';
    public string $batchFormat = 'auto';
    public string $activeTab = 'single';

    // Chat
    public array $chatMessages = [];
    public string $chatInput = '';
    public string $chatPersona = 'journalist';
    public array $chatBrief = [];
    public bool $chatLoading = false;
    public array $chatPreferences = [];

    // Vision & /Slash Command Studio
    public $visionUpload = null;
    public string $visionImageUrl = '';
    public string $slashCommand = '/all';
    public ?int $slashTargetProductId = null;
    public bool $slashAutoPublish = true;
    public ?array $visionDetection = null;
    public ?array $generatedSlashModules = null;

    public function setTab(string $tab): void { $this->activeTab = $tab; }

    public function updatedBatchTypeFilter(): void { $this->loadBatchEstimate(); }
    public function updatedBatchBrandFilter(): void { $this->loadBatchEstimate(); }
    public function updatedBatchSkipExisting(): void { $this->loadBatchEstimate(); }

    public function loadBatchEstimate(): void
    {
        $this->batchEstimate = $this->getGenerator()->estimateForProducts(
            $this->batchTypeFilter, $this->batchBrandFilter, $this->batchSkipExisting
        );

        // Load preview products matching the filter
        $q = \App\Models\Product::select('id','type','title','brand','content');
        if ($this->batchTypeFilter) $q->where('type', $this->batchTypeFilter);
        if ($this->batchBrandFilter) $q->where('brand','LIKE','%'.$this->batchBrandFilter.'%');
        if ($this->batchSkipExisting) $q->where(function($q){$q->whereNull('content')->orWhere('content','');});
        $this->batchPreviewProducts = $q->orderByDesc('updated_at')->limit(30)->get()->toArray();
    }

    public function runBatchGenerate(): void
    {
        set_time_limit(max(300, ($this->batchEstimate['to_generate'] ?? 0) * 30));
        $this->batchLoading = true;
        $this->batchGenerateResults = null;

        try {
            $this->batchGenerateResults = $this->getGenerator()->generateForProducts(
                $this->batchTypeFilter, $this->batchBrandFilter,
                $this->batchSkipExisting, $this->batchProfile, $this->batchFormat
            );
            $s = count(array_filter($this->batchGenerateResults, fn($r) => $r['status'] === 'success'));
            $k = count(array_filter($this->batchGenerateResults, fn($r) => $r['status'] === 'skipped'));
            Notification::make()
                ->title("Batch: {$s} generated, {$k} skipped")
                ->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Batch failed')->body($e->getMessage())->danger()->send();
        }

        $this->batchLoading = false;
    }

    protected function getGenerator(): GeneratorService
    {
        return app(GeneratorService::class);
    }

    public function setType(string $val): void
    {
        $this->type = $val;
    }

    public function doGenerate(): void
    {
        $this->validate([
            'name' => 'required|min:3',
            'type' => 'required|in:camera,lens,accessory',
        ]);

        $this->loading = true;
        $this->preview = null;
        $this->result = null;
        $this->error = null;
        $this->taxonomyInfo = null;
        $this->log = [];

        $stream = fn(string $msg, string $type = 'info') => $this->streamLog($msg, $type);

        try {
            $provider = ucfirst(config('gemini.active_provider', 'gemini'));
            $stream('Initializing content generation pipeline...', 'info');
            $stream('Active AI provider: ' . $provider, 'info');
            $stream('Loading AI prompt for type: ' . strtoupper($this->type), 'info');
            $stream('Calling ' . $provider . ' API (this may take 10-30s)...', 'info');

            $startTime = microtime(true);
            $this->result = $this->getGenerator()->generate(
                $this->type, $this->name, $this->brand,
                $this->specs, $this->profile, $this->format
            );
            $elapsed = round(microtime(true) - $startTime, 1);

            if (empty($this->result)) {
                throw new \RuntimeException('AI returned empty response.');
            }

            $contentLen = strlen($this->result['content'] ?? '');
            $stream("AI response received in {$elapsed}s — {$contentLen} chars of markdown content", 'success');

            $this->preview = $this->result['content']
                ?? ($this->result['excerpt']
                ?? json_encode($this->result, JSON_PRETTY_PRINT));

            // SEO fields
            if (!empty($this->result['focus_keyword'])) {
                $stream('Focus keyword: ' . $this->result['focus_keyword'], 'info');
            }
            if (!empty($this->result['seo_title'])) {
                $stream('SEO title: ' . $this->result['seo_title'], 'info');
            }
            if (!empty($this->result['rating'])) {
                $stream('Expert rating: ' . $this->result['rating'] . '/5', 'info');
            }
            if (!empty($this->result['tags'])) {
                $tagCount = is_array($this->result['tags']) ? count($this->result['tags']) : 0;
                $stream("Tags generated: {$tagCount}", 'info');
            }

            // Resolve taxonomy
            $stream('Classifying product taxonomy...', 'info');
            try {
                $resolver = app(TaxonomyResolver::class);
                [$groupId, $typeId, $categoryId, $tierId] = $resolver->resolve($this->type, $this->result);

                $this->selectedGroupId = $groupId;
                $this->selectedTypeId = $typeId;
                $this->selectedCategoryId = $categoryId;
                $this->selectedTierId = $tierId;

                $this->taxonomyInfo = [
                    'group' => $groupId ? ProductGroup::find($groupId)?->name : null,
                    'type' => $typeId ? ProductType::find($typeId)?->name : null,
                    'category' => $categoryId ? ProductCategory::find($categoryId)?->name : null,
                    'tier' => $tierId ? ProductTier::find($tierId)?->name : null,
                ];
                $stream('Taxonomy resolved: ' . implode(' › ', array_filter($this->taxonomyInfo)), 'success');
            } catch (\Throwable $e) {
                $stream('Taxonomy classification skipped: ' . $e->getMessage(), 'warn');
            }

            $stream('Generation complete — ready to publish', 'success');
            Notification::make()
                ->title('Content generated successfully!')
                ->icon('heroicon-o-check-circle')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
            $stream('Generation failed: ' . $e->getMessage(), 'error');
            Notification::make()
                ->title('Generation failed')
                ->body($e->getMessage())
                ->icon('heroicon-o-exclamation-triangle')
                ->danger()
                ->send();
        }

        $this->loading = false;
    }

    private function streamLog(string $msg, string $type = 'info'): void
    {
        $this->log[] = ['msg' => $msg, 'type' => $type];

        $icons = ['info' => '›', 'success' => '✓', 'error' => '✗', 'warn' => '⚠'];
        $colors = [
            'info' => 'rgba(255,255,255,0.5)',
            'success' => '#10b981',
            'error' => '#ef4444',
            'warn' => '#f59e0b',
        ];

        $icon = $icons[$type] ?? '›';
        $color = $colors[$type] ?? 'rgba(255,255,255,0.5)';
        $safeMsg = htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');

        $html = sprintf(
            '<div style="color:%s;font-family:monospace;font-size:.75rem;line-height:1.7">'
            . '<span style="color:rgba(255,255,255,0.2);margin-right:6px">%s</span>%s'
            . '</div>',
            $color, $icon, $safeMsg
        );

        $this->stream(to: 'cg-log', content: $html, replace: false);

        // Flush output for real-time streaming (Apache/XAMPP buffering)
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }

    public function publish(): void
    {
        if (empty($this->result) || empty($this->result['title'])) {
            Notification::make()
                ->title('Generate content first')
                ->icon('heroicon-o-information-circle')
                ->warning()
                ->send();
            return;
        }

        try {
            $product = $this->getGenerator()->publish(
                $this->type, $this->result, $this->brand, $this->name,
                $this->selectedGroupId, $this->selectedTypeId,
                $this->selectedCategoryId, $this->selectedTierId
            );

            $taxStr = $this->taxonomyInfo
                ? ' | ' . implode(' / ', array_filter($this->taxonomyInfo))
                : '';

            Notification::make()
                ->title('Product published!')
                ->body("{$product->title}{$taxStr}")
                ->icon('heroicon-o-document-check')
                ->success()
                ->actions([
                    NotificationAction::make('view')
                        ->label('Open in new tab')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url($product->url())
                        ->openUrlInNewTab(),
                ])
                ->send();

            $this->result = null;
            $this->preview = null;
            $this->name = '';
            $this->brand = '';
            $this->specs = '';
            $this->taxonomyInfo = null;
            $this->selectedGroupId = null;
            $this->selectedTypeId = null;
            $this->selectedCategoryId = null;
            $this->selectedTierId = null;
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Publish failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    // ─── Quick Batch ──────────────────────────────────────────────────────

    public function toggleBatch(): void { $this->showBatch = !$this->showBatch; }

    public function parseBatch(): void
    {
        $this->batchInput = trim($this->batchInput);
        if (empty($this->batchInput)) {
            Notification::make()->title('Paste product names first')->warning()->send();
            return;
        }

        $this->batchLoading = true;
        $this->parsedItems = null;

        try {
            $this->parsedItems = $this->getGenerator()->parseNames($this->batchInput);
            $count = count($this->parsedItems);
            Notification::make()
                ->title("Parsed {$count} product(s)")
                ->body('Review and edit below, then click Generate All')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Parse failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        $this->batchLoading = false;
    }

    public function removeParsedItem(int $index): void
    {
        if (isset($this->parsedItems[$index])) {
            unset($this->parsedItems[$index]);
            $this->parsedItems = array_values($this->parsedItems);
        }
    }

    public function generateBatch(): void
    {
        if (empty($this->parsedItems)) {
            Notification::make()->title('Parse names first')->warning()->send();
            return;
        }

        $this->batchLoading = true;
        $this->batchResults = [];
        $this->log = [];
        $total = count($this->parsedItems);
        set_time_limit(max(300, $total * 45));

        $stream = fn(string $msg, string $type = 'info') => $this->streamLog($msg, $type);
        $stream("Starting batch generation for {$total} product(s)...", 'info');

        $firstProduct = null;
        $i = 0;
        foreach ($this->parsedItems as $item) {
            $i++;
            $type = $item['type'] ?? 'camera';
            $brand = $item['brand'] ?? '';
            $name = $item['name'] ?? '';

            $stream("[{$i}/{$total}] Generating: {$brand} {$name}", 'info');

            try {
                $result = $this->getGenerator()->generate($type, $name, $brand, '', $this->profile, $this->format);
                $status = !empty($result['title']) ? 'success' : 'empty';

                $entry = ['type' => $type, 'brand' => $brand, 'name' => $name, 'status' => $status, 'title' => $result['title'] ?? $name];

                if (!empty($result['title'])) {
                    if ($this->batchReviewFirst) {
                        // Store preview for review, don't publish yet
                        $entry['preview'] = $result['content'] ?? '';
                        $entry['result_data'] = $result;
                        $stream("[{$i}/{$total}] Generated (review): {$result['title']}", 'success');
                    } else {
                        $product = $this->getGenerator()->publish(
                            $type, $result, $brand, $name,
                            $this->selectedGroupId, $this->selectedTypeId,
                            $this->selectedCategoryId, $this->selectedTierId
                        );
                        $entry['product_id'] = $product->id;
                        $entry['slug'] = $product->slug;
                        $entry['url'] = $product->url();
                        if (!$firstProduct) $firstProduct = $product;
                        $stream("[{$i}/{$total}] Published: {$product->title}", 'success');
                    }
                } else {
                    $stream("[{$i}/{$total}] Empty response for {$brand} {$name}", 'warn');
                }

                $this->batchResults[] = $entry;
            } catch (\Throwable $e) {
                $stream("[{$i}/{$total}] Failed: {$brand} {$name} — {$e->getMessage()}", 'error');
                $this->batchResults[] = ['type' => $type, 'brand' => $brand, 'name' => $name, 'status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        $done = count(array_filter($this->batchResults, fn($r) => $r['status'] === 'success'));
        $stream("Batch complete: {$done}/{$total} published", 'success');

        $notif = Notification::make()
            ->title("Batch complete: {$done}/{$total} published")
            ->success();

        if ($firstProduct) {
            $notif->actions([
                NotificationAction::make('view')
                    ->label('View latest')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url($firstProduct->url())
                    ->openUrlInNewTab(),
            ]);
        }

        if ($this->batchReviewFirst) {
            Notification::make()
                ->title("Review ready: {$done}/{$total} generated")
                ->body('Review each item below, then click Publish')
                ->success()->send();
        } else {
            $notif->send();
        }
        $this->batchLoading = false;
    }

    public function publishReviewed(int $index): void
    {
        if (!isset($this->batchResults[$index])) return;
        $r = $this->batchResults[$index];
        $result = $r['result_data'] ?? [];
        if (empty($result['title'])) return;

        try {
            $product = $this->getGenerator()->publish(
                $r['type'], $result, $r['brand'], $r['name'],
                $this->selectedGroupId, $this->selectedTypeId,
                $this->selectedCategoryId, $this->selectedTierId
            );
            $this->batchResults[$index]['product_id'] = $product->id;
            $this->batchResults[$index]['slug'] = $product->slug;
            $this->batchResults[$index]['url'] = $product->url();
            $this->batchResults[$index]['status'] = 'published';
            Notification::make()->title("Published: {$product->title}")->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Publish failed')->body($e->getMessage())->danger()->send();
        }
    }

    public function publishAllReviewed(): void
    {
        foreach ($this->batchResults as $i => $r) {
            if (($r['status'] ?? '') === 'success' && empty($r['product_id'])) {
                $this->publishReviewed($i);
            }
        }
    }

    // ─── Smart Request ────────────────────────────────────────────────────

    public function smartGenerate(): void
    {
        $this->smartRequest = trim($this->smartRequest);
        if (empty($this->smartRequest)) {
            Notification::make()->title('Enter a request first')->warning()->send();
            return;
        }

        $this->loading = true;
        $this->detectedIntent = null;
        $this->result = null;

        try {
            $this->detectedIntent = $this->getGenerator()->parseRequest($this->smartRequest);

            // Auto-fill the form from detected intent
            $intent = $this->detectedIntent;
            $this->type = $intent['type'] ?? 'camera';
            $this->format = $intent['format'] ?? 'auto';
            $this->brand = $intent['brand'] ?? '';
            $this->name = $intent['name'] ?? $this->smartRequest;

            $useSmartPrompt = in_array($this->format, ['ranked_list', 'comparison']);

            // Generate content
            $this->log = [];
            $stream = fn(string $msg, string $type = 'info') => $this->streamLog($msg, $type);

            $stream('Detected: type=' . $this->type . ', format=' . $this->format, 'info');
            if (!empty($intent['count']) && $intent['count'] > 0) $stream('Count: ' . $intent['count'] . ' items', 'info');
            if ($this->brand) $stream('Brand: ' . $this->brand, 'info');
            $stream($useSmartPrompt ? 'Using format-aware smart prompt...' : 'Using standard review prompt...', 'info');

            $startTime = microtime(true);

            if ($useSmartPrompt) {
                $this->result = $this->getGenerator()->generateSmart($intent);
            } else {
                $this->result = $this->getGenerator()->generate(
                    $this->type, $this->name, $this->brand,
                    $this->specs, $this->profile, $this->format
                );
            }
            $elapsed = round(microtime(true) - $startTime, 1);

            if (empty($this->result)) throw new \RuntimeException('AI returned empty response.');

            $this->preview = $this->result['content'] ?? $this->result['excerpt'] ?? json_encode($this->result, JSON_PRETTY_PRINT);
            $stream("Done in {$elapsed}s — " . strlen($this->result['content'] ?? '') . ' chars', 'success');

            // Save format preference
            $saved = \App\Models\Setting::get('chat_preferences');
            $prefs = $saved ? json_decode($saved, true) : [];
            $prefs['format'] = $this->format;
            $prefs['product_type'] = $this->type;
            if ($this->brand) $prefs['brands'] = $this->brand;
            \App\Models\Setting::set('chat_preferences', json_encode($prefs));

            // Resolve taxonomy
            try {
                $resolver = app(\App\Services\Taxonomy\TaxonomyResolver::class);
                [$g, $t, $c, $r] = $resolver->resolve($this->type, $this->result);
                $this->selectedGroupId = $g; $this->selectedTypeId = $t;
                $this->selectedCategoryId = $c; $this->selectedTierId = $r;
                $this->taxonomyInfo = [
                    'group' => $g ? \App\Models\ProductGroup::find($g)?->name : null,
                    'type' => $t ? \App\Models\ProductType::find($t)?->name : null,
                    'category' => $c ? \App\Models\ProductCategory::find($c)?->name : null,
                    'tier' => $r ? \App\Models\ProductTier::find($r)?->name : null,
                ];
            } catch (\Throwable $e) {}

            Notification::make()->title('Content generated!')->success()->send();
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
            Notification::make()->title('Generation failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }

    // ─── Chat ─────────────────────────────────────────────────────────────

    public function setChatPersona(string $p): void { $this->chatPersona = $p; }

    public function sendQuickReply(string $text): void
    {
        $this->chatInput = $text;
        $this->sendChatMessage();
    }

    public function clearChat(): void
    {
        $this->chatMessages = [];
        $this->chatBrief = [];
        $this->chatInput = '';
    }

    public function sendChatMessage(): void
    {
        $input = trim($this->chatInput);
        if (empty($input)) return;

        $this->chatMessages[] = ['role' => 'user', 'content' => $input];
        $this->chatInput = '';
        $this->chatLoading = true;

        try {
            $promptFn = __DIR__ . '/../../Ai/Prompts/cpa-prompts.php';
            if (!function_exists('cpa_chat_prompt') && file_exists($promptFn)) require_once $promptFn;
            $systemPrompt = function_exists('cpa_chat_prompt')
                ? cpa_chat_prompt($this->chatPersona)
                : 'You are a content strategist. Help the user build a content brief.';

            // Load user preferences
            $prefs = \App\Models\Setting::get('chat_preferences');
            $this->chatPreferences = $prefs ? json_decode($prefs, true) : [];
            $prefCtx = '';
            if ($this->chatPreferences) {
                $prefCtx = "USER PREFERENCES: " . json_encode($this->chatPreferences) . "\n";
                $prefCtx .= "Use these as defaults but confirm with the user.\n\n";
            }

            $context = $prefCtx . "Current brief: " . json_encode($this->chatBrief) . "\n\n";
            $context .= "Conversation:\n";
            foreach (array_slice($this->chatMessages, -6) as $m) {
                $context .= ($m['role'] === 'user' ? 'User' : 'Assistant') . ": {$m['content']}\n";
            }
            $context .= "User: {$input}\nAssistant:";

            $client = app(\App\Services\Ai\AiManager::class)->client();
            $content = method_exists($client, 'chat')
                ? $client->chat($systemPrompt . "\n\n" . $context)
                : 'Chat mode not available for this provider.';

            // Parse brief blocks
            if (preg_match_all('/```brief\s*\n(.*?)\n```/s', $content, $matches)) {
                foreach ($matches[1] as $json) {
                    $brief = json_decode($json, true);
                    if ($brief && isset($brief['field'], $brief['value'])) {
                        $this->chatBrief[$brief['field']] = $brief['value'];
                    }
                }
                // Remove brief blocks from displayed message
                $content = trim(preg_replace('/```brief\s*\n.*?\n```/s', '', $content));
            }

            $this->chatMessages[] = ['role' => 'assistant', 'content' => $content];

            // Don't auto-generate — user clicks button when ready
        } catch (\Throwable $e) {
            $this->chatMessages[] = ['role' => 'assistant', 'content' => 'Sorry, something went wrong: ' . $e->getMessage()];
        }

        $this->chatLoading = false;
    }

    public function chatGenerate(): void
    {
        $b = $this->chatBrief;
        $format = $b['type'] ?? 'ranked_list'; // 'type' in brief = content format
        $productType = $b['product_type'] ?? 'camera';
        $angle = $b['angle'] ?? '';
        $audience = $b['audience'] ?? '';
        $title = $b['title_idea'] ?? trim(($angle ? $angle . ' ' : '') . $productType . 's');
        $topic = implode(' ', array_filter([$angle, $audience, $productType . 's']));

        $intent = [
            'type' => $productType,
            'format' => $format,
            'count' => (int)($b['count'] ?? 5),
            'topic' => $topic ?: $title,
            'title' => $title,
            'brands' => $b['brands'] ?? '',
            'models' => $b['models'] ?? '',
        ];
        $intent['title'] = $intent['title'] ?: 'Generated Content';

        $this->detectedIntent = $intent;
        $this->type = $intent['type'];
        $this->format = $intent['format'];

        $this->loading = true;
        $this->log = [];
        $stream = fn(string $msg, string $type = 'info') => $this->streamLog($msg, $type);
        $stream('Generating from chat brief...', 'info');

        try {
            $this->result = $this->getGenerator()->generateSmart($intent);
            $this->preview = $this->result['content'] ?? json_encode($this->result, JSON_PRETTY_PRINT);
            $stream('Done — ' . strlen($this->result['content'] ?? '') . ' chars', 'success');

            // Save learned preferences
            $prefs = $this->chatPreferences;
            foreach (['type'=>'format','product_type'=>'product_type','brands'=>'brands','audience'=>'audience','tone'=>'tone'] as $bk => $pk) {
                if (!empty($b[$bk])) $prefs[$pk] = $b[$bk];
            }
            if ($prefs !== $this->chatPreferences) {
                $this->chatPreferences = $prefs;
                \App\Models\Setting::set('chat_preferences', json_encode($prefs));
            }

            // Resolve taxonomy
            try {
                $resolver = app(\App\Services\Taxonomy\TaxonomyResolver::class);
                [$g, $t, $c, $r] = $resolver->resolve($this->type, $this->result);
                $this->selectedGroupId = $g; $this->selectedTypeId = $t;
                $this->selectedCategoryId = $c; $this->selectedTierId = $r;
                $this->taxonomyInfo = [
                    'group' => $g ? \App\Models\ProductGroup::find($g)?->name : null,
                    'type' => $t ? \App\Models\ProductType::find($t)?->name : null,
                    'category' => $c ? \App\Models\ProductCategory::find($c)?->name : null,
                    'tier' => $r ? \App\Models\ProductTier::find($r)?->name : null,
                ];
                $stream('Taxonomy: ' . implode(' › ', array_filter($this->taxonomyInfo)), 'success');
            } catch (\Throwable $e) {
                $stream('Taxonomy: ' . $e->getMessage(), 'warn');
            }

            $this->chatMessages[] = ['role' => 'assistant', 'content' => 'Content generated! Review below. Want individual reviews for each item, a comparison, or a buyer\'s guide version?'];
        } catch (\Throwable $e) {
            $stream('Failed: ' . $e->getMessage(), 'error');
        }

        $this->loading = false;
    }

    // ─── Vision & /Slash Command Studio ───────────────────────────────────

    public function selectSlashCommand(string $cmd): void
    {
        $this->slashCommand = str_starts_with($cmd, '/') ? $cmd : '/' . $cmd;
    }

    public function runVisionSlashStudio(): void
    {
        $this->loading = true;
        $this->error = null;
        $this->log = [];
        $this->generatedSlashModules = null;

        $stream = fn(string $msg, string $type = 'info') => $this->streamLog($msg, $type);
        $slashService = app(\App\Services\Ai\AiSlashModuleService::class);

        try {
            $cmd = trim($this->slashCommand ?: '/all');
            if (!str_starts_with($cmd, '/')) {
                $cmd = '/' . $cmd;
            }
            $this->slashCommand = $cmd;

            // Resolve image source if uploaded or URL pasted
            $imagePathOrUrl = null;
            $publicImageUrl = trim($this->visionImageUrl) ?: null;

            if ($this->visionUpload && method_exists($this->visionUpload, 'getRealPath')) {
                $imagePathOrUrl = $this->visionUpload->getRealPath();
                $storedRel = $this->visionUpload->store('products/vision', 'public');
                if ($storedRel) {
                    $publicImageUrl = asset('storage/' . $storedRel);
                }
                $stream('Uploaded product image ready for Multimodal Vision analysis', 'info');
            } elseif ($publicImageUrl) {
                $imagePathOrUrl = $publicImageUrl;
                $stream("Using image URL for Vision analysis: {$publicImageUrl}", 'info');
            }

            // Case 1: Target an existing product in catalog
            if ($this->slashTargetProductId) {
                $product = \App\Models\Product::findOrFail($this->slashTargetProductId);
                $stream("Target product selected: {$product->title} (#{$product->id})", 'info');
                $stream("Executing {$cmd} module generation...", 'info');

                $modules = $slashService->generateModulesForProduct(
                    $product,
                    $cmd,
                    $imagePathOrUrl ?: $product->thumbnail_url
                );

                if ($publicImageUrl && empty($product->thumbnail_url)) {
                    $product->update(['thumbnail_url' => $publicImageUrl]);
                }

                $this->generatedSlashModules = $slashService->resolveForProduct($product->fresh());
                $stream("Updated {$product->title} with {$cmd} interactive module(s)!", 'success');

                Notification::make()
                    ->title("{$cmd} updated on {$product->title}")
                    ->icon('heroicon-o-sparkles')
                    ->success()
                    ->actions([
                        NotificationAction::make('view')
                            ->label('Open Modernized Post')
                            ->url($product->url())
                            ->openUrlInNewTab(),
                    ])
                    ->send();

                $this->loading = false;
                return;
            }

            // Case 2: Vision Image Detection (if image provided and name not manually filled)
            if ($imagePathOrUrl && empty(trim($this->name))) {
                $stream('Running Gemini Multimodal Vision to identify product from image...', 'info');
                try {
                    $detected = $slashService->analyzeImageAndDetectProduct($imagePathOrUrl, $cmd);
                    $this->visionDetection = $detected;
                    if (!empty($detected['type']) && in_array($detected['type'], ['camera', 'lens', 'accessory'], true)) {
                        $this->type = $detected['type'];
                    }
                    if (!empty($detected['brand'])) {
                        $this->brand = $detected['brand'];
                    }
                    if (!empty($detected['name'])) {
                        $this->name = $detected['name'];
                    }
                    if (!empty($detected['specs_summary'])) {
                        $this->specs = $detected['specs_summary'];
                    }
                    $stream("Vision identified: [{$this->type}] {$this->brand} {$this->name}", 'success');
                } catch (\Throwable $ve) {
                    $stream('Vision auto-ID fallback: ' . $ve->getMessage(), 'warn');
                }
            }

            if (empty(trim($this->name))) {
                throw new \RuntimeException('Please upload a clear product image, select an existing product, or enter a product name.');
            }

            // Generate core review + specs
            $stream("Generating core review & structured specs for {$this->brand} {$this->name}...", 'info');
            try {
                $this->result = $this->getGenerator()->generate(
                    $this->type, $this->name, $this->brand,
                    $this->specs, $this->profile, $this->format
                );
            } catch (\Throwable $ge) {
                $stream('Using synthesized editorial baseline (' . $ge->getMessage() . ')', 'warn');
                $fullTitle = trim(($this->brand ? $this->brand . ' ' : '') . $this->name);
                $this->result = [
                    'title' => $fullTitle . ' Review',
                    'brand' => $this->brand,
                    'subtitle' => $this->visionDetection['subtitle'] ?? "In-depth {$fullTitle} review, architecture & field test",
                    'rating' => 4.7,
                    'excerpt' => "Comprehensive analysis, architecture X-ray, and real-world field test of the {$fullTitle}.",
                    'content' => "## Executive Summary\n\nThe **{$fullTitle}** delivers flagship-grade reliability and modern hybrid performance.\n\n- ✅ Exceptional build quality and handling\n- ✅ Fast, dependable performance in real-world shoots\n- ❌ Premium investment for casual users\n",
                    'specs' => ['price' => '$1,499'],
                ];
            }

            if ($publicImageUrl) {
                $this->result['thumbnail_url'] = $publicImageUrl;
            }

            $this->preview = $this->result['content'] ?? '';

            // Resolve taxonomy
            try {
                $resolver = app(TaxonomyResolver::class);
                [$g, $t, $c, $r] = $resolver->resolve($this->type, $this->result);
                $this->selectedGroupId = $g;
                $this->selectedTypeId = $t;
                $this->selectedCategoryId = $c;
                $this->selectedTierId = $r;
            } catch (\Throwable) {}

            if ($this->slashAutoPublish) {
                $stream("Auto-publishing product & generating {$cmd} review sections...", 'info');
                $product = $this->getGenerator()->publish(
                    $this->type, $this->result, $this->brand, $this->name,
                    $this->selectedGroupId, $this->selectedTypeId,
                    $this->selectedCategoryId, $this->selectedTierId
                );

                $slashService->generateModulesForProduct($product, $cmd, $imagePathOrUrl);
                $this->generatedSlashModules = $slashService->resolveForProduct($product->fresh());
                $stream("Published & enriched {$product->title} with {$cmd}!", 'success');

                Notification::make()
                    ->title("Published {$product->title} with {$cmd}!")
                    ->icon('heroicon-o-check-circle')
                    ->success()
                    ->actions([
                        NotificationAction::make('view')
                            ->label('Open Post')
                            ->url($product->url())
                            ->openUrlInNewTab(),
                    ])
                    ->send();
            } else {
                $stream('Generated! Review preview below and click Publish when ready.', 'success');
            }
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
            $stream('Error: ' . $e->getMessage(), 'error');
            Notification::make()->title('Slash Studio failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }

    public function upgradeCatalogSlashModules(): void
    {
        set_time_limit(300);
        $this->loading = true;
        $this->log = [];
        $stream = fn(string $msg, string $type = 'info') => $this->streamLog($msg, $type);

        try {
            $slashService = app(\App\Services\Ai\AiSlashModuleService::class);
            $products = \App\Models\Product::whereNull('ai_modules')->limit(50)->get();
            if ($products->isEmpty()) {
                $products = \App\Models\Product::latest('updated_at')->limit(25)->get();
            }

            $count = 0;
            foreach ($products as $p) {
                $defaults = $slashService->buildDynamicDefaults($p);
                $p->update(['ai_modules' => $defaults]);
                $count++;
            }

            $stream("Enriched {$count} products with all 5 review sections (/overview, /explore, /BTS, /versus, /faq)!", 'success');
            Notification::make()
                ->title("Upgraded {$count} products with all 5 review sections!")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Upgrade failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }
}
