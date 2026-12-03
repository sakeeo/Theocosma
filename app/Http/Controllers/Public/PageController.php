<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Pages\SectionHydratorService;
use App\Services\Seo\StructuredDataService;
use App\Support\PageSectionRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;

class PageController extends Controller
{
    public function __construct(
        private readonly PageSectionRegistry $registry,
        private readonly SectionHydratorService $hydrator,
        private readonly StructuredDataService $structuredData,
    ) {}

    public function home(): View
    {
        $page = Page::query()
            ->published()
            ->homepage()
            ->with(['activeSections', 'seo', 'parent'])
            ->first();

        if ($page === null) {
            return view('public.pages.home', [
                'page' => null,
                'resolvedSections' => [],
                'mediaMap' => collect(),
                'jsonLdScripts' => [],
                'isPreview' => false,
            ]);
        }

        return $this->renderPage($page);
    }

    public function show(string $slug): View
    {
        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->with(['activeSections', 'seo', 'parent'])
            ->firstOrFail();

        return $this->renderPage($page);
    }

    public function preview(Page $page): View
    {
        $page->load(['activeSections', 'seo', 'parent']);

        return $this->renderPage($page, isPreview: true);
    }

    private function renderPage(Page $page, bool $isPreview = false): View
    {
        $sections = $page->activeSections;
        $mediaMap = $this->hydrator->hydrate($sections);
        $resolvedSections = [];

        foreach ($sections as $section) {
            $viewName = $this->registry->resolvePublicView($section->type);

            if ($viewName === null) {
                Log::warning("Unknown page section type [{$section->type}] skipped on page [{$page->id}].", [
                    'page_id' => $page->id,
                    'section_id' => $section->id,
                    'type' => $section->type,
                ]);

                continue;
            }

            $resolvedSections[] = [
                'section' => $section,
                'view' => $viewName,
                'content' => $section->content,
            ];
        }

        $template = in_array($page->template, Page::TEMPLATES, true)
            ? $page->template
            : 'default';

        return view("public.pages.{$template}", [
            'page' => $page,
            'resolvedSections' => $resolvedSections,
            'mediaMap' => $mediaMap,
            'jsonLdScripts' => $this->structuredData->forPage($page),
            'isPreview' => $isPreview,
        ]);
    }
}
