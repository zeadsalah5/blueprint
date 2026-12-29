<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Closure;
use Finishing\Content\Actions\GetPage;
use Finishing\Content\Data\ArticleCardData;
use Finishing\Content\Enums\PageKey;
use Finishing\Content\Models\Author;
use Finishing\Content\Models\Page;
use Finishing\Content\Models\Post;
use Finishing\Core\Data\ImageData;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** The pages about the company itself: about, privacy, terms, contact, and its authors. */
class PageController extends Controller
{
    public function __construct(private readonly BuildSeoData $seo) {}

    public function about(GetPage $action, SiteChrome $chrome): View
    {
        return $this->show(PageKey::About, $action, static fn (string $title, string $locale): array => [
            PageSchema::aboutPage($title, lroute('about'), $chrome->companyName(), $locale),
        ]);
    }

    public function privacy(GetPage $action): View
    {
        return $this->show(PageKey::Privacy, $action);
    }

    public function terms(GetPage $action): View
    {
        return $this->show(PageKey::Terms, $action);
    }

    public function contact(SiteChrome $chrome): View
    {
        $title = (string) __('contact.hT');
        $text = $chrome->homepage()->contactText(app()->getLocale());

        return view('pages.contact', [
            'seo' => $this->seo->handle(SeoPageContext::forIndex(
                title: $title,
                description: $text,
                alternates: Alternates::forRoute('contact'),
                crumbs: $this->crumbs((string) __('contact.hE')),
                graphs: [PageSchema::contactPage($title, lroute('contact'), $text, $chrome->companyName())],
                canonical: lroute('contact'),
            )),
            'text' => $text,
            'chrome' => $chrome,
            'company' => $chrome->company(),
            'hours' => $chrome->company()->openingHours(),
        ]);
    }

    public function author(string $slug): View
    {
        $locale = app()->getLocale();
        $author = Author::query()->with('media')->where('is_active', true)->where('slug', $slug)->first()
            ?? throw new NotFoundHttpException;

        $name = (string) $author->getTranslation('name', $locale);
        $posts = Post::query()->published()->where('author_id', $author->id)
            ->with(['category', 'author', 'media'])->latest('published_at')->limit(12)->get();
        $portrait = ImageData::forMedia($author, Author::MEDIA_PORTRAIT, $name);

        return view('pages.author', [
            'seo' => $this->seo->handle(SeoPageContext::forRecord(
                record: $author,
                alternates: Alternates::forTranslatable('authors.show', $author->slug, $author->getTranslations('name')),
                crumbs: $this->crumbs($name),
                graphs: [PageSchema::profilePage(
                    name: $name,
                    url: lroute('authors.show', $author->slug),
                    role: $author->getTranslation('role', $locale, false) ?: null,
                    bio: $author->getTranslation('bio', $locale, false) ?: null,
                    image: $portrait->url,
                )],
            )),
            'author' => $author,
            'name' => $name,
            'portrait' => $portrait,
            'articles' => $posts->map(static fn (Post $post): ArticleCardData => ArticleCardData::forPost($post, $locale))->all(),
        ]);
    }

    /** @param  (Closure(string, string): list<array<string, mixed>>)|null  $graphs */
    private function show(PageKey $key, GetPage $action, ?Closure $graphs = null): View
    {
        $locale = app()->getLocale();
        $page = Page::query()->published()->where('key', $key)->first();

        // Arabic text at an English address helps nobody, a lawyer least.
        if ($page === null || ! $page->speaks($locale)) {
            throw new NotFoundHttpException;
        }

        $data = $action->handle($page, $locale);

        return view('pages.page', [
            'seo' => $this->seo->handle(SeoPageContext::forRecord(
                record: $page,
                alternates: Alternates::forTranslatable($key->value, [], array_map(
                    static fn (?string $title): string => (string) $title,
                    $page->seoTranslations(),
                )),
                crumbs: $this->crumbs($data->title),
                graphs: $graphs === null ? [] : $graphs($data->title, $locale),
            )),
            'page' => $data,
            'isLegal' => $key->isLegal(),
        ]);
    }

    /**
     * @return list<array{name: string, url: string|null}>
     */
    private function crumbs(string $current): array
    {
        return [
            ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
            ['name' => $current, 'url' => null],
        ];
    }
}
