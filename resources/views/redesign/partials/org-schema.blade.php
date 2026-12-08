{{--
    The site's entity graph, on every page (home and inner layout): the business, the website and
    the founder, each with an @id, so search engines and AI assistants read one consistent entity
    and the pages' own schema (Service, Article, BlogPosting) can point at it by id.
    Note: '@' . 'context' is split on purpose; Blade 11 treats the joined word as a directive.
--}}
@php
    $root = rtrim(url('/'), '/');
    $graph = [
        '@' . 'context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'ProfessionalService',
                '@id' => $root . '/#org',
                'name' => 'ShiftTech',
                'legalName' => 'ShiftTech Global Solutions (Pty) Ltd',
                'url' => $root . '/',
                'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/images/logo/shifttech.png'), 'width' => 322, 'height' => 80],
                'image' => asset('assets/images/og/shifttech-og.png'),
                'description' => 'Founder-led studio in Cape Town. Strategy workshops, AI visibility and SEO, websites and web apps, and custom software for growing businesses in South Africa and Zimbabwe.',
                'email' => 'sales@shifttechgs.com',
                'telephone' => '+27814303023',
                'priceRange' => 'From R 12 000',
                'currenciesAccepted' => 'ZAR',
                'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Milnerton', 'addressRegion' => 'Western Cape', 'postalCode' => '7441', 'addressCountry' => 'ZA'],
                'areaServed' => [
                    ['@type' => 'City', 'name' => 'Cape Town'],
                    ['@type' => 'Country', 'name' => 'South Africa'],
                    ['@type' => 'Country', 'name' => 'Zimbabwe'],
                ],
                'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'sales', 'telephone' => '+27814303023', 'email' => 'sales@shifttechgs.com', 'availableLanguage' => ['English']],
                'founder' => ['@id' => $root . '/agency#founder'],
                'knowsAbout' => ['Website design', 'Web application development', 'Custom software development', 'CRM development', 'Workflow automation', 'Search engine optimisation', 'AI visibility', 'Generative engine optimisation'],
                'makesOffer' => collect(config('service-pages'))->sortBy('n')->map(fn ($s, $slug) => [
                    '@type' => 'Offer',
                    'itemOffered' => ['@type' => 'Service', '@id' => $root . '/services/' . $slug . '#service', 'name' => $s['name']],
                ])->values()->all(),
                'sameAs' => ['https://www.linkedin.com/company/shifttech-global-solutions/'],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $root . '/#website',
                'url' => $root . '/',
                'name' => 'ShiftTech',
                'inLanguage' => 'en-ZA',
                'publisher' => ['@id' => $root . '/#org'],
            ],
            [
                '@type' => 'Person',
                '@id' => $root . '/agency#founder',
                'name' => 'Prosper Tinarwo',
                'jobTitle' => 'Founder',
                'worksFor' => ['@id' => $root . '/#org'],
                'url' => $root . '/agency',
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
