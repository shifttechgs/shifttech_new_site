<?php

namespace App\Http\Controllers;

class WorkController extends Controller
{
    /**
     * How each project is shown on the work pages, in the order shown: latest first.
     * Copy lives in config/case-studies.php; this is presentation only.
     *
     * - tagline: the one line under the title on the /work list
     * - color:   the client's brand colour, the frosted plate behind a screenshot
     * - cover:   public/redesign/v2/img/work/{cover}.webp (and {cover}-720.webp when `small`)
     * - mode:    'plate' (a screenshot centred on its brand plate, as on the home page),
     *            'full' (a photo or device mockup that already has its own background, on the plate)
     *            or 'scene' (a finished showcase image, edge to edge, no plate; `small` = an -800 copy)
     */
    public const SHOWCASE = [
        'haveniq'                       => ['tagline' => 'A home you can walk through and cost before it is built.', 'color' => '#143c31', 'cover' => 'haveniq-showcase', 'mode' => 'scene', 'small' => true],
        'nexa-mining'                   => ['tagline' => 'Mining supply across four countries, found on Google and in AI answers.', 'color' => '#2e7d3e', 'cover' => 'nexa-showcase', 'mode' => 'scene', 'small' => true],
        'arlink28'                      => ['tagline' => 'Flights, hotels, visas and holidays, quoted in one form.', 'color' => '#c8282d', 'cover' => 'arlink28-showcase', 'mode' => 'scene', 'small' => true],
        'springkleaners'                => ['tagline' => 'From “how much?” to booked, without a phone call.', 'color' => '#1e2f5c', 'cover' => 'springkleaners-showcase', 'mode' => 'scene', 'small' => true],
        'luminii-saas-platform'         => ['tagline' => 'Five disconnected tools, replaced by one platform.', 'color' => '#1e2f5c', 'cover' => 'luminii-showcase', 'mode' => 'scene', 'small' => true],
        'bsl-auction-services'          => ['tagline' => 'Auctions, off paper and online, for bidders nationwide.', 'color' => '#1e2f5c', 'cover' => 'bsl-showcase', 'mode' => 'scene', 'small' => true],
        'baardy-micro-capital'          => ['tagline' => 'Loans made clear, and every enquiry followed through.', 'color' => '#5b2a86', 'cover' => 'baardy-showcase', 'mode' => 'scene', 'small' => true],
        'kadoki-slime'                  => ['tagline' => 'A hobby shop out front, an admin that keeps up behind it.', 'color' => '#7a2f8f', 'cover' => 'kadoki-showcase', 'mode' => 'scene', 'small' => true],
        'vision-plus-wealth-management' => ['tagline' => 'Loan applications that no longer run by hand.', 'color' => '#0f3d7a', 'cover' => 'vision-plus-site', 'mode' => 'plate', 'small' => true],
        'peekaboo-daycare'              => ['tagline' => 'Found by parents in search, run without paper.', 'color' => '#1769aa', 'cover' => 'peekaboo-showcase', 'mode' => 'scene', 'small' => true],
    ];

    /**
     * Retired from the work pages (older projects). Their copy stays in config/case-studies.php;
     * their pages redirect to /work, and the sitemap and llms.txt (both read all()) leave them out.
     */
    public const HIDDEN = ['payhouse-finance-platform', 'zimalert-emergency-response', 'lifestyle-laundry', 'luminii-crm', 'ribbon-plumbing'];

    /**
     * Portfolio list, after studionaam.com/projects: alternating image and card rows.
     */
    public function index()
    {
        return view('work', ['projects' => static::all()]);
    }

    /**
     * Individual case study at /work/{slug}.
     */
    public function show(string $slug)
    {
        if (in_array($slug, static::HIDDEN, true)) {
            return redirect('/work', 301);
        }

        $all = static::all();

        abort_unless(isset($all[$slug]), 404);

        $project = $all[$slug];

        // the next project in the list (wrapping round), offered at the foot of the page
        $slugs = array_keys($all);
        $next = $all[$slugs[(array_search($slug, $slugs, true) + 1) % count($slugs)]];

        return view('work-show', compact('project', 'next'));
    }

    /**
     * All case studies, in showcase order, with their slug and presentation folded in.
     * A case study missing from SHOWCASE still shows, after the rest, on a neutral plate.
     */
    public static function all(): array
    {
        $studies = array_diff_key(config('case-studies', []), array_flip(static::HIDDEN));
        $order = array_merge(
            array_keys(array_intersect_key(static::SHOWCASE, $studies)),
            array_keys(array_diff_key($studies, static::SHOWCASE)),
        );

        return collect($order)
            ->mapWithKeys(fn (string $slug) => [$slug => $studies[$slug] + ['slug' => $slug] + (static::SHOWCASE[$slug] ?? [
                'tagline' => $studies[$slug]['challenge'] ?? '', 'color' => '#143c31', 'cover' => null, 'mode' => 'plate', 'small' => false,
            ])])
            ->all();
    }
}
