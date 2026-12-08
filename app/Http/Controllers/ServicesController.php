<?php

namespace App\Http\Controllers;

/**
 * The service pages: an overview (/services) and one page per service, all in the redesign.
 * Content: config/service-pages.php. Views: redesign/services.blade.php, redesign/service.blade.php.
 * The older service pages (web applications, mobile apps, DevOps, AI integrations) are retired:
 * routes/web.php redirects their URLs for good to the nearest current page.
 */
class ServicesController extends Controller
{
    public function index()
    {
        return view('redesign.services', ['services' => config('service-pages')]);
    }

    public function show(string $slug)
    {
        $service = config("service-pages.$slug");
        abort_unless($service, 404);

        return view('redesign.service', ['service' => $service, 'slug' => $slug]);
    }

    public function webDesign()
    {
        return $this->show('web-design');
    }

    public function customSoftware()
    {
        return $this->show('custom-software-development');
    }

    public function aiVisibility()
    {
        return $this->show('ai-visibility');
    }

    public function strategyWorkshops()
    {
        return $this->show('strategy-workshops');
    }
}
