<?php

namespace App\Services\Pages;

use App\Models\Product;
use App\Models\ProductType;

class BuyingGuideData
{
    public static function cameraTypes(): array
    {
        return [
            [
                'name' => 'DSLR', 'icon' => '📷', 'price' => '$400–$6,000+', 'badge' => 'bg-badge-green',
                'level' => 'Beginner Friendly', 'slug' => 'dslr-cameras',
                'pros' => ['Optical viewfinder','Excellent battery life','Vast lens ecosystem','Durable build quality'],
                'cons' => ['Bulky and heavy','Slower live view AF','Limited video features','No EVF preview'],
                'bestFor' => ['Portraits','Sports & wildlife','Studio photography','Long shooting sessions'],
            ],
            [
                'name' => 'Mirrorless', 'icon' => '📸', 'price' => '$500–$7,000+', 'badge' => 'bg-badge-blue',
                'level' => 'Intermediate', 'slug' => 'mirrorless-cameras',
                'pros' => ['Electronic viewfinder','Faster burst rates','Lighter & compact','Advanced video features'],
                'cons' => ['Shorter battery life','More expensive lenses','Smaller grip','Complex menus'],
                'bestFor' => ['Travel & street','Video & vlogging','Everyday photography','Event coverage'],
            ],
        ];
    }

    public static function specialtyCameras(): array
    {
        return [
            [
                'icon'=>'🎯','name'=>'Medium Format','badge'=>'Premium','badgeClass'=>'bg-badge-purple','price'=>'$3,000–$15,000+',
                'pros'=>['50MP+ incredible resolution','Superior dynamic range','Leaf shutter lenses','Best color depth available'],
                'cons'=>['Very expensive body+lenses','Large, heavy systems','Slow autofocus','Limited video features'],
                'bestFor'=>['Studio photography','Fashion & editorial','Landscape masters','High-end commercial'],
                'desc'=>'The ultimate in image quality. Medium format sensors are 70% larger than full frame, capturing stunning detail and tonal gradation that smaller formats simply cannot match.',
            ],
            [
                'icon'=>'🏄','name'=>'Action Cameras','badge'=>'Innovative','badgeClass'=>'bg-badge-amber','price'=>'$100–$800',
                'pros'=>['Ultra-compact and mountable','Waterproof without housing','Excellent stabilization','Wide-angle POV shots'],
                'cons'=>['Small sensor = poor low light','Fixed lens, no zoom','Limited manual controls','Battery drains quickly'],
                'bestFor'=>['Adventure sports','Underwater photography','Vlogging & POV','Travel documentation'],
                'desc'=>'Rugged, waterproof, and mountable anywhere. Action cameras go where traditional cameras can\'t — handlebars, helmets, surfboards, and underwater.',
            ],
            [
                'icon'=>'🔄','name'=>'360° Cameras','badge'=>'Immersive','badgeClass'=>'bg-badge-purple','price'=>'$200–$2,000',
                'pros'=>['Capture everything at once','Reframe shots after capture','VR-ready content creation','Unique creative perspectives'],
                'cons'=>['Lower resolution per frame','Stitching artifacts possible','Requires special editing','Niche use cases'],
                'bestFor'=>['Virtual tours','Real estate photography','Action sports replay','Creative social content'],
                'desc'=>'Shoot first, frame later. 360° cameras capture everything around you, letting you choose the perfect angle in post-production. Ideal for immersive content.',
            ],
        ];
    }

    public static function featureModules(): array
    {
        return [
            'Sensor Size & Type' => 'Full Frame (35mm) — best image quality, shallow depth of field • APS-C — great balance of quality and price • Micro Four Thirds — compact, excellent stabilization • 1-inch — pocketable, good for travel',
            'Megapixels' => '12-16 MP — sufficient for web and small prints • 24-26 MP — sweet spot for most photographers • 33-45 MP — cropping flexibility, large prints • 50+ MP — studio and landscape work, massive files',
            'Autofocus System' => 'AF Points — more points = better subject tracking • Dual Pixel / Phase Detect — smooth video AF • Eye / Animal Detection — critical for portraits and wildlife • Low Light AF — EV rating indicates dim-light performance',
            'Video Capabilities' => '4K — minimum standard for modern cameras • Frame Rates — 60fps+ for smooth motion, 120fps for slow-mo • Log Profiles — maximum editing flexibility in post • IBIS — in-body stabilization for handheld video',
            'Battery Life' => 'CIPA Rating — standard shots-per-charge measurement • USB Charging — top up from power banks on the go • Dual Battery — pro bodies often support grips • Power Saving — EVF-only mode extends life',
            'Connectivity' => 'Wi-Fi / Bluetooth — transfer photos to phone instantly • USB-C — fast file transfer and charging • Mobile Apps — remote control and geotagging • Cloud Sync — automatic backup while shooting',
        ];
    }

