<?php

namespace App\Services\Ai;

use App\Models\Product;
use Illuminate\Support\Str;

class AiSlashModuleService
{
    /**
     * User-facing review sections.
     *
     * Only the five sections that carry real review value are exposed. The
     * slash "cmd" is an internal generation handle (admin studio / API); it is
     * never rendered to readers — the public deck shows the human label only.
     */
    public const COMMANDS = [
        'overview' => [
            'cmd' => '/overview',
            'label' => 'Verdict & Scorecard',
            'badge' => 'EXECUTIVE VERDICT & SCORECARD',
            'icon' => '⚡',
            'accent' => '#00ff9d',
            'desc' => 'Executive verdict, 6-axis scorecard & Who Should Buy / Skip',
        ],
        'explore' => [
            'cmd' => '/explore',
            'label' => 'Architecture & X-Ray',
            'badge' => 'PRODUCT ARCHITECTURE & X-RAY',
            'icon' => '🔬',
            'accent' => '#38bdf8',
            'desc' => 'Product architecture, sensor/optical X-ray & hardware engineering',
        ],
        'BTS' => [
            'cmd' => '/BTS',
            'label' => 'Field Test',
            'badge' => 'BEHIND THE SCENES & PRO SETTINGS',
            'icon' => '🎬',
            'accent' => '#f59e0b',
            'desc' => 'Real-world shoot scenarios + copy-paste pro camera settings cheat-sheet',
        ],
        'versus' => [
            'cmd' => '/versus',
            'label' => 'Versus Rivals',
            'badge' => 'HEAD-TO-HEAD RIVAL MATRIX',
            'icon' => '⚔️',
            'accent' => '#60a5fa',
            'desc' => 'Direct head-to-head comparison matrix against top tier competitors',
        ],
        'faq' => [
            'cmd' => '/faq',
            'label' => 'Buyer FAQ',
            'badge' => 'BUYER FAQ & USED INSPECTION',
            'icon' => '🛡️',
            'accent' => '#facc15',
            'desc' => 'High-intent buyer Q&A + New vs. Used inspection checklist',
        ],
    ];

    public function __construct(
        private AiManager $ai
    ) {}

    /**
     * Resolve the interactive review modules for a product.
     * Merges stored AI modules in $product->ai_modules with dynamic intelligent defaults
     * so every single product page (including all 321 existing products) is rich and complete.
     */
    public function resolveForProduct(Product $product): array
    {
        $stored = is_array($product->ai_modules) ? $product->ai_modules : [];
        $defaults = $this->buildDynamicDefaults($product);

        $resolved = [];
        foreach (array_keys(self::COMMANDS) as $key) {
            if (!empty($stored[$key]) && is_array($stored[$key])) {
                $resolved[$key] = array_replace_recursive($defaults[$key], $stored[$key]);
                $resolved[$key]['is_ai_custom'] = true;
            } else {
                $resolved[$key] = $defaults[$key];
                $resolved[$key]['is_ai_custom'] = false;
            }
        }

        return $resolved;
    }

    /**
     * Detect product identity and generate full review + slash modules from an uploaded image or URL.
     */
    public function analyzeImageAndDetectProduct(string $imageSource, string $hintCommand = '/all'): array
    {
        $prompt = <<<PROMPT
You are ZeroOneBit's multimodal camera & photography gear vision engine.
Inspect this product image carefully and identify the photography gear shown.
Return valid JSON ONLY with this exact structure:
{
  "type": "camera|lens|accessory",
  "brand": "Brand name (e.g. Sony, Canon, Nikon, Fujifilm, Sigma, DJI, Peak Design)",
  "name": "Exact model name (e.g. Sony A7 IV, Canon RF 24-70mm f/2.8L IS USM)",
  "subtitle": "Punchy 1-sentence flagship tagline",
  "specs_summary": "Key specs comma-separated (sensor/focal length, aperture, resolution, weight, mount, price)",
  "visual_observations": "What hardware details are visible in the photo (mount, dials, lens elements, ergonomics, weather sealing)",
  "recommended_command": "{$hintCommand}"
}
PROMPT;

        $client = $this->ai->client();
        if ($client instanceof GeminiClient) {
            return $client->generateWithImage($prompt, $imageSource);
        }

        return $client->generateRaw($prompt . "\nImage reference: {$imageSource}");
    }

