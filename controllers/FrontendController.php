<?php
declare(strict_types=1);

final class FrontendController
{
    private SiteModel $site;

    public function __construct()
    {
        $this->site = new SiteModel();
    }

    public function page(string $slug = 'home'): void
    {
        $data = $this->common($slug);
        $data['page'] = $this->site->page($slug) ?? ['title' => ucwords(str_replace('-', ' ', $slug)), 'content' => ''];
        $data['sections'] = $this->site->sections($slug);
        $data['sliders'] = $this->site->sliders();
        $data['properties'] = $this->site->properties($slug === 'home');
        $data['amenities'] = $this->site->amenities();
        $data['gallery'] = $this->site->gallery();
        $data['testimonials'] = $this->site->testimonials();
        $data['faqs'] = $this->site->faqs();
        $data['floorPlans'] = $this->site->floorPlans();
        $data['blogs'] = $this->site->blogs($slug === 'home' ? 3 : 50);
        view($slug === 'home' ? 'frontend/home' : 'frontend/page', $data);
    }

    public function property(string $slug): void
    {
        $data = $this->common('properties');
        $data['property'] = $this->site->property($slug);
        if (!$data['property']) {
            http_response_code(404);
            $this->page('properties');
            return;
        }
        view('frontend/property-detail', $data);
    }

    public function blog(string $slug): void
    {
        $data = $this->common('blogs');
        $data['blog'] = $this->site->blog($slug);
        if (!$data['blog']) {
            http_response_code(404);
            $this->page('blogs');
            return;
        }
        view('frontend/blog-detail', $data);
    }

    private function common(string $slug): array
    {
        return [
            'settings' => $this->site->settings(),
            'menus' => $this->site->menus(),
            'activeSlug' => $slug,
            'csrf' => Security::csrfToken(),
        ];
    }
}