    public static function budgetTiers(): array
    {
        return [
            [
                'name'=>'Entry-Level','range'=>'$200 – $600','slug'=>'budget-cameras','icon'=>'🌱',
                'desc'=>'Perfect starting point. These cameras deliver excellent image quality at an accessible price, ideal for learning photography fundamentals without breaking the bank.',
                'features'=>['APS-C sensor (24MP typical)','4K video at 30fps','Built-in pop-up flash','Scene & guide modes for learning','Wi-Fi & Bluetooth connectivity','Lightweight plastic body (400-500g)','18-55mm kit lens included'],
                'bestFor'=>['Complete beginners','Students on a budget','Family & vacation photos','Learning manual settings','Social media content'],
                'examples'=>['Canon EOS R50','Nikon Z30','Sony A6100','Fujifilm X-T200'],
                'starProducts'=>'Canon EOS R50, Nikon Z30',
            ],
            [
                'name'=>'Mid-Range','range'=>'$600 – $1,500','slug'=>'mid-range-cameras','icon'=>'⚡',
                'desc'=>'The enthusiast sweet spot. Better sensors, faster burst rates, and weather sealing — enough for semi-professional work without flagship prices.',
                'features'=>['Full-frame or advanced APS-C','4K 60fps / 10-bit video','In-body stabilization (IBIS)','Weather-sealed magnesium body','10-15 fps burst shooting','Dual card slots on most models','Larger, brighter electronic viewfinder'],
                'bestFor'=>['Photography enthusiasts','Aspiring professionals','Wedding & event shooters','Content creators & YouTubers','Wildlife & sports hobbyists'],
                'examples'=>['Sony A7 III','Canon EOS R8','Nikon Z6 III','Fujifilm X-T5'],
                'starProducts'=>'Sony A7 III, Canon EOS R8',
            ],
            [
                'name'=>'Premium','range'=>'$1,500 – $6,500+','slug'=>'premium-cameras','icon'=>'👑',
                'desc'=>'No compromises. Flagship sensors, AI-powered autofocus, and uncompromising build quality — trusted by working professionals worldwide.',
                'features'=>['Full-frame stacked or medium format','45-61MP high-resolution sensors','AI-powered subject tracking','8K video / 4K at 120fps','Dual CFexpress card slots','Magnesium alloy, fully sealed','500K+ shutter durability rating'],
                'bestFor'=>['Professional photographers','Studio & commercial work','Sports & wildlife pros','High-end video production','Fine art & landscape masters'],
                'examples'=>['Sony A1','Canon EOS R3','Nikon Z9','Fujifilm GFX 100 II'],
                'starProducts'=>'Sony A1, Canon EOS R3',
            ],
        ];
    }

    public static function moneyTips(): array
    {
        return [
            ['icon'=>'💡','title'=>'Buy Previous Generation','desc'=>'Save 30-50% by choosing last year\'s model. Image quality improvements are often incremental.'],
            ['icon'=>'🔄','title'=>'Consider Refurbished','desc'=>'Manufacturer-refurbished cameras come with full warranty at significant discounts.'],
            ['icon'=>'📦','title'=>'Look for Bundle Deals','desc'=>'Kit lens bundles and accessory packages offer significant savings over buying separately.'],
            ['icon'=>'📅','title'=>'Shop Seasonal Sales','desc'=>'Black Friday, holiday sales, and new model announcements trigger the biggest price drops.'],
        ];
    }