    /**
     * Generate one specific slash command module (or '/all' for all 8 modules) using AI,
     * falling back gracefully to dynamic synthesis if AI quota/network is unavailable.
     */
    public function generateModulesForProduct(Product $product, string $command = '/all', ?string $imageSource = null): array
    {
        $normalized = ltrim(trim($command), '/');
        if ($normalized === 'all' || $normalized === '') {
            $targetKeys = array_keys(self::COMMANDS);
        } else {
            $matchedKey = null;
            foreach (array_keys(self::COMMANDS) as $k) {
                if (strcasecmp($k, $normalized) === 0) {
                    $matchedKey = $k;
                    break;
                }
            }
            $targetKeys = $matchedKey ? [$matchedKey] : array_keys(self::COMMANDS);
        }

        $existing = is_array($product->ai_modules) ? $product->ai_modules : [];
        $defaults = $this->buildDynamicDefaults($product);

        try {
            $prompt = $this->buildSlashPrompt($product, $targetKeys);
            $client = $this->ai->client();

            if ($imageSource && $client instanceof GeminiClient) {
                $aiData = $client->generateWithImage($prompt, $imageSource);
            } else {
                $aiData = $client->generateRaw($prompt);
            }

            if (is_array($aiData)) {
                foreach ($targetKeys as $k) {
                    if (!empty($aiData[$k]) && is_array($aiData[$k])) {
                        $existing[$k] = array_replace_recursive($defaults[$k], $aiData[$k]);
                        $existing[$k]['generated_at'] = now()->toDateTimeString();
                    } elseif (count($targetKeys) === 1 && !isset($aiData[$k]) && !empty($aiData)) {
                        $existing[$k] = array_replace_recursive($defaults[$k], $aiData);
                        $existing[$k]['generated_at'] = now()->toDateTimeString();
                    } else {
                        $existing[$k] = $defaults[$k];
                        $existing[$k]['generated_at'] = now()->toDateTimeString();
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ensure automation never breaks even if external API key hits rate limit
            foreach ($targetKeys as $k) {
                $existing[$k] = $existing[$k] ?? $defaults[$k];
                $existing[$k]['generated_at'] = now()->toDateTimeString();
                $existing[$k]['fallback_note'] = 'Synthesized from product specs & catalog intelligence';
            }
        }

        $product->update(['ai_modules' => $existing]);

        return $existing;
    }

    /**
     * Build the AI prompt for requested slash modules.
     */
    private function buildSlashPrompt(Product $product, array $keys): string
    {
        $specsJson = json_encode($product->specs ?? [], JSON_UNESCAPED_SLASHES);
        $excerpt = Str::limit(strip_tags((string) ($product->excerpt ?: $product->content)), 500);
        $typeLabel = strtoupper($product->type ?: 'camera');
        $requestedList = implode(', ', array_map(fn($k) => '/' . $k, $keys));

        $schemaParts = [];
        if (in_array('overview', $keys, true)) {
            $schemaParts[] = <<<'JSON'
  "overview": {
    "verdict_headline": "Bold 1-line executive verdict",
    "tldr": "2-3 sentence authoritative summary of real-world performance and value",
    "scorecard": [
      {"label": "Image / Optical Quality", "score": 9.4, "note": "Short reason"},
      {"label": "Autofocus & Tracking", "score": 9.2, "note": "Short reason"},
      {"label": "Video & Hybrid Power", "score": 9.0, "note": "Short reason"},
      {"label": "Low-Light / Thermal", "score": 8.9, "note": "Short reason"},
      {"label": "Ergonomics & Build", "score": 9.3, "note": "Short reason"},
      {"label": "Value for Money", "score": 9.1, "note": "Short reason"}
    ],
    "buy_if": ["3 concrete reasons to buy this gear"],
    "skip_if": ["2 honest reasons to skip or consider an alternative"]
  }
JSON;
        }
        if (in_array('explore', $keys, true)) {
            $schemaParts[] = <<<'JSON'
  "explore": {
    "architecture_title": "Internal Engineering & X-Ray Breakdown",
    "architecture_summary": "How the internal hardware, optical/sensor pipeline, and chassis work together",
    "layers": [
      {"layer": "Core Sensor / Optical Formula", "spec": "Key hardware spec", "detail": "Deep engineering explanation"},
      {"layer": "Processing & AF Engine", "spec": "Processor/actuator spec", "detail": "Throughput, readout speed, and reliability"},
      {"layer": "Stabilization & Thermal Path", "spec": "IBIS/OIS & heat dissipation", "detail": "Real-world handholding and endurance"},
      {"layer": "Chassis, Mount & Weather Sealing", "spec": "Magnesium/sealing spec", "detail": "Gasket points, mount rigidity, and durability"}
    ],
    "signal_flow": ["Step 1 of photon/mechanical capture", "Step 2 processing", "Step 3 stabilization/output", "Step 4 storage/delivery"]
  }
JSON;
        }
        if (in_array('BTS', $keys, true)) {
            $schemaParts[] = <<<'JSON'
  "BTS": {
    "headline": "Behind The Scenes: Real-World Production Scenarios",
    "intro": "How this gear performs on an actual assignment under pressure",
    "scenarios": [
      {
        "title": "Scenario 1 (e.g. Golden Hour Portrait / Documentary Run-and-Gun)",
        "environment": "Lighting & location conditions",
        "setup": "How the gear is rigged and operated on set",
        "settings": {"Aperture": "f/2.8", "Shutter": "1/1000s", "ISO": "ISO 400", "AF Mode": "Continuous Eye-AF"},
        "pro_tip": "Tactical field tip for nailing the shot"
      },
      {
        "title": "Scenario 2 (e.g. Night Street / High-Speed Action)",
        "environment": "Challenging low-light or fast-motion environment",
        "setup": "Handheld or gimbal workflow",
        "settings": {"Aperture": "f/1.8", "Shutter": "1/250s", "ISO": "ISO 3200", "Drive": "High-Speed Burst"},
        "pro_tip": "Custom button or exposure tip"
      },
      {
        "title": "Scenario 3 (e.g. Hybrid 4K Commercial Video)",
        "environment": "Controlled studio or outdoor location",
        "setup": "Color profile, audio/monitoring & stabilization",
        "settings": {"Frame Rate": "4K 60fps", "Shutter": "1/125s", "Profile": "10-bit Log", "Stabilization": "Active IBIS"},
        "pro_tip": "Thermal & grading workflow advice"
      }
    ],
    "visual_prompt": "Studio / BTS AI visual prompt describing a behind-the-scenes production setup with this gear"
  }
JSON;
        }
        if (in_array('versus', $keys, true)) {
            $schemaParts[] = <<<'JSON'
  "versus": {
    "headline": "Head-to-Head Rival Matrix",
    "summary": "How it stacks up against its closest price and performance competitors",
    "rivals": [
      {"name": "Closest Rival 1", "brand": "Brand", "price": "$...", "advantage": "Where Rival 1 wins", "our_edge": "Where this product beats Rival 1"},
      {"name": "Closest Rival 2", "brand": "Brand", "price": "$...", "advantage": "Where Rival 2 wins", "our_edge": "Where this product beats Rival 2"}
    ],
    "winning_edge": "The #1 reason to pick this model over its rivals"
  }
JSON;
        }
        if (in_array('faq', $keys, true)) {
            $schemaParts[] = <<<'JSON'
  "faq": {
    "questions": [
      {"q": "Specific high-intent buyer question 1?", "a": "Direct, authoritative answer."},
      {"q": "Specific technical question 2?", "a": "Direct, authoritative answer."},
      {"q": "Specific compatibility/value question 3?", "a": "Direct, authoritative answer."},
      {"q": "Specific real-world reliability question 4?", "a": "Direct, authoritative answer."}
    ],
    "used_check": {
      "fair_used_price": "Estimated used market sweet-spot range",
      "inspect_points": ["3 specific hardware checks before buying second-hand"]
    }
  }
JSON;
        }

        $schemaBlock = "{\n" . implode(",\n", $schemaParts) . "\n}";

        return <<<PROMPT
You are ZeroOneBit's Chief Gear Architect & Editorial AI.
Generate interactive slash-command modules ({$requestedList}) for the following {$typeLabel}:
- Product Title: {$product->title}
- Brand: {$product->brand}
- Specs JSON: {$specsJson}
- Summary Context: {$excerpt}

Return ONLY valid JSON matching this exact structure:
{$schemaBlock}
PROMPT;
    }

    /**
     * Build rich, product-specific dynamic data for every review section using the
     * product's real attributes, specs, taxonomy and live database rivals.
     */
    public function buildDynamicDefaults(Product $product): array
    {
        $specs = is_array($product->specs) ? $product->specs : [];
        $brand = $product->brand ?: 'Pro Gear';
        $title = $product->title;
        $type = $product->type ?: 'camera';
        $typeName = $product->productType?->name ?? ucfirst($type);
        $catName = $product->productCategory?->name ?? 'Professional';
        $tierName = $product->productTier?->name ?? 'Enthusiast';
        $rating = (float) ($product->rating ?: 4.6);
        $baseScore = max(7.8, min(9.8, round($rating * 2, 1)));
        $price = $specs['price'] ?? ($type === 'camera' ? '$1,999' : ($type === 'lens' ? '$1,099' : '$249'));

        // Extract real sentences from content/excerpt if present
        $cleanText = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($product->excerpt ?: $product->content))));
        $tldr = $cleanText
            ? Str::limit($cleanText, 280)
            : "The {$title} combines {$brand}'s proven {$typeName} engineering with {$catName} versatility, making it a standout {$tierName} choice for hybrid creators.";

        // Fetch real rival products from DB for /versus
        $rivals = $this->resolveDatabaseRivals($product, $price, $type);

        // Sensor / optical specs extraction
        $primarySpec = $specs['sensor'] ?? $specs['focal_length'] ?? $specs['resolution'] ?? $specs['material'] ?? "{$catName} Core Architecture";
        $secondarySpec = $specs['processor'] ?? $specs['aperture'] ?? $specs['autofocus'] ?? $specs['capacity'] ?? "High-Speed Precision Engine";
        $mountOrConn = $specs['mount'] ?? $specs['connectivity'] ?? $specs['filter_size'] ?? "{$brand} Native Ecosystem";
        $weightOrBuild = $specs['weight'] ?? $specs['dimensions'] ?? $specs['weather_sealing'] ?? 'Weather-Sealed Magnesium / Composite';

        return [
            'overview' => [
                'verdict_headline' => "{$title} — {$tierName} {$typeName} Benchmark",
                'tldr' => $tldr,
                'scorecard' => [
                    [
                        'label' => $type === 'lens' ? 'Optical Sharpness & Rendering' : ($type === 'accessory' ? 'Build & Material Integrity' : 'Sensor & Image Quality'),
                        'score' => min(9.9, round($baseScore + 0.2, 1)),
                        'note' => "Anchored by {$primarySpec} with class-leading micro-contrast.",
                    ],
                    [
                        'label' => $type === 'accessory' ? 'Workflow Speed & Reliability' : 'Autofocus & Subject Tracking',
                        'score' => min(9.9, round($baseScore + 0.1, 1)),
                        'note' => "Powered by {$secondarySpec} for dependable lock-on.",
                    ],
                    [
                        'label' => $type === 'camera' ? 'Video & Hybrid Capability' : 'Chromatic & Flare Control',
                        'score' => round($baseScore, 1),
                        'note' => "Engineered for modern hybrid photo/video production demands.",
                    ],
                    [
                        'label' => $type === 'accessory' ? 'Load Stability & Endurance' : 'Low-Light & Dynamic Range',
                        'score' => max(7.5, round($baseScore - 0.1, 1)),
                        'note' => "Clean shadow recovery and controlled thermal performance.",
                    ],
                    [
                        'label' => 'Ergonomics & Weather Sealing',
                        'score' => min(9.9, round($baseScore + 0.1, 1)),
                        'note' => "Balanced chassis ({$weightOrBuild}) built for long field sessions.",
                    ],
                    [
                        'label' => 'Value for Money',
                        'score' => round($baseScore, 1),
                        'note' => "Strong ROI at {$price} within the {$tierName} segment.",
                    ],
                ],
                'buy_if' => [
                    "You want a proven {$brand} {$typeName} optimized for {$catName} workflows.",
                    "You prioritize {$primarySpec} paired with reliable {$secondarySpec}.",
                    "You need a durable, field-ready tool that holds its value in the {$mountOrConn} ecosystem.",
                ],
                'skip_if' => [
                    "You need an ultra-pocketable casual setup and don't plan to use its {$tierName} controls.",
                    "Your current kit already covers this exact {$catName} focal/performance range.",
                ],
            ],

            'explore' => [
                'architecture_title' => "{$title} — Internal Architecture & X-Ray",
                'architecture_summary' => "Under the shell, the {$title} is built around a tightly integrated {$primarySpec} assembly, high-throughput {$secondarySpec}, and a reinforced {$mountOrConn} mechanical interface.",
                'layers' => [
                    [
                        'layer' => $type === 'lens' ? '01 // Optical Element Stack' : ($type === 'accessory' ? '01 // Structural Core & Load Frame' : '01 // Sensor & Imaging Plane'),
                        'spec' => (string) $primarySpec,
                        'detail' => $type === 'lens'
                            ? "Multi-coated precision glass elements engineered to suppress sagittal coma, chromatic aberration, and ghosting wide open."
                            : "High-efficiency capture stage designed to maximize dynamic range, color depth, and low-noise readout.",
                    ],
                    [
                        'layer' => $type === 'lens' ? '02 // Linear Drive & Focus Group' : ($type === 'accessory' ? '02 // Locking & Quick-Release Mechanism' : '02 // Processor & AF Compute Pipeline'),
                        'spec' => (string) $secondarySpec,
                        'detail' => "High-frequency actuation and real-time telemetry keep tracking responsive with minimal latency.",
                    ],
                    [
                        'layer' => '03 // Stabilization & Thermal Dissipation',
                        'spec' => (string) ($specs['stabilization'] ?? $specs['video'] ?? 'Active Thermal & Vibration Control'),
                        'detail' => "Internal damping and passive heat routing maintain consistency during extended high-load bursts and 4K production.",
                    ],
                    [
                        'layer' => '04 // Chassis, Mount & Environmental Sealing',
                        'spec' => "{$mountOrConn} • {$weightOrBuild}",
                        'detail' => "Precision-machined mount tolerances with moisture and dust barriers at critical seams and controls.",
                    ],
                ],
                'signal_flow' => [
                    "1. Optical / Mechanical Input ({$primarySpec})",
                    "2. High-Speed Readout & Actuation ({$secondarySpec})",
                    "3. Stabilization & Color/Geometry Correction",
                    "4. Native {$mountOrConn} Output & High-Bitrate Delivery",
                ],
            ],

            'BTS' => [
                'headline' => "Behind The Scenes: {$title} in Real Production",
                'intro' => "How the {$title} behaves off the spec sheet when deployed on real commercial, travel, and hybrid shoots.",
                'scenarios' => [
                    [
                        'title' => 'Run-and-Gun Environmental Portrait & Documentary',
                        'environment' => 'Golden hour into blue hour, mixed ambient & street light',
                        'setup' => "Handheld {$title} configured for instant eye/subject acquisition and natural skin-tone rendering.",
                        'settings' => [
                            'Aperture' => $specs['aperture'] ?? 'f/2.8',
                            'Shutter' => '1/500s',
                            'ISO' => 'ISO 400 (Auto limit 6400)',
                            'Focus' => 'Continuous AF-C / Wide Tracking',
                        ],
                        'pro_tip' => 'Map back-button AF-On to subject tracking so you can recompose instantly without losing eye lock.',
                    ],
                    [
                        'title' => 'High-Speed Action & Unpredictable Motion',
                        'environment' => 'Fast-moving subjects, harsh contrast, outdoor dust/spray',
                        'setup' => 'High-speed electronic/mechanical drive with dual-axis stabilization engaged.',
                        'settings' => [
                            'Aperture' => $specs['aperture'] ?? 'f/4.0',
                            'Shutter' => '1/2000s',
                            'ISO' => 'ISO 800',
                            'Drive' => $specs['continuous_shooting'] ?? 'High-Speed Continuous+',
                        ],
                        'pro_tip' => 'Use a UHS-II / CFexpress high-write card to clear the burst buffer without frame drops.',
                    ],
                    [
                        'title' => 'Cinematic 10-Bit Hybrid Video Rig',
                        'environment' => 'Controlled key light + practical background highlights',
                        'setup' => "Balanced on a compact gimbal or top-handle cage using {$mountOrConn} native communication.",
                        'settings' => [
                            'Resolution' => $specs['video'] ?? '4K 60p / 24p',
                            'Shutter' => '1/50s (180° rule)',
                            'Profile' => 'Flat / Log Gamma + Zebra 95%',
                            'Audio/Sync' => '24-bit Linear PCM / Timecode',
                        ],
                        'pro_tip' => 'Expose Log profiles +1.0 to +1.7 stops over middle gray to keep shadow floors ultra-clean in post.',
                    ],
                ],
                'visual_prompt' => "{$title} mounted on a professional matte-black cinema rig on location at dusk, rain droplets on magnesium body, warm tungsten rim light, shallow depth of field, 8k editorial photography",
            ],

            'versus' => [
                'headline' => "{$title} vs. Top Rivals",
                'summary' => "Direct comparison against competing {$typeName} options in the {$price} / {$tierName} bracket.",
                'rivals' => $rivals,
                'winning_edge' => "Choose the {$title} for its balanced {$primarySpec}, trusted {$brand} ergonomics, and long-term {$mountOrConn} ecosystem value.",
            ],

            'faq' => [
                'questions' => [
                    [
                        'q' => "Is the {$title} still worth buying in 2026?",
                        'a' => "Yes. With its {$primarySpec}, {$rating}/5 expert rating, and mature {$mountOrConn} ecosystem support, the {$title} remains one of the most dependable {$tierName} {$typeName} choices at {$price}.",
                    ],
                    [
                        'q' => "Who gets the most value out of the {$title}?",
                        'a' => "Creators focused on {$catName} who want a reliable blend of {$primarySpec} and {$secondarySpec} without stepping up to bulky flagship cinema/studio rigs.",
                    ],
                    [
                        'q' => "What accessories or companions are essential for the {$title}?",
                        'a' => "We recommend pairing it with fast UHS-II/CFexpress media, a spare OEM battery, and quality glass/support matched to {$mountOrConn}.",
                    ],
                    [
                        'q' => "How does the {$title} handle weather and travel use?",
                        'a' => "Its {$weightOrBuild} construction handles demanding travel and outdoor location shoots when paired with weather-sealed companions.",
                    ],
                ],
                'used_check' => [
                    'fair_used_price' => $this->estimateUsedPrice($price),
                    'inspect_points' => [
                        "Inspect the {$mountOrConn} contacts and mount ring for uneven brassing or play.",
                        "Verify clean sensor/optics under a penlight (no haze, fungus, orbalsam separation).",
                        "Test all dials, ports (USB-C / HDMI), and autofocus actuation across the full range.",
                    ],
                ],
            ],
        ];
    }

