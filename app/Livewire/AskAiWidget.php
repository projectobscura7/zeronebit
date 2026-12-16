<?php

namespace App\Livewire;

use App\Services\Ai\DeepSeekClient;
use Livewire\Component;

class AskAiWidget extends Component
{
    public $productId;
    public $productTitle;
    public $productType;
    public $productSpecs;
    public $productContent;

    public $question = '';
    public $answer = '';
    public $loading = false;
    public $history = [];
    public $queryCount = 0;
    public $maxQueries = 20;

    public function mount($productId, $productTitle, $productType, $productSpecs = [], $productContent = '')
    {
        $this->productId = $productId;
        $this->productTitle = $productTitle;
        $this->productType = $productType;
        $this->productSpecs = $productSpecs;
        $this->productContent = $productContent;
    }

    public function ask()
    {
        if (empty(trim($this->question))) return;
        if ($this->queryCount >= $this->maxQueries) {
            $this->answer = 'You have reached the maximum number of questions for this session. Please refresh the page to continue.';
            return;
        }

        $this->loading = true;
        $this->queryCount++;

        try {
            $client = app(DeepSeekClient::class);
            $specsStr = !empty($this->productSpecs) ? json_encode($this->productSpecs) : 'Not available';
            $contentPreview = $this->productContent ? substr(strip_tags($this->productContent), 0, 2000) : 'Not available';

            $systemPrompt = "You are a helpful camera/lens/accessory expert assistant. Answer questions about the specific product being viewed. Be concise and accurate. If you don't know something, say so honestly. The user is viewing: {$this->productTitle} ({$this->productType}). Product specs: {$specsStr}. Product content excerpt: {$contentPreview}";

            $answer = $client->generate($systemPrompt, $this->question);
            $this->answer = $answer;

            $this->history[] = ['q' => $this->question, 'a' => $answer];
            $this->question = '';
        } catch (\Throwable $e) {
            $this->answer = 'Sorry, I could not process your question right now. Please try again later.';
        }

        $this->loading = false;
    }

    public function render()
    {
        return view('livewire.ask-ai-widget');
    }
}