    public static function brandData(): array
    {
        return [
            'Canon' => ['initial'=>'C','tagline'=>'Color science excellence','strengths'=>['Industry-leading Dual Pixel AF','Outstanding color reproduction','Largest lens ecosystem (EF+RF)','Excellent ergonomics and durability','Strong video features (C-Log)'],'bestFor'=>'Portrait, sports, and video — Canon delivers across the board.'],
            'Nikon' => ['initial'=>'N','tagline'=>'Dynamic range masters','strengths'=>['Superior dynamic range and shadow recovery','Legendary build quality and weather sealing','Innovative Z-mount lens designs','Best-in-class ergonomics','Excellent low-light performance'],'bestFor'=>'Landscape and studio photographers who demand the best image quality.'],
            'Sony' => ['initial'=>'S','tagline'=>'AF speed champions','strengths'=>['Fastest and most accurate autofocus','Industry-leading sensor technology','Largest mirrorless lens selection (E-mount)','Compact, lightweight bodies','Best third-party lens support'],'bestFor'=>'Hybrid shooters who need speed and versatility for both photos and video.'],
            'Fujifilm' => ['initial'=>'F','tagline'=>'Film simulation artists','strengths'=>['Beautiful film simulation profiles','Compact, stylish retro designs','Excellent APS-C and medium format options','Dedicated manual control dials','Outstanding color science'],'bestFor'=>'Street, travel, and portrait photographers who value aesthetics and color.'],
            'Panasonic' => ['initial'=>'P','tagline'=>'Video production powerhouses','strengths'=>['Best-in-class video features (V-Log)','Superb in-body stabilization (IBIS)','L-mount alliance with Leica and Sigma','Dual Native ISO for low light','Professional-grade codec support'],'bestFor'=>'Video creators and hybrid shooters who need professional-grade video features.'],
            'OM System' => ['initial'=>'O','tagline'=>'Compact telephoto specialists','strengths'=>['Industry-best weather sealing (IP53)','Incredibly compact telephoto lenses','Best-in-class stabilization (7.5 stops)','Computational photography features','Lightweight travel-ready systems'],'bestFor'=>'Wildlife, macro, and travel photographers who need compact, weather-sealed gear.'],
        ];
    }

    public static function accessoryCategories(): array
    {
        return [
            ['label'=>'Lenses','color'=>'#667eea','items'=>[['name'=>'50mm f/1.8 Prime','price'=>'$100–$250','tier'=>'Essential','tierColor'=>'#10b981','desc'=>'Sharp, fast, perfect for portraits and low light.'],['name'=>'24-70mm f/2.8 Zoom','price'=>'$800–$2,500','tier'=>'Recommended','tierColor'=>'#667eea','desc'=>'The workhorse zoom — covers wide to portrait.'],['name'=>'85mm f/1.4 Portrait','price'=>'$600–$2,000','tier'=>'Optional','tierColor'=>'rgba(255,255,255,0.4)','desc'=>'Creamy bokeh, stunning subject isolation.']]],
            ['label'=>'Support & Stability','color'=>'#00ff9d','items'=>[['name'=>'Carbon Fiber Tripod','price'=>'$200–$800','tier'=>'Essential','tierColor'=>'#10b981','desc'=>'Lightweight, stable, essential for long exposures.'],['name'=>'Gimbal Stabilizer','price'=>'$300–$1,000','tier'=>'Recommended','tierColor'=>'#667eea','desc'=>'Smooth video footage, motorized stabilization.'],['name'=>'Travel Monopod','price'=>'$50–$200','tier'=>'Optional','tierColor'=>'rgba(255,255,255,0.4)','desc'=>'Compact support for events and sports.']]],
            ['label'=>'Lighting','color'=>'#f59e0b','items'=>[['name'=>'External Flash / Speedlight','price'=>'$100–$600','tier'=>'Essential','tierColor'=>'#10b981','desc'=>'Bounce flash transforms indoor photography.'],['name'=>'LED Panel Light','price'=>'$50–$400','tier'=>'Recommended','tierColor'=>'#667eea','desc'=>'Continuous lighting for video and portraits.'],['name'=>'5-in-1 Reflector Set','price'=>'$20–$80','tier'=>'Optional','tierColor'=>'rgba(255,255,255,0.4)','desc'=>'Cheapest way to control light outdoors.']]],
            ['label'=>'Protection & Storage','color'=>'#a78bfa','items'=>[['name'=>'Camera Bag / Backpack','price'=>'$50–$300','tier'=>'Essential','tierColor'=>'#10b981','desc'=>'Protect your gear with padded compartments.'],['name'=>'Memory Cards (SD/CFexpress)','price'=>'$20–$200','tier'=>'Essential','tierColor'=>'#10b981','desc'=>'Fast, reliable storage. Always carry a spare.'],['name'=>'Extra Batteries','price'=>'$30–$80','tier'=>'Essential','tierColor'=>'#10b981','desc'=>'Never miss a shot. OEM batteries last longer.']]],
        ];
    }

    public static function recommendations(): array
    {
        return Product::whereNotNull('rating')->where('rating','>=',4.3)
            ->with('seo')->latest()->take(6)->get()->all();
    }

    public static function lensTypes(): array
    {
        return ProductType::where('product_group_id',2)->orderBy('sort_order')->get()->all();
    }
}