    private function resolveDatabaseRivals(Product $product, string $price, string $type): array
    {
        $rivals = [];
        try {
            $dbRivals = Product::where('type', $type)
                ->where('id', '!=', $product->id)
                ->when($product->product_type_id, fn($q) => $q->where('product_type_id', $product->product_type_id))
                ->orderByDesc('rating')
                ->take(2)
                ->get();

            if ($dbRivals->count() < 2) {
                $dbRivals = Product::where('type', $type)
                    ->where('id', '!=', $product->id)
                    ->orderByDesc('rating')
                    ->take(2)
                    ->get();
            }

            foreach ($dbRivals as $r) {
                $rSpec = is_array($r->specs) ? $r->specs : [];
                $rPrimary = $rSpec['sensor'] ?? $rSpec['focal_length'] ?? ($r->brand . ' architecture');
                $rivals[] = [
                    'name' => $r->title,
                    'brand' => $r->brand ?: 'Competitor',
                    'url' => $r->url(),
                    'rating' => number_format((float) ($r->rating ?: 4.5), 1),
                    'price' => $rSpec['price'] ?? 'Check Price',
                    'advantage' => "Strong alternative if you already shoot in the {$r->brand} system ({$rPrimary}).",
                    'our_edge' => "{$product->title} counters with {$product->brand}'s ergonomics and balanced {$price} value.",
                ];
            }
        } catch (\Throwable) {
            // fallback
        }

        if (empty($rivals)) {
            $rivals = [
                [
                    'name' => 'Class-Leading Category Rival',
                    'brand' => 'Tier Competitor',
                    'url' => url("/{$type}s"),
                    'rating' => '4.6',
                    'price' => $price,
                    'advantage' => 'Competitive burst speed and alternative mount ecosystem.',
                    'our_edge' => "{$product->title} delivers superior all-round handling and value.",
                ],
            ];
        }

        return $rivals;
    }

    private function estimateUsedPrice(string $priceStr): string
    {
        if (preg_match('/([0-9][0-9,]*(\.[0-9]+)?)/', $priceStr, $m)) {
            $num = (float) str_replace(',', '', $m[1]);
            if ($num > 0) {
                $low = round($num * 0.72, -1);
                $high = round($num * 0.84, -1);
                return '$' . number_format($low) . ' – $' . number_format($high) . ' (excellent condition)';
            }
        }
        return 'Typically 18%–28% below retail for mint condition';
    }
}
